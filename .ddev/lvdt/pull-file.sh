#!/usr/bin/env bash
# Gira sul Mac (service: host), lanciato da `ddev pull produzione`.
# Copia dalla produzione cio' che non sta nel repo: plugin di terze parti, tema
# padre, mu-plugin, traduzioni e le immagini di uploads. Il nostro plugin e il
# tema figlio NON vengono toccati: arrivano dal repo.
#
# Niente --delete: un file sparito in produzione resta in locale (al massimo un
# plugin inattivo in piu'), ma una copia sbagliata non cancella mai nulla qui.
#
# Uploads: solo i tipi di file elencati sotto (immagini, font, pdf, video, css
# e js dei widget) e mai le cartelle con dati personali o log.

set -euo pipefail

: "${LVDT_SSH_HOST:?}" "${LVDT_REMOTE_PATH:?}"
SRC="${LVDT_SSH_HOST}:${LVDT_REMOTE_PATH}/wp-content"
DEST="wp-content"

# Mai, in nessuna cartella: log, dump, esportazioni, archivi.
COMUNI=(
	--exclude='*.log' --exclude='*.sql' --exclude='*.sql.gz'
	--exclude='*.csv' --exclude='*.zip' --exclude='.DS_Store'
)

copia() {
	echo "→ ${1}"
	rsync -az "${COMUNI[@]}" "${@:2}" "${SRC}/${1}/" "${DEST}/${1}/"
}

copia plugins --exclude='/plugin-custom-skianet/'
copia themes --exclude='/hello-theme-child-master/'
copia mu-plugins
copia languages

# Cartelle di uploads che contengono dati personali, log o cache:
#   nsl_avatars    foto profilo degli utenti del social login
#   wc-logs        log di WooCommerce (email, ordini)
#   ur-logs        log di User Registration
#   woocommerce_uploads, facebook_for_woocommerce  esportazioni e file privati
#   elementor/forms   file caricati dai form
#   ultimatemember    foto degli utenti
#   siteground-optimizer-assets, elementor/css  cache, rigenerata in locale
# Coupon_Ordine_*.pdf: i PDF dei coupon (codici + nome del cliente) che il
# plugin dovrebbe cancellare dopo l'invio ma che a volte restano.
copia uploads \
	--exclude='/nsl_avatars/' --exclude='/wc-logs/' --exclude='/ur-logs/' \
	--exclude='/woocommerce_uploads/' --exclude='/facebook_for_woocommerce/' \
	--exclude='/elementor/forms/' --exclude='/elementor/css/' \
	--exclude='/ultimatemember/' --exclude='/siteground-optimizer-assets/' \
	--exclude='Coupon_Ordine_*' \
	--include='*/' \
	--include='*.jpg' --include='*.jpeg' --include='*.png' --include='*.gif' \
	--include='*.webp' --include='*.avif' --include='*.svg' --include='*.ico' \
	--include='*.JPG' --include='*.JPEG' --include='*.PNG' \
	--include='*.woff' --include='*.woff2' --include='*.ttf' --include='*.otf' --include='*.eot' \
	--include='*.pdf' --include='*.mp4' --include='*.webm' \
	--include='*.css' --include='*.js' --include='*.json' \
	--exclude='*' \
	--prune-empty-dirs

echo "File aggiornati."
