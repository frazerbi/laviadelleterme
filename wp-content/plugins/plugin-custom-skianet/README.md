# Custom Skianet Plugin

Plugin di La Via delle Terme per TermeGest: prenotazioni, assegnazione dei codici, sync `setVenduto` /
`setPrenotazione`, email di conferma e coupon PDF. La documentazione completa e' in `CLAUDE.md`, alla radice del repo.

## Requisiti

- **PHP 8.2 o superiore** con `ext-soap`.
- **Stati ordine `booked` e `not-booked`**, registrati dal plugin Custom Order Status (non e' in questo repo). Contano
  come pagati grazie a `Booking_Order_Status::add_paid_statuses()`; in WooCommerce → Analytics → Impostazioni vanno
  inclusi nei report a mano.
- **WC License Delivery**, con consegna dei codici su `processing`. Ogni prodotto in vendita deve avere un blocco di
  codici libero, altrimenti il carrello si ferma con un avviso.

## `vendor/`

Non e' in git: lo costruiscono i due deploy (staging2 e produzione) da `composer.lock`, senza i pacchetti di sviluppo,
e lo caricano col plugin. Prima di caricarlo `.github/verifica-vendor.php` controlla che tutte le classi di `src/` e
`config/` si carichino, e se no ferma il deploy. Non va piu' caricato a mano.

Per aggiornare le dipendenze: `composer update --no-scripts`, commit di `composer.lock`, push (staging2), poi il
bottone per la produzione.

## Configurazione

Marchio, email admin, testi e colori dell'email e del PDF coupon e chiave TermeGest di `setVenduto` sono in
`includes/site-config.php` (`skianet_site()`). Nel `wp-config.php` servono solo `WP_ENVIRONMENT_TYPE` e, dove le
scritture su TermeGest devono essere finte (staging2), `SKIANET_TERMEGEST_SIMULATO`.

Log: WooCommerce → Stato → Log, sorgenti `skianet-codici`, `termegest-setvenduto`, `termegest-simulato`.
