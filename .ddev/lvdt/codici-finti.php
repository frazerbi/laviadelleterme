<?php
/**
 * Codici di licenza finti liberi per ogni prodotto a codici, da usare dopo una
 * copia del DB della produzione, che arriva con wc_ld_license_codes vuota: senza
 * codici liberi il checkout si blocca (Booking_Code_Assignment::check_cart_codes_stock()).
 *
 *   wp eval-file .ddev/lvdt/codici-finti.php <PREFISSO> <QUANTI>
 *   wp eval-file - STAGING 20 < .ddev/lvdt/codici-finti.php     (via ssh, dallo stdin)
 *
 * Porta a QUANTI i codici liberi di ogni prodotto (o variazione) con
 * _wc_ld_license_code = yes, scrivendo PREFISSO-<id>-0001… Rilanciarlo rimette i
 * codici consumati dagli ordini di prova. I codici non esistono su TermeGest:
 * vanno usati solo dove setVenduto/setPrenotazione sono simulati
 * (TermeGest_API::is_simulated()).
 *
 * Usato da dopo-il-pull.sh (locale) e da riallinea-staging2.sh (staging2).
 */

$prefisso = isset( $args[0] ) ? preg_replace( '/[^A-Z0-9]/', '', strtoupper( $args[0] ) ) : '';
$quanti   = isset( $args[1] ) ? (int) $args[1] : 0;
if ( '' === $prefisso || $quanti < 1 ) {
	WP_CLI::error( 'Uso: wp eval-file codici-finti.php <PREFISSO> <QUANTI>' );
}

global $wpdb;
$target = array();
$ids    = $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wc_ld_license_code' AND meta_value = 'yes'" );
foreach ( $ids as $id ) {
	$product = wc_get_product( $id );
	if ( ! $product ) {
		continue;
	}
	// WC License Delivery cerca i codici sulla variazione, se c'e'.
	$figli = $product->is_type( 'variable' ) ? $product->get_children() : array();
	foreach ( $figli ?: array( (int) $id ) as $tid ) {
		$target[ $tid ] = true;
	}
}

$tabella  = $wpdb->prefix . 'wc_ld_license_codes';
$aggiunti = 0;
foreach ( array_keys( $target ) as $pid ) {
	$liberi = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $tabella WHERE product_id = %d AND order_id = 0 AND license_status = '0'", $pid ) );
	$totale = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $tabella WHERE product_id = %d", $pid ) );
	for ( $i = $liberi; $i < $quanti; $i++ ) {
		$totale++;
		$wpdb->insert(
			$tabella,
			array(
				'product_id'     => $pid,
				'license_status' => '0',
				'creation_date'  => current_time( 'mysql' ),
				'sold_date'      => '0000-00-00 00:00:00',
				'license_code1'  => sprintf( '%s-%d-%04d', $prefisso, $pid, $totale ),
				'license_code2'  => '',
				'license_code3'  => '',
				'license_code4'  => '',
				'license_code5'  => '',
				'order_id'       => 0,
			)
		);
		$aggiunti++;
	}
}
printf( "   %d prodotti a codici, %d codici aggiunti\n", count( $target ), $aggiunti );
