# Plugin skianet su tre siti: piano

Scritto il 2026-12-18. Non c'è ancora codice. Si parte dal passo 0, che tocca all'utente.

## Cosa si vuole ottenere

`plugin-custom-skianet` deve girare su tre siti:
- **laviadelleterme.it**, questo repo;
- **termeshop.com**, progetto `../termeshop`;
- **pro.laviadelleterme.it**, progetto `../lvdt-pro`, che vende in B2B.

Il **codice è lo stesso** su tutti e tre: cambia solo la configurazione. Le modifiche hanno una cronologia sola, e su
ogni sito si vede quale versione gira.

## Decisioni

| Tema | Decisione | Chi |
|---|---|---|
| Dove sta il codice | In un **repo suo**, `plugin-custom-skianet`. Ogni sito prende una versione precisa (tag) | utente, 2026-12-18 |
| Stati `booked` / `not-booked` | Li registra il plugin. Il plugin **Addify Custom Order Status** non serve più | utente, 2026-12-18 |
| Configurazione per sito | Una **pagina di opzioni** nell'admin | utente, 2026-12-18 |
| Come è fatta la pagina | Con le Settings API di WordPress, **non con ACF**: con ACF il plugin dipenderebbe da ACF Pro e da un gruppo di campi che sta nel tema di ogni sito | utente, 2026-12-18 |
| Chiavi TermeGest | Nel **wp-config**, non nella pagina: le opzioni viaggiano col DB (`ddev pull`, riallineamento di staging2) e chi apre la pagina le leggerebbe | utente, 2026-12-18 |
| Stato finale degli ordini di termeshop | **`not-booked`**, come su laviadelleterme. `coupon-sent` resta registrato solo per gli ordini vecchi. Nessuna impostazione per lo stato finale | utente, 2026-12-18 |
| lvdt-pro | **Solo codici**: prenotazioni spente, ordini in `not-booked` | utente, 2026-12-18 |
| Questo repo | Resta solo per laviadelleterme: il plugin esce da qui (decisione del 2026-12-11, confermata) | utente |

## Da dove si parte (verificato il 2026-12-18)

**laviadelleterme.** È la versione più avanti. Dichiara `PLUGIN_SKIANET_VERSION` 2.0.8, ferma al 24/11. Le
modifiche venute dopo non hanno cambiato il numero, compreso il controllo `AGGIORNATI: 1` di setVenduto (93f0e49, del
14/12). Il numero di versione quindi oggi non distingue le copie.

**termeshop.**
- Il repo contiene ancora il vecchio `plugin-custom-termeshop`, e il suo CLAUDE.md è di settembre.
- Secondo gli appunti del 2026-12-11, dal 12/11 il server usa uno zip di skianet con il profilo termeshop. **Non è
  verificato.** L'ultima versione con i profili è il commit `72ae727`.
- Non si sa se sul server `plugin-custom-termeshop` sia ancora attivo. Se lo è insieme a skianet, setVenduto ed
  email partono due volte.
- termeshop usa lo stato `coupon-sent`, registrato dal suo plugin.

**lvdt-pro.**
- Il repo traccia solo il tema figlio. Non si sa se sul server giri skianet, né quale versione.
- `thankyou/thankyou.js` cerca `.thankyou-booking-status--confirmed`. Quella classe la stampava il tema di
  laviadelleterme (rinominata `.booking-status` ad agosto), non il plugin, e in lvdt-pro nessun file la genera. Per
  questo le tabelle dei codici prendono sempre l'etichetta "Codici per la prenotazione".
- `inc/auto-invoice.php` fa partire la fattura su `woocommerce_order_status_completed`. La catena del plugin
  (processing → completed → booked/not-booked) passa da `completed`, quindi dovrebbe funzionare, ma va provato.

**Addify su laviadelleterme.** Letto dal DB locale, che è una copia della produzione:

| Stato | Etichetta | Colore | Pagato | Azioni di gruppo | Nei report | Annullabile dal cliente |
|---|---|---|---|---|---|---|
| `booked` | Booked | `#00b30c` | sì | sì | sì | no |
| `not-booked` | Not Booked | `#0079fa` | sì | sì | sì | no |
| `coupon-sent` | Old Coupon Sent | `#f09a05` | sì | sì | sì | no |

Non ci sono email legate agli stati né regole automatiche. Il cron di Addify (`schedule_status_custom_status_hook`,
ogni 15 minuti) gira a vuoto. `coupon-sent` serve ai vecchi ordini.

## Cosa cambia da un sito all'altro

| Dato | Dov'è oggi | Dove va |
|---|---|---|
| Nome del marchio | `skianet_site()['name']` | pagina |
| Email dello staff: copia del coupon e avvisi automatici (codici esauriti, scorta bassa, prenotazione non creata) | `skianet_site()['admin_email']`, letto da `skianet_mail_staff()` (dal 2026-12-18; prima gli avvisi andavano all'`admin_email` di WordPress) | pagina. Su staging2 resta la costante `SKIANET_EMAIL_STAFF` del wp-config: senza, gli avvisi non partono |
| Destinatario della copia admin dell'email di prenotazione | `Booking_Email_Notification::send_email()`, riga 305: è il Gmail personale dello sviluppatore | pagina |
| Link al regolamento nell'email di prenotazione | `Booking_Email_Notification`, riga 280 | pagina |
| Immagine d'intestazione del PDF | file in `assets/img/`, letto da `LOGO_TERME_PATH` | pagina (dalla libreria media), con il file del plugin come riserva |
| Colore del titolo del PDF | `skianet_site()['pdf_title_rgb']` | pagina (selettore colore) |
| Testo "link utili" del coupon | `skianet_site()['coupon_links_html']` | pagina |
| Prodotti senza "link utili" | `skianet_site()['no_links_variations']`, ID del DB di laviadelleterme | pagina (ricerca prodotto) |
| Categoria TermeGest → prodotto/variazione (`p1` `p2` `p3` `p4` `pm` `v3` `v4`) | `Booking_Redirect::$product_config` | pagina, con il nome del prodotto in vista e un avviso se la variazione non è del prodotto |
| Soglie dell'avviso di scorta bassa | `Booking_Codes_Stock_Alert`: 300 per i biglietti principali, 100 per gli altri (costanti) | pagina. Per pro, che vende 20 codici per ordine, vanno decise |
| Quali sono i biglietti principali (soglia alta) | categorie `p1`–`p4` della mappa di `Booking_Redirect`, cioè ID di laviadelleterme | dalla mappa della pagina (`skianet_product_config()`). Sui siti senza prenotazioni la mappa è vuota: tutti i prodotti hanno la soglia normale |
| Prenotazioni attive sì/no | non c'è più (era `bookings`, tolto in 5f7ade7) | pagina |
| Chiave TermeGest di setVenduto | `skianet_site()['termegest_security_key']` | wp-config, `SKIANET_TERMEGEST_SECURITY_KEY` |
| Chiave di cifratura dei parametri delle strutture | `Termegest_Encryption::ENCRYPTION_KEY` | wp-config se è per canale, altrimenti resta nel codice: va chiesto a TermeGest |
| Strutture (slug, nome, nome TermeGest, foto) | `Booking_Handler::$locations` | codice, finché i siti che prenotano hanno le stesse tre |
| Periodo natalizio, categorie `pm`/`v4`, massimo 10 ingressi | `Booking_Redirect`, form | codice: sono regole di TermeGest, uguali per tutti |
| Stati `booked`, `not-booked`, `coupon-sent` | Addify | codice |

## Passi

### 0. Prima di cominciare (utente)

1. Scaricare via SFTP il `plugin-custom-skianet` che gira oggi su termeshop.com e su pro.laviadelleterme.it, e
   committarlo nei rispettivi repo così com'è. Serve a confrontarlo con questo.
2. Su termeshop: controllare se `plugin-custom-termeshop` è attivo. Su lvdt-pro: controllare se c'è Addify e quali
   stati usa.
3. Chiedere a TermeGest:
   - se la chiave di cifratura è la stessa per tutti i canali;
   - se lvdt-pro ha una chiave di setVenduto sua;
   - se per lvdt-pro va mandato a setVenduto il prezzo B2B scontato. Oggi il prezzo è il totale della riga diviso la
     quantità.
4. Creare su GitHub il repo privato vuoto `plugin-custom-skianet`, oppure dare `gh auth login`: oggi `gh` non è
   autenticato.

### 1. Il repo del plugin

- Si crea con `git subtree split --prefix=wp-content/plugins/plugin-custom-skianet`, così le 334 modifiche fatte qui
  restano nella cronologia.
- La cronologia contiene le due chiavi TermeGest, quindi il repo **deve restare privato**. Se si decide di cambiare le
  chiavi, lo decide TermeGest.
- In `.gitignore` va aggiunto `assets/data/`: sono i JSON di disponibilità, che scrive il cron.
- Si aggiungono `CHANGELOG.md` e un `CLAUDE.md`, in cui si sposta la parte del CLAUDE.md di qui che riguarda solo il
  plugin. Qui resta quello che riguarda laviadelleterme.
- **Tag `2.0.9`**: è il plugin di oggi, identico, con il solo numero di versione alzato. È il punto di partenza.
- Regola d'ora in poi: **ogni modifica alza `PLUGIN_SKIANET_VERSION` e ha una riga nel CHANGELOG.**

### 2. Stati propri (versione 2.1.0)

Una classe nuova, ad esempio `Booking_Order_Statuses`, registra `booked`, `not-booked` e `coupon-sent` **con gli
stessi slug**, così i dati non vanno migrati. Deve fare quello che oggi fa Addify:
1. `register_post_status( 'wc-…' )` per tutti e tre, visibili in "Tutti" e nell'elenco degli stati. **`coupon-sent`
   va registrato anche se nessuno ci sposta più ordini**: ci sono ordini vecchi in quello stato. Uno stato non
   registrato non dà errore, ma i suoi ordini spariscono dall'elenco dell'admin.
2. `wc_order_statuses`: i tre stati subito dopo `wc-completed`. Così compaiono nel menu dello stato e nei filtri, e le
   azioni di gruppo `mark_…` le gestisce WooCommerce da solo.
3. `bulk_actions-woocommerce_page_wc-orders` (HPOS) e `bulk_actions-edit-shop_order`: "Cambia in Booked / Not Booked".
4. `woocommerce_order_is_paid_statuses`: tutti e tre. Oggi `add_paid_statuses()` copre solo i primi due.
5. `woocommerce_order_status_changed`: se un ordine entra in uno dei tre stati senza data di pagamento, la si
   scrive. Capita quando lo si sposta a mano, per esempio da `on-hold`. `satispay.php` si basa su
   `get_date_paid()`.
6. `woocommerce_reports_order_statuses`: tutti e tre.
7. Colori delle etichette nell'elenco ordini (`.order-status.status-booked` …), con i colori della tabella sopra.

Prove da fare:
- un ordine con prenotazione e uno senza;
- che l'elenco ordini filtri per stato e che le azioni di gruppo funzionino;
- lo spostamento a mano da `on-hold` a `booked`, con la data di pagamento;
- che il GA4 `purchase` parta;
- che in WooCommerce Analytics gli stati restino quelli di prima: Analytics → Impostazioni usa gli slug, quindi non
  dovrebbe cambiare niente.

### 3. Pagina di configurazione (versione 2.1.0)

- Pagina **WooCommerce → TermeGest**, riservata a `manage_options`, fatta con le Settings API. I valori stanno in
  un'opzione sola, `skianet_settings`.
- **`skianet_site()` tiene la sua forma** e legge dall'opzione, quindi chi la chiama non cambia. Si aggiunge un
  `skianet_product_config()` per la mappa delle categorie, letto da `Booking_Redirect`.
- **Valori iniziali**: al primo avvio della 2.1.0 (opzione `skianet_db_version`) la pagina si riempie con i valori
  scritti oggi nel codice. Su laviadelleterme quindi non cambia niente. Gli stessi valori fanno da riserva se l'opzione
  manca.
- **Prenotazioni sì/no**: si riprende da `72ae727` il blocco che non istanzia le sei classi delle prenotazioni e
  toglie il cron di disponibilità quando sono spente.
- **Chiavi**: `SKIANET_TERMEGEST_SECURITY_KEY` (e `SKIANET_TERMEGEST_ENCRYPTION_KEY`, se serve) nel wp-config.
  - La pagina mostra solo "configurata" o "mancante".
  - Senza chiave setVenduto non parte e l'ordine riceve una nota di errore, come in `72ae727`. Mai ripiegare sulla
    chiave di un altro sito: le vendite finirebbero sul canale sbagliato, senza un errore.
  - Su laviadelleterme le costanti vanno aggiunte al wp-config di produzione e di staging2 **prima** del deploy della
    2.1.0. In locale ci pensa `.ddev/lvdt/wp-config-locale.php`.
- `dump-ripulito.sh` può copiare `skianet_settings`: non contiene segreti, e in locale e su staging2 servono gli
  stessi ID della produzione.

### 4. laviadelleterme usa il repo del plugin

- `wp-content/plugins/plugin-custom-skianet` diventa un **submodule** fermato a un tag.
- Nei due workflow `actions/checkout` va con `submodules: true`. Il repo del plugin è privato e `GITHUB_TOKEN` non
  legge altri repo privati, quindi serve una **deploy key** in sola lettura sul repo del plugin, con un secret qui.
- In `.github/deploy-exclude.txt` va aggiunto `wp-content/plugins/plugin-custom-skianet/.git`. In un submodule `.git`
  è un file, e la riga `.git/` vale solo per le cartelle.
- Se il submodule non viene scaricato, il passo `composer install` non trova la cartella e il deploy si ferma prima
  di caricare qualcosa. È il comportamento giusto.
- I percorsi di `.ddev/` (`dopo-il-pull.sh`, `pull-file.sh`, `riallinea-staging2.sh`) e di `deploy-exclude.txt`
  restano validi.
- Come si lavora: si modifica e si committa nel repo del plugin, si crea il tag, poi qui si sposta il submodule su
  quel tag e si committa.

### 5. Messa online su laviadelleterme

1. Prova in locale.
2. Chiavi nel wp-config di staging2, deploy su staging2. Controllare che la pagina mostri gli stessi valori di oggi,
   poi rifare le prove del passo 2.
3. **Disattivare Addify su staging2** e rifare le prove. Per un po' gli stati li registrano in due: non dà problemi.
4. Chiavi nel wp-config di produzione. Deploy col bottone, prima in prova e poi davvero. Poi si disattiva Addify in
   produzione. I suoi post `order_status` possono restare.

### 6. termeshop

- Si parte dalla copia scaricata al passo 0, confrontata con il tag del passo 1.
- Configurazione: prenotazioni spente, marchio Termeshop, la sua chiave. Il testo dei "link utili" e l'azzurro
  `#60A4B7` si recuperano da `72ae727`.
- I nuovi ordini finiscono in `not-booked`, come qui (deciso il 2026-12-18). Gli ordini vecchi restano in
  `coupon-sent`, che il plugin registra. Lo staff di termeshop va avvisato che lo stato si chiama diversamente.
- `plugin-custom-termeshop` va disattivato solo dopo, controllando che `coupon-sent` resti registrato.
- Non si sa come si fa il deploy di termeshop: il repo non ha un workflow.

### 7. lvdt-pro

- **È il sito che ne ha più bisogno.** Vende decine di codici per ordine, e con la versione di marzo il sync dentro il
  pagamento supera il limite di SiteGround: l'ordine 117832 (30/11/2026) ha perso 18 codici su 40. Il sync in
  background (dal 2026-12-18, nel plugin di qui) risolve, e "Reinvia a TermeGest" recupera quell'ordine: rimanda tutti
  i codici, e quelli già venduti rispondono 0. Fino ad allora gli ordini grandi di pro vanno controllati a mano.
- Si parte dalla copia scaricata, come per termeshop.
- **Solo codici** (deciso il 2026-12-18): prenotazioni spente, ordini in `not-booked`. Il cliente prenota su
  termegest.it. Serve ancora la risposta di TermeGest sul prezzo B2B.
- Va provata la fattura automatica con la catena degli stati.
- Il badge della thank-you è un problema del tema di lvdt-pro, non del plugin: va trattato a parte.
- Il deploy di lvdt-pro oggi carica solo il tema: va esteso al plugin, come al passo 4.

## Domande aperte

Le quattro decisioni sono state prese il 2026-12-18 (vedi la tabella in cima). Restano aperte solo le risposte di
TermeGest del passo 0.3:
1. La chiave di cifratura è la stessa per tutti i canali?
2. lvdt-pro ha una chiave di setVenduto sua?
3. Per lvdt-pro, a setVenduto va il prezzo B2B scontato?
