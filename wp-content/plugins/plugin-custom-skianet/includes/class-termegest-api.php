<?php
/**
 * Wrapper API TermeGest
 * Gestisce tutte le chiamate SOAP all'API TermeGest
 */

if (!defined('ABSPATH')) {
    exit;
}

use TermeGest\Type\AnyXML;
use TermeGestGetReserv\TermeGestGetReservClientFactory;
use TermeGestGetReserv\Type\GetDisponibilita;
use TermeGestGetReserv\Type\GetDisponibilitaGiornoFascia;
use TermeGestGetReserv\Type\GetDisponibilitaById;
use TermeGestGetReserv\Type\SetPrenotazione;
use TermeGestSetInfo\TermeGestSetInfoClientFactory;
use TermeGestSetInfo\Type\SetVenduto;

class TermeGest_API {

    /**
     * Istanza singleton
     */
    private static $instance = null;
    
    /**
     * Client SOAP GetReserv (cached)
     */
    private $client_get_reserv = null;
    
    /**
     * Client SOAP SetInfo (cached)
     */
    private $client_set_info = null;
    
    /**
     * WSDL URLs
     */
    private const WSDL_GET_RESERV = 'https://www.termegest.it/getReserv.asmx?WSDL';
    private const WSDL_SET_INFO = 'https://www.termegest.it/setinfo.asmx?WSDL';
    // La chiave di setVenduto dipende dal sito: skianet_site()['termegest_security_key'].

    /**
     * Le due scritture, setVenduto e setPrenotazione, non partono: tornano un
     * esito positivo finto. Vale sempre in locale (WP_ENVIRONMENT_TYPE =
     * 'local', l'ambiente DDEV) e, altrove, solo con
     * define( 'SKIANET_TERMEGEST_SIMULATO', true ) nel wp-config: e' il caso di
     * staging2, la cui copia della produzione ha codici finti. Senza questo blocco
     * un ordine di prova manderebbe a TermeGest, con la chiave di produzione, i
     * codici e i dati del cliente, e potrebbe occupare un posto vero in una
     * fascia oraria. Le letture (getDisponibilita*) invece passano, cosi' il
     * calendario mostra la disponibilita' vera.
     *
     * Non si guarda WP_ENVIRONMENT_TYPE = 'staging': e' anche il default che
     * plugin-custom-skianet.php mette sui siti che non la dichiarano, e su un
     * sito vero spegnerebbe le vendite su TermeGest senza un errore.
     */
    public static function is_simulated(): bool {
        if (\defined('WP_ENVIRONMENT_TYPE') && 'local' === WP_ENVIRONMENT_TYPE) {
            return true;
        }

        return \defined('SKIANET_TERMEGEST_SIMULATO') && true === SKIANET_TERMEGEST_SIMULATO;
    }

    /**
     * Esito finto di una scrittura simulata, con i parametri nel log
     * "termegest-simulato" (WooCommerce → Stato → Log) per controllare cosa
     * sarebbe partito.
     *
     * @return array{status: bool, message: string}
     */
    private function simulated_result(string $method, array $parameters): array {
        unset($parameters['security'], $parameters['protection']);

        if (\function_exists('wc_get_logger')) {
            wc_get_logger()->info(
                $method . ' SIMULATO: ' . wp_json_encode($parameters),
                ['source' => 'termegest-simulato']
            );
        }

        return ['status' => true, 'message' => 'SIMULATO (ambiente di prova): nessuna chiamata a TermeGest'];
    }

    /**
     * Ottieni istanza singleton
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Costruttore privato
     */
    private function __construct() {
    }

    /**
     * Esegue una chiamata SOAP ritentando solo sugli errori cURL che falliscono
     * prima che la richiesta parta (DNS/connessione) - mai su un timeout, per
     * evitare di rieseguire un'operazione che potrebbe già essere arrivata al server.
     */
    private function call_with_retry(callable $call, int $max_attempts = 3) {
        $attempt = 0;
        do {
            $attempt++;
            try {
                return $call();
            } catch (Exception $exception) {
                $is_pre_send_curl_error = (bool) preg_match('/cURL error (5|6|7):/', $exception->getMessage());
                if (!$is_pre_send_curl_error || $attempt >= $max_attempts) {
                    throw $exception;
                }
                // Pausa breve e crescente: questo retry gira dentro
                // woocommerce_payment_complete, cioe' nella richiesta di
                // checkout del cliente, moltiplicata per il numero di codici.
                usleep(200000 * $attempt);
            }
        } while ($attempt < $max_attempts);
    }

    /**
     * Ottieni client GetReserv (cached per performance)
     */
    private function get_reserv_client() {
        if (null === $this->client_get_reserv) {
            $this->client_get_reserv = TermeGestGetReservClientFactory::factory(self::WSDL_GET_RESERV);
        }
        return $this->client_get_reserv;
    }

    /**
     * Ottieni client SetInfo (cached per performance)
     */
    private function get_set_info_client() {
        if (null === $this->client_set_info) {
            $this->client_set_info = TermeGestSetInfoClientFactory::factory(self::WSDL_SET_INFO);
        }
        return $this->client_set_info;
    }

    /**
     * Verifica disponibilità per giorno specifico
     * 
     * @param int $day Giorno del mese
     * @param int $month Mese
     * @param int $year Anno
     * @param string $location Codice location
     * @return array Array di oggetti disponibilità
     */
    public function get_disponibilita_by_day(int $day, int $month, int $year, string $location): array {
        try {
            // Cripta location
            $encryption = TermeGest_Encryption::get_instance();
            $encrypted_location = $encryption->encrypt($location);
            
            if (empty($encrypted_location)) {
                return [];
            }
            
            // Chiamata SOAP
            $response = $this->get_reserv_client()->getDisponibilitaGiornoFascia(
                new GetDisponibilitaGiornoFascia($year, $month, $day, $encrypted_location)
            );

            $disponibilita_result = $response->getGetDisponibilitaGiornoFasciaResult();
            
            if ($disponibilita_result === null) {
                return [];
            }

            $raw_response = $disponibilita_result->getAny();
            if ($raw_response === null) {
                return [];
            }
            
            $result = (new AnyXML($raw_response))->convertXmlToPhpObject();
            
            if (!is_array($result) || empty($result)) {
                return [];
            }
         
            return $result;

        } catch (Throwable $throwable) {
            return [];
        }
    }

    /**
     * Ottieni disponibilità per mese
     * 
     * @param int $month Mese
     * @param int $year Anno
     * @param string $categoria Categoria (es: "P1,P2")
     * @param string $location Codice location
     * @return array Array di oggetti Disponibilita
     */
    public function get_disponibilita(int $month, int $year, string $categoria, string $location): array {
        try {
            $response = $this->get_reserv_client()->getDisponibilita(
                new GetDisponibilita($year, $month, $categoria, $location)
            );

            $any = $response->getGetDisponibilitaResult()?->getAny();

            if ($any === null) {
                return [];
            }


            return (new AnyXML($any))->convertXmlToPhpObject();
        } catch (Throwable $throwable) {
            return [];
        }
    }

    /**
     * Ottieni disponibilità per ID fascia
     * 
     * @param int $id ID disponibilità
     * @param string $location Codice location
     * @param string $categoria Categoria
     * @return int Numero posti disponibili
     */
    public function get_disponibilita_by_id(int $id, string $location, string $categoria): int {
        if ($id === 0 || empty($id)) {
            return 0;
        }

        try {
            $response = $this->get_reserv_client()->getDisponibilitaById(
                new GetDisponibilitaById($id, $categoria, $location)
            );

            return $response->getGetDisponibilitaByIdResult();

        } catch (Exception $exception) {
            return 0;
        }
    }

    /**
     * Crea prenotazione su TermeGest
     * 
     * @return array{status: bool, message: string}
     */
    public function set_prenotazione(
        int $idDisponibilita,
        string $codice,
        string $cognome,
        string $nome,
        string $telefono,
        string $note,
        string $provincia,
        bool $uomodonna,
        string $email,
        bool $allInclusive,
        string $categoria,
        string $codControllo,
        string $protection
    ): array {
        $parameters = [
            'idDisponibilita' => $idDisponibilita,
            'codice' => $codice,
            'Cognome' => $cognome,
            'Nome' => $nome,
            'Telefono' => $telefono,
            'Note' => $note,
            'Provincia' => $provincia,
            'uomodonna' => $uomodonna,
            'Email' => $email,
            'AllInclusive' => $allInclusive,
            'Categoria' => $categoria,
            'CodControllo' => $codControllo,
            'protection' => $protection,
        ];

        if (self::is_simulated()) {
            return $this->simulated_result('setPrenotazione', $parameters);
        }

        try {
            $response = $this->call_with_retry(fn () => $this->get_reserv_client()->setPrenotazione(
                new SetPrenotazione(...array_values($parameters))
            ));

            return [
                'status' => $response->getSetPrenotazioneResult(), 
                'message' => $response->getErrMsg()
            ];
        } catch (Exception $exception) {
            return ['status' => false, 'message' => $exception->getMessage()];
        }
    }

    /**
     * Marca codice come venduto su TermeGest
     * 
     * @param string $codice Codice licenza
     * @param float $prezzo Prezzo
     * @param string $nome Nome cliente
     * @param string $email Email cliente
     * @return string Risultato operazione
     */
    public function set_venduto(string $codice, float $prezzo, string $nome, string $email): array {
        if (self::is_simulated()) {
            return $this->simulated_result('setVenduto', compact('codice', 'prezzo', 'nome', 'email'));
        }

        $security = skianet_site()['termegest_security_key'];

        // Su termeshop la chiave arriva solo dal wp-config: senza, meglio un errore
        // che finisce nella nota dell'ordine che un setVenduto col canale sbagliato.
        if ('' === $security) {
            return ['status' => false, 'message' => 'Chiave TermeGest non configurata (SKIANET_TERMEGEST_SECURITY_KEY in wp-config.php).'];
        }

        $parameters = [
            'codice' => $codice,
            'prezzo' => $prezzo,
            'nome' => $nome,
            'email' => $email,
            'security' => $security,
        ];

        try {
            $response = $this->call_with_retry(fn () => $this->get_set_info_client()->setVenduto(
                new SetVenduto(
                    $parameters['codice'],
                    $parameters['prezzo'],
                    $parameters['nome'],
                    $parameters['email'],
                    $parameters['security']
                )
            ));

            return [
                'status' => true,
                'message' => (string) $response->getSetVendutoResult(),
            ];
        } catch (Exception $exception) {
            return ['status' => false, 'message' => $exception->getMessage()];
        }
    }
}