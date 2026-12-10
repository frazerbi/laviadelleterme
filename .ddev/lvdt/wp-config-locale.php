<?php
/**
 * wp-config dell'ambiente locale DDEV.
 *
 * Il wp-config.php nella radice del repo (ignorato da git) fa il require di
 * questo file e poi di wp-settings.php: lo scrive .ddev/lvdt/dopo-il-pull.sh, e
 * una modifica qui vale subito senza rigenerarlo. Il require di wp-settings.php
 * deve stare nel wp-config.php vero, non qui: WP-CLI legge quel file e si rifiuta
 * di partire ("Strange wp-config.php file") se non lo trova. NON caricare mai
 * nessuno dei due su un server.
 */

define( 'DB_NAME', 'db' );
define( 'DB_USER', 'db' );
define( 'DB_PASSWORD', 'db' );
define( 'DB_HOST', 'db' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

$table_prefix = 'wp_';

$lvdt_url = getenv( 'DDEV_PRIMARY_URL' ) ?: 'https://laviadelleterme.ddev.site';
define( 'WP_HOME', $lvdt_url );
define( 'WP_SITEURL', $lvdt_url );

// 'local' e' cio' che spegne le scritture su TermeGest
// (TermeGest_API::is_simulated()). Booking_Redirect usa la mappa di staging
// solo con 'staging', quindi qui usa gli ID di produzione: quelli giusti per
// un DB copiato dalla produzione.
define( 'WP_ENVIRONMENT_TYPE', 'local' );

// Niente costanti MailUp (LAVIADELLETERME_MAILUP_*): la sincronizzazione resta
// spenta. Niente SKIANET_TERMEGEST_SECURITY_KEY: in locale setVenduto e'
// simulato comunque.

define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'SCRIPT_DEBUG', false );

define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_AUTO_UPDATE_CORE', false );
define( 'FS_METHOD', 'direct' );

// Chiavi fisse: valgono solo in locale.
define( 'AUTH_KEY', 'lvdt-locale-auth-key' );
define( 'SECURE_AUTH_KEY', 'lvdt-locale-secure-auth-key' );
define( 'LOGGED_IN_KEY', 'lvdt-locale-logged-in-key' );
define( 'NONCE_KEY', 'lvdt-locale-nonce-key' );
define( 'AUTH_SALT', 'lvdt-locale-auth-salt' );
define( 'SECURE_AUTH_SALT', 'lvdt-locale-secure-auth-salt' );
define( 'LOGGED_IN_SALT', 'lvdt-locale-logged-in-salt' );
define( 'NONCE_SALT', 'lvdt-locale-nonce-salt' );

// Dietro il router di DDEV la richiesta arriva in http: senza questo WordPress
// non si accorge dell'https e genera redirect infiniti.
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) {
	$_SERVER['HTTPS'] = 'on';
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
}
