# Prova su staging2 delle scritture vere verso TermeGest

Stato al 2026-12-18: **in attesa dei codici di prova** chiesti al gestore di TermeGest. Si fa prima di mandare in
produzione i commit `a23359f` (motivo di setPrenotazione nella nota ed email allo staff), `47b1ab4` (email dei codici
sotto soglia), `de256d9` (avvisi allo staff a biglietti@, mai da staging2) e il **sync in background** (Action
Scheduler, stesso giorno).

## Scopo

Vedere su TermeGest che, dopo un acquisto, i codici risultano **venduti** (setVenduto) e, per gli ingressi con
prenotazione, **prenotati** sulla fascia giusta (setPrenotazione).

I parametri delle chiamate sono gli stessi di prima. Cambiano **quando** partono e l'uso della risposta: dal sync in
background le chiamate non partono più nel pagamento ma da un'azione di Action Scheduler (gruppo `skianet-termegest`),
pochi secondi o minuti dopo. Quindi la prova verifica anche che su staging2 la coda parta davvero: le note di
riepilogo arrivano dopo la nota "Sync TermeGest in coda", non insieme al pagamento. Se tardano, aprire una pagina
dell'admin (fa partire la coda) o guardare Strumenti → Azioni pianificate, gruppo `skianet-termegest`.

## Perché staging2 così com'è non basta

1. Nel wp-config di staging2 c'è `define( 'SKIANET_TERMEGEST_SIMULATO', true );`. Con questa riga setVenduto e
   setPrenotazione non partono: sull'ordine resta solo la nota "TermeGest SIMULATO".
2. I codici di staging2 sono finti (`STAGING-…`, creati da `riallinea-staging2.sh`). TermeGest non li conosce.

Togliendo i due blocchi, staging2 scrive davvero su TermeGest con la chiave di produzione.

## Rischi

- **Codici veri.** Un codice venduto da staging2 risulta venduto su TermeGest. Se fosse un codice preso dal blocco
  della produzione, lì resterebbe libero: un cliente vero potrebbe riceverlo, e il suo setVenduto risponderebbe
  `AGGIORNATI: 0`. Per questo si usano **solo codici di prova dati da TermeGest**.
- **Posto vero.** La prenotazione occupa un posto nella fascia scelta. Conviene una fascia lontana e poco piena, e la
  prenotazione va annullata su TermeGest alla fine della prova.
- **Vendita registrata.** Su staging2 Stripe è in modalità test, ma TermeGest registra comunque prezzo e cliente.
  Questi dati vanno annullati o segnalati al gestore.
- **Email vere.** Su staging2 WP Mail SMTP spedisce davvero. Gli avvisi allo staff (scorta bassa, codici non
  registrati) da `de256d9` su staging2 non partono, salvo che nel wp-config ci sia `SKIANET_EMAIL_STAFF`: per vedere
  l'email del passo 5 aggiungere `define( 'SKIANET_EMAIL_STAFF', '<proprio indirizzo>' );` e toglierlo alla fine. Senza,
  l'avviso resta nel log `skianet-staff`.

## Da chiedere al gestore di TermeGest

- Qualche codice di prova per una categoria con prenotazione (es. p2, mezza giornata Lun–Dom) e per un coupon senza
  prenotazione.
- Come annullare dopo la prova le vendite (setVenduto) e le prenotazioni (setPrenotazione) fatte.

## Passi

1. Su staging2:
   - togliere dal wp-config la riga `define( 'SKIANET_TERMEGEST_SIMULATO', true );`;
   - caricare in WooCommerce License Delivery i codici di prova sul prodotto giusto (la **variazione**, se è una
     variazione: p2 è la 229, p1 la 225, p3 la 224, p4 la 230).
2. Ordine 1, ingresso con prenotazione: dal form di prenotazione, pagando con la carta di prova Stripe `4242 4242 4242
   4242`. Nelle note dell'ordine ci devono essere:
   - "TermeGest setVenduto: n/n codici sincronizzati per …";
   - "TermeGest setPrenotazione: n/n prenotazioni create per …";
   - nessuna nota "ATTENZIONE" né "TermeGest SIMULATO".
3. Ordine 2, coupon senza prenotazione. Nelle note deve esserci "TermeGest: n/n codici sincronizzati per …".
4. Su TermeGest: i codici risultano venduti, con prezzo e cliente, e quelli dell'ordine 1 sono prenotati su data e
   fascia giuste.
5. Facoltativo, per provare l'email di errore: un ordine con un codice `STAGING-…`. TermeGest rifiuta il setVenduto
   (`AGGIORNATI: 0`) senza cambiare niente da lui. Arrivano la nota "ATTENZIONE … NON sincronizzati" (o "Errori sync"
   sulla riga con prenotazione) e una sola email allo staff, "codici non registrati" o "prenotazione non registrata su
   TermeGest", con "setVenduto rifiutato". In questo caso setPrenotazione non parte, e "Reinvia a TermeGest" dalle
   azioni dell'ordine lo rimanda (riceverà di nuovo 0).
6. Alla fine:
   - rimettere `SKIANET_TERMEGEST_SIMULATO` nel wp-config (lo riscrive anche `riallinea-staging2.sh`, ma fino ad
     allora staging2 scriverebbe su TermeGest a ogni ordine);
   - annullare su TermeGest vendite e prenotazioni di prova;
   - togliere `SKIANET_EMAIL_STAFF` se è stata aggiunta.

Poi la produzione: GitHub → Actions → "Deploy in produzione", prima con "Solo prova", poi l'invio vero.
