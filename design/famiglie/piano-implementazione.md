# Famiglie e Promo Famiglia: piano di implementazione

Scritto il 2026-12-14. **Non partire prima che il cliente abbia approvato il disegno nel Figma.** Il disegno è
descritto in CLAUDE.md, sezione "Famiglie" sotto "Design di riferimento (Figma)".

## Cosa si vuole ottenere

Chi prenota online può dire quanti bambini porta e quanti anni hanno. Con questi dati il sito:
- blocca prima del pagamento un bambino sotto l'età minima della struttura;
- riconosce la Promo Famiglia e la fa vedere;
- dice quanto pagheranno i bambini in struttura;
- porta tutto fino all'ordine, all'email del cliente e alla nota per la struttura su TermeGest.

I bambini non si pagano online. Oggi si scrivono a mano nelle note dell'ordine.

## Regole (date dal cliente, confermate il 2026-12-14)

| Regola | Valore |
|---|---|
| Età minima | Champoluc (`monterosa-spa`) 1 anno, Genova 5, Saint-Vincent 10. Sempre **compiuti il giorno dell'ingresso** |
| Gratis sempre | Champoluc, fino a 2 anni compiuti |
| Tariffa bambini | Fino a 13 anni compiuti. Dai 14 anni si paga come adulto |
| Documento | Obbligatorio per ogni bambino. Senza documento il bambino non entra |
| Promo Famiglia | Tutte e tre le strutture. Mercoledì, fascia dalle 15:00, mezza giornata a prezzo pieno 49 € = categoria **`p1`**. I bambini (al plurale, nessun limite per adulto) entrano gratis |
| Esclusioni | Coupon regalo, Gold Ticket, altre promo, festivi, prefestivi, vacanze di Natale |
| Festivi | TermeGest dà alla fascia la categoria `p2` anche di mercoledì. La promo si esclude da sola, **senza un calendario delle feste nel codice** |
| Posti | I bambini **non** contano nei posti della fascia |
| Email alle strutture | Nessuna dal sito: se serve, la manda TermeGest |
| Nota TermeGest | Il campo `Note` ha limiti alti, quindi non si accorcia |

La tariffa dei bambini segue la categoria della fascia, la stessa che sceglie il prodotto dell'adulto:

| Categoria | Ingresso | Bambino |
|---|---|---|
| `p1` | mezza giornata lun–ven | 29,50 € (gratis con la promo) |
| `p2` | mezza giornata weekend/festivi | 42,00 € |
| `pm` | mezza giornata 24/12–6/1 | 59,00 € |
| `p3` | giornaliero lun–ven | 59,50 € |
| `p4` | giornaliero weekend/festivi | 72,00 € |
| `v3` | serale | 25,00 € |
| `v4` | serale 24/12–6/1 | 39,00 € |

Confermato dall'utente il 2026-12-14: tutte queste tariffe valgono normalmente, con qualunque ingresso e orario.
Solo la **Promo Famiglia** è legata al biglietto `p1` da 4 ore, perché si entra dalle 15:00 e il giornaliero non può
partire a quell'ora. Con giornaliero, serale o weekend i bambini pagano la loro tariffa in struttura.

## Una cosa da sistemare prima: la categoria arriva dal browser

`Booking_Handler::handle_ajax_submission()` prende `categorie`, `time_slot_label` e `disponibilita` da `$_POST`, cioè
da quello che il JavaScript ha letto prima da `check_availability_api`. `validate_category()` ragiona su quella
stringa. Chi modifica la richiesta può quindi mandare `,p1,` per un sabato:
- **già oggi** pagherebbe 49 € invece di 59 €, perché la variazione si sceglie dalla categoria;
- **con la promo** otterrebbe in più i bambini gratis di un giorno qualunque.

**Passo 0, da fare comunque.** Nel submit si richiama `skianet_termegest_get_disponibilita_by_day()` per data e
struttura, si cerca la fascia con `iddispo == fascia_id` e da lì si leggono `categorie`, l'orario (`fascia`) e i posti
liberi. I valori del POST si ignorano. È una chiamata SOAP in più per ogni prenotazione: si accetta, perché è la
stessa lettura che il form fa già un attimo prima. Va fatta anche se il progetto famiglie si fermasse.

## Modello dei dati

In sessione (`$_SESSION['termegest_booking']`), poi nel cart item e infine nella riga d'ordine:

| Chiave sessione / cart | Meta della riga d'ordine | Contenuto |
|---|---|---|
| `children_ages` | `_booking_children_ages` | età dei bambini, per esempio `6,9` |
| `num_children` | `_booking_num_children` | quanti sono |
| `promo_famiglia` | `_booking_promo_famiglia` | `1` se la promo si applica |
| `children_due` | `_booking_children_due` | totale da pagare in struttura, in centesimi |
| — | `_booking_promo_condizioni` | versione delle condizioni, per esempio `2026-12-14` |
| — | `Bambini` (visibile) | per esempio "2 (6 e 9 anni): gratis con la Promo Famiglia" |

**Il calcolo sta in un posto solo:** una classe nuova, `Booking_Famiglie`, in
`includes/class-booking-famiglie.php`, singleton come le altre. Contiene:
- `MIN_AGE` per struttura, `FREE_UNDER` (Champoluc 2), `CHILD_MAX_AGE` (13) e la tabella delle tariffe qui sopra;
- `evaluate( $location, $date, $slot_time, $category, array $ages )`, che restituisce `promo`, `due`, una riga per
  bambino (gratis / tariffa / sotto l'età) e gli errori;
- `is_promo_eligible()`: mercoledì (`wp_timezone()`), `$category === 'p1'`, ticket `4h`, orario della fascia ≥ 15:00;
- `note_for_termegest()` e `label_for_order()`, cioè i testi fissi;
- il testo delle condizioni, con la sua versione, letto anche dall'email.

Il JavaScript **non** ricalcola le regole: chiede l'esito al server (vedi sotto) e lo mostra. Una sola fonte di
verità, come per le etichette di `Booking_Handler::$locations`.

## Passi

### 1. Form di prenotazione

File: `templates/booking-form.php`, `assets/js/src/booking-form.js`, `assets/css/booking-form.css`, poi
`npm run build`.

- Lo STEP 5 diventa "Chi viene?". Sotto uomini e donne c'è "N. Bambini (fino a 13 anni)", da 0 a 10, con
  stepper come gli altri.
- Per ogni bambino c'è una riga "Bambino N" con un `<select>` 0–13, sotto la domanda "Quanti anni avranno il giorno
  dell'ingresso?". Le opzioni sono "meno di 1 anno", "1 anno", … "13 anni". Chi ha 14 anni si conta come adulto: lo
  dice un testo d'aiuto.
- Esito: endpoint AJAX nuovo `check_children_api` (nonce come gli altri), con struttura, data, `fascia_id` ed età. Il
  server rilegge la fascia (passo 0), chiama `Booking_Famiglie::evaluate()` e risponde con il riquadro da mostrare:
  - `Promo famiglia`;
  - `Da pagare in struttura`, con le varianti "mercoledì festivo" e "mercoledì prima delle 15:00";
  - `Età non sufficiente`;
  - `Documento`.
  Il JS lo chiama quando cambiano fascia, numero di bambini o età. Con un esito "età non sufficiente" il pulsante
  resta disabilitato.
- `handle_ajax_submission()` riceve `children_ages[]`, ricalcola tutto e **rifiuta** se un bambino è sotto l'età
  minima. Il controllo nel browser serve solo come aiuto.
- I bambini non entrano in `total_guests` né nel controllo dei posti (`save_booking()`). Il limite di 10 vale solo
  per gli adulti, come oggi. Per i bambini c'è un limite a sé, 10.
- **Nessun bambino e nessun cambiamento** per chi prenota da solo o in coppia: il campo parte da 0.

### 2. Pagina prodotto

File: `includes/class-booking-redirect.php`, `assets/css/pdp.css`.

- `redirect_to_product()` aggiunge alla URL `children` (le età, per esempio `6-9`) e `promo=1`.
  `get_pdp_booking()` li legge e li valida, ma **solo per mostrarli**: il carrello prende i dati dalla sessione, mai
  dalla URL.
- `render_pdp_title()` scrive "per 2 adulti e 2 bambini" invece di "per 2 ospiti". `render_pdp_summary()` aggiunge
  le righe "Adulti", "Bambini" e "Prezzo: 49€ x 2 adulti = 98€ · bambini 0€".
- Quando la promo c'è, sopra "Aggiungi al carrello" va il riquadro "Condizioni Promo Famiglia" (testo da
  `Booking_Famiglie`).

### 3. Carrello e ordine

File: `includes/class-booking-cart-handler.php`.

- `add_booking_data_to_cart()` e `get_cart_item_from_session()` copiano le chiavi nuove.
- `display_booking_data_in_cart()` aggiunge la riga Bambini, con "gratis con la Promo Famiglia" oppure "€ 84,00 da
  pagare in struttura". La riga sta nel carrello, nel mini carrello e al checkout.
- `add_booking_data_to_order_items()` scrive le meta della tabella sopra, compresa `Bambini` visibile.
  `format_order_item_meta()` aggiunge `Bambini` a `$visible_keys`, così si vede in admin, nell'email "Nuovo ordine",
  in "Il mio account" e nella thank-you.
- `get_booking_data_from_order_item()` restituisce anche età e promo, che servono a sync ed email.
- Alla creazione dell'ordine si aggiunge una nota privata: "Promo Famiglia applicata: 2 bambini gratis. Condizioni
  accettate al checkout (versione del …)". Hook `woocommerce_checkout_order_created`.

### 4. Checkout: condizioni

File: tema, `features/checkout/checkout.php`.

Il filtro `woocommerce_get_terms_and_conditions_checkbox_text` lavora solo se nel carrello c'è una riga con
`promo_famiglia`. In quel caso la frase diventa "Ho letto e accetto le condizioni di vendita e le condizioni della
Promo Famiglia", con il link a una pagina (o ancora) che riporta il testo di `Booking_Famiglie`. **Nessuna casella in
più.**

### 5. TermeGest

File: `includes/class-booking-termegest-sync.php`.

In `send_booking_codes()` la `$order_notes` di oggi (la nota del cliente, oppure "Prenotazione online - Ordine #…")
diventa così:
- prima la nota fissa di `Booking_Famiglie::note_for_termegest()`, se ci sono bambini;
- poi "ordine #…";
- in coda "Nota cliente: …".

La stessa nota va su **ogni** codice adulto, quindi il ciclo resta com'è. Esempi:

```
PROMO FAMIGLIA – 2 BAMBINI GRATIS (6, 9 anni) – mezza giornata € 49, mer 16/12/2026 15:00 – verificare documento bambini – ordine #120345 – Nota cliente: arriviamo in auto
BAMBINI – 2 (1, 7 anni): 1 paga in struttura € 42,00, 1 gratis (sotto i 2 anni) – verificare documento bambini – ordine #120346
```

Senza bambini la nota resta identica a oggi.

### 6. Email di conferma

File: `includes/class-booking-email-notification.php`.

`build_order_details()` aggiunge "Bambini: …" dopo Uomini/Donne. Se c'è la promo, sotto il dettaglio aggiunge il
blocco "Condizioni della promo" (stile inline, sfondo `#FCE6DC`) e l'avviso documento. Il testo viene da
`Booking_Famiglie`, come in pagina prodotto.

### 7. Pagine struttura e banner

In Elementor, più `scss/`, a mano sul sito.

- Il banner "Promo Famiglia", dopo la sezione Ingressi: si costruisce in Elementor, una volta per struttura. Il colore
  `#FCE6DC` va in `scss/_colors.scss` (`c.$famiglia`) e, se serve una classe, in un modulo del tema.
- Testi delle pagine allineati al Figma: età "compiuti", Monterosa "gratis fino a 2 anni", la striscia Promo famiglia
  anche a Saint-Vincent, la nota prezzi "i bambini si indicano nel modulo di prenotazione…".
- Il pulsante "PRENOTA UN MERCOLEDÌ" punta al form con `?struttura=…&promo=famiglia`. **Dipende** dal lavoro sulla
  pagina Prenota (form che accetta `?struttura=`), che non è ancora fatto. Fino ad allora porta al form normale e il
  testo spiega di scegliere un mercoledì dalle 15:00. Con `promo=famiglia` il calendario abilita solo i mercoledì
  (filtro in `buildDisabledDatesArray`, solo lato JS) e preseleziona "4 Ore".

## Ordine di lavoro e rilascio

1. Passo 0 (categoria dal server). Commit a sé: corregge un difetto che esiste già oggi.
2. `Booking_Famiglie` più l'endpoint `check_children_api`, senza interfaccia.
3. Form, poi pagina prodotto, poi carrello e ordine, poi TermeGest ed email. Un commit per passo, provato in DDEV.
4. Checkout, tema e banner Elementor.
5. Staging2: prova completa con un ordine vero (Stripe test). Poi il cliente verifica.
6. Produzione con il bottone, dopo l'ok del cliente.

## Prove (DDEV, TermeGest simulato)

- [ ] Coppia senza bambini, sabato: tutto identico a oggi (pagina prodotto, carrello, email, nota "Prenotazione
      online - Ordine #…").
- [ ] Genova, mercoledì 15:00, `p1`, bambini di 6 e 9 anni: promo in form, pagina prodotto, carrello, ordine ed
      email. Nota `PROMO FAMIGLIA` nel log `termegest-simulato`, su entrambi i codici.
- [ ] Genova, mercoledì 11:00: niente promo, € 59,00 da pagare, invito a cambiare orario.
- [ ] Mercoledì con fascia `p2` (simulare la risposta): niente promo, € 42 a bambino.
- [ ] Monterosa, bambini di 1 e 7 anni, sabato: 1 gratis, 1 a € 42.
- [ ] Saint-Vincent, bambino di 8 anni: il form blocca. Un POST forzato con l'età viene rifiutato dal server.
- [ ] POST con `categorie=,p1,` su un sabato: il server usa la categoria vera, quindi `p2` e 59 €.
- [ ] Natale (`pm`): niente promo, € 59 a bambino.
- [ ] Serale: niente promo, tariffa `v3`/`v4`.
- [ ] Due righe della stessa prenotazione nel carrello: ognuna tiene i suoi bambini (le meta sono per riga).
- [ ] Bambini a 0 dopo averne messi 2: nessuna meta e nessuna nota.

## Dubbi aperti (al 2026-12-14)

- **Il pulsante "PRENOTA UN MERCOLEDÌ" del banner.** Dovrebbe aprire il form con la struttura già scelta e solo i
  mercoledì abilitati (`?struttura=…&promo=famiglia`). Il form però non accetta ancora `?struttura=`: serve il
  lavoro sulla pagina Prenota, che non è fatto. Da decidere:
  - **(a)** si fa prima, o insieme, il pezzo del form che legge `?struttura=` e `promo=famiglia`, così il banner
    funziona del tutto dal primo giorno;
  - **(b)** il banner esce subito e porta al form normale, con il testo che invita a scegliere un mercoledì dalle
    15:00. Il link si aggiorna quando arriva il lavoro sulla pagina Prenota.

## Da rivedere (segnato il 2026-12-14 per il 2026-12-15)

- **La pagina prodotto che si apre dopo il form di prenotazione**, sia normale (Figma `Prenotazione – pagina
  prodotto`) sia con la Promo Famiglia (`Famiglie – pagina prodotto con Promo Famiglia`). Mancano il **testo
  descrittivo del prodotto** e le **condizioni di vendita** del biglietto: oggi ci sono solo frase, prezzo, riepilogo
  e pulsante. Va ridisegnata nel Figma prima di toccare `Booking_Redirect`. Probabile fonte dei testi: descrizione
  breve del prodotto e ACF `condizioni_vendita_pdf`, già decisi per la PDP coupon (vedi memoria "Bozza layout
  pagina shop").

## Fuori da questo lavoro

- Il form che accetta `?struttura=` e la pagina `/prenota/` nuova: progetto Prenota, in CLAUDE.md.
- La versione mobile del banner: va disegnata dopo l'approvazione.
- Un prodotto regalo "famiglia" nello shop: idea emersa il 2026-12-14, non decisa.
