# Pagina shop — proposta di layout (bozza, 2026-11-11)

Mockup della nuova `/shop/`. **Online in produzione dal 2026-12-16** (vedi "Implementazione della pagina shop" in fondo);
la pagina prodotto coupon no. Cartella esclusa dal deploy (`.github/deploy-exclude.txt`).

- **Canvas vivo**: https://claude.ai/artifact/8H6PMdGdjHEaEbyNUYtSCW (privato)
- **`shop-mockup.dc.html`**: copia del canvas a questa data. È un file del formato Design di claude.ai, non si
  apre da solo nel browser: serve come riferimento per il markup e i testi.
- **Pagina per il cliente**: https://claude.ai/artifact/TzV4qZ6uFiUofwxdCXf8u2 (privata finché non la si condivide
  dal menu Share). Copia in **`proposta-shop.html`**: HTML semplice e navigabile, con le foto incorporate in base64;
  l'interruttore funziona e si apre già su un'opzione con `#lun-ven`, `#tutti-i-giorni` o `#festivita-natalizie`;
  i pulsanti aprono le schede prodotto reali del sito. Le descrizioni brevi di Massaggio, Private SPA e Hotel lì
  sono già scritte (ricavate dai nomi prodotto), al posto dei segnaposto del canvas: da far confermare al cliente.

## Link ai prodotti variabili (deciso 2026-11-12)

Mezza giornata e Giornata intera sono **variazioni dello stesso prodotto** (14 Lun–Ven: 225 mezza / 224 giornaliero;
228 Lun–Dom: 229 / 230). Ogni card porta alla scheda prodotto con la variazione già scelta via query string, che
WooCommerce legge da sé (`wc_dropdown_variation_attribute_options()`):

```
/shop/ingresso-terme-lunedi-venerdi/?attribute_pa_tipologia-ingressi=mezza-giornata
/shop/ingresso-terme-lunedi-venerdi/?attribute_pa_tipologia-ingressi=giornaliero
```

Senza parametro la scheda si apre sulla mezza giornata: era il bug segnalato dal cliente sulla card Giornata intera.
Scartato il link diretto `?add-to-cart=…&variation_id=…`: salta le condizioni e aggiunge al carrello a ogni
ricarica o prefetch. Verificato sul sito vero: `Booking_Redirect::preselect_variation()` non interferisce (agisce
solo con `category` nell'URL); SiteGround non mette in cache gli URL con query string (sempre `MISS`, risultato
corretto) — **non** aggiungere `attribute_*` ai parametri ignorati dalla cache, o servirebbe a tutti la stessa
variazione. Il link dipende dagli slug (`mezza-giornata`, `giornaliero`): se si rinominano, ricade in silenzio sulla
variazione di default.

## Problema di partenza

Le card dello shop mostrano solo nome, prezzo (o fascia di prezzo) e pulsante. Quello che distingue i biglietti —
durata, kit, piatto light, giorni, Splash & Spa Tamaro — sta solo nelle condizioni dentro le schede prodotto, e
"Ingresso Lun–Ven € 49–79" nasconde due prodotti diversi (mezza giornata senza kit, giornata intera con kit e piatto).

## Struttura proposta

1. Titolo "Regala un coupon" + intro.
2. **Ingressi SPA** (sezione principale, fascia azzurra a tutta larghezza): interruttore "Lunedì – venerdì / Tutti
   i giorni / Festività natalizie" che cambia i prezzi, poi 4 card per durata in quest'ordine: Mezza giornata,
   Serale, Giornata intera, Gold Ticket. Ogni card: durata, ✓/✗ per kit, piatto light e Tamaro, periodo escluso
   (con il rimando a "Festività natalizie" per 24 dic–6 gen). La terza opzione mostra solo i due biglietti
   natalizi, gli unici validi dal 24 dicembre al 6 gennaio (il 25 le SPA sono chiuse): **27370** Mezza giornata
   4 ore Festività Natalizie, € 65, e **124174** Serale da 3 ore Festività Natalizie, € 45. Deciso il
   2026-12-14: l'opzione si vede da fine novembre.
3. Fascia blu "Sai già quando venire? Prenota direttamente" → `/prenota/prenota-e-acquista/` (form di prenotazione; fino al 2026-12-15 `/prenota/`).
4. SPA private & massaggi.
5. Pacchetti e buoni valore (Pernottamento + ingresso, Mega Bonus).
6. "Hai già un coupon?": prenota su TermeGest + acquista una proroga.

## Punti aperti

- ~~**Gold Ticket vs mezza giornata**~~ — deciso il 2026-12-11: **restano tutti e due, allo stesso prezzo**, e la
  pagina spiega che la differenza sostanziale è la **destinazione in più** (Splash & Spa Tamaro, Svizzera). Il periodo
  escluso più lungo del Gold resta scritto nella nota piccola in fondo alla card, ma non è l'argomento. In Figma:
  sottotitolo della mezza giornata "Nelle nostre 3 SPA in Italia", del Gold "Mezza giornata, anche in Svizzera" con
  nota prezzo "come la mezza giornata"; nella proposta di pagina prodotto, sotto "cosa include", il link piccolo
  `Link Gold` (`4077:1263`) "Allo stesso prezzo c'è anche il Gold Ticket, valido pure a Splash & Spa Tamaro, in
  Svizzera ›".
- Descrizioni brevi mancanti per Massaggio, Private SPA, Private SPA con massaggio di coppia, Hotel + ingresso
  (nel mockup sono segnaposto `[…]`).
- **Implementazione**: l'interruttore dei giorni non si fa con il widget prodotti di Elementor. Ipotesi: shortcode in
  un nuovo modulo del tema (`features/shop-ingressi/`) che legge prezzi da prodotti/variazioni WooCommerce (228,
  14, 109134, 120150, 120140), così i prezzi non si duplicano a mano; il resto della pagina resta Elementor.
- **Biglietti natalizi nel codice** (visti cercando i due prodotti, non toccati):
  - ~~Un serale prenotato dal form a Natale finiva sul serale normale (109134)~~ — corretto il 2026-11-12: nel
    periodo natalizio la fascia serale di TermeGest ha categoria **`v4`**, mappata sul 124174 in entrambe le mappe
    di `Booking_Redirect`; `validate_category()` e il form accettano solo la categoria serale del periodo.
  - ~~`Booking_Redirect::is_christmas_period()` e `get_christmas_dates()` partono dal **25** dicembre~~ — corretto
    il 2026-11-12: il periodo è definito una volta sola in `Booking_Redirect::CHRISTMAS_START` / `CHRISTMAS_END`
    (24 dic – 6 gen) e lo leggono entrambe.
  - ~~124174 non è nella mappa di `controllo-codici`~~ — aggiunto il 2026-11-12 al listino a prezzo pieno.

## Ripresa del 2026-12-09: analisi e proposta di pagina prodotto

Lo zip `Pagina shop – proposta-html.zip` nella root del repo è lo stesso canvas di `shop-mockup.dc.html` (cambia solo
l'`<head>` dell'export). Confronto con il catalogo vero (Store API, 2026-12-09):

- **Gold "All-Week" ora si chiama "Gold Ticket – Weekend too"** (120140): la card del mockup dice solo "Gold Ticket".
- Sul sito i Gold sono le **prime** card dello shop; il mockup li mette per ultimi.
- La fascia "Prenota direttamente" elenca 4 passi, ma il form adottato in Figma ne ha 6
  (Struttura, Data, Ingresso, Orario, Persone, Conferma e paga): allineare.
- "Hai già un coupon? Prenota su TermeGest" vale solo per gli ingressi. Gli altri si prenotano per telefono o email,
  e non tutti allo stesso recapito: massaggio e Mega Bonus al centralino (02 4507 4560), Private SPA alla struttura di
  Saint-Vincent, pacchetti hotel via email alle strutture ricettive.
- Mega Bonus: il mockup omette le esclusioni (8–23 agosto e 24 dicembre–6 gennaio).
- 1604 "Pernottamento + 2 Ingressi Terme" (€ 250) e 109421 "Pura Acqua di Fonte" (€ 10,90) esistono ma non sono
  nello shop, né oggi né nel mockup: da decidere se restano fuori.
- Colori nuovi fuori dai partial (`#B8912E` oro, `#9B1C1C` natale, `#EEF5F8` fascia): andrebbero in `_colors.scss`
  e nelle variabili Figma prima di implementare.

**Proposta di pagina prodotto coupon** in Figma, pagina `Regala`: frame `Regala – pagina prodotto – proposta`
(`4054:558`), sotto la scheda attuale. Esempio sul prodotto più difficile, Ingresso Lunedì – Venerdì (variabile):
- variazioni come card con prezzo (`Opzione ingresso`) al posto della tendina "Scegli un'opzione", prezzo visibile
  da subito;
- "cosa include" con ✓/✗ (`Voce inclusa`), le stesse voci delle card dello shop;
- riquadro "Quando vale" con i giorni e il periodo escluso, più il rimando al biglietto natalizio;
- "Come funziona il regalo" in 3 passi (email con PDF, prenotazione su TermeGest, 6 mesi + proroga);
- condizioni in righe etichetta/valore (`Riga condizione`) al posto dell'accordion; testo completo dietro un link;
- riquadro "Non è un regalo?" verso la prenotazione con data;
- tre card di altri coupon.

I tre componenti nuovi sono nella sezione `Regala` di `Componenti` (`4053:578`).
Implementazione: il template prodotto è unico (Elementor 175), quindi i dati per prodotto (voci incluse, giorni,
periodo escluso) dovrebbero venire da campi ACF o dalla descrizione breve, non dal template.

**Bozza shop in Figma (2026-12-09)**, pagina `Regala`, sotto il frame del sito attuale:
- `Regala – proposta` (`4058:735`, x=0): la pagina intera con la scelta "Lunedì – venerdì";
- `Regala – proposta, altre scelte di giorni` (`4058:1145`): la fascia Ingressi con "Tutti i giorni" e
  "Festività natalizie";
- la proposta di pagina prodotto è stata spostata nella stessa fila (y=4200).

Fonte: `proposta-shop.html`, la versione mandata al cliente (testi, ordine delle card, foto). Differenze volute
rispetto alla bozza, dall'analisi sopra: la fascia "Prenota direttamente" ha i 6 passi del form; nel box "Hai già un
coupon?" c'è la colonna "Massaggi, Private SPA e pacchetti si prenotano per telefono o email"; il Mega Bonus riporta le date escluse.
Il 2026-12-14 sono state applicate le priorità 1 e 2 della review (`design/review-figma/2026-12-14-shop-regala.md`):
il link "Prenota direttamente" sotto l'intestazione, il rimando alle festività una volta sola sotto il selettore, e
la nota delle card ridotta alla descrizione breve a 14px. Poi anche gli altri punti, tranne quelli elencati come
"non applicati" nella review. **Da confermare col cliente**: la riga ✓ "Accesso alle piscine e ai percorsi SPA".
Lo stesso giorno sono stati applicati anche i punti della review sulla pagina prodotto coupon (`4054:558`), con la
variante "Giornata intera" in un frame nuovo (`4104:1292`).
Restano come nella bozza: Gold per ultimo (confermato il 2026-12-14) e nome "Gold Ticket" (decisione aperta).
L'opzione "Festività natalizie" del selettore si mostra **da fine novembre** (deciso il 2026-12-14; data esatta da
fissare), non tutto l'anno.
Componenti nuovi nella sezione `Regala` di Componenti: `Card ingresso` (Evidenza = Nessuna/Oro/Completo/Natale),
`Selettore giorni`, `Card esperienza` (Layout = Verticale/Orizzontale). Font del Figma (Playfair/Open Sans), non
Amiri/Mulish della bozza. Dal 2026-12-14 oro, rosso Natale e gli azzurri della fascia sono variabili Figma (vedi la review dello
shop); in `_colors.scss` vanno aggiunti all'implementazione. Dal 2026-12-15 il rosso Natale
è un colore suo, `#B0263E` (vedi "Rosso natalizio").

## Verifica dei dati (2026-12-09)

Letti dalle schede pubbliche di tutti i prodotti dello shop (lettura sul server non fatta: negata). Quello che i
mockup mostrano in forma strutturata oggi esiste **solo come testo libero**:
- **Cosa include, durata, giorni, periodo escluso**: scritti nella descrizione breve (prodotti semplici) o nella
  descrizione della variazione (14, 228, 391, 1608). La descrizione breve dei variabili è vuota.
- **Come prenotarsi / Condizioni di vendita**: due schede dell'accordion che cambiano per prodotto, quindi lette da
  campi del prodotto (probabilmente ACF, `come_prenotarsi` e simili: da verificare in admin). Vuote sul 1604.
- **Canale di prenotazione**: quattro diversi (TermeGest online; centralino; telefono/email della struttura di
  Saint-Vincent; email delle strutture ricettive).
- **Persone**: 1 per gli ingressi, 2 per Private SPA e pacchetti; non è un campo.
- Il Gold (120150/120140) ha assegnati **entrambi** i termini di `pa_tipologia-ingressi`, ma è solo mezza giornata.
- Pacchetto hotel 1608: esclusi anche prefestivi, festivi, 8–21 agosto e 7–11 dicembre (la card del mockup non lo
  dice). Private SPA: la condizione rimanda a `termegest.it/annullapren.aspx` anche se si prenota per telefono.

## Decisione sull'implementazione (2026-12-09)

L'utente crea **i campi in WordPress da sé** (ACF da admin, non `acf-json` scritto da Claude) e vuole usare
**Elementor dove possibile**: tag dinamici ACF nei widget del template prodotto 175, condizioni di visualizzazione
per nascondere i blocchi vuoti. Il codice resta solo dove Elementor non arriva:
- le card delle varianti al posto della tendina, con il prezzo che cambia (JS che comanda il select di WooCommerce);
- "cosa include" se i dati stanno sui termini di `pa_tipologia-ingressi`, perché cambiano con la variante scelta;
- il selettore dei giorni nello shop (tre stati, prezzi presi da WooCommerce).
Da fare alla ripresa: elenco dei campi da creare (nomi, tipi, dove), da concordare con l'utente; verificare i nomi
dei campi già letti dall'accordion ("Come prenotarsi", "Condizioni di vendita").

## Verifica sul DB locale (2026-12-11)

Letto con DDEV da una copia della produzione:
- **Campi ACF che esistono già**: gruppo "Info Ingressi" (`acf-json/group_62aae5de33032.json`, su tutti i prodotti),
  tre aree di testo: `condizione_di_vendita`, `come_prenotarsi`, `condizioni_vendita_pdf`. Le prime due sono le
  schede dell'accordion del template 175; la terza va solo nel PDF del coupon. Tutte compilate, tranne il 1604.
- **Template prodotto 175**: titolo, prezzo, aggiungi al carrello, un widget **`dce-rawphp`** (Dynamic Content for
  Elementor) che stampa la descrizione breve solo sui prodotti semplici, e l'accordion. DCE ha anche le condizioni
  di visibilità sui campi, utili per nascondere i blocchi vuoti.
- **Attributi delle variazioni**: `pa_tipologia-ingressi` (14, 228, 1615, 1629), `pa_ingresso-alle-terme` (1608,
  1906), `pa_tipo-di-private` (391, 1638), `pa_tipo-di-biglietto` (1242). ACF non mette campi sulle variazioni, ma
  sui termini degli attributi sì.
- **La mezza giornata non può uscire dal catalogo**: 225 e 229 sono le variazioni che il form di prenotazione vende
  (categorie `p1` e `p2` in `Booking_Redirect`). Può uscire solo dall'offerta regalo.
- Gold: oltre al Tamaro cambia anche il periodo escluso, 21 dic–11 gen contro 24 dic–6 gen della mezza giornata.

## Decisioni sulla pagina prodotto coupon e sui campi (2026-12-11)

Prese con l'utente, una alla volta:
1. La proposta di pagina prodotto in Figma (`4054:558`) è la base del nuovo template 175.
2. Si tengono tutti i blocchi: varianti come card (l'unico che richiede codice), cosa include + Quando vale, Come
   funziona il regalo, condizioni in righe + "Non è un regalo?". I prodotti correlati sono quelli di WooCommerce.
3. I campi nuovi vanno nel gruppo esistente **"Info Ingressi"**.
4. I dati che cambiano con la variante stanno **solo sul prodotto**, non sui termini degli attributi.
5. Il Tamaro ha un campo suo, `destinazione_extra`.
6. `come_prenotarsi` resta finché il template nuovo non è online, poi si toglie.

**Elenco dei campi — superato, vedi "Modello finale" in fondo** (gruppo "Info Ingressi", posizione Prodotto; li crea l'utente dall'admin in locale). Nessuno
di questi nomi è già usato come meta dei prodotti (controllato sul DB locale).

| Campo | Tipo | Note |
|---|---|---|
| `persone` | Numero, predefinito 1, minimo 1 | Etichetta "1 ingresso a persona" / "valido per 2 persone" |
| `giorni` | Testo | "Dal lunedì al venerdì, esclusi prefestivi e festivi" |
| `periodo_escluso` | Testo | Vuoto = riga nascosta |
| `alternativa_feste` | Link alla pagina, solo Prodotti, può essere vuoto | Link "Per le feste c'è…" (27370) |
| `strutture` | Testo | "Genova, Saint-Vincent e Champoluc" |
| `destinazione_extra` | Testo | Solo sui due Gold: "Splash & Spa Tamaro, in Svizzera". Pieno → ✓ sul Gold e ✗ sulle altre card della fila, riga in evidenza nella pagina |
| `prenotazione` | Selezione, predefinito `online` | `online` Online su TermeGest · `centralino` Telefono, centralino · `struttura` Telefono, struttura di Saint-Vincent · `email` Email alle strutture ricettive · `ritiro` Ritiro alla SPA. Cambia il passo 2 di "Come funziona"; "Non è un regalo?" solo con `online` |
| `annullamento` | Testo | Vuoto = riga nascosta. 48 ore per gli ingressi, 72 per gli hotel |
| `voci_extra` | Area di testo, una voce per riga | ✓ aggiuntivi minori (tisane, pernottamento…) |
| `durata` | Testo | Prodotto semplice, oppure variante mezza giornata dei variabili |
| `kit` | Selezione `incluso` / `escluso`, può essere vuoto | Vuoto = riga non mostrata (es. Private SPA) |
| `piatto` | Come `kit` | |
| `durata_giornata_intera` | Testo | Solo variabili, variante giornaliera |
| `kit_giornata_intera` | Come `kit` | Solo variabili |
| `piatto_giornata_intera` | Come `kit` | Solo variabili |

Le tre "giornata intera" stanno nello stesso gruppo, dopo un campo **Scheda** (Tab) "Giornata intera (solo prodotti
variabili)". Il codice delle card le usa quando lo slug della variante contiene `giornaliero`: vale per
`pa_tipologia-ingressi` e per `pa_ingresso-alle-terme` (`mezza-giornata-4h` / `giornaliero`). Sulla Private SPA le
varianti cambiano solo per la vasca, detta già dal nome: bastano i campi base. I campi si compilano prodotto per
prodotto, promo compresi (1615, 1629, 1906, 1638…).

Restano esistenti: `condizione_di_vendita` (testo dietro "Leggi le condizioni complete"), `condizioni_vendita_pdf`
(PDF del coupon), `come_prenotarsi` (fino al go-live).

Lavoro di contenuto collegato: la descrizione breve dei prodotti semplici, che oggi contiene tutto e viene stampata
dal widget `dce-rawphp`, va accorciata a una o due righe; quella dei variabili, vuota, va scritta.

## Semplificazione dei campi (2026-12-11, sostituisce l'elenco sopra; a sua volta superata dal "Modello finale")

Su richiesta dell'utente, per avere meno campi da gestire:
- **`durata`/`kit`/`piatto` e le copie `_giornata_intera` → nessun campo.** La formula si ricava dall'attributo
  **`pa_tipologia-ingressi`** ("Tipo di Ingresso"): sui variabili dalla variante scelta, sui semplici da un
  attributo normale (non per variazioni) da aggiungere: Gold 120150/120140 solo "Mezza Giornata" (oggi hanno entrambi
  i termini), natalizi 27370/27378 "Mezza Giornata", serali 109134/109182/124174 un termine nuovo **"Serale"**. Il
  codice riconosce gli slug `mezza-giornata`, `giornaliero`, `serale`; i testi delle tre formule ("4 ore", kit,
  piatto light) stanno una volta sola nel codice. Gli hotel usano `pa_ingresso-alle-terme`: niente elenco ✓/✗.
  Nessun codice del plugin o del tema usa oggi l'attributo (controllato).
- `giorni` + `periodo_escluso` → **`quando_vale`**.
- Tolti `persone`, `alternativa_feste` (link fisso nel template, nascosto con DCE sui due natalizi), `annullamento`
  (si ricava da `prenotazione`), `voci_extra` (le dice la descrizione breve).
- **`condizione_di_vendita` + `condizioni_vendita_pdf` → un campo nuovo `condizioni_vendita`**, usato dal PDF e
  mostrato **per intero** nella pagina prodotto (deciso dall'utente). In Figma il blocco "Condizioni in breve" con le
  righe è diventato "Condizioni di vendita" con il testo completo (`4084:1261`, esempio sul 14). Le due versioni di
  oggi si somigliano dal 60 al 100%; la base è quella del PDF, più completa, integrata con quello che c'è solo in
  quella del sito (da guardare soprattutto su massaggi, Private SPA, Proroghe, Pura Acqua).
- `come_prenotarsi` → si ricava da `prenotazione` (i suoi 9 testi corrispondono uno a uno ai canali); si toglie al
  go-live. A `prenotazione` si aggiunge `nessuna` (Proroghe: nasconde "Come funziona").

**Campi finali del gruppo "Info Ingressi"** (5):

| Campo | Tipo | Note |
|---|---|---|
| `condizioni_vendita` | Area di testo, nuove righe: nessuna formattazione (come i campi attuali, che contengono HTML) | Testo completo: pagina prodotto e PDF |
| `quando_vale` | Area di testo | Box "Quando vale", card dello shop |
| `strutture` | Testo, predefinito "Genova, Saint-Vincent e Champoluc" | Da compilare solo dove è diverso |
| `destinazione_extra` | Testo | Solo i due Gold |
| `prenotazione` | Selezione, predefinito `online` | `online` · `centralino` · `struttura` · `email` · `ritiro` · `nessuna` |

**Passaggio da `condizioni_vendita_pdf` a `condizioni_vendita`** (il PDF non deve mai restare senza testo):
1. L'utente crea `condizioni_vendita` in locale; commit del JSON.
2. Codice: `Booking_Nonbooking_Email::create_pdf()` legge `condizioni_vendita` e, se vuoto, ancora
   `condizioni_vendita_pdf`. Deploy.
3. Produzione: si copia il testo del PDF nel campo nuovo (`wp eval`, solo dove il nuovo è vuoto) e poi lo si
   rivede prodotto per prodotto. L'accordion del template 175 passa a leggere il campo nuovo.
4. Quando tutti i prodotti hanno il campo nuovo: via il ripiego dal codice, via i due campi vecchi dal gruppo.

## Modello finale dei dati (2026-12-11)

Ultima riduzione, decisa con l'utente: tolti anche `quando_vale`, `strutture` e `destinazione_extra`.

**Campi ACF nel gruppo "Info Ingressi": 2.**

| Campo | Tipo | Uso |
|---|---|---|
| `condizioni_vendita` | Area di testo, nuove righe: nessuna formattazione | Testo completo, mostrato per intero nella pagina prodotto e nel PDF del coupon |
| `prenotazione` | Selezione, predefinito `online`: `online` · `centralino` · `struttura` · `email` · `ritiro` · `nessuna` | Passo 2 di "Come funziona"; "Non è un regalo?" solo con `online`; `nessuna` (Proroghe) nasconde "Come funziona" |

`come_prenotarsi` resta finché il template nuovo non è online; `condizione_di_vendita` e `condizioni_vendita_pdf`
spariscono dopo il passaggio descritto sopra.

**Dati presi da WooCommerce, senza campi:**
- **Attributo "Tipo di Ingresso" (`pa_tipologia-ingressi`)**, quattro valori: `mezza-giornata`, `giornaliero`,
  `serale` (nuovo), `gold` (nuovo). Sui variabili 14, 228, 1615, 1629 viene dalla variante scelta; sui semplici si
  aggiunge come attributo normale (non per variazioni): Gold 120150/120140 → Gold (oggi hanno mezza giornata e
  giornaliero insieme), natalizi 27370/27378 → Mezza Giornata, serali 109134/109182/124174 → Serale.
  Il codice ha le quattro formule, scritte una volta sola: mezza giornata (4 ore, senza kit né piatto), serale (ultime
  3 ore, senza kit né piatto), giornata intera (tutto il giorno, kit e piatto light), Gold (come la mezza giornata, più
  Splash & Spa Tamaro in Svizzera). Da lì: card delle varianti, elenco ✓/✗, riga "Valido a Genova, Saint-Vincent e
  Champoluc", ✓/✗ del Tamaro nello shop. Senza l'attributo (Private SPA, hotel, massaggio, Mega Bonus) l'elenco
  non compare. Gli slug sono la chiave: rinominarne uno fa sparire l'elenco senza errori.
- **Descrizione breve = quando vale**, una o due righe ("Dal lunedì al venerdì, esclusi prefestivi e festivi. Non
  vale dal 24 dicembre al 6 gennaio."). Nella pagina prodotto sta sotto il titolo, nello shop fa da nota della card.
  Va riscritta su tutti i prodotti dello shop (oggi sui semplici contiene tutto, sui variabili è vuota).
- **Fissi nel template**: il link "Per le feste c'è l'ingresso Festività natalizie ›" (nascosto con DCE su 27370 e
  124174), l'etichetta "1 ingresso a persona" (solo con l'attributo), il link al Gold sotto l'elenco (solo sulla mezza
  giornata).

In Figma (`4054:558`): il box "Quando vale" è stato tolto; sotto il titolo c'è la descrizione breve con la frase sui
giorni, e subito sotto il link alle festività natalizie.

## Versione mobile dello shop (2026-12-15, approvata dall'utente)

In Figma, pagina `Mobile`, sotto la fila principale (y=4700):
- `Mobile – Regala – proposta` (`4200:1721`): la pagina intera a 390px con la scelta "Lunedì – venerdì";
- `Mobile – Regala – proposta, altre scelte di giorni` (`4200:2171`): "Tutti i giorni" e "Festività natalizie".

Testi, prezzi e ordine delle sezioni sono quelli del desktop. La frase della fascia "Prenota direttamente" è più
corta (senza "senza codici da inserire dopo"). Componenti nuovi:
- `Selettore giorni mobile` (`4199:1375`): una riga, con le etichette corte "Lun – ven", "Tutti i giorni",
  "Festività". Quando "Festività" non si mostra le opzioni sono due e si allargano;
- `Card ingresso mobile` (`4199:1289`, stesse quattro evidenze del desktop): nome e prezzo sulla stessa riga, voci ✓/✗
  a 14px su una riga, nota del prezzo accanto alla durata. Alta circa 415px invece di 630;
- `Card esperienza`, variante `Layout=Mobile` (`4199:1376`): foto alta 160.

Nel codice è lo stesso HTML delle card desktop, disposto diversamente da CSS sotto il breakpoint mobile (767).
Le etichette corte del selettore vanno stampate insieme a quelle lunghe, o scelte via CSS.

## Versione mobile della pagina prodotto coupon (2026-12-15, approvata dall'utente)

In Figma, pagina `Mobile`, accanto allo shop (y=4700):
- `Mobile – Regala – pagina prodotto – proposta` (`4205:2308`): la pagina intera con "Mezza giornata" scelta;
- `Mobile – Regala – pagina prodotto – proposta, Giornata intera` (`4205:2585`): solo il blocco d'acquisto con
  €79,00, quattro ✓ e senza link al Gold.

Testi, prezzi e ordine sono quelli del desktop (`4054:558`, `4104:1292`). Cosa cambia a 390px:
- foto alta 240, opzioni una sotto l'altra, "Aggiungi al carrello" a tutta larghezza sotto la quantità;
- i link piccoli passano da 13 a 14px, con area di tocco alta 44;
- "Non è un regalo?" sta sotto le condizioni;
- "Potrebbero piacerti anche" è una riga di `Card prodotto mobile` che scorre in orizzontale (basta lo scroll snap
  in CSS), così la terza card non resta sola.

Nessun componente nuovo: nel codice è lo stesso HTML del desktop, disposto da CSS sotto 767.

## Implementazione della pagina shop (2026-12-15, in locale)

La pagina è un template Elementor Pro nuovo, **"Shop – Regala un coupon"** (tipo Archivio prodotti, condizione "Pagina
negozio", esclusa la ricerca prodotti). "Shop_ita" (215) non è toccato e resta su categorie e ricerca: per tornare alla
pagina di prima basta togliere la condizione al nuovo.

**Tutto si modifica nell'editor**: testi, card, voci ✓/✗ (widget Elenco icone), link, foto.
- Selettore dei giorni: widget **Schede** (nidificate), una scheda per scelta. L'etichetta ha due `<span>`, `lunga` e `corta` (mobile). Il CSS ID della scheda (`lun-ven`, `tutti-i-giorni`, `festivita-natalizie`) vale anche
  nell'indirizzo: `/shop/#tutti-i-giorni`.
- Prezzi: tag dinamico **Prezzo prodotto** con l'id del prodotto o della variazione, quindi seguono WooCommerce. Il "da"
  è nel campo "Prima" del tag. Il campo Prodotto del tag cerca solo i prodotti: per le variazioni (225, 224, 229, 230,
  393, 1677) l'id è già salvato, ma dall'editor non si può sceglierne un'altra. Per una card nuova si duplica quella giusta.
- Solo il "da € 10" della proroga è testo fisso.
- Le card sono fatte a mano e non con il Loop Grid: mezza giornata e giornata intera sono variazioni dello stesso
  prodotto, e durata, ✓/✗ ed etichetta non sono dati del prodotto. Per questo non servono né i termini Serale/Gold né
  i campi ACF, che restano necessari solo per la pagina prodotto.

**Nel tema** (`features/shop-page/`): il CSS delle card e del selettore, il link "Festività natalizie" che apre la scheda,
e la stagione. Tutto ciò che nell'editor ha la classe `solo-festivita` (scheda natalizia e frasi che la
citano) si vede **dal 25 novembre al 6 gennaio**, date nelle due costanti in cima a `shop-page.php`; il 25 novembre è
una scelta di Claude per "fine novembre", l'utente la tiene e chiede conferma al cliente. Nell'editor
si vede sempre. I prodotti 27370 e 124174 restano **sempre pubblicati**: li vende anche il modulo di prenotazione.

**Fondo azzurro largo quanto il contenuto** (2026-12-15): sta nel contenitore interno "Riquadro" (1280px, raggio 12), come
la fascia blu sotto, e non più da bordo a bordo; su mobile resta a tutta larghezza. Provate e scartate dall'utente
quattro alternative alla sezione (card ripulite, card con foto e Gold a parte, listino, tabella):
https://claude.ai/artifact/KRU1JD6W1hBmJSJUYBEsoX. Il Figma è allineato (vedi sotto).

**Selettore e bordi** (2026-12-15): resta il selettore del Figma, ma con i valori del tema: bordo 1px, raggio 3px
(`--lvdt-radius-sm`). Il padding del pulsante compatto (`0.55rem 1.25rem 0.65rem`, come nei notice) è quello dei pulsanti
"Scegli". La card "Il più completo" ha bordo e badge nel turchese del footer e il Gold Ticket ha anche il bordo oro: in blu, il colore delle azioni, sembrava selezionata. Provate e
scartate dall'utente altre versioni: riquadri con pallino, barra a segmenti e le cinque di
https://claude.ai/artifact/4fbZnBbmX635TVR3WuyNtE.

**Scelta dei giorni più in evidenza** (2026-12-15, chiesta dal cliente): "In che giorni?" è diventato "1 Scegli i giorni" e
sopra le card c'è "2 Scegli l'ingresso", ripetuto in ognuna delle tre schede perché sta dopo la loro nota. Sono widget
Titolo con la classe `passo-shop`; il numero è uno `<span class="passo-shop__numero">` nel testo del titolo. Le voci del
selettore sono alte 56px (48 su mobile) con testo a 19px e padding `0.8/1.75/0.9rem`. Scelta fra quattro proposte (frame
"Proposta scelta giorni – confronto", pagina Regala): l'utente ha unito A e D. Figma allineato, desktop e mobile.

**Rosso natalizio** (2026-12-15): `#B0263E` (`c.$christmas`) per bordo e badge dei biglietti natalizi, al posto del rosso degli
errori `#C81E1E`, che resta sulle ✗.

**Figma allineato al sito** (2026-12-15), desktop e mobile:
- variabili: `bacca/500` (`#B0263E`, `c.$christmas`), usata da `bordo/natale`; `bordo/brand-secondario` (`c.$turquoise`)
  e `bordo/oro` (`c.$gold`). I tre bordi sono anche fra i campioni di `Fondamenta`;
- componenti: `Selettore giorni`, `Card ingresso` e le loro versioni mobile, con bordi, spazi, colori e badge del sito;
- frame: il contenitore "Riquadro" largo 1280px e i testi di apertura, ingressi e Private SPA;
- il pulsante compatto di `Card esperienza` vale ovunque sia usata: anche Carrello, Saint-Vincent e Carrello mobile.

**Testi diversi dal primo Figma** (chiesti dall'utente il 2026-12-15, ora riportati anche lì): l'apertura è la frase che era già sul sito ("I coupon
consentono di acquistare l'ingresso…"); il sottotitolo degli ingressi nomina la Svizzera, solo con il Gold Ticket; le due
Private SPA dicono "a Saint-Vincent".

**Installazione su staging2 e in produzione**: prima il deploy del tema, poi il template, che sta nel DB. L'utente lo
importa a mano (deciso il 2026-12-15):
1. Template → Template salvati → Importa template → `design/shop/template-shop.json`. Il file è lo stesso per tutti i siti:
   le foto puntano alla produzione e Elementor le scarica da lì, creando cinque copie nella libreria media.
2. Theme Builder → condizioni del template: includi "Pagina negozio", escludi i risultati di ricerca. Da qui è online.
3. Elementor → Strumenti → Rigenera file e dati; in produzione anche la cache di SiteGround.

Provato in locale il 2026-12-15: la pagina importata ha lo stesso HTML di quella approvata, salvo id e percorso delle foto.
Reimportarlo crea un secondo template, non aggiorna il primo.
Su staging2 l'utente l'ha sovrascritto a "Shop_ita" (215), che ha già le condizioni giuste. Quel template serve anche
categorie, tag e ricerca: categorie e tag ora rimandano a `/shop/` (301, in `features/shop-page/shop-page.php`), la ricerca non
è linkata da nessuna parte. Prima di sovrascriverlo in produzione, esportare "Shop_ita" come copia.

Dopo una modifica nell'editor il template va riesportato nel JSON, con `https://laviadelleterme.it` al posto
dell'indirizzo dell'ambiente da cui si esporta. Nel repo non ci sono script di installazione: si importa sempre a mano.

**Testata "Più aria"** (scelta dall'utente il 2026-12-15 fra quattro, https://claude.ai/artifact/MqrXPWiMe3WgNS1nujvTYG):
gli spazi di "Prenota e acquista". Contenitore "Intestazione": padding 104/88 (mobile 56/56), spazio fra gli elementi 28
(mobile 20); testo con interlinea 30 (mobile 26). Riportata anche nel Figma, desktop e mobile.

**Richieste del cliente** (2026-12-15), fatte sul sito e nel Figma:
- "Pernottamento", non "Hotel": la card è "Pernottamento + ingresso alle terme", come il titolo del prodotto. L'indirizzo
  resta `/shop/hotel-ingressi-terme-2-persone/`;
- ✓ e ✗ bianche su un disco verde o rosso, tutto da CSS: nei widget restano le stesse icone. I dischi erano da 22px e
  nei colori di stato; lo stesso giorno l'utente li ha alleggeriti: 16px, verde `#4A9672` (`c.$included`) e rosso `#C45A5A`
  (`c.$excluded`). Nel Figma il confronto fra le sei versioni è il frame `4227:1675`, pagina `Regala`.

**Font**: nel Figma prezzi ed etichette sono ExtraBold, sul sito escono SemiBold. In Elementor → Font personalizzati,
Muli ha il file Bold con peso "bold" e il SemiBold con "700", che in CSS sono lo stesso peso: vince il SemiBold, su tutto
il sito. Mettendo il SemiBold a 600 il grassetto torna vero, ma cambia ovunque.

**Online in produzione dal 2026-12-16**, tema 2.8.6. Il template è stato importato come nuovo (129976), con le condizioni
"Pagina negozio" e l'esclusione della ricerca; "Shop_ita" (215) è rimasto: per tornare indietro si tolgono le condizioni al nuovo.
- Il kit Elementor in produzione **non** è collegato, apposta: cambierebbe i testi di tutto il sito e lo shop esce uguale.
- Il prodotto 1906 ha il nome con "Pernottamento" e anche uno slug nuovo, `pernottamento-ingresso-terme-2-persone-promo`; il
  vecchio indirizzo rimanda al nuovo.
- `fbq is not defined` in console è Cookiebot senza consenso, non un errore del sito.
- Da sistemare: fra 1025 e circa 1200px "Promo" va a capo e il logo tocca quasi "Contatti" (`scss/features/global/header.scss`).

## La pagina prodotto su tutto il catalogo (2026-12-16)

Verificata sui 23 prodotti pubblicati (9 variabili, 14 semplici): il mockup era disegnato su 14 e 228. Decisioni
prese con l'utente:
- **Persone**: "a persona" sugli ingressi, "per 2 persone" su Private SPA e pernottamenti, niente sugli altri. Si
  ricava dagli attributi (`pa_tipologia-ingressi`, `pa_tipo-di-private`, `pa_ingresso-alle-terme`); i semplici di
  coppia (394, 1637, 1604) hanno bisogno di un'etichetta prodotto. Attenzione: `pa_tipo-di-private` è assegnato per
  errore anche a 103925 e 109421 (e alla bozza 98149), quindi va tolto da lì o va guardato solo sui variabili.
- **Cosa comprende**: dove non c'è l'elenco ✓/✗ lo dice la descrizione breve, insieme a quando vale.
- **Sconto**: prezzo pieno barrato in grigio, accanto al prezzo in alto e sopra quello delle card. Niente percentuale.
- **Proroghe (1242) e Pura Acqua (109421)**: stesso template ridotto, senza i blocchi sul regalo. Lo stesso giorno
  l'utente ha chiesto di disegnarlo per **Proroghe e Massaggio**; Pura Acqua segue lo stesso schema, non disegnata.
- Le righe sotto il pulsante seguono `prenotazione`; "Prenota direttamente" e "Non è un regalo?" solo con `online`;
  il link alle feste solo sugli ingressi non natalizi.
- Chi arriva dal form di prenotazione (14, 228, 27370, 109134, 124174) non vede i blocchi sul regalo.

In Figma, sulla stessa riga delle altre proposte:
- `Private SPA promo (variabile, scontata, nomi lunghi)`: desktop `4255:2394`, mobile `4256:4466`;
- `Private SPA con massaggio (semplice)`: desktop `4255:2623`, mobile `4256:4677`.

`Opzione ingresso` ha tre proprietà nuove: `Prezzo pieno`, `Scontato`, `Mostra dettaglio`. Con nomi lunghi le card
stanno una sotto l'altra anche su desktop. Senza formula d'ingresso la seconda riga della card non c'è.

**Da chiarire col cliente** (testi di oggi che si contraddicono sulle Private SPA): email `info@termedisaintvincent.it`
in "Come prenotarsi" e `saintvincent@laviadelleterme.it` nel PDF; per il 394 il telefono è 0166 511223 sulla pagina e
02 4507 4560 nel PDF. Il mockup usa i recapiti della pagina.

**Template ridotto** (foto, titolo, prezzo, varianti se ci sono, carrello, istruzioni, condizioni; niente "Potrebbero
piacerti anche"), in Figma accanto alle altre:
- `Proroghe`: desktop `4258:1931`, mobile `4258:4619`. Niente etichetta "Coupon regalo"; sotto la descrizione il link
  per controllare se il coupon è prorogabile (termegest.it/proroga.aspx); "Come si usa la proroga" in tre passi;
- `Massaggio`: desktop `4258:2141`, mobile `4258:4829`. Resta "Coupon regalo"; "Come si prenota" al posto di "Come
  funziona il regalo", col centralino.

Con `prenotazione` = `nessuna` quindi "Come funziona" non sparisce sulle Proroghe: mostra i tre passi della proroga.

**Da chiarire col cliente sulle Proroghe**: le varianti non dicono quale scegliere per Private SPA e Mega Bonus (le
condizioni del Mega Bonus indicano quella da € 30). Sul Massaggio la descrizione breve di oggi dice di prenotare "presso
la struttura", gli altri testi al centralino: nel mockup c'è il centralino.
