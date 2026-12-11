#!/usr/bin/env bash
# Riallinea staging2 alla produzione: file e DB. Gira sul Mac, dalla radice del repo:
#
#   bash .ddev/lvdt/riallinea-staging2.sh
#
# Usa l'host SSH "laviadelleterme" di ~/.ssh/config (stesso account SiteGround
# per i due siti). La produzione viene solo letta. Staging2 viene SOVRASCRITTO,
# dopo un backup del suo DB in ~/backup-staging2/ sul server.
#
# Il DB e' lo stesso dump ripulito dell'ambiente locale (dump-ripulito.sh), ma
# con gli account dello staff (modo "staff"): niente clienti, ordini, codici,
# log. I codici diventano finti (STAGING-…), e TermeGest su staging2 e'
# simulato (SKIANET_TERMEGEST_SIMULATO nel wp-config, scritto qui).
#
# I passi, in ordine:
#   1. controlli: staging2 ha gia' il plugin con la simulazione
#   2. backup del DB di staging2 + opzioni proprie di staging2 (Stripe test,
#      Satispay, WP Mail SMTP)
#   3. file dalla produzione: core, plugin (non il nostro), temi (non il figlio),
#      mu-plugin, traduzioni, uploads filtrati; via i file personali rimasti
#   4. DB: dump ripulito della produzione, poi import su staging2
#   5. sistemazione: indirizzi, niente indicizzazione, opzioni di staging2,
#      simulazione TermeGest, plugin spenti, codici finti, cache, disponibilita'

set -euo pipefail
cd "$(dirname "$0")/../.."

HOST=laviadelleterme
PROD=www/laviadelleterme.it/public_html
ST=www/staging2.laviadelleterme.it/public_html
URL_ST=https://staging2.laviadelleterme.it
BACKUP=backup-staging2
CODICI_PER_PRODOTTO=20
DUMP=.ddev/.downloads/staging2-db.sql.gz

SSH=(ssh -o BatchMode=yes -o ConnectTimeout=15 "$HOST")

passo() { printf '\n== %s\n' "$*"; }

passo "1. controlli"
"${SSH[@]}" true
if ! "${SSH[@]}" "grep -q SKIANET_TERMEGEST_SIMULATO $ST/wp-content/plugins/plugin-custom-skianet/includes/class-termegest-api.php"; then
	echo "Su staging2 il plugin non conosce ancora SKIANET_TERMEGEST_SIMULATO:" >&2
	echo "fai prima il push su main (deploy di staging2) e rilancia." >&2
	exit 1
fi
VERSIONE_PROD=$("${SSH[@]}" "cd $PROD && wp --skip-plugins --skip-themes core version")
echo "   produzione: WordPress $VERSIONE_PROD"

cat <<AVVISO

Staging2 ($URL_ST) verra' SOVRASCRITTO dalla produzione:
  - DB sostituito: niente clienti ne' ordini, solo gli account dello staff
  - core, plugin, tema padre e immagini copiati dalla produzione
  - cancellati da uploads di staging2 i file con dati personali (avatar,
    log, form, coupon PDF)
Prima viene salvato il DB attuale di staging2 in ~/$BACKUP/ sul server.
AVVISO
read -r -p "Scrivi staging2 per continuare: " RISPOSTA
[ "$RISPOSTA" = staging2 ] || { echo "Annullato."; exit 1; }

passo "2. backup di staging2"
"${SSH[@]}" 'bash -s' -- "$ST" "$BACKUP" <<'REMOTO'
set -euo pipefail
cd ~/"$1"
B=~/"$2"
mkdir -p "$B/opzioni"
chmod 700 "$B"
ORA=$(date +%Y%m%d-%H%M)
wp --skip-plugins --skip-themes db export - | gzip -c > "$B/db-$ORA.sql.gz"
echo "   DB: ~/$2/db-$ORA.sql.gz ($(du -h "$B/db-$ORA.sql.gz" | cut -f1))"
# Se ne tengono tre.
ls -1t "$B"/db-*.sql.gz | tail -n +4 | xargs -r rm -f
# Opzioni proprie di staging2, rimesse dopo l'import. Il file si aggiorna solo
# se l'opzione c'e': dopo un riallineamento fallito a meta' resta l'ultima buona.
# WP Mail SMTP: si salvano TUTTE le sue opzioni (il dump le toglie tutte).
# wp_mail_smtp_mail_key e' la chiave con cui cifra la password dentro
# wp_mail_smtp, e wp_mail_smtp_migration_version dice quali migrazioni ha gia'
# fatto. Al primo riallineamento (2026-12-11) si rimetteva solo wp_mail_smtp:
# il plugin ha creato una chiave nuova, ha rifatto le migrazioni e ha cifrato
# di nuovo la password gia' cifrata. Ogni email falliva con "SMTP Error: Could
# not authenticate".
SMTP=$(wp --skip-plugins --skip-themes option list --search='wp_mail_smtp*' --field=option_name)
for o in woocommerce_stripe_settings woocommerce_satispay_settings $SMTP; do
	if V=$(wp --skip-plugins --skip-themes option get "$o" --format=json 2>/dev/null) && [ -n "$V" ]; then
		printf '%s' "$V" > "$B/opzioni/$o.json"
		echo "   opzione salvata: $o"
	elif [ -f "$B/opzioni/$o.json" ]; then
		echo "   opzione assente, si usa la copia precedente: $o"
	fi
done
REMOTO

passo "3. file dalla produzione"
"${SSH[@]}" "mkdir -p ~/$BACKUP && cat > ~/$BACKUP/uploads-filtri.txt" < .ddev/lvdt/uploads-filtri.txt
"${SSH[@]}" 'bash -s' -- "$PROD" "$ST" "$BACKUP" <<'REMOTO'
set -euo pipefail
cd ~
P=$1 S=$2 B=$3

echo "   core"
rsync -a --delete "$P/wp-admin/" "$S/wp-admin/"
rsync -a --delete "$P/wp-includes/" "$S/wp-includes/"
# I .php della radice, tranne wp-config.php. Senza --delete.
rsync -a --exclude='/wp-config.php' --include='/*.php' --exclude='*' "$P/" "$S/"

echo "   plugin e temi"
# Cartella per cartella con --delete: ogni plugin e' identico a quello della
# produzione, e i plugin che ci sono solo su staging2 (Query Monitor) restano.
for d in "$P"/wp-content/plugins/*/; do
	n=$(basename "$d")
	[ "$n" = plugin-custom-skianet ] && continue
	rsync -a --delete "$d" "$S/wp-content/plugins/$n/"
done
rsync -a --exclude='*/' "$P/wp-content/plugins/" "$S/wp-content/plugins/"
for d in "$P"/wp-content/themes/*/; do
	n=$(basename "$d")
	[ "$n" = hello-theme-child-master ] && continue
	rsync -a --delete "$d" "$S/wp-content/themes/$n/"
done
rsync -a "$P/wp-content/mu-plugins/" "$S/wp-content/mu-plugins/"
rsync -a "$P/wp-content/languages/" "$S/wp-content/languages/"

echo "   uploads"
rsync -a --exclude='*.log' --exclude='*.sql' --exclude='*.sql.gz' --exclude='*.csv' --exclude='*.zip' \
	--filter="merge $B/uploads-filtri.txt" --prune-empty-dirs \
	"$P/wp-content/uploads/" "$S/wp-content/uploads/"

echo "   via i file personali rimasti in uploads di staging2"
cd "$S/wp-content/uploads"
case $PWD in
	*/staging2.laviadelleterme.it/public_html/wp-content/uploads) ;;
	*) echo "Percorso inatteso: $PWD" >&2; exit 1 ;;
esac
rm -rf nsl_avatars wc-logs ur-logs woocommerce_uploads facebook_for_woocommerce elementor/forms ultimatemember
find . -type f \( -name 'Coupon_Ordine_*' -o -name '*.csv' -o -name '*.sql' -o -name '*.sql.gz' \) -delete
REMOTO

passo "4. DB"
mkdir -p "$(dirname "$DUMP")"
# Il dump passa dal Mac come per `ddev pull`, ma non resta: lo si cancella
# all'uscita (contiene gli hash delle password dello staff).
trap 'rm -f "$DUMP"' EXIT
"${SSH[@]}" 'bash -s' -- "$PROD" staff < .ddev/lvdt/dump-ripulito.sh > "$DUMP"
test "$(wc -c < "$DUMP")" -gt 100000 || { echo "Dump troppo piccolo: staging2 non e' stato toccato." >&2; exit 1; }
echo "   dump ripulito: $(du -h "$DUMP" | cut -f1)"
# Da qui in poi un errore lascia staging2 a meta': si dice come tornare indietro.
trap 'echo; echo "ERRORE: staging2 e'"'"' rimasto a meta'"'"'. Per tornare al DB di prima, sul server:" >&2; echo "  cd ~/$ST && gunzip -c \$(ls -1t ~/$BACKUP/db-*.sql.gz | head -1) | wp --skip-plugins --skip-themes db import -" >&2' ERR
"${SSH[@]}" "cd $ST && wp --skip-plugins --skip-themes db clean --yes && gunzip -c | wp --skip-plugins --skip-themes db import -" < "$DUMP"

passo "5. sistemazione"
"${SSH[@]}" 'bash -s' -- "$ST" "$BACKUP" "$URL_ST" <<'REMOTO'
set -euo pipefail
cd ~/"$1"
B=~/"$2"
URL=$3
WPS=(wp --skip-plugins --skip-themes)

echo "   indirizzi"
for vecchio in https://laviadelleterme.it https://www.laviadelleterme.it http://laviadelleterme.it http://www.laviadelleterme.it; do
	"${WPS[@]}" search-replace "$vecchio" "$URL" --all-tables --skip-columns=guid --report-changed-only --quiet
	# Elementor salva i suoi dati in JSON, con le barre protette (https:\/\/...).
	"${WPS[@]}" search-replace "${vecchio//\//\\/}" "${URL//\//\\/}" --all-tables --skip-columns=guid --report-changed-only --quiet
done
"${WPS[@]}" option update blog_public 0 --quiet

echo "   opzioni di staging2"
for f in "$B"/opzioni/*.json; do
	[ -f "$f" ] || continue
	"${WPS[@]}" option update "$(basename "$f" .json)" --format=json < "$f" --quiet
	echo "     $(basename "$f" .json)"
done
# Rete di sicurezza se la copia di Stripe mancasse: mai in modalita' live qui.
wp --skip-plugins --skip-themes eval '$s = get_option( "woocommerce_stripe_settings" ); if ( is_array( $s ) && "yes" !== ( $s["testmode"] ?? "" ) ) { $s["testmode"] = "yes"; update_option( "woocommerce_stripe_settings", $s ); echo "     Stripe messo in modalita test\n"; }'

echo "   registro email completo"
# WP Mail SMTP resta acceso e spedisce davvero (all'indirizzo di chi ordina). Il
# registro salva anche testo e allegati: in admin (WP Mail SMTP -> Email Log) si
# leggono le email come le riceve il cliente, PDF del coupon compreso. Solo qui:
# su staging2 non ci sono clienti veri. Senza plugin caricati, cosi' nessun hook
# di WP Mail SMTP tocca la password.
wp --skip-plugins --skip-themes eval '$o = get_option( "wp_mail_smtp" ); if ( is_array( $o ) ) { $o["logs"]["enabled"] = true; $o["logs"]["log_email_content"] = true; $o["logs"]["save_attachments"] = true; update_option( "wp_mail_smtp", $o ); }'

echo "   TermeGest simulato"
wp config set SKIANET_TERMEGEST_SIMULATO true --raw --type=constant --quiet

echo "   plugin"
# Spenti: mandano dati a servizi esterni (statistiche, cataloghi) o non sono
# configurati, perche' il dump toglie le loro chiavi. Cache di SiteGround spenta
# come prima del riallineamento: su staging si vuole vedere subito ogni modifica.
for p in facebook-for-woocommerce woocommerce-google-analytics-pro nextend-facebook-connect sg-cachepress; do
	if "${WPS[@]}" plugin is-active "$p" 2>/dev/null; then
		"${WPS[@]}" plugin deactivate "$p" --quiet
		echo "     spento: $p"
	fi
done
for p in query-monitor; do
	if "${WPS[@]}" plugin is-installed "$p" 2>/dev/null && ! "${WPS[@]}" plugin is-active "$p" 2>/dev/null; then
		"${WPS[@]}" plugin activate "$p" --quiet
		echo "     acceso: $p"
	fi
done
REMOTO

echo "   codici di licenza finti"
"${SSH[@]}" "cd $ST && wp eval-file - STAGING $CODICI_PER_PRODOTTO" < .ddev/lvdt/codici-finti.php

"${SSH[@]}" 'bash -s' -- "$ST" <<'REMOTO'
set -euo pipefail
cd ~/"$1"
echo "   cache"
wp transient delete --all --quiet || true
wp rewrite flush --quiet
wp elementor flush-css --quiet 2>/dev/null || true
wp cache flush --quiet
wp sg purge 2>/dev/null || true
echo "   tabelle degli allegati di WP Mail SMTP"
# Il registro salva gli allegati in due tabelle sue, che in produzione non
# esistono (li' il salvataggio e' spento) e quindi non arrivano col dump. Le crea
# la migrazione del plugin, che pero' guarda la versione registrata in
# un'opzione: quella rimessa da staging2 dice gia' "fatto". Si cancella e si
# rilancia, con i plugin caricati.
wp --skip-plugins --skip-themes option delete wp_mail_smtp_logs_attachments_db_version --quiet 2>/dev/null || true
wp eval '( new \WPMailSMTP\Pro\Emails\Logs\Attachments\Migration() )->init();' 2>/dev/null || echo "   migrazione allegati fallita: il registro non salvera' i PDF" >&2
echo "   disponibilita' (letture vere da TermeGest)"
wp cron event run termegest_check_availability --quiet || echo "   cron di disponibilita' fallito: il calendario restera' chiuso" >&2
echo "   staff:"
wp user list --role__in=administrator,shop_manager --fields=user_login,user_email,roles --format=table
REMOTO

cat <<FINE

Staging2 riallineato: $URL_ST
  Si entra con l'account di produzione (solo staff).
  TermeGest: scritture simulate, log "termegest-simulato".
  Backup del DB precedente: ~/$BACKUP/ sul server.
FINE
