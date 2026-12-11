# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Due pubblici **alla pari** (confermato il 2026-12-11): il sito deve funzionare ugualmente bene per entrambi, senza
privilegiarne uno.

- **Chi prenota per sé.** Vuole una giornata alle terme in una data precisa. Sceglie struttura, data, tipo di
  ingresso, fascia oraria e numero di persone (uomini + donne, massimo 10 in tutto), paga e riceve la conferma.
  Il form di prenotazione è `/prenota/prenota-e-acquista/`.
- **Chi compra un regalo.** Compra un coupon senza data dallo shop ("Regala un coupon", `/shop/`). Riceve via email
  i codici e un PDF; chi lo riceve prenota poi da sé su `termegest.it/prenota.aspx`.

Pubblici secondari, dal codice:
- chi ha **già un coupon o un Gold Ticket** e cerca dove prenotarlo;
- lo **staff** del cliente, che controlla le scorte dei codici (`controllo-codici`) e gestisce gli ordini;
- il **cliente stesso**, che modifica le pagine in Elementor.

Non ancora noti: fasce d'età, quota di visite da mobile, provenienza geografica dei visitatori.

## Product Purpose

Vendere online gli ingressi alle SPA della rete La Via delle Terme, sia **prenotati** (data e fascia oraria) sia
**come coupon regalo**, insieme a Private SPA, massaggi e pacchetti (hotel + ingresso, Mega Bonus).

Successo: chi arriva sul sito capisce subito quale delle due strade fa per lui e la completa fino al pagamento senza
finire sul percorso sbagliato. Oggi alcuni CTA "Prenota" della home e delle pagine struttura portano ai coupon
invece che al form: è il difetto da evitare.

## Positioning

Tre cose, confermate il 2026-12-11:
1. **Una rete di tre SPA con un solo marchio**: Terme di Genova, Monterosa SPA e Terme di Saint-Vincent. Con il Gold
   Ticket vale anche Splash & Spa Tamaro, in Svizzera. Un biglietto vale in più posti.
2. **Prenoti e paghi online**, con la disponibilità reale per fascia oraria (presa da TermeGest) e la conferma
   subito, senza telefonate.
3. **Il regalo è pronto subito**: i codici e il PDF del coupon arrivano via email appena pagato.

## Operating Context

- Il sito è in italiano.
- WordPress + WooCommerce, pagine costruite con Elementor Pro su un child theme di Hello Elementor. Il cliente
  modifica i contenuti da Elementor.
- Pagamenti: Stripe (carta, Apple Pay, Google Pay) e Satispay.
- TermeGest è il gestionale esterno delle prenotazioni: dà la disponibilità e riceve vendite e prenotazioni.
  Alcune pagine stanno su `termegest.it` e non si possono progettare: "Disponibilità" e la prenotazione di un
  coupon.
- Il lavoro di design passa da una copia del file Figma "La Via Delle Terme" (`FlyQDNT8ssNCelec1vBdvk`), che ha già
  mockup per percorso e un design system. Le proposte vanno fatte approvare al cliente.

## Capabilities and Constraints

- **Catalogo ingressi**: mezza giornata, giornata intera, serale, Gold Ticket (Weekday e All-Week, solo come coupon),
  biglietti delle festività natalizie. Mezza giornata e giornata intera sono variazioni dello stesso prodotto.
- **Periodo natalizio** dal 24 dicembre al 6 gennaio: valgono solo i biglietti natalizi; il 25 le SPA sono chiuse.
- **Calendario**: mese corrente e mese successivo (a novembre arriva fino al 6 gennaio). Le date senza
  disponibilità sono spente.
- **Prenotazione**: massimo 10 ingressi in tutto. Al checkout è obbligatoria la dichiarazione sanitaria se il
  carrello contiene una prenotazione.
- **Elementor deve poter vincere**: il CSS del tema è un default, senza `!important`, che il cliente può
  sovrascrivere dall'editor. Il design dev'essere realizzabile e modificabile in Elementor; codice solo dove
  Elementor non arriva.
- **Nomi**: "struttura" (una delle SPA), "ingresso" (il biglietto), "coupon" (biglietto senza data),
  "prenotazione" (biglietto con data e fascia), "fascia oraria".
- **Decisioni aperte**:
  - La nuova pagina `/prenota/` (card struttura → form già al passo 2, stepper) è adottata in Figma ma non ancora
    sul sito.
  - Il nuovo layout dello shop e della pagina prodotto coupon è in corso: vedi `design/shop/README.md`.

## Brand Commitments

- Nome: **La Via delle Terme**. Il sito dà del **tu** ("Prenota la tua giornata di benessere").
- Esiste già un'identità visiva, nel codice del tema (`wp-content/themes/hello-theme-child-master/scss/`) e nelle
  variabili del Figma, tenute allineate a mano. Il lavoro di design la **estende**, non la sostituisce, salvo un
  rifacimento chiesto esplicitamente.
- Informazioni pratiche e secondarie piccole e discrete: il cliente ha bocciato un riquadro "come funziona" troppo
  in evidenza.

## Evidence on Hand

- Foto vere delle tre strutture: nelle pagine del sito e caricate nel Figma.
- Prezzi, prodotti e varianti veri in WooCommerce. Orari, tariffe e testi veri nelle pagine struttura
  (`/terme-di-genova/`, `/monterosa-spa/`, `/terme-di-saint-vincent/`). Cambiano: vanno letti dal sito, non
  ricopiati a memoria.
- Proposte di shop e pagina prodotto: `design/shop/`.
- **Non ci sono** recensioni, testimonianze, numeri di clienti o premi raccolti: non inventarli.

## Product Principles

1. **Due porte, stesso peso.** Prenotare e regalare sono percorsi pari. Ogni pagina deve far capire su quale si è e
   portare al passo giusto. Un "Prenota" porta al form, mai a un coupon.
2. **La rete è il prodotto.** Dev'essere sempre chiaro in quali strutture vale un biglietto.
3. **Le differenze si leggono prima di pagare.** Durata, cosa include, giorni validi e periodi esclusi stanno
   accanto al prezzo, non sepolti nelle condizioni.
4. **Costruibile in Elementor.** Una proposta che il cliente non può mantenere dall'editor non è finita.
5. **Il pratico c'è ma non domina.** Le informazioni di servizio sono presenti e trovabili, senza prendere il posto
   del prodotto.

## Accessibility & Inclusion

- Obiettivo WCAG 2.1 AA: testo ad almeno 4.5:1 sul suo sfondo, bordi e elementi non testuali ad almeno 3:1. Il tema
  ha già allineato a questo notice e badge.
- Campi dei form a 16px fino al breakpoint tablet, per evitare lo zoom di iOS.
- Breakpoint di Elementor: mobile 767, tablet 1024.
