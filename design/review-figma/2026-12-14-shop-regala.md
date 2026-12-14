# Review del Figma, 2026-12-14: shop "Regala un coupon"

Critica fatta con `/design:design-critique` sulla copia del Figma (`FlyQDNT8ssNCelec1vBdvk`), pagina `Regala`. Il
metro sono PRODUCT.md e DESIGN.md. **Sono proposte, nessuna è stata applicata al Figma.** Le decisioni già prese non
sono rimesse in discussione: Gold e mezza giornata allo stesso prezzo con la destinazione in più come argomento, X
rosse volute dal cliente, modello dati a 2 campi ACF + attributo "Tipo di Ingresso" + descrizione breve.

Nodi: `Regala – proposta` (`4058:735`, scelta "Lunedì – venerdì") e `Regala – proposta, altre scelte di giorni`
(`4058:1145`, "Tutti i giorni" e "Festività natalizie"). Valori letti dai nodi, non stimati dallo screenshot.

**Funziona:** il selettore dei giorni sopra le card risolve davvero il problema di partenza ("€ 49–79" che nascondeva
due prodotti). La durata in un chip e le tre righe ✓/✗ uguali su ogni card rendono le card confrontabili a colpo
d'occhio. "4 destinazioni" contro "Nelle nostre 3 SPA in Italia" dice la differenza del Gold in due parole, come
deciso. "Valido tutti i giorni" accanto al prezzo del serale e "come la mezza giornata" accanto a quello del Gold sono
il principio 3 applicato bene. La fascia "Prenota direttamente" dà alla seconda porta un peso vero, e il riquadro "Hai
già un coupon?" è discreto come chiede il principio 5. Nessuna ombra sulle card nuove.

## Priorità

1. **La porta "Prenota direttamente" arriva troppo tardi.** La fascia blu parte a 1220px dall'alto, dopo tutta la
   fila degli ingressi. Chi è arrivato qui da un CTA "Prenota" sbagliato (il difetto citato in PRODUCT.md) vede
   prezzi e "ACQUISTA" e compra un coupon invece di prenotare. Proposta: una riga sotto l'intestazione, nello stile
   del link d'invito: "> Sai già quando venire? Prenota direttamente". La fascia resta dov'è. È lo stesso punto della
   pagina prodotto nella review precedente.

2. **Le note in fondo alle card ripetono tutto e nascondono l'unica differenza.** Ogni card ha 2–3 righe a 13px:
   "Solo feriali: esclusi prefestivi e festivi" (già scritto sotto il selettore), "Non valido dal 24 dicembre al 6
   gennaio. Per queste date scegli Festività natalizie" (identico su 3 card). L'unica riga diversa, il periodo escluso
   più lungo del Gold (21 dicembre – 11 gennaio), ha lo stesso aspetto delle altre e non si nota. Proposta:
   - il rimando alle festività una volta sola, sotto il selettore, accanto a "Esclusi prefestivi e festivi". È già un
     link fisso nel template, quindi non cambia il modello dati;
   - sulle card resta solo la descrizione breve, cioè "quando vale" del singolo prodotto, e quella del Gold dice il
     suo periodo;
   - la nota da 13px a 14px, come proposto per lo stile `Nota` su Prenota.

   **Applicate al Figma il 2026-12-14 (priorità 1 e 2):**
   - sotto l'intestazione, il testo `Link Prenota direttamente` (`4098:1243`), nello stile del link d'invito delle
     pagine struttura: Amiri 26/38, blu, sottolineato;
   - il suggerimento sotto il selettore ha una seconda riga, "Dal 24 dicembre al 6 gennaio valgono i biglietti delle
     Festività natalizie", in "Lunedì – venerdì" e in "Tutti i giorni". La scelta "Festività natalizie" non cambia;
   - la nota delle card è la descrizione breve del modello dati. Feriali: "Dal lunedì al venerdì, esclusi prefestivi
     e festivi. Non vale dal 24 dicembre al 6 gennaio." Tutti i giorni: "Tutti i giorni. Non vale dal 24 dicembre al
     6 gennaio." Sul Gold il periodo, 21 dicembre – 11 gennaio, è in grassetto, che la descrizione breve di
     WooCommerce permette;
   - nel componente `Card ingresso` la nota è passata da 13/24 a 14/21 su tutte e quattro le varianti, quindi anche
     sulle card natalizie.

3. **Mezza giornata e Gold stanno ai due capi della fila.** Sono i due biglietti da confrontare (stesso prezzo, una
   destinazione in più), ma stanno nella colonna 1 e nella 4. Proposta: ordinare per durata e prezzo, **Serale (39) ·
   Mezza giornata (49) · Gold (49) · Giornata intera (79)**.
   **Respinta dall'utente il 2026-12-14: il Gold resta per ultimo.**

## Altri punti

### Uso e testi
- **La card della mezza giornata ha solo ✗.** Tre righe rosse e nessuna verde: sembra un biglietto che non dà niente.
  Il Gold ne ha una sola. Proposta: una prima riga ✓ comune a tutte le formule, per esempio "Accesso alle piscine e
  ai percorsi SPA" (testo da far confermare al cliente). Sta una volta sola nel codice delle formule, come le altre.
- **"ACQUISTA" porta alla pagina prodotto**, non al carrello. DESIGN.md dice "SCEGLI" per i prodotti con varianti.
  Oggi la pagina usa "ACQUISTA" e "SCEGLI" a caso (Massaggio "ACQUISTA", Private SPA "SCEGLI"). Proposta: "SCEGLI"
  su tutte le card della pagina, perché portano tutte alla scheda, dove si leggono le condizioni.
- **"Quando vuoi andare?" parla a chi va, non a chi regala.** Su questa pagina chi compra quasi mai è chi userà il
  coupon. Proposta: "Quando lo userà?" oppure "In che giorni?".
- **Nomi.** L'intestazione dice "data e **centro** si scelgono dopo" e il massaggio "in uno dei nostri **centri**":
  la parola del sito è "struttura". L'intestazione dice anche "Acquisti" mentre chi sceglie è chi riceve: "Chi lo
  riceve sceglie data e struttura". Le formule qui si chiamano Mezza giornata / Giornata intera / Serale, nel form di
  prenotazione "4 Ore / Giornaliero / Serale": va scelto un nome solo (vedi review precedente).
- **Le strutture non sono nominate nella fila.** "Nelle nostre 3 SPA in Italia" non dice quali. Principio 2: il
  sottotitolo della sezione può dirlo, "Per 1 persona · vale a Genova, Monterosa SPA e Saint-Vincent".
- **"SPA private & massaggi — da regalare in coppia"**: il Massaggio Standard è per una persona. Il chip della card
  dice "50 minuti" mentre le altre due dicono "Per 2 persone": il chip cambia significato da una card all'altra.
  Proposta: chip = persone ovunque ("Per 1 persona"), la durata nella descrizione, e il sottotitolo senza "in
  coppia".
- **Festività natalizie**: "Valido anche dal 24 dicembre al 6 gennaio" fa capire che il biglietto vale pure fuori dal
  periodo. **Da verificare** sulle schede 27370 e 124174 prima di scriverlo. La riga ✓ "Valido dal lunedì alla
  domenica" è un "quando vale", non una cosa inclusa: va nella nota, e l'elenco resta di tre righe come nelle altre
  scelte.
- **Opzione natalizia sempre visibile**: avevo consigliato di tenerla tutto l'anno (il coupon dura 6 mesi).
  **Deciso dall'utente il 2026-12-14: si mostra da fine novembre.**
- **"Gold Ticket"** in "Tutti i giorni" è il prodotto "Gold Ticket – Weekend too": carrello, email e PDF mostreranno
  quel nome. Va bene se la card lo dice almeno nel sottotitolo.
- **La fascia "Prenota direttamente" è alta 464px** per via dei 6 passi a destra. È il tipo di "come funziona" in
  evidenza che il cliente ha già bocciato, e ripete lo stepper del form. Proposta: togliere i passi, tenere titolo,
  frase e pulsante (circa 240px). Se restano, il passo 6 "Conferma e paga" ha lo stesso problema dello stepper (porta
  ad "Aggiungi al carrello").
- "Prenota l'ingresso" in "Hai già un coupon?" porta su termegest.it: aggiungere "Si apre su termegest.it" come sulla
  pagina Prenota.

### Gerarchia
- **Due card in evidenza su quattro.** Giornata intera (bordo blu e "Il più completo") e Gold (bordo oro, fondo crema
  e "4 destinazioni") si contendono lo sguardo, e insieme fanno sembrare le prime due card di serie B. Proposta: tenere
  il bordo blu solo sulla Giornata intera e, sul Gold, solo il badge "4 destinazioni" senza fondo crema e bordo oro.
  Così sparisce anche un colore nuovo (vedi sotto).
- I titoli di sezione non hanno la stessa taglia: "Ingressi SPA" 48px, "SPA private & massaggi" e "Pacchetti e buoni
  valore" 38px, lo stile `H1` del Figma 36px. Se la differenza è voluta (gli ingressi sono il prodotto principale),
  va detta in uno stile; altrimenti una taglia sola.
- L'intestazione è bianca e senza foto, mentre DESIGN.md vuole le pagine aperte da una foto vera con il titolo
  sopra. Per uno shop ha senso arrivare subito ai prodotti: se è voluto, scriverlo in DESIGN.md come eccezione.

### Coerenza col design system
| Elemento | Problema | Proposta |
|---|---|---|
| Selettore giorni | Ombra `#00577A` al 15%, sfocatura 14px | Togliere: viola la regola del piatto. Il bordo blu da 2px basta |
| Selettore giorni | Le opzioni non scelte sono blu sottolineate, come link | Un selettore è un gruppo di radio: niente sottolineatura, testo `#424242`, hover blu |
| Selettore giorni | Raggio 999, una pillola nuova | Va bene come forma, ma va aggiunta alle "forme fuori scala" di DESIGN.md |
| Colori fissi | `#EEF5F8` fascia, `#FFFCF4` crema, `#FFF8F7` rosa Natale, `#B8912E` oro, `#9B1C1C` rosso Natale, `#E6F1F6` e `#00577A` del chip durata, `#CFE6EF` occhiello, `#2B2000` testo del badge oro | Variabili Figma + `_colors.scss`. Il rosa e il crema si ricavano con `tint()` come le tinte di stato |
| `#F1F1F1` | Fisso sul riquadro "Hai già un coupon?" e sui chip delle esperienze | È Fondo Grigio: legarlo alla variabile |
| Rosso Natale | `#9B1C1C` accanto al rosso di stato `#C81E1E` delle ✗ | Due rossi vicini nella stessa card: o il rosso di stato, o un colore Natale che non sia rosso |
| Testi | Quasi nessun testo usa uno stile; taglie 13, 15, 17, 27, 38, 48 fuori scala | Stili per titolo card, prezzo, nota, sottotitolo sezione |
| Card | Titolo Amiri Bold 27 sugli ingressi, 24 sulle esperienze; prezzo 36 ExtraBold contro 22 Bold | Accettabile come gerarchia, ma da fissare in due stili |
| Card | Larghezze 304 / 304 / 306 / 306 | Tutte uguali |
| Riquadro "Prenota direttamente" | Raggio 10 (`md`, messaggi e righe) su un contenitore | `lg` 12, o angoli vivi se è un widget Elementor |
| Prezzi | "€ 49" qui, "€49,00" nelle card WooCommerce | Il formato di WooCommerce, come detto per la pagina prodotto |

### Accessibilità
- **Occhiello "NON È UN REGALO?"**: `#CFE6EF` su `#0074A0` fa 4,0:1 a 13px. Sotto 4,5:1. Proposta: bianco (5,2:1).
  Il testo della fascia, `#E6F1F6`, fa 4,6:1: passa di poco, il bianco è più sicuro.
- **Bordo oro del Gold**: `#B8912E` sulla fascia `#EEF5F8` fa 2,7:1. Il bordo è decorativo e la card si legge anche
  senza, ma se resta va scurito.
- Badge "4 destinazioni" (`#2B2000` su `#B8912E`, 5,4:1), "Il più completo" e "Festività natalizie" (bianco su blu e
  su `#9B1C1C`) passano.
- Il link "Festività natalizie" dentro le note è un bersaglio a 13px nel mezzo di una frase. Con la proposta 2 diventa
  uno solo, sotto il selettore, e si può fare più grande.
- Opzioni del selettore alte 52px e pulsanti 44px: bene per il tocco.
- Le foto del massaggio e delle Private SPA hanno bisogno di un testo alternativo che dica cosa mostrano, da scrivere
  quando si caricano in WordPress.
- Bianco sul footer turchese: 2,7:1, come già detto, riguarda tutto il sito.

### Mobile
Non c'è la schermata. Il selettore è largo 589px con tre opzioni affiancate: a 390px non ci sta. Proposta: tre
pulsanti in colonna, oppure "Lun–Ven / Tutti i giorni / Natale" più corti su una riga. Quattro card in colonna fanno
una fila lunga, e con il Gold per ultimo il confronto con la mezza giornata è lontano: su mobile il sottotitolo
"Mezza giornata, anche in Svizzera" e il prezzo "come la mezza giornata" devono bastare da soli.

## Applicati al Figma il 2026-12-14 (altri punti)

Componenti (pagina `Componenti`):
- `Card ingresso`: prima riga ✓ comune "Accesso alle piscine e ai percorsi SPA" (**testo da far confermare al
  cliente**); pulsante "SCEGLI"; stili nuovi `Card/Titolo`, `Card/Sottotitolo`, `Card/Prezzo`, `Card/Nota`; la riga del
  prezzo va a capo, così la nota del prezzo scende sotto quando non c'è spazio. Variante Oro: fondo bianco e bordo
  `bordo/leggero` come le altre, resta solo il badge. Variante Natale: bordo e badge nel rosso di stato
  (`bordo/natale` → `rosso/500`), il `#9B1C1C` non c'è più.
- `Card esperienza`: stili `Card/Titolo piccolo` e `Card/Prezzo piccolo`, chip su `sfondo/grigio`.
- `Selettore giorni`: niente ombra; le opzioni non scelte sono testo `testo/primario` senza sottolineatura.
- Variabili nuove (Primitivi + Colori): `sfondo/fascia` (#EEF5F8), `sfondo/chip-brand` (#E6F1F6),
  `testo/brand-scuro` (#00577A), `sfondo/grigio` (#F1F1F1, il Fondo Grigio di DESIGN.md), `sfondo/oro` (#B8912E),
  `testo/su-oro` (#2B2000), `sfondo/natale` (#FFF8F7), `bordo/natale`. Il crema #FFFCF4 non serve più. In
  `_colors.scss` si aggiungono quando lo shop si implementa.
- Stile `Sottotitolo sezione` (Mulish 17/24).

Schermate:
- intestazione: "Lo acquisti oggi: chi lo riceve sceglie data e struttura. Il regalo perfetto per chi ami.";
- sottotitolo degli ingressi: "Per 1 persona · Genova, Monterosa SPA e Saint-Vincent · prenotazione online
  obbligatoria"; "Quando vuoi andare?" → "In che giorni?";
- titoli di sezione tutti con lo stile `H1` (36/52);
- prezzi nel formato WooCommerce ("€49,00", "da €180,00");
- "SCEGLI" su tutte le card;
- Gold "Tutti i giorni": sottotitolo "Weekend too: mezza giornata, anche in Svizzera";
- card natalizie: la riga "Valido dal lunedì alla domenica" è passata nella nota, l'elenco ha le stesse righe delle
  altre (Tamaro ✗). La parola "anche" nella nota resta **da verificare**;
- card della stessa larghezza (305px);
- massaggio: chip "Per 1 persona", "in una delle nostre strutture"; sottotitolo "Massaggi e suite private, su
  prenotazione";
- fascia "Prenota direttamente": tolti i 6 passi, testo centrato e bianco, raggio `raggio/lg`; alta 296px invece di
  384;
- "Hai già un coupon?": fondo `sfondo/grigio`, "Si apre su termegest.it" sotto "Prenota l'ingresso";
- didascalia della scelta natalizia: "(visibile da fine novembre)".

**Non applicati**, perché non sono lavoro di Figma o aspettano una decisione: un nome solo per le formule fra shop e
form di prenotazione; intestazione senza foto (eccezione da scrivere in DESIGN.md, se voluta); testo alternativo
delle foto; la schermata mobile.

## Prossimo passo

La versione mobile dello shop e della pagina prodotto coupon.
