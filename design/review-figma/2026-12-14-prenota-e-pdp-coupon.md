# Review del Figma, 2026-12-14: Prenota e pagina prodotto coupon

Critica fatta con `/design:design-critique` sulla copia del Figma (`FlyQDNT8ssNCelec1vBdvk`). Il metro sono
PRODUCT.md e DESIGN.md. **Sono proposte, nessuna è stata applicata al Figma.** Le decisioni già prese non sono state
rimesse in discussione: pagina prodotto adottata come base del template 175, 2 campi ACF, X rosse volute dal cliente,
Gold e mezza giornata allo stesso prezzo.

Vale per tutte e due le pagine: `testo/secondario` (#8c8c8c) fa 3,36:1 su bianco e meno di 3,3:1 su `sfondo/tenue`,
sotto la soglia AA di 4,5:1. Nel codice il testo è `c.$grey` #424242, quindi il problema c'è solo nel Figma. Proposta:
alzare la variabile a circa #6b6b6b (≈5,3:1). Il bianco sul footer `sfondo/brand-secondario` #42acb8 fa circa 2,7:1:
riguarda tutto il sito.

## Pagina Prenota (4 schermate: Prenota, Scelta data, Compilato, Pagina prodotto)

Nodi: `4046:716`, `4024:1245`, `4024:1496`, `4025:1548`.

**Funziona:** la card struttura porta al form con la struttura già scelta, con "Cambia struttura" per tornare
indietro. Il riquadro coupon/Gold Ticket ha il peso giusto e dice che si esce dal sito. "Buono a sapersi" risponde in
anticipo alle domande tipiche. La frase di prenotazione sulla pagina prodotto è un buon riepilogo.

### Priorità
1. **Il prezzo prima del passo 6.** Le card del tipo di ingresso (4 Ore / Giornaliero / Serale) hanno solo il nome:
   il prezzo si vede per la prima volta sulla pagina prodotto. Proposta: prezzo e orario sulle card, più un
   riepilogo fisso col totale nei 420px vuoti a destra del form, sul desktop.
2. **Lo stepper non coincide col flusso vero.** "6 Conferma e paga" porta ad "Aggiungi al carrello", poi carrello,
   poi checkout. Due strade: il pulsante diventa "Prosegui al pagamento" (aggiunge e va al checkout), oppure il passo
   6 si chiama "Riepilogo". Va deciso prima di costruirlo, perché cambia `Booking_Redirect`.
3. **Contrasto e nomi:** vedi la variabile sopra. Una parola per concetto: oggi si dice "Persone" (stepper),
   "Numero di ingressi" (form) e "Ospiti" (pagina prodotto); "Ingresso", "Tipo di Ingresso" e "Tipologia".

### Altri punti
- Bambini: il form chiede solo uomo e donna, mentre "Buono a sapersi" rimanda alle pagine delle strutture.
  Aggiungere sotto il passo 5 una riga su come si contano i bambini e sul limite di 10 ingressi, oggi invisibile.
- Passi 3–5 spenti: lo sbiadimento fa sembrare rotte le foto e le etichette restano nere. Aggiungere un
  suggerimento ("Scegli prima la data"). Il pulsante disabilitato non dice cosa manca.
- La voce "DISPONIBILITÀ" nel menu (porta su termegest.it) contraddice "non serve controllare la disponibilità
  prima di prenotare". Da decidere col cliente.
- Card struttura: la riga del luogo (Mulish bold) pesa più del titolo (Amiri regular). "Tutti i giorni" e
  "Ingressi da €49" sono identici sulle tre card: meglio un dato che le distingua. **"Da €49" non è verificato.**
- Lo stepper e le etichette "STEP n:" numerano due volte: togliere il prefisso dalle etichette.
- Pagina prodotto: struttura, data, orario, tipo, persone e prezzo compaiono tre volte (frase, prezzo, riquadro
  grigio). "Ingresso Lunedì – Domenica" grigio a destra è staccato dal resto e non dice nulla. Mancano le
  rassicurazioni vicino al pulsante: annullabile fino a 48 ore prima, codice via email.
- Coerenza: formato del prezzo ("€49", "118€", "59€ x 2"). Ordine delle strutture (le card vanno Saint-Vincent,
  Genova, Monterosa; il resto del sito Genova, Monterosa, Saint-Vincent). Intestazione a 48px su Prenota e a 80px sulle
  schermate del form. "Prenota con il coupon" è `Button_Dark` ma si vede bianco senza bordo su #f8f8f8: dargli un
  bordo `bordo/brand`. "Tipo di Ingresso" con la maiuscola.
- Accessibilità: lo stile `Nota` a 12px è usato per "Si apre su termegest.it": portarlo a 14px. Lo stepper è alto
  28px: se i passi diventano link, su mobile servono 44px. Le etichette bianche sulla foto "Serale" (cielo chiaro)
  vanno controllate.
- Mobile: esiste solo Prenota al passo 1. Mancano il form e la pagina prodotto.

## Regala – pagina prodotto – proposta

Nodo `4054:558`.

**Funziona:** le opzioni come card col prezzo dentro, l'elenco ✓/✗ prima del pagamento, le etichette "Coupon
regalo · 1 ingresso a persona", il link "‹ Tutti i coupon regalo" e "Potrebbero piacerti anche".

### Priorità
1. **L'uscita "Prenota direttamente" più in alto.** Il riquadro "Non è un regalo?" sta a circa 1300px dall'alto,
   dopo le condizioni, e chi è arrivato da un CTA "Prenota" sbagliato non lo vede. Proposta: una riga discreta sotto la
   descrizione ("Sai già quando venire? Prenota direttamente ›"). Il riquadro in fondo può restare.
2. **Link Gold ed elenco ✓/✗ legati all'opzione scelta.** Il Gold vale solo per la mezza giornata, ma il link resta
   anche con "Giornata intera", e senza dire cosa ci si perde fa nascere il dubbio "perché comprare questo?".
   Proposta: "Solo mezza giornata? Allo stesso prezzo il Gold Ticket vale anche a Splash & Spa Tamaro ›". L'elenco
   ✓/✗ descrive solo la mezza giornata: serve la variante "Giornata intera" in Figma, e nel codice va legato alla
   variazione, non scritto fisso nel template.
3. **Meno ripetizioni e piccole incoerenze.** "6 mesi / prorogabile / prenotazione obbligatoria / 48 ore" compare
   nelle rassicurazioni, in "Come funziona il regalo" e nelle condizioni: togliere il passo 3 ("Ha 6 mesi di tempo").
   La sezione, col titolo a 36px, è il tipo di blocco grande già bocciato nello shop.

### Altri punti
- "Champoluc" nell'elenco e nelle condizioni, "Monterosa SPA" nel resto del sito: almeno nell'elenco ✓ scrivere
  "Monterosa SPA (Champoluc)".
- Formato del prezzo: "€ 49" in alto, "€49,00" nelle card correlate (WooCommerce). Usare il formato di WooCommerce.
- "N. coupon:" con la N. abbreviata e i due punti: meglio "Quanti coupon", come le altre etichette. Il campo quantità
  è largo circa 200px per una cifra: circa 64px bastano.
- L'icona del calendario con la X per "Ha 6 mesi di tempo" è la stessa di "annulla" su Prenota: meglio una clessidra
  o un orologio.
- Le rassicurazioni vanno a capo 2 + 1: metterle su una riga o in colonna.
- Card correlate (Mulish centrato, "SCEGLI") e `Card struttura – prenota` (Amiri, a sinistra) parlano due linguaggi
  diversi: va bene se coincidono con lo shop, basta deciderlo una volta.
- Mobile: non c'è la schermata. Le due opzioni affiancate a 390px vanno in colonna.

### Applicati al Figma il 2026-12-14

Sul frame `4054:558`, dopo la review dello shop:
- sotto il link alle festività, la riga "Sai già quando venire? Prenota direttamente ›" (`4104:1291`), nello stesso
  stile piccolo. Il riquadro "Non è un regalo?" in fondo resta;
- link Gold: "Solo mezza giornata? Allo stesso prezzo il Gold Ticket vale anche a Splash & Spa Tamaro, in
  Svizzera ›";
- elenco: "4 ore di accesso alle piscine e ai percorsi SPA" (allineato alla riga ✓ dello shop, **da confermare col
  cliente**) e "Valido a Genova, Monterosa SPA (Champoluc) e Saint-Vincent";
- prezzi nel formato WooCommerce ("€49,00", "€79,00"), come nello shop;
- "Come funziona il regalo" con due passi: il terzo ("Ha 6 mesi di tempo") è tolto, i 6 mesi e la proroga restano
  nelle rassicurazioni e nelle condizioni. Con lui sparisce anche l'icona del calendario con la X;
- "Quanti coupon" al posto di "N. coupon:", campo largo 64px (controllo 160px invece di 292);
- rassicurazioni in colonna;
- frame nuovo `Regala – pagina prodotto – proposta, Giornata intera` (`4104:1292`), accanto: lo stesso blocco con
  "Giornata intera" scelta, prezzo €79,00, quattro ✓ e senza link Gold. Nel codice l'elenco va legato alla variante,
  non scritto fisso nel template.

Non applicati: i due linguaggi delle card (correlate e `Card struttura – prenota`), da decidere una volta per tutto il
sito; la schermata mobile.

## Prossimo passo

Review dello shop: fatta, in `2026-12-14-shop-regala.md`.
