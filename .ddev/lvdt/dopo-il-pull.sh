#!/usr/bin/env bash
# Gira nel container web dopo ogni `ddev pull produzione` (hook post-pull in
# .ddev/config.lvdt.yaml). Rende il DB copiato dalla produzione sicuro e usabile
# in locale. Si puo' rilanciare quante volte si vuole: `ddev exec .ddev/lvdt/dopo-il-pull.sh`.

set -euo pipefail
cd /var/www/html

URL_LOCALE=${DDEV_PRIMARY_URL:-https://laviadelleterme.ddev.site}
PLUGIN_DIR=wp-content/plugins/plugin-custom-skianet

# WP-CLI senza plugin ne' tema: per i passi che lavorano solo sul DB. Con i
# plugin caricati e nessun amministratore nel DB, WP-CLI non parte.
WPS=(wp --skip-plugins --skip-themes)

# Plugin spenti in locale: mandano dati a servizi esterni o non funzionano fuori
# da SiteGround. WP Mail SMTP in particolare spedirebbe le email davvero invece
# di lasciarle in Mailpit.
PLUGIN_SPENTI=(
	wp-mail-smtp-pro
	woocommerce-google-analytics-pro
	facebook-for-woocommerce
	nextend-facebook-connect
	sg-cachepress
	sg-security
	cookiebot
)

# Codici di licenza finti liberi per ogni prodotto a codici.
CODICI_PER_PRODOTTO=20

echo "== wp-config"
# Riscritto ogni volta, se e' il nostro (o se manca): un wp-config.php fatto a
# mano, senza il riferimento a .ddev/lvdt/, resta com'e'.
if [ ! -f wp-config.php ] || grep -q '.ddev/lvdt/' wp-config.php; then
	cat > wp-config.php <<'PHP'
<?php
// Solo ambiente locale DDEV: la configurazione e' in .ddev/lvdt/wp-config-locale.php.
// NON caricare questo file su un server.
require __DIR__ . '/.ddev/lvdt/wp-config-locale.php';
require_once ABSPATH . 'wp-settings.php';
PHP
fi

echo "== core di WordPress"
VERSIONE=$(cat .ddev/.wp-version-produzione 2>/dev/null || true)
if [ -z "$VERSIONE" ]; then
	echo "Versione della produzione sconosciuta: rilancia 'ddev pull produzione'." >&2
	exit 1
fi
if [ ! -f wp-includes/version.php ] || [ "$(wp core version)" != "$VERSIONE" ]; then
	wp core download --version="$VERSIONE" --skip-content --force
fi

if [ ! -f "$PLUGIN_DIR/vendor/autoload.php" ]; then
	echo "== composer (plugin-custom-skianet)"
	composer install --no-scripts --working-dir="$PLUGIN_DIR"
fi

if ! "${WPS[@]}" core is-installed 2>/dev/null; then
	echo "Il DB e' vuoto: lancia 'ddev pull produzione' senza --skip-db." >&2
	exit 1
fi

echo "== utenti locali"
# Il dump non contiene utenti: si creano un admin e un cliente di prova, PRIMA
# di ogni altro comando. Con i plugin caricati WP-CLI si ferma ("No
# administrator user found") finche' nel DB non c'e' un amministratore, e SG
# Security mette "admin" fra i nomi vietati: per questo --skip-plugins.
if ! "${WPS[@]}" user get admin --field=ID >/dev/null 2>&1; then
	"${WPS[@]}" user create admin admin@example.test --role=administrator --user_pass=admin --display_name="Admin locale" --quiet
fi
if ! "${WPS[@]}" user get cliente --field=ID >/dev/null 2>&1; then
	"${WPS[@]}" user create cliente cliente@example.test --role=customer --user_pass=cliente \
		--first_name=Cliente --last_name=Prova --display_name="Cliente Prova" --quiet
fi

echo "== indirizzi"
for vecchio in https://laviadelleterme.it https://www.laviadelleterme.it http://laviadelleterme.it http://www.laviadelleterme.it; do
	"${WPS[@]}" search-replace "$vecchio" "$URL_LOCALE" --all-tables --skip-columns=guid --report-changed-only --quiet
	# Elementor salva i suoi dati in JSON, con le barre protette (https:\/\/...).
	"${WPS[@]}" search-replace "${vecchio//\//\\/}" "${URL_LOCALE//\//\\/}" --all-tables --skip-columns=guid --report-changed-only --quiet
done
"${WPS[@]}" option update blog_public 0 --quiet

echo "== plugin spenti in locale"
# --skip-plugins: si spengono senza caricarli (e senza i loro hook di
# disattivazione, che qui non servono).
for plugin in "${PLUGIN_SPENTI[@]}"; do
	if "${WPS[@]}" plugin is-active "$plugin" 2>/dev/null; then
		"${WPS[@]}" plugin deactivate "$plugin" --quiet
		echo "   spento: $plugin"
	fi
done

echo "== Stripe in modalita' test"
# Le chiavi live arrivano gia' oscurate dal dump: qui si svuotano e si passa
# alle chiavi test, che sono quelle vere dell'account test di produzione.
wp eval '
$s = get_option( "woocommerce_stripe_settings", array() );
if ( $s ) {
	$s["testmode"] = "yes";
	foreach ( array( "publishable_key", "secret_key", "webhook_secret", "test_webhook_secret" ) as $k ) {
		$s[ $k ] = "";
	}
	update_option( "woocommerce_stripe_settings", $s );
}
'

echo "== codici di licenza finti"
# La tabella dei codici arriva vuota: senza codici liberi il checkout si blocca.
# In locale le chiamate set* verso TermeGest sono simulate.
wp eval-file .ddev/lvdt/codici-finti.php LOCALE "$CODICI_PER_PRODOTTO"

echo "== cache"
wp transient delete --all --quiet || true
wp rewrite flush --quiet
wp elementor flush-css --quiet 2>/dev/null || true
wp cache flush --quiet

echo "== disponibilita' (letture vere da TermeGest)"
wp cron event run termegest_check_availability --quiet || echo "   cron di disponibilita' fallito: il calendario restera' chiuso" >&2

cat <<FINE

Pronto: ${URL_LOCALE}
  admin:   admin / admin           (${URL_LOCALE}/wp-admin/)
  cliente: cliente / cliente
  email:   ddev mailpit
FINE
