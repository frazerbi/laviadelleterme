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

/**
 * Nome e iniziali del cliente collegato, o stringhe vuote se il profilo non ha un nome.
 * L'email non si usa: darebbe lettere senza senso.
 *
 * @return array{nome: string, iniziali: string}
 */
function laviadelleterme_intestazione_cliente() {
	$utente  = wp_get_current_user();
	$nome    = trim( (string) $utente->first_name );
	$cognome = trim( (string) $utente->last_name );

	return [
		'nome'     => $nome,
		'iniziali' => mb_strtoupper( mb_substr( $nome, 0, 1 ) . mb_substr( $cognome, 0, 1 ) ),
	];
}

/**
 * Testo come stringa CSS. Il nome lo scrive il cliente: tutto ciò che non è una lettera,
 * un numero o uno spazio diventa un codice, così non può chiudere la stringa né il tag. Lo spazio in fondo al
 * codice fa parte della sintassi e non si vede.
 */
function laviadelleterme_intestazione_stringa_css( $testo ) {
	return '"' . preg_replace_callback( '/[^\p{L}\p{M}\p{N} ]/u', function ( $c ) {
		return sprintf( '\\%06x ', mb_ord( $c[0], 'UTF-8' ) );
	}, wp_check_invalid_utf8( $testo, true ) ) . '"';
}

/**
 * Iniziali e saluto stanno nella testata della pagina e non nei widget: Elementor può
 * salvare l'HTML di un widget e riproporlo a tutti, e un cliente vedrebbe il nome di un
 * altro. Agli ospiti non si stampa nulla.
 */
add_action( 'wp_head', function () {
	if ( ! is_user_logged_in() ) {
		return;
	}

	$cliente = laviadelleterme_intestazione_cliente();

	if ( '' === $cliente['iniziali'] ) {
		return;
	}

	$regole = '--intestazione-iniziali:' . laviadelleterme_intestazione_stringa_css( $cliente['iniziali'] ) . ';';

	if ( '' !== $cliente['nome'] ) {
		$regole .= '--intestazione-saluto:' . laviadelleterme_intestazione_stringa_css( 'Ciao, ' . $cliente['nome'] ) . ';';
	}

	echo '<style id="intestazione-cliente">:root{' . $regole . "}</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- già codificato sopra.
} );

add_filter( 'body_class', function ( $classi ) {
	if ( is_user_logged_in() ) {
		$cliente = laviadelleterme_intestazione_cliente();

		if ( '' !== $cliente['iniziali'] ) {
			$classi[] = 'cliente-con-iniziali';
		}
		if ( '' !== $cliente['nome'] ) {
			$classi[] = 'cliente-con-nome';
		}
	}

	return $classi;
} );
