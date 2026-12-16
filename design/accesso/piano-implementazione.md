# Accesso e registrazione a passi: piano di implementazione

Scritto il 2026-12-16. Il disegno è nel Figma, da far vedere al cliente prima di scrivere il codice. **Il passo 0 non
aspetta il cliente: va fatto subito.**

## Cosa si vuole ottenere

Chi compra deve accedere o registrarsi, e nessun pagamento (carta, Apple Pay, Google Pay, Satispay) si vede prima che
sia entrato. Oggi il checkout da sloggato mostra due form uno sotto l'altro e chiede due volte nome, cognome ed email.
Si passa a una domanda alla volta:

1. **Email**, oppure Google.
2. **a. Email già registrata**: solo la password. **b. Email nuova**: scelta della password e privacy. L'account si
   crea qui, e il cliente è già dentro.
3. **Checkout**, con l'email compilata e tutti i pagamenti. Nome, cognome e indirizzo si chiedono solo qui.

La stessa cosa vale per `/login-e-registrazione/`, aperta dal menu.

## Decisioni dell'utente (2026-12-16)

| Tema | Decisione |
|---|---|
| Ordini senza account | No, mai |
| Pagamenti prima dell'accesso | No, nemmeno i wallet o Satispay |
| Password | La sceglie il cliente durante la registrazione. Niente password generata e inviata per email |
| Nome e cognome | Solo nel checkout. Chi si registra e non compra resta senza nome: accettato |
| Via e indirizzo | Restano nel checkout |

## Dove sta nel Figma

| Cosa | Desktop (`Carrello, checkout e account`, fila a y=3000) | Mobile (`Mobile`, fila a y=12000) |
|---|---|---|
| 1 Email | `4319:5095` | `4319:3048` |
| 2a Hai già un account | `4319:5256` | `4319:3163` |
| 2a password sbagliata | `4319:5435` | `4319:3297` |
| 2a link inviato | `4319:5616` | `4319:3432` |
| 2b Crea il tuo account | `4319:5770` | `4319:3540` |
| 2b con errori | `4319:5933` | `4319:3657` |
| 3 Checkout, cliente nuovo | `4319:6097` | `4319:3775` |
| Dal menu, email | `4319:6285` | `4319:3937` |
| Dal menu, crea account | `4321:5676` | `4321:3765` |

Componenti nuovi nella sezione `Accesso (proposta 2026-12-16)` (`4318:1275`) di `Componenti`: `Pannello accesso`
(`4318:1532`, sei passi per due dispositivi), `Campo password` (`4318:1296`), `Email scelta` (`4318:1297`).

## Passo 0: le password in chiaro (subito, in produzione)

I due form Elementor di registrazione (pagine 93082 e 960) hanno fra le azioni "Raccogli invii" (`save-to-database`),
che scrive anche il campo password, **in chiaro**, in `wp_e_submissions_values`. Verificato in locale il 2026-12-16.

1. Togliere "Raccogli invii" dalle "Azioni dopo l'invio" dei due form. Alla registrazione non serve, e nemmeno al
   consenso newsletter, che legge il POST.
2. Cancellare gli invii già raccolti di quei form, anche dal cestino di Elementor → Invii.
3. Controllare che non restino valori:
   ```bash
   wp db query "SELECT COUNT(*) FROM $(wp db prefix)e_submissions_values WHERE \`key\` = 'password'"
   ```
4. Stesso controllo su staging2. I backup precedenti contengono ancora quei dati: lo valuta chi segue la privacy.

Lo stesso tipo di form c'è in quattro template di Elementor (66809, 67328, 91270, 116466): controllare se sono usati.

## L'idea tecnica: i gestori di WooCommerce, non un form Elementor

`WC_Form_Handler` ha già accesso, registrazione e password dimenticata, su `wp_loaded`. Il tema stampa il pannello e
manda i campi che quei gestori si aspettano:

| Passo | Chi lo gestisce | Campi |
|---|---|---|
| Email | **Codice nostro** | `laviadelleterme_accesso_email`, nonce |
| Password | `process_login()` | `login`, `username`, `password`, `rememberme`, `redirect`, `woocommerce-login-nonce` |
| Account nuovo | `process_registration()` | `register`, `email`, `password`, `redirect`, `woocommerce-register-nonce` |
| Password dimenticata | `process_lost_password()` | `wc_reset_password`, `user_login`, `woocommerce-lost-password-nonce` |

Cosa si guadagna:
- la password non passa da Elementor né da Dynamic Content;
- un errore riporta alla stessa pagina, non a `wp-login.php`;
- il nuovo utente ha il ruolo `customer` (oggi è `subscriber`) e scatta `woocommerce_created_customer`;
- la destinazione dopo l'accesso resta quella di `laviadelleterme_destinazione_dopo_accesso()`, che legge già
  `redirect` e accetta solo indirizzi del sito.

**Invii normali, niente AJAX.** Ogni passo è un form con ricarica: funziona senza JavaScript, e i telefoni propongono
di salvare la password solo dopo un vero invio.

## Passi

### 1. Modulo `features/accesso/` nel tema

`accesso.php`, `scss/features/accesso/accesso.scss`, `accesso.js` (solo Mostra/Nascondi), riga in `functions.php`,
aumento di `Version`. Controllo `class_exists( 'WooCommerce' )` come negli altri moduli.

- Shortcode `[laviadelleterme_accesso]`. Niente per chi è già collegato. `origine="checkout"` o `"menu"` decide testi,
  destinazione, casella newsletter e nota "Nome, indirizzo e pagamento vengono subito dopo".
- **Passo email**, su `wp_loaded`: valida l'indirizzo, guarda `email_exists()`, salva email e passo in `WC()->session`
  e reindirizza alla stessa pagina con `#accesso`. Per un ospite la sessione WooCommerce va aperta con
  `set_customer_session_cookie( true )`, altrimenti su `/login-e-registrazione/` a carrello vuoto non viene salvata.
- "Cambia" svuota la sessione e torna al passo 1, con l'email già scritta nel campo.
- **La password non si rimette mai nel campo** dopo un errore.

### 2. Regole della registrazione

Filtro `woocommerce_process_registration_errors`, solo per il nostro form (campo nascosto):
- password di almeno 8 caratteri: WooCommerce non mette un minimo;
- privacy accettata. Il controllo è lato server, `required` nell'HTML non basta.

Gli errori vanno sotto il campo, come nel Figma, e non anche in un notice. WooCommerce aggiunge inoltre un notice che
dice "i dati di accesso ti sono stati inviati per email", falso perché quell'email è spenta: si sostituisce con
"Account creato. Mancano solo i tuoi dati e il pagamento."

### 3. Campi che il telefono sa compilare

| Campo | Attributi |
|---|---|
| Email | `type="email" autocomplete="username" inputmode="email" autocapitalize="none"` |
| Password esistente | `autocomplete="current-password"` |
| Password nuova | `autocomplete="new-password" minlength="8"` |

Nei passi con la password l'email resta nel form, così il gestore di password sa a quale account si riferisce.
Etichette sempre visibili, testo a 16px, aree toccabili di almeno 44px (anche "Cambia" e "Mostra"), errori collegati
con `aria-describedby` e `aria-invalid`, focus sul primo campo da correggere.

### 4. Password dimenticata, con ritorno al checkout

- `process_lost_password()` porta a `/my-account/lost-password/?reset-link-sent=true`. Se si arriva dal pannello si
  torna invece alla pagina di partenza, nello stato "Controlla la tua email".
- Si salva in sessione che il cliente veniva dal checkout. Su `woocommerce_customer_reset_password`, se il segno c'è
  e il carrello non è vuoto, si fa entrare l'utente (`wc_set_customer_auth_cookie()`: il link dimostra che l'email è
  sua) e si va al checkout. Negli altri casi resta il comportamento di oggi.
- Se il link si apre in un altro browser il carrello non c'è: per questo il testo dice "da questo dispositivo".
- `lost-password.scss` resta per chi arriva da altre strade.

### 5. Google

Solo Google: Facebook sul sito non è attivo. `[nextend_social_login provider="google" redirect="…"]` accetta la
destinazione: checkout o account. Da provare su staging2, perché in locale Nextend è spento:
- dopo Google si torna davvero al checkout, con il carrello pieno;
- un'email già registrata con la password si collega all'account esistente;
- chi si era registrato con Google non ha una password sua. Per questo il pulsante c'è anche in "Hai già un account".

Google rifiuta l'accesso dai browser interni di Instagram e Facebook: lì resta la strada dell'email.

### 6. Newsletter

- **Dal checkout** la casella non c'è nel pannello, perché compare un passo dopo, nel checkout.
- **Dal menu** sì, altrimenti chi si registra senza comprare non la vedrebbe più. Non preselezionata, testo di
  `LAVIADELLETERME_NEWSLETTER_TESTO`.

`user_register` in `newsletter.php` oggi riconosce solo il form Elementor. Va aggiunto il nostro form, con fonte
`registrazione`. MailUp riceve il contatto senza nome e lo aggiorna da solo al primo ordine (`profile_update`).

### 7. Il blocco lato server

In WooCommerce → Impostazioni → Account e privacy:
- ospiti: **no**, com'è già;
- creazione dell'account durante il checkout (`woocommerce_enable_signup_and_login_from_checkout`): **no** (oggi sì);
- password generata (`woocommerce_registration_generate_password`): **no**, com'è già.

Così chi non è entrato viene rifiutato sia da `WC_Checkout::process_checkout()` sia dalla Store API, che è la strada
dei wallet (`woocommerce_rest_guest_checkout_disabled`). Anche Stripe non mostra i pulsanti rapidi agli sloggati.
Il widget Checkout di Elementor ha opzioni legate a questa impostazione: controllare la pagina da collegati.

### 8. Elementor

- **Pagina 960 (Checkout)**: nel contenitore per gli sloggati (`74e618b`) due colonne: a sinistra un widget Shortcode
  con `[laviadelleterme_accesso origine="checkout"]`, a destra il riepilogo dell'ordine, in sola lettura. Su mobile il
  riepilogo è chiuso e sta sopra. Il titolo "Login" (`d3f71ee`) diventa "Checkout".
- **Pagina 93082**: un widget Shortcode con `origine="menu"` al posto dei due riquadri.
- Il riepilogo lo stampa il modulo (`<details>`, chiuso su mobile), con gli stessi dati del carrello. Non si può
  usare il widget Checkout, che porterebbe con sé i pagamenti.
- **Element Caching**: il pannello cambia a ogni richiesta. I widget Shortcode di solito non vengono salvati in cache:
  verificarlo, e nel caso aggiungere lo shortcode a `inc/elementor-element-cache.php`.
- **Cache di SiteGround**: escludere `/login-e-registrazione/`. Una pagina salvata ha un nonce scaduto, e i gestori
  di WooCommerce in quel caso non dicono nulla: il cliente preme "Continua" e non succede niente.

### 9. Checkout

Togliere "Nome azienda" e "Appartamento, suite…" (facoltativi). Controllare prima che non servano per le fatture. Via,
CAP, città e provincia restano: CAP, città e provincia vanno anche a TermeGest.

## Sicurezza

- **Il passo email dice se un indirizzo è registrato.** Lo fa già il form di oggi ("Un utente con questa email esiste
  già"), ma qui è più rapido da sfruttare: limite di tentativi per IP con un transient (per esempio 20 in 10 minuti).
- I tentativi di password passano da `wp_signon()`, quindi da SG Security. Verificare su staging2 che dopo troppi
  errori il cliente veda un messaggio nel pannello e non una pagina bianca.
- L'email passata fra i passi sta nella sessione, mai nell'URL: finirebbe nei log e in GA4.

## Prove

In locale, poi su staging2, da telefono vero (iPhone e Android):

1. Cliente nuovo con un coupon, e con una prenotazione: il carrello e i dati della prenotazione restano dopo la
   registrazione.
2. Cliente esistente: password giusta, sbagliata, dimenticata con ritorno al checkout.
3. Password corta, privacy non accettata, email non valida.
4. Da sloggato nessun pagamento a schermo, e un ordine inviato a mano a `?wc-ajax=checkout` e alla Store API viene
   rifiutato.
5. Apple Pay, Google Pay e Satispay **dopo** l'accesso, anche con la dichiarazione di idoneità.
6. Google: cliente nuovo, cliente esistente, ritorno al checkout (solo staging2).
7. Newsletter dal menu: storico con fonte e testo giusti, contatto su MailUp. Dopo il primo ordine arriva il nome.
8. `/my-account/view-order/123` da sloggato: dopo l'accesso si torna lì.
9. Carrello salvato da una visita precedente: dopo l'accesso WooCommerce può unirlo a quello nuovo.
10. Il telefono propone di salvare la password e poi la ricompila.
11. Tastiera e lettore di schermo: ordine dei campi, errori letti, focus visibile.

## Come si capisce se è servito

Prima di andare online, segnare da GA4 quante sessioni passano dal carrello a `begin_checkout` e da lì a `purchase`,
separando mobile e desktop. Riguardare dopo quattro settimane. `begin_checkout` potrebbe non scattare per gli
sloggati, che oggi non vedono il checkout: controllarlo prima di fare il confronto.

## Messa online

1. Passo 0, subito.
2. Ok del cliente sul Figma.
3. Codice in locale, poi push (staging2) e prove. Le pagine Elementor si cambiano a mano in ogni ambiente.
4. Produzione: deploy col bottone, poi le pagine 960 e 93082, le impostazioni di WooCommerce e l'esclusione dalla
   cache. Il codice da solo non cambia nulla finché lo shortcode non è in pagina, quindi si può caricare prima.
5. Per tornare indietro: revisione precedente delle due pagine e creazione dell'account nel checkout di nuovo su sì.
