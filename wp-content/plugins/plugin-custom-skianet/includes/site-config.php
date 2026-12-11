<?php
/**
 * Configurazione del sito: marchio, email admin, testi e colori dell'email e del
 * PDF coupon, chiave TermeGest di setVenduto. Tutto in un posto, letto con
 * skianet_site().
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
