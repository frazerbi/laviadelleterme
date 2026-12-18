<?php
/**
 * Avviso all'amministratore quando i codici liberi di un prodotto scendono sotto soglia
 * o finiscono del tutto.
 *
 * - Soglia: 300 codici liberi per i biglietti principali (categorie TermeGest p1-p4,
 *   gli id li da' Booking_Redirect), 100 per tutti gli altri prodotti a codici.
 * - Quando si controlla: dopo ogni assegnazione di codici (Booking_Code_Assignment) e
 *   quando il carrello blocca un cliente perche' un prodotto ha 0 codici liberi.
 *   Si guardano solo i prodotti venduti o chiesti, non l'intero catalogo: molti
 *   prodotti a codici pubblicati non si vendono piu' e resterebbero a 0 per sempre.
 * - Al massimo un'email al giorno. I prodotti segnalati si accumulano in un'opzione;
 *   se oggi un'email e' gia' partita, l'invio dei nuovi e' rimandato a domattina con
 *   Action Scheduler. Un prodotto ancora sotto soglia torna nell'email del giorno dopo
 *   alla prima vendita: e' il promemoria finche' non si caricano i codici.
 */

// Previeni accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class Booking_Codes_Stock_Alert {

    const THRESHOLD_MAIN    = 300;
    const THRESHOLD_DEFAULT = 100;

    /** Categorie TermeGest dei biglietti principali. */
    const MAIN_CATEGORIES = array('p1', 'p2', 'p3', 'p4');

    /** Prodotti segnalati e non ancora inviati: product_id => array(name, free, threshold, blocked). */
    const OPTION_PENDING = 'skianet_codici_scorta_in_attesa';

    /** Data (Y-m-d, ora del sito) dell'ultima email inviata. */
    const OPTION_LAST_SENT = 'skianet_codici_scorta_ultimo_invio';

    /** Job Action Scheduler che manda le segnalazioni rimandate. */
    const SCHEDULED_HOOK = 'skianet_codici_scorta_invia';

    /** Ora del sito a cui parte un'email rimandata. */
    const SEND_HOUR = 8;

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action(self::SCHEDULED_HOOK, array($this, 'send_pending'));
    }

    /**
     * Codici liberi di un prodotto o variazione. Stessa condizione della SELECT di
     * WC_LD_Code_Assignment::assign_license_to_item().
     */
    public static function count_free_codes($product_id) {
        global $wpdb;

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}wc_ld_license_codes
             WHERE product_id = %d AND license_code1 <> '' AND license_status = '0'",
            $product_id
        ));
    }

    /**
     * Soglia del prodotto (id della variazione, se e' una variazione).
     */
    public static function threshold_for($product_id) {
        foreach (self::MAIN_CATEGORIES as $category) {
            if ((int) $product_id === (int) Booking_Redirect::get_code_product_id($category)) {
                return self::THRESHOLD_MAIN;
            }
        }
        return self::THRESHOLD_DEFAULT;
    }

    /**
     * Dopo una vendita: segnala il prodotto se e' sotto soglia.
     */
    public function check_after_sale($product_id, $name) {
        $free = self::count_free_codes($product_id);
        if ($free < self::threshold_for($product_id)) {
            $this->flag($product_id, $name, $free, false);
        }
    }

    /**
     * Il carrello ha bloccato un cliente: il prodotto ha 0 codici liberi.
     */
    public function report_blocked($product_id, $name) {
        $this->flag($product_id, $name, 0, true);
    }

    private function flag($product_id, $name, $free, $blocked) {
        $pending = get_option(self::OPTION_PENDING, array());
        if (!is_array($pending)) {
            $pending = array();
        }

        $was_blocked = !empty($pending[$product_id]['blocked']);
        $entry = array(
            'name'      => $name,
            'free'      => $free,
            'threshold' => self::threshold_for($product_id),
            'blocked'   => $blocked || $was_blocked,
        );

        // Il controllo del carrello gira a ogni visita della pagina: si scrive
        // l'opzione solo se cambia qualcosa.
        if (!isset($pending[$product_id]) || $pending[$product_id] !== $entry) {
            $pending[$product_id] = $entry;
            update_option(self::OPTION_PENDING, $pending, false);
        }

        if (get_option(self::OPTION_LAST_SENT) !== $this->today()) {
            $this->send_pending();
        } else {
            $this->schedule_tomorrow();
        }
    }

    /**
     * Manda in una sola email tutti i prodotti segnalati, con i conteggi di adesso:
     * quelli tornati sopra soglia nel frattempo (codici caricati) si tolgono.
     * Callback anche del job rimandato.
     */
    public function send_pending() {
        if (get_option(self::OPTION_LAST_SENT) === $this->today()) {
            // Gia' inviata oggi (job partito in ritardo, o due richieste insieme).
            $this->schedule_tomorrow();
            return;
        }

        $pending = get_option(self::OPTION_PENDING, array());
        if (!is_array($pending) || empty($pending)) {
            return;
        }

        $lines = array();
        foreach ($pending as $product_id => $entry) {
            $free = self::count_free_codes($product_id);
            if ($free >= $entry['threshold']) {
                continue;
            }
            $lines[] = sprintf(
                '- %s (id %d): %s - soglia %d%s',
                $entry['name'],
                $product_id,
                0 === $free ? 'ESAURITO, 0 codici liberi' : $free . ' codici liberi',
                $entry['threshold'],
                $entry['blocked'] ? ' - un cliente e\' stato bloccato nel carrello' : ''
            );
        }

        delete_option(self::OPTION_PENDING);

        if (empty($lines)) {
            return;
        }

        // Prima dell'invio: se wp_mail fallisce non si riprova a ogni vendita di oggi.
        update_option(self::OPTION_LAST_SENT, $this->today(), false);

        if (function_exists('wc_get_logger')) {
            wc_get_logger()->warning('Scorta codici bassa: ' . implode(' ', $lines), array('source' => 'skianet-codici'));
        }

        wp_mail(
            get_option('admin_email'),
            sprintf('Codici in esaurimento: %d prodott%s sotto soglia', count($lines), 1 === count($lines) ? 'o' : 'i'),
            "Questi prodotti hanno pochi codici liberi in WooCommerce License Delivery:\n\n"
            . implode("\n", $lines)
            . "\n\nUn prodotto senza codici liberi non si puo' comprare: il carrello blocca il cliente. "
            . "Caricare un nuovo blocco di codici (quello emesso da TermeGest per la categoria giusta) sul prodotto o sulla variazione indicata.\n\n"
            . "Soglie: " . self::THRESHOLD_MAIN . " per i biglietti principali (p1-p4), " . self::THRESHOLD_DEFAULT . " per gli altri. "
            . "Questa email parte al massimo una volta al giorno."
        );
    }

    private function schedule_tomorrow() {
        if (!function_exists('as_schedule_single_action') || as_next_scheduled_action(self::SCHEDULED_HOOK, array(), 'skianet')) {
            return;
        }
        $when = new DateTime('tomorrow', wp_timezone());
        $when->setTime(self::SEND_HOUR, 0);
        as_schedule_single_action($when->getTimestamp(), self::SCHEDULED_HOOK, array(), 'skianet');
    }

    private function today() {
        return (new DateTime('now', wp_timezone()))->format('Y-m-d');
    }
}
