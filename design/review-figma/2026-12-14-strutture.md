# Review del Figma, 2026-12-14: pagine Strutture

Critica fatta con `/design:design-critique` sulla copia del Figma (`FlyQDNT8ssNCelec1vBdvk`), pagina `Strutture`. Il
metro sono PRODUCT.md e DESIGN.md. **Applicate al Figma lo stesso giorno**: vedi la sezione in fondo. Le decisioni già prese non
sono rimesse in discussione: la pagina elenco resta anche se sul sito non esiste, il contenuto sta in 1280px (fascia
blu compresa), il Gold resta per ultimo nello shop, l'opzione natalizia si vede da fine novembre.

Nodi: `Strutture` (`56:744`), `Struttura – Terme di Genova` (`4035:449`), `Struttura – Monterosa SPA` (`4037:606`),
`Struttura – Terme di Saint-Vincent` (`4037:836`). Genova è il modello; per le altre due ci sono solo le differenze.
Testi, font, colori e collegamenti del prototipo sono letti dai nodi, non stimati dagli screenshot.

Nota sugli screenshot: l'MCP disegna i titoli con un font di riserva (sembra Playfair) e taglia "21.00" nella tabella
degli orari. I nodi sono in Amiri e Mulish, e il valore dell'orario si allarga da solo: nel file non ci sono errori.

## Impressione generale

Le pagine struttura sono fedeli al sito e raccontano bene i luoghi: foto vere, blocchi foto e testo alternati, orari e
tariffe completi. Il problema è dove portano: **sopra la piega non c'è il nome della struttura né un'azione**. I
pulsanti pieni della pagina vanno ai coupon ("SCEGLI") o a "SCOPRI DI PIÙ". La prenotazione è un link di testo, che
non porta da nessuna parte nemmeno nel prototipo. È proprio il difetto che PRODUCT.md chiede di evitare. In più queste
pagine non sono allineate a quello che è appena stato deciso per lo shop e per Prenota.

**Funziona:**
- Le pagine nascono dallo stesso insieme di componenti (`Hero di pagina`, `Blocco foto e testo`, `Punto di forza`,
  `Riga tabella`, `Box promo`). Le tre strutture si mantengono come una pagina sola, e in Elementor è lo stesso
  template.
- Orari e tariffe completi, bambini compresi, nella pagina della struttura: è dove "Buono a sapersi" di Prenota manda
  a cercarli.
- Il link d'invito "> Prenota la tua giornata di benessere" compare due volte, all'inizio e sulla fascia blu: i punti
  giusti, una volta collegati.
- La pagina elenco usa `Card destinazione`, lo stesso componente della home, senza ombra.
- "Come raggiungerci" mette insieme indirizzo, telefono, form e mappa: è informazione pratica presente ma in fondo,
  come chiede il principio 5.

## Priorità

1. **Il nome della struttura e "Prenota" nella testata.** Nelle tre pagine l'H1 è una frase descrittiva lunga, 65px
   su quattro righe ("Terme storiche dell'800 all'interno del meraviglioso contesto…"). Il nome "Terme di Genova"
   compare per la prima volta a 2.400px dall'alto, dentro un paragrafo, e come titolo solo in "Come raggiungerci", a
   5.800px. Il primo link "Prenota" sta a 1.035px, sotto
   la piega di un portatile. Quella di Monterosa dice anche "è il **regalo** perfetto": la porta sbagliata, già in
   testata. Proposta:
   - `Hero di pagina` con due proprietà in più, `Sottotitolo` (opzionale, come `Hero mobile`) e `Pulsante`;
   - H1 = il nome della struttura. Sottotitolo = la riga del luogo già scritta per `Card struttura – prenota`, per
     esempio "Acquasanta (GE) · a due passi dal mare". La frase lunga scende nell'introduzione;
   - pulsante "PRENOTA A GENOVA", diretto al form con la struttura già scelta (`Prenotazione – scelta data`,
     `4024:1245`, cioè `?struttura=terme-genova`), come le card di Prenota.

2. **"Coupon Ingressi" sono le card vecchie dello shop.** "Ingresso Lunedì – Venerdì €49,00 - €79,00" è proprio la
   forchetta che nascondeva due prodotti, il problema da cui è partita la review dello shop. Il nuovo shop l'ha
   sostituita con `Selettore giorni` + `Card ingresso`. Le card usano ancora `Card prodotto` con l'ombra, mentre la
   regola del piatto vale per i blocchi nuovi. Il coupon però **non è della struttura**: vale in tutte e tre. Messo
   sotto "Genova", fa pensare a un biglietto solo per Genova, e va contro il principio 2. Proposta: togliere le due card
   e mettere un blocco compatto "Regala un ingresso", su `sfondo/grigio`, simile a "Hai già un coupon?" di Prenota:
   "Un coupon senza data, valido a Genova, Monterosa SPA e Saint-Vincent. Chi lo riceve sceglie giorno e struttura." e
   il link "Scegli il coupon regalo ›" a `Regala – proposta` (`4058:735`). Così la porta del regalo resta visibile,
   ma secondaria, e il confronto fra formule avviene in un posto solo, lo shop.

3. **Ogni "Prenota" porta al form, anche nel prototipo.** Oggi:
   - i due link "> Prenota la tua giornata di benessere" non hanno collegamento. Sul sito portano a `#ingressi`,
     cioè alle card coupon;
   - nel componente `Menù`, che vale per tutte le pagine, PRENOTA va a `Prenota – sito attuale (prima della
     proposta)` invece che a `Prenota` (`4046:716`), DISPONIBILITÀ va a `Regala` (dovrebbe uscire su termegest.it) e
     SHOP non va da nessuna parte.

   Proposta: collegare i due link al form con la struttura già scelta, e dire dove si va ("> Prenota la tua giornata
   a Genova"). Correggere i tre collegamenti nel `Menù`. Mettere un pulsante PRENOTA anche sotto le tariffe: è lì che
   chi ha letto i prezzi decide.

4. **Le chiusure non sono punti di forza, e devono essere vere.** Sulla fascia blu ci sono "Chiuso il Martedì"
   (Genova) e "Apertura Stagionale – Chiusura dal 4 Maggio al 2 Luglio…" (Monterosa, che con quella riga fa la fascia
   alta 458px invece di 382). Saint-Vincent dice "Entra quando vuoi – Siamo aperti tutti i giorni dell'anno", ma
   secondo PRODUCT.md il 25 dicembre le SPA sono chiuse. Proposta:
   - sulla fascia, punti di forza veri, dalle tre affermazioni confermate in PRODUCT.md: "Prenoti e paghi online",
     "Un biglietto, tre strutture", oltre all'acqua termale e alle famiglie che ci sono già;
   - le chiusure in una riga `Info pratica` (il componente di Prenota) sotto il pulsante PRENOTA, e negli orari, dove
     sono già;
   - la data di Monterosa ("2026") va aggiornata ogni stagione: meglio scriverla solo negli orari, un posto solo.

5. **Le differenze fra strutture vanno dette dove si sceglie.** Età minima: Genova 5 anni, Monterosa 1 anno,
   Saint-Vincent 10 anni (con documento). Chiusure: martedì a Genova, stagionale a Monterosa. Per una famiglia sono
   le informazioni che decidono la struttura, ma oggi stanno in una nota da 12px o sulla fascia. Intanto le card di
   Prenota dicono "Tutti i giorni" su tutte e tre, cosa falsa per Genova e per Monterosa. Proposta: su `Card struttura
   – prenota` e sulle card della pagina elenco, al posto di "Tutti i giorni", il dato vero ("Chiuso il martedì · dai 5
   anni", "Chiusure stagionali · da 1 anno"…). È il "dato che le distingua" chiesto nella review di Prenota.

## Altri punti

### Uso e testi
- **"Ingressi da €49" sulle card di Prenota è smentito dalle tariffe.** Il serale costa 39€ in tutte e tre le
  strutture, e lo shop vende il Serale a €39,00. Se il serale si prenota online, la card dice "da €39,00". Chiude il
  punto rimasto aperto nella review di Prenota.
- **Bambini.** Sotto le tariffe bambini la nota dice "Prenotazione obbligatoria e pagamento in struttura". Il form
  online chiede solo uomini e donne. È la risposta alla domanda lasciata aperta su Prenota ("come si contano i
  bambini"), ma qui è scritta a 12px e in modo ambiguo: non si capisce se vale per i bambini o per tutti. Da
  verificare col cliente, poi da scrivere chiaro, per esempio "I bambini non si prenotano online: si pagano in
  cassa". La stessa frase va sotto il passo 5 del form.
- **Promo famiglia.** "SCOPRI GLI INGRESSI" non dice dove porta (sul sito, probabilmente ai coupon). La promo è "il
  mercoledì pomeriggio": è un ingresso con una data, quindi una prenotazione. Da verificare come si ottiene, poi il
  pulsante porta al form o sparisce. A Monterosa la promo vale per i bambini "3-13 anni" mentre l'età minima è 1
  anno: da 1 a 2 anni si paga? Da chiarire.
- **Nomi delle strutture.** Genova si chiama "Terme di Genova", "La Via delle Terme • Genova", "LVDT Genova" e "SPA
  di Genova". Monterosa si chiama "Monterosa SPA", "La Via delle Terme • Champoluc", "LVDT Champoluc", "MonterosaSpa" e
  "Monterosa" nel footer. Proposta: il nome del menu in titoli, card e intestazioni ("Orari", non "Orari LVDT
  Champoluc:"); il luogo, se serve, fra parentesi, come deciso per lo shop ("Monterosa SPA (Champoluc)").
- **Tu o voi.** Il sito dà del tu, ma i testi delle strutture passano al voi: "Regalatevi", "troverete",
  "scoprirete", "vi accoglie", "di fronte a voi". E nello stesso blocco c'è "puoi affiancare". Da uniformare al tu
  quando il cliente rivede i testi.
- **Quattro vocabolari per gli stessi ingressi.** Tariffe "Lun-Ven (4 ore)" e "Supplemento All Inclusive", shop "Mezza
  giornata" e "Giornata intera", form "4 Ore" e "Giornaliero", coupon "Ingresso Lunedì – Venerdì". La decisione "un nome
  solo per le formule", aperta dallo shop, deve comprendere anche la tabella delle tariffe.
- **Saint-Vincent ripete le SPA private tre volte**: il blocco "Massaggi e Trattamenti" ne parla, il blocco "SPA
  Private" pure, poi la sezione "Le nostre SPA private". Proposta: togliere il blocco "SPA Private" e lasciare la
  sezione con le card, che è l'unico punto dove si compra.
- **Le card delle SPA private** sono `Card prodotto` con "AGGIUNGI AL CARRELLO" su una e "SCEGLI" sull'altra. Nello
  shop gli stessi prodotti sono `Card esperienza`, con il chip "Per 2 persone" e "SCEGLI" ovunque (deciso il
  2026-12-14). Proposta: le stesse istanze dello shop.
- **Tre "SCOPRI DI PIÙ" pieni blu**, uno per blocco, senza destinazione nel prototipo. Quello di "Centro massaggi"
  accanto a "acquistabili direttamente in loco" non si capisce dove porti. Se non c'è una pagina di destinazione,
  togliere il pulsante. Se c'è, valutare un link di testo, così il blu pieno resta a PRENOTA.
- Refuso nel form: "Scrivici usando **e** questo form".
- "Ph 11,49" sulla fascia e "Ph pari a 11.49" nell'introduzione: si scrive "pH 11,49", in tutti e due i punti.

### Pagina elenco `Strutture`
- **Manca la rete.** È l'unica pagina con le tre strutture affiancate, il posto naturale per il principio 2. Oggi
  ha un titolo, "Centri Benessere", rimasto da quando c'erano anche Hotel e Affittacamere: adesso è l'unica sezione
  e non aggiunge niente. Proposta: al suo posto una riga d'apertura, per esempio "Tre SPA, un solo biglietto: il
  coupon vale in tutte e tre, il Gold Ticket anche a Splash & Spa Tamaro, in Svizzera".
- **Le card non dicono dove sono le strutture** e non permettono di prenotare. Proposta: la riga del luogo di `Card
  struttura – prenota`, il dato che le distingue (priorità 5) e, sotto "SCOPRI", un link "Prenota a Genova ›".
- Il testo della card di Monterosa dice "regalo perfetto" e "La Via delle Terme • Champoluc", mentre il titolo dice
  "Monterosa SPA".
- **Card diverse per gli stessi tre luoghi**: `Card destinazione` (home ed elenco) e `Card struttura – prenota`
  (Prenota). Lo stile delle card era rimasto da decidere una volta per tutte: questa pagina è il caso più chiaro,
  perché le due versioni mostrano le stesse tre foto. Proposta: `Card destinazione` con la riga del luogo e il link
  Prenota, così si avvicina all'altra senza diventare uguale (una scopre, l'altra prenota).
- "Vedi le strutture ›" in "Buono a sapersi" su Prenota porta a questa pagina, che sul sito è un 404. La pagina va
  costruita, oppure il link deve portare altrove.

### Gerarchia
- **Cosa si vede per primo**: la frase in testata, che però non è né un nome né un'azione. Poi l'introduzione in
  Amiri 26 centrata e lunga: è il "Testo Grande", che va bene, ma con due paragrafi pesa.
- **Percorso dell'occhio**: testata → introduzione → quattro blocchi foto e testo (circa 2.000px) → coupon → fascia →
  tariffe → contatti. La parte da comprare arriva dopo tutto il racconto. Con le priorità 1 e 3 l'azione c'è in
  testata e torna dopo le tariffe, e il racconto in mezzo resta com'è.
- **Orari e tariffe**: la colonna degli orari è alta 460px, quella delle tariffe 1.238px. Sotto gli orari restano circa
  780px vuoti. Proposta: spostare il `Box promo` sotto gli orari, nella colonna di sinistra. A Genova e Monterosa la
  sezione scende a circa 840px.
- **Tabelle senza righe**: dieci voci con l'etichetta a sinistra e il prezzo 600px più a destra. L'occhio perde la
  riga. Proposta: un separatore `$line-soft` fra le righe di `Riga tabella`, come le righe di tabella del tema.
- Pagina elenco: "Centri Benessere" (Amiri Bold 36, senza stile) e i titoli delle card (Amiri Regular 36, stile `H1`)
  hanno la stessa taglia, quindi il titolo di sezione non domina.

### Coerenza col design system
| Elemento | Problema | Proposta |
|---|---|---|
| Card coupon | `Card prodotto` con ombra (radius 4) e forchetta di prezzo | Blocco "Regala un ingresso" (priorità 2); niente ombre nuove |
| Card SPA private | `Card prodotto` + "AGGIUNGI AL CARRELLO" | `Card esperienza` dello shop, "SCEGLI" |
| Card coupon | Rientrate di 27px dentro i 1280 | Allineate ai bordi del contenuto, se restano |
| `Box promo` | Raggio 10 (`md`, messaggi e righe) su un contenitore | `raggio/lg` 12, o angoli vivi se è un widget Elementor. Lo stesso punto era emerso nello shop |
| Prezzi | "49€", "29,50€" nelle tariffe; "€49,00" nelle card | Il formato di WooCommerce anche nelle tariffe, come deciso per lo shop |
| Titoli | "Orari LVDT Genova:", "Tariffe:" con i due punti | "Orari", "Tariffe", "Tariffe bambini fino a 13 anni" |
| Titoli | Stile `H1` per titoli di sezione, di card e del footer | Nel Figma è un nome di stile, ma in Elementor va un solo H1, il nome della struttura, e le sezioni in H2 |
| Link d'invito | Sottolineato sul bianco, non sottolineato sulla fascia | Sottolineato su tutti e due, così si capisce che è un link |
| `Campo di testo` | Bordo scuro da 1px | DESIGN.md vuole i campi su Fondo Grigio senza bordo, come nella checkout |
| Note | Stile `Nota` a 12px per le note di orari e tariffe e per la privacy | 14px, come proposto per Prenota e già fatto su `Card ingresso` |
| "PROMO FAMIGLIA!" | Maiuscolo con il punto esclamativo, in Amiri | "Promo famiglia", come gli altri titoli |

### Accessibilità
- **Titolo della testata senza velo.** `Hero di pagina` ha solo la foto e il testo bianco, senza un livello scuro
  in mezzo. Sulla foto di Genova (mosaico chiaro) il bianco a 65px è difficile da leggere. Il valore va misurato, ma
  a occhio sta sotto il 3:1 richiesto per il testo grande. `Hero mobile` ha già un velo sfumato: portarlo anche sul
  desktop.
- **Form contatti**: i campi hanno solo il placeholder, in `#8c8c8c` (3,36:1, il problema di `testo/secondario` già
  segnalato). Quando si scrive, l'etichetta sparisce. Proposta: etichette visibili sopra i campi, come
  `Campo con etichetta` della checkout. La casella della privacy è piccola, con il testo a 12px.
- Bianco su Blu Terme nella fascia: 5,2:1, passa. Bianco sul footer turchese: 2,7:1, come già detto riguarda tutto
  il sito.
- Pulsanti alti 44px: vanno bene per il tocco.
- Foto: servono testi alternativi che dicano cosa mostrano (la sala delle SPA private, la piscina esterna di
  Saint-Vincent…), da scrivere quando si caricano in WordPress.

## Differenze di Monterosa SPA (`4037:606`)
- Tre blocchi foto e testo invece di quattro; niente AperiTerme nelle tariffe; "Supplemento All Inclusive (intera
  giornata…)" invece di "(estensione orario…)".
- Fascia: "Apertura Stagionale" con le date, alta 458px (priorità 4). "Benessere del territorio – prodotti a KM zero"
  è un buon punto di forza, specifico del luogo.
- Età minima 1 anno, promo famiglia 3-13 anni (vedi sopra).
- Testata: "La Via delle Terme • Champoluc è il regalo perfetto…": nome sbagliato e porta sbagliata (priorità 1).
- Il coupon "Lunedì – Domenica" accanto a una struttura chiusa circa cinque mesi l'anno. Con il blocco "Regala un
  ingresso", che parla della rete, il problema sparisce.

## Differenze di Terme di Saint-Vincent (`4037:836`)
- Quattro blocchi, poi **"Le nostre SPA private"** dopo la fascia: è l'unica sezione che vende un prodotto della
  struttura, quindi ha senso qui. Va allineata allo shop (`Card esperienza`, "SCEGLI") e il sottotitolo "Prenota le
  esclusive suite" usa "Prenota" per un acquisto: meglio "Le suite private di Saint-Vincent, per due persone".
- Niente `Box promo`: la sezione orari e tariffe è alta 864px e il vuoto sotto gli orari c'è lo stesso. Qui si può
  mettere sotto gli orari l'età minima di 10 anni, che è l'informazione più importante della struttura.
- Fascia: "Entra quando vuoi – aperti tutti i giorni dell'anno" contro la chiusura del 25 dicembre; "Benvenute famiglie –
  dai 10 anni di età" è un invito debole per una struttura vietata ai bambini piccoli. Proposta: "Dai 10 anni" detto
  come informazione, non come punto di forza.
- Ripetizione delle SPA private (vedi sopra).

## Mobile
`Terme di Genova` mobile (`4074:1068`) esiste e copia la struttura desktop, quindi eredita le priorità 1–3: H1 con la
frase, coupon vecchi, link Prenota senza destinazione. Le proposte vanno riportate lì. Su mobile la testata con
pulsante PRENOTA conta ancora di più, perché la piega arriva prima. Monterosa, Saint-Vincent ed elenco non hanno la
versione mobile.

## Riepilogo delle priorità
1. **Testata con il nome della struttura e il pulsante "PRENOTA A GENOVA"** al form con la struttura già scelta.
2. **Al posto delle card coupon vecchie, un blocco "Regala un ingresso"** che dice che il coupon vale in tutte e tre
   le strutture e porta allo shop nuovo.
3. **Collegare ogni "Prenota" al form**: link d'invito, pulsante sotto le tariffe e `Menù` (PRENOTA, SHOP,
   DISPONIBILITÀ).
4. **Fascia blu senza chiusure** e senza "aperti tutti i giorni": le chiusure vanno in `Info pratica`.
5. **Età minima e chiusure sulle card** dell'elenco e di Prenota, al posto di "Tutti i giorni" e con "da €39,00".

Da verificare col cliente prima di applicare: come si prenotano e si pagano i bambini, come si ottiene la promo
famiglia, i prezzi online del serale, i testi al tu.

## Applicati al Figma il 2026-12-14

Su richiesta dell'utente ("applica tutte le modifiche").

**Componenti** (pagina `Componenti`):
- `Hero di pagina`: un velo nero al 35% sotto il titolo, **su tutte le testate del sito**, e due elementi nuovi
  spenti di default, `Sottotitolo` e `Pulsante` (proprietà `Mostra sottotitolo`, `Mostra pulsante`). Le altre
  pagine cambiano solo per il velo. **Rifatto lo stesso giorno**, vedi "Testata delle strutture, seconda versione".
- `Card destinazione`: `Dettagli` (riga del luogo + riga con chiusure ed età) e `Link prenota`, spenti di default.
  La home non cambia.
- `Card struttura – prenota`: il testo degli orari è diventato la proprietà `Orari` e va a capo da solo; il prezzo
  resta su una riga.
- `Blocco foto e testo` e `Blocco foto e testo mobile`: al posto del pulsante pieno "SCOPRI DI PIÙ" c'è un link
  "Scopri di più ›" (proprietà `Testo link`).
- `Riga tabella`: una riga di separazione in `bordo/leggero`, su tutte le tabelle (anche Orari e contatti).
- `Box promo`: raggio `raggio/lg`.
- Stile `Nota`: da 12/24 a 14/21, **ovunque sia usato** (note delle tariffe, privacy, "Si apre su termegest.it").
- Nuovo `Box regala un ingresso` (`4114:1936`, sezione `Strutture`), varianti Orizzontale (1280) e Verticale (358).
- `Menù`: SHOP, PRENOTA e DISPONIBILITÀ portano agli indirizzi veri (`/shop/`, `/prenota/`, termegest.it).

**Prototipo**: Figma non permette link verso frame di altre pagine, quindi tutti i "Prenota" sono azioni URL verso
`/prenota/prenota-e-acquista/?struttura=terme-genova` (`monterosa-spa`, `terme-saint-vincent`). Il parametro sul sito
non esiste ancora.

**Pagine struttura** (desktop, tutte e tre):
- testata con nome, luogo e "PRENOTA A GENOVA / A MONTEROSA SPA / A SAINT-VINCENT";
- Genova: la frase della vecchia testata è entrata nell'introduzione, al posto del primo paragrafo che diceva la
  stessa cosa. Monterosa: la frase del "regalo perfetto" è tolta;
- link d'invito "> Prenota la tua giornata a …", sottolineati anche sulla fascia;
- "Coupon Ingressi" sostituito da `Box regala un ingresso`;
- fascia: "Prenoti e paghi online" al posto di "Chiuso il Martedì", "Apertura Stagionale" ed "Entra quando vuoi". A
  Saint-Vincent "Benvenute famiglie – dai 10 anni" è diventato "Un coupon, tre strutture";
- titoli "Orari", "Tariffe", senza i due punti né "LVDT"; prezzi "€49,00"; note in stile `Nota`; `Box promo` sotto
  gli orari, col titolo "Promo famiglia";
- barra `Prenota` dopo le tariffe, con "Chiuso il martedì · ingresso dai 5 anni", "Chiusure stagionali: vedi gli
  orari · ingresso da 1 anno", "Nessuna chiusura settimanale · ingresso dai 10 anni";
- nomi: "Terme di Genova", "Monterosa SPA", "Terme di Saint-Vincent" nei testi e nelle note; "pH 11,49"; refuso del
  form corretto;
- form contatti con etichette visibili e campi grigi senza bordo (override sulle istanze: `Campo di testo` non è
  cambiato, perché è usato anche nella newsletter e dentro i metodi di pagamento);
- Saint-Vincent: tolto il blocco "SPA Private"; le card delle SPA private sono `Card esperienza` con "SCEGLI", come
  nello shop; sotto gli orari, in grassetto, "Ingresso dai 10 anni, con un documento d'identità.".

**Pagina elenco**: "Centri Benessere" sostituito dalla riga "Tre SPA, un solo biglietto…"; card con luogo, chiusure,
età e "Prenota a … ›"; testo di Monterosa senza "regalo" e con il nome giusto. Per Saint-Vincent la riga dice "Aperta
7 giorni su 7 · dai 10 anni" (nessuna chiusura settimanale; il 25 dicembre resta chiuso come tutte).

**Prenota** (desktop e mobile): sulle card struttura "Tutti i giorni" è diventato il dato vero e "Ingressi da €49"
è diventato "Da €39,00".

**Mobile – Terme di Genova**: sottotitolo col luogo, introduzione come sul desktop, pulsanti "Prenota a Genova" con
il link, box regala (Verticale), "Prenoti e paghi online" sulla fascia, "Orari", prezzi, "Promo famiglia", etichette
del form.

**Non applicati**, perché aspettano il cliente o non sono lavoro di Figma:
- la nota sui bambini ("Prenotazione obbligatoria e pagamento in struttura") resta com'è finché non si sa come si
  prenotano e pagano;
- la promo famiglia: il pulsante "SCOPRI GLI INGRESSI" e i "3-13 anni" di Monterosa;
- i testi al tu (oggi ancora al voi in vari punti);
- "Da €39,00" vale se il serale si prenota online: da confermare;
- i nomi brevi nel footer (Genova, Monterosa, Saint-Vincent), lasciati come colonne del footer;
- un solo H1 per pagina e i testi alternativi delle foto: si fanno in Elementor e in WordPress;
- Monterosa, Saint-Vincent ed elenco in versione mobile, che non esistono ancora.

## Testata delle strutture, seconda versione (2026-12-14)

La prima testata (tutto centrato, velo uniforme al 35%, alta 675px) non è piaciuta all'utente: "troppo alta" e "tutto
attaccato in centro". `Hero di pagina` è diventato un set di varianti con la proprietà `Layout`:
- **`Centrato`**: la testata di prima, usata da Home, Chi siamo, Orari e contatti, Promozioni ed elenco Strutture.
  Il velo al 35% qui è spento, quindi quelle pagine tornano come prima della review.
- **`Struttura`**, usata dalle tre pagine struttura:
  - alta 520px invece di 675;
  - testi e pulsante in basso a sinistra, sul margine di 80px del contenuto (`spazio/80`), come la testata mobile;
  - nome e luogo in un blocco largo 800px, a 8px l'uno dall'altro, e il pulsante 32px sotto (`spazio/32`);
  - niente velo sulla foto: solo un alone `Alone` dietro i testi, un'ellisse 980×380 in Blu Profondo (#004161) al
    60% con sfocatura 110, ancorata in basso a sinistra. La foto resta luminosa, come vuole l'atmosfera del sito.
    La prima prova, con due sfumature nere dal basso e da sinistra, rendeva la testata cupa ("deve trasmettere pace,
    non essere cupa", l'utente). Il `Velo` resta nel componente, nascosto.

Su Saint-Vincent il luogo cade sulla ringhiera bianca della terrazza e si legge meno che sulle altre due: sul sito va
scelto un taglio della foto che metta in basso a sinistra una zona più scura. In CSS l'alone è un
`radial-gradient` in `rgba(0, 65, 97, .6)` che sfuma a trasparente, dietro il blocco dei testi.

## Sezione "Prenota il tuo ingresso" (2026-12-14)

Chiesta dall'utente: alla pagina della struttura mancavano i biglietti principali da comprare direttamente. Scelta
dall'utente fra tre strade: **prenotazione in quella struttura** (non coupon dallo shop, non le due cose nella stessa
card). Il box `Box regala un ingresso` resta come seconda porta.

- Nuovo componente **`Card prenota ingresso`** (`4124:1421`, sezione `Strutture` di `Componenti`), con la stessa forma
  di `Card ingresso` dello shop: nome, sottotitolo, prezzo con nota, durata, tre righe ✓/✗ (istanze esposte), una
  nota e "PRENOTA". Proprietà `Nome`, `Sottotitolo`, `Prezzo`, `Nota prezzo`, `Durata`, `Nota`.
- Sezione `Ingressi` subito dopo l'introduzione, sulle tre pagine: "Prenota il tuo ingresso a …", "Prezzi a persona.
  Scegli l'ingresso, poi il giorno e l'orario.", tre card alte uguali:
  - **Mezza giornata**, € 49 dal lunedì al venerdì, 4 ore. Nota: sabato, domenica e festivi € 59; dal 24 dicembre al
    6 gennaio € 65;
  - **Giornata intera**, € 79 dal lunedì al venerdì, "Tutto il giorno" ("Fino alle 18" a Saint-Vincent), kit e piatto
    light compresi. Nota: mezza giornata + supplemento All Inclusive (€ 30), sabato, domenica e festivi € 89;
  - **Serale**, € 39 tutti i giorni, 3 ore. Nota: dal 24 dicembre al 6 gennaio € 45.
- "PRENOTA" porta a `/prenota/prenota-e-acquista/?struttura=…&ingresso=4h|giornaliero|serale`, le chiavi di
  `Booking_Handler::$ticket_types`. Il form oggi non legge né `struttura` né `ingresso`.

**Da confermare col cliente:**
- **€ 79 e € 89 della giornata intera sono ricavati**, non letti: € 49/59 + il supplemento All Inclusive di € 30
  delle tariffe. Il prezzo vero lo decide la categoria TermeGest (p3/p4) del giorno.
- Nella giornata intera manca il prezzo di Natale, che non si ricava dalle tariffe.
- I nomi: qui e nello shop "Mezza giornata / Giornata intera / Serale", nel form "4 Ore / Giornaliero / Serale".

## Box "Regala" sotto le card, più visibile (2026-12-14)

Chiesto dall'utente: la porta del coupon sale subito sotto le tre card e si vede di più.
- Sulle tre pagine `Box regala un ingresso` sta ora nella sezione `Ingressi`, dopo le card, invece che dopo i blocchi
  foto e testo (circa 1.600px più in basso).
- Il componente (entrambe le varianti, quindi anche Mobile – Terme di Genova):
  - fondo `sfondo/fascia` (#EEF5F8, azzurro) al posto del grigio;
  - icona del regalo su un disco bianco (72px sul desktop, 56 su mobile);
  - titolo in H1 (Amiri 36) sul desktop;
  - una riga di prezzo, "Coupon da € 39 a persona", in blu grassetto: è il coupon serale dello shop;
  - il link "Scegli il coupon regalo ›" diventa il pulsante pieno "SCEGLI IL COUPON" verso `/shop/` (su mobile a
    tutta larghezza). È l'unico pulsante del riquadro, e dà alla seconda porta lo stesso peso dei PRENOTA.

## "Orari e tariffe" diventa "Orari e prezzi" (2026-12-14)

L'utente non era convinto della sezione e ha chiesto un controllo. Cosa non funzionava:
- ripeteva i prezzi delle card con nomi e formato diversi ("Ingresso Lun-Ven (4 ore kit escluso) · €49,00" contro
  "Mezza giornata · € 49");
- 22 righe dello stesso peso, con ingressi, extra e noleggi mescolati e le informazioni chiuse fra parentesi;
- la tabella dei bambini ripeteva le cinque etichette degli adulti, con un terzo titolo a 36px;
- "Promo famiglia" stava sotto gli orari, con il testo centrato e un pulsante blu in più;
- sette righe di orari per quattro fasce, un rimando a "**" che non c'era, il martedì chiuso detto due volte e il
  telefono ripetuto;
- le due colonne (480 e 720px) non si allineavano.

**Applicato lo stesso giorno** sulle tre pagine desktop:
- nuovo componente **`Riga prezzi`** (`4136:820`, sezione `Strutture`), con le varianti Intestazione, Gruppo e Riga e
  le proprietà `Etichetta`, `Dettaglio`, `Valore 1–3`;
- la sezione si chiama "Orari e prezzi" e ha un solo H1. I sottotitoli "Orari", "Prezzi degli ingressi" ed "Extra e
  noleggi" sono in `Card/Titolo piccolo`;
- **Orari**, a sinistra in 360px:
  - le righe sono raggruppate per fascia. Genova: lun, mer, gio · mar chiuso · ven e sab 9–23* · dom. Monterosa:
    lun–gio · ven–dom. Saint-Vincent: lun–gio · ven e sab 9–23* · dom;
  - una nota sola: "*" spiegato, la chiusura stagionale per Monterosa, il telefono una volta;
  - sotto, l'età minima in grassetto;
- **Prezzi degli ingressi**, a destra:
  - una tabella con le colonne Lun – ven, Sab, dom e festivi, 24 dic – 6 gen;
  - Mezza giornata (4 ore) e Serale (ultime 3 ore), ciascuna con Adulti e Bambini fino a 13 anni;
  - i prezzi scritti come sulle card, "€ 49";
  - da 10 + 5 righe si passa a 4 righe di prezzi;
- **Extra e noleggi**: Giornata intera (All Inclusive) + € 30 e AperiTerme € 12 (non a Monterosa) a sinistra; i
  tre noleggi a destra. La nota del kit è diventata una frase;
- **Promo famiglia** (Genova, Monterosa): una striscia grigia allineata a sinistra con l'icona famiglia, senza
  pulsante né telefono, e il link "Prenota un mercoledì ›" al form con la struttura già scelta;
- tolta la frase "Per info aggiuntive sulla modalità di prenotazione utilizzare il form qui sotto": il form è
  comunque la sezione successiva.

**Restano da fare o da confermare**: la versione mobile di Genova ha ancora le vecchie tabelle. La nota "Bambini:
prenotazione obbligatoria e pagamento in struttura" è riportata com'è, in attesa del cliente. Il prezzo dei bambini
per la giornata intera non c'è nelle tariffe.

