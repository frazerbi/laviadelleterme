#!/usr/bin/env bash
# Gira SUL SERVER, non in locale: lo lancia `ddev pull produzione` con
#   ssh <host> 'bash -s' -- <percorso del sito> < .ddev/lvdt/dump-ripulito.sh
# e riallinea-staging2.sh con un secondo argomento, `staff` (vedi UTENTI_DA_TENERE).
# e scrive su stdout un dump gzip GIA' RIPULITO dei dati personali. Il dump
# completo non esiste mai, ne' sul server ne' in locale: le righe escluse non
# escono dal database.
#
# Le tabelle sono di quattro tipi:
#   DATI       struttura + dati (contenuti e configurazione)
#   FILTRATE   posts, postmeta, options: solo una parte delle righe
#   PERSONALI  solo struttura (utenti, ordini, codici, log, invii dei form...)
#   tutte le altre: solo struttura + avviso. E' un elenco consentito, non di
#   esclusioni: la tabella di un plugin nuovo arriva vuota finche' non la si
#   classifica qui.
#
# Messaggi e avvisi vanno su stderr, cosi' non sporcano il dump.

set -euo pipefail

cd "$1"
MODO_UTENTI=${2:-titolare}

P=$(wp db prefix)

DATI=(
	addonlibrary_addons addonlibrary_categories
	links snippets ms_snippets
	pda_passwords
	rank_math_analytics_objects rank_math_internal_links rank_math_internal_meta
	rank_math_redirections rank_math_redirections_cache
	terms term_taxonomy term_relationships termmeta
	wc_admin_notes wc_admin_note_actions
	wc_category_lookup wc_product_attributes_lookup wc_product_download_directories
	wc_product_meta_lookup wc_tax_rate_classes
	wdr_rules wfpklist_template_data
	woocommerce_attribute_taxonomies
	woocommerce_shipping_zones woocommerce_shipping_zone_locations woocommerce_shipping_zone_methods
	woocommerce_tax_rates woocommerce_tax_rate_locations
	yoast_indexable yoast_indexable_hierarchy yoast_migrations yoast_primary_term
	yoast_seo_links yoast_seo_meta
	actionscheduler_groups
)

FILTRATE=(posts postmeta options)

# Gli unici utenti copiati: gli account del titolare, per entrare in locale con
# le proprie credenziali e ritrovare i propri contenuti. Tutti gli altri utenti
# arrivano assenti (users e usermeta restano PERSONALI). Di questi account non
# si copiano le sessioni attive (session_tokens).
UTENTI_DA_TENERE="'marketing@laviadelleterme.com'"
# Con `staff` (staging2) si tengono invece tutti gli amministratori e gli shop
# manager della produzione: staging2 e' su internet e ci entra lo staff, con le
# stesse password della produzione. Niente clienti in nessuno dei due casi.

# Pattern alla bash: l'asterisco vale "qualunque cosa".
PERSONALI=(
	users usermeta
	comments commentmeta
	'actionscheduler_*'
	apsl_users_social_profile_details social_users
	'automatewoo_*'
	'e_events' 'e_notes*' 'e_submissions*'
	rank_math_404_logs rank_math_analytics_gsc
	sg_ai_log_events 'sgs_log_*'
	ugactivationcode um_metadata user_registration_sessions
	wc_customer_lookup wc_download_log wc_ld_license_codes
	'wc_order_*' wc_orders wc_orders_meta
	wc_rate_limits wc_reserved_stock 'wc_stock_notification*' wc_webhooks
	'wcpdf_*' wdr_order_discounts wdr_order_item_discounts
	woocommerce_api_keys woocommerce_downloadable_product_permissions woocommerce_log
	woocommerce_order_items woocommerce_order_itemmeta
	woocommerce_payment_tokens woocommerce_payment_tokenmeta woocommerce_sessions
	'wpmailsmtp_*' 'wt_iew_*' yoast_expiring_store
)

# wp_posts: via ordini, rimborsi, coupon (_used_by ha le email di chi li ha
# usati), revisioni e gli allegati che sono avatar del social login (foto degli
# utenti, in uploads/nsl_avatars/).
AVATAR="SELECT post_id FROM ${P}postmeta WHERE meta_key = '_wp_attached_file' AND meta_value LIKE 'nsl\\_avatars/%'"
POSTS_WHERE="post_type NOT IN ('shop_order','shop_order_refund','shop_order_placeholder','shop_coupon','revision','oembed_cache','customize_changeset') AND ID NOT IN (${AVATAR})"
# _elementor_element_cache e' HTML gia' renderizzato (anche di chi era loggato
# quando la cache si e' formata): e' solo cache, in locale si rigenera.
POSTMETA_WHERE="post_id IN (SELECT ID FROM ${P}posts WHERE ${POSTS_WHERE}) AND meta_key NOT IN ('_elementor_element_cache')"

# wp_options: via transient e cache (contengono dati di sessione e utenti), log
# di sicurezza, e le chiavi dei servizi esterni. Di WP Mail SMTP si tolgono solo
# credenziali (wp_mail_smtp), chiave di cifratura e ultimi errori: le altre sue
# opzioni registrano a che versione sono le sue tabelle, che arrivano col dump.
# Toglierle tutte gli faceva rifare le migrazioni su tabelle gia' aggiornate
# ("Duplicate key name 'message_id'" su staging2, 2026-12-11). Le chiavi live di Stripe invece
# restano (servono le impostazioni, che contengono anche le chiavi test) e
# vengono oscurate dal filtro perl in fondo.
OPZIONI_ESCLUSE="'nextend_social_login','woocommerce_satispay_settings',
	'woocommerce_google_analytics_pro_settings','woocommerce_google_analytics_settings',
	'wc_gestpay_api_key','api_key_fattura24','jetpack_secrets',
	'eael_fb_app_secret','eael_recaptcha_secret_v3',
	'elementor_pro_mailerlite_api_key','elementor_pro_recaptcha_v3_secret_key',
	'elementor_one_client_secret','elementor_safe_mode_token',
	'siteground_optimizer_file_cache_secret',
	'sg_security_unsuccessful_login','um_cached_users_queue',
	'wp_mail_smtp','wp_mail_smtp_mail_key','wp_mail_smtp_debug'"
OPZIONI_ESCLUSE_LIKE=(
	'\_transient\_%' '\_site\_transient\_%'
	'um\_cache\_userdata\_%'
	'wc\_facebook\_%' 'facebook\_%'
	'wc\_google\_analytics\_pro\_%'
	'wcstripe\_cache\_live\_%' 'wc\_stripe\_transaction\_lock\_%'
	'nsl\_%'
	'acui\_%'
)
OPTIONS_WHERE="option_name NOT IN (${OPZIONI_ESCLUSE})"
for pattern in "${OPZIONI_ESCLUSE_LIKE[@]}"; do
	OPTIONS_WHERE+=" AND option_name NOT LIKE '${pattern}'"
done

case $MODO_UTENTI in
	titolare) USERS_WHERE="user_email IN (${UTENTI_DA_TENERE})" ;;
	staff) USERS_WHERE="ID IN (SELECT user_id FROM ${P}usermeta WHERE meta_key = '${P}capabilities' AND (meta_value LIKE '%\"administrator\"%' OR meta_value LIKE '%\"shop_manager\"%'))" ;;
	*) echo "Modo utenti sconosciuto: ${MODO_UTENTI} (titolare o staff)" >&2; exit 1 ;;
esac
USERMETA_WHERE="user_id IN (SELECT ID FROM ${P}users WHERE ${USERS_WHERE}) AND meta_key NOT IN ('session_tokens')"

# --- Classificazione --------------------------------------------------------

in_elenco() {
	local nome=$1; shift
	local voce
	for voce in "$@"; do
		# shellcheck disable=SC2053 # confronto con pattern voluto
		[[ $nome == $voce ]] && return 0
	done
	return 1
}

TABELLE_DATI=()
NON_CLASSIFICATE=()
TUTTE=()
# Niente `< <(...)`: sul server SiteGround /dev/fd non esiste.
ELENCO=$(wp db query "SHOW TABLES" --skip-column-names)
while IFS= read -r tabella; do
	TUTTE+=("$tabella")
	nome=${tabella#"$P"}
	if in_elenco "$nome" "${FILTRATE[@]}"; then
		continue
	elif in_elenco "$nome" "${DATI[@]}"; then
		TABELLE_DATI+=("$tabella")
	elif ! in_elenco "$nome" "${PERSONALI[@]}"; then
		NON_CLASSIFICATE+=("$tabella")
	fi
done <<< "$ELENCO"

if ((${#NON_CLASSIFICATE[@]})); then
	{
		echo "ATTENZIONE: tabelle non classificate, copiate SENZA dati:"
		printf '  %s\n' "${NON_CLASSIFICATE[@]}"
		echo "  Classificale in .ddev/lvdt/dump-ripulito.sh (DATI o PERSONALI)."
	} >&2
fi

# --- Dump --------------------------------------------------------------------

# Credenziali in un file temporaneo leggibile solo dall'utente, non sulla riga
# di comando (dove le vedrebbe `ps`). Si cancella all'uscita.
CNF=$(mktemp)
chmod 600 "$CNF"
trap 'rm -f "$CNF"' EXIT
DB_HOST=$(wp config get DB_HOST)
{
	echo "[client]"
	# Fra virgolette, con \ e " protetti: in un file di opzioni MySQL un # o uno
	# spazio nella password la troncherebbero.
	PASS=$(wp config get DB_PASSWORD)
	PASS=${PASS//\\/\\\\}
	echo "user=$(wp config get DB_USER)"
	echo "password=\"${PASS//\"/\\\"}\""
	if [[ $DB_HOST == *:* ]]; then
		echo "host=${DB_HOST%%:*}"
		echo "port=${DB_HOST##*:}"
	else
		echo "host=${DB_HOST}"
	fi
} > "$CNF"
DB_NAME=$(wp config get DB_NAME)

dump() {
	mysqldump --defaults-extra-file="$CNF" \
		--single-transaction --skip-lock-tables --quick \
		--no-tablespaces --set-gtid-purged=OFF \
		--default-character-set=utf8mb4 --hex-blob \
		"$@"
}

{
	# Struttura di tutte le tabelle, anche quelle che restano vuote.
	dump --no-data "$DB_NAME" "${TUTTE[@]}"
	dump --no-create-info "$DB_NAME" "${TABELLE_DATI[@]}"
	dump --no-create-info --where="$POSTS_WHERE" "$DB_NAME" "${P}posts"
	dump --no-create-info --where="$POSTMETA_WHERE" "$DB_NAME" "${P}postmeta"
	dump --no-create-info --where="$OPTIONS_WHERE" "$DB_NAME" "${P}options"
	dump --no-create-info --where="$USERS_WHERE" "$DB_NAME" "${P}users"
	dump --no-create-info --where="$USERMETA_WHERE" "$DB_NAME" "${P}usermeta"
} | perl -pe '
	# Chiavi Stripe live e segreti dei webhook: sostituite da x della stessa
	# lunghezza, perche'"'"' stanno in opzioni serializzate (s:107:"...") e una
	# lunghezza diversa le renderebbe illeggibili.
	s/((?:sk|rk|pk)_live_)([A-Za-z0-9]+)/$1 . ("x" x length($2))/ge;
	s/(whsec_)([A-Za-z0-9]+)/$1 . ("x" x length($2))/ge;
	# Il post_content delle pagine Elementor contiene un HTML di riserva della
	# pagina, renderizzato per chi la stava modificando: nella Checkout ci sono
	# i campi di fatturazione gia'"'"' compilati con i suoi dati. Qui si svuotano i
	# value dei campi billing_/shipping_/account_. Solo nelle righe di posts:
	# il post_content non e'"'"' serializzato, quindi la lunghezza puo'"'"' cambiare.
	if (/^INSERT INTO `\w*posts`/) {
		s/(name=\\"(?:billing|shipping|account)_\w+\\"[^<>]{0,300}?value=\\")[^"\\]{1,200}(\\")/$1$2/g;
	}
' | gzip -c
