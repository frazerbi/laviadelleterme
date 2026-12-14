# Review del Figma, 2026-12-14: form di iscrizione alla newsletter

⚠️ DEGRADED: single-context (target Figma, non una pagina web: il detector di impeccable legge solo markup, e la
sessione evita i subagenti se non richiesti)

Critica fatta con `/impeccable critique` sulla copia del Figma (`FlyQDNT8ssNCelec1vBdvk`). Nodi: `Newsletter`
(istanza `29:132` nella Home desktop `1:2`) e `Newsletter mobile` (`4073:729`, pagina `Componenti`). Il metro sono
PRODUCT.md, DESIGN.md e il modulo `features/newsletter/` del tema. **Solo proposte: niente è stato applicato al
Figma.** Modo: Operate (un compito breve dentro una pagina Persuade).

## Design Health Score

| # | Euristica | Voto | Problema principale |
|---|-----------|------|---------------------|
| 1 | Visibilità dello stato | 1 | Nessuno stato dopo l'invio: invio in corso, iscritto, già iscritto (F4) |
| 2 | Corrispondenza col mondo reale | 3 | "tutela della privacy… Regolamento UE n. 679/2016" è gergo legale (F3) |
| 3 | Controllo e libertà | 2 | Non si dice come disiscriversi né quante email arrivano (F7) |
| 4 | Coerenza e standard | 2 | Testo del consenso diverso fra desktop, mobile e sito; pulsante alto 44 contro campi da 56 (F5, F9) |
| 5 | Prevenzione degli errori | 2 | Nessun campo marcato obbligatorio o facoltativo; il Cognome non serve (F6) |
| 6 | Riconoscere più che ricordare | 3 | Etichette visibili, bene; manca il link all'informativa che il testo dà per letta (F3) |
| 7 | Flessibilità ed efficienza | 2 | Tre campi dove ne basterebbe uno; autocompilazione non specificata (F6, F11) |
| 8 | Estetica e minimalismo | 3 | Pulito, ma intercambiabile con qualunque sito (F8) |
| 9 | Recupero dagli errori | 0 | Nessuno stato di errore disegnato: email sbagliata, consenso mancante, MailUp giù (F4) |
| 10 | Aiuto e documentazione | 1 | Nessuna informativa, nessuna promessa su contenuti e frequenza (F3, F7) |
| **Totale** | | **19/40** | **Poor** |

## Design Specificity Verdict

- **Valutazione:** intercambiabile. Titolo, tre campi, casella privacy, pulsante su fascia colorata: è il blocco
  newsletter di qualunque sito WordPress. Niente dice "tre SPA dal mare alla montagna": né cosa arriva (le promo
  del periodo natalizio, i Gold Ticket, la promo famiglia del mercoledì), né per quale struttura.
- **Scansione deterministica:** non eseguita. Il target è un componente Figma e `impeccable detect` legge solo
  markup; il blocco non esiste sul sito, quindi non c'è una pagina da scansionare.
- **Overlay visivi:** nessuno, per lo stesso motivo.

## Impressione generale

Dopo la review di stamattina il blocco è migliorato: etichette visibili, Nome e Cognome affiancati, titolo neutro.
Ma il problema grosso non è grafico: **il form disegna una cosa che il sito oggi non sa fare**. Il consenso si salva
solo su un utente registrato (meta `laviadelleterme_newsletter` + storico), ed è da lì che parte MailUp. Un visitatore
anonimo che compila questo form non ha dove finire, e soprattutto il sito non potrebbe provare il suo consenso. Prima
di rifinire la grafica va deciso come funziona; da quella scelta dipendono i campi, il testo del consenso e gli stati
da disegnare.

## Cosa funziona

- **Etichette sopra i campi**, bianche, a 16px: si sa sempre quale campo si sta compilando.
- **Un'azione sola, pulsante bianco su blu**: la One Blue Rule tiene anche invertita, e il bianco su Blu Terme è 5,2:1.
- **Mobile in colonna con pulsante a tutta larghezza**, campi alti 56 e testo a 16px: niente zoom di iOS.

## Priorità

- **[F1 · P0] Il form non ha un posto dove salvare il consenso.**
  - *Perché conta:* oggi consenso, storico e sync MailUp vivono sull'utente WordPress. Un form anonimo o non salva
    niente o manda a MailUp un contatto senza prova del consenso, che è proprio quello che il modulo è nato per
    evitare ("la prova del consenso è lo storico, non lo stato").
  - *Fix:* scegliere una di tre strade.
    1. **Form verso MailUp con double opt-in** (`confirm=1` solo per questo form): la prova è il click di conferma,
       registrato da MailUp. Lato sito basta una chiamata a `xmlSubscribe`, nessun dato salvato. Consigliata.
    2. Form che salva il consenso in una tabella o CPT del sito, con storico e testo, poi sync come per gli utenti.
       Più lavoro, prova in casa.
    3. Niente form in Home: il blocco invita a registrarsi o ad aprire Dettagli account. Zero codice nuovo, ma chiede
       un account per una newsletter.
  - *Comando:* `/impeccable shape`

- **[F2 · P1] Senza conferma via email chiunque può iscrivere l'indirizzo di un altro.**
  - *Perché conta:* è lo stesso motivo per cui il modulo non usa `elementor_pro/forms/new_record` con la ricerca per
    email. Il `confirm=0` deciso il 2026-10-30 va bene per gli utenti registrati, che hanno già provato l'indirizzo
    con l'account; per un form anonimo no.
  - *Fix:* se si va con la strada 1 o 2, double opt-in obbligatorio. Va disegnato lo stato "Ti abbiamo mandato una
    email: clicca il link per confermare" (vedi F4).
  - *Comando:* `/impeccable harden`

- **[F3 · P1] Il consenso dice "ho letto" ma non c'è niente da leggere, e non è un consenso alla newsletter.**
  - *Perché conta:* "Ho letto la tutela della privacy e acconsento al trattamento dei dati personali ai sensi del
    Regolamento UE n. 679/2016" è il consenso generico al trattamento, senza link all'informativa e senza nominare
    le email promozionali. Il consenso al marketing dev'essere specifico.
  - *Fix:* casella con il testo del sito, `LAVIADELLETERME_NEWSLETTER_TESTO`: "Desidero ricevere la newsletter de La
    Via delle Terme con offerte e novità." Sotto, una riga piccola: "Leggi l'[informativa privacy](…). Puoi
    disiscriverti in ogni momento dal link in fondo a ogni email." Così il testo salvato nello storico è uguale
    ovunque.
  - *Comando:* `/impeccable clarify`

- **[F4 · P1] Nessuno stato oltre al form vuoto.**
  - *Perché conta:* Euristiche 1 e 9 a 1 e 0. Chi preme ISCRIVITI non sa cosa è successo; chi sbaglia l'email non
    sa cosa correggere.
  - *Fix:* un set `Stato` sul componente: Default, Invio (pulsante disabilitato, "Invio…"), Errore campo (usa
    `Campo con etichetta` con `Messaggio = Errore`: "Scrivi un indirizzo email valido", "Spunta la casella per
    iscriverti"), Errore servizio ("Non siamo riusciti a iscriverti. Riprova tra qualche minuto."), Conferma inviata
    (sostituisce il form: icona, "Controlla la posta" e l'indirizzo scritto), Già iscritto per l'utente loggato con
    consenso `si` ("Sei già iscritto alla newsletter. Puoi cambiare la scelta da Dettagli account."). Sul blu i
    messaggi di errore vanno in un riquadro bianco o con la tinta errore, non in rosso sul blu (contrasto ~1,5:1).
  - *Comando:* `/impeccable harden`

- **[F5 · P2] Il testo del consenso è diverso fra desktop e mobile.**
  - *Perché conta:* il mobile ha perso "ai sensi del Regolamento UE n. 679/2016". Lo storico salva il testo che
    l'utente ha visto: due testi vuol dire due prove diverse per lo stesso form.
  - *Fix:* un testo solo (quello di F3), una proprietà di testo condivisa dalle due varianti.
  - *Comando:* `/impeccable clarify`

## Persona red flags

- **Chi compra un regalo** (PRODUCT.md): arriva in fondo alla Home e vede "promozioni e novità". Non sa se gli
  arriveranno anche i codici sconto sui coupon, né quante email. Si ferma davanti a tre campi per un'informazione
  che non gli è stata promessa.
- **Chi prenota per sé ed è già cliente**: è già iscritto dal checkout. Il form gli chiede di nuovo nome e cognome
  e non gli dice che è già dentro; se reinvia, non succede niente di visibile.
- **Chi usa il telefono con una mano**: quattro campi più casella, il pulsante cade sotto la piega della tastiera;
  la casella da 20px con un testo di due righe a 13px è il punto più piccolo da toccare (l'etichetta va resa
  cliccabile).
- **Chi usa uno screen reader**: le etichette ci sono, ma senza stati di errore annunciati (`aria-live`) l'invio
  fallito è silenzioso.

## Osservazioni minori

- **[F6 · P2]** Il Cognome non serve a una newsletter (minimizzazione, art. 5 GDPR) e MailUp lo usa solo come
  `campo2`. Proposta: Email e Nome (facoltativo, scritto "facoltativo"), in una riga sul desktop con il pulsante
  accanto. Il form passa da 328 a circa 150px.
- **[F7 · P2]** Manca la promessa: cosa arriva e ogni quanto. Sottotitolo proposto: "Le promo delle tre SPA, i
  periodi speciali e le novità. Al massimo due email al mese." (frequenza da confermare col cliente).
- **[F8 · P2]** Il blocco blu sta sopra il footer turchese, e la Home ha già la fascia blu dei punti di forza: in
  fondo alla pagina si impilano due bande sature. Proposta: newsletter su `sfondo/grigio` (#F1F1F1) con pulsante Blu
  Terme, o dentro la parte alta del footer turchese, come blocco unico di chiusura.
- **[F9 · P3]** `Button_Dark` è alto 44 mentre i campi sono 56: sulla stessa riga (vedi F6) non si allineano. Usare
  la misura del pulsante delle altre pagine o portarlo a 56 qui.
- **[F10 · P3]** Nel componente desktop c'è un frame `Spazio` di 8px per aumentare la distanza prima del pulsante:
  meglio un gap del form o un padding, così la spaziatura viene dalle variabili `spazio/…`.
- **[F11 · P3]** Nota di handoff da aggiungere: `type="email"`, `autocomplete="email"` / `given-name`,
  `inputmode="email"`, etichetta della casella cliccabile.
- **[F12 · P3]** Su mobile il titolo va a capo lasciando "novità" da sola. Con il titolo più corto ("La newsletter
  delle terme") o il sottotitolo di F7 il problema sparisce.

## Domande da porsi

- Serve davvero un form anonimo? Il consenso arriva già da registrazione, account e checkout, cioè da chi ha
  comprato: forse il blocco rende di più come invito a chi non ha ancora comprato, con un vantaggio concreto
  ("10% sul primo coupon"), se il cliente lo vuole dare.
- Se il double opt-in è obbligatorio per il form, vale la pena estenderlo anche alla registrazione, per avere una
  regola sola?
- Il blocco va su tutte le pagine (footer) o solo in Home?

## Tutti i finding

| ID | P | H | Dove | Cosa | Fix |
|----|---|---|------|------|-----|
| F1 | P0 | 1, 9 | Intero blocco | Nessun posto dove salvare il consenso di un anonimo | MailUp con double opt-in, o tabella consensi, o invito a registrarsi |
| F2 | P1 | 5 | Invio | Senza conferma si iscrive l'email di altri | Double opt-in + stato "Controlla la posta" |
| F3 | P1 | 2, 6, 10 | Casella consenso | Consenso generico, "ho letto" senza link | Testo di `LAVIADELLETERME_NEWSLETTER_TESTO` + link informativa + disiscrizione |
| F4 | P1 | 1, 9 | Componente | Nessuno stato di invio, errore, conferma, già iscritto | Set `Stato` con sei varianti |
| F5 | P2 | 4 | Desktop vs mobile | Testi del consenso diversi | Un testo solo, proprietà condivisa |
| F6 | P2 | 5, 7 | Campi | Cognome superfluo, obbligatorietà non indicata | Email + Nome facoltativo |
| F7 | P2 | 3, 10 | Titolo | Nessuna promessa su contenuti e frequenza | Sottotitolo con contenuti e frequenza |
| F8 | P2 | 8 | Home, sopra il footer | Due bande sature impilate, blocco generico | `sfondo/grigio` o fuso col footer |
| F9 | P3 | 4 | Pulsante | 44 contro 56 dei campi | Allineare le altezze |
| F10 | P3 | 4 | Componente desktop | Frame `Spazio` usato come distanziatore | Gap/padding con `spazio/…` |
| F11 | P3 | 7 | Handoff | Tipi e autocompletamento non specificati | Nota di handoff |
| F12 | P3 | 8 | Mobile, titolo | "novità" da sola a capo | Titolo più corto o sottotitolo |

## Decisioni dell'utente (2026-12-14)

- **Consenso degli anonimi: MailUp con double opt-in.** Il form chiama `xmlSubscribe` con `confirm=1` (solo questo
  form; per gli utenti registrati resta `confirm=0`), la prova del consenso è il click di conferma registrato da
  MailUp. Codice da fare.
- **Al Figma si applicano tutti i finding** tranne la parte tecnica di F1/F2 (che è codice).
- **Fondo: `sfondo/grigio` con pulsante Blu Terme**, al posto della fascia blu.

## Applicati al Figma il 2026-12-14

Versioni Figma salvate: "Newsletter: review impeccable applicata" "Newsletter: aggiunto il Cognome" "Newsletter: Nome e Cognome affiancati anche su mobile" e "Newsletter: Nome e Cognome a 12px anche su desktop".

- **`Newsletter`** (set `4171:1157`, sezione `Sezioni`; la variante Default è il vecchio componente `29:131`, quindi
  l'istanza della Home `29:132` resta collegata) e **`Newsletter mobile`** (set `4172:1190`, in fondo alla sezione
  `Mobile`; Default = `4073:729`, istanza nella Home mobile `4074:658`).
- Proprietà `Stato`: Default, Invio (pulsante Disabled "INVIO…"), Errore (email con `Campo con etichetta`
  `Messaggio=Errore` + riga rossa sotto la casella), Errore servizio (`Notice` Errore senza pulsante), Conferma inviata
  ("Controlla la posta", form nascosto), Già iscritto ("La tua iscrizione è attiva", link a Dettagli account).
- Fondo `sfondo/grigio`, titolo "Iscriviti alla newsletter" in `testo/primario`, promessa "Le promo delle tre SPA, i
  periodi speciali e le novità. Al massimo due email al mese." (**frequenza da confermare col cliente**).
- Campi: `Nome`, `Cognome`, `Email *`, in quest'ordine; la nota sotto il pulsante comincia con "* obbligatorio.". Il
  Cognome, che F6 proponeva di togliere, **resta per scelta dell'utente**, facoltativo come il Nome. Nome e Cognome
  sono affiancati (frame `Nome e cognome`, gap `spazio/12` su desktop e mobile) **anche su mobile**: in colonna l'etichetta del Cognome stava a 16px dal
  campo Nome e a 6px dal suo, e i tre campi uno sotto l'altro facevano una scala lunga; l'utente ha scelto questa fra
  tre proposte (le altre: colonna con 24px fra i campi; Email prima e un gruppo "Come ti chiami?"). Sul desktop sotto
  c'è la riga Email + pulsante `Button` blu, alto 56 come i campi (dentro un frame `Azione` con 30px sopra, così resta
  allineato al campo anche con l'errore sotto); sul mobile Email e pulsante a tutta larghezza.
- Casella: "Desidero ricevere la newsletter de La Via delle Terme con offerte e novità." (= `LAVIADELLETERME_NEWSLETTER_TESTO`),
  uguale su desktop e mobile. Sotto, nota con "informativa privacy" (link, URL da mettere) e la disiscrizione.
- Desktop ricostruito in auto-layout (via il rettangolo di fondo e il frame `Spazio`), padding `spazio/80`, colonna
  da 960.
- Pagina `Componenti`: spostati più in basso Footer e Porta dentro `Sezioni`, e le sezioni `Account e checkout` e
  `Strutture`, per non sovrapporsi ai set più alti.

Resta da fare nel codice: il form vero (chiamata a `xmlSubscribe` con `confirm=1`, gli stati sopra, lo stato "Già
iscritto" per l'utente loggato con consenso `si`).
