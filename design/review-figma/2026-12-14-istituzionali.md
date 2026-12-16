# Review del Figma, 2026-12-14: pagine istituzionali (Home, Chi siamo, Orari e contatti)

Critica fatta con `/design:design-critique` sulla copia del Figma (`FlyQDNT8ssNCelec1vBdvk`), pagina `Istituzionali`,
con la Home al centro. Il metro sono PRODUCT.md e DESIGN.md. **Solo proposte: niente è stato applicato al Figma.**

Nodi: `Home` (`1:2`), `Chi siamo` (`15:66`), `Orari e contatti` (`37:269`); su mobile `Home` (`4074:595`, pagina
`Mobile`). Testi, font, colori e collegamenti del prototipo sono letti dai nodi. Le tre pagine sono state confrontate
anche con il sito di produzione del 2026-12-14 (`/`, `/chi-siamo/`, `/contatti/`).

Le decisioni già prese non sono rimesse in discussione: menu del sito, contenuto in 1280px, campi bianchi con il bordo
sottile, `Hero di pagina` con le varianti `Centrato` e `Struttura`.

## Impressione generale

La Home è il mockup del 2024, toccato solo nei componenti condivisi (menu, testata, footer). Il tono è giusto: foto di
paesaggio, serif bianco, tanta aria, la fascia blu. Ma è rimasta indietro rispetto a tutto quello che è stato deciso
oggi per Strutture, Prenota e Regala:
- **mostra una porta sola**: il regalo non compare da nessuna parte, se non nel menu;
- **la fascia blu dice ancora cose false**, le stesse già corrette sulle pagine struttura;
- **l'unico invito a prenotare porta al vecchio Prenota** nel prototipo, e allo shop dei coupon sul sito.

È la pagina che vede chi arriva senza sapere ancora cosa vuole. PRODUCT.md chiede proprio che lì si capisca subito
quale strada fa per lui.

**Funziona:**
- La frase "Dal mare alla montagna" è la stella polare di DESIGN.md, e la testata a tutta larghezza con il serif
  bianco è il segno del sito.
- L'ordine è chiaro: testata, chi siamo in breve, punti di forza, destinazioni, chiusura turchese.
- `Destinazioni` è un componente, e le stesse card tornano su Chi siamo: si mantiene in un posto solo.
- La fascia blu a tre colonne con il link d'invito sotto è proprio il blocco descritto in DESIGN.md.
- Su mobile, il link d'invito della fascia diventa un pulsante bianco a tutta larghezza, "PRENOTA LA TUA GIORNATA":
  più chiaro del link del desktop. Le destinazioni sono un carosello che lascia vedere la card seguente.

## Priorità (Home)

1. **Manca la porta del regalo.** Sopra la piega di un portatile (circa 800px) ci sono la frase della testata e
   l'inizio del paragrafo, nessuna azione. La prima azione è il link "> Prenota la tua giornata di benessere", a
   1.507px. Regalare un ingresso, cioè metà del sito secondo PRODUCT.md, non è mai nominato: niente coupon, niente
   shop, niente "arriva subito via email". Principio 1, "due porte, stesso peso".
   Proposta: subito sotto la testata, al posto del lungo paragrafo, un blocco **"Due porte"** con due riquadri
   affiancati della stessa misura, su `sfondo/fascia` o `sfondo/grigio`, senza ombra:
   - **Prenota una giornata**: "Scegli struttura, giorno e orario. Paghi online e la conferma arriva subito." →
     PRENOTA, a `/prenota/`;
   - **Regala un ingresso**: "Un coupon senza data, valido nelle tre strutture. Codici e PDF arrivano via email appena
     paghi. Da € 39 a persona." → SCEGLI IL COUPON, a `/shop/`.

   Un pulsante pieno per riquadro, quindi la One Blue Rule tiene. La seconda metà nasce già da `Box regala un
   ingresso` (`4114:1936`). Basta un gemello per la prenotazione, o un set con `Tipo = Prenota / Regala`. Con la
   testata a 560px, come proposto al punto 2, i due riquadri si vedono sopra la piega.

2. **Il titolo della testata non si legge.** La seconda riga, "il tuo viaggio benessere inizia ora.", sta esattamente
   sulla ringhiera bianca della terrazza: le lettere bianche si confondono con le sbarre. Il contrasto su quel tratto
   va misurato, ma a occhio è molto sotto il 3:1. È il punto più importante della pagina, e anche il primo che si
   vede. Inoltre la foto (la terrazza di Saint-Vincent) mostra solo la montagna, non "dal mare".
   Proposta: la variante `Layout=Struttura` anche per la Home: testi in basso a sinistra sull'alone Blu Profondo,
   niente velo scuro, 520–560px di altezza. E il `Sottotitolo` acceso, con la rete detta in una riga: "Tre SPA fra
   Liguria e Valle d'Aosta, un solo biglietto" (principio 2). Il taglio della foto va scelto in modo che sotto i
   testi non ci sia la ringhiera. Se il cliente ha uno scatto con mare e montagna, o un trittico delle tre
   strutture, è il momento di usarlo.

3. **La fascia blu dice cose false.** "Entra quando vuoi – Siamo aperti tutti i giorni dell'anno" non è vero: Genova è
   chiusa il martedì, Monterosa ha chiusure stagionali e il 25 dicembre sono chiuse tutte. Sulle pagine struttura la
   stessa riga è stata tolta oggi. "Un biglietto, tante scelte – scegli la location" vale solo per il coupon: una
   prenotazione è in una struttura sola. Il sito, infatti, dice già "Un **coupon**, tante scelte": qui il Figma è
   indietro.
   Proposta: le tre affermazioni confermate in PRODUCT.md, con le parole già usate sulle strutture:
   - **"Un coupon, tre strutture"**: "Vale a Genova, Monterosa SPA e Saint-Vincent. Il Gold Ticket anche a Splash &
     Spa Tamaro.";
   - **"Prenoti e paghi online"**: "Disponibilità reale per fascia oraria, conferma subito.";
   - **"Tranquillità garantita"** resta, se il cliente conferma che gli ingressi sono contingentati. La disponibilità
     per fascia oraria di TermeGest fa pensare di sì.

   Le tre colonne sono frame sciolti con due linee disegnate a mano. Vanno rifatte con il componente `Punto di
   forza`, come sulle strutture.

4. **"Prenota" deve portare al form.** Nel prototipo il link d'invito va a `Prenota – sito attuale (prima della
   proposta)` (`51:590`), il frame da cancellare. Sul sito di produzione va a `/shop/`, cioè ai coupon: è il difetto
   che PRODUCT.md nomina esplicitamente. I tre "SCOPRI" delle card hanno solo l'effetto hover, senza destinazione.
   Proposta:
   - link d'invito come azione URL verso `/prenota/`, come il PRENOTA del menu;
   - i "SCOPRI" verso le tre pagine struttura (`/terme-di-genova/`, `/monterosa-spa/`, `/terme-di-saint-vincent/`);
   - sul sito, cambiare in Elementor il link della Home da `/shop/` a `/prenota/`. Basta questo, senza aspettare il
     resto.

5. **Le card delle destinazioni sono quelle vecchie.** I titoli sono "Genova", "Monterosa", "Saint-Vincent". Sul
   sito sono già "Terme di Genova", "Monterosa SPA", "Terme di Saint-Vincent", come deciso per le strutture. Monterosa
   dice ancora "è il **regalo perfetto**", la frase tolta oggi dalla sua testata. `Card destinazione` ha già le
   proprietà `Dettagli` e `Link prenota`, ma in Home sono spente.
   Proposta: in Home accenderle come nella pagina elenco Strutture: luogo, chiusure ed età minima, "Prenota a … ›".
   Nomi lunghi nei titoli, e il testo di Monterosa preso dalla pagina elenco. Una famiglia vede subito che a
   Saint-Vincent si entra dai 10 anni, prima di innamorarsi della piscina.

## Altri punti (Home)

### Uso e testi
- **"Il primo gruppo del wellness italiano"** (Home e Chi siamo) è un superlativo che nessuno ha documentato.
  PRODUCT.md vieta di inventare primati e numeri. Da far confermare al cliente, oppure da togliere ("un gruppo
  italiano di centri benessere").
- "Benvenuto alla Via delle Terme" è al maschile: "Ti diamo il benvenuto alla Via delle Terme" o "Benvenuti". "alpi"
  va con la maiuscola, "Valle D'Aosta" si scrive "Valle d'Aosta". Lo stesso errore è nel footer ("Associazione
  Albergatori della Valle D'Aosta").
- **Newsletter.** Nel Figma la Home ha il blocco newsletter, sul sito no. Prima di disegnarlo meglio, va deciso se
  esiste: oggi il consenso si raccoglie solo da utenti registrati (registrazione, account, checkout), ed è da lì che
  parte la sincronizzazione con MailUp. Un form per chi non è registrato non ha un posto dove salvare il consenso, né
  la sua storia. Se resta:
  - etichette visibili sopra i campi, non solo i segnaposto;
  - i tre campi della stessa larghezza, o nome e cognome affiancati e l'email intera sotto;
  - prima nome e cognome, poi l'email: è l'ordine con cui si scrivono;
  - "Iscriviti alla newsletter per rimanere aggiornato" è al maschile: "Ricevi le promozioni per primo" o
    "Iscriviti alla newsletter: promozioni e novità".
- Nel footer desktop manca **FAQ**, che c'è nel footer mobile e sul sito. Il copyright dice ancora 2020.

### Gerarchia
- **Cosa si vede per primo**: la frase della testata, ma attraversata dalla ringhiera (priorità 2). Poi un paragrafo
  in Amiri 36 largo 1.280px, quattro righe da circa 110 caratteri con cinque grassetti. DESIGN.md vuole il paragrafo
  d'apertura "centrato e **stretto**", nello stile Lead. Proposta: 800px al massimo, due frasi, al massimo un
  grassetto. Se arriva il blocco "Due porte", il paragrafo può anche scendere sotto, o sparire nella testata come
  sottotitolo.
- **Percorso dell'occhio**: testata → paragrafo → fascia → destinazioni → newsletter → footer. L'azione arriva solo
  alla fascia, a metà pagina. Con la priorità 1 l'azione arriva per seconda, subito dopo la testata, e il racconto
  dopo.
- **Spazi**: 180px fra la testata e il paragrafo, 150px fra il paragrafo e la fascia, 190px fra le card e la
  newsletter. La luminosità è voluta, ma con un paragrafo di quattro righe in mezzo la pagina sembra vuota più che
  ariosa. Con il blocco "Due porte" gli spazi si riempiono da soli.
- "Destinazioni" (Amiri Bold 36) e i titoli delle card (Amiri Regular 36) hanno la stessa taglia: il titolo di
  sezione non domina. È lo stesso punto emerso sulle strutture. Proposta: titoli delle card nello stile Title (più
  piccoli).

### Coerenza col design system
| Elemento | Problema | Proposta |
|---|---|---|
| Fascia blu | Tre frame sciolti e due `LINE` disegnate a mano | Tre istanze di `Punto di forza`, come sulle strutture |
| Testata | `Layout=Centrato`, senza sottotitolo né alone | `Layout=Struttura` con `Sottotitolo` (priorità 2) |
| Card destinazione | `Dettagli` e `Link prenota` spenti, nomi brevi | Accesi, nomi lunghi (priorità 5) |
| Paragrafo d'apertura | Stile `H1` su un paragrafo largo 1.280px | Stile del "Testo Grande" (Lead), 800px |
| Titoli | Stile `H1` per sezioni, card, fascia e footer | Nel Figma è un nome di stile, in Elementor l'H1 è uno solo: la frase della testata. Il resto va in H2 e H3, come sul sito |
| Footer | "Terme Shop S.r.l. a socio unico" in Amiri 36 su tre righe: è il titolo più grosso del footer, ed è la ragione sociale | Muli grassetto piccolo, come nel footer mobile |
| Footer | La colonna Saint-Vincent parte più in basso delle altre due | Allineare le tre colonne in alto |
| Frame | Due rettangoli nascosti, "Nuovo" (5.816px) e "Vecchio" (5.128px), rimasti dal 2024; frame senza auto-layout | Cancellare i rettangoli; la Home in auto-layout come le pagine rifatte |
| Newsletter | Campi di larghezze diverse, solo segnaposto | Vedi sopra, se il blocco resta |

### Accessibilità
- **Titolo della testata sulla ringhiera**: è il problema più grave della pagina (priorità 2). Vale anche su mobile,
  dove le tre righe cadono sulla piscina e sulla ringhiera.
- Bianco su Blu Terme nella fascia: 5,2:1, passa anche per il testo a 16px.
- Bianco sul turchese del footer: 2,7:1, non passa per il testo a 16px. Riguarda tutto il sito, già segnalato.
- Newsletter: la casella della privacy è piccola, intorno ai 16px. Il tocco chiede 24px almeno, meglio 44 con
  l'etichetta cliccabile. Senza etichette visibili, quando si scrive non si sa più quale campo è quale.
- Foto: servono testi alternativi che dicano cosa mostrano ("La piscina esterna di Saint-Vincent con le montagne"),
  da scrivere in WordPress.

## Chi siamo (`15:66`)

Pagina breve e sincera: due blocchi foto e testo, poi le destinazioni. Il sito è uguale.
- **Refuso nel titolo**: "Gruppo Italiano del **welness**" (sul sito "Gruppo italiano del wellness"). La maiuscola su
  "Italiano" va tolta.
- **La foto del primo blocco è d'archivio**: asciugamano, flacone, candela e tulipani, che potrebbero stare in
  qualunque SPA. DESIGN.md vuole foto vere dei luoghi. Proposta: una foto delle tre strutture, o della sala di
  Genova Acquasanta, che è la più storica.
- **È la pagina della rete**, quindi il posto giusto per il principio 2. Il testo dice "un unico biglietto
  l'ingresso ad una delle destinazioni", ma non dice che il Gold Ticket vale anche a Splash & Spa Tamaro, in
  Svizzera. Una riga in più chiude il punto.
- "Primo gruppo italiano" e "negli ultimi dieci anni" vanno confermati dal cliente (vedi sopra). "Nel futuro ci
  aspettano nuove aperture in Italia" è vago: o si dice dove, o si toglie.
- "Ad una" si scrive "a una". Il testo parla dei clienti in terza persona ("ai nostri clienti"): va bene, ma se il
  cliente lo riscrive deve passare al tu, come il resto del sito, non al voi.
- Nessuna azione: la pagina finisce sulle card. Proposta: il link d'invito "> Prenota la tua giornata di benessere"
  sotto il secondo blocco, verso `/prenota/`. Oppure, meglio, il blocco "Due porte" della Home, che è un componente e
  costa zero.
- Le card destinazione hanno gli stessi problemi della Home (priorità 5): si sistemano insieme, perché è lo stesso
  componente `Destinazioni`.

## Orari e contatti (`37:269`)

**Il Figma è indietro rispetto al sito**, e non solo nei dettagli:

| Nel Figma | Sul sito (2026-12-14) |
|---|---|
| Titolo "Orari e contatti" | "Contatti", come la voce del menu |
| Orari 10.00 – 20.00 | 10.00 – 21.00 |
| Ingresso lun-ven 37€, sab-dom 49€, Natale 55€ | 49€, 59€, 65€ |
| Serale assente | 39€, e 45€ a Natale |
| All Inclusive 24€, AperiTerme 10€, telo 4€ | 30€, 12€, 5€ |
| Bambini 24,50€ / 37€ / 49€ | 29,50€ / 42€ / 59€, più il serale a 25€ e 39€ |
| Chiusura di Monterosa "2024" | rimando alla pagina della struttura |
| Tre mappe, tutte di Terme di Genova | una mappa sola |
| "Richiedi informazioni scrivendoci a terme@gmail.com" | form di contatto con reCAPTCHA, nessun indirizzo email |

Riallineare a mano i numeri ha poco senso, perché la pagina ha un problema di fondo: **è una seconda copia di orari e
prezzi**, scritta per tutte e tre le strutture insieme ("Martedì … solo Genova: chiuso", "*La struttura Champoluc
potrebbe variare…"). Oggi le pagine struttura hanno già la loro sezione "Orari e prezzi", per struttura, con i nomi
delle formule decisi oggi. Due tabelle uguali vanno tenute allineate a mano, e il Figma dimostra che non succede.
PRODUCT.md lo dice: "cambiano, vanno letti dal sito, non ricopiati".

Proposta: **"Contatti" diventa solo contatti.**
- In testa, telefono e form, lo stesso form con etichette visibili delle pagine struttura. È il motivo per cui si
  apre la pagina.
- Poi le tre strutture, ciascuna con indirizzo, mappa sua, la riga `Info pratica` (chiusure ed età minima) e due
  link: "Orari e prezzi ›" (all'ancora della sezione sulla pagina struttura) e "Prenota a … ›".
- Niente tabelle di orari e prezzi qui. Se il cliente le vuole tenere anche in questa pagina, almeno nel formato
  della sezione "Orari e prezzi" delle strutture (`Riga prezzi`), non con le righe "Ingresso Lun-Ven (4 ore kit
  escluso)".

Altri punti:
- Il PRENOTA sotto gli orari va al vecchio Prenota (`51:590`): azione URL verso `/prenota/`.
- "Le nostre location": il sito dice "strutture" (PRODUCT.md, Nomi). "Le nostre strutture".
- Sul sito c'è il refuso "Richiedi **infomazioni**", e lo stesso "Scrivici usando **e** questo form" corretto oggi sulle
  pagine struttura. Sono testi in Elementor: si correggono lì.

## Mobile

Esiste solo la Home (`4074:595`), che segue il desktop e ne eredita i problemi: titolo sulla ringhiera, fascia con
"aperti tutti i giorni dell'anno", nessuna porta del regalo, card "Genova" con il testo del "regalo perfetto".
Già meglio del desktop: il pulsante "PRENOTA LA TUA GIORNATA" sulla fascia, il carosello delle destinazioni, i
campi della newsletter con il bordo nuovo e il footer con FAQ. Su mobile il blocco "Due porte" va in colonna, con
Prenota sopra e Regala subito sotto, e deve stare entro il primo schermo e mezzo. Chi siamo e Contatti non hanno
la versione mobile.

L'header mobile ha il pulsante PRENOTA, ma il regalo non ha un ingresso fuori dal menu. Va bene così, purché la porta
del regalo sia in Home subito sotto la testata: un secondo pulsante nell'header lo affollerebbe.

## Riepilogo delle priorità
1. **Blocco "Due porte" sotto la testata della Home**: Prenota una giornata e Regala un ingresso, stesso peso, un
   pulsante ciascuno.
2. **Testata leggibile**: `Layout=Struttura` con l'alone, il sottotitolo che dice la rete, un taglio della foto senza
   ringhiera dietro il testo.
3. **Fascia blu vera**: "Un coupon, tre strutture" e "Prenoti e paghi online" al posto di "Un biglietto, tante
   scelte" e "Entra quando vuoi", con il componente `Punto di forza`.
4. **Ogni "Prenota" al form**: link d'invito e PRENOTA di Contatti verso `/prenota/`, "SCOPRI" verso le strutture.
   Sul sito, il link della Home da `/shop/` a `/prenota/`, subito.
5. **Card destinazione aggiornate**: nomi lunghi, niente "regalo perfetto", dettagli e "Prenota a … ›" accesi. Vale
   per Home, Chi siamo e Contatti in un colpo, perché il componente è lo stesso.
6. **Contatti senza seconda copia dei prezzi**: contatti, form e tre strutture con il rimando a "Orari e prezzi".

**Da verificare col cliente prima di applicare**:
- "primo gruppo del wellness italiano" e "negli ultimi dieci anni";
- se vuole una newsletter in Home anche per chi non è registrato. Servirebbe un form che salva il consenso e lo manda
  a MailUp, oggi non c'è;
- se gli ingressi sono davvero contingentati ("Tranquillità garantita");
- ~~se tenere orari e prezzi anche nella pagina Contatti~~: no, deciso dall'utente il 2026-12-14;
- una foto con mare e montagna, o delle tre strutture, per la testata della Home.

## Applicati al Figma il 2026-12-14 (solo Home desktop)

Su richiesta dell'utente ("applica tutte le modifiche", poi "fermati alla fine della home"). Chi siamo è stato
applicato dopo, nella sezione seguente, e Contatti in quella dopo ancora. **La Home mobile non è ancora stata
toccata**: restano le proposte sopra.

**Componenti nuovi** (pagina `Componenti`):
- **`Porta`** (`4158:2870`, sezione `Sezioni`): `Tipo = Prenota / Regala` × `Formato = Desktop / Mobile`. Fondo
  `sfondo/fascia`, raggio `raggio/lg`, icona su disco bianco (calendario / regalo), titolo, testo, prezzo in blu, un
  pulsante. PRENOTA va a `/prenota/`, SCEGLI IL COUPON a `/shop/`. Nella variante Desktop il pulsante sta fuori dal
  blocco di testo, che cresce: affiancate in FILL, le due porte hanno i pulsanti alla stessa altezza.
- **`Scheda contatto struttura`** (`4158:2871`, sezione `Strutture`): mappa, nome, indirizzo, telefono, chiusure ed età,
  "Orari e prezzi ›" e "Prenota a … ›". Proprietà `Nome`, `Indirizzo`, `Telefono`, `Info`, `Mappa`, `Link prenota`.
  Usata nella pagina Contatti (vedi sotto).

**Componenti modificati** (valgono ovunque sono usati):
- `Card destinazione`: titolo in `Card/Titolo` (Amiri Bold 27) invece di `H1`, quindi più piccolo di "Destinazioni".
  Cambia anche la pagina elenco Strutture e il carosello mobile.
- `Destinazioni`: nomi lunghi, testo di Monterosa senza "regalo perfetto", `Dettagli` e `Link prenota` accesi; SCOPRI
  porta alla pagina della struttura, "Prenota a … ›" al form con `?struttura=`. Cambia anche Chi siamo.
- `Footer`: ragione sociale in `Paragrafo grassetto`, le quattro colonne allineate in alto (gli indirizzi erano
  posizionati a mano), FAQ fra i link, "© 2026 Terme Shop S.r.l. a socio unico…", "Valle d'Aosta"; footer più basso
  (731px invece di 813). `Footer mobile`: copyright e "Valle d'Aosta".
- `Newsletter`: titolo "Iscriviti alla newsletter: promozioni e novità", etichette bianche visibili, Nome e Cognome
  affiancati, Email sotto a tutta larghezza, in auto-layout. `Newsletter mobile`: stesso titolo, etichette, ordine
  Nome, Cognome, Email. Se il blocco resti in Home lo decide il cliente (vedi sopra).

**Home desktop** (`1:2`), ora in auto-layout come le pagine struttura (Menù, testata, `Contenuto` con padding 80 e
spazio 120, newsletter, footer); tolti i rettangoli nascosti "Nuovo" e "Vecchio":
- testata `Layout=Struttura` con il sottotitolo "Tre SPA fra Liguria e Valle d'Aosta, un solo biglietto" e un a capo
  dopo i due punti. La foto è tagliata in alto (riempimento `CROP`): restano cielo, montagne e alberi, e la ringhiera
  esce dall'inquadratura. **Si perde la piscina**: se il cliente ha una foto con mare e montagna, o delle tre
  strutture, va messa qui;
- subito sotto, `Due porte`: le due istanze Desktop di `Porta`, affiancate;
- il paragrafo d'apertura, largo 800px, Amiri 26/38 come le introduzioni delle strutture, un solo grassetto: "Ti
  diamo il benvenuto alla Via delle Terme: dalle Alpi della Valle d'Aosta al mare della Liguria, tre centri benessere
  con un solo biglietto. Ambienti pensati per le famiglie e per chi cerca un weekend di relax in coppia." Tolto "il
  primo gruppo del wellness italiano";
- la fascia è la stessa delle strutture, con tre `Punto di forza`: "Un coupon, tre strutture", "Prenoti e paghi
  online", "Tranquillità garantita". Il link d'invito è un'azione URL verso `/prenota/`;
- `Destinazioni` dentro i 1280px.

**Restano aperti sulla Home desktop**: il titolo va su tre righe ("ora." da sola), perché il blocco dei testi della
variante `Struttura` è largo 800px; i pulsanti SCOPRI delle card non stanno alla stessa altezza quando le descrizioni
hanno lunghezze diverse (succede anche nella pagina elenco).

## Applicati al Figma il 2026-12-14 (Chi siamo desktop)

**Chi siamo** (`15:66`), ora in auto-layout come la Home: Menù, testata, `Contenuto` (`4164:450`, padding 80 e
spazio 120, figli centrati), footer.
- La testata resta `Layout=Centrato`. Il menu adesso sta sopra di lei, non più sovrapposto, quindi sull'istanza il
  padding in alto è a 0 invece di 68: il titolo resta centrato sulla foto. La pagina è più alta di 68px.
- I due blocchi foto e testo sono quelli di prima, solo rinominati ("Blocco – Gruppo italiano del wellness",
  "Blocco – Legame con il territorio"). Fra un blocco e l'altro ora ci sono 120px invece di circa 100.
- Titolo "Gruppo italiano del wellness": corretto "welness", tolta la maiuscola a "Italiano".
- "ad una delle destinazioni" → "a una delle destinazioni".
- In fondo al primo paragrafo, una riga nuova: "Il Gold Ticket vale anche a Splash & Spa Tamaro, in Svizzera."
- Nei due paragrafi tolti i doppi spazi rimasti dal copia e incolla ("che  include", "SPA  Monterosa", …).
- La foto d'archivio del primo blocco è rimasta. Il livello si chiama "Foto d'archivio – DA SOSTITUIRE con una foto
  vera" e ha un'annotazione Figma con la proposta (le tre strutture, o la sala di Genova Acquasanta).
- `Destinazioni` è l'istanza di prima, già aggiornata con la Home, adesso a tutta larghezza dentro i 1280px.
- In fondo, dopo le destinazioni, `Due porte` (`4164:451`): una copia del blocco della Home, con le due istanze
  Desktop di `Porta`. È l'azione che mancava. Nota per chi lo copia ancora: appena incollate, le due `Porta` erano
  alte 80px, perché il loro `Testo` in FILL verticale dentro una riga in HUG non ha un'altezza da cui partire.
  Rimettere `Testo` e `Porta` in HUG e poi di nuovo in FILL le riporta a 372px con i pulsanti allineati.

**Non toccati, da confermare col cliente** (restano nel testo come sono):
- "il primo gruppo italiano del wellness";
- "Negli ultimi dieci anni abbiamo ridato vita a centri benessere…";
- "Nel futuro ci aspettano nuove aperture in Italia": o si dice dove, o si toglie.

## Applicati al Figma il 2026-12-14 (Contatti desktop)

**Contatti** (`37:269`, prima "Orari e contatti"), ora in auto-layout come Home e Chi siamo: Menù, testata,
`Contenuto` (`4166:487`, una copia di quello di Chi siamo: padding 80, spazio 120), footer.
- Frame e testata (`Hero Contatti`, `Layout=Centrato`) si chiamano "Contatti", come la voce del menu. Sull'istanza
  il padding in alto è a 0, come su Chi siamo, perché il menu ora sta sopra la testata.
- In testa, **"Scrivici o chiamaci"** (`4166:565`): a sinistra titolo, una riga d'introduzione e "Tel. +39 02 4507
  4560", con un'azione URL `tel:`; a destra il form di contatto copiato da "Come raggiungerci" delle pagine
  struttura (etichette visibili, campi bianchi con il bordo, privacy, INVIA), senza il nome e l'indirizzo della
  struttura.
- Poi **"Le nostre strutture"** (`4166:597`): tre istanze di `Scheda contatto struttura`, affiancate a 40px, con
  mappa (segnaposto con l'indirizzo giusto), indirizzo, telefono, chiusure ed età minima presi dalle card
  `Destinazioni`. Sulle istanze sono stati aggiunti i link, che il componente non ha:
  - "Orari e prezzi ›" → `/<pagina struttura>/#orari-e-prezzi`. L'ancora sul sito non esiste ancora: va messa sulla
    sezione "Orari e prezzi" delle pagine struttura in Elementor;
  - "Prenota a … ›" → `/prenota/prenota-e-acquista/?struttura=…`, lo stesso indirizzo dei link delle card
    `Destinazioni`, così il prototipo ha una sola forma.
- Tolti il blocco "Le nostre location" con le tre mappe di Genova e la riga "Richiedi ulteriori informazioni
  scrivendoci a terme@gmail.com".
- **Orari e prezzi tolti** (deciso dall'utente il 2026-12-14): le tre tabelle (Orari, Tariffe, Tariffe bambini) e il
  loro PRENOTA sono state cancellate. Orari e prezzi stanno solo nella sezione "Orari e prezzi" delle pagine
  struttura, dove portano i link delle schede.

## Punti ancora aperti

- **Chi siamo**: i tre testi qui sopra, da far confermare al cliente; la versione mobile, che non esiste.
- **Home**: titolo della testata su tre righe; le domande per il cliente in "Da verificare col cliente prima di applicare".
- **Contatti**: sul sito vanno aggiunte l'ancora `#orari-e-prezzi` sulle pagine struttura e corretti due refusi in
  Elementor. Il primo è "Richiedi infomazioni", il titolo della pagina Contatti (472). Il secondo è "Scrivici usando
  e questo form", nel testo del form: si trova in Contatti, nelle tre pagine struttura (759, 790, 791), nei tre
  Centri Massaggi (1418, 1505, 1536), in Cure Inalatorie (1447, privata) e in Splash & Spa (120091). Nel Figma il
  testo è già giusto. La versione mobile non esiste.
- **Home mobile**: fatta il 2026-12-16.

## Aggiornamento del 2026-12-16 (Home, Home mobile, Chi siamo, Strutture, Contatti)

Nuovo ordine della Home, card delle strutture a foto verticale, riquadro per la collaborazione con Splash & Spa Tamaro,
Home mobile allineata al desktop, foto vere in Chi siamo, link rapidi e schede dei centri in Contatti. Queste scelte superano quelle delle sezioni sopra: lo stato
attuale è in CLAUDE.md, "Home, Chi siamo, Strutture e Contatti".
