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

# Uploads: i filtri (cartelle con dati personali escluse, poi solo i tipi di
# file elencati) stanno in uploads-filtri.txt, condiviso con riallinea-staging2.sh.
copia uploads --filter="merge $(dirname "$0")/uploads-filtri.txt" --prune-empty-dirs

echo "File aggiornati."
