<?php
/**
 * Configurazione del sito: marchio, email dello staff, testi e colori dell'email e
 * del PDF coupon, chiave TermeGest di setVenduto. Tutto in un posto, letto con
 * skianet_site(). Gli avvisi allo staff passano da skianet_mail_staff(), che sceglie
 * il destinatario in base all'ambiente.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Configurazione del sito.
 *
 * @return array{
 *     name: string,
 *     admin_email: string,
 *     header_image: string,
 *     pdf_title_rgb: int[],
 *     coupon_links_html: string,
 *     no_links_variations: int[],
 *     termegest_security_key: string
 * }
 */
function skianet_site(): array {
    return array(
        'name'                   => 'La Via Delle Terme',
        'admin_email'            => 'biglietti@laviadelleterme.it',
        'header_image'           => 'header-la-via-delle-terme.jpg',
        // Colore del titolo nel PDF coupon (RGB), #0074A0 come i link dell'email.
        'pdf_title_rgb'          => array(0, 116, 160),
        'coupon_links_html'      => "
            <p style='margin-top:60px;font-size:12px;'>Alcuni link utili: <br>
            Solo per i coupon di ingresso SPA, la prenotazione è obbligatoria al seguente link:
            <a href='https://www.termegest.it/prenota.aspx' target='_blank' style='color:#0074A0; text-decoration:underline;'>termegest.it/prenota.aspx</a>.<br>
            Il coupon è prorogabile di 90 giorni con supplemento al link:
            <a href='https://laviadelleterme.it/shop/proroghe/' target='_blank' style='color:#0074A0; text-decoration:underline;'>laviadelleterme.it/shop/proroghe/</a>
            </p>
        ",
        // Variazioni per cui l'email non mostra i link utili.
        'no_links_variations'    => array(28747, 1677, 1678, 1690, 392, 393, 394, 1907, 1908, 1637, 1639, 1640, 21800),
        'termegest_security_key' => 'qpoz79nt1z3p2vcllpt2iqnz66c7zk3',
    );
}

/**
 * Destinatario degli avvisi automatici allo staff: codici esauriti, scorta bassa,
 * prenotazioni non create su TermeGest.
 *
 * - In produzione e in locale: skianet_site()['admin_email'] (in locale finisce in
 *   Mailpit, nessuna email esce davvero).
 * - Altrove (staging2): solo l'indirizzo della costante SKIANET_EMAIL_STAFF nel
 *   wp-config, se c'e'; senza, stringa vuota e l'avviso non parte. Staging2 spedisce
 *   davvero e ha 20 codici finti per prodotto, quindi ogni ordine di prova farebbe
 *   partire "Codici in esaurimento" verso la casella vera del cliente.
 *
 * La costante, se definita, vale in ogni ambiente.
 */
function skianet_staff_email(): string {
    if (\defined('SKIANET_EMAIL_STAFF')) {
        return is_email(SKIANET_EMAIL_STAFF) ? (string) SKIANET_EMAIL_STAFF : '';
    }

    $environment = wp_get_environment_type();
    if ('production' === $environment || 'local' === $environment) {
        return skianet_site()['admin_email'];
    }

    return '';
}

/**
 * Manda un avviso (testo semplice) allo staff. Se l'ambiente non ha un destinatario
 * (vedi skianet_staff_email()) non parte nulla e resta una riga nel log "skianet-staff".
 */
function skianet_mail_staff(string $subject, string $message): bool {
    $recipient = skianet_staff_email();

    if ('' === $recipient) {
        if (\function_exists('wc_get_logger')) {
            wc_get_logger()->info(
                sprintf('Avviso non inviato (ambiente %s senza un SKIANET_EMAIL_STAFF valido): %s', wp_get_environment_type(), $subject),
                array('source' => 'skianet-staff')
            );
        }
        return false;
    }

    return wp_mail($recipient, $subject, $message);
}
