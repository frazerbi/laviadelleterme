<?php
/**
 * Sincronizzazione degli ordini con TermeGest, in background.
 * - Righe CON prenotazione: setVenduto + setPrenotazione per ogni codice
 * - Righe SENZA prenotazione: solo setVenduto
 *
 * Perche' in background. Fino al 2026-12-18 tutto partiva dentro
 * woocommerce_payment_complete, cioe' nella richiesta di checkout del cliente:
 * circa 1,7 secondi a codice, il doppio con la prenotazione. Su
 * pro.laviadelleterme.it l'ordine 117832 (30/11/2026, 2 righe da 20 codici) ha
 * superato il limite di durata delle richieste di SiteGround: il processo e' stato
 * chiuso dopo 22 codici, senza errori nel log, e gli altri 18 non sono mai partiti.
 * Con il processo moriva anche l'email con i codici al cliente, che gira dopo sullo
 * stesso hook.
 *
 * Come funziona:
 * - Il pagamento mette in coda un'azione di Action Scheduler per ordine
 *   (queue_order()); il cliente non aspetta TermeGest.
 * - Ogni esecuzione lavora al massimo TIME_BUDGET secondi, poi rimette in coda il
 *   resto. Anche Action Scheduler gira in una richiesta web (WP-Cron), con lo
 *   stesso limite.
 * - Lo stato di ogni codice sta nel meta ITEM_META della sua riga d'ordine e si
 *   salva prima e dopo ogni chiamata: una ripresa manda solo cio' che manca.
 * - Si ritenta solo dove ha senso: le chiamate rimaste senza risposta (attese
 *   crescenti, RETRY_DELAYS). Un rifiuto di TermeGest non cambia ritentando.
 * - setPrenotazione occupa un posto vero in una fascia: parte solo dopo un
 *   setVenduto confermato e non si ripete mai da sola quando l'esito e' incerto
 *   (timeout, esecuzione interrotta durante l'invio): diventa "da verificare".
 * - Un'esecuzione uccisa (Action Scheduler la segna fallita dopo 5 minuti) viene
 *   ripresa da on_action_failed().
 * - Quando l'ordine non ha piu' niente in attesa, una sola email allo staff elenca
 *   i codici rimasti scoperti.
 */

// Previeni accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class Booking_TermeGest_Sync {

    /** Azione Action Scheduler, argomenti array(order_id). */
    const HOOK  = 'skianet_termegest_sync_order';
    const GROUP = 'skianet-termegest';

    /** Stato del sync della riga d'ordine (vedi init_item_state()). */
    const ITEM_META = '_skianet_termegest_sync';

    /** Riprese consecutive dopo un'esecuzione fallita. */
    const ORDER_META_RESUMES = '_skianet_termegest_riprese';

    /** L'email allo staff per questo giro di sync e' gia' partita. */
    const ORDER_META_REPORTED = '_skianet_termegest_segnalato';

    /** Secondi di lavoro per esecuzione: ben sotto il limite di SiteGround. */
    const TIME_BUDGET = 15;

    /** Attesa prima del tentativo successivo, dopo il 1°, 2°, 3° e 4° errore. */
    const RETRY_DELAYS = array(300, 900, 3600, 14400);

    /** Tentativi per chiamata: il primo + uno per ogni attesa. */
    const MAX_ATTEMPTS = 5;

    /** Riprese consecutive dopo un'esecuzione fallita, poi si avvisa lo staff. */
    const MAX_RESUMES = 5;

    /** Dopo quanti secondi il blocco di un'esecuzione morta si considera scaduto. */
    const LOCK_TTL = 180;

    /** Stati di una chiamata (setVenduto o setPrenotazione) per un codice. */
    const IN_ATTESA   = 'in attesa';
    const IN_INVIO    = 'in invio';
    const CONFERMATO  = 'confermato';
    const RIFIUTATO   = 'rifiutato';
    const ERRORE      = 'errore';
    const ESAURITI    = 'tentativi esauriti';
    const DA_VERIFICARE = 'da verificare';

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action(self::HOOK, array($this, 'run_order_sync'), 10, 1);

        // Esecuzioni morte o finite in errore: si riprendono.
        add_action('action_scheduler_failed_action', array($this, 'on_action_failed'), 10, 1);
        add_action('action_scheduler_failed_execution', array($this, 'on_action_failed'), 10, 1);
        add_action('action_scheduler_unexpected_shutdown', array($this, 'on_action_failed'), 10, 1);

        // "Reinvia a TermeGest" nel menu Azioni ordine.
        add_filter('woocommerce_order_actions', array($this, 'add_order_action'));
        add_action('woocommerce_order_action_skianet_termegest_resend', array($this, 'resend_from_admin'));
    }

    // ------------------------------------------------------------------
    // Coda
    // ------------------------------------------------------------------

    /**
     * Mette in coda il sync dell'ordine. Chiamato dopo l'assegnazione dei codici
     * (Booking_Code_Assignment) e da "Reinvia a TermeGest".
     *
     * @return bool Vero se il sync e' in coda.
     */
    public function queue_order($order_id, $note = '') {
        $order = wc_get_order($order_id);
        if (!$order) {
            return false;
        }

        if (!function_exists('as_enqueue_async_action')) {
            $order->add_order_note('ERRORE: Action Scheduler non disponibile, sync TermeGest non messo in coda. Usare "Reinvia a TermeGest" quando WooCommerce e\' attivo.');
            $this->log('error', sprintf('Ordine #%d: Action Scheduler non disponibile, sync non in coda.', $order->get_id()));
            return false;
        }

        // In locale e su staging2 le chiamate sono simulate da TermeGest_API: lo si
        // dice sull'ordine, perche' le note "sincronizzati" sono vere solo a meta'.
        if (TermeGest_API::is_simulated()) {
            $order->add_order_note('TermeGest SIMULATO (ambiente di prova): setVenduto e setPrenotazione non vengono inviati. Parametri nel log "termegest-simulato".');
        }

        $order->delete_meta_data(self::ORDER_META_RESUMES);
        $order->save_meta_data();

        $args = array((int) $order->get_id());
        $queued = as_enqueue_async_action(self::HOOK, $args, self::GROUP, true);
        if (!$queued) {
            // Un'esecuzione e' gia' in corso o in attesa: unique la blocca. Se e' in
            // corso puo' aver gia' passato i codici appena rimessi in attesa, quindi
            // se ne aggiunge una fra un minuto; il blocco per ordine evita sovrapposizioni.
            $this->schedule($order->get_id(), 60);
        }

        $order->add_order_note('' !== $note ? $note : 'Sync TermeGest in coda: i codici partono in background, il riepilogo arriva qui al termine.');
        return true;
    }

    /**
     * Prossima esecuzione: subito ($delay = 0) o fra $delay secondi. Non unique,
     * perche' la chiama anche l'esecuzione in corso (che per Action Scheduler e'
     * ancora "in-progress" e bloccherebbe un'azione unique); si salta se ce n'e'
     * gia' una in attesa.
     */
    private function schedule($order_id, $delay) {
        if (!function_exists('as_schedule_single_action')) {
            return;
        }

        $args = array((int) $order_id);
        $pending = as_get_scheduled_actions(array(
            'hook'     => self::HOOK,
            'args'     => $args,
            'group'    => self::GROUP,
            'status'   => ActionScheduler_Store::STATUS_PENDING,
            'per_page' => 1,
        ), 'ids');
        if (!empty($pending)) {
            return;
        }

        if ($delay > 0) {
            as_schedule_single_action(time() + (int) $delay, self::HOOK, $args, self::GROUP);
        } else {
            as_enqueue_async_action(self::HOOK, $args, self::GROUP);
        }
    }

    /**
     * Un'esecuzione del sync e' fallita: uccisa (segnata fallita dopo il timeout di
     * Action Scheduler), finita in un errore fatale o in un'eccezione. Lo stato per
     * codice e' gia' salvato, quindi basta rimetterla in coda; dopo MAX_RESUMES
     * riprese di fila senza un'esecuzione completa si avvisa lo staff.
     */
    public function on_action_failed($action_id) {
        if (!class_exists('ActionScheduler')) {
            return;
        }

        $action = ActionScheduler::store()->fetch_action($action_id);
        if (!$action || self::HOOK !== $action->get_hook()) {
            return;
        }

        $args = $action->get_args();
        $order = wc_get_order((int) ($args[0] ?? 0));
        if (!$order) {
            return;
        }

        $order_id = $order->get_id();
        $resumes = (int) $order->get_meta(self::ORDER_META_RESUMES) + 1;
        $order->update_meta_data(self::ORDER_META_RESUMES, $resumes);
        $order->save_meta_data();

        // Il blocco dell'esecuzione morta non verrebbe mai tolto: scadrebbe da solo
        // dopo LOCK_TTL, ma la ripresa parte prima.
        $this->release_lock($order_id);

        if ($resumes > self::MAX_RESUMES) {
            $message = sprintf('Sync TermeGest interrotto %d volte di fila: non viene piu\' ripreso da solo.', $resumes - 1);
            $order->add_order_note('ERRORE: ' . $message . ' Controllare i log "skianet-termegest" e usare "Reinvia a TermeGest".');
            $this->log('error', sprintf('Ordine #%d: %s', $order_id, $message));
            skianet_mail_staff(
                sprintf('Ordine #%d: sync TermeGest bloccato', $order_id),
                sprintf(
                    "Il sync con TermeGest dell'ordine #%d si e' interrotto %d volte di fila e non viene piu' ripreso da solo.\n\n"
                    . "I codici gia' inviati sono salvati. Controllare il log \"skianet-termegest\" (WooCommerce > Stato > Log), poi usare "
                    . "\"Reinvia a TermeGest\" dalle azioni dell'ordine: rimanda solo i codici non confermati.\n\n%s",
                    $order_id,
                    $resumes - 1,
                    $order->get_edit_order_url()
                )
            );
            return;
        }

        $order->add_order_note(sprintf('Sync TermeGest interrotto, ripresa %d/%d fra un minuto: si inviano solo i codici mancanti.', $resumes, self::MAX_RESUMES));
        $this->log('warning', sprintf('Ordine #%d: esecuzione %d fallita, ripresa %d/%d.', $order_id, $action_id, $resumes, self::MAX_RESUMES));
        $this->schedule($order_id, 60);
    }

    // ------------------------------------------------------------------
    // Esecuzione
    // ------------------------------------------------------------------

    /**
     * Callback dell'azione: una tornata di lavoro sull'ordine.
     */
    public function run_order_sync($order_id) {
        $order = wc_get_order((int) $order_id);
        if (!$order) {
            return;
        }
        $order_id = $order->get_id();

        if (in_array($order->get_status(), array('cancelled', 'refunded', 'trash'), true)) {
            $order->add_order_note(sprintf('Sync TermeGest non eseguito: l\'ordine e\' in stato "%s".', wc_get_order_status_name($order->get_status())));
            return;
        }

        if (!$this->acquire_lock($order_id)) {
            // Un'altra esecuzione sullo stesso ordine e' in corso.
            $this->schedule($order_id, 60);
            return;
        }

        try {
            $next = $this->process_order($order);
        } finally {
            $this->release_lock($order_id);
        }

        // Un'esecuzione arrivata in fondo azzera le riprese di fila. Solo i meta:
        // $order e' stato letto a inizio esecuzione e un save() completo potrebbe
        // riscrivere dati cambiati nel frattempo.
        if ($order->get_meta(self::ORDER_META_RESUMES)) {
            $order->delete_meta_data(self::ORDER_META_RESUMES);
            $order->save_meta_data();
        }

        if (true === $next) {
            $this->schedule($order_id, 0);
        } elseif ($next > 0) {
            $this->schedule($order_id, max(1, $next - time()));
        } else {
            $this->finish_order($order);
        }
    }

    /**
     * Manda le chiamate in sospeso finche' c'e' tempo.
     *
     * @return true|int true: tempo finito, c'e' altro da fare subito; int > 0:
     *                  timestamp del prossimo tentativo; 0: niente piu' in attesa.
     */
    private function process_order($order) {
        $deadline = microtime(true) + self::TIME_BUDGET;
        $customer = $this->get_customer_data($order);
        $next_retry = 0;

        foreach ($order->get_items() as $item) {
            $state = $this->get_item_state($order, $item);
            if (null === $state) {
                continue;
            }

            $context = $state['prenotazione'] ? $this->get_booking_context($order, $item, $state) : null;
            if ($state['prenotazione'] && null === $context) {
                // Struttura non cifrabile: get_booking_context() ha gia' chiuso i codici.
                $state = $item->get_meta(self::ITEM_META);
                $this->maybe_note_item_summary($order, $item, $state);
                continue;
            }

            $price = $this->calculate_price_per_code(
                $item,
                $state['prenotazione'] ? count($state['codici']) : $item->get_quantity()
            );

            foreach ($state['codici'] as $index => $entry) {
                $now = time();

                // setVenduto
                if ($this->is_due($state['codici'][$index]['v'], $now)) {
                    if (microtime(true) >= $deadline) {
                        return true;
                    }
                    $this->call_venduto($item, $state, $index, $price, $customer);
                }

                // setPrenotazione, solo dopo un setVenduto confermato
                if ($state['prenotazione']
                    && self::CONFERMATO === $state['codici'][$index]['v']['stato']) {
                    if (self::IN_INVIO === $state['codici'][$index]['p']['stato']) {
                        // Esecuzione morta durante l'invio: puo' essere arrivata.
                        $this->set_call_state($item, $state, $index, 'p', self::DA_VERIFICARE,
                            'esecuzione interrotta durante l\'invio: la prenotazione potrebbe essere arrivata a TermeGest');
                    } elseif ($this->is_due($state['codici'][$index]['p'], $now)) {
                        if (microtime(true) >= $deadline) {
                            return true;
                        }
                        $this->call_prenotazione($order, $item, $state, $index, $customer, $context);
                    }
                }

                foreach (array('v', 'p') as $step) {
                    $call = $state['codici'][$index][$step] ?? null;
                    if ($call && self::ERRORE === $call['stato']) {
                        $next_retry = $next_retry ? min($next_retry, (int) $call['prossimo']) : (int) $call['prossimo'];
                    }
                }
            }

            $this->maybe_note_item_summary($order, $item, $state);
        }

        return $next_retry;
    }

    /**
     * La chiamata va fatta adesso: mai partita, oppure errore il cui tentativo e'
     * scaduto. "In invio" a inizio esecuzione vuol dire che l'esecuzione precedente
     * e' morta durante la chiamata: per setVenduto si rimanda (call_venduto() lo
     * tratta come incerto), setPrenotazione e' gestita a parte.
     */
    private function is_due($call, $now) {
        if (!$call) {
            return false;
        }
        switch ($call['stato']) {
            case self::IN_ATTESA:
            case self::IN_INVIO:
                return true;
            case self::ERRORE:
                return (int) $call['prossimo'] <= $now;
            default:
                return false;
        }
    }

    private function call_venduto($item, array &$state, $index, $price, array $customer) {
        $call = $state['codici'][$index]['v'];
        // Un setVenduto rimasto "in invio" o finito senza risposta puo' essere
        // arrivato: se ora TermeGest risponde 0, quasi certamente l'aveva gia' venduto.
        $uncertain = !empty($call['incerto']) || self::IN_INVIO === $call['stato'];

        $call['stato'] = self::IN_INVIO;
        $call['tentativi'] = (int) $call['tentativi'] + 1;
        $call['incerto'] = $uncertain;
        $state['codici'][$index]['v'] = $call;
        $this->save_item_state($item, $state);

        $code = $state['codici'][$index]['code'];
        $result = $this->send_venduto($code, $price, $customer['name'], $customer['email']);

        if ($result['status']) {
            $status = self::CONFERMATO;
        } elseif (!empty($result['answered'])) {
            $status = (0 === ($result['rows'] ?? null) && $uncertain) ? self::DA_VERIFICARE : self::RIFIUTATO;
            if (self::DA_VERIFICARE === $status) {
                $result['message'] = 'TermeGest risponde 0 dopo un tentativo senza risposta: probabilmente venduto al tentativo precedente - ' . $result['message'];
            }
        } else {
            if (!TermeGest_API::is_pre_send_error((string) $result['message'])) {
                $call['incerto'] = true;
            }
            $status = $call['tentativi'] >= self::MAX_ATTEMPTS ? self::ESAURITI : self::ERRORE;
        }

        $state['codici'][$index]['v'] = $call;
        $this->set_call_state($item, $state, $index, 'v', $status, $result['message']);
    }

    private function call_prenotazione($order, $item, array &$state, $index, array $customer, array $context) {
        $call = $state['codici'][$index]['p'];
        $call['stato'] = self::IN_INVIO;
        $call['tentativi'] = (int) $call['tentativi'] + 1;
        $state['codici'][$index]['p'] = $call;
        $this->save_item_state($item, $state);

        $result = $this->send_prenotazione(
            $state['codici'][$index]['code'],
            $context['booking_data'],
            $customer,
            $index < $context['num_male'],
            $context['protection'],
            $order->get_id(),
            $context['order_notes']
        );

        if ($result['status']) {
            $status = self::CONFERMATO;
        } elseif (!empty($result['answered'])) {
            $status = self::RIFIUTATO;
        } elseif (TermeGest_API::is_pre_send_error((string) $result['message'])) {
            // Non e' partita: ripeterla non puo' occupare un secondo posto.
            $status = $call['tentativi'] >= self::MAX_ATTEMPTS ? self::ESAURITI : self::ERRORE;
        } else {
            // Nessuna risposta (timeout?): puo' essere arrivata. Mai ritentata da sola.
            $status = self::DA_VERIFICARE;
            $result['message'] = 'nessuna risposta da TermeGest, la prenotazione potrebbe essere arrivata - ' . $result['message'];
        }

        $this->set_call_state($item, $state, $index, 'p', $status, $result['message']);
    }

    /**
     * Scrive l'esito di una chiamata e salva subito la riga.
     */
    private function set_call_state($item, array &$state, $index, $step, $status, $message) {
        $call = $state['codici'][$index][$step];
        $call['stato'] = $status;
        $call['msg'] = mb_substr(trim((string) $message), 0, 500);
        $call['data'] = current_time('mysql');
        if (self::ERRORE === $status) {
            $delays = self::RETRY_DELAYS;
            $delay = $delays[max(1, min((int) $call['tentativi'], count($delays))) - 1];
            $call['prossimo'] = time() + $delay;
        } else {
            unset($call['prossimo']);
        }
        $state['codici'][$index][$step] = $call;
        $this->save_item_state($item, $state);
    }

    // ------------------------------------------------------------------
    // Stato per riga d'ordine
    // ------------------------------------------------------------------

    /**
     * Stato della riga, creato al primo passaggio dai codici assegnati:
     *
     *   prenotazione  bool   riga con _booking_id
     *   riepilogo     bool   nota di riepilogo gia' scritta (azzerato da Reinvia)
     *   codici        list   per codice: code, v (setVenduto), p (setPrenotazione,
     *                        solo righe con prenotazione); ogni chiamata ha stato,
     *                        tentativi, msg, data, e se serve prossimo (timestamp
     *                        del nuovo tentativo) e incerto (setVenduto forse arrivato)
     *
     * L'ordine dei codici e' quello di get_item_license_codes(): da lui dipende chi
     * conta come uomo (i primi num_male) in setPrenotazione.
     *
     * @return array|null null se la riga non ha codici (nota gia' scritta).
     */
    private function get_item_state($order, $item) {
        $state = $item->get_meta(self::ITEM_META);
        if (is_array($state) && !empty($state['codici'])) {
            return $state;
        }
        if (is_array($state) && !empty($state['nessun_codice'])) {
            return null;
        }

        $is_booking = (bool) $item->get_meta('_booking_id');
        $codes = Booking_Cart_Handler::get_item_license_codes($item);

        if (empty($codes)) {
            // Con i codici esauriti in magazzino e' questa nota l'unico posto in cui
            // ci si accorge che la riga non e' andata a TermeGest. "Reinvia" ricontrolla.
            $order->add_order_note($is_booking
                ? 'ERRORE: Nessun codice per ' . $item->get_name()
                : 'ERRORE: Nessun codice per ' . $item->get_name() . ' - setVenduto non inviato.');
            $this->save_item_state($item, array('nessun_codice' => true));
            return null;
        }

        $state = array(
            'prenotazione' => $is_booking,
            'riepilogo'    => false,
            'codici'       => array(),
        );
        foreach (array_values($codes) as $code) {
            $entry = array(
                'code' => (string) $code,
                'v'    => array('stato' => self::IN_ATTESA, 'tentativi' => 0),
            );
            if ($is_booking) {
                $entry['p'] = array('stato' => self::IN_ATTESA, 'tentativi' => 0);
            }
            $state['codici'][] = $entry;
        }
        $this->save_item_state($item, $state);

        return $state;
    }

    private function save_item_state($item, array $state) {
        $item->update_meta_data(self::ITEM_META, $state);
        $item->save_meta_data();
    }

    /**
     * Dati per setPrenotazione della riga. Se la struttura non si cifra nessuna
     * chiamata puo' partire: i codici ancora aperti si chiudono come rifiutati, cosi'
     * finiscono nell'email allo staff, e si torna null.
     */
    private function get_booking_context($order, $item, array $state) {
        $booking_data = Booking_Cart_Handler::get_booking_data_from_order_item($item);
        $protection = TermeGest_Encryption::get_instance()->encrypt($booking_data['location_name']);

        if (empty($protection)) {
            $closed = 0;
            foreach ($state['codici'] as $index => $entry) {
                if (in_array($entry['v']['stato'], array(self::IN_ATTESA, self::ERRORE), true)) {
                    $state['codici'][$index]['v']['stato'] = self::RIFIUTATO;
                    $state['codici'][$index]['v']['msg'] = 'struttura "' . $booking_data['location_name'] . '" non cifrabile: nessuna chiamata inviata';
                    $state['codici'][$index]['v']['data'] = current_time('mysql');
                    unset($state['codici'][$index]['v']['prossimo']);
                    $closed++;
                }
            }
            if ($closed) {
                $this->save_item_state($item, $state);
                $order->add_order_note('ERRORE: impossibile cifrare la struttura "' . $booking_data['location_name'] . '" per ' . $item->get_name() . ' - setVenduto e setPrenotazione non inviati.');
            }
            return null;
        }

        $order_notes = $order->get_customer_note();
        if (empty($order_notes)) {
            $order_notes = 'Prenotazione online - Ordine #' . $order->get_id();
        }

        return array(
            'booking_data' => $booking_data,
            'protection'   => $protection,
            'order_notes'  => $order_notes,
            // Sesso degli ospiti: i primi num_male codici sono uomini, gli altri donne.
            'num_male'     => (int) $booking_data['num_male'],
        );
    }

    /**
     * Vero se nessuna chiamata della riga e' ancora in attesa, in invio o da ritentare.
     */
    private function item_is_settled(array $state) {
        foreach ($state['codici'] as $entry) {
            if (in_array($entry['v']['stato'], array(self::IN_ATTESA, self::IN_INVIO, self::ERRORE), true)) {
                return false;
            }
            if (!empty($state['prenotazione'])
                && self::CONFERMATO === $entry['v']['stato']
                && in_array($entry['p']['stato'], array(self::IN_ATTESA, self::IN_INVIO, self::ERRORE), true)) {
                return false;
            }
        }
        return true;
    }

    // ------------------------------------------------------------------
    // Note, fine ordine, email allo staff
    // ------------------------------------------------------------------

    /**
     * Nota di riepilogo della riga, una volta, quando la riga non ha piu' niente in
     * sospeso. I testi "n/n codici sincronizzati" e "ATTENZIONE: …" sono quelli di
     * sempre: sono il controllo che si fa sulle note degli ordini di prova.
     */
    private function maybe_note_item_summary($order, $item, $state) {
        if (!is_array($state) || empty($state['codici']) || !empty($state['riepilogo']) || !$this->item_is_settled($state)) {
            return;
        }

        $total = count($state['codici']);
        $v_ok = 0;
        $p_ok = 0;
        $p_total = 0;
        $to_check = 0;
        $messages = array();
        foreach ($state['codici'] as $entry) {
            if (self::CONFERMATO === $entry['v']['stato']) {
                $v_ok++;
            } else {
                $messages[] = $entry['v']['msg'] ?? '';
                $to_check += self::DA_VERIFICARE === $entry['v']['stato'] ? 1 : 0;
            }
            if (!empty($state['prenotazione']) && self::CONFERMATO === $entry['v']['stato']) {
                $p_total++;
                if (self::CONFERMATO === $entry['p']['stato']) {
                    $p_ok++;
                } else {
                    $messages[] = 'setPrenotazione: ' . ($entry['p']['msg'] ?? '');
                    $to_check += self::DA_VERIFICARE === $entry['p']['stato'] ? 1 : 0;
                }
            }
        }

        $messages = array_filter(array_unique($messages));
        $detail = $messages ? ' - TermeGest: ' . implode(' | ', array_slice($messages, 0, 3)) : '';
        $detail .= $to_check ? sprintf(' - %d da verificare su TermeGest', $to_check) : '';
        $name = $item->get_name();

        if (!empty($state['prenotazione'])) {
            if ($v_ok > 0) {
                $order->add_order_note(sprintf('TermeGest setVenduto: %d/%d codici sincronizzati per %s', $v_ok, $total, $name));
            }
            if ($p_ok > 0) {
                $order->add_order_note(sprintf('TermeGest setPrenotazione: %d/%d prenotazioni create per %s', $p_ok, $p_total, $name));
            }
            if ($v_ok < $total || $p_ok < $p_total) {
                $order->add_order_note(sprintf(
                    'ATTENZIONE: Errori sync per %s - Venduto: %d errori, Prenotazione: %d errori%s',
                    $name,
                    $total - $v_ok,
                    $p_total - $p_ok,
                    $detail
                ));
            }
        } else {
            if ($v_ok > 0) {
                $order->add_order_note(sprintf('TermeGest: %d/%d codici sincronizzati per %s', $v_ok, $total, $name));
            }
            if ($v_ok < $total) {
                $order->add_order_note(sprintf('ATTENZIONE: %d/%d codici NON sincronizzati per %s%s', $total - $v_ok, $total, $name, $detail));
            }
        }

        $state['riepilogo'] = true;
        $this->save_item_state($item, $state);
    }

    /**
     * Niente piu' in attesa: se qualche codice e' rimasto scoperto, una sola email
     * allo staff per giro di sync (azzerata da "Reinvia a TermeGest").
     */
    private function finish_order($order) {
        if ($order->get_meta(self::ORDER_META_REPORTED)) {
            return;
        }

        $failures = array();
        foreach ($order->get_items() as $item) {
            $state = $item->get_meta(self::ITEM_META);
            if (!is_array($state) || empty($state['codici'])) {
                continue;
            }

            $base = array('item' => $item->get_name(), 'booking' => !empty($state['prenotazione']));
            if ($base['booking']) {
                $booking_data = Booking_Cart_Handler::get_booking_data_from_order_item($item);
                $base += array(
                    'location'  => $booking_data['location_name'],
                    'date'      => $booking_data['booking_date'],
                    'time_slot' => $booking_data['time_slot_label'],
                    'fascia_id' => $booking_data['fascia_id'],
                    'category'  => is_array($booking_data['categorie']) ? implode(',', $booking_data['categorie']) : (string) $booking_data['categorie'],
                );
            }

            foreach ($state['codici'] as $entry) {
                if (self::CONFERMATO !== $entry['v']['stato']) {
                    $failures[] = $base + array('code' => $entry['code'], 'step' => 'setVenduto', 'status' => $entry['v']['stato'], 'message' => $entry['v']['msg'] ?? '');
                } elseif ($base['booking'] && self::CONFERMATO !== $entry['p']['stato']) {
                    $failures[] = $base + array('code' => $entry['code'], 'step' => 'setPrenotazione', 'status' => $entry['p']['stato'], 'message' => $entry['p']['msg'] ?? '');
                }
            }
        }

        if (empty($failures)) {
            return;
        }

        $order->update_meta_data(self::ORDER_META_REPORTED, current_time('mysql'));
        $order->save_meta_data();
        $this->report_failures($order, $failures);
    }

    /**
     * Log ed email allo staff con i codici rimasti scoperti.
     *
     * L'ordine arriva comunque su booked/not-booked e il cliente riceve i codici
     * (Booking_Order_Status e Booking_Email_Notification non guardano il sync), ma
     * su TermeGest quei codici non risultano venduti o non hanno un posto nella
     * fascia: senza un avviso lo si scopre quando il cliente si presenta. Stesso
     * schema di Booking_Code_Assignment::report_missing_codes().
     */
    private function report_failures($order, array $failures) {
        $order_id = $order->get_id();
        $has_booking = false;

        $groups = array();
        foreach ($failures as $failure) {
            if ($failure['booking']) {
                $has_booking = true;
                $key = $failure['item'] . '|' . $failure['date'] . '|' . $failure['fascia_id'];
                $header = sprintf(
                    "%s\n  Struttura: %s - Data: %s - Orario: %s (fascia %s, categoria %s)",
                    $failure['item'],
                    $failure['location'] ?: '?',
                    $failure['date'] ?: '?',
                    $failure['time_slot'] ?: '?',
                    $failure['fascia_id'] ?: '?',
                    $failure['category'] ?: '?'
                );
            } else {
                $key = $failure['item'];
                $header = $failure['item'] . "\n  Senza prenotazione (solo setVenduto)";
            }
            if (!isset($groups[$key])) {
                $groups[$key] = array('header' => $header, 'codes' => array());
            }
            $groups[$key]['codes'][] = sprintf('  - %s: %s %s - %s', $failure['code'], $failure['step'], $failure['status'], $failure['message'] ?: '(nessun messaggio)');
        }

        $lines = array();
        foreach ($groups as $group) {
            $lines[] = $group['header'] . "\n" . implode("\n", $group['codes']);
        }

        $this->log('error', sprintf('Ordine #%d: %d codici non registrati su TermeGest. %s', $order_id, count($failures), implode(' || ', $lines)));

        // Il testo non dice di rifare a mano e basta: un codice "da verificare" (o
        // finito in timeout) puo' essere arrivato a TermeGest, e una seconda
        // prenotazione a mano occuperebbe un altro posto nella fascia.
        $sent = skianet_mail_staff(
            $has_booking
                ? sprintf('Ordine #%d: prenotazione non registrata su TermeGest', $order_id)
                : sprintf('Ordine #%d: codici non registrati su TermeGest', $order_id),
            sprintf(
                "L'ordine #%d e' stato pagato e il cliente ha ricevuto i codici, ma %d codici non risultano registrati su TermeGest:\n\n%s\n\n"
                . "Cliente: %s %s - %s - %s\n\n"
                . "Stati: \"rifiutato\" = TermeGest ha risposto di no; \"tentativi esauriti\" = nessuna risposta dopo %d tentativi; "
                . "\"da verificare\" = la chiamata potrebbe essere arrivata.\n\n"
                . "Per ogni codice elencato, controllare prima su TermeGest se risulta venduto e, per le prenotazioni, se ha gia' un posto. "
                . "Solo se manca, sistemarlo a mano (segnare il codice come venduto, prenotarlo) oppure contattare il cliente. "
                . "Se il problema era temporaneo, \"Reinvia a TermeGest\" nelle azioni dell'ordine rimanda i codici rifiutati e con tentativi esauriti (non quelli da verificare).\n\n%s",
                $order_id,
                count($failures),
                implode("\n\n", $lines),
                $order->get_billing_first_name(),
                $order->get_billing_last_name(),
                $order->get_billing_email(),
                $order->get_billing_phone(),
                self::MAX_ATTEMPTS,
                $order->get_edit_order_url()
            )
        );

        $order->add_order_note(sprintf(
            $sent
                ? 'Email allo staff: %d codici non registrati su TermeGest.'
                : 'ATTENZIONE: %d codici non registrati su TermeGest, email allo staff non inviata (vedi log "skianet-termegest").',
            count($failures)
        ));
    }

    // ------------------------------------------------------------------
    // Reinvia a TermeGest
    // ------------------------------------------------------------------

    public function add_order_action($actions) {
        $actions['skianet_termegest_resend'] = 'Reinvia a TermeGest (solo i codici non confermati)';
        return $actions;
    }

    /**
     * Rimette in coda solo cio' che non e' confermato:
     * - setVenduto e setPrenotazione rifiutati, in errore o con tentativi esauriti
     *   tornano "in attesa";
     * - i "da verificare" restano fuori: possono essere arrivati, li controlla una
     *   persona su TermeGest;
     * - le righe senza stato (ordini sincronizzati prima del 2026-12-18, o rimaste
     *   senza codici) ripartono da zero. Su un ordine vecchio gia' inviato TermeGest
     *   risponde 0 ai codici venduti, e setPrenotazione parte solo dopo un 1: nessun
     *   doppione.
     */
    public function resend_from_admin($order) {
        if (!$order instanceof WC_Order) {
            return;
        }

        $reset = 0;
        $excluded = 0;
        $fresh_items = 0;

        foreach ($order->get_items() as $item) {
            $state = $item->get_meta(self::ITEM_META);
            if (!is_array($state) || empty($state['codici'])) {
                if (is_array($state)) {
                    $item->delete_meta_data(self::ITEM_META);
                    $item->save_meta_data();
                }
                $fresh_items++;
                continue;
            }

            $changed = false;
            foreach ($state['codici'] as $index => $entry) {
                foreach (array('v', 'p') as $step) {
                    if (!isset($entry[$step])) {
                        continue;
                    }
                    if ('p' === $step && self::CONFERMATO !== $state['codici'][$index]['v']['stato']) {
                        continue;
                    }
                    $status = $entry[$step]['stato'];
                    if (in_array($status, array(self::RIFIUTATO, self::ERRORE, self::ESAURITI), true)) {
                        $state['codici'][$index][$step]['stato'] = self::IN_ATTESA;
                        $state['codici'][$index][$step]['tentativi'] = 0;
                        unset($state['codici'][$index][$step]['prossimo']);
                        $reset++;
                        $changed = true;
                    } elseif (self::DA_VERIFICARE === $status) {
                        $excluded++;
                    }
                }
            }

            if ($changed) {
                $state['riepilogo'] = false;
                $this->save_item_state($item, $state);
            }
        }

        $user = wp_get_current_user();
        $who = $user && $user->exists() ? $user->user_login : 'admin';

        if (0 === $reset && 0 === $fresh_items) {
            $order->add_order_note(sprintf(
                'Reinvio a TermeGest (%s): niente da rimandare, tutti i codici sono confermati%s.',
                $who,
                $excluded ? sprintf(' o da verificare (%d)', $excluded) : ''
            ));
            return;
        }

        $order->delete_meta_data(self::ORDER_META_REPORTED);
        $order->save_meta_data();

        $parts = array();
        if ($reset) {
            $parts[] = sprintf('%d chiamate rimesse in coda', $reset);
        }
        if ($fresh_items) {
            $parts[] = sprintf('%d righe da inviare per intero', $fresh_items);
        }
        if ($excluded) {
            $parts[] = sprintf('%d da verificare escluse', $excluded);
        }

        $this->queue_order($order->get_id(), sprintf('Reinvio a TermeGest richiesto da %s: %s.', $who, implode(', ', $parts)));
    }

    // ------------------------------------------------------------------
    // Chiamate e dati
    // ------------------------------------------------------------------

    /**
     * @return array{status: bool, message: string, answered: bool, rows: int|null}
     *         status e' vero solo se TermeGest risponde "AGGIORNATI: 1"
     *         (TermeGest_API::parse_venduto_result()).
     */
    private function send_venduto($code, $price, $customer_name, $customer_email) {
        try {
            return skianet_termegest_set_venduto($code, (float) $price, (string) $customer_name, (string) $customer_email);
        } catch (Throwable $e) {
            return array('status' => false, 'message' => $e->getMessage(), 'answered' => false, 'rows' => null);
        }
    }

    /**
     * @return array{status: bool, message: string, answered: bool} message e'
     *         l'ErrMsg di TermeGest (o l'eccezione SOAP): finisce nella nota
     *         d'ordine, perche' senza non si sa perche' la prenotazione e' stata
     *         rifiutata.
     */
    private function send_prenotazione($code, $booking_data, $customer, $is_male, $protection, $order_id, $order_notes) {
        // Categoria validata (sempre array tipo ['p3'])
        $categoria = is_array($booking_data['categorie'])
            ? $booking_data['categorie'][0]
            : $booking_data['categorie'];

        $allInclusive = in_array(strtolower((string) $categoria), array('p3', 'p4'), true);

        try {
            $response = skianet_termegest_set_prenotazione(
                (int) $booking_data['fascia_id'],
                (string) $code,
                (string) $customer['last_name'],
                (string) $customer['first_name'],
                (string) $customer['phone'],
                (string) $order_notes,
                (string) $customer['state'],
                (bool) $is_male,
                (string) $customer['email'],
                $allInclusive,
                (string) $categoria,
                '',
                (string) $protection
            );

            $message = trim((string) ($response['message'] ?? ''));

            return array(
                'status'   => (bool) $response['status'],
                'message'  => '' === $message ? 'nessun messaggio da TermeGest' : $message,
                'answered' => !empty($response['answered']),
            );
        } catch (Throwable $e) {
            return array('status' => false, 'message' => $e->getMessage(), 'answered' => false);
        }
    }

    /**
     * Dati del cliente dall'ordine. In background non c'e' un utente collegato:
     * si legge l'utente dell'ordine (user_login/user_email, come quando il sync
     * girava nel checkout del cliente collegato), altrimenti nome ed email di
     * fatturazione (ordini ospite).
     */
    private function get_customer_data($order) {
        $user = $order->get_user();

        return array(
            'name'       => $user ? $user->user_login : trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
            'email'      => $user ? $user->user_email : $order->get_billing_email(),
            'first_name' => $order->get_billing_first_name(),
            'last_name'  => $order->get_billing_last_name(),
            'phone'      => $order->get_billing_phone(),
            'state'      => $order->get_billing_state(),
            'city'       => $order->get_billing_city(),
            'postcode'   => $order->get_billing_postcode(),
        );
    }

    /**
     * Prezzo per singolo codice
     */
    private function calculate_price_per_code($item, $divisor) {
        $item_total = $item->get_total();
        return $divisor > 0 ? ($item_total / $divisor) : $item_total;
    }

    // ------------------------------------------------------------------
    // Blocco per ordine e log
    // ------------------------------------------------------------------

    /**
     * Una sola esecuzione per ordine alla volta. Il blocco e' una riga di wp_options
     * scritta con SQL diretto: INSERT IGNORE riesce solo se la riga non c'e' (nome
     * univoco), quindi e' atomico. add_option() non va bene: con la cache degli
     * oggetti puo' credere che l'opzione non esista e fa un "ON DUPLICATE KEY
     * UPDATE", cioe' sovrascrive e dice di esserci riuscito. Un blocco piu' vecchio
     * di LOCK_TTL e' di un'esecuzione morta: lo si prende con un UPDATE condizionato
     * al valore letto, cosi' due esecuzioni non lo prendono insieme.
     */
    private function acquire_lock($order_id) {
        global $wpdb;

        $name = 'skianet_tg_lock_' . (int) $order_id;
        $now = (string) time();

        $inserted = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
            $name,
            $now
        ));
        if (1 === (int) $inserted) {
            return true;
        }

        $since = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name));
        if (null === $since || (time() - (int) $since) < self::LOCK_TTL) {
            return false;
        }

        $taken = $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
            $now,
            $name,
            $since
        ));
        return 1 === (int) $taken;
    }

    private function release_lock($order_id) {
        global $wpdb;

        $wpdb->delete($wpdb->options, array('option_name' => 'skianet_tg_lock_' . (int) $order_id));
    }

    private function log($level, $message) {
        if (function_exists('wc_get_logger')) {
            wc_get_logger()->log($level, $message, array('source' => 'skianet-termegest'));
        }
    }
}
