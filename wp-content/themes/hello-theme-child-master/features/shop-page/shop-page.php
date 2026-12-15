<?php
/**
 * Pagina shop: "Regala un coupon"
 *
 * La pagina è un template Elementor (tipo "Archivio prodotti", condizione "Pagina negozio"):
 * testi, card, link e prezzi si modificano nell'editor. I prezzi sono il tag dinamico
 * "Prezzo prodotto" di Elementor Pro, che legge il prodotto o la variazione da WooCommerce.
 * Qui c'è solo quello che l'editor non fa:
 *   - l'aspetto delle card ripetute e del selettore dei giorni (shop-page.css);
 *   - la scelta "Festività natalizie", che si vede solo in stagione;
 *   - il link che apre una scheda del selettore (shop-page.js).
 *
 * Una copia del template è in design/shop/template-shop.json.
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Stagione dei biglietti natalizi (mese-giorno, estremi compresi): da fine novembre
// all'ultimo giorno in cui valgono. A cavallo dell'anno.
const LAVIADELLETERME_FESTIVITA_DAL = '11-25';
const LAVIADELLETERME_FESTIVITA_AL  = '01-06';

// Classe CSS da dare, nell'editor, a ciò che si deve vedere solo in stagione.
const LAVIADELLETERME_FESTIVITA_CLASSE = 'solo-festivita';

add_action( 'wp_enqueue_scripts', function () {
	if ( ! class_exists( 'WooCommerce' ) || ! is_shop() ) {
		return;
	}

	laviadelleterme_enqueue_style( 'shop-page-style', 'features/shop-page/shop-page.css', [ 'hello-elementor-child-style' ] );
	laviadelleterme_enqueue_script( 'shop-page-script', 'features/shop-page/shop-page.js' );
}, 20 );

// Nell'editor il template non è la pagina negozio (is_shop() è falso): senza questo
// foglio le card si vedrebbero senza stile.
add_action( 'elementor/preview/enqueue_styles', function () {
	laviadelleterme_enqueue_style( 'shop-page-style', 'features/shop-page/shop-page.css' );
} );

/**
 * @return bool
 */
function laviadelleterme_is_stagione_festivita() {
	$oggi = wp_date( 'm-d' );

	return $oggi >= LAVIADELLETERME_FESTIVITA_DAL || $oggi <= LAVIADELLETERME_FESTIVITA_AL;
}

/**
 * Toglie dagli elementi Elementor quelli con la classe "solo-festivita". Se l'elemento è il
 * contenuto di una scheda (widget Schede), toglie anche la sua etichetta: le due liste si
 * corrispondono per posizione, e Elementor non ha una condizione sulla singola scheda.
 *
 * @param array $elements
 * @return array
 */
function laviadelleterme_togli_festivita( $elements ) {
	foreach ( $elements as &$element ) {
		if ( empty( $element['elements'] ) ) {
			continue;
		}

		foreach ( $element['elements'] as $i => $figlio ) {
			// I contenitori salvano le classi in css_classes, i widget in _css_classes.
			$settings = $figlio['settings'] ?? [];
			$classi   = ( $settings['css_classes'] ?? '' ) . ' ' . ( $settings['_css_classes'] ?? '' );

			if ( ! in_array( LAVIADELLETERME_FESTIVITA_CLASSE, explode( ' ', $classi ), true ) ) {
				continue;
			}

			unset( $element['elements'][ $i ] );

			if ( 'nested-tabs' === ( $element['widgetType'] ?? '' ) ) {
				unset( $element['settings']['tabs'][ $i ] );
			}
		}

		$element['elements'] = laviadelleterme_togli_festivita( array_values( $element['elements'] ) );

		if ( isset( $element['settings']['tabs'] ) && is_array( $element['settings']['tabs'] ) ) {
			$element['settings']['tabs'] = array_values( $element['settings']['tabs'] );
		}
	}

	return $elements;
}

// L'HTML può restare in cache (Element Caching di Elementor, cache di pagina): il giorno
// del cambio di stagione la scheda può comparire o sparire con qualche ora di ritardo.
add_filter( 'elementor/frontend/builder_content_data', function ( $data ) {
	if ( ! is_array( $data ) || ! function_exists( 'is_shop' ) || ! is_shop() || laviadelleterme_is_stagione_festivita() ) {
		return $data;
	}

	return laviadelleterme_togli_festivita( $data );
} );

// Categorie e tag prodotto non sono linkati nel sito ma stanno nella sitemap: usano lo stesso
// template della pagina shop e ne sarebbero una copia senza stile.
add_action( 'template_redirect', function () {
	if ( ! class_exists( 'WooCommerce' ) || ! is_product_taxonomy() || is_feed() ) {
		return;
	}

	wp_safe_redirect( wc_get_page_permalink( 'shop' ), 301 );
	exit;
} );
