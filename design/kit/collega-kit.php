<?php
/**
 * Collega il kit Elementor (Impostazioni sito) alle variabili del tema.
 *
 * Testi e pulsanti del kit smettono di avere numeri propri e leggono la scala di
 * scss/_type.scss: da lì in poi una misura si cambia nel tema. I colori restano in
 * esadecimale, perché il selettore dei colori non accetta variabili.
 * Tocca solo il kit: gli stili impostati sui singoli widget restano e vincono.
 *
 *   ddev wp eval-file design/kit/collega-kit.php            prova, mostra cosa cambia
 *   ddev wp eval-file design/kit/collega-kit.php applica    scrive
 *   ddev wp eval-file design/kit/collega-kit.php annulla    rimette il kit di prima
 *
 * Il kit sta nel DB: va rilanciato in ogni ambiente (e in locale dopo un ddev pull,
 * finché la produzione non l'ha ricevuto). Prima deve esserci il tema 2.4.0.
 * Rilanciarlo è innocuo: la copia di sicurezza si fa solo la prima volta.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$azione = $args[0] ?? 'prova';
if ( ! in_array( $azione, [ 'prova', 'applica', 'annulla' ], true ) ) {
	WP_CLI::error( "Azione sconosciuta: $azione (prova, applica, annulla)." );
}

const LVDT_KIT_META   = '_elementor_page_settings';
const LVDT_KIT_BACKUP = '_lvdt_kit_prima';

$kit   = (int) get_option( 'elementor_active_kit' );
$prima = get_post_meta( $kit, LVDT_KIT_META, true );
if ( ! $kit || ! is_array( $prima ) || empty( $prima ) ) {
	WP_CLI::error( 'Kit Elementor non trovato.' );
}

$svuota_cache = static function () {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
};

if ( 'annulla' === $azione ) {
	$backup = get_post_meta( $kit, LVDT_KIT_BACKUP, true );
	if ( ! is_array( $backup ) || empty( $backup ) ) {
		WP_CLI::error( 'Nessuna copia di sicurezza da rimettere.' );
	}
	update_post_meta( $kit, LVDT_KIT_META, wp_slash( $backup ) );
	delete_post_meta( $kit, LVDT_KIT_BACKUP );
	$svuota_cache();
	WP_CLI::success( "Kit $kit riportato a prima." );
	return;
}

if ( 'applica' === $azione && version_compare( wp_get_theme()->get( 'Version' ), '2.4.0', '<' ) ) {
	WP_CLI::error( 'Serve prima il tema 2.4.0: senza le sue variabili i testi perderebbero la misura.' );
}

$valore = static function ( $css ) {
	return [ 'unit' => 'custom', 'size' => $css, 'sizes' => [] ];
};

/**
 * Imposta un gruppo tipografia e toglie i valori per dispositivo, che non servono più:
 * la misura è già elastica e quelli rimasti vincerebbero nei loro breakpoint.
 */
$tipografia = static function ( array $s, $prefisso, $testo, $interlinea, $peso ) use ( $valore ) {
	foreach ( [ 'font_size', 'line_height' ] as $campo ) {
		foreach ( [ 'widescreen', 'laptop', 'tablet_extra', 'tablet', 'mobile_extra', 'mobile' ] as $dispositivo ) {
			unset( $s[ "{$prefisso}typography_{$campo}_{$dispositivo}" ] );
		}
	}
	$s[ "{$prefisso}typography_typography" ]  = 'custom';
	$s[ "{$prefisso}typography_font_size" ]   = $valore( "var(--lvdt-text-$testo)" );
	$s[ "{$prefisso}typography_line_height" ] = $valore( $interlinea );
	$s[ "{$prefisso}typography_font_weight" ] = $peso;
	return $s;
};

$dopo = $prima;

// prefisso => [ testo, interlinea, peso ]. Le famiglie (Amiri, Muli) restano quelle del kit.
$ruoli = [
	'body_'   => [ 'body', 'var(--lvdt-leading-body)', '400' ],
	'h1_'     => [ 'title', 'var(--lvdt-leading-title)', '400' ],
	'h2_'     => [ 'h2', 'var(--lvdt-leading-heading)', '400' ],
	'h3_'     => [ 'h3', 'var(--lvdt-leading-heading)', '700' ],
	'h4_'     => [ 'h4', 'var(--lvdt-leading-heading)', '700' ],
	'h5_'     => [ 'h5', 'var(--lvdt-leading-heading)', '600' ],
	'h6_'     => [ 'body', 'var(--lvdt-leading-heading)', '600' ],
	'button_' => [ 'button', 'var(--lvdt-button-line-height)', '400' ],
];
foreach ( $ruoli as $prefisso => list( $testo, $interlinea, $peso ) ) {
	$dopo = $tipografia( $dopo, $prefisso, $testo, $interlinea, $peso );
}

// "Testo Grande", il globale dei paragrafi d'apertura.
foreach ( $dopo['custom_typography'] as $i => $globale ) {
	if ( '80ed886' === $globale['_id'] ) {
		$dopo['custom_typography'][ $i ] = $tipografia( $globale, '', 'lead', 'var(--lvdt-leading-lead)', '400' );
	}
}

// Padding dei pulsanti: gli stessi numeri di --lvdt-button-padding (style.scss).
unset( $dopo['button_padding_mobile'] );
$dopo['button_padding'] = [
	'unit'     => 'rem',
	'top'      => '0.6875',
	'right'    => '1.6875',
	'bottom'   => '0.8125',
	'left'     => '1.6875',
	'isLinked' => false,
];

// Colori: il testo secondario del Figma, e i ruoli che nel kit mancavano.
foreach ( $dopo['system_colors'] as $i => $colore ) {
	if ( 'text' === $colore['_id'] ) {
		$dopo['system_colors'][ $i ]['color'] = '#6B6B6B';
	}
}
$nuovi = [
	'lvdtfas' => [ 'Fondo Fascia', '#EEF5F8' ],
	'lvdtscu' => [ 'Blu Scuro Testo', '#00577A' ],
	'lvdtcam' => [ 'Bordo Campi', '#8C8C8C' ],
	'lvdtleg' => [ 'Bordo Leggero', '#DDDDDD' ],
];
$presenti = array_column( $dopo['custom_colors'], '_id' );
foreach ( $nuovi as $id => list( $titolo, $hex ) ) {
	if ( ! in_array( $id, $presenti, true ) ) {
		$dopo['custom_colors'][] = [ '_id' => $id, 'title' => $titolo, 'color' => $hex ];
	}
}

$cambi = 0;
foreach ( array_unique( array_merge( array_keys( $prima ), array_keys( $dopo ) ) ) as $chiave ) {
	$a = $prima[ $chiave ] ?? null;
	$b = $dopo[ $chiave ] ?? null;
	if ( $a !== $b ) {
		$cambi++;
		$breve = static function ( $v ) {
			if ( is_array( $v ) && isset( $v['size'] ) ) {
				return $v['size'] . ( 'custom' === $v['unit'] ? '' : $v['unit'] );
			}
			return null === $v ? '(tolto)' : ( is_array( $v ) && isset( $v[0] ) ? count( $v ) . ' voci, modificate' : wp_json_encode( $v ) );
		};
		WP_CLI::log( sprintf( '%-42s %s  →  %s', $chiave, null === $a ? '(vuoto)' : $breve( $a ), $breve( $b ) ) );
	}
}

if ( ! $cambi ) {
	WP_CLI::success( 'Il kit è già collegato.' );
	return;
}
if ( 'prova' === $azione ) {
	WP_CLI::success( "$cambi campi da cambiare nel kit $kit. Per scrivere: aggiungi \"applica\"." );
	return;
}

if ( ! get_post_meta( $kit, LVDT_KIT_BACKUP, true ) ) {
	update_post_meta( $kit, LVDT_KIT_BACKUP, wp_slash( $prima ) );
}
update_post_meta( $kit, LVDT_KIT_META, wp_slash( $dopo ) );
$svuota_cache();
WP_CLI::success( "Kit $kit collegato: $cambi campi cambiati." );
