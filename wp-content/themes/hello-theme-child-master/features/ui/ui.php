<?php
/**
 * Componenti condivisi fra le pagine
 *
 * Blocchi che si ripetono su più pagine Elementor (Home, Chi siamo, Contatti,
 * strutture). Si attivano con una classe scritta nell'editor (Avanzate → Classi CSS),
 * quindi possono comparire ovunque e il foglio è caricato su tutto il sito.
 * Le classi sono descritte in testa a scss/features/ui/card.scss; i template da
 * importare stanno in design/home/.
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

add_action( 'wp_enqueue_scripts', function () {
	laviadelleterme_enqueue_style( 'ui-card-style', 'features/ui/card.css', [ 'hello-elementor-child-style' ] );
}, 20 );
