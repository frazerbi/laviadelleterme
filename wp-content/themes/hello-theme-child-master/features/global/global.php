<?php
/**
 * Asset presenti su tutto il sito
 *
 * Header, footer, menu mobile e off-canvas, script.js, carosello immagini di Elementor, notice
 * WooCommerce e mini carrello dell'header. Stanno qui e non in un modulo di pagina
 * perché il markup che stilano lo stampano Elementor o WooCommerce su qualsiasi
 * pagina: non c'è un conditional tag su cui restringere l'enqueue.
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

add_action( 'wp_enqueue_scripts', function () {
	laviadelleterme_enqueue_style( 'custom-style-menu', 'features/global/mobile-menu.css', [ 'hello-elementor-child-style' ] );

	// Larghezza e margini dell'header, in linea con il contenuto della pagina.
	laviadelleterme_enqueue_style( 'header-style', 'features/global/header.css', [ 'hello-elementor-child-style' ] );

	// Footer: il template è in Elementor (design/footer/), qui lo stile delle sue classi.
	laviadelleterme_enqueue_style( 'footer-style', 'features/global/footer.css', [ 'hello-elementor-child-style' ] );

	// Caroselli immagini di Elementor: il markup lo stampa il widget, quindi può
	// comparire su qualsiasi pagina.
	laviadelleterme_enqueue_style( 'elementor-carousel-style', 'features/global/elementor-carousel.css', [ 'hello-elementor-child-style' ] );

	laviadelleterme_enqueue_script( 'custom-js', 'features/global/script.js' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	// Notice WooCommerce (errore / info / conferma): compaiono su carrello, checkout,
	// order-pay, my-account e pagine prodotto, quindi lo stile è caricato ovunque.
	// Dipende da shop-style per essere stampato dopo: `.cont-prodotti a.button` e
	// `.woocommerce-message a.button` pesano entrambi (0,2,1) e deve vincere il notice.
	laviadelleterme_enqueue_style( 'wc-notices-style', 'features/global/wc-notices.css', [ 'shop-style' ] );

	// Mini carrello del widget Menu Cart di Elementor Pro: sta nell'header, quindi
	// è su tutte le pagine.
	laviadelleterme_enqueue_style( 'mini-cart-style', 'features/global/mini-cart.css', [ 'hello-elementor-child-style' ] );
}, 20 );
