---
name: La Via delle Terme
description: Tre SPA, un marchio: dal mare della Liguria alle Alpi della Valle d'Aosta.
colors:
  blu-terme: "#0074A0"
  blu-profondo: "#004161"
  turchese-ligure: "#42ACB8"
  grigio-testo: "#424242"
  grigio-tenue: "#6B6B6B"
  fondo-grigio: "#F1F1F1"
  bianco: "#FFFFFF"
  rosso: "#C81E1E"
  rosso-testo: "#A51616"
  ambra: "#DC7800"
  ambra-testo: "#7A4100"
  verde: "#22A064"
  verde-testo: "#14663D"
typography:
  display:
    fontFamily: "Amiri, Georgia, serif"
    fontSize: "clamp(2.25rem, 1.5768rem + 2.7619vw, 4.0625rem)"
    fontWeight: 400
    lineHeight: 1.1
  lead:
    fontFamily: "Amiri, Georgia, serif"
    fontSize: "clamp(1.375rem, 1.2821rem + 0.381vw, 1.625rem)"
    fontWeight: 400
    lineHeight: 1.4
  headline:
    fontFamily: "Amiri, Georgia, serif"
    fontSize: "clamp(1.75rem, 1.5643rem + 0.7619vw, 2.25rem)"
    fontWeight: 400
    lineHeight: 1.3
  title:
    fontFamily: "Amiri, Georgia, serif"
    fontSize: "clamp(1.375rem, 1.2589rem + 0.4762vw, 1.6875rem)"
    fontWeight: 700
    lineHeight: 1.3
  subtitle:
    fontFamily: "Amiri, Georgia, serif"
    fontSize: "clamp(1.25rem, 1.1571rem + 0.381vw, 1.5rem)"
    fontWeight: 700
    lineHeight: 1.3
  body:
    fontFamily: "Muli, sans-serif"
    fontSize: "clamp(1rem, 0.9536rem + 0.1905vw, 1.125rem)"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Muli, sans-serif"
    fontSize: "clamp(0.875rem, 0.8286rem + 0.1905vw, 1rem)"
    fontWeight: 400
    lineHeight: 1.3
rounded:
  sm: "3px"
  md: "10px"
  lg: "12px"
components:
  button-primary:
    backgroundColor: "{colors.blu-terme}"
    textColor: "{colors.bianco}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "0.6875rem 1.6875rem 0.8125rem"
  button-primary-hover:
    backgroundColor: "{colors.bianco}"
    textColor: "{colors.blu-terme}"
  button-primary-focus:
    backgroundColor: "{colors.bianco}"
    textColor: "{colors.blu-terme}"
  button-on-band:
    backgroundColor: "{colors.bianco}"
    textColor: "{colors.turchese-ligure}"
    typography: "{typography.label}"
  input-field:
    backgroundColor: "{colors.fondo-grigio}"
    textColor: "{colors.grigio-testo}"
    rounded: "0px"
    padding: "16px"
  notice:
    rounded: "{rounded.md}"
  status-badge:
    rounded: "20px"
  card:
    backgroundColor: "{colors.bianco}"
    rounded: "0px"
---

# Design System: La Via delle Terme

## Overview

**Creative North Star: "Dal mare alla montagna"**

Il sito è un viaggio fra tre luoghi: le terme storiche di Genova Acquasanta, la SPA di Champoluc sotto il Monte Rosa,
il centro termale di Saint-Vincent. La stella polare è la frase che apre la home: ogni pagina deve far sentire la
distanza fra mare e montagna e insieme il fatto che è **un solo marchio**, con un biglietto che vale in più posti. Il
paesaggio fa il lavoro grosso: foto grandi, a tutta larghezza, con il titolo in serif bianco sopra.

L'atmosfera è **luminosa e rassicurante**. Luminosa: molto bianco, molta aria fra i blocchi, il blu e il turchese
dell'acqua come soli colori pieni. Rassicurante: si capisce sempre cosa si compra, dove vale e quanto costa, con un
solo pulsante d'azione per blocco, nello stesso blu ovunque. Il sito si rivolge a famiglie e coppie, non a un
pubblico di lusso: l'eleganza viene dal serif dei titoli, non da ornamenti.

La profondità va verso il **piatto** (deciso il 2026-12-11): le card di oggi hanno un alone d'ombra, il lavoro nuovo
separa i blocchi con il fondo grigio chiaro e le linee sottili, non con le ombre.

**Key Characteristics:**
- Titoli e paragrafi d'apertura in Amiri, un serif classico; tutto il resto in Muli.
- Foto di paesaggio e di acqua a tutta larghezza, con il titolo sopra.
- Fasce di colore a tutta larghezza: blu per i punti di forza, turchese per la chiusura prima del footer.
- Un solo colore d'azione, il Blu Terme, su pulsanti pieni in maiuscolo.
- Card con la foto in alto e il testo centrato.

## Colors

Una palette d'acqua: un blu profondo per l'azione, un turchese per il mare, il resto è bianco e grigio.

### Primary
- **Blu Terme** (#0074A0): il colore del marchio e l'unico colore d'azione. Pulsanti pieni, link, voce di menu
  attiva, pulsante PROMO, fascia dei punti di forza. Nel kit Elementor è sia il globale "Principale" sia "Blu"
  (`--e-global-color-57f91e2`); nel tema arriva come `--lvdt-button-bg`.
- **Blu Profondo** (#004161): il Blu Terme scurito, solo per l'anello del focus da tastiera
  (`--lvdt-focus-color`, `c.$focus-ring`). Non è un colore d'azione né di testo.

### Secondary
- **Turchese Ligure** (#42ACB8): il mare della Liguria accanto al blu della montagna. Solo come fondo della fascia di
  chiusura (fiere, associazione ADAVA) e del footer, con testo bianco.

### Neutral
- **Grigio Testo** (#424242): titoli e testo, il "Secondario" del kit; base delle tre linee del tema (vedi Shapes).
- **Grigio Tenue** (#6B6B6B): il globale "Testo" del kit, per il testo secondario.
- **Fondo Grigio** (#F1F1F1): fondo dei campi della checkout e dei riquadri di pagamento.
- **Bianco** (#FFFFFF): il fondo del sito e il testo sulle fasce colorate.

### Stati
Tre colori di stato, ciascuno in due versioni: piena per bordi, pallini e tinte; scura per il testo.
- **Rosso** (#C81E1E) e **Rosso Testo** (#A51616): errore, pagamento non riuscito o in attesa.
- **Ambra** (#DC7800) e **Ambra Testo** (#7A4100): avviso, azione richiesta al cliente.
- **Verde** (#22A064) e **Verde Testo** (#14663D): conferma, prenotazione confermata.

**The One Blue Rule.** Ogni azione principale è Blu Terme, e in un blocco ce n'è una sola. Il turchese non è mai un
colore d'azione, e nessun altro colore pieno entra nei pulsanti. Il Blu Profondo esiste solo come anello di focus.

**The Derived Tint Rule.** Le tinte di fondo degli stati si ricavano dal colore pieno con `tint()` di
`scss/_colors.scss`, a tre intensità: 0.06 per i riquadri dentro la pagina, 0.10 per i badge, 0.18 per i notice. Mai
una tripletta `rgba()` scritta a mano.

## Typography

**Display Font:** Amiri (con Georgia, serif). Un serif classico dalle terminazioni morbide: dà il tono storico e
calmo, da cartolina. Titoli H1–H4, paragrafi d'apertura in grande, link d'invito.
**Body Font:** Muli (sans-serif). Geometrico e leggero, leggibile a 16–18px: testo, prezzi, pulsanti, menu, form.

### Hierarchy
Dal 2026-12-15 la scala sta in `scss/_type.scss` (`--lvdt-text-*`) e il kit Elementor la legge. I valori crescono in
modo continuo da 390 a 1440px. I widget con uno stile a mano nell'editor tengono il loro finché non viene tolto.
- **Display** (Amiri 400, 36→65px, interlinea 1.1): H1, il titolo sulla foto di testata.
- **Headline** (Amiri 400, 28→36px, 1.3): H2, titoli di sezione ("Destinazioni").
- **Title** (Amiri 700, 22→27px, 1.3): H3, titoli di card e di blocco.
- **Subtitle** (Amiri 700, 20→24px, 1.3): H4.
- **Lead** (Amiri 400, 22→26px, 1.4): il globale "Testo Grande", per il paragrafo d'apertura, non per i titoli.
- **Body** (Muli 400, 16→18px, 1.5): testo corrente. Note a 14px.
- **Label** (Muli 400, 14→16px, 1.3, maiuscolo): pulsanti. Anche le voci del menu sono in Muli maiuscolo.

**The Serif Speaks Rule.** Amiri parla: titoli, aperture, inviti. Muli informa: testo, prezzi, pulsanti, menu,
campi. Mai Amiri in un pulsante o in un form; mai Muli per H1–H4.

## Layout

- Contenitore Elementor largo 1500px. Testata, fasce colorate e footer vanno a tutta larghezza.
- Breakpoint di Elementor, copiati in `scss/_breakpoints.scss`: mobile 767px, mobile-extra 992px, tablet 1024px,
  tablet-extra 1200px, laptop 1366px, widescreen 1800px (da lì in su). Il desktop parte da 1025px.
- Le pagine alternano: testata con foto e titolo; paragrafo d'apertura centrato e stretto; blocchi foto e testo
  con la foto alternata a destra e a sinistra; griglie di card a tre colonne (due nello shop); fasce colorate a tre
  colonne divise da una linea bianca verticale.
- Su mobile tutto va in una colonna; i titoli restano centrati.
- Molto spazio verticale fra le sezioni: è parte della luminosità.

## Elevation & Depth

Oggi le card stanno su un alone d'ombra uniforme; la direzione per il lavoro nuovo è **piatta**.

**Shadow Vocabulary**
- **Alone delle card** (`box-shadow: 0 0 10px rgba(0, 0, 0, 0.15)`): card destinazione e card prodotto di Elementor.
  È la sola ombra ricorrente (36 usi). Resta dove c'è finché quel blocco non viene rifatto.

**The Flat Forward Rule.** Un componente nuovo non ha ombra. Si separa dal fondo con il Fondo Grigio (#F1F1F1) o con
le linee del tema (`$line-soft` 0.10, `$line` 0.12, `$line-strong` 0.15 di Grigio Testo). Non si aggiunge l'alone
dove oggi non c'è.

## Shapes

- **Angoli vivi** per i widget Elementor: pulsanti, campi, card e immagini non hanno raggio.
- **Scala dei raggi del tema**, per il markup che il tema stampa (WooCommerce, checkout, account):
  - piccolo, 3px (`--lvdt-radius-sm`): controlli, cioè pulsanti, campi e il pulsante PROMO del menu. È l'unico
    scostamento dagli angoli vivi di Elementor.
  - medio, 10px (`--lvdt-radius-md`): messaggi e righe, cioè notice, righe di tabella, voci di elenco.
  - grande, 12px (`--lvdt-radius-lg`): contenitori, cioè riepilogo ordine, card dei dati ordine, metodi di
    pagamento, riquadro CTA.
- **Forme fuori scala**: pillola da 20px (badge di stato, chip dei dati di prenotazione, contatore dei codici), la
  pillola piena del selettore dei giorni nello shop (proposta in Figma) e il cerchio del pallino di stato.
- Bordi: 1px pieno nel colore del pulsante; bordo pieno dello stato sui notice, con 4px a sinistra.

**The Three Radii Rule.** Fuori da Elementor un angolo arrotondato è sempre una delle tre taglie del tema, scelta
per ruolo. Un valore scritto a mano (5px, 8px, 14px) è un errore.

## Components

### Pulsanti
Pieni, in maiuscolo, sicuri: il pulsante è sempre la cosa più chiara del blocco.
- **Primario**: fondo Blu Terme, testo bianco, Muli 14→16px maiuscolo, bordo 1px dello stesso blu, padding
  0.6875rem 1.6875rem 0.8125rem. Hover: si inverte, fondo bianco e testo e bordo blu.
- **Su fascia turchese**: fondo bianco, testo Turchese Ligure, più piccolo ("SCOPRI LE DATE").
- **Dentro un notice**: contorno nel colore del notice, fondo trasparente; hover pieno nel colore con testo bianco.
- **PROMO nel menu**: piccolo, pieno blu, raggio 3px, hover invertito.
- **Focus da tastiera** (link, pulsanti e campi): anello Blu Profondo di 2px staccato di 2px, con un alone bianco
  di 4px fra elemento e anello (`style.scss`, dal 2026-12-11). Si vede su tutti e tre i fondi: su bianco l'anello
  ha 10,9:1, sulla fascia blu l'alone 5,2:1, sulla fascia turchese l'anello 4,1:1. Sui pulsanti Elementor il
  focus prende anche i colori dell'hover, come vuole il kit.

### Link d'invito
Il segno più riconoscibile del sito: "> Prenota la tua giornata di benessere", in Amiri, con il ">" davanti. In blu
sottolineato sul bianco, in bianco sulla fascia blu. Classe `link-invito` sul widget Pulsante. Porta sempre al form di prenotazione.

### Card
- **Card destinazione** (home): foto in alto senza margini, titolo Amiri centrato, due o tre righe in Muli,
  pulsante primario "SCOPRI". Fondo bianco, alone d'ombra.
- **Card prodotto** (shop, pagine struttura): foto, nome in Muli, prezzo o fascia di prezzo, pulsante primario
  ("SCEGLI" per un prodotto con varianti, "AGGIUNGI AL CARRELLO" altrimenti).

### Fascia dei punti di forza
Fascia Blu Terme a tutta larghezza con tre colonne: titolo Amiri bianco, una riga di Muli bianco, colonne divise da
una linea verticale bianca sottile. Sotto, il link d'invito.

### Campi dei form
Fondo Fondo Grigio, nessun bordo, angoli vivi, padding 16px, Muli 1rem. Dentro il riquadro di pagamento (anch'esso
grigio) i campi carta Stripe sono bianchi. Testo a 16px fino al tablet, contro lo zoom di iOS.

### Notice WooCommerce
Fondo tinto al 18% del colore di stato, bordo pieno dello stesso colore con barra di 4px a sinistra, raggio 10px,
testo nel colore scuro dello stato.

### Badge di stato
Pillola da 20px, fondo tinto al 10%, bordo pieno del colore di stato, pallino tondo a sinistra: "Prenotazione
confermata" (verde), "Usa i codici per completare la prenotazione" (ambra), "In attesa di pagamento" (rosso).

### Navigazione
Desktop: link in Muli maiuscolo piccolo a sinistra (Chi siamo, Strutture, Contatti), logo al centro, a destra Shop,
Prenota, Disponibilità, PROMO, carrello e account. La voce attiva è blu. Mobile: carrello a sinistra, logo al centro,
hamburger a destra, menu a tutto schermo.

## Do's and Don'ts

### Do:
- **Do** usare Blu Terme (#0074A0) per ogni azione principale, una per blocco.
- **Do** mettere i titoli in Amiri e tutto il resto in Muli, con i pesi e le taglie della gerarchia sopra.
- **Do** aprire le pagine con una foto vera dei luoghi a tutta larghezza e il titolo bianco sopra.
- **Do** separare i blocchi nuovi con il Fondo Grigio (#F1F1F1) o le linee 0.10/0.12/0.15 di Grigio Testo.
- **Do** prendere i raggi dalla scala del tema (3, 10, 12px) e i colori di stato da `scss/_colors.scss`.
- **Do** lasciare che gli stili impostati nell'editor Elementor vincano sul CSS del tema: specificità minima, niente
  `!important`.
- **Do** tenere le informazioni pratiche piccole e discrete, sotto il prodotto.
- **Do** lasciare il colore del testo dei pulsanti Elementor al kit: un colore "Normale" impostato sul widget vince
  anche sul focus, e al focus il testo bianco finisce sul fondo bianco dell'hover.

### Don't:
- **Don't** usare il turchese (#42ACB8) per pulsanti o link: è il fondo della fascia di chiusura e, nello shop, il bordo
  e il badge della card "Il più completo".
- **Don't** aggiungere ombre a componenti nuovi né estendere l'alone `0 0 10px rgba(0,0,0,0.15)` oltre le card che lo
  hanno già.
- **Don't** usare Playfair Display o Open Sans sul sito: nel Figma sostituiscono Amiri e Muli, che sono i font veri.
- **Don't** introdurre un secondo colore d'azione o gradienti: il gradiente animato PowerPack (#F6AD1F, #F7496A,
  #565AD8) nei dati Elementor è un valore predefinito, non un colore del sito.
- **Don't** scrivere a mano raggi, `rgba()` o colori di stato in un modulo del tema.
- **Don't** far puntare un "Prenota" o il link d'invito a un coupon.
