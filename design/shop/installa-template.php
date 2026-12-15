<?php
/**
 * Crea (o aggiorna) il template Elementor della pagina shop da template-shop.json.
 *
 *   wp eval-file installa-template.php /percorso/template-shop.json
 *
 * Non si usa Modelli → Importa di Elementor perché riscaricherebbe le cinque foto come
 * allegati nuovi: gli id di foto e prodotti sono gli stessi su tutti gli ambienti (copie
 * del DB di produzione). Il template "Shop_ita" (215) non viene toccato.
 * ATTENZIONE: se il template esiste già, le modifiche fatte nell'editor vengono sovrascritte.
 */

$json = json_decode( str_replace( 'https://laviadelleterme.it/', home_url( '/' ), file_get_contents( $args[0] ) ), true );
if ( empty( $json['content'] ) ) {
	WP_CLI::error( 'JSON non leggibile.' );
}

// Serve un utente che possa modificare i template.
$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $admin[0]->ID );

$esistente = get_posts( array( 'post_type' => 'elementor_library', 'title' => $json['title'], 'post_status' => 'any', 'fields' => 'ids' ) );
$documenti = \Elementor\Plugin::$instance->documents;
$documento = $esistente
	? $documenti->get( $esistente[0], false )
	: $documenti->create( $json['type'], array( 'post_title' => $json['title'], 'post_status' => 'publish' ) );

if ( is_wp_error( $documento ) ) {
	WP_CLI::error( $documento );
}
if ( ! $documento->save( array( 'elements' => $json['content'], 'settings' => array( 'post_status' => 'publish' ) ) ) ) {
	WP_CLI::error( 'Template non salvato.' );
}

// Solo la pagina negozio: categorie e ricerca prodotti restano sul template 215.
\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->save_conditions(
	$documento->get_main_id(),
	array( array( 'include', 'product_archive', 'shop_page' ), array( 'exclude', 'product_archive', 'product_search' ) )
);
\Elementor\Plugin::$instance->files_manager->clear_cache();

WP_CLI::success( 'Template ' . $documento->get_main_id() . ( $esistente ? ' aggiornato.' : ' creato.' ) );
