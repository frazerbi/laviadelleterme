<?php
/**
 * Gestisce la sincronizzazione completa con l'API TermeGest
 * - Prodotti CON prenotazione: invia setVenduto + setPrenotazione
 * - Prodotti SENZA prenotazione: invia solo setVenduto
 */

// Previeni accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class Booking_TermeGest_Sync {

    /**
     * Istanza singleton
     */
    private static $instance = null;

    /**
     * Prenotazioni non create nell'ordine in corso di sync: una voce per codice
     * rimasto senza posto, raccolte per mandare una sola email a fine ordine.
     */
    private $booking_failures = array();

    /**
     * Ottieni l'istanza della classe
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Costruttore
     */
    private function __construct() {
        // Costruttore vuoto
    }

    /**
     * Sincronizza tutti i prodotti dell'ordine con TermeGest
     */
    public function sync_order_to_termegest($order_id) {
        
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        // Verifica funzioni API disponibili
        if (!function_exists('skianet_termegest_set_venduto')) {
            return;
        }
        
        $has_prenotazione_function = function_exists('skianet_termegest_set_prenotazione');

        // In locale e su staging2 le note "sincronizzati" qui sotto sono vere solo
        // a meta': le chiamate sono simulate da TermeGest_API. Lo si dice sull'ordine.
        if (TermeGest_API::is_simulated()) {
            $order->add_order_note('TermeGest SIMULATO (ambiente di prova): setVenduto e setPrenotazione non sono stati inviati. Parametri nel log "termegest-simulato".');
        }

        $this->booking_failures = array();

        // Processa TUTTI gli items dell'ordine
        foreach ($order->get_items() as $item) {
            if ($item->get_meta('_booking_id')) {
                $this->sync_booking_item($order, $item, $has_prenotazione_function);
            } else {
                $this->sync_nonbooking_item($order, $item);
            }
        }

        if (!empty($this->booking_failures)) {
            $this->report_booking_failures($order, $this->booking_failures);
        }
        $this->booking_failures = array();
    }

    /**
     * Sincronizza item CON prenotazione (setVenduto + setPrenotazione)
     */
    private function sync_booking_item($order, $item, $has_prenotazione_function) {
        // Recupera codici direttamente dal DB (usa_db_query = true).
        // La lettura da order item meta (_license_code_ids) fallisce perché WC License
        // Delivery scrive su wc_ld_license_codes bypassando la WP object cache,
        // quindi l'oggetto WC_Order_Item in memoria risulta ancora vuoto nella stessa request.
        $codes = Booking_Cart_Handler::get_item_license_codes($item);

        if (empty($codes)) {
            $order->add_order_note("ERRORE: Nessun codice per " . $item->get_name());
            return;
        }
        
        // Recupera dati prenotazione
        $booking_data = Booking_Cart_Handler::get_booking_data_from_order_item($item);
        
        // Invia codici con prenotazione
        $results = $this->send_booking_codes($order, $item, $codes, $booking_data, $has_prenotazione_function);

        foreach ($results['failed'] ?? array() as $failure) {
            $this->booking_failures[] = array(
                'item' => $item->get_name(),
                'location' => $booking_data['location_name'],
                'date' => $booking_data['booking_date'],
                'time_slot' => $booking_data['time_slot_label'],
                'fascia_id' => $booking_data['fascia_id'],
                'category' => is_array($booking_data['categorie']) ? implode(',', $booking_data['categorie']) : (string) $booking_data['categorie'],
            ) + $failure;
        }
        
        // Log risultati
        $this->log_sync_results($order, $item, $results, true);
    }

    /**
     * Sincronizza item SENZA prenotazione (solo setVenduto)
     */
    private function sync_nonbooking_item($order, $item) {
        // Recupera codici
        $codes = Booking_Cart_Handler::get_item_license_codes($item);
        
        if (empty($codes)) {
            // Stessa nota del ramo con prenotazione: senza codici il setVenduto non
            // parte, ma nulla fallisce in modo visibile - l'ordine resta pagato e
            // sincronizzato solo a meta'. Con i codici esauriti in magazzino, e'
            // questa nota l'unico posto in cui te ne accorgi.
            $order->add_order_note("ERRORE: Nessun codice per " . $item->get_name() . " - setVenduto non inviato.");
            return;
        }

        // Recupera dati cliente
        $customer = $this->get_customer_data($order);

        // Calcola prezzo per codice
        $price_per_code = $this->calculate_price_per_code($item, $item->get_quantity());
        
        // Invia codici
        $results = array('venduto_success' => 0, 'venduto_error' => 0, 'venduto_messages' => array());
        
        foreach ($codes as $index => $code) {
            $venduto_result = $this->send_venduto($code, $price_per_code, $customer['name'], $customer['email']);

            if ($venduto_result['status']) {
                $results['venduto_success']++;
            } else {
                $results['venduto_error']++;
                $results['venduto_messages'][] = $venduto_result['message'];
            }
        }
        
        // Log risultati
        $this->log_sync_results($order, $item, $results, false);
    }

    /**
     * Invia codici con prenotazione (setVenduto + setPrenotazione)
     */
    private function send_booking_codes($order, $item, $codes, $booking_data, $has_prenotazione_function) {
        $order_id = $order->get_id();
        
        // Recupera dati cliente
        $customer = $this->get_customer_data($order);
        
        // Cripta location per protection
        $encryption = TermeGest_Encryption::get_instance();
        $protection = $encryption->encrypt($booking_data['location_name']);

        if (empty($protection)) {
            // Nessuna chiamata parte: senza questa voce la riga resterebbe senza
            // nota e senza avviso, con l'ordine comunque "Booked".
            $order->add_order_note('ERRORE: impossibile cifrare la struttura "' . $booking_data['location_name'] . '" per ' . $item->get_name() . ' - setVenduto e setPrenotazione non inviati.');
            $failed = array();
            foreach ($codes as $code) {
                $failed[] = array('code' => $code, 'step' => 'cifratura struttura', 'message' => 'protection vuoto, nessuna chiamata inviata');
            }
            return array(
                'venduto_success' => 0,
                'venduto_error' => 0,
                'prenotazione_success' => 0,
                'prenotazione_error' => 0,
                'failed' => $failed
            );
        }
        

        // Calcola prezzo per codice
        $price_per_code = $this->calculate_price_per_code($item, count($codes));
        
        $results = array(
            'venduto_success' => 0,
            'venduto_error' => 0,
            'venduto_messages' => array(),
            'prenotazione_success' => 0,
            'prenotazione_error' => 0,
            'prenotazione_messages' => array(),
            // Codici rimasti senza prenotazione, per l'email all'admin.
            'failed' => array()
        );
        
        // Determina sesso ospiti (primi X = maschi, restanti = femmine)
        $num_male = (int)$booking_data['num_male'];
        
        $order_notes = $order->get_customer_note();
        if (empty($order_notes)) {
            $order_notes = "Prenotazione online - Ordine #{$order_id}";
        }

        foreach ($codes as $index => $code) {
            $is_male = $index < $num_male;
            
            
            // STEP 1: setVenduto
            $venduto_result = $this->send_venduto($code, $price_per_code, $customer['name'], $customer['email']);

            if ($venduto_result['status']) {
                $results['venduto_success']++;
                
                // STEP 2: setPrenotazione
                if ($has_prenotazione_function) {
                    $prenotazione_result = $this->send_prenotazione(
                        $code,
                        $booking_data,
                        $customer,
                        $is_male,
                        $protection,
                        $order_id,
                        $order_notes
                    );
                    
                    if ($prenotazione_result['status']) {
                        $results['prenotazione_success']++;
                    } else {
                        $results['prenotazione_error']++;
                        $results['prenotazione_messages'][] = $prenotazione_result['message'];
                        $results['failed'][] = array('code' => $code, 'step' => 'setPrenotazione', 'message' => $prenotazione_result['message']);
                    }
                }
                
            } else {
                // setPrenotazione non parte: anche questo codice resta senza posto.
                $results['venduto_error']++;
                $results['venduto_messages'][] = $venduto_result['message'];
                $results['failed'][] = array('code' => $code, 'step' => 'setVenduto', 'message' => $venduto_result['message']);
            }
        }
        
        return $results;
    }

    /**
     * Invia setVenduto
     */
    private function send_venduto($code, $price, $customer_name, $customer_email) {
        try {
            // set_venduto ritorna array{status, message}: status e' true solo se
            // TermeGest risponde "AGGIORNATI: 1" (TermeGest_API::parse_venduto_result());
            // altrimenti message contiene il motivo o l'errore SOAP.
            return skianet_termegest_set_venduto(
                $code,
                $price,
                $customer_name,
                $customer_email
            );

        } catch (Exception $e) {
            return array('status' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * Invia setPrenotazione
     *
     * @return array{status: bool, message: string} message e' l'ErrMsg di
     *         TermeGest (o l'eccezione SOAP): finisce nella nota d'ordine, perche'
     *         senza non si sa perche' la prenotazione e' stata rifiutata.
     */
    private function send_prenotazione($code, $booking_data, $customer, $is_male, $protection, $order_id, $order_notes) {
        
            // Estrai categoria validata (sempre array tipo ['p3'])
            $categoria = is_array($booking_data['categorie'])
                ? $booking_data['categorie'][0]
                : $booking_data['categorie'];

            $allInclusive = in_array(strtolower($categoria), array('p3', 'p4'), true);

            // Log parametri per debug
            
        try {
            $response = skianet_termegest_set_prenotazione(
                (int)$booking_data['fascia_id'],
                $code,
                $customer['last_name'],
                $customer['first_name'],
                $customer['phone'],
                $order_notes,
                $customer['state'],
                $is_male,
                $customer['email'],
                $allInclusive,
                $categoria,
                '',
                $protection
            );
            
            $message = trim((string) ($response['message'] ?? ''));

            return array(
                'status' => (bool) $response['status'],
                'message' => '' === $message ? 'nessun messaggio da TermeGest' : $message,
            );

        } catch (Exception $e) {
            return array('status' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * Log ed email all'amministratore per le prenotazioni non create.
     *
     * L'ordine arriva comunque su "booked" e il cliente riceve la conferma
     * (Booking_Order_Status e Booking_Email_Notification guardano solo
     * _booking_id), ma su TermeGest quei codici non hanno un posto nella fascia:
     * senza un avviso lo si scopre quando il cliente si presenta. Stesso schema
     * di Booking_Code_Assignment::report_missing_codes().
     */
    private function report_booking_failures($order, array $failures) {
        $order_id = $order->get_id();

        $lines = array();
        $groups = array();
        foreach ($failures as $failure) {
            $key = $failure['item'] . '|' . $failure['date'] . '|' . $failure['fascia_id'];
            if (!isset($groups[$key])) {
                $groups[$key] = array(
                    'header' => sprintf(
                        "%s\n  Struttura: %s - Data: %s - Orario: %s (fascia %s, categoria %s)",
                        $failure['item'],
                        $failure['location'] ?: '?',
                        $failure['date'] ?: '?',
                        $failure['time_slot'] ?: '?',
                        $failure['fascia_id'] ?: '?',
                        $failure['category'] ?: '?'
                    ),
                    'codes' => array(),
                );
            }
            $groups[$key]['codes'][] = sprintf('  - %s: %s fallito - %s', $failure['code'], $failure['step'], $failure['message']);
        }
        foreach ($groups as $group) {
            $lines[] = $group['header'] . "\n" . implode("\n", $group['codes']);
        }

        if (function_exists('wc_get_logger')) {
            wc_get_logger()->error(
                sprintf('Ordine #%d: %d prenotazioni non create su TermeGest. %s', $order_id, count($failures), implode(' || ', $lines)),
                array('source' => 'skianet-termegest')
            );
        }

        // Il testo non dice di prenotare a mano e basta: con un timeout la chiamata
        // puo' essere arrivata a TermeGest anche se qui risulta fallita, e una seconda
        // prenotazione a mano occuperebbe un altro posto nella fascia.
        $sent = skianet_mail_staff(
            sprintf('Ordine #%d: prenotazione non registrata su TermeGest', $order_id),
            sprintf(
                "L'ordine #%d e' stato pagato e il cliente riceve comunque l'email di conferma, ma %d prenotazioni non risultano create su TermeGest:\n\n%s\n\n"
                . "Cliente: %s %s - %s - %s\n\n"
                . "Per ogni codice elencato, controllare prima su TermeGest se ha gia' una prenotazione: se la chiamata e' andata in timeout puo' essere arrivata lo stesso. "
                . "Solo se non ce l'ha, prenotarlo a mano (se il setVenduto e' fallito, segnare anche il codice come venduto) oppure contattare il cliente.\n\n%s",
                $order_id,
                count($failures),
                implode("\n\n", $lines),
                $order->get_billing_first_name(),
                $order->get_billing_last_name(),
                $order->get_billing_email(),
                $order->get_billing_phone(),
                $order->get_edit_order_url()
            )
        );

        $order->add_order_note(sprintf(
            $sent
                ? 'Email allo staff: %d prenotazioni non create su TermeGest.'
                : 'ATTENZIONE: %d prenotazioni non create su TermeGest, email allo staff non inviata (vedi log "skianet-termegest").',
            count($failures)
        ));
    }

    /**
     * Recupera dati cliente dall'ordine
     */
    private function get_customer_data($order) {
        $user = wp_get_current_user();
        
        return array(
            'name' => $user && $user->exists() ? 
                $user->user_login : 
                $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
            'email' => $user && $user->exists() ? 
                $user->user_email : 
                $order->get_billing_email(),
            'first_name' => $order->get_billing_first_name(),
            'last_name' => $order->get_billing_last_name(),
            'phone' => $order->get_billing_phone(),
            'state' => $order->get_billing_state(),
            'city' => $order->get_billing_city(),
            'postcode' => $order->get_billing_postcode()
        );
    }

    /**
     * Calcola prezzo per singolo codice
     */
    private function calculate_price_per_code($item, $divisor) {
        $item_total = $item->get_total();
        return $divisor > 0 ? ($item_total / $divisor) : $item_total;
    }

    /**
     * Log risultati sync
     */
    private function log_sync_results($order, $item, $results, $is_booking) {
        // Primi errori TermeGest (deduplicati) da allegare alla nota, se ce ne sono.
        $error_detail = '';
        $messages = array_filter(array_unique($results['venduto_messages'] ?? array()));
        if (!empty($messages)) {
            $error_detail = ' - TermeGest: ' . implode(' | ', array_slice($messages, 0, 3));
        }
        $prenotazione_messages = array_filter(array_unique($results['prenotazione_messages'] ?? array()));
        if (!empty($prenotazione_messages)) {
            $error_detail .= ' - TermeGest setPrenotazione: ' . implode(' | ', array_slice($prenotazione_messages, 0, 3));
        }

        if ($is_booking) {
            // Risultati con prenotazione
            $total_venduto = $results['venduto_success'] + $results['venduto_error'];
            $total_prenotazione = $results['prenotazione_success'] + $results['prenotazione_error'];
            
            if ($results['venduto_success'] > 0) {
                $order->add_order_note(
                    sprintf(
                        'TermeGest setVenduto: %d/%d codici sincronizzati per %s',
                        $results['venduto_success'],
                        $total_venduto,
                        $item->get_name()
                    )
                );
            }
            
            if ($results['prenotazione_success'] > 0) {
                $order->add_order_note(
                    sprintf(
                        'TermeGest setPrenotazione: %d/%d prenotazioni create per %s',
                        $results['prenotazione_success'],
                        $total_prenotazione,
                        $item->get_name()
                    )
                );
            }
            
            if ($results['venduto_error'] > 0 || $results['prenotazione_error'] > 0) {
                $order->add_order_note(
                    sprintf(
                        'ATTENZIONE: Errori sync per %s - Venduto: %d errori, Prenotazione: %d errori%s',
                        $item->get_name(),
                        $results['venduto_error'],
                        $results['prenotazione_error'],
                        $error_detail
                    )
                );
            }
            
        } else {
            // Risultati senza prenotazione
            $total = $results['venduto_success'] + $results['venduto_error'];
            
            if ($results['venduto_success'] > 0) {
                $order->add_order_note(
                    sprintf(
                        'TermeGest: %d/%d codici sincronizzati per %s',
                        $results['venduto_success'],
                        $total,
                        $item->get_name()
                    )
                );
            }
            
            if ($results['venduto_error'] > 0) {
                $order->add_order_note(
                    sprintf(
                        'ATTENZIONE: %d/%d codici NON sincronizzati per %s%s',
                        $results['venduto_error'],
                        $total,
                        $item->get_name(),
                        $error_detail
                    )
                );
            }
        }
    }

}