# Review del Figma, 2026-12-14: carrello, checkout e account

Critica fatta con `/design:design-critique` sulla copia del Figma (`FlyQDNT8ssNCelec1vBdvk`). Il metro sono PRODUCT.md
e DESIGN.md. **Applicate al Figma lo stesso giorno**: vedi la sezione in fondo. Il codice non è stato toccato. Non rimetto in discussione le decisioni prese
nelle review di oggi: "SCEGLI" su tutte le card dello shop, `Card esperienza` per Private SPA e massaggi, Gold per
ultimo, "Persone" come proposta di nome unico (ancora da decidere), stile `Nota` a 14px.

Nodi:
- pagina `Carrello, checkout e account`: `Carrello` (`137:596`), `Checkout` (`4015:995`), `Login e registrazione`
  (`4016:1332`), `Il mio account` (`4016:1210`);
- pagina `Mobile`: `Mobile – Carrello` (`4068:441`), `Mobile – Mini carrello aperto` (`4068:390`);
- `Componenti`: `Mini carrello` (`4043:354`), `Notice` (`4009:867`), `Badge stato` (`4014:1007`), `Campo di testo`
  (`4007:853`), `Checkbox` (`4007:861`), `Metodo di pagamento` (`4014:1042`).

Testi, font, colori e componenti sono letti dai nodi. I vincoli vengono dal codice: `wc-notices.scss`,
`mini-cart.scss`, `checkout.scss`, `stripe-upe-appearance.scss`, `newsletter.php`/`.scss`,
`Booking_Cart_Handler`, `Booking_Checkout_Fields`, `Booking_Order_Status`. Nomi e prezzi dei prodotti vengono dal
dump locale ripulito del 2026-12-10.

## Impressione generale

Le schermate fatte il 2026-12-09 (checkout, login, account, carrello mobile, mini carrello) sono ordinate e
composte con i componenti del design system. Il checkout in particolare ha già il posto giusto per newsletter,
wallet, metodi di pagamento e dichiarazione di idoneità. Ci sono però tre problemi:
- **Il carrello desktop è rimasto il mockup del 2024.** La riga non ha nome, il prodotto è un rettangolo grigio e il
  prezzo ha un formato a sé. Non c'è differenza fra una prenotazione e un coupon, che invece il carrello mobile
  distingue bene.
- **Tre componenti del design system non corrispondono al codice**: `Notice`, `Campo di testo` e il riquadro
  newsletter. Il codice è stato rifatto apposta per contrasto e coerenza, il Figma è rimasto alla versione di prima.
  Chi parte dal Figma rifarebbe gli errori già corretti.
- **I dati della prenotazione hanno ancora un vocabolario diverso per ogni schermata.** Figma e codice non si
  somigliano, e nessuno dei due coincide con le pagine appena riviste (shop, PDP, strutture).

**Funziona:**
- Mobile: `Voce carrello mobile` con le varianti Prenotazione e Coupon. La prenotazione ha la quantità fissa
  ("2 persone", `Selettore quantità` Tipo=Fisso), struttura, data, fascia e persone, e il prezzo "a persona". Il
  coupon ha − / + e "Coupon da prenotare". È esattamente la distinzione che chiede `Booking_Cart_Handler`.
- Checkout: la dichiarazione di idoneità è dopo i metodi di pagamento e prima di "Effettua ordine". È dove la stampa
  il plugin (`woocommerce_review_order_before_submit`), con lo stesso titolo e la stessa frase di conferma.
- Checkout: la nota del consenso newsletter è parola per parola quella di `laviadelleterme_newsletter_nota_consenso()`
  ("Consenso dato il 03/11/2026 in fase di registrazione. Puoi revocarlo togliendo la spunta."), e il riquadro sta
  sotto i dati di fatturazione, cioè dove `#payment` non lo cancella a ogni aggiornamento.
- Checkout: "Hai un codice promozionale?" evita la parola "coupon", che su questo sito vuol dire biglietto regalo.
- Account: la tabella ordini con badge di stato e "PAGA" sull'ordine in attesa porta il cliente all'unica azione
  che conta.
- Prezzi in carrello, checkout e mini carrello nel formato di WooCommerce ("€149,00"), come deciso per lo shop.
- Login: accesso e registrazione affiancati, con i pulsanti social sotto "oppure". Il consenso newsletter non è
  spuntato di default, come nel form vero.

## Priorità

1. **Il carrello desktop va rifatto con i pezzi del mobile.** Oggi (`137:596`):
   - nella colonna PRODOTTO c'è "€37,00" al posto del nome, e la miniatura è un rettangolo `#d9d9d9`;
   - la riga non dice né data né struttura. La quantità ha uno spinner modificabile, anche se il notice parla di un
     "Ingresso", che quindi può essere una prenotazione;
   - "Totale carrello" e le card hanno l'ombra (`#000` al 25%, sfocatura 7; card al 15%), contro la regola del piatto;
   - le card "Completa la tua esperienza" sono `Card prodotto` con "€180,00 - €210,00" e "250€", mentre nello shop
     gli stessi prodotti sono `Card esperienza` con il chip "Per 2 persone" e "da €180,00".

   Proposta: una riga per articolo, come `Voce carrello mobile`, in una colonna di circa 760px:
   - foto 80px;
   - nome e dati della prenotazione in `testo/secondario` (dopo la correzione del contrasto, vedi Accessibilità);
   - quantità: "2 persone" come testo fisso, oppure − / + per il coupon;
   - prezzo unitario e totale;
   - cestino.

   Il riepilogo resta a destra, senza ombra: fondo `sfondo/grigio`, oppure bordo `bordo/leggero` con `raggio/lg`.
   Le card sotto diventano le istanze di `Card esperienza`. Tabella o righe, è il template carrello del widget
   Elementor che decide cosa si può fare: va controllato prima di disegnare.

2. **Prenotazione e coupon devono parlare la stessa lingua in carrello, mini carrello, checkout, email e account.**
   Oggi per gli stessi dati ci sono quattro versioni:

   | Dove | Struttura | Data e ora | Persone | Ingresso |
   |---|---|---|---|---|
   | Figma checkout | "Luogo: Terme Genova" | "Data: …", "Fascia oraria: …" | "Ingressi: 1 uomo, 1 donna" | (nel nome) |
   | Figma mini carrello | "Terme Genova · 12/12/2026 · 10:00–13:00" | (nella riga) | non c'è | (nel nome) |
   | Codice, carrello e checkout (`display_booking_data_in_cart`) | "Prenotazione: Terme di Genova - 12/12/2026" | **l'orario non c'è** | "Ospiti: 1 uomo, 1 donna" | (nel nome) |
   | Codice, ordine (email, account) | "Location" | "Data Prenotazione", "Orario", **"Fascia ID"** | "Ingressi Uomo", "Ingressi Donna" | "Tipo Ingresso: 4 Ore" |

   Il nome della riga, poi, è quello del prodotto WooCommerce scelto dalla categoria TermeGest: "Ingresso Lunedì -
   Domenica - Mezza Giornata" (p2, €59), "Ingresso Lunedì - Venerdì - Mezza Giornata" (p1, €49), "… - Giornaliero"
   (€79/€89), "Ingresso Serale da 3 ore" (€39), "Ingresso Lunedì - Domenica 4 Ore Per Festività Natalizie" (€65).
   "Lunedì - Domenica" è un'informazione da coupon: su una riga con la data non serve e confonde. Nel Figma la riga è
   "Ingresso Lunedì – Venerdì" il 12/12/2026, che è un sabato, a €37,00, un prezzo che nessun ingresso ha.

   Proposta, da decidere insieme al "nome unico per le formule" aperto nelle review precedenti:
   - riga prenotazione: titolo = l'ingresso ("Mezza giornata"), poi "Terme di Genova · sab 12/12/2026 · 10:00–13:00"
     e "2 persone (1 uomo, 1 donna)". Il nome del prodotto resta quello di WooCommerce (codici, PDF, TermeGest), e
     il titolo si cambia solo in visualizzazione con `woocommerce_cart_item_name` per le righe con `booking_id`;
   - etichette uguali dappertutto: **Struttura, Data, Orario, Persone**. Il codice va allineato:
     - `display_booking_data_in_cart()` deve aggiungere l'orario, che è già nel carrello
       (`booking_time_slot_label`);
     - `add_booking_data_to_order_items()` deve rinominare "Location" e nascondere "Fascia ID": con un `_` davanti
       ce n'è già una copia nascosta, `_booking_fascia_id`;
   - nei mockup "Terme di Genova" (il nome di `Booking_Handler::$locations`), non "Terme Genova";
   - prezzi veri nei mockup: per esempio mezza giornata del sabato a Genova, 2 × €59,00 = €118,00.

3. **I componenti `Notice`, `Campo di testo` e newsletter vanno riportati al codice.**

   | Componente | Figma | Codice |
   |---|---|---|
   | `Notice` (3 varianti) | fondo `#f8f8f8`, bordo solo in alto (5px), angoli vivi, icona tonda, testo `#424242`, pulsante grigio `#d9d9d9` | `wc-notices.scss`: tinta al 18% del colore di stato, bordo pieno da 1px con 4px a sinistra, `raggio/md`, **nessuna icona**, testo nel colore scuro dello stato, pulsante con il contorno nel colore del notice |
   | `Campo di testo` | fondo bianco, bordo `#424242`, raggio 3, testo 14px, alto 46 | campi del checkout (widget Elementor, pagina 960): `#F1F1F1`, nessun bordo, angoli vivi, padding 16px, **16px**. Su DESIGN.md è "Campi dei form" |
   | Riquadro newsletter | fondo `#f8f8f8`, senza bordo, etichetta 14px, casella 13px | `newsletter.scss`: tinta blu al 10%, bordo blu con 4px a sinistra, `raggio/md`, etichetta 16px semibold, casella 20px |

   Il CLAUDE.md dice che `Notice` ha "gli stessi colori di `wc-notices.css`": oggi non è vero. Il notice verde del
   carrello con il pulsante grigio è il caso più visibile: sul sito il pulsante è verde, a contorno.
   Il campo a 14px è anche un problema di uso: sotto i 16px iOS fa lo zoom quando il cliente tocca il campo, che è
   il motivo per cui il tema porta gli input a 16px fino al tablet.
   Nella review delle strutture `Campo di testo` è stato lasciato com'era perché "usato anche nella newsletter e dentro
   i metodi di pagamento". Proposta: una proprietà `Stile` con due valori. `Checkout` (grigio, senza bordo) diventa il
   default. `Su grigio` è bianco, senza bordo, e serve dentro il riquadro della carta: è ciò che fa il campione
   `#wc-stripe-hidden-style-input`.

4. **I wallet bloccati devono dire perché.** Quando la dichiarazione non è spuntata,
   `output_express_payment_blocker_js()` porta Apple Pay e Google Pay al 40% di opacità e ci mette sopra un velo con
   un solo `title` ("Accetta la dichiarazione di idoneità per procedere"). Il `title` su un telefono non si vede. I
   wallet stanno circa 480px sopra la dichiarazione: chi tocca Apple Pay vede un pulsante sbiadito che non risponde.
   Nel Figma i wallet sono pieni mentre la casella è vuota, cioè uno stato che sul sito non esiste.
   Proposta:
   - una variante `Bloccato` di `Pulsante wallet` (40%) e, sotto i due pulsanti, una riga visibile: "Per pagare con
     Apple Pay o Google Pay conferma prima la dichiarazione di idoneità ↓", con un link che scorre fino alla casella;
   - nel codice è una piccola modifica allo stesso script: un elemento di testo al posto del `title`;
   - la stessa schermata senza dichiarazione, per un carrello di soli coupon (la dichiarazione esce solo con
     `cart_has_booking()`). Lì i wallet sono sempre attivi.

   In alternativa la dichiarazione può salire sopra i wallet, ma serve un altro hook: oggi è dentro `#payment`, che si
   ridisegna via AJAX. È un cambio più grosso, da valutare solo se la riga sopra non basta.

5. **La versione mobile del checkout non c'è**, come quelle di login e account. È la schermata dove il problema dei
   wallet pesa di più: il tocco sul pulsante sbiadito e la casella 3–4 schermate più in basso. Da disegnare almeno:
   riepilogo ordine richiudibile, wallet in colonna (il codice li mette in colonna sotto 768px),
   dichiarazione e pulsante.

## Altri punti

### Carrello mobile e mini carrello
- **Quantità fissa che sembra un campo.** Il "2" di `Selettore quantità` Tipo=Fisso è un riquadro grigio con il
  bordo, quindi sembra modificabile. Nel codice è uguale (`disable_quantity_change()`, con uno stile inline `#f5f5f5`,
  `#ddd` e raggio 4px fuori scala). Proposta: solo testo, "2 persone", e sotto una nota piccola: "Per cambiare persone
  o data, elimina e prenota di nuovo". Oggi il cliente non sa come si cambia.
- **"Coupon da prenotare"** sotto il massaggio è utile, ma nel codice non esiste: per le righe senza prenotazione
  `display_booking_data_in_cart()` non aggiunge nulla. Va aggiunto lì, con lo stesso testo nel mini carrello.
- **Due mini carrelli diversi.** Il componente desktop ha "Il tuo carrello" in Mulish 18 e "Subtotale:" con i due
  punti. Il mobile ha "Il tuo carrello (2)" in Amiri 22 e "Subtotale" senza. Proposta: Amiri, col numero, senza due
  punti, in tutti e due.
- **La × è in alto a destra nel Figma, in basso all'altezza del prezzo sul sito.** `mini-cart.scss` ha spostato di
  proposito lo spazio della × sulla sola riga del prezzo, perché la data non andasse a capo. Conviene disegnarla dove
  la mette il codice.
- **Le persone mancano nel mini carrello Figma**, il sito le mostra ("Ospiti"). Il sito invece non mostra l'orario,
  il Figma sì. Vedi priorità 2.
- **Il prezzo "2 × €37,00" in blu.** Il blu è il colore delle azioni, e il prezzo non è un link. Proposta: `#424242`,
  in grassetto. Nel mini carrello vero il colore lo decide Elementor: controllare che non sia il primario del kit.
- **"CHECKOUT"** nel mini carrello, "PROCEDI AL PAGAMENTO" nel carrello: proposta "PROCEDI AL PAGAMENTO" in tutti e
  due. Si cambia dall'editor del widget, non dal tema.
- "Visualizza carrello" come pulsante secondario (`Button_Dark`, bianco con testo blu) è la proposta già fatta per il
  sito il 2026-11-13: il Figma la segue. Resta da impostare nell'editor.
- Il carrello mobile mostra "‹ Continua con gli acquisti" come link e il notice verde *senza* pulsante, mentre il
  desktop lo ha. Va bene come scelta per il mobile, ma sul sito il pulsante nel notice c'è comunque: o si nasconde
  con CSS, o il mockup lo mostra.
- Mancano gli stati vuoti: carrello vuoto e mini carrello vuoto. Proposta: una riga e due pulsanti alla pari,
  "PRENOTA" e "REGALA UN COUPON", le due porte di PRODUCT.md.

### Checkout
- **Campi carta.** Nel Figma: riquadro `#f8f8f8` con raggio 3, campi bianchi con il bordo scuro, 14px. Sul sito:
  il `.payment_box` è `#F1F1F1` (lo impone il widget) e dentro l'iframe Stripe copia dal campione
  `#wc-stripe-hidden-style-input` campi bianchi, senza bordo, padding 16px, Muli 16px. Etichette ("Numero carta"…)
  e segnaposto sono di Stripe e non si scelgono. Il mockup deve mostrare questo.
- **Metodo scelto**: sul sito ha il bordo blu e un fondo blu al 5%. Nel Figma è bianco. Va aggiunto il fondo, che
  però nel codice è un `rgba(0, 116, 160, 0.05)` scritto a mano: va portato in `_colors.scss`.
- **"Visa · Mastercard · Ar"**: il testo esce dal riquadro ed è tagliato. Sul sito al posto del testo ci sono i
  loghi delle carte che stampa Stripe: meglio disegnare quelli.
- **Satispay** sul sito ha il logo (img alta 22px, `label img` in `checkout.scss`), non solo la parola.
- **Wallet**: il Figma li mostra tutti e due. Un dispositivo ne mostra di solito uno solo (Apple Pay su Safari,
  Google Pay su Chrome), più a volte Link. Il codice li fa larghi uguali, quanti che siano. Basta una nota nel
  mockup.
- **Separatori e bordo del riepilogo ordine** in `#8c8c8c` pieno: troppo scuri rispetto a `c.$line-strong` (0.15)
  del codice. `bordo/leggero`.
- **Carte salvate**: per un cliente loggato con una carta salvata, Stripe mostra l'elenco ("Visa che termina con
  4242") e "Salva i dati di pagamento". Il tema li stila già: manca solo la variante nel Figma.
- **Da non loggati** il checkout ha un secondo form di registrazione (widget globale 91270), che il mockup non
  mostra. Probabilmente è il caso più frequente (il dato non l'ho verificato). Va disegnato almeno una volta.
- **Dichiarazione di idoneità**: casella da 13px, come tutte le `Checkbox`. Il codice la stampa con stili inline
  (bordo `#dee2e6`, raggio 4px fuori scala, fondo da una variabile del kit), quindi il Figma non si può realizzare
  solo con il CSS del tema: serve una classe nel plugin.
- **"Hai un codice promozionale?"** è un notice Info, quindi ambra, il colore che DESIGN.md riserva agli avvisi.
  È un'offerta, non un avviso: si può lasciare (è `woocommerce-info` in tutto il sito), oppure renderlo una riga di
  testo con link. Il rischio vero è un altro: chi ha un **coupon regalo** può provare a inserirlo qui. Proposta:
  sotto il campo, "Il coupon regalo non si usa qui: si prenota su termegest.it".
- "EFFETTUA ORDINE" è il testo di WooCommerce. Va bene. "PAGA E PRENOTA" per un carrello con prenotazione sarebbe
  più chiaro, ma è un filtro in più: da valutare.

### Account e login
- **I badge di stato sono pieni.** `Badge stato` ha il fondo nel colore pieno (`#22a064`, `#dc7800`, `#c81e1e`) con
  il testo scuro sopra: 2,1:1, 2,6:1 e 1,3:1. "In attesa di pagamento" si legge appena. Nel codice
  (`booking-status`) il fondo è una tinta al 10%. Va corretto il componente: probabilmente si è persa l'opacità del
  fondo.
- **I badge non esistono nella pagina ordini dell'account.** Oggi stanno solo su thank-you e order-pay, per riga
  d'ordine. Nella tabella dell'account il sito mostra il nome dello stato del plugin Custom Order Status. Per il
  mockup serve codice (`woocommerce_my_account_my_orders_column_order-status`). C'è anche un problema di
  significato: un ordine misto (prenotazione + coupon) diventa `booked`, quindi "Prenotato", e i coupon da
  prenotare non si vedono. "Da prenotare" va bene solo per gli ordini di soli coupon. Le parole devono essere quelle
  dei badge del thank-you: lì l'ambra dice "Usa i codici per completare la prenotazione".
- **Tre "VISUALIZZA" pieni blu più "PAGA"**: quattro pulsanti uguali in una tabella, e quello urgente non si
  distingue. Proposta: "Visualizza" come link (o `Button_Dark`), pieno solo "PAGA".
- **Le card di login** hanno bordo `#8c8c8c` e ombra: togliere l'ombra e usare `bordo/leggero`, come per il
  riepilogo del carrello.
- **Il form di registrazione vero** è un form Elementor Pro (`registrazione_utente`), con campi e casella decisi
  nell'editor, quindi il mockup va riportato lì a mano. Il testo della privacy, "Ho letto la tutela della privacy",
  va verificato col cliente.
- Mancano le pagine interne dell'account: dettaglio ordine (dove si vedono i codici e i dati della prenotazione,
  vedi priorità 2), Dettagli account con il riquadro newsletter. Sono quelle che il cliente apre davvero dopo un
  acquisto.

## Coerenza con shop, PDP e strutture

| Elemento | Qui | Altrove | Proposta |
|---|---|---|---|
| Prezzi | "€149,00" (WooCommerce) | Shop e PDP "€49,00"; strutture (card e "Orari e prezzi") "€ 49" | **Da decidere una volta per tutte.** Carrello, checkout, email e PDF li stampa WooCommerce e non si disegnano: il formato si cambia solo da WooCommerce → Impostazioni → Posizione valuta. Consiglio: "A sinistra con spazio" ("€ 49,00" ovunque lo stampi WooCommerce), con le cifre tonde "€ 49" accettabili solo nei testi Elementor delle strutture. Altrimenti le strutture tornano a "€49,00" |
| Prezzi | "250€", "€180,00 - €210,00" (carrello desktop) | Shop "da €180,00" | Le istanze di `Card esperienza` |
| Nomi degli ingressi | "Ingresso Lunedì – Venerdì" su una prenotazione | Shop e strutture "Mezza giornata / Giornata intera / Serale"; form "4 Ore / Giornaliero / Serale" | Priorità 2 |
| Persone | "Ingressi: 1 uomo, 1 donna", "persone" | Stepper "Persone", form "Numero di ingressi", PDP "Ospiti", codice "Ospiti" | "Persone" |
| Strutture | "Terme Genova" | "Terme di Genova" ovunque | "Terme di Genova" |
| Pulsanti delle card | "SCEGLI" | "SCEGLI" (deciso) | Va bene |
| Pulsante d'acquisto | "PROCEDI AL PAGAMENTO", "CHECKOUT", "EFFETTUA ORDINE" | — | Togliere "CHECKOUT" |
| Grigio chiaro | `#f8f8f8` (notice, newsletter, carta, intestazione tabella, menu account) | `sfondo/grigio` `#F1F1F1` = Fondo Grigio | `sfondo/grigio` |
| Linee | `#8c8c8c` pieno, `#dddddd` | `bordo/leggero` | `bordo/leggero` |
| Ombre | riepilogo carrello, card, card login, mini carrello | Regola del piatto | Togliere. Il mini carrello può tenerla solo se si decide che i pannelli sopra la pagina sono l'eccezione |

## Accessibilità

- **Testo secondario `#8c8c8c`**: 3,36:1 su bianco e 3,17:1 su `#f8f8f8`. Qui è usato per i dati della prenotazione
  (il contenuto più importante della riga), la nota newsletter, i segnaposto, "— OPPURE —" e il testo privacy. È la
  variabile da alzare a circa `#6b6b6b`, già proposta nella prima review di oggi.
- **Badge dell'account**: 1,3–2,6:1, vedi sopra.
- **Testo privacy nel codice**: `#888` a 0,8rem, 3,5:1. Il separatore wallet è `#999`, 2,85:1. Sono letterali di
  `checkout.scss` da portare in `_colors.scss` con un grigio che passi.
- **Caselle da 13px** (termini, dichiarazione, login, registrazione): nel codice termini e newsletter sono già a
  18–20px. Portare `Checkbox` a 20px.
- **Bersagli piccoli**: cestino 20×20 e × del mini carrello 24×24. Su mobile l'area toccabile deve arrivare a 44px,
  anche se l'icona resta piccola.
- **Contrasti che passano**: bianco su Blu Terme (5,2:1) e i testi principali `#424242` (oltre 7:1 su bianco e su
  `#d9d9d9`).
- Il titolo del mini carrello deve essere il nome del dialogo (`aria-labelledby`), e la × deve avere "Chiudi il
  carrello" come etichetta accessibile: da controllare sul widget Elementor.

## Riepilogo delle priorità

1. **Carrello desktop rifatto** con le righe del mobile: prenotazione con quantità fissa e dati, coupon con − / +,
   niente ombre, card `Card esperienza`.
2. **Un solo vocabolario per i dati della prenotazione** (Struttura, Data, Orario, Persone) in Figma e nel codice,
   titolo della riga = l'ingresso, "Fascia ID" nascosto, prezzi veri nei mockup.
3. **`Notice`, `Campo di testo` e riquadro newsletter riportati al codice**, con i campi a 16px.
4. **Stato bloccato dei wallet con una riga visibile** che rimanda alla dichiarazione, e la variante senza
   dichiarazione per i soli coupon.
5. **Checkout mobile**, poi login e account mobile.

Da decidere con l'utente prima di applicare: il formato dei prezzi (tabella sopra), il nome unico delle formule, e se
il titolo delle righe prenotazione si cambia con un filtro.

Da verificare col cliente: il testo della privacy nella registrazione, "PAGA E PRENOTA" al posto di "EFFETTUA
ORDINE".

## Applicati al Figma il 2026-12-14

Su richiesta dell'utente ("applica tutte le modifiche"). **Solo il Figma: il codice del plugin e del tema non è stato
toccato**, le modifiche che servono sono elencate in fondo.

**Variabili**
- `testo/secondario` punta al nuovo primitivo `grigio/600` `#6b6b6b` (era `#8c8c8c`, 3,36:1): **cambia ovunque**.
- Tinte di stato come nel codice: `sfondo/successo|attenzione|errore-badge` (0,1, come `.booking-status`) e
  `-notice` (0,18, come `wc-notices.css`), più `sfondo/brand-tenue` `#f2f8fa` per il metodo di pagamento scelto e il
  riquadro newsletter.

**Componenti**
- `Notice`: tinta 0,18, bordo pieno del colore di stato con la barra di 4px a sinistra, `raggio/md`, niente icona,
  testo nel colore di stato, pulsante contornato nello stesso colore. Va a capo da solo: sotto i 240px di messaggio il
  pulsante scende sotto il testo (serve sul mobile).
- `Badge stato`: tinta 0,1 al posto del pieno chiaro.
- `Checkbox`: casella da 20px.
- `Campo di testo`: nuova proprietà `Stile` — `Bordato` (com'era), `Checkout` (grigio pieno senza bordo, padding 16,
  alto 56, testo a 16px, come il widget Checkout di Elementor) e `Su grigio` (bianco, per i campi carta nel riquadro
  grigio, come `#wc-stripe-hidden-style-input`). `Campo con etichetta` usa `Checkout`.
- `Metodo di pagamento`: scelto = `sfondo/brand-tenue` con bordo blu; campi carta su `sfondo/grigio` con `raggio/lg`.
- `Pulsante wallet`: ora è un set con `Stato` = Attivo / Bloccato (opacità 0,4, come
  `output_express_payment_blocker_js`).
- `Mini carrello`: titolo "Il tuo carrello (2)" in Amiri, "Subtotale" senza due punti, niente ombra, "PROCEDI AL
  PAGAMENTO", voce con i dati della prenotazione e "2 × €59,00". `Voce mini carrello`: × con area di 44px.
- `Voce carrello mobile`: cestino con area di 44px; la variante Prenotazione dice "Per cambiare persone o data,
  elimina e prenota di nuovo." `Selettore quantità` Fisso: solo testo, senza riquadro.
- `Riepilogo carrello`, card del login: niente ombra (regola del piatto), `sfondo/grigio`, `bordo/leggero`.
- `Riga ordine`: "VISUALIZZA" come `Button_Dark`. `Voce menu account`: `sfondo/grigio` e `bordo/leggero`.

**Schermate desktop**
- `Carrello` rifatto in auto-layout: notice di aggiunta, riga prenotazione (quantità fissa, Struttura / Data / Orario
  / Persone) e riga coupon (− / +), "‹ Continua con gli acquisti", riepilogo a 440px, "Completa la tua esperienza"
  con `Card esperienza`. Prezzi veri: Mezza giornata €59,00 × 2 + massaggio €75,00 = €193,00.
- Nuovo `Carrello – vuoto`, con PRENOTA e REGALA UN COUPON.
- `Checkout`: campi in stile `Checkout`, suggerimento coupon sotto il notice, riquadro newsletter azzurro con la barra
  a sinistra, riepilogo con il vocabolario della prenotazione, wallet bloccati con la riga "Per pagare con Apple Pay o
  Google Pay conferma prima la dichiarazione di idoneità ↓", dichiarazione su grigio.
- Nuovo `Checkout – soli coupon, carta salvata`: senza dichiarazione, wallet attivi, carta salvata "Visa che termina
  con 4242" e "Usa un nuovo metodo di pagamento".
- `Il mio account`: badge "Coupon da prenotare", "PAGA" primario sull'ordine da pagare, totale "€193,00 per 3
  articoli", intestazione su grigio. Nuove `Il mio account – Dettaglio ordine` e `– Dettagli account`.

**Schermate mobile**
- `Mobile – Carrello`: prezzi veri, notice con il pulsante sotto il testo, `Card esperienza` nel carosello.
- `Mobile – Mini carrello aperto`: testi come il desktop.
- Nuove: `Mobile – Checkout`, `Mobile – Login e registrazione`, `Mobile – Il mio account`, `Mobile – Mini carrello
  vuoto`.

**Non applicato al Figma**
- Il logo Satispay vero (non c'è nel file).
- Il form di registrazione ospite sulla checkout (widget globale 91270): resta com'è finché non si decide se scollegarlo.
- Le decisioni ancora aperte: formato dei prezzi ("€49,00" o "€ 49"), nome unico delle formule, "PAGA E PRENOTA".

**Da fare nel codice perché il sito somigli al Figma** (proposte, nulla è stato fatto):
- carrello e ordine: aggiungere l'orario, nascondere "Fascia ID", "Location" → "Struttura", meta "Coupon da
  prenotare" sulle righe senza prenotazione (`Booking_Cart_Handler::display_booking_data_in_cart()`);
- titolo delle righe prenotazione = l'ingresso ("Mezza giornata"), con un filtro sul nome dell'articolo, se deciso;
- wallet bloccati: una riga visibile al posto del solo `title` in `output_express_payment_blocker_js`;
- gli stili inline del plugin nella checkout portati nel tema; il grigio `#888` della privacy e `#999` del
  separatore wallet in `_colors.scss`, con un grigio che passi;
- account: la colonna con il badge di stato nella lista ordini.

## Prodotti suggeriti nel carrello (2026-12-16)

"Completa la tua esperienza" resta con Massaggio Standard, Private SPA e Private SPA con massaggio di coppia. Le due
Private SPA esistono solo a Saint-Vincent, quindi la loro etichetta dice "Per 2 persone · Solo a Saint-Vincent"
(`Carrello`, `Carrello – prenotazione con Promo Famiglia`); su `Mobile – Carrello`, dove non ci sta, "Per 2 · Solo a
Saint-Vincent".

Scartati dall'utente Pura Acqua, Ingresso Serale e Gold Ticket: chi ha già un ingresso nel carrello non ne aggiunge un
altro.

Sul sito la sezione non c'è ancora: nella copia locale nessun prodotto ha cross-sell impostati.
