# Pagina shop — proposta di layout (bozza, 2026-11-11)

Mockup della nuova `/shop/`, non implementato. Esclusa dal deploy (`--exclude=design/` in `deploy.yml`).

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
   4 ore Festività Natalizie, € 65, e **124174** Serale da 3 ore Festività Natalizie, € 45. Da decidere se
   l'opzione si vede tutto l'anno o solo nel periodo di vendita.
3. Fascia blu "Sai già quando venire? Prenota direttamente" → `/prenota/` (form di prenotazione, 4 passi).
4. SPA private & massaggi.
5. Pacchetti e buoni valore (Hotel + ingresso, Mega Bonus).
6. "Hai già un coupon?": prenota su TermeGest + acquista una proroga.

## Punti aperti

- **Gold Ticket vs mezza giornata**: stesso prezzo (49/59), il Gold aggiunge Tamaro e ha solo un'esclusione
  natalizia più lunga (21 dic–11 gen invece di 24 dic–6 gen). Così la mezza giornata semplice non ha quasi motivo
  di esistere: va deciso se resta, sparisce o cambia prezzo.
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
Restano come nella bozza (decisioni aperte): Gold per ultimo, opzione natalizia sempre visibile, nome "Gold Ticket".
Componenti nuovi nella sezione `Regala` di Componenti: `Card ingresso` (Evidenza = Nessuna/Oro/Completo/Natale),
`Selettore giorni`, `Card esperienza` (Layout = Verticale/Orizzontale). Font del Figma (Playfair/Open Sans), non
Amiri/Mulish della bozza. Oro, rosso Natale e gli azzurri della fascia sono ancora valori fissi, non variabili.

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
