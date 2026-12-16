<?php
/**
 * Header del sito
 *
 * Il template è un Header di Elementor Pro (copia in design/intestazione/): qui ci sono
 * l'aspetto e il pannello del menu su telefono e tablet. Tutto è sotto la classe
 * "intestazione" del contenitore, quindi dove c'è ancora l'header precedente questo
 * modulo non cambia nulla.
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

add_action( 'wp_enqueue_scripts', function () {
	laviadelleterme_enqueue_style( 'intestazione-style', 'features/intestazione/intestazione.css', [ 'hello-elementor-child-style' ] );
	laviadelleterme_enqueue_script( 'intestazione-script', 'features/intestazione/intestazione.js' );
}, 20 );

/**
 * "Strutture" nel menu non ha una pagina sua, e un link senza href non si raggiunge con
 * Tab: da tastiera le tre strutture erano irraggiungibili. Il click su "#" lo gestisce
 * già lo script dei menu di Elementor, che apre la tendina.
 */
add_filter( 'nav_menu_link_attributes', function ( $atts, $item ) {
	if ( empty( $atts['href'] ) && in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
		$atts['href'] = '#';
	}

	return $atts;
}, 10, 2 );
