# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a WordPress site ("La Via delle Terme") for a thermal spa booking platform. The codebase consists of one active custom plugin and a child theme, integrating with WooCommerce and an external booking system called TermeGest.

## Build Commands

### plugin-custom-skianet (main plugin)

```bash
cd wp-content/plugins/plugin-custom-skianet

# Install PHP dependencies
composer install

# Install JS dependencies
npm install

# Build JS/CSS assets (CSS -> prefixed/minified CSS, JS -> bundled/minified IIFE)
npm run build

# Watch for changes during development
npm run watch

# After composer update, runs pint (code style) and rector (refactoring) automatically
composer update
```

### Code Quality (plugin-custom-skianet only)

```bash
cd wp-content/plugins/plugin-custom-skianet

# PHP code style (Laravel Pint)
./vendor/bin/pint

# PHP refactoring (Rector)
./vendor/bin/rector process --clear-cache --no-diffs
```

No test framework is configured in this repo.

## Architecture

### Main Plugin: plugin-custom-skianet

Handles the full booking lifecycle:
- SOAP API communication with TermeGest (external booking management system)
- Availability checking via WP cron (daily) — results stored as JSON files in `assets/data/`
- Cart/checkout integration with WooCommerce, using PHP sessions to carry booking metadata
- License code assignment after payment (via WooCommerce License Delivery plugin)
- Email notifications for booked and non-booked products
- Custom WooCommerce order statuses

All classes follow the singleton pattern with `get_instance()` and are initialized in `plugins_loaded` hook:

| Class | File | Responsibility |
|---|---|---|
| `TermeGest_API` | `includes/class-termegest-api.php` | SOAP client wrapper for TermeGest GetReserv + SetInfo APIs |
| `Booking_Handler` | `includes/class-booking-handler.php` | Core booking flow orchestration |
| `Booking_Cart_Handler` | `includes/class-booking-cart-handler.php` | Stores booking metadata in WooCommerce cart/order items |
| `Booking_Code_Assignment` | `includes/class-booking-code-assignment.php` | Assigns license codes on `woocommerce_payment_complete` |
| `Booking_Codes_Stock_Alert` | `includes/class-booking-codes-stock-alert.php` | Daily email to the admin when free codes fall below threshold or run out |
| `Booking_Termegest_Sync` | `includes/class-booking-termegest-sync.php` | Syncs orders to TermeGest via `setVenduto` + `setPrenotazione`, in the background (Action Scheduler), with per-code state, retries and "Reinvia a TermeGest" |
| `Booking_Email_Notification` | `includes/class-booking-email-notification.php` | Sends booking confirmation emails on `woocommerce_payment_complete` |
| `Booking_Nonbooking_Email` | `includes/class-booking-nonbooking-email.php` | Sends coupon emails for non-booking products |
| `Booking_Order_Status` | `includes/class-booking-order-status.php` | Custom WooCommerce order status management |
| `Booking_Redirect` | `includes/class-booking-redirect.php` | Post-purchase redirect logic |
| `Booking_Checkout_Fields` | `includes/class-booking-checkout-fields.php` | Custom fields at checkout |
| `Booking_Only_Handler` | `includes/class-booking-only-handler.php` | Handler for booking-only products |
| `Availability_Checker` | `includes/class-availability-checker.php` | Daily cron to check availability via TermeGest |
| `Termegest_Encryption` | `includes/class-termegest-encryption.php` | AES-256-CBC encryption for TermeGest location params |

### SOAP API Integration (TermeGest)

Requires PHP `ext-soap`. The plugin communicates with two SOAP endpoints: 
- `https://www.termegest.it/getReserv.asmx` — get availability and reservations
- `https://www.termegest.it/setinfo.asmx` — set sold items and bookings

PHP classes generated for the SOAP clients live in `src/TermeGestGetReserv/` and `src/TermeGestSetInfo/`. Config types are in `config/`. Autoloaded via Composer PSR-4.

SOAP responses wrap XML inside a schema envelope — the `AnyXML` utility class extracts and converts them to `stdClass` objects. All SOAP calls are wrapped in try-catch.

Helper functions wrapping the API class are in `includes/termegest-api-functions.php`.

**Location slug → TermeGest name mapping** (encrypted before SOAP calls):
- `terme-genova` → `Genova`
- `monterosa-spa` → `Monterosa`
- `terme-saint-vincent` → `Saint Vincent`

**`setVenduto` does not take a category — don't go looking for the mapping.** The WSDL-generated
`TermeGestSetInfo\Type\SetVenduto` has exactly five fields (`codice`, `prezzo`, `nome`, `email`, `security`), and the
string "categoria" appears nowhere in the whole `setinfo.asmx` client. The category lives only in `getReserv.asmx`
(`getDisponibilita`, `getDisponibilitaById`, `setPrenotazione`) because that is where a seat in a specific time slot is
taken and the contingent has to be chosen; it is also what feeds `$allInclusive` (the `p3`/`p4` check in
`Booking_TermeGest_Sync::send_prenotazione()`). For `setVenduto` the category is **implicit in the code itself** —
TermeGest issues code blocks per category, so sending them the code is enough for them to know which one it is. The
practical consequence: the category matters when *loading* a code block into WC License Delivery against the right
product, not in any PHP that talks to `setinfo.asmx`.

### Booking Session & Cart Flow

Booking metadata is stored in `$_SESSION['termegest_booking']` (standard PHP session) during the booking form interaction. On cart add, the session data is attached to the cart item via `woocommerce_add_cart_item_data` and restored via `woocommerce_get_cart_item_from_session`. At checkout, booking fields are written to WooCommerce order item meta (`_booking_id`, `_booking_location`, `_booking_date`, `_booking_fascia_id`, `_booking_ticket_type`, `_booking_num_male`, `_booking_num_female`, `_health_certificate`).

### Health declaration and express payments

`Booking_Checkout_Fields` requires the health declaration checkbox when the cart has a booking. Wallet buttons (Apple
Pay / Google Pay) skip the checkout form, so the box can't reach `$_POST`: the inline JS saves the choice in the WC
session over AJAX, and blocks the express buttons (overlay + `pointer-events: none`) until that save is **confirmed** —
not on the click, or a fast tap beat the request. The server side has a safety net,
`validate_order_health_certificate()`, which puts any booking order without `_health_certificate_accepted` on `on-hold`.

**`expressSelectors` must match the gateway's current markup.** Stripe 10.x prints `#wc-stripe-express-checkout-element`;
until 2026-11-11 the list held only older ids (`#wc-stripe-payment-request-wrapper`, `#wc-stripe-express-checkout-wrapper`,
…) that no longer exist, so the wallets were never blocked and an unchecked Apple Pay order went silently to `on-hold`
— the "ordine in sospeso" reported in August. After a Stripe update, check that the id is still the same.

### Payment Flow

On `woocommerce_payment_complete` (priority order):
1. `Booking_Code_Assignment` (priority 10) — assigns license codes, then **queues** the TermeGest sync
   (`Booking_TermeGest_Sync::queue_order()`); nothing is sent to TermeGest inside the payment request
2. `Booking_Email_Notification` (priority 20) — sends confirmation email (booking details + coupon codes)
3. `Booking_Nonbooking_Email` — sends coupon email for non-booking products in mixed orders

Then, in the background, `Booking_Termegest_Sync` sends `setVenduto` (all items) and `setPrenotazione` (booking items)
— see "TermeGest sync in the background" below.

### TermeGest sync in the background (since 2026-12-18)

**Why.** Until then the sync ran inside `woocommerce_payment_complete`, i.e. in the customer's checkout request, at
~1.7 s per code (twice that with a booking). On pro.laviadelleterme.it order 117832 (30/11/2026, two lines of 20 codes)
outlived SiteGround's request limit: the process was killed after 22 codes with nothing in the PHP log, 18 codes never
reached TermeGest, and the email with the codes — which runs after the sync on the same hook — died with it. PHP's
`max_execution_time` doesn't fire there: on Linux it counts CPU time, not the wait on SOAP calls.

**How.**
- `queue_order()` enqueues one Action Scheduler action **per order** (`skianet_termegest_sync_order`, args
  `[order_id]`, group `skianet-termegest`, `unique`). One per order, not per line: two actions on the same order could
  run together and overwrite each other's notes and meta. A per-order lock (a `skianet_tg_lock_<id>` row in
  `wp_options`, taken with `INSERT IGNORE` — `add_option()` is not atomic under an object cache) keeps runs apart.
- Each run works for at most **15 s** (`TIME_BUDGET`), then queues itself again. The Action Scheduler runner launched
  by WP-Cron is itself a web request with the same SiteGround limit, and it only checks its own 30 s limit *between*
  actions.
- **Per-code state** in the line item meta `_skianet_termegest_sync`: for each code `v` (setVenduto) and, on booking
  lines, `p` (setPrenotazione), each with `stato` (`in attesa`, `in invio`, `confermato`, `rifiutato`, `errore`,
  `tentativi esauriti`, `da verificare`), `tentativi`, `msg`, `data`, and if needed `prossimo` / `incerto`. It is written
  **before** each call (`in invio`) and after it, so a resumed run sends only what's missing. The code order is that of
  `get_item_license_codes()`, which also decides who counts as male in setPrenotazione.
- **What is retried.** Only calls that got no answer: waits of 5 min, 15 min, 1 h, 4 h (`RETRY_DELAYS`), 5 attempts in
  all, then `tentativi esauriti`. A TermeGest refusal (`AGGIORNATI: 0`, an unrecognised answer, setPrenotazione `false`)
  is `rifiutato` and not retried: it would answer the same. `TermeGest_API` now returns `answered` (TermeGest replied)
  and `rows` (the `AGGIORNATI` number) next to `status`/`message`, and `is_pre_send_error()` recognises the errors that
  stop a call before it leaves ("Could not connect to host" — the SOAP calls use PHP's own HTTP via ExtSoapEngine, not
  cURL — plus cURL 5/6/7).
- **setPrenotazione takes a real seat, so it is never repeated on its own when the outcome is uncertain.** It starts
  only after a confirmed setVenduto. No answer (timeout), or `in invio` found at the start of a run (the previous run
  died during the call) → `da verificare`, for a person to check on TermeGest. It is retried only after a pre-send error.
  A setVenduto left uncertain is resent; if TermeGest then answers 0 it was almost certainly sold by the earlier attempt
  → `da verificare` too, and its setPrenotazione doesn't start.
- **Killed runs.** Action Scheduler marks an action still `in-progress` after 5 minutes as failed
  (`action_scheduler_failed_action`; also `…_failed_execution` and `…_unexpected_shutdown`). `on_action_failed()`
  requeues it in a minute, up to 5 times in a row, then a note, a log entry and an email to the staff.
- **Notes.** "Sync TermeGest in coda" at payment; per line, once it has nothing pending, the same summary notes as
  before ("TermeGest: n/n codici sincronizzati…", "TermeGest setVenduto/setPrenotazione: …", "ATTENZIONE: …"), now
  also with "n da verificare su TermeGest"; "Sync TermeGest interrotto, ripresa n/5" on a resume.
- **Staff email**: one per sync round, when the whole order has nothing pending (order meta
  `_skianet_termegest_segnalato`), listing every code left uncovered, booking and non-booking lines alike, with its
  state. It replaced the per-run `$booking_failures` collection of `a23359f`, which would have sent one email per chunk.
- **"Reinvia a TermeGest"** in the order actions puts back in the queue only what isn't confirmed: `rifiutato`,
  `errore` and `tentativi esauriti` calls go back to `in attesa`; `da verificare` stays out (it may have arrived). Lines
  with no state — orders synced before 2026-12-18, or left without codes — are sent in full: on an old order TermeGest
  answers 0 to codes already sold and setPrenotazione only follows a 1, so no duplicates. On pro it will be the way to
  recover order 117832.
- **Customer data** come from `$order->get_user()` (`user_login`/`user_email`, as when the sync ran in the logged-in
  customer's checkout), else billing name and email: in the background there is no current user.
- Orders `cancelled`/`refunded`/trashed by the time the run starts are not synced (note on the order).
- **Simulation** is unchanged (`TermeGest_API::is_simulated()`). In simulation only, the filter
  `skianet_termegest_simulated_result` can turn the fake outcome into an error or a slow answer, to test this flow in
  DDEV from a throwaway mu-plugin; run the queue with `ddev wp action-scheduler run --group=skianet-termegest`.
- **When the queue runs.** Action Scheduler's immediate async runner only fires on admin requests; otherwise it runs
  from WP-Cron, i.e. on the next uncached visit — usually seconds to a few minutes. A real server cron every minute
  (`wp cron event run --due-now`, from the CLI, so outside SiteGround's web limit) is recommended on every site.

### Custom Order Statuses (`booked` / `not-booked`)

These two statuses are **registered by the "Custom Order Status" plugin, which is not in this repo** —
it lives only on the server. Searching here for a `register_post_status` / `wc_order_statuses` call
that creates them finds nothing; that is expected, not a missing piece.
`Booking_Order_Status::move_to_booked_status()` only ever *moves* orders into them.

Because they are registered outside WooCommerce's own set, WooCommerce's paid list
(`wc_get_is_paid_statuses()`) is just `processing` and `completed`. **Since 2026-11-12
`Booking_Order_Status::add_paid_statuses()` adds both to it** via `woocommerce_order_is_paid_statuses`, so
`$order->is_paid()` is true for them. The trigger was GA4 `purchase`: WooCommerce Google Analytics Pro sends it on
`woocommerce_payment_complete` only if `is_paid()`, and by then the processing → completed → booked/not-booked chain
(which runs inside the `save()` of `payment_complete()`) has already moved the order, so no purchase was ever sent. The theme's checks predate the filter and stay as they are:
`laviadelleterme_order_is_confirmed()` names all four statuses, and `features/satispay/satispay.php` tests
`$order->get_date_paid()` instead. WooCommerce **Analytics** keeps its own status list (Analytics → Settings),
independent of this filter.

### Not-booked-only products (no booking form)

Some products are sold **only** as not-booked: the customer buys a code and books it later on
`termegest.it/prenota.aspx`. The two Gold Tickets added on 2026-08-31 are the current examples —
**120150 "Gold Ticket: Weekday (Lun-Ven)", TermeGest category GB**, and **120140 "Gold Ticket: All-Week",
category GA**.

**Adding one is configuration, not code.** The whole chain is product-agnostic: `Booking_Code_Assignment` hands the
entire order to WC License Delivery; `Booking_TermeGest_Sync::sync_order_to_termegest()` iterates *all* line items and
routes anything without `_booking_id` to `sync_nonbooking_item()` (only `setVenduto`, price = line total ÷ quantity);
`Booking_Order_Status` sees no `_booking_id` and lands the order on `not-booked`; `Booking_Nonbooking_Email` builds a
coupon PDF per non-booking item. What is actually required:

1. **WC License Delivery**: the product flagged as a licence product, with a free code block (`order_id = 0`) loaded
   against its id — the **variation** id if it is a variation, since `get_item_license_codes()` looks up
   `variation_id ?: product_id`. The block must be the one TermeGest issued for that category, or `setVenduto` is sent
   and rejected.
2. **ACF `condizioni_vendita_pdf`** on the product. It feeds only the coupon PDF, not the sync — leaving it empty sends
   TermeGest everything correctly and mails the customer a coupon with the bare codes. (An ACF `come_prenotarsi` may
   still exist on products: the plugin used to read it and never use it, and no longer reads it at all.)
3. **`controllo-codici`**: add the id to the full-price or promo map, or the stock is invisible to staff.

**What must *not* be touched**: the category stays out of `$allowed` in `Booking_Handler::validate_category()` and out
of `Booking_Redirect`'s map, and the product page must not carry the `[booking_form]` shortcode. Leaving them out
is what makes "not-booked only" structural — with no route into the booking form, the item can never acquire a
`_booking_id` (and `Booking_Cart_Handler::add_booking_data_to_cart()` drops a stale session booking whose product id
doesn't match the item being added).

**Health declaration**: the checkout checkbox is gated on `cart_has_booking()`, so a cart of only these products never
shows it. Deliberate for now — the customer signs on TermeGest when booking — but it is the one gap to revisit if the
declaration must be collected at purchase.

**Empty code stock is reported, not silent.** `sync_nonbooking_item()` used to `return` with no trace when the item had
no codes, so a product that ran out of stock was simply never sent to `setVenduto` and nothing said so; it now adds the
same order note as the booking branch. Reading a test order's notes is the check: "TermeGest: n/n codici sincronizzati
per …" is success, "ATTENZIONE: n/n codici NON sincronizzati" carries TermeGest's own error (usually a wrong or
unrecognised code block), and "ERRORE: Nessun codice per … - setVenduto non inviato" means WC License Delivery gave the
item nothing.

**"Sincronizzati" means TermeGest answered `AGGIORNATI: 1` (since 2026-12-14).** `SetVendutoResult` is a free
string, and neither `setinfo.asmx` nor its WSDL documents it. TermeGest's developers gave the format on 2026-12-14
(server side it is a `String.Format`): `codice: … - prezzo: … - nome: … (email) - AGGIORNATI: <n>`, where `n` is the
number of rows the UPDATE marked as sold. **Only 1 is success.** 0 means the code was not found or was already sold
(so a code sent twice comes back 0), and more than 1 is an error too. `TermeGest_API::parse_venduto_result()` applies
this. An answer without `AGGIORNATI: <n>` also counts as a failure. Until then `set_venduto()` returned `status =>
true` for any answer without a SOAP fault, so a refusal would have been counted as sold, and on a booking line
`setPrenotazione` would have gone out anyway. Now a failed code lands in "ATTENZIONE … NON sincronizzati" / "Errori sync"
with the reason and TermeGest's own answer, and its `setPrenotazione` is not sent. The 2026-12-10 diagnostic (the
" - risposta TermeGest: …" tail on the success notes and the `termegest-setvenduto` log) was removed with it: 57
production answers had all been `AGGIORNATI: 1`. `call_with_retry()` retries only errors that stop the call before it leaves (`TermeGest_API::is_pre_send_error()`:
"Could not connect to host", cURL 5/6/7), so a retry can't produce a false "already sold" 0. Until 2026-12-18 it
matched only the cURL messages, which PHP's own SOAP HTTP never prints, so in practice it never retried.

**A booking that doesn't reach TermeGest is reported (since 2026-12-18).** An order on 2026-12-05 had setVenduto 4/4
and setPrenotazione 0/4, and still went to `booked` with the confirmation email to the customer: `Booking_Order_Status`
and `Booking_Email_Notification` look only at `_booking_id`. The reason was lost, because `send_prenotazione()` reduced
TermeGest's `ErrMsg` to true/false. Now the message goes into the "ATTENZIONE: Errori sync…" note
(` - TermeGest setPrenotazione: …`), and the staff gets **one email per order** (`skianet_mail_staff()`, see
"Configurazione del sito"; log source `skianet-termegest`) listing every code left uncovered, with date, slot, fascia,
category and the customer's contacts. It covers setPrenotazione refused, setVenduto refused (so setPrenotazione never
went out), and the location that can't be encrypted (until then nothing was sent and no note was written). The order
status and the customer email are unchanged. The email tells staff to check on TermeGest before fixing by hand: after
a timeout the call may have gone through anyway, and a second booking would take another seat. Since the background
sync (above) the list comes from the per-code state and also covers non-booking lines (`report_failures()`).

### Out-of-stock codes must not crash the checkout

WC License Delivery 2.1 assigns codes from its own `woocommerce_order_status_{wc_ld_delivery_order_status}` hook
(`processing` here), which fires *inside* `WC_Order::payment_complete()`. When a product has no free code
(`license_status = '0'`), `assign_license_to_item()` calls `count()` on an array its empty `foreach` never created —
a `TypeError` on PHP 8. It escapes up to the checkout. The customer has already paid but sees WooCommerce's generic
"Si è verificato un errore durante l'elaborazione dell'ordine…", and probably pays again. The order is left with no
codes and no TermeGest sync. `Booking_Order_Status` has already moved it to a green `booked`/`not-booked`, so in the
admin it looks fine. This was reproduced on staging2 on 2026-11-11, with codes left at `order_id = 0` but
`license_status = 1`.

**First line: no order without codes.** `Booking_Code_Assignment::check_cart_codes_stock()` runs on
`woocommerce_check_cart_items`. It sums the quantity per code product across cart lines, since two lines of the same
ticket draw from one block, and adds an error notice when the free codes (the same `license_status = '0'` query WC_LD
uses) are fewer. That hook runs on the cart page, the checkout page, inside `WC_Checkout::validate_checkout()` before
`create_order()`, and in the Store API that Stripe's express buttons use. So the customer is stopped before paying and
no order exists.

**Second line, for the race on the last code:** `Booking_Code_Assignment` **replaces WC_LD's hook on `init`**: WC_LD registers it on `plugins_loaded`, after this
plugin. The replacement, `assign_codes_safely()`, runs the same item loop with a free-code count first and a
`catch (\Throwable)` around each item. A short item is skipped and reported once per order, with an order note
("ERRORE: codici esauriti…"), a `skianet-codici` log entry and an email to the staff (`skianet_mail_staff()`). The rest of the order — other
items, the TermeGest sync, the emails — goes on. The `woocommerce_payment_complete` path uses the same loop. If WC_LD
changes and the callback isn't found, its original stays in place and only the payment path is protected. Watch the
stock in `controllo-codici` all the same: a skipped item still needs codes loaded and assigned by hand.

**Low-stock email (since 2026-12-18).** `Booking_Codes_Stock_Alert` emails the staff (`skianet_mail_staff()`) when a product's free codes
fall below its threshold: **300 for the main tickets** (the code products of categories p1–p4, read from
`Booking_Redirect::get_code_product_id()`, so there is no second copy of the map), **100 for every other** code
product. It checks only products that were just sold (end of `assign_license_codes()`) or that blocked a customer in
the cart with **0** free codes (`check_cart_codes_stock()`), never the whole catalogue: many published code products
are no longer sold and would sit at 0 forever. **At most one email a day.** Flagged products pile up in the option
`skianet_codici_scorta_in_attesa`; if today's email (`skianet_codici_scorta_ultimo_invio`, site date) has already gone,
an Action Scheduler job (`skianet_codici_scorta_invia`, group `skianet`) sends the rest at 08:00 the next day. Counts are
re-read when sending, so a product reloaded in the meantime drops out. A product still under threshold comes back in
the next day's email at its first sale: that is the reminder until codes are loaded. Logged under `skianet-codici`.
Decided by the user on 2026-12-18 (a first version with a single threshold of 100 was dropped on 2026-11-17).

### License Code Assignment & Per-Item Scoping

WooCommerce License Delivery's `wc_ld_license_codes` DB table associates codes with `order_id` + `product_id` only — it has **no `order_item_id` column**. This matters because an order can contain two separate line items for the *same product* with different booking details (e.g. same ticket type booked for two different dates/times/locations). A naive `WHERE order_id = %d AND product_id = %d` query returns **all** codes for that product in the order to every matching item, not just the ones belonging to that specific item.

`Booking_Cart_Handler::get_item_license_codes( $item )` is the single shared helper that gets this right: it fetches the full code list for order+product, then slices it using the **cumulative quantity of preceding sibling items with the same product** (in `$order->get_items()` iteration order — the same order WC License Delivery assigns codes in) as the offset, and takes the current item's own quantity from there. Always call this shared method (passing the `WC_Order_Item`, not raw ids) rather than re-querying `wc_ld_license_codes` directly — `Booking_Termegest_Sync` used to have its own `get_license_codes_for_item()` with a duplicate (and buggy, non-item-scoped) copy of this query; it now calls the shared method directly.

**Every call site now goes through that helper.** `Booking_Only_Handler::get_codes_from_order()` was the last
place with its own non-item-scoped copy of the query; on 2026-08-26 it was changed to iterate the order items and
delegate. The `controllo-codici` shortcodes never had the bug — they only count unassigned codes (`WHERE order_id = 0`)
and never touch order items.

`get_item_license_codes()` keeps a **per-request cache** keyed on `order_id:product_id` of the full (pre-slice) code
list, because inside `woocommerce_payment_complete` the same pair is queried by the confirmation email, the TermeGest
sync and the coupon email. It is always populated *after* `Booking_Code_Assignment` (priority 10), so it can never
freeze a list from before the codes were assigned — a future caller that read codes earlier in the same request would
break that assumption. The slicing itself lives in `slice_codes_for_item()`.

### Availability Cron

The `termegest_check_availability` daily cron populates JSON files at `assets/data/availability-{location}.json` with structure:
```json
{ "availability": { "YYYY-MM-DD": true } }
```
The booking form JS fetches these local JSON files to disable unavailable dates before making any AJAX calls.

**Month calculation**: Always use `new DateTime('first day of next month')` — never `new DateTime('+1 month')`. On months with 31 days (e.g. May 31), `+1 month` overflows to day 31 of June → rolls to July 1, skipping June entirely.

**Timezone**: Always pass `wp_timezone()` when constructing `DateTime` objects in the cron. PHP's `date()` uses the server timezone (likely UTC); the site is Europe/Rome (UTC+2). At end-of-month the two can disagree and produce the wrong month. Pattern:
```php
$wp_timezone = wp_timezone();
$current_date = new DateTime('first day of this month', $wp_timezone);
$next_date    = new DateTime('first day of next month', $wp_timezone);
```

**Category mapping** — per **day**, not per month, the same category the form will accept that day
(`Booking_Handler::validate_category()`):
- Inside the Christmas period (24/12–6/1, `Booking_Redirect::is_christmas_period()`) → `pm`
- Every other day → `p2`

`get_months_to_check()` derives months *and* categories from the calendar's days, so a month straddling the period
(December; January when it is the current month) is queried with both `p2` and `pm`, and `merge_availability()`
counts each response only on its own days — and only on days inside the calendar (a January queried whole in November
lands in the JSON only up to the 6th). Until 2026-11-12 the whole of December and January was checked with `pm`
alone, so 1–23 December and 7–31 January were opened or closed by a category the form rejects on those days.

**The scheduler runs in production** (checked 2026-12-11: next run in the future, `DISABLE_WP_CRON` not defined). In
August 2026 the event was found stuck on a date eight months back, so WP-Cron never reached it. If availability
stops updating, `wp cron event list` is the first check. On staging2 the availability check is launched by
`riallinea-staging2.sh`.

**Triggering manually** (for debug/test):
```bash
wp cron event run termegest_check_availability --path=/home/customer/www/laviadelleterme.it/public_html
```

**After month turn**: re-run the cron manually so the JSON covers the correct current+next months. A stale JSON from the previous month leaves the new "next month" missing from the file.

### Booking Form JavaScript

`assets/js/src/booking-form.js` is bundled as an IIFE with `globalName: 'BookingForm'`. It implements progressive field enablement: Location → Date → Ticket Type → Time Slot → Quantity. Availability is checked in two stages: (1) local JSON files for disabled dates, (2) AJAX to `wp_ajax_check_availability_api` for slot-level data. All CSS is scoped to `.skianet-booking-wrapper` via PostCSS prefix-selector at build time.

**Calendar range requirement**: The calendar must always show the full current month + full next month (first day of current month → last day of next month). Do not use a fixed-days window (e.g. "today + 60 days") — it would cut off the end of next month or expose a partial third month. This range is computed as:
```javascript
const firstDayCurrentMonth = new Date(today.getFullYear(), today.getMonth(), 1);
let calendarEnd            = new Date(today.getFullYear(), today.getMonth() + 2, 0);
```
**One exception, the Christmas period**: when that last day falls inside it — i.e. in November, whose next month is
December — the range is stretched day by day to the period's end, **6 January**, so it covers the whole period. Added
on 2026-11-24 at the client's request: TermeGest already had 1–6 January loaded, but the calendar would have offered
them only from 1 December. It is the only partial third month allowed, and it has availability data: the cron applies
the same rule. Everywhere else the window stays exactly two months.
The PHP cron mirrors this in `Availability_Checker::get_calendar_dates()` (same rule, built on
`Booking_Redirect::is_christmas_period()`; the JS uses `christmas_dates` localized from
`Booking_Handler::get_christmas_dates()`, which comes from the same constants). Change one and you must change the
other.

**The JSON is fetched with `{ cache: 'no-cache' }` — keep it.** SiteGround serves `.json` with
`cache-control: max-age=15552000` (180 days), and the file's URL never changes. Until 2026-11-24 a plain `fetch()`
let the browser reuse its copy: a returning visitor saw the dates of their first visit, and after a month turn the new
month was all closed for them (whitelist below). Found when 1–6 January were open in the JSON on the server but not on
the calendar of whoever had already opened it. `no-cache` revalidates every time; the server answers 304 with an
empty body when the file hasn't changed. A `?v=` query string would not do: the cron rewrites the file at a time no
page knows. The bundle itself is safe from this: SiteGround names its combined JS after the md5 of its content
(`Abstract_Combinator::create_temp_file_and_get_url()`), and without combination the URL carries
`PLUGIN_SKIANET_VERSION`.

**Disabled dates — whitelist logic**: `buildDisabledDatesArray` iterates the full calendar range (dateMin→dateMax) and disables any date where `availability[dateStr]` is falsy (missing OR false). Do not use blacklist logic (filtering only explicit `false` entries) — dates absent from the JSON would appear enabled even if never checked by the cron.

**Local date formatting**: Never use `new Date(...).toISOString().split('T')[0]` to produce `dateMin`/`dateMax` strings. `toISOString()` converts to UTC, shifting the date by one day for Europe/Rome (UTC+2) at midnight. Use `formatLocalDate(d)` which reads `getFullYear/getMonth/getDate` directly.

### Theme

`wp-content/themes/hello-theme-child-master/` — Child theme of Hello Elementor. **One folder = one feature**: every
folder in `features/` holds its PHP, CSS, JS *and its own `wp_enqueue_scripts` hook* with the conditions it loads
on, so a feature is understood by opening one folder. `inc/` holds cross-cutting code that belongs to no page. At the
root only `style.css`, `functions.php`, `readme.txt` (map of the folders + how to add a module), `woocommerce/`
(reserved template overrides) and `scss/` (the stylesheets' sources, not deployed — the CSS under `features/` and
`style.css` are compiled from it, see "The theme's CSS is compiled from SCSS" below). Reorganized this way on 2026-10-30; before that, enqueues all lived in one 200-line
function in `functions.php` and shared CSS sat in a loose `assets/`.

- `functions.php` — only the child `style.css` enqueue, the helpers `laviadelleterme_enqueue_style( $handle, $file,
  $deps )` / `laviadelleterme_enqueue_script()` (path relative to the theme root, version from
  `laviadelleterme_theme_version()`, scripts always in footer), and the list of modules to require. Every module hooks
  `wp_enqueue_scripts` at **priority 20** (after the parent's 10). **The order of that list is not meant to matter**:
  when one sheet must come after another (a tie at equal specificity), it says so with `$deps` in its own enqueue, so
  the guarantee lives next to the rule that needs it. The one known tie: `wc-notices.css` depends on `shop-style`
  because `.cont-prodotti a.button` and `.woocommerce-message a.button` are both (0,2,1) and the notice must win. Until
  2026-10-30 this was enforced only by `global.php` being required after `shop.php`, which nothing in the code
  protected. Enqueue handles are unchanged from before the reorganization, so `$deps` between sheets still resolve.
- `style.css` — **only genuinely global rules** (header/scroll classes, the site-wide
  `button.woocommerce-Button`, the Stripe `payment_box` reset for the account's add-payment-method page). Must stay at
  theme root (WP requirement) but is *not* the theme's catch-all: it used to be, and grew to 517 lines mixing five
  unrelated pages, with the `.woocommerce-lost-password` rules split across two blocks 280 lines apart. If a rule
  belongs to a page, it goes in that page's file. It still holds one block flagged as debt — the `#mupwp-*` form rules,
  whose originating plugin isn't in this repo and whose page is unidentified.
- **Site-wide modules.** Some markup is printed on many pages, or by Elementor content / third-party plugins, so there
  is no reliable conditional tag to narrow the enqueue. Those sheets are still modules, just enqueued everywhere:
  `features/global/` (`header.css` — the header's width and side margins, same as the page content: 1280px max + `--lvdt-space-page`, menus on one line; `footer.css` — the footer, see below; `mobile-menu.css` — mobile + off-canvas menu, `script.js`, `wc-notices.css` — all WooCommerce
  notices, `elementor-carousel.css` — Elementor's Image Carousel widget, `mini-cart.css` — the header's Menu Cart
  widget, see below), `features/shop/` (`shop.css`: catalog, product
  page, cart), `features/promo-pages/` (PPWP password forms) and `stripe-upe-appearance.css` (the hidden sampler input
  Stripe reads), which lives in `features/checkout/` with the rest of the payment fields but is enqueued site-wide.
  `features/global/script.js` (password-protected promo pages, hamburger icon state, second header on scroll) is **vanilla JS with no
  jQuery dependency** — don't reintroduce one, it was removed so the enqueue stops pulling jQuery in for four lines
  used on a single page. Its scroll listener is registered `{ passive: true }` and writes classes only when the state
  actually changes; keep both properties if you touch it.
- `features/global/elementor-carousel.css` — Elementor **Image Carousel** widget, styled site-wide on
  `.elementor-widget-image-carousel` (no per-widget class, no element id: the ids change when a widget is duplicated or
  rebuilt and the rule would then stop applying in silence). Two things it does, both non-obvious:
  **Equal slide heights.** The widget imposes no height at all, so each slide is as tall as its own image and the
  carousel jumps on every scroll. The height is set on `.swiper-slide-image` with `object-fit: cover`, in `vh` (the
  carousel is an opening block and should track the window) but inside a `clamp()`: plain `vh` collapses the images to
  a strip in landscape-on-phone or a side-by-side window, and overflows the fold on very tall screens. Desktop
  `clamp(320px, 55vh, 660px)`, tablet ≤1024px `clamp(240px, 38vh, 440px)`, mobile ≤767px `clamp(200px, 32vh, 340px)` —
  the two breakpoints are Elementor's own defaults.
  **Arrows as blue discs below the image, right-aligned.** Elementor puts them one per side, vertically centred
  (`top: 50%` + `translateY(-50%)`, `left`/`right: 10px`); all three are reset. They are *not* moved out with a
  negative `bottom`: `.elementor-image-carousel-wrapper` is the Swiper container and clips its overflow, so anything
  past its edge disappears. Clipping happens at the **padding** edge, though — so the wrapper gets
  `padding-bottom: calc(gap-y + arrow-size)` and the arrows sit at `bottom: 0`, which both opens the gap under the
  photo and keeps them visible. Four custom properties on the widget carry the sizes (`--lvdt-carousel-arrow-size`,
  `-gap` between the discs, `-gap-y` photo→arrows, `-inset` from the right edge), so the prev arrow's position is one
  `calc()` on the same values and the mobile size change needs no recomputation. Colour is `--lvdt-button-bg`, the
  site's own button blue.
  **Specificity**: the arrow rules are written as
  `.elementor-widget-image-carousel .elementor-image-carousel-wrapper .elementor-swiper-button*` — (0,3,0) on purpose.
  Elementor's own arrow-position rules (`.elementor-arrows-position-inside .elementor-swiper-button-prev`) are (0,2,0),
  exactly what a two-class selector here would score, and at a tie the winner is stylesheet load order, which is not
  guaranteed. (0,3,0) still sits below the editor's per-element rules (0,4,0), so hand-set Elementor values keep
  winning — see the general rule above.

- `features/global/mini-cart.css` — the header's **Menu Cart** side panel (Elementor Pro), two instances (desktop, and
  tablet/mobile with the custom class `.cart-widget-header`), styled on the widget class. Moved out of `style.css` on
  2026-11-13. Defaults go through **Elementor's own custom properties** set on the widget at (0,1,0)
  (`--cart-footer-buttons-border-radius`, `--remove-item-button-color`, `--divider-color`, …), so whatever the editor
  sets on the element (0,3,0) wins; properties with no variable sit at (0,2,0)–(0,3,0). Non-obvious bits: the cart
  fragment carries the product image **twice** (lazy-load copy + plain copy) and `img ~ img` hides the second; the
  reserved 30px on the right for the remove button is moved from the whole row to the price row only, since the button
  is absolute at the bottom; the buttons get a border in their own rest background (`--view-cart-button-background-color`
  / `--checkout-button-…`) because the editor's hover turns them white on the white panel. Width is
  `min(420px, 90vw)`, replacing 25/45/90vw per breakpoint (25vw was 270px at 1080px).
- `features/global/footer.css` (2.9.0) — the footer, as in the Figma's `Footer` / `Footer mobile`. The content is an Elementor
  template, "Footer – Indice chiaro", with its copy and import steps in `design/footer/`; the CSS only styles its
  `piede*` classes, so it does nothing until that template is live. Sizes come from the `--lvdt-*` scale, not from the
  kit, so it looks the same where the kit isn't connected. Four columns from 1201px, two below; on mobile (since
  2026-12-16) logo and "Strutture" take the full width and the two link lists sit side by side under them.
  The logo is the Site Logo dynamic tag and the copyright year the Current Date Time tag (the rest of that line is in
  the tag's Advanced → After field).
- `features/intestazione/` — the header of the Figma design (2026-12-16, theme 2.9.2). The markup is an **Elementor Pro
  header template**, "Header 2026", with a copy in `design/intestazione/template-intestazione.json` imported by hand;
  the module is active only under the container class `intestazione`, so where the old header ("Menu_Ita", 24) is still
  in use nothing changes. The template carries almost no style of its own: look, icons (masks from `icone/`, the files
  exported from Figma) and breakpoints are in the SCSS. One Menu Cart for every device, where the old header had three.
  Up to 1024px "Menu" opens `.intestazione__pannello`, a plain container toggled by `intestazione.js` (class `menu-aperto`
  on `<html>`), **not** Elementor's Off-Canvas: its link holds the target element's id, and ids can change on
  import. The panel prints the same two WP menus as the desktop bar, so there is no third menu to keep aligned. Icon-only buttons are Button widgets
  whose text stays for screen readers. A `nav_menu_link_attributes` filter gives `href="#"` to a parent item without a
  page ("Strutture"), otherwise the keyboard can't reach it. On mobile "Prenota" sits only inside the menu (user's choice, 2026-12-16). **Logged-in customer (2.9.6):** a disc with the initials
  replaces the person icon on desktop and also appears before the cart up to 1024px (guests don't get it there), and the panel shows "Ciao, <nome>" above "Il mio account". Both are CSS `content` from custom
  properties that `intestazione.php` prints in `wp_head` (never inside a widget: Elementor's Element Caching would serve one
  customer's name to another), escaped by `laviadelleterme_intestazione_stringa_css()` because the name is user input. Profiles without a
  name keep the person icon, with a blue dot in the bar. The bar hides scrolling down and comes back scrolling up (class
  `intestazione-nascosta` on `<html>`): the sticky element is Elementor's `.elementor-location-header` wrapper, and it animates
  `top`, **not** `transform`, which would become the containing block of the fixed menu and mini cart panels inside. Once production has the new header, `features/global/header`,
  most of `mobile-menu` and the hamburger/second-header parts of `features/global/script.js` can go.
- `features/shop-page/` — the `/shop/` page (2026-12-15, live in production since 2026-12-16 as template 129976, next to the old "Shop_ita"). The page itself is an **Elementor Pro template in the DB**, "Shop –
  Regala un coupon" (Product Archive, condition Shop Page), with a copy in `design/shop/template-shop.json`, imported
  by hand from Elementor (no install script, by the user's choice); on staging2 the user pasted it over
  "Shop_ita" (215) instead. Product category and tag pages (only in the sitemap, never linked) 301 to `/shop/`, from this module. Content is edited in the editor, and
  prices are the Product Price dynamic tag with a product/variation id. The module holds only the repeated cards' and
  day selector's CSS (classes `card-ingresso*`, `card-esperienza*`, `selettore-giorni`, set in the editor), the JS that remembers the chosen tab in the URL (`#id`, so Back from a product finds it again) and
  opens a tab from a `#id` link, and the season: anything with the class `solo-festivita` is dropped server-side outside
  25 Nov – 6 Jan (`elementor/frontend/builder_content_data`), and when it is the content of a Tabs widget its tab goes
  too. Details in `design/shop/README.md`.
- `features/ui/` — componenti condivisi fra le pagine (dal 2026-12-15, tema 2.5.0), caricati su tutto il sito perché si
  attivano con una classe scritta nell'editor: `griglia-card` (colonne uguali quante sono le card, una colonna su mobile),
  `card-struttura` (bordo e angoli come le card dello shop; elenco, pulsante e link allineati in fondo) e `riquadro-scelta` + `--prenota` / `--regala` (l'icona è
  un SVG in `icone/`, messo dal CSS). In `testata.scss` c'è `testata` (2.6.0), per il contenitore con la foto in cima alla
  pagina: 300→520px (sulla home, `.home .testata`, 75vh fra 416 e 800px; 65vh su mobile), testi in basso a sinistra, velo neutro leggero (`c.$veil`, 0,6) solo dal basso, foto ammorbidita di 1,2px solo dietro ai testi (5px era troppo per l'utente) (`backdrop-filter` con maschera, sul `.e-con-inner::before`: serve la larghezza "Riquadrato") e ombra sulle lettere, pulsante bianco (dal 2.8.4: il velo blu tingeva tutta la foto, e il solo velo neutro non copriva la ringhiera). Altezza e posizione le decide la classe anche se
  l'editor dice altro; foto, colori, tipografia e padding restano all'editor. In `link-invito.scss` c'è `link-invito` (2.7.0), per il widget Pulsante "> Prenota la tua giornata…": Amiri
  22→26px sottolineato, senza forma di pulsante. Stila lo `span` del testo, quindi vale anche con i valori a mano ancora
  nell'editor; colore, allineamento e margini restano all'editor. Template da importare in `design/home/`. I prossimi componenti comuni (campi,
  tabelle prezzi) vanno qui, un file ciascuno.
- `features/checkout/`, `order-pay/`, `thankyou/`, `booking-status/`, `satispay/`, `my-account/`, `newsletter/`, `controllo-codici/` — page/feature modules. `features/checkout/checkout.css` holds only what the normal checkout and order-pay share (notices, payment methods, Stripe wallet + UPE card fields, terms, place-order button); everything scoped to `form#order_review` lives in `features/order-pay/order-pay.css`, enqueued by `order-pay.php` on the same `is_checkout()` condition with `checkout-style` as dependency. `features/my-account/my-account.css` is enqueued on `is_account_page() || is_page('login-e-registrazione')` — registration is a standalone page here, not a WC endpoint (see the `login_url`/`register_url` filters), so `is_account_page()` alone would miss it. The lost-password page has its own `features/my-account/lost-password.css`, enqueued nested inside that branch on `is_wc_endpoint_url('lost-password')`; its selectors keep the `body.woocommerce-lost-password` prefix even though the sheet is already page-scoped, because dropping it would lower their specificity against Elementor's and WooCommerce's own rules. Its H1 ("Il mio account", hardcoded in the account area's shared Elementor template) is rewritten to "Password dimenticata" server-side by an `elementor/widget/render_content` filter in `my-account.php` — the same pattern as `thankyou.php`. It used to be faked in CSS by hiding the real H1 and printing the string in an `::after` at a fixed `5rem !important`: that skipped the widget's responsive typography and, with no width of its own, wrapped below the form.
- `woocommerce/pdf/Templates/` — removed on 2026-11-11: they overrode the WP Overnight "PDF Invoices & Packing Slips" plugin, which is no longer installed on either environment (only its `wpo_wcpdf_*` options remain). If the plugin comes back, the forks are in git history before that date.
- `woocommerce/emails/` — Custom WooCommerce email templates. Only `customer-completed-order.php` is live (it adds the "you'll get the coupon PDF in a separate email" line and filters the item meta down to the booking fields). **Check it is on production after any full theme upload**: on 2026-11-11 the whole `woocommerce/` folder turned out to be missing there, so customers were getting WooCommerce's stock email; four `__`-prefixed disabled copies were deleted in the 2026-08-25 cleanup (WooCommerce resolves overrides by exact filename, so they were never loaded).
- `features/promo-pages/promozioni-speciali.css` — the PPWP unlock form on `/promozioni-speciali/`, enqueued on
  `is_page('promozioni-speciali')` with `promo-pages-style` as its dependency. `promo-pages.css`, in the same folder, stays the
  shared PPWP base loaded site-wide (PPWP can protect any page, so there is no conditional tag for it) and is also what
  styles the ADAVA page's identical `.ppw-pcp-*` markup — do **not** move those shared rules into this module, only
  keep this page's deviations here. The submit button reuses the `--lvdt-button-*` variables from `style.css`. The
  password input is deliberately shown in clear text and lowercased by `features/global/script.js` (single shared password,
  not personal data), so don't style it as a `type=password` field.
- `inc/ga4-elementor-compat.php` — GA4 event fallbacks for Elementor pages (see below)
- `inc/elementor-element-cache.php` — opts three widgets out of Elementor's **Element Caching**. With that feature on, Elementor stores each widget's rendered HTML in the document's post meta and reprints it without calling `Widget_Base::render_content()`, so every `elementor/widget/render_content` filter stops running. The theme has two such filters (`features/my-account/my-account.php`, `features/thankyou/thankyou.php`) and in both the text depends on the request — the WooCommerce endpoint, the order status — while the cache is per element and covers the whole document: the first render wins and freezes. Confirmed on staging2 — after opening `/my-account/lost-password/` the account dashboard showed "Password dimenticata" too, and on the thank-you page the same mechanism can show "Ordine ricevuto!" on an unpaid order. The fix uses Elementor's own escape hatch (`Element_Base::should_render_shortcode()`): the `elementor/element/is_dynamic_content` filter marks an element as dynamic, so instead of being baked into the cached HTML it is printed as an `[elementor-element data="…"]` placeholder and rendered on every request. **The match must depend only on the widget's own data, never on request context** — the filter runs when the cache is built, not when it is served; it keys on the `title-my-account` CSS class, the heading texts "Il mio account"/"Pagamento" and the text-editor containing "Completa il pagamento". With Element Caching off the file is a no-op (`should_render_shortcode()` returns early on its own default-false filter). After changing it, clear the existing cache (Elementor → Tools → Regenerate files & data) or the frozen HTML stays on screen.
- `inc/performance-optimization.php` — disables Gutenberg, emoji scripts, oEmbed, XML-RPC, comments (all post types, including products — no WC product reviews in use), removes Heartbeat from the front-end and throttles it to 60s in wp-admin (it stays on in all of admin: the WooCommerce order list, the "order open by another user" lock and the session-expired login need it — it used to survive only on `post.php`), limits post revisions to 3, strips self-pings. Required from `functions.php`; do **not** re-add a `?ver` query-string-stripping filter here — it was removed because it silently defeated the theme's asset cache-busting (see below).

**Why this structure**: the theme has no single template-heavy surface to override, just a handful of independent WooCommerce page customizations — grouping each by feature (rather than by file type) makes it obvious what touches what, and mirrors `plugin-custom-skianet`'s one-class-per-responsibility pattern. Keeping the enqueue *inside* the module is the point: a feature whose CSS is loaded from somewhere else is only half a module. Cross-cutting things get a home of their own (`style.css` for the `--lvdt-*` variables, `features/global/`, `features/booking-status/` for the badge shared by two pages) rather than being forced into the "nearest" page.

**ACF Local JSON (`acf-json/`, dal 2026-12-11).** I gruppi di campi ACF e i post type creati con ACF stanno come
JSON in `wp-content/themes/hello-theme-child-master/acf-json/`. Non c'e' codice: ACF (Pro 6.8) usa da solo
`get_stylesheet_directory() . '/acf-json'` come cartella di salvataggio e di caricamento, quindi la crea il tema
figlio. Oggi i file sono tre: `group_612ca096863f4` "Fiere ed Eventi", `group_62aae5de33032` "Info Ingressi" (dove sta
`condizioni_vendita_pdf`) e `post_type_67694fa130cf2` "Fiere ed Eventi". Li ha scritti in locale lo scrittore di ACF
(`ACF_Local_JSON::update_field_group()` / `update_internal_post_type()`), con la stessa data di modifica che hanno nel
DB di produzione, per questo ACF non propone nessuna sincronizzazione. **Quando il file c'e', ACF legge la
definizione dal file e non dal DB.** La regola, decisa dall'utente il 2026-12-11: **i campi si creano e si modificano
dall'admin in locale (DDEV), mai in produzione.** In locale il sito legge i file del repo, quindi salvare un gruppo
scrive direttamente nel repo. Poi commit, push (staging2), bottone (produzione), e su staging2 e in produzione ACF →
Gruppi di campi → "Sincronizzazione disponibile" → Sincronizza, che porta la modifica anche nel DB. Una modifica fatta
in produzione resterebbe solo nel file del server: il deploy successivo (rsync `--checksum`) la sovrascrive con la
versione del repo, e da li' ACF legge.

**`woocommerce/` is reserved — do not add feature folders there.** WooCommerce resolves theme template overrides by exact path (e.g. `woocommerce/checkout/thankyou.php` is the real order-received template, `woocommerce/checkout/form-pay.php` the real order-pay template, `woocommerce/myaccount/*.php` the real My Account templates — note: no hyphen). This theme's own `checkout/`, `order-pay/`, `my-account/` modules live under `features/` specifically to avoid colliding with those reserved paths; a file placed at, say, `woocommerce/checkout/thankyou.php` would silently replace WooCommerce's real template with whatever this repo put there (these modules contain only hooked PHP, not full markup), breaking the page. Only actual template overrides belong under `woocommerce/`.

**Global function naming**: loose (non-class) functions in the theme are prefixed `laviadelleterme_` to avoid collisions in the global namespace (WordPress/plugins share one global function table).

**WooCommerce guard in each module's enqueue**: every enqueue callback that uses WooCommerce conditionals, or loads a WooCommerce-only sheet (`wc-notices.css`, `stripe-upe-appearance.css`), starts with `if ( ! class_exists( 'WooCommerce' ) ) return;` — `is_wc_endpoint_url()` and `is_checkout()` are WooCommerce functions and calling them with the plugin off is a fatal error, which matters here because plugins can be briefly inactive during manual FTP deploys. A new module must do the same. The modules themselves are always required: their WooCommerce hooks simply never fire without the plugin, and the PHP that runs on generic hooks already guards itself (`function_exists( 'is_account_page' )`, `wc_get_logger`, `as_enqueue_async_action`). For the same reason the `hello-elementor-theme-style` dependency is only declared when that handle is actually registered: turning off "Theme Style" in Hello Elementor's settings would otherwise make WordPress skip the child stylesheet entirely, in silence.

**The theme's CSS is compiled from SCSS — edit `scss/`, never the `.css`.** Since 2026-11-13 every stylesheet has its
source in `wp-content/themes/hello-theme-child-master/scss/`, in a tree that mirrors the theme:
`scss/style.scss` → `style.css`, `scss/features/<x>/<x>.scss` → `features/<x>/<x>.css`. Build with `cd scss && npm
install && npm run build` (or `npm run watch`): Dart Sass, pinned in `scss/package.json` because `package-lock.json`
is gitignored, `--style=expanded` so comments and readability survive, `--no-source-map`, and `--no-charset` because
the Italian comments would otherwise make Sass print `@charset "UTF-8";` above the theme header. Each generated file
opens with a "GENERATO da scss/… — non modificare" comment (in `style.css` it sits *after* the theme header, which
WordPress reads for `Version`). **The compiled `.css` is committed**, so the CI rsync and the manual FTP uploads work
exactly as before, with no Node on the server; the whole `scss/` folder (sources, `package.json`, `node_modules`) is
kept off the server by one line in `.github/deploy-exclude.txt` — don't FTP it either. Enqueue paths didn't change: the `.css`
are still where the modules load them. A fix made directly to a `.css` (FTP hotfix, or out of habit) is **lost at the
next build**, so carry it into the `.scss`. Step 0 (2026-11-13) was a pure rename: the compiled output was checked to
be identical to the old hand-written files once minified (only `var( x )` → `var(x)` and `1 / -1` → `1/-1` differ).
**Breakpoints come from `scss/_breakpoints.scss`** (`@use 'breakpoints' as bp;`, then `@include bp.max(mobile)` /
`bp.up-from(mobile)`), whose map is a copy of the site's Elementor breakpoints (Site Settings → Layout → Breakpoints:
mobile 767, mobile-extra 992, tablet 1024, tablet-extra 1200, laptop 1366, widescreen 1800) — if they change in
Elementor, change the map. The mobile breakpoint is **767**, as in Elementor (decided 2026-11-13; the thank-you page
had 768). Also aligned that day: the notices' stacked button 600 → `max(mobile)`, the 16px input font-size against
iOS zoom (checkout, lost-password) 1080 → `max(tablet)`, and the menu promo button in `style.css` from
`min-width: 1024px` to `up-from(tablet)` = 1025, Elementor's desktop. The only literal left is `min-width: 1024px` in
`order-pay` (two-column layout), and it is **deliberate** (decided 2026-11-13): at exactly 1024px (iPad landscape) the
normal checkout — Elementor's Checkout widget — is already two columns, and order-pay is the same experience on the
retry, so it switches at the same width. Don't "fix" it to `bp.up-from(tablet)`.
**Testi e spaziature: il tema è l'unica fonte, il kit Elementor la legge (dal 2026-12-15, tema 2.4.0).** La scala del
Figma sta in `scss/_type.scss` e `scss/_space.scss`; `style.scss` la pubblica su `:root` come `--lvdt-text-*`,
`--lvdt-leading-*` e `--lvdt-space-*` (lo stesso numero delle variabili Figma `spazio/…`). I valori sono elastici:
`fl.fluid(mobile, desktop)` di `_fluid.scss` fa un `clamp()` fra 390 e 1440px, quindi **per le grandezze non si scrivono
breakpoint**, che restano per i cambi di layout. Testo 16→18 e pulsanti 14→16 (decisione dell'utente: più grandi del
Figma, che ha 16 e 14 fissi); i titoli sono quelli del Figma.
- **Kit**: i campi di Impostazioni sito valgono `var(--lvdt-text-…)` (unità personalizzata), senza valori per
  dispositivo. Lo fa `design/kit/collega-kit.php` (prova / applica / annulla). Sta nel DB, quindi va lanciato in ogni
  ambiente dopo il deploy del tema, e **in locale di nuovo dopo ogni `ddev pull`** finché la produzione non l'ha
  ricevuto. Una misura si cambia in `_type.scss`, mai nel kit. I colori restano hex nel kit (il selettore non accetta
  variabili) e vanno tenuti uguali a `_colors.scss`.
- **Lo stile impostato sul singolo widget vince, ed è voluto** (deciso dall'utente): il sito passa al nuovo design pagina
  per pagina, man mano che l'utente toglie gli stili a mano dall'editor. Non forzare i widget da CSS e non usare classi
  sul `body` per attivare il nuovo stile. Quel che non aveva uno stile a mano è cambiato subito ovunque.
- Il globale "Testo Grande" vale `lead` (24→32 dal 2.8.0, il Figma ha 22→26; `link-invito` ha la sua misura `invito`, 22→26): è per i paragrafi d'apertura. I titoli che lo usano (footer, home,
  card) vanno riportati al loro H2/H3, togliendo il globale.
- La larghezza del contenitore nel kit è ancora 1500px, contro i 1280 del Figma: si cambia insieme alle pagine.

**Status colours come from `scss/_colors.scss`** (`@use 'colors' as c;`): for each of red/amber/green a full-strength
colour (`c.$red` `#c81e1e` — borders, dots, `accent-color`, base of the tints) and a text colour (`c.$red-text`), with
the tints derived by `c.tint(c.$red, c.$tint-notice)` (0.18 notices, 0.1 badges, 0.06 in-page boxes) instead of
hand-written `rgba()` triplets. **The text red is `#a51616` everywhere** since 2026-11-13 — notices and badges used
`#8e1414` before, the darkest of the three, which made the error notice look maroon; `#a51616` is 5.7:1 on the notice
tint, level with the green. The same day the two in-page red boxes (thank-you "Completa il pagamento", order-pay terms
error) got a full-strength `c.$red` border instead of a 0.25/0.35 alpha (~1.4:1 on white, invisible), like notices
and badges. The same partial holds the neutrals: `c.$grey` (`#424242`, the text grey) and the three line weights
derived from it — `c.$line-soft` (0.10, table row separators), `c.$line` (0.12, card borders and inner lines),
`c.$line-strong` (0.15, containers such as payment methods and the order-pay `shop_table`). The font stack is
`f.$base` in `scss/_fonts.scss` (`@use 'fonts' as f;`); in `style.scss` it feeds `--lvdt-button-font` through
`meta.inspect()`, because plain `#{}` interpolation drops the quotes around `"Muli"`. Both partials were introduced
with byte-identical output, so they changed nothing on screen. **No hex, `rgba()` or font-family literal for these
values should be written in a module any more** — use the partials. Runtime values stay **custom properties** (`--lvdt-*`): they resolve
Elementor's kit globals on `body` and are read by Stripe's `getComputedStyle`, which Sass variables can't do. Nest only
pseudo-classes and media queries, never ancestors: the selectors here are tuned to exact specificities and nesting
hides the final score.

**Asset versioning**: every theme asset goes through the `functions.php` helpers, which use a single version — `laviadelleterme_theme_version()`, i.e. the `Version:` header in `style.css` (edited in `scss/style.scss`, then rebuilt). Bump that header whenever a theme CSS/JS file changes, otherwise browsers keep serving the cached copy after a deploy (relevant since deploys here are sometimes manual FTP, not just `git push` — see "Manual uploads" below).

**SiteGround Optimizer minifies CSS in production**, and the page then loads `<handle>.min.css`, a copy written *next
to* the source (`checkout-style.min.css` beside `checkout.css`, and so on). It regenerates the copy only when the
source's mtime differs from the copy's, and after writing it sets the copy's mtime equal to the source's. If a request
arrives while an FTP upload is still writing the source, the copy is made from a partial or empty file and gets the
same mtime, so SG treats it as current and keeps serving it. On 2026-11-11 that left
`stripe-upe-appearance-style.min.css` at 0 bytes. **After an FTP upload, look for empty copies**
(`find wp-content/themes/hello-theme-child-master -name '*-style.min.css' -size 0`) and delete any you find: SG
recreates them on the next request. A copy that is wrong but not empty is caught by running SiteGround's own `minify
<source>` binary over SSH and comparing its output with the copy. These `.min.css` files are not in the repo, and a
full folder replacement deletes them without harm.

**`controllo-codici/`**: two shortcodes (`controllo_codici_prezzo_pieno`, `controllo_codici_promo`) that print remaining unassigned license-code counts per product. Both are thin wrappers around `laviadelleterme_render_controllo_codici( $prodotti )` in `controllo-codici.php` — only the product map differs, so keep the shared renderer as the single place that touches the DB or the markup. It is gated by `laviadelleterme_puo_vedere_controllo_codici()` (`manage_woocommerce`); everyone else gets a "Contenuto riservato allo staff." line rather than silence, so a wrong capability is visible instead of looking like an empty page. One query (`WHERE order_id = 0 AND product_id IN (…) GROUP BY product_id`) covers the whole list — it used to be one query per product, 33 in total. Products with no rows are simply absent from the result and render as 0. `controllo-codici.css` is enqueued by the renderer itself (no `wp_enqueue_scripts` hook in this module), so it costs nothing on the rest of the site; it therefore prints in the footer, which is fine for an internal page.

**`features/my-account/my-account.php`**: custom login/registration URLs and post-login/registration redirect logic. Redirect targets (explicit `redirect`/`redirect_to` params and the `Referer` fallback) are validated via `laviadelleterme_is_local_url()`, which compares hosts with `wp_parse_url(...,  PHP_URL_HOST)` — do not go back to a plain `strpos($url, home_url())` substring check, it's bypassable (`https://evil.tld/?x=` + `home_url()` passes it) and was an open-redirect vector here until fixed.

The destination logic is shared: `laviadelleterme_destinazione_dopo_accesso()` is the single implementation, and the `woocommerce_login_redirect` / `woocommerce_registration_redirect` callbacks are thin wrappers around it (they used to be two line-for-line identical copies). The logged-out gate on the account pages uses **`is_account_page()`**, not a `strpos` on `REQUEST_URI` — the string check fired on any URL that merely contained `/my-account/` and ignored whichever page WooCommerce is actually configured with. It exits early on `lost-password`, guards against a redirect loop if the account page were ever set to the login page itself, uses `wp_safe_redirect()`, and carries the requested URL over in `redirect_to` (rebuilt on `home_url()` so a manipulated `REQUEST_URI` cannot move the destination off-host) so that opening e.g. `/my-account/view-order/123` while logged out lands back there after login instead of on the dashboard.

### Newsletter: consenso in registrazione e area account

`wp-content/themes/hello-theme-child-master/features/newsletter/newsletter.php` (listed in `functions.php`) records the
consent on the user; `features/newsletter/mailup.php` sends it to MailUp (see below). State lives in three user meta:
`laviadelleterme_newsletter` (`si`/`no`), `laviadelleterme_newsletter_data` (last change, site time) and
`laviadelleterme_newsletter_fonte` (`registrazione`/`account`/`admin`/`mailup` — short codes kept for queries and
export; `laviadelleterme_newsletter_fonte_label()` turns them into the readable text the admin sees, e.g. "Form di
registrazione"). **No meta = never consented.** Every
write goes through `laviadelleterme_newsletter_imposta()`, which does nothing when the state doesn't change, so re-saving
the account details (e.g. to change password) doesn't move the consent date — and fires
`laviadelleterme_newsletter_cambiato( $user_id, $consenso, $fonte )` when it does.

**Proof of consent is the history, not the current state.** Each change also appends one row to the *non-unique* user
meta `laviadelleterme_newsletter_storico` (`add_user_meta`, never updated): date, `si`/`no`, source, operator id (only for
`admin`) and **the checkbox text the user actually saw**. For registration that text is read from the Elementor widget
itself — the form POSTs `post_id` (the document holding the widget, a template included) and `form_id` (the element id),
and `laviadelleterme_newsletter_testo_form()` finds the field with `custom_id` `newsletter` in `_elementor_data` and takes
its `acceptance_text`; when not found it stores `''`, shown as "(non rilevato)" rather than guessing. For Dettagli account
it is the `LAVIADELLETERME_NEWSLETTER_TESTO` constant, which also prints that checkbox.

**Checkout** also shows the checkbox to every logged-in user, **pre-ticked according to their current consent** — same
semantics as Dettagli account, so unticking there is a revocation (pre-ticking for someone already subscribed reflects
their own choice; it isn't consent given on their behalf). The point is mainly social-login users, who never saw the
registration form. A hidden `laviadelleterme_newsletter_mostrato=1` is printed next to it and **saving happens only when
that marker is in the POST**: an unticked checkbox isn't submitted at all, so without the marker a checkout where the
field wasn't rendered would look like a revocation. When subscribed, a customer-facing note under it says when and how
consent was given (`laviadelleterme_newsletter_nota_consenso()`, its own wording — the admin labels are written for
staff); field, note and marker share a `.laviadelleterme-newsletter-box` wrapper that carries the highlighted box,
because WooCommerce's own field `description` is hidden at checkout until the field gets focus. **Checkout and Dettagli
account print the very same markup** through `laviadelleterme_newsletter_campo()` (and save through
`laviadelleterme_newsletter_salva_da_form()`, marker check included), so one stylesheet covers both:
`features/newsletter/newsletter.css`, enqueued on `is_checkout() || is_wc_endpoint_url( 'edit-account' )` — the endpoint *key*,
so it matches the translated `/modifica-account/` slug too. Its field rules sit at (0,4,1), just above woocommerce.css's
`.woocommerce form .form-row label.checkbox` (0,3,2), the strongest rival shared by the two pages. It is printed on `woocommerce_after_checkout_billing_form`, **not** next to the terms
where it would belong logically: `#payment` is re-rendered by AJAX on every `update_checkout`, so a tick placed there is
silently lost (the plugin's health declaration needs a session round-trip for exactly this reason), while the billing
section is never re-rendered. Saved on `woocommerce_checkout_update_user_meta` — after validation, regardless of how the
payment then goes — with source `checkout`; `imposta()` skips unchanged states, so a subscriber who leaves the tick
alone adds no history row.

**wp-admin can only revoke, never grant**: a consent set by staff proves nothing. The user profile page shows a
"Newsletter" box (state + history, read-only) with a single "Revoca il consenso" checkbox when the user is subscribed —
for customers who ask by email or phone. Saved on `personal_options_update`/`edit_user_profile_update` (nonce already
checked by `user-edit.php`) with source `admin` and the operator recorded.

**The registration form is an Elementor Pro Form widget**, not WooCommerce's and not the User Registration plugin's,
even though `my-account.css` styles a `user-registration-Button`: on `/login-e-registrazione/` it is
`form#registrazione_utente` (fields `email`, `password`, `privacy` acceptance, hidden `registrazione_utente`, plus first
and last name), and the user is created by the **Save** action of **Dynamic Content for Elementor** ("Save fields as:
User", `includes/extensions/form/save.php`; the plugin is not in this repo). That action has **no field mapping — it
goes by field ID**: IDs that are WordPress user data (`first_name`, `last_name`, `nickname`, … — the list is in DCE's
`class/trait/meta.php`, `is_user_data()`) go into `wp_insert_user()`, every other field becomes user meta with its ID as
key. The name fields were originally `nome`/`cognome`, so names landed in meta `nome`/`cognome` and `first_name` /
`last_name` stayed empty — nothing reached MailUp, the checkout prefill or WooCommerce emails. Fixed on 2026-10-30 by
renaming the IDs to `first_name`/`last_name` in the editor (form content lives in the DB: production needs the same
rename by hand) and copying existing values once with `wp eval`, only into empty fields. The consent checkbox is
an **Acceptance** field added in the Elementor editor with **ID `newsletter`**, not required, *not* checked by default.
The module hooks **`user_register`** and reads `$_POST['form_fields']['newsletter']` from the same
`elementor_pro_forms_send_form` request — so it doesn't depend on which plugin creates the user or on the order of its
actions. Do **not** switch to `elementor_pro/forms/new_record` + a lookup by email: the record arrives even when
registration fails because the email already exists, so anyone could subscribe someone else's account. An unticked
Acceptance field isn't submitted at all, and nothing is written.

**Social login** (Nextend, Google/Facebook) creates the user without the form, so those users have no consent; they can
opt in from My Account → Dettagli account, where `woocommerce_edit_account_form` prints the checkbox and
`woocommerce_save_account_details` (after WC's nonce and field checks) saves it.

**Admin**: a "Newsletter" column in Utenti shows Iscritto/Revocato, date and source. Export for a manual upload:
```bash
wp user list --meta_key=laviadelleterme_newsletter --meta_value=si --fields=user_email,first_name,last_name --format=csv
```

**MailUp sync (`features/newsletter/mailup.php`)** uses MailUp's **HTTPS "Frontend" API** (`/frontend/xmlSubscribe.aspx`,
`/frontend/Xmlunsubscribe.aspx` on the console host), deliberately *not* the REST API: no OAuth tokens to refresh and no
MailUp user password to store. The price is an **IP allow-list** — MailUp refuses calls from IPs not registered under
Settings → Account settings → Developer's corner → Web services → **Frontend** (return code `-1011`), so the server's
outbound IP must be there, for staging2 and production alike. Return codes treated as success: `0`, and `3`
(already subscribed / already unsubscribed), which makes every call idempotent; for `Xmlunsubscribe` also `1`, which
MailUp returns for an address that was **never in the list** (verified on staging2 with a made-up address, 2026-10-30 —
not the "generic error" the code means elsewhere; the same parameters returned 0 for a real contact).
That `1` is only trusted for an address the site never subscribed: on a revocation for a user who still has the
`laviadelleterme_mailup_contatto` snapshot (i.e. the site did subscribe that address) it is a contradiction, most
likely a wrong `_LIST_GUID` — which only `Xmlunsubscribe` uses, so subscribes keep working and nothing else shows it.
That case gets the state **`attenzione`** in the Utenti column and a `warning` in the log, with no retry (it would
return the same code); the user-deletion job, which runs almost only for subscribed addresses, logs `1` as a warning
too.
Staging2's outbound IP is `35.214.206.101` (IPv4 only); MailUp also **re-subscribes via API a contact who had
unsubscribed**, so the unsubscribe webhook must be live before any bulk alignment, or it resubscribes people who left
from the newsletter link.
- **Site → MailUp**: `laviadelleterme_newsletter_cambiato` enqueues an **Action Scheduler** async job (bundled with
  WooCommerce, group `laviadelleterme`), so registration never waits on MailUp nor fails when it's down. The job reads
  the user's *current* consent, not the one at enqueue time, so the last choice wins. Name/surname go as
  `campo1`/`campo2` (MailUp's default fields), omitted when empty so they don't wipe existing values. Action Scheduler
  doesn't retry on its own: a failure reschedules the job in 1h, up to 3 attempts. Outcome is in user meta
  `laviadelleterme_mailup_stato`/`_esito`/`_data`, shown in a "MailUp" column in Utenti, and logged under source
  **`mailup-lvdt`** (WooCommerce → Status → Logs). Jobs are visible in Tools → Scheduled Actions.
- **Email / name changes**: `profile_update` (fires for Dettagli account, the wp-admin profile and any plugin calling
  `wp_update_user()`) re-enqueues the same job when the user is subscribed and the profile no longer matches user meta
  `laviadelleterme_mailup_contatto` — email/nome/cognome as sent on the last *successful* subscribe, deleted on a
  successful unsubscribe. It compares against that snapshot, not against `$old_user_data`, because first/last name are
  user meta and are already overwritten when `profile_update` fires (and `WP_User` reads meta lazily). WooCommerce calls
  `wp_update_user()` on every checkout, so without a real change nothing is sent. On an email change the job
  unsubscribes the snapshot's address first, then subscribes the new one; on a revocation it unsubscribes the
  snapshot's address, not the profile's, so changing email and revoking in the same save still removes the right
  contact. `xmlSubscribe` on an *already subscribed* contact returns 3 but **does** update `campo1`/`campo2` (verified
  on staging2, 2026-10-30), so no separate update call is needed. One Dettagli account save fires `profile_update`
  several times in the same request, and the snapshot is only written when the job runs, so each fire saw a mismatch
  and enqueued again (5 jobs per save): `laviadelleterme_mailup_accoda_job()` now skips the enqueue when an identical
  job is still **pending** — not when one is running, which may already have read the old data.
- **No double opt-in** (`confirm=0`, hardcoded — decided 2026-10-30): with it, a contact who never clicked the
  confirmation stayed "pending" in MailUp while the site said "Iscritto". The proof of consent is the site's history.
- **User deletion**: `delete_user` (fires before the row is gone) enqueues a separate job,
  `laviadelleterme_mailup_disiscrivi_email`, keyed on the **email** because the job runs after the user no longer
  exists; its outcome is only in the log. It uses the snapshot's address, and also fires for a user without consent who
  still has a snapshot (a revocation whose unsubscribe failed). The job does nothing if a user with that email exists
  again when it runs — retries come an hour apart, and on staging2 deleting a test user and re-registering with the same
  address is the normal flow; without the check the retry unsubscribed the new registration. The consent history is deleted with the user's meta.
- **MailUp → site**: the list's **Unsubscribe** webhook ends up calling
  `/wp-json/laviadelleterme/v1/mailup-disiscrizione?token=<TOKEN>&email=<address>` (GET or POST, token compared with
  `hash_equals`), which sets the consent to `no` with source `mailup`. That source is skipped by the sync, so nothing
  is sent back. Unknown emails get a 200 too (the list may hold contacts from elsewhere; an error would only make
  MailUp retry). In MailUp the token goes in the URL and `email` is a webhook parameter (field Email); webhooks are per
  list and arrive about a minute after the unsubscribe. **Each webhook takes one event source, so production has two
  identical Unsubscribe webhooks, `Recipient` (the contact's own action) and `Console` (done by hand in MailUp)**, both
  tested 2026-11-03. Without `Console`, a contact unsubscribed by hand stays subscribed on the site and the next
  name/email change re-subscribes them. **Don't add the `Api` source**: MailUp's docs say HTTP API calls can fire
  webhooks, and those are the calls this module makes, so a revocation could come back a minute later and undo a
  re-subscription made in the meantime. **Don't point a Subscribe webhook at this URL either**: the endpoint ignores the
  event type and always revokes. A subscribe from MailUp wouldn't count as consent anyway, since the site's history is
  the proof.
- **The webhook reaches the site through a Cloudflare Worker, not directly.** MailUp sends
  `User-Agent: Mozilla/5.0 (Windows NT 6.3; WOW64; rv:27.0) Gecko/20100101 Firefox/27.0`, and SiteGround's security
  layer closes the connection on that user-agent before WordPress and without a line in the access log — so a webhook
  that "does nothing" here shows no trace anywhere on the server. SiteGround confirmed the block and refused a whitelist
  by both IP and URL (2026-11-03). The Worker (one per environment, in the Cloudflare account, not in this repo) has a
  fixed destination, forwards the query string with its own user-agent and returns the status; WordPress still checks
  the token. Staging2's is `sparkling-brook-6216.francesco-zerbinato.workers.dev` (webhook on list 4), production's is
  `mailup-to-laviadellterme.francesco-zerbinato.workers.dev` (webhooks on list 2). If MailUp ever changes its user-agent, put the
  direct URL back and delete the Worker. Weak spot: if the Worker or the site is down, that unsubscribe may be lost in
  silence, so align periodically against MailUp's export.
- **Importing MailUp's unsubscribed contacts**: `importa-disiscritti-mailup.php` in the repo root (WP-CLI only, excluded
  from the deploy) marks as `no`, with source `importazione-mailup`, the users with no newsletter state found as
  `UNSUBSCRIBED` in a MailUp CSV. Without an argument it is a dry run; `esegui` writes. It never touches users who are
  subscribed on the site, only lists them, because the export has no unsubscribe date to tell which choice came last.
  It writes the meta directly, so nothing is sent to MailUp, and re-running it is safe. Delete the CSV from the server
  afterwards: it holds the whole list.
- **Configuration is per environment, in `wp-config.php`** (not in the repo — staging2 must point at a *test* list):
  `LAVIADELLETERME_MAILUP_HOST`, `_LIST`, `_LIST_GUID` (required for unsubscribe; all three needed or the sync is
  off and nothing is enqueued), optional `_GROUP`, `_WEBHOOK_TOKEN`.
- **Consents given while the sync was off** (constants missing) are not sent retroactively. To align them once:
  ```bash
  wp eval 'foreach ( get_users( array( "meta_key" => "laviadelleterme_newsletter", "meta_value" => "si", "fields" => "ID" ) ) as $id ) laviadelleterme_mailup_accoda( $id );'
  ```
- **Known gap (deliberately postponed)**: consent/history are not in WordPress's Tools → Export/Erase Personal Data.
- **Users without consent are never sent to MailUp**, not even to a separate list (discussed 2026-10-30): marketing
  email needs consent, and an email *asking* for consent counts as marketing for the Garante. The only exception would
  be "soft spam" (art. 130 c.4 Codice Privacy: buyers only, similar products, opt-out in the privacy notice at
  purchase) — if ever wanted, after a legal check of the checkout privacy notice, and in its own MailUp list.

### GA4 / Elementor Compatibility

`wp-content/themes/hello-theme-child-master/inc/ga4-elementor-compat.php` (listed in `functions.php`) provides fallbacks for GA4 events that rely on WooCommerce template hooks. Elementor Pro replaces the WC PHP template via `template_include`, so those hooks never fire on Elementor-built pages.

**Pattern**: hook `wp_footer` at priority 5 (before `print_tracking_calls` at priority 10), guard with `did_action('<wc_hook>') > 0` to avoid double-tracking on standard WC pages, then call `$event->track()` manually.

**Events with fallbacks:**

| Event | WC hook that breaks on Elementor | Guard |
|---|---|---|
| `view_item` | `woocommerce_after_single_product_summary` | `did_action('woocommerce_after_single_product_summary') > 0` |
| `view_item_list` | `woocommerce_product_loop_end` | `did_action('woocommerce_product_loop_end') > 0` |

`view_item_list` fallback reads products from `$wp_query->posts` — WordPress populates this regardless of Elementor.

**`select_item` cannot be fixed** — it injects click listeners on `.products .post-{id} a` (WC loop DOM); Elementor product widgets use a different DOM structure.

**Safe events (no fallback needed):** `view_cart`, `begin_checkout`, `add_*_info`, `view_account`, `view_order`, `view_sign_up` fire inside WC shortcodes Elementor embeds unchanged. All data/action events (`login`, `add_to_cart`, `purchase`, `refund`, etc.) have no template dependency.

**Note on `View_Item_Event.php`**: the hook was changed from `woocommerce_before_single_product` to `woocommerce_after_single_product_summary`. Both are inside the standard WC template and both are equally bypassed by Elementor; the compat guard uses the same hook the event now listens on.

### Thank You Page & Order-Pay Payment Status

`wp-content/themes/hello-theme-child-master/features/thankyou/thankyou.php` and `features/order-pay/order-pay.php` (both listed in `functions.php`) make the order-received and order-pay pages reflect the order's **actual** payment status instead of always looking successful.

**Why this matters**: `_booking_id` order item meta (see `Booking_Cart_Handler::add_booking_data_to_order_items`) is written at checkout time — before any payment happens — so its mere presence can't be used to mean "booking confirmed". Likewise the Elementor heading widget on the thank-you page has hardcoded text ("Pagamento") that used to be replaced with "Ordine ricevuto!" unconditionally.

**`laviadelleterme_order_is_confirmed( $order )`** (defined in `features/booking-status/booking-status.php`, shared with `thankyou.php` and used on order-pay too — it was called `laviadelleterme_thankyou_order_is_confirmed` while it lived in `thankyou.php`) is the single source of truth: `true` only for order status `processing`, `completed`, `booked`, `not-booked`. `booked`/`not-booked` are reached only by passing through `completed` first (see `Booking_Order_Status`), so plain `$order->is_paid()` is not enough — those two statuses aren't in WC's default paid-statuses list (they come from the Custom Order Status plugin — see "Custom Order Statuses" above).

Driven by that helper, `thankyou.php` conditionally:
- Rewrites the Elementor H1 to "Ordine ricevuto!" (confirmed) vs "Ordine in attesa di pagamento" (not confirmed). The `elementor/widget/render_content` filter that does this replaces only the text node that is *exactly* "Pagamento" (a plain `str_replace` also hit headings like "Metodo di Pagamento"), and it runs for guest orders too — it used to be gated on `is_user_logged_in()`, which left guest orders showing the raw hardcoded heading. The same filter also strips the Elementor text-editor subtitle containing "Completa il pagamento": doing it server-side replaced a `display:none` CSS rule plus a JS text match that made it flash on screen before disappearing.
- Overrides `woocommerce_thankyou_order_received_text` (the generic WC notice) when not confirmed.
- Shows a per-item badge: green "Prenotazione confermata", amber "Usa i codici per completare la prenotazione" (non-booking item, confirmed order), or red "In attesa di pagamento" (order not confirmed, checked first — takes priority over the `_booking_id` check). It hooks `woocommerce_order_item_meta_end`, which **also fires in the order-pay summary table**, so the badge appears on two pages and neither `thankyou/` nor `order-pay/` owns it: the hook, the gate and the CSS all live in **`booking-status/`** (`booking-status.php` + `booking-status.css`, enqueued for both pages). The badge markup uses the `.booking-status*` classes — they were prefixed `.thankyou-booking-status*` until the module was extracted. That hook is **not** a page hook, though: WooCommerce also fires it in `templates/emails/email-order-items.php` (so inside customer emails *and* the admin "New order" email, which goes out while the order is still unpaid — every line would read "In attesa di pagamento") and in `templates/order/order-details-item.php` (My Account → View order, where the badge CSS is not even loaded). `laviadelleterme_show_booking_status_badge()` is the gate: it requires `is_wc_endpoint_url('order-received') || is_checkout()` — the same two conditions that enqueue the CSS — and excludes `is_admin()`, `wp_doing_ajax()` (the `?wc-ajax=checkout` POST, where `is_checkout()` is true but the only output is the transactional emails) and the email item table, tracked by a flag set on `woocommerce_email_before/after_order_table`. That last flag is needed because with Stripe the `payment_complete` — and therefore the emails — can happen *during* the order-received request itself.
- Outputs a "Completa il pagamento" CTA box (`woocommerce_thankyou` hook) linking to `$order->get_checkout_payment_url()`, gated on `$order->needs_payment()` so it doesn't show for e.g. on-hold/BACS orders that don't need customer action.

**Mollie return-redirect vs. webhook race (client-side polling fix)**: even for a successful card payment, the customer's browser can land on the thank-you page *before* the order is actually marked paid. Mollie's plugin (`MolliePaymentGatewayHandler::getReturnRedirectUrlForOrder()`) queries Mollie's API on the browser's return trip only to decide *where* to redirect (order-received vs. back to order-pay on failure) — it does **not** update the WooCommerce order status there. The order status is only ever flipped by the separate, asynchronous Mollie webhook (`MollieOrderService::onWebhookAction()`, a different HTTP request sent by Mollie's servers, not the browser). If that webhook lands a moment after the browser's redirect, `thankyou.php` renders "in attesa di pagamento" for an order that is, in reality, already paid — confirmed via a real order's debug.log where `payment_complete`/status-transition logging all happened after the point the customer would have already been redirected. Fix: `thankyou.php` prints a small inline-JS polling snippet (`woocommerce_thankyou`, priority 20) **only** inside the same `! laviadelleterme_order_is_confirmed( $order ) && $order->needs_payment()` gate used by the CTA box above — so confirmed orders and orders that genuinely don't need action (e.g. BACS) get zero extra script/requests. It calls a new `wp_ajax(_nopriv)_laviadelleterme_check_order_confirmed` endpoint (validates `$order->key_is_valid()`, same check the Mollie webhook itself uses, to stop order-status enumeration) every 2.5s for up to ~30s (12 attempts), and does a single `location.reload()` the moment the order becomes confirmed. After ~30s with no change (e.g. a real, slow bank-transfer order) it stops polling and leaves the real "awaiting payment" state on screen — it does not loop forever.

`features/order-pay/order-pay.php` handles the retry-payment page itself. It detects the one validation failure that WooCommerce reports without redirecting — the terms-and-conditions checkbox left unticked (`woocommerce_pay` POSTed with an empty `terms`, so `$_POST` is still readable during the re-render) — and on that condition adds a `order-pay-terms-error` body class (styled red in `features/checkout/checkout.css`) plus a small inline `wp_footer` script that scrolls the row into view and focuses the checkbox (`focus({preventScroll:true})`, otherwise the browser's own jump cancels the smooth scroll); the class is removed on `change` once the box is ticked.

**Removed (do not re-add):** this file used to also hook `template_redirect` at priority 20 to print a generic "payment may still be pending, wait 10 minutes" notice on any `woocommerce_pay` POST that reached that priority. It existed for Mollie, which blocked creating a new payment while a previous one was still "active and non-cancellable" for the order and did so **silently** (no WC error, no JS error, plain 200). Neither environment runs Mollie any more, and the notice also fired on ordinary terms-validation failures, showing a second misleading message next to the real error.

**Checkout styling**: `features/checkout/checkout.css` (enqueued by `features/checkout/checkout.php` on `is_checkout()`) styles generic WooCommerce checkout markup — notice **positioning**, the `#payment` payment-methods list (Stripe card/UPE and Satispay), the terms checkbox, the place-order button, and the whole order-pay page layout. `is_checkout()` covers both the normal `/checkout/` page and the `/checkout/order-pay/…` retry page (same WC template). Note: `is_checkout_pay_page()` was tried first for a narrower, order-pay-only enqueue but the `<link>` tag never appeared in the rendered page on this Elementor setup — root cause not fully diagnosed (suspect the enqueue callback ran against a build of `functions.php` on the server that predated the change, since deploys here can be manual FTP uploads — see "Manual uploads" below); switching to the broader, well-established `is_checkout()` conditional resolved it.

**Scoping order-pay rules without a body class**: WordPress/WooCommerce give the order-pay page no distinguishing body class, so order-pay-only CSS is scoped on `form#order_review`. On the normal checkout page `#order_review` is a `div` and its table carries `.woocommerce-checkout-review-order-table`; on order-pay it is a `form` with a plain `table.shop_table`. `body.woocommerce-checkout form#order_review` therefore matches order-pay only — and `body.woocommerce-checkout:has(form#order_review)` extends that scoping to ancestors (used to widen the notices to match the two-column form).

**order-pay two-column desktop layout (≥1024px)**: the form's direct children are flat siblings with no wrapper — `table.shop_table`, `#wc-stripe-express-checkout-element`, the "— OPPURE —" separator, `#payment` — so the two columns are built by assigning grid columns to the children directly: summary table left, everything payment-related right. The non-obvious part is `grid-template-rows: auto auto 1fr` plus `grid-row: 1 / -1` on the table. Placing the table in row 1 only would make row 1 as tall as the table and open a gap between the wallet buttons and the separator in the other column; spanning it across rows without an elastic last row would distribute the excess height *between* those rows instead. With the last row at `1fr` all slack lands there. Rows stay at zero height when the Stripe wallet buttons are absent (Satispay-only order, or Apple Pay unavailable on the device), so the layout survives missing children. `#wc-stripe-express-checkout-element` also carries an inline `clear: both` that must be overridden with `clear: none !important` inside the grid.

**Terms checkbox label markup**: inside `label.checkbox` the `<input>`, the `<span>` with the text, and `<abbr class="required">*</abbr>` are **siblings**. Do not use `display: flex` on that label — it turns the three into separate flex items and strands the asterisk at the end of the row. Keep inline flow and align the enlarged checkbox with `vertical-align`.

**Stripe UPE card field — what is and isn't stylable from this repo**: the card field is an iframe, so its *contents* are cross-origin. The visible border/padding around the inputs is drawn by Stripe from an `appearance` object, and the gateway derives that object in the browser from the computed style of a hidden sampler input — `upeThemeInputSelector: "#wc-stripe-hidden-style-input"` in `build/upe-classic.js`, printed by `class-wc-stripe-upe-payment-gateway.php`. **To restyle the fields inside the iframe, style `#wc-stripe-hidden-style-input`** (since 2026-11-11 it copies the shape of the Elementor Checkout widget's billing fields — no border, square corners, 16px padding, Muli 1rem, black — but filled white instead of `#F1F1F1`, because the `.payment_box` around the card is itself `#F1F1F1`; it cannot read the widget's values, so realign it by hand if those change) — done in `features/checkout/stripe-upe-appearance.css` (enqueued site-wide alongside `wc-notices.css`, because the sampler input is printed on checkout, order-pay *and* the account's add-payment-method page). The properties the JS copies into `.Input` are `color`, every `padding*`, the font set, the full border set (width/color/style + per-corner radius), `outline`, `backgroundColor` and `boxShadow` — anything else set on that input is ignored. Use hex, not `rgba()`: the value is replayed inside the iframe where the backdrop is Stripe's, not the `.payment_box` tint, so a translucent colour lands differently than it looks here. Custom properties on that input are fine — the gateway reads `getComputedStyle`, which resolves them, so `border-radius: var(--lvdt-radius-sm)` reaches the iframe as `3px`. Related selectors the same JS reads: `upeThemeLabelSelector`, `upeThemeTextSelectors`, and `backgroundSelectors` (`.woocommerce-PaymentBox`, `.payment_box`, `#payment`, `body`). On plugin **10.8.5** the old appearance transients (`wc_stripe_appearance`, `wc_stripe_blocks_appearance`) are **deprecated and unused** — `save_appearance_ajax()` / `clear_appearance_transients()` are `wc_deprecated_function` stubs, appearance is computed client-side on every load — so there is no cache to flush after changing that CSS.

**`.wc-stripe-upe-element` keeps `padding: 4px` on purpose.** Stripe wraps the iframe in `div.__PrivateStripeElement` with `margin: -4px 0 !important` and gives the iframe `margin: -4px; width: calc(100% + 8px)` — deliberate bleed so the focus ring isn't clipped. Without the 4px compensation on the container the card field visibly overhangs the rest of the column by 4px per side. Do not "fix" it by zeroing the iframe's margin/width instead: those two inline values lack `!important` so an `!important` rule *would* win, but the iframe also has `overflow: hidden !important`, so the focus outline gets clipped. The wrapper div itself cannot be overridden at all — its inline declarations are `!important`, and an important declaration in a `style` attribute beats an important rule from any stylesheet — but it draws nothing (`border-style: none`, `background: transparent`, `padding: 0`), so there is never a reason to try.

**`--lvdt-button-*` must be declared on `body`, not only `:root`.** They hold the shared button look and resolve
Elementor's kit globals (`--e-global-color-*`), which Elementor prints in the `.elementor-kit-NNN` rule — and that class
sits on `<body>`, not on `html`. A `var()` inside a custom property is resolved in the scope where the custom property
is *declared*, so on `:root` the kit global is undefined and `--lvdt-button-bg` becomes guaranteed-invalid: `background`
falls back to transparent and `border-color` to `currentColor`, while `--lvdt-button-color` survives via its own `#fff`
fallback — a white button on nothing. That was the live symptom on the "added to cart" notice. The block is therefore
declared on `:root, body` and both kit colors carry an explicit hex fallback (kit global IDs are not stable across
installs). The notice button takes only *form* from these variables (family, weight, radius, uppercase), not colour, and at a
reduced scale — `0.9rem` / `0.55rem 1.25rem 0.65rem` instead of the full-page `1.3rem` / `0.9rem 2rem 1.1rem` — because
a notice is a compact strip whose own text sits at `0.95rem`. Its colours come from the notice's own type instead: see
the `--lvdt-notice-color` note under WooCommerce notices below.

**Corner radii come from the `--lvdt-radius-*` scale in `style.css` — never write a literal.** Three steps, one per
visual weight: `--lvdt-radius-sm` (3px) for controls — buttons, text inputs, the nav promo button, and the Stripe
sampler input; `--lvdt-radius-md` (10px) for messages and rows — WooCommerce notices, table rows, list items, the terms
error box; `--lvdt-radius-lg` (12px) for containers — the order-pay `shop_table`, the order/customer detail cards, the
payment-method items, the thank-you CTA box. Before this there were seven different literals (3, 5, 6, 8, 10, 12, 14px)
scattered across nine files with no meaning attached to the differences. `--lvdt-button-radius` is gone: the button is
simply the `sm` step. Deliberately **outside** the scale are shapes rather than sizes, left as literals and commented as
such: the `20px` pills (`.booking-status`, `.product-quantity`, `.wc-item-meta li`, `.codici-count`) and the `50%`
circle of `.booking-status__dot`.

**Keyboard focus ring (since 2026-12-11, `scss/style.scss`).** Hello Elementor's `reset.css` already draws a focus
ring (2px black outline, 2px offset, 4px white `box-shadow` halo), but on this site it arrived broken: Elementor's
`.elementor a { box-shadow: none }` strips the halo, and Elementor buttons' `transition: all .3s` made the ring
animate in from the browser default (3px in the text colour — white on the blue buttons, so for 0.3s nothing was
visible). The theme redraws the same ring in **`--lvdt-focus-color` (`c.$focus-ring`, `#004161`, a dark Blu Terme)**
with the halo restored, on Hello's own selector list prefixed with `body` — (0,1,2), one step above Hello and
`.elementor a`. Pure `#0074A0` would vanish on the blue band (1:1); the dark blue + white halo clears 3:1 on white,
blue and turquoise (contrasts in `_colors.scss`). To stop the animation, colour, width and offset are also set on
`a`/`button` **at rest** (with `outline-style: none` they draw nothing), so focus only flips the style, which doesn't
interpolate. **Not on inputs at rest**: Stripe copies the hidden sampler input's `outline` into the card iframe.
**Known, not fixed in CSS:** on Elementor form buttons whose widget sets an explicit "Normal" text colour (the
registration forms: the login page 93082 and Checkout 960), keyboard focus shows white text on white — the kit's `button:focus` colours (white bg, blue text) lose to the
widget's per-element rest colour, and Elementor emits a per-element rule only for `:hover`. Mouse hover is fine. Fix
in the editor by clearing that text colour so the kit governs; no generic CSS can know each form's hover colours.

**The shared button rules are a default, not the last word — never `!important` them.** Everything the site's own
Elementor widgets are styled with must be able to win, because the user styles the checkout button from the Elementor
editor and that emits per-element rules like
`.elementor-960 .elementor-element.elementor-element-58efafa #payment #place_order`. So the rules that apply
`--lvdt-button-*` carry no `!important` and only as much specificity as it takes to beat `woocommerce.css`:
`body.woocommerce-checkout #place_order` (1,1,1) — one ID outranks the three classes of
`.woocommerce button.button.alt` — and `body .woocommerce-message a.button` (0,2,2), one step above
`.woocommerce a.button`. Two `color: inherit !important` normalizations that used to force the buttons to answer with
`!important` of their own now exclude them by selector instead: `.woocommerce-order *:not(.booking-status)` also
excludes `:not(.thankyou-complete-payment__button)`, and the notice link rule is `a:not(.button)`. The one deliberate
exception is the global `button.woocommerce-Button` block in `style.css`, which keeps `!important` because the rule it
must beat has three classes against its one, and buying that back with `.button` + a `.woocommerce` ancestor would make
it fail silently if a WooCommerce template ever changes those classes; no Elementor rule competes there today. Note
that Elementor overriding only `background-color` leaves our `border-color` on the old value — set the border in the
editor too.

**WooCommerce notices are styled site-wide in `features/global/wc-notices.css`** — appearance only (colors, borders, radius, spacing); per-page width/centering stays in the page's own stylesheet. The reason it is one global file keyed on the *type* class rather than on a wrapper: WooCommerce prints the same three notice types under at least three different wrappers — `.woocommerce-notices-wrapper > div.woocommerce-info` (cart, order-pay, my-account), `.woocommerce-NoticeGroup > div[role=alert] > ul.woocommerce-error > li` (checkout validation, incl. AJAX), and bare `ul.woocommerce-message`. Styling a wrapper leaves the other forms unstyled, which is exactly what happened when the rules lived under `.woocommerce-notices-wrapper` in `checkout.css` and checkout validation errors came out raw. Always target `.woocommerce-error` / `.woocommerce-info` / `.woocommerce-message` directly — but with the type class **written twice and prefixed with `body`** (`body .woocommerce-info.woocommerce-info`). Elementor Pro's Checkout widget ships `.elementor-widget-woocommerce-checkout-page .woocommerce-info { background-color: transparent; border-top-color: transparent; … }`, two classes (0,2,0) against the one class (0,1,0) of a plain type selector, so on the checkout page the notices lost their tint and top border. The repeated class buys (0,2,0) and `body` the deciding element, (0,2,1), with no dependency on a wrapper or a body class — the notices appear in too many contexts for either to be reliable. That level still sits below Elementor's per-element rules (at least (0,4,0)), so anything set by hand in the editor keeps winning, which is why this is done with specificity and not `!important`. Two mechanics: `padding`/`margin`/`list-style` need `!important` because `woocommerce.css` declares them `!important` too, and the `::before` icon must be hidden since WooCommerce positions it with a large asymmetric `padding-left`. Palette (now in `scss/_colors.scss`): text red `#a51616` (until 2026-11-13 `#8e1414`), amber `#7a4100`, green `#14663d` on a **0.18** tint of the same hue, with the border in that hue at **full strength** and a 4px left accent bar (width only — there is no separate `border-left-color` any more). The tint was 0.10-0.12 and the border a 0.35 alpha of the hue: that border measured ~1.4:1 against white, i.e. invisible, which is what made the notices look like they dissolved into the page. Full strength puts the three borders at 3.1:1-5.7:1, over the 3:1 WCAG floor for non-text elements, and 0.18 is the most tint the text can take before contrast suffers — it still leaves the three between 5.7:1 and 6.7:1. Those text values were **darkened for contrast** — the earlier `#a05800` / `#1a7a4a` sat around 4.3:1 on their own tinted background, under the 4.5:1 WCAG AA floor for normal text, and read as washed out. `features/booking-status/booking-status.css` now uses the same darkened trio (it kept the lighter one until the 2026-08-25 audit); its dot colours stay at full strength since they are not text. Its **borders differ on purpose**: they are the full-strength *dot* colour (`#22a064` / `#dc7800` / `#c81e1e`, 3.1:1-5.7:1 on white) over a 0.1 tint, not the dark text colour the notices use — on a small pill a dark perimeter would outweigh the message. Until 2026-11-11 they were a 0.25-0.3 alpha of the hue, ~1.4:1, the same invisible border the notices had before 2026-08-26. **The button inside a notice is outlined in the notice's own colour**, not the site blue: transparent background (the
notice tint shows through), border and text in that type's dark text colour, and on hover the colour fills the
background with white text. The blue took over the strip — a colour foreign to the message, on a tint of another hue,
outweighing the text that should be read first. Each type block publishes its colour as `--lvdt-notice-color`, a custom
property that inherits down to the button, so there is one button rule instead of three; it falls back to
`--lvdt-button-bg` for a notice with no recognised type class. Contrast: at rest the text is the notice's own text
colour (already ≥4.5:1 on its tint) and the border is full-strength (≥3:1); on hover white sits between 6.9:1 and 8.7:1
on the three colours. Do not add per-page notice color or font-size overrides — a `body.woocommerce-lost-password .woocommerce-message { font-size: 1.2rem !important }` rule in `style.css` was removed for this reason.

**Payment method list markup gotcha**: each `<li class="wc_payment_method">` (rendered via WC's standard `woocommerce_payment_methods_list` markup — gateway-agnostic) contains `<input type="radio">`, `<label>`, and — for gateways with inline fields like a credit card element — a `.payment_box` div, all as **siblings**, not nested inside the label. Styling the `<li>` as `display: flex; align-items: center; flex-wrap: wrap` with the radio `flex-shrink: 0`, the label `flex: 1 1 auto`, and `.payment_box { flex: 1 0 100%; }` (forcing it onto its own full-width row) is required — without `flex-wrap: wrap` + the `.payment_box` flex-basis, it renders inline after the label instead of below it. Content **inside** hosted payment-field iframes (Mollie Components, Stripe Elements/UPE) is cross-origin and not stylable via this repo's CSS at all — that requires changing the `styles`/appearance params the gateway's own JS passes when creating those components.

**Both environments now run Stripe + `woo-satispay`**: staging2 (`staging2.laviadelleterme.it`) used to be configured with the **Mollie** WooCommerce plugin while production ran Stripe, but staging2 has since been switched over, so both now use **Stripe** (UPE, `payment_method_stripe`, `.wc-stripe-upe-element`, plus the express-checkout wallet buttons `#wc-stripe-express-checkout-element*`) for cards and the separate **`woo-satispay`** plugin (`payment_method_satispay`, plain `<img>` with no class) for Satispay. All Mollie-specific code has been removed from the theme — don't re-add `.mollie-*` selectors or Mollie-conditional logic. `features/checkout/checkout.css` selectors are still deliberately kept as generic as possible (core WC classes over gateway-specific ones): the icon-sizing rule, for instance, is a plain `label img` match rather than a gateway class, so it covers `woo-satispay`'s unclassed logo. Older Mollie debug findings recorded above (e.g. the silently blocked payment retry) are kept as history only — they describe a plugin neither environment runs any more.

### Satispay: recovery when the customer cancels

`wp-content/themes/hello-theme-child-master/features/satispay/satispay.php` (listed in `functions.php`) patches the third-party `woo-satispay` plugin **from the outside** — it hooks `woocommerce_api_wc_gateway_satispay` at **priority 5**, i.e. before the plugin's own `WC_Satispay::gateway_api()` handler (priority 10, registered in the gateway constructor), and `exit`s on the branches it handles while `return`ing on the branches the plugin should still handle. Never edit `wp-content/plugins/woo-satispay/` directly — it is a third-party plugin and any change there is lost on update; use this same hook-earlier-and-exit pattern for further Satispay patches.

**What was broken in the plugin** (`wc-satispay.php`):
- `process_payment()` sets the order to `wc-on-hold` the moment a payment is *initiated*, before any confirmation (this is also what makes WooCommerce send the admin "New order" email before anything is paid — pre-existing behavior, not introduced by this module).
- On return (`?wc-api=wc_gateway_satispay&action=redirect`), `Payment::get()` is called with **no try/catch**. `Request::request()` (`satispay-sdk/lib/Request.php`) throws a plain `\Exception` on any non-2xx response — including the very common `Unauthorized` — so an uncaught throw here is a PHP fatal: the blank page the customer saw on returning from the app.
- When the payment is not `ACCEPTED` the plugin cancels it Satispay-side and redirects to `WC()->cart->get_checkout_url()`, leaving the order in `on-hold`; the async `action=callback` with `CANCELED` (and the `finalize_orders()` cron) then sets `wc-cancelled`. **`cancelled` is not a payable status** — `needs_payment()` only accepts `pending`/`failed` — so the order became permanently unrecoverable and the customer could not switch to card.

**What the module does instead**: wraps every SDK call in try/catch; on any non-`ACCEPTED` return it cancels the payment Satispay-side (as the plugin did), restores the order to **`pending`** with an order note, clears `satispay_payment_id` from the WC session, adds a `wc_add_notice`, and redirects to `$order->get_checkout_payment_url()` (the order-pay page) rather than the checkout — the order already carries the booking item meta, so re-doing checkout is both unnecessary and lossy. The `callback` branch intercepts `CANCELED` for the same reason (otherwise the async callback would cancel the order while the customer is retrying) and replicates `payment_complete()` for `ACCEPTED` so behavior does not depend on hook ordering. `restore_payable_status()` never touches an order already paid — and "paid" here means **`$order->get_date_paid()`**, not `wc_get_is_paid_statuses()`: that list is only `('processing','completed')` and does not include the custom `booked` / `not-booked`, so with the status check alone a late `CANCELED` callback from the abandoned attempt would push an order back to `pending` after it had been paid by card, synced to TermeGest and given its license codes. It also clears the order's `transaction_id`, otherwise the plugin's own `wc_satispay_finalize_orders_event` cron (every 4h, gated by the "Finalize unhandled payments" setting) picks up exactly the `wc-pending` orders created 1–4h ago whose Satispay payment is `CANCELED` and sets them back to `wc-cancelled` — re-creating the unrecoverable state this module exists to prevent. `pending` was chosen over `failed` because it sends no email to customer or admin and matches the "in attesa di pagamento" wording used in `thankyou.php`.

**Debugging**: every branch logs to `wc_get_logger()` with source **`satispay-lvdt`** — WooCommerce → Status → Logs.

**Activation code is per-environment**: staging2 needs its **own** Satispay activation code. Credentials cloned into the staging DB from production fail with `Unauthorized, request id: …` on `Payment::create()`, surfaced as a checkout notice. Gotcha in the plugin's `process_admin_options()`: keys are regenerated **only when the activation code string changes** — re-saving the same code, or toggling only the Sandbox checkbox, does not re-authenticate. To force it: clear the Activation Code field → Save (this wipes `keyId`/`privateKey`/`publicKey`) → paste the new code → Save. Sandbox mode needs a sandbox account's code; production mode needs the production code with Sandbox off — the two cannot be crossed.

### Ambiente (staging vs produzione)

**Ogni ambiente dichiara `WP_ENVIRONMENT_TYPE` nel proprio `wp-config.php`**: `'production'` la produzione (dal
2026-11-11), `'staging'` staging2 (riga aggiunta dal sistema di staging di SiteGround), `'local'` l'ambiente DDEV.
Il plugin non ne mette piu' un default (fino al 2026-12-11 definiva `'staging'` sui siti che non la dichiaravano):
se un giorno la riga sparisse da un wp-config, WordPress varrebbe `'production'`.

**Dal 2026-12-11 il codice del plugin non sceglie piu' niente in base all'ambiente.**
- `Booking_Redirect` ha **una sola mappa** categoria TermeGest → product/variation ID, `$product_config`. Fino a quella
  data c'era anche `$product_config_staging`, che differiva solo per `v3` (93933 su staging, 109134 in produzione).
  Non serve piu' perche' staging2 e l'ambiente locale sono copie del DB di produzione (vedi "Riallineare staging2"
  sotto). Una voce con `product_id` vuoto vale "categoria non mappata" e ferma il redirect prima di passare `null` a
  `wc_get_product()`.
- La simulazione di TermeGest (`TermeGest_API::is_simulated()`) vale sempre in `'local'` e, altrove, solo con
  **`define( 'SKIANET_TERMEGEST_SIMULATO', true );`** nel wp-config, che oggi c'e' solo su staging2. **Non va legata a
  `'staging'`**: spegnere le vendite verso TermeGest dev'essere una scelta esplicita, non l'effetto di come un ambiente
  si dichiara (WordPress e altri plugin leggono quel valore, e un wp-config copiato se lo porta dietro).

### Configurazione del sito

Marchio (footer delle email WooCommerce, firma dell'email coupon), destinatario admin dell'email coupon, immagine di
intestazione del PDF (`assets/img/`, letta da `LOGO_TERME_PATH`, che il wp-config puo' sovrascrivere), colore del
titolo del PDF (`#0074A0`, come i link delle email), blocco "link utili" dell'email coupon, variazioni per cui quel
blocco non si mostra e chiave TermeGest di `setVenduto` stanno in un solo posto: `skianet_site()` in
`includes/site-config.php`. Il link al regolamento e il destinatario admin dell'email di conferma prenotazione
restano invece in `Booking_Email_Notification`.

**Avvisi allo staff (dal 2026-12-18): sempre `skianet_mail_staff()`, mai `wp_mail( get_option( 'admin_email' ) … )`.**
Codici esauriti, scorta bassa e prenotazioni non create su TermeGest vanno a `skianet_site()['admin_email']`
(biglietti@, scelto dall'utente il 2026-12-18; fino ad allora andavano all'`admin_email` di WordPress, info@). Il
destinatario lo sceglie `skianet_staff_email()` in base all'ambiente:
- in produzione e in locale (Mailpit) biglietti@;
- altrove, cioe' su staging2, solo l'indirizzo della costante `SKIANET_EMAIL_STAFF` del wp-config. Senza costante
  l'avviso non parte e resta una riga nel log `skianet-staff`. Il motivo: staging2 spedisce davvero (WP Mail SMTP
  acceso) e ha 20 codici finti per prodotto, quindi ogni ordine di prova manderebbe "Codici in esaurimento" alla
  casella vera del cliente.

Le copie admin manuali (azioni d'ordine "… To Admin") non passano da qui: quella del coupon va a
`skianet_site()['admin_email']`, quella della conferma di prenotazione al Gmail dello sviluppatore.

**Questo repo e' solo per laviadelleterme** (deciso il 2026-12-11). Dal 2026-11-12 al 2026-12-11 il plugin aveva anche
un profilo per un secondo sito, scelto con la costante `SKIANET_SITE`, e un flag `bookings` per spegnere le
prenotazioni. Sono stati tolti: quel sito si gestisce nel suo progetto. Non reintrodurre profili o costanti per altri
siti qui.

**In programma (2026-12-18): il plugin in un repo suo, su tre siti.** Il plugin deve girare anche su termeshop.com e
pro.laviadelleterme.it. Lo stesso codice uscira' da questo repo e diventera' un submodule. Le differenze fra i siti
staranno in una pagina di opzioni e le chiavi nel wp-config, senza profili nel codice. `booked`, `not-booked` e
`coupon-sent` li registrera' il plugin stesso, senza Addify Custom Order Status. Finche' il piano non e' fatto vale
quanto scritto sopra. Il piano e' in `design/plugin-condiviso/piano-implementazione.md`.

### Design di riferimento (Figma)

Il sito si basa sul file Figma "La Via Delle Terme". Si lavora sulla **copia**
`https://www.figma.com/design/FlyQDNT8ssNCelec1vBdvk/La-Via-Delle-Terme` (fileKey `FlyQDNT8ssNCelec1vBdvk`):
l'originale (`fibD45pm3JDCaqYurbu0Wg`) non e' leggibile dall'MCP Figma, che vuole accesso da editor anche solo per
leggere. Le due copie non si sincronizzano: una modifica fatta sull'originale va riportata a mano.

Il 2026-12-09 nella copia e' stato costruito un design system. I mockup sono desktop a 1440px (non ci sono frame
mobile) e lo stesso giorno sono stati divisi **per percorso dell'utente**, una pagina Figma ciascuno, con le schermate
in fila da sinistra a destra nell'ordine in cui l'utente le attraversa:
- `Istituzionali`: Home, Chi siamo, Contatti.
- `Strutture`: Strutture (l'elenco), poi una pagina per struttura (Terme di Genova, Monterosa SPA, Terme di
  Saint-Vincent), rifatte il 2026-12-09 sul sito vero. L'elenco sul sito non esiste: nel menu "Strutture" è solo
  una tendina senza link e `/strutture/` dà 404. L'utente ha deciso di tenerlo come pagina del design. Ha le tre
  card "Centri Benessere", con nomi, testi e foto di testata delle pagine vere. I blocchi "Hotel" e "Affittacamere"
  sono stati tolti perché sul sito non esistono.
- `Prenota`: Prenota, Prenotazione – scelta data, Prenotazione – compilato, Prenotazione – pagina prodotto.
- `Regala`: Regala, Promozioni, Regala – pagina prodotto, Regala – pagina prodotto, opzione scelta (fino al
  2026-12-09 si chiamavano "Prodotto" e "Prodotto2": è la pagina del coupon senza modulo di prenotazione).
- `Carrello, checkout e account`: Carrello, Checkout, Login e registrazione, Il mio account.
  Sono le schermate in comune fra i percorsi Prenota e Regala. Il mini carrello non sta qui: si apre dal Menù su
  qualunque pagina, quindi dal 2026-12-09 e' un componente globale (vedi sotto).

Dopo un divisore vengono le due pagine del design system:
- `Fondamenta` mostra i campioni di colori, testi, spaziature, raggi e ombre, collegati ai valori veri.
- `Componenti` raccoglie i componenti in sei sezioni: Navigazione, Pulsanti, Form, Card e blocchi, Carrello, Sezioni.

`Page 1` non esiste più: conteneva tutti i mockup in un'unica fila, senza un ordine.

**Le variabili rispecchiano il tema.** Sono in tre collezioni:
- `Primitivi`: i valori grezzi, nascosti dai menu di Figma.
- `Colori`: i colori per ruolo, divisi in `sfondo/`, `testo/`, `bordo/` e `stato/`.
- `Dimensioni`: le spaziature `spazio/4…80` e i raggi `raggio/sm|md|lg`.

Le corrispondenze con il codice:
- Il blu e' `#0074A0` (`--lvdt-button-bg`) e il grigio del testo e' `#424242` (`c.$grey`).
- I colori di stato e i loro testi sono quelli di `scss/_colors.scss`.
- I raggi 3/10/12 sono la scala `--lvdt-radius-*`.

Ogni variabile riporta nel *code syntax* WEB il nome usato dal tema (`c.$red-text`, `var(--lvdt-radius-sm)`, …):
**se cambia un valore in `scss/`, va cambiato anche nella variabile Figma**, e viceversa. Nei mockup i grigi
`#4D4D4D` e `#000` sono stati unificati su `#424242` e il raggio di 2px dei campi e' diventato 3px, come nel codice.

**I componenti seguono le parti del sito:**
- Pulsanti: `Button` e `Button_Dark`, con l'etichetta nella proprieta' `Text`. `Button` ha anche lo stato
  `Disabled`.
- Form: `Campo di testo` e `Checkbox` (casella da 20px). `Campo di testo` ha **uno stile solo** dal 2026-12-14:
  fondo bianco (`sfondo/pagina`), bordo 1px `bordo/tenue` (#8C8C8C, 3,4:1 sul bianco, sopra la soglia WCAG 3:1 dei
  controlli), raggio `raggio/sm`, alto 56, testo a 16px. La proprietà `Stato` ha sei valori:
  - Default;
  - Hover: bordo `bordo/campo`;
  - Focus: bordo 2px `bordo/brand` e cursore;
  - Compilato;
  - Errore: bordo 2px `stato/errore`;
  - Disabilitato: `sfondo/tenue`, `bordo/leggero` e testo secondario.

  `Campo con etichetta` dal 2026-12-14 è un set con `Messaggio` = Nessuno / Aiuto / Errore. Il messaggio sta sotto il
  campo e il testo si cambia con le proprietà `Testo aiuto` / `Testo errore`. I 36 mockup sono su Nessuno. La nota
  "Note – stati del campo" nella sezione Form spiega gli stati. Spiega anche quelli lasciati fuori apposta:
  - il campo valido verde (`.woocommerce-validated`), da neutralizzare;
  - l'autocompilazione azzurra di Chrome, da riportare al bianco;
  - la sola lettura.

  Prima c'era la proprietà `Stile`, con tre valori:
  `Bordato` (bordo `#424242`, alto 46), `Checkout` (grigio pieno `#F1F1F1` senza bordo, come il widget Checkout di
  Elementor) e `Su grigio` (per i campi carta). L'utente ha scelto il bordo sottile fra quattro proposte (frame
  "Proposta input – confronto" sotto la fila della pagina `Carrello, checkout e account`). Il bordo **non** usa
  `bordo/campo` (#424242), che resta su checkbox, voci di menu, pulsanti social e stepper.
- Card: `Card prodotto` (Regala, Promozioni, "Completa la tua esperienza") e `Card destinazione – foto`
  (Home, Chi siamo, Strutture).
- `Hero di pagina`: la testata delle pagine interne.
- `Notice` (Successo, Errore, Info), disegnato come `wc-notices.css` dal 2026-12-14: tinta 0,18, bordo pieno con la
  barra di 4px, niente icona, pulsante contornato nel colore del tipo. Va a capo da solo: su mobile il pulsante
  scende sotto il testo.
- `Riepilogo carrello`: il riquadro "Totale carrello".
- Menu, footer, newsletter e il blocco Destinazioni, che erano gia' componenti.
- `Footer` e `Footer mobile` (rifatti il 2026-12-15, **qui il Figma è avanti rispetto al sito**): fondo `sfondo/grigio`,
  logo a colori, telefono una volta sola, colonne Strutture / Prenota e regala / Informazioni, poi società e link legali.
  Fiere e ADAVA, che prima occupavano metà footer, sono le ultime due voci di Informazioni. Scelto dall'utente fra
  quattro proposte (https://claude.ai/artifact/DXEkSdXUNMhqk6kL9Pwvzc). Dal 2026-12-16 è pronto come template in
  `design/footer/`. È su staging2 (incollato dentro il 91, "Footer_ITA"); la produzione ha ancora il vecchio, in attesa
  dell'ok del cliente.
  Le voci di Prenota e regala: "Prenota una giornata" (`/prenota/`), "Regala un ingresso" (`/shop/`), "Hai già un
  coupon? Usalo qui" (`termegest.it/prenota.aspx`). Disponibilità e promozioni tolte su richiesta dell'utente.
- `Newsletter` e `Newsletter mobile` (dal 2026-12-14, review `design/review-figma/2026-12-14-newsletter.md`):
  set con `Stato` = Default / Invio / Errore / Errore servizio / Conferma inviata / Già iscritto, fondo
  `sfondo/pagina` (era `sfondo/grigio` fino al 2026-12-15: sotto c'è il footer grigio), pulsante blu, Nome e Cognome facoltativi affiancati anche su mobile + Email, casella con il testo di
  `LAVIADELLETERME_NEWSLETTER_TESTO`. **Sul sito il form non esiste ancora**: deciso che chi non ha un account si
  iscrive su MailUp con double opt-in (`confirm=1` solo per questo form), perché il sito non ha dove salvare il suo
  consenso.
- `Mini carrello`, nella sezione Navigazione accanto al `Menù`: il pannello laterale del Menu Cart
  (`features/global/mini-cart.css`). Accanto c'e' l'esempio "mini carrello aperto sopra una pagina", con il velo.
- Sezione `Account e checkout`: `Badge stato` (come `.booking-status`), `Voce menu account`, `Campo con etichetta`,
  `Metodo di pagamento` (con i campi carta se selezionato), `Voce mini carrello`, `Riga ordine`, `Pulsante social`
  e `Pulsante wallet`.

I mockup Checkout, Il mio account e Login e registrazione (e l'esempio del mini carrello) sono composti in auto-layout con
istanze di questi componenti.

**Carrello, checkout e account** (rivisti il 2026-12-14 dopo la review
`design/review-figma/2026-12-14-carrello-checkout-account.md`: **qui il Figma è avanti rispetto al sito**).
- La riga prenotazione ha la quantità fissa e i dati Struttura / Data / Orario / Persone. Quella del coupon ha il
  selettore − / +. I prezzi sono quelli veri (Mezza giornata €59,00, massaggio €75,00).
- `testo/secondario` è `#6b6b6b` (primitivo `grigio/600`), non più `#8c8c8c` che non passava il contrasto.
- Le tinte di stato sono variabili: `sfondo/…-badge` (0,1) e `sfondo/…-notice` (0,18).
- `Pulsante wallet` è un set `Stato` = Attivo / Bloccato. Il checkout con prenotazione mostra i wallet bloccati con
  la riga che rimanda alla dichiarazione di idoneità. `Checkout – soli coupon, carta salvata` è la variante senza
  dichiarazione.
- Ci sono in più `Carrello – vuoto`, `Il mio account – Dettaglio ordine` e `– Dettagli account`. Sulla pagina
  `Mobile` ci sono Checkout, Login e registrazione, Il mio account e Mini carrello vuoto.
- Le modifiche al codice che servono sono elencate in fondo alla review: orario nel carrello, "Fascia ID" nascosto,
  messaggio visibile per i wallet bloccati, ecc.
- I campi sono bianchi con il bordo sottile (vedi `Campo di testo` sopra). Il sito è ancora grigio. Per portarlo
  sul sito vanno cambiati:
  - lo stile dei campi nel widget Checkout di Elementor (pagina 960) e nei form di login e account;
  - l'input campione di Stripe in `scss/features/checkout/stripe-upe-appearance.scss`, aggiungendo il bordo;
  - il bordo `#ddd` di `booking-form.css` nel plugin.

**Accesso e registrazione a passi** (2026-12-16, solo in Figma, **da approvare col cliente**). Regola dell'utente: chi
compra deve accedere o registrarsi, e nessun pagamento (carta, wallet, Satispay) si vede prima che abbia scelto la
password e sia entrato. Niente ordini ospite né password generate. Il percorso è email (o Google) → password, oppure
scelta della password se l'email è nuova → checkout, dove si chiedono nome, cognome e indirizzo. Le schermate sono in
fila a y=3000 sulla pagina `Carrello, checkout e account` e a y=12000 su `Mobile`; il componente è `Pannello accesso`
(`4318:1532`), nella sezione `Accesso`. Sostituiranno `Login e registrazione` e la sua versione mobile. Il piano per il
codice è in `design/accesso/piano-implementazione.md`. **Il suo passo 0 è urgente e non aspetta il cliente**: i form di
registrazione Elementor salvano la password in chiaro negli invii.

**Prenotazione** (rifatta il 2026-12-09 sul sito vero, poi ridisegnata lo stesso giorno: **il Figma qui e' avanti
rispetto al sito**). La pagina `Prenota` ha quattro schermate in fila:
- `Prenota`: la pagina `/prenota/`, che e' gia' il primo passo del form. Ha tre `Card struttura – prenota` con le foto
  delle strutture, al posto delle due card con foto generiche, e ogni card porta al form con la struttura gia' scelta.
  Poi c'e' il riquadro secondario "Hai gia' un coupon o un Gold Ticket?", che dice che si apre su termegest.it, e in
  fondo "Buono a sapersi" (bambini, annullamento entro 48 ore, coupon regalo).
- `Prenotazione – scelta data`: il form appena aperto. Il titolo nomina la struttura ("Prenota a Terme di Genova") e
  lo STEP 1 non e' piu' la lista delle tre strutture: e' il riquadro `Struttura scelta`, con il link "Cambia
  struttura" che torna a `/prenota/`. Il calendario e' aperto e gli step 3–5 sono spenti.
- `Prenotazione – compilato`: tutti gli step scelti, pulsante attivo.
- `Prenotazione – pagina prodotto`: la PDP precompilata stampata da `Booking_Redirect`, con frase di prenotazione,
  prezzo totale, nome prodotto, riepilogo grigio e "Aggiungi al carrello". Sopra ha in piu' una barra con
  "‹ Modifica prenotazione" e lo stepper all'ultimo passo.

Tutte e quattro portano lo `Stepper prenotazione`, con i passi Struttura, Data, Ingresso, Orario, Persone e
Conferma e paga. La variante `Passo` indica il passo attivo: 1, 2, 5 e 6 nelle quattro schermate. I passi gia' fatti
sono link per tornarci. Sotto la fila c'e' `Prenota – sito attuale (prima della proposta)`, come riferimento: va
cancellato quando la nuova pagina e' online.

**Cosa serve sul sito per realizzarla:** il form deve accettare la struttura dall'URL (es. `?struttura=terme-genova`),
cosa che `booking-form.js` oggi non fa, e mostrare `Struttura scelta` al posto della lista. Lo stepper va aggiunto al
form e alla PDP, che e' stampata lato server da `Booking_Redirect`. La pagina `/prenota/` va rifatta in Elementor.

I mockup del 2024 (calendario a settimane e overlay "Completa la tua esperienza") non esistono piu' sul sito, e il
2026-12-09 sono stati cancellati dal Figma. In `Componenti` la sezione `Prenotazione` contiene:
- i componenti del sito: `Card scelta prenotazione` (le due card di oggi su `/prenota/`), `Opzione struttura`,
  `Card tipo ingresso`, `Campo prenotazione`, `Campo numerico`, `Giorno calendario` e `Calendario`;
- quelli del nuovo design: `Card struttura – prenota`, `Struttura scelta`, `Passo prenotazione` (stati Attivo,
  Completato e Prossimo), `Stepper prenotazione`, `Info pratica` e le icone `Icona/*` (tracciati Lucide).

**Pagine struttura** (rifatte il 2026-12-09 su `/terme-di-genova/`, `/monterosa-spa/`, `/terme-di-saint-vincent/`;
ridisegnate il 2026-12-14 dopo la review `design/review-figma/2026-12-14-strutture.md`: **qui il Figma è avanti
rispetto al sito**). Le tre pagine del sito sono la stessa pagina Elementor con contenuti diversi, e i tre frame hanno
la stessa sequenza:
1. testata (`Hero di pagina`, variante `Layout=Struttura`: alta 520, testi in basso a sinistra su un alone
   sfocato in Blu Profondo, senza velo scuro sulla foto) con il
   nome della struttura, il luogo come sottotitolo e il pulsante "PRENOTA A …". Le altre pagine usano
   `Layout=Centrato`
2. introduzione e link "> Prenota la tua giornata a …"
   - `Ingressi`: "Prenota il tuo ingresso a …", tre `Card prenota ingresso` (Mezza giornata, Giornata intera,
     Serale) con prezzo e "PRENOTA" verso il form con `?struttura=…&ingresso=4h|giornaliero|serale`. Sono
     prenotazioni in quella struttura, non coupon. € 79/89 della giornata intera sono ricavati, da confermare
   - subito sotto le card, nella stessa sezione, `Box regala un ingresso`: fascia azzurra (`sfondo/fascia`), icona
     su disco bianco, "Coupon da € 39 a persona" e pulsante "SCEGLI IL COUPON" allo shop. Il coupon vale in tutte e
     tre le strutture. Ha sostituito le due card "Coupon Ingressi" con la forchetta di prezzo
3. tre o quattro `Blocco foto e testo`, con la foto alternata a destra e a sinistra e un link "Scopri di più ›"
   Genova ne ha tre: "Acqua termale per la salute" (cure inalatorie) è stato tolto il 2026-12-16 perché a Genova le
   inalazioni non si fanno più. A Saint-Vincent restano.
4. fascia blu con tre `Punto di forza`. Le chiusure non ci stanno più: c'è "Prenoti e paghi online"
5. "Orari e prezzi" (rifatta il 2026-12-14), un solo H1 e due colonne:
   - a sinistra (360px) gli orari raggruppati per fascia in `Riga tabella`, una nota e l'età minima in grassetto;
   - a destra "Prezzi degli ingressi", una tabella di `Riga prezzi` (varianti Intestazione, Gruppo, Riga): Mezza
     giornata e Serale, adulti e bambini fino a 13 anni, colonne Lun – ven · Sab, dom e festivi · 24 dic – 6 gen.
     Sotto "Extra e noleggi" in due colonne di `Riga tabella` e, in tutte e tre le strutture (Saint-Vincent dal
     2026-12-14), la striscia grigia "Promo famiglia" con il link "Prenota un mercoledì ›". La versione mobile di Genova ha ancora le vecchie tabelle
6. barra `Prenota`: pulsante "PRENOTA A …" e una riga con chiusure ed età minima
7. "Come raggiungerci", con indirizzo, form di contatto (etichette visibili, campi bianchi con bordo) e mappa (un segnaposto)

Saint-Vincent ha in più "Le nostre SPA private", dopo la fascia blu, con due `Card esperienza` come nello shop. Il
blocco foto e testo "SPA Private", che ripeteva la sezione, è stato tolto. Come nelle altre pagine, il contenuto sta
in 1280px, con 80px di margine per lato (`spazio/80`). Solo testata e footer vanno a tutta larghezza. Anche la fascia
blu sta nei 1280px, mentre sul sito va da bordo a bordo. I componenti stanno nella sezione `Strutture` di
`Componenti`. Le foto sono quelle del sito, caricate in Figma. Orari e prezzi sono quelli del sito al 2026-12-09: se
cambiano lì, nel Figma vanno aggiornati a mano. La pagina elenco `Strutture` apre con "Tre SPA, un solo biglietto…" e
dal 2026-12-16 ha le stesse `Card destinazione – foto` della Home (vedi sotto).

**Home, Chi siamo, Strutture e Contatti** (riviste il 2026-12-16 con l'utente, solo in Figma: **qui il Figma è avanti rispetto al
sito**). **In attesa dell'approvazione del cliente: niente sito né versioni mobile finché non arriva.**
- **Ordine della Home**, uguale su desktop e mobile: testata, "Ti diamo il benvenuto…", i due riquadri `Porta`
  (Prenota / Regala), fascia blu, "I Centri de La Via delle Terme", riquadro Splash & Spa, newsletter, footer.
- **`Card destinazione – foto`** (`4283:1341`, sezione `Card e blocchi`): foto verticale 410×540 con sfumatura scura dal
  basso, nome, mini testo, una linea, poi "Prenota" (pulsante pieno, al form con `?struttura=…`) a sinistra e "Scopri di
  più ›" (link, alla pagina struttura) a destra. Niente luogo né righe con icona, e mai due pulsanti affiancati: li ha
  scartati l'utente. È nelle tre pagine e nel carosello della Home mobile. La vecchia `Card destinazione` resta solo nel
  componente `Destinazioni`, non più usato in queste pagine.
- **Riquadro Splash & Spa Tamaro** (Home, foto larga con scheda bianca; su mobile la foto sta sopra). **Non è un centro de
  La Via delle Terme**: è una collaborazione fra due poli del benessere, e il riquadro invita i clienti a provare il
  partner. Non scrivere mai "nuova destinazione", "nostra Spa" o "quarta struttura". Per questo il titolo sopra le card
  nomina il gruppo e il riquadro porta la riga "Il nostro partner in Svizzera". Dal sito Splash & Spa non si prenota: il
  pulsante va a `/splash-spa/`, il link "Acquista il Gold Ticket ›" a `/shop/`.
- **Chi siamo**: i due blocchi usano `Blocco foto e testo` a 1280px, con foto vere al posto di quelle d'archivio.
- **Contatti** (`37:269`): telefono grande e form affiancati; sotto il telefono "Forse non serve scriverci", tre link
  (coupon e annullamento su `termegest.it`, FAQ). Poi le tre `Scheda contatto struttura` (`4158:2871`) con mappa,
  indirizzo, chiusure ed età minima e un solo pulsante, "Orari e prezzi", all'ancora `#orari-e-prezzi` della pagina
  struttura: niente "Prenota" e niente Splash & Spa, tolti dall'utente. Le tabelle di orari e prezzi non stanno qui.
- **Da avere prima del sito**: l'ok del partner su testo e foto (e il logo), una foto da almeno 2000px (oggi 1080), se il
  Gold Ticket comprende anche l'area Spa. Su `/splash-spa/` va corretto "nostra Spa". Il cliente deve confermare "primo
  gruppo italiano del wellness" e "negli ultimi dieci anni" in Chi siamo, che non ha ancora la versione mobile.

**"In breve" e galleria degli spazi** (2026-12-16, scelta dell'utente, solo in Figma,
**in attesa di conferma del cliente**). Sulle tre pagine struttura e su
Genova mobile, subito sotto la testata c'è la fascia blu `In breve` (quattro cifre: vasche, saune, temperature, età
minima), a tutta larghezza come la testata. Poi, prima dell'introduzione, `Galleria spazi`: due foto per volta con
didascalia e frecce sotto a destra, come il widget Image Carousel del sito; su mobile si scorre col dito. I componenti
stanno nella sezione `Strutture`; la galleria ha otto foto e quelle non usate si nascondono. L'utente ha scartato
le schede per singolo spazio perché le foto non bastano: Saint-Vincent ne ha otto, Monterosa quattro (due sono
esterni), Genova tre. Nomi e temperature delle vasche stanno nelle sottopagine del sito (`centro-benessere-termale-genova`,
`area-piscine-monterosa-spa`, `area-spa-monterosa`, `area-benessere-saint-vincent-2`).

**Famiglie** (proposta del 2026-12-14, **da approvare col cliente, niente codice finché non è approvata**). Regole date
dal cliente: età minima Champoluc 1 anno (gratis fino ai 2 compiuti), Genova 5, Saint-Vincent 10 compiuti, sempre
compiuti il giorno dell'ingresso e con documento d'identità; tariffa bambini fino a 13 anni compiuti. **Promo
Famiglia**: in tutte e tre le strutture, il mercoledì dalle 15:00 i bambini entrano gratis se l'adulto prenota online
la mezza giornata a prezzo pieno (€ 49 = categoria TermeGest `p1`, variazione 225); non con biglietti scontati, non
nei festivi, prefestivi e vacanze di Natale. Oggi online si comprano solo gli ingressi adulti e i bambini vanno nelle
note dell'ordine (arrivano a TermeGest nel campo `Note` di `setPrenotazione`). Nel Figma:
- pagina `Prenota`, fila a y=5300: tre schermate del form con lo STEP 5 "Chi viene?" (numero bambini, età di ognuno
  il giorno dell'ingresso, esito): Genova di mercoledì con la promo, Monterosa di sabato con un bambino a pagamento e
  uno sotto i 2 anni, Saint-Vincent con un bambino di 8 anni bloccato (pulsante disabilitato). Accanto, due casi in
  cui la promo non vale benché sia mercoledì: festivo (2 giugno 2027, `p2`, "€ 84,00 da pagare in struttura" e il
  perché) e fascia prima delle 15:00 (il riquadro invita a cambiare orario per far entrare gratis i bambini);
- `Componenti`, sezione `Famiglie (proposta 2026-12-14)`: `Riga bambino` (Valida / Sotto l'età), `Avviso famiglia`
  (Promo famiglia / Da pagare in struttura / Età non sufficiente / Documento), `Banner Promo Famiglia` (una variante
  per struttura, foto segnaposto = hero della struttura) e le icone `Icona/documento`, `Icona/attenzione`;
- le tre pagine struttura hanno il banner subito dopo `Ingressi`, con quattro condizioni (mercoledì dalle 15:00 senza
  festivi; non con coupon regalo, Gold Ticket o altre promo; età minima della struttura; documento). Lo stesso giorno
  le pagine sono state allineate al banner: età "compiuti" ovunque, Monterosa "gratis fino a 2 anni" (la striscia
  Promo famiglia diceva "dai 3 anni"), nota prezzi "i bambini si indicano nel modulo di prenotazione e pagano in
  struttura". Le schermate adulti di `Prenota` hanno lo STEP 5 "Chi viene?" con Bambini a 0;
- il banner ha un colore suo, **`sfondo/famiglia`** (primitivo `pesca/50`, `#FCE6DC`), per distinguere le sezioni
  per le famiglie dall'azzurro `sfondo/fascia` di "Regala un ingresso". L'utente l'ha scelto fra cinque proposte
  (giallo sole, pesca, verde salvia, lilla, sabbia), che restano nel frame "Proposta colore famiglie – confronto" sulla
  pagina `Strutture`. Il tema non ha ancora questo colore: va aggiunto a `scss/_colors.scss` quando si fa il codice.
**La promo segue l'ordine fino in fondo** (deciso il 2026-12-14; "bambini" sempre al plurale, nessun limite di un
bambino per adulto). Nel Figma:
- `Condizioni Promo Famiglia`, componente nella sezione Famiglie: il testo delle condizioni, uguale ovunque;
- `Prenota` → "Famiglie – pagina prodotto con Promo Famiglia" (riepilogo con adulti, bambini e condizioni);
- `Carrello, checkout e account` → "Carrello – prenotazione con Promo Famiglia" e il frame "Promo Famiglia: cosa
  arriva a chi" (x=14400).

Il frame descrive i dati che seguono l'ordine:
- **cliente**: email di conferma con la riga Bambini, le condizioni e l'avviso documento;
- **struttura**: nota fissa nel campo `Note` di `setPrenotazione` su **ogni** codice adulto, per esempio
  `PROMO FAMIGLIA – 2 BAMBINI GRATIS (6, 9 anni) – … – ordine #…`, con la nota del cliente in coda;
- **staff**: meta sulla riga d'ordine (bambini, età, promo, versione delle condizioni) e una nota privata
  dell'ordine;
- **checkout**: nessuna casella in più. Quando c'è la promo, la frase dei termini cita anche le sue condizioni.

Il piano per il codice è in `design/famiglie/piano-implementazione.md`: si riprende dopo l'approvazione del cliente.

Confermato dall'utente lo stesso giorno: il sito **non** manda email alle strutture, ci pensa TermeGest se serve; il
campo `Note` di TermeGest ha limiti alti, quindi la nota non va accorciata.

Confermato dall'utente il 2026-12-14: nei festivi e prefestivi TermeGest dà alle fasce la categoria `p2` anche di
mercoledì, quindi l'esclusione è automatica (niente calendario delle feste nel codice), e la categoria decide anche la
tariffa dei bambini (`p1` 29,50, `p2` 42, `pm` 59, `p3` 59,50, `p4` 72, `v3` 25, `v4` 39). I bambini **non** contano
nei posti della fascia: non entrano nel controllo di disponibilità, solo nella nota per lo staff.

**I link del prototipo verso altre pagine non si possono fare**: Figma accetta un NAVIGATE solo verso un frame della
stessa pagina. I link Prenota, Shop e Disponibilità (menu, pagine struttura, box regala) sono quindi azioni URL verso
gli indirizzi veri del sito. Quelli del form usano `?struttura=…`, che il sito ancora non gestisce. I vecchi link del
menu verso Chi siamo, Strutture e Orari risalgono a quando era tutto in `Page 1`.

**Il menu è quello del sito** (riallineato il 2026-12-16 al nuovo header, tema 2.9.2). Il componente `Menù` ha:
- a sinistra Chi siamo, Strutture e Contatti;
- al centro il logo;
- a destra Regala (`/shop/`), Prenota, Disponibilità (link a `termegest.it/disponibilita.aspx`), il pulsante Promo (38px, più piccolo degli
  altri), carrello e account. L'importo del carrello non c'è, come sul sito.

Il testo della prima voce e l'ultima icona sono in linea con il contenuto, a 80px dal bordo: per questo i padding del
componente sono 70 e 73 e non `spazio/80`.

La voce della pagina corrente usa la variante `Type=Higlighted` di `Menu Item`.

Il bordo `#ddd` di `booking-form.css` e' la variabile `bordo/leggero`. E' un letterale del plugin, fuori dai partial
SCSS del tema. Il plugin usa anche raggi 8px e 4px, fuori dalla scala: nel Figma sono `raggio/md` e `raggio/sm`.

Nei mockup questi elementi sono istanze. Per cambiare la foto di una card o di una hero si sostituisce il
riempimento immagine dell'istanza.

**Versione mobile** (iniziata il 2026-12-09). La pagina `Mobile` sta prima del divisore e ha schermate a 390px, in
fila nell'ordine del percorso: Home, Terme di Genova (modello per le pagine struttura), Prenota (la proposta nuova,
al passo 1), Regala, Carrello. In fondo alla fila ci sono i due overlay, Menu aperto e Mini carrello aperto.
I componenti stanno nella sezione `Mobile` di `Componenti`:
- `Hero mobile` (titolo in basso su velo sfumato, sottotitolo opzionale), `Newsletter mobile`, `Stepper mobile`
  (passo corrente + barra a sei segmenti, varianti Passo=1…6), `Blocco foto e testo mobile` (foto sempre sopra),
  `Card prodotto mobile` per la griglia a due colonne. Quando le card stanno in una riga e si vuole i pulsanti
  allineati, l'istanza va a FILL in verticale e il suo `Contenuto` a layoutGrow 1. Questo non vale per una card
  rimasta sola in una riga, che deve restare HUG, altrimenti si schiaccia.
- Si riusano così come sono, a tutta larghezza: Card struttura – prenota, Info pratica, Card destinazione (nel
  carosello), Punto di forza, Riga tabella e Box promo, con i testi passati agli stili `Mobile/…` sull'istanza.
  `Riga tabella` adesso ha l'altezza in HUG, così le etichette lunghe delle tariffe vanno a capo; sul desktop la riga
  resta alta 24.
- `Header mobile`: logo a sinistra; a destra il carrello con il numero di articoli e l'hamburger. Ha due
  varianti, `Default` e `Menu aperto` (con la X). Vale fino a 1024px. Prenota sta
  solo nel menu, per scelta dell'utente (2026-12-16).
- `Menu mobile`: a tutto schermo. `Voce menu mobile` ha le varianti Link, Gruppo chiuso, Gruppo aperto ed Esterno.
  Le strutture si aprono a fisarmonica con `Sottovoce menu mobile`. Sotto ci sono Promo, "Accedi o registrati"
  (l'account non sta nell'header) e il telefono.
- `Mini carrello mobile`: a tutta larghezza, invece di `min(420px, 90vw)`. Riusa `Voce mini carrello`.
- `Voce carrello mobile`: una scheda per riga, al posto della tabella. La variante Prenotazione ha la quantità
  fissa (`Selettore quantità`, Tipo=Fisso), perché `Booking_Cart_Handler::disable_quantity_change()` non la lascia
  cambiare. La variante Coupon ha il selettore − / +.
- `Footer mobile`: stessi gruppi del desktop; "Prenota e regala" e "Informazioni" affiancati (scelto dall'utente il
  2026-12-16 fra tre proposte, prima era una colonna sola); i link legali in fila in fondo.
- Le icone Lucide `Icona/menu`, `chiudi`, `carrello`, `utente`, `chevron-giu`, `chevron-su`, `meno`, `piu`,
  `cestino` e `telefono`.

La tipografia mobile è negli stili `Mobile/…`, documentati in `Fondamenta` → `Testi mobile`. Usa Amiri e
Mulish come il desktop (vedi sotto). Il testo resta a 16px, il minimo per evitare lo zoom di iOS sui campi.

**Il font: valgono Amiri + Muli (deciso il 2026-12-11).** Il sito usa due famiglie, entrambe dal kit Elementor:
**Amiri** (serif) per H1–H4, il globale "Testo Grande" e i link d'invito, **Muli** per testo, pulsanti, menu e H5–H6
(`scss/_fonts.scss` dichiara solo Muli perché il tema stampa solo testo e pulsanti). Il Figma usa Playfair Display e
Open Sans, cioè la stessa struttura serif + sans con altre famiglie. **Riallineato lo stesso giorno**: i 21 stili di
testo, i testi con il font impostato a mano (anche negli override delle istanze) e i campioni di `Fondamenta` sono
passati a Amiri e **Mulish**. Mulish è Muli rinominato da Google Fonts nel 2020: in Figma Muli non esiste. Pesi
invariati; Amiri ha solo Regular e Bold, e Playfair era usato solo Regular. Fino a quella data qui c'era scritto
che il sito usa "Muli" e basta. La tipografia completa è in `DESIGN.md`.

### Assets Pipeline (plugin-custom-skianet)

- Source CSS: `assets/css/booking-form.css`, `assets/css/booking-only-form.css`, `assets/css/pdp.css`
- Source JS: `assets/js/src/booking-form.js`, `assets/js/src/booking-only-form.js`
- Build output: `assets/js/dist/booking-form.min.js` + `booking-form.min.css` with sourcemaps
- Build tool: esbuild (`build.js`) + PostCSS with prefix-selector; `vanilla-calendar-pro` is bundled at build time
- `booking-only-form.js` is a hand-written IIFE served directly — it is **not** processed by esbuild
- **The product page after the booking form has no JS of its own** (since 2026-11-11). `Booking_Redirect` reads the
  URL parameters set by `redirect_to_product()` and prints everything in the HTML: the booking sentence in place of the
  product title (`elementor/widget/render_content` on the `woocommerce-product-title` widget) with total price and
  original name below it (`.secondary-info`), the summary list (`.custom-data-ui`, on
  `woocommerce_before_add_to_cart_button`), the variation already selected
  (`woocommerce_dropdown_variation_attribute_options_args` — `add-to-cart-variation.js` then shows it on init, as for
  default attributes), quantity = guests (`woocommerce_quantity_input_args`), the location photo as inline CSS on
  `#colonna-img-prodotto`, and the `booking-prefilled` class on the `.product` wrapper (`post_class`). It used to be
  `woocommerce-variation-preselect.js`, which rewrote the page after `DOMContentLoaded` + polling the select +
  `show_variation` + a 500ms wait, so the customer watched the stock page turn into the booking one. The variation and
  the price come from the **category → ID map** (the same one written to the session), not from the ticket type: that is
  the id `Booking_Cart_Handler::add_booking_data_to_cart()` checks, so it is the only right one. If the category maps to
  another product or a parameter is invalid, `get_pdp_booking()` returns null and the page stays the stock one. Labels
  still come only from `Booking_Handler::$locations` / `$ticket_types`, the single source also for the order item meta
  and the confirmation email — don't add a local copy.

**Enqueue gates**: `Booking_Handler::enqueue_assets()` loads `pdp.css` only on `is_product()` (it styles
`.product.booking-prefilled`, a class printed by `Booking_Redirect`) and the form's CSS/JS only where
`page_has_booking_form()` says the shortcode is present. That check reads `post_content` **and** the `_elementor_data`
meta — pages here are built with Elementor, which keeps the content in a JSON meta, so `has_shortcode($post->post_content, …)`
alone (what `Booking_Only_Handler` does) would miss it. It would also miss a form placed in an Elementor *template*
rather than in page content. All enqueues use `PLUGIN_SKIANET_VERSION`, never a hardcoded version string.

**No global `session_start()`**: it used to run on `init` for every request, which put a `Set-Cookie: PHPSESSID` on
every response — nothing cacheable, concurrent requests serialized on the session file. Each of the five places that
touch `$_SESSION` starts the session itself, and all of them run before any output.

### Vendor in Production

**Since 2026-12-11 both deploys build `vendor/`** (decided by the user, so it can't drift from `composer.lock`): the
two workflows install PHP 8.2 with `ext-soap` (`shivammathur/setup-php`), run
`composer install --no-dev --optimize-autoloader --no-scripts` in the plugin folder, and then
`.github/verifica-vendor.php`, which autoloads every class of `src/` and `config/` plus the library classes the
factories import (`Soap\ExtSoapEngine\ExtSoapOptions`, …) and **stops the deploy** if one is missing. No network: the
WSDLs aren't fetched. Tested the other way round on a copy without `php-soap/ext-soap-engine` (the soap-client 4
break): it fails. The `vendor/` that rsync then uploads is the workspace one, so it goes up with the plugin; on the day
of the switch a fresh build was byte-identical to the one on both servers (3,313 files), so the first deploy changed
nothing in it. **Don't upload `vendor/` by hand any more**: the next deploy would overwrite it anyway. Without
`--delete`, files of a package dropped from the lock stay on the server: remove them by hand.
**`COMPOSER_ROOT_VERSION: '1.0.0+no-version-set'`** is set on the build step on purpose. Inside a git checkout Composer
takes the root package's version from git and writes the commit hash into `vendor/composer/installed.php`. That file
would then differ on every commit, and production's dry run would list it every time. The value is the one Composer uses
when there is no git, i.e. the one the hand-built `vendor/` had: with it the CI build is byte-identical to the
servers'. Checked on 2026-12-11:
- staging2 got the CI-built `vendor/` (commits 126e7e9 + 5240925), with only Composer's 13 generated files actually
  rewritten;
- production's dry run on 5240925 found **nothing to upload**: plugin, theme and `vendor/` were already identical to
  `main`, so no real upload was needed.

Dev-only packages (must NOT be deployed): `rector/`, `driftingly/`, `laravel/` (pint), `phpstan/`, `roave/`.
(`veewee/` is **not** one of them: it is a runtime dependency of `php-soap/*`.)

`vendor/` is **not in git** (`.gitignore` of the plugin); locally DDEV's `dopo-il-pull.sh` builds it with the dev
tools. **FPDF is not part of it**: it lives in `lib/fpdf/` (only `fpdf.php` + `font/`), tracked, and is
`require`d lazily by `Booking_Nonbooking_Email::create_pdf()`, so regenerating `vendor/` can't delete it. (It sat in
`vendor/fpdf/` until 2026-11-11, when it was also removed from both servers.)

**Version constraints are pinned to the current major on purpose** (since 2026-11-11): `phpro/soap-client ^3.4`,
`guzzlehttp/guzzle ^7.15.2`, `laminas/laminas-code ^4.16`. They used to be `"*"`, and a plain `composer update` then
moved `phpro/soap-client` to 4.x, which **drops `php-soap/ext-soap-engine`** — the generated factories in `src/`
import `Soap\ExtSoapEngine\ExtSoapOptions`, so every TermeGest call would have been a fatal. Moving to soap-client 4
means regenerating `src/` with its code generator, not just bumping the constraint. `config.platform.php` is `8.2.35`,
the version both servers run, and `roave/security-advisories` refuses anything older. Guzzle is required but no code
uses it (the SOAP clients go through `ExtSoapEngine`, i.e. PHP's own `SoapClient`).

**Updating the dependencies**: `composer update --no-scripts` (the post-update hooks run pint and rector over the
code), commit `composer.lock` and push: staging2's deploy builds and checks the new `vendor/`. Then, on staging2,
`wp cron event run termegest_check_availability` makes real `getDisponibilita` calls — the class check above doesn't
fetch the WSDLs, this does. Production gets it at the next button deploy (its dry run lists the `vendor/` files that
change).

### Ambiente locale (DDEV)

Dal 2026-12-10 il sito gira anche in locale con **DDEV**, che usa Docker. Il docroot è la radice del repo, quindi la
struttura è la stessa di `public_html`, e un comando aggiorna DB e file dalla produzione.

#### Primo avvio (una volta sola per Mac)

1. **Docker Desktop.** Si scarica da <https://www.docker.com/products/docker-desktop/> (versione "Apple Silicon"),
   oppure con `brew install --cask docker`. Poi si apre l'app e si aspetta che la balena nella barra in alto smetta di
   animarsi. Se è già installato, va aggiornato dal menu della balena → *Check for updates*. **Una versione vecchia
   non funziona**: con la 4.17 (engine 20.10) DDEV si ferma con `invalid tar header` mentre estrae le immagini, e con
   `buildx 0.17.0 or later` se manca il buildx nuovo. Per il secondo errore si installa `brew install docker-buildx` e
   si punta `~/.docker/cli-plugins/docker-buildx` a `/opt/homebrew/lib/docker/cli-plugins/docker-buildx`. Il
   2026-12-10 questo Mac era fermo alla 4.17, con il buildx già ripuntato.
   In *Settings → Resources* bastano 4 GB di memoria.
2. **DDEV** (dal 2026-12-10 sul Mac è installata la 1.25.6):
   ```bash
   brew install ddev/ddev/ddev
   mkcert -install    # una volta: rende "fidato" l'https di *.ddev.site (chiede la password del Mac)
   ```
3. **SSH verso il server.** Il pull usa l'host `laviadelleterme` di `~/.ssh/config`: `ssh laviadelleterme true` deve
   rispondere senza chiedere password.
4. **Avvio e primo pull.** Il primo `ddev start` scarica le immagini, circa 1 GB. Il primo pull dura qualche minuto:
   ~900 MB di file e il DB (~1 MB compresso).
   ```bash
   cd ~/Documents/Code/laviadelleterme
   ddev start
   ddev pull produzione -y
   ddev launch        # apre https://laviadelleterme.ddev.site
   ```

Si entra con il proprio account di produzione ("Gestore Negozio", `marketing@laviadelleterme.com`, stessa password)
oppure con `admin`/`admin`. Per gli acquisti di prova c'è `cliente`/`cliente`. Le email finiscono in Mailpit e nessuna esce
davvero.

#### Comandi

Si lanciano dalla cartella del repo.

| Comando | Cosa fa |
|---|---|
| `ddev start` / `ddev stop` | Accende / spegne il progetto. Il DB resta fra un avvio e l'altro. |
| `ddev poweroff` | Spegne tutti i progetti DDEV e il router (es. prima di chiudere Docker). |
| `ddev pull produzione -y` | Riallinea DB e file alla produzione. **Sovrascrive il DB locale**, ordini di prova compresi. |
| `ddev pull produzione --skip-files -y` | Solo DB (pochi secondi). |
| `ddev pull produzione --skip-db -y` | Solo file: plugin, tema padre, immagini. |
| `ddev exec .ddev/lvdt/dopo-il-pull.sh` | Rifà solo la sistemazione dopo il pull: URL, plugin spenti, Stripe test, utenti, codici finti, disponibilità. Così rimetti 20 codici liberi dopo tanti ordini di prova. |
| `ddev launch` / `ddev launch /wp-admin/` | Apre il sito / l'admin nel browser. |
| `ddev mailpit` | Apre la casella delle email inviate dal sito. |
| `ddev wp …` | WP-CLI nel container, es. `ddev wp plugin list`, `ddev wp cron event run termegest_check_availability`. |
| `ddev exec tail -f wp-content/debug.log` | Segue il log PHP (`WP_DEBUG_LOG` è acceso). |
| `ddev logs` | Log di nginx/PHP-FPM. |
| `ddev snapshot` / `ddev snapshot restore --latest` | Salva / ripristina il DB locale, es. prima di una prova che lo sporca. |
| `ddev describe` | URL, porte, stato dei servizi. |
| `ddev ssh` | Shell nel container web. |
| `ddev mysql` | Client MySQL sul DB locale. |
| `ddev delete -O` | Cancella il progetto e il suo DB (i file del repo restano). Per ripartire da zero. |

I log di WooCommerce, compreso `termegest-simulato`, si leggono in admin: WooCommerce → Stato → Log.

Il build degli asset non cambia ed è sempre sul Mac:
- plugin: `npm run build` in `wp-content/plugins/plugin-custom-skianet`;
- tema: `npm run build` in `scss/`.

Il sito locale legge i file del repo, quindi una modifica si vede al primo ricaricamento.

#### Come funziona

**Tutto è in `.ddev/`**, escluso dal deploy (riga `.ddev/` in `.github/deploy-exclude.txt`):
- `providers/produzione.yaml`: le fasi del pull. Girano tutte sul Mac (`service: host`) con l'host SSH
  `laviadelleterme` di `~/.ssh/config`, l'account SiteGround che ospita produzione e staging2. Fanno solo letture: non
  esiste un push.
- `lvdt/dump-ripulito.sh`: gira **sul server** e manda sul Mac un dump già ripulito.
- `lvdt/pull-file.sh`: la copia dei file con rsync. I filtri di `uploads` sono in `lvdt/uploads-filtri.txt`.
- `lvdt/dopo-il-pull.sh`: la sistemazione dopo il pull (hook `post-pull` in `config.lvdt.yaml`). Si può rilanciare
  da solo con `ddev exec .ddev/lvdt/dopo-il-pull.sh`.
- `lvdt/codici-finti.php`: i codici di licenza finti, con il prefisso come argomento (`LOCALE`, `STAGING`).
- `lvdt/riallinea-staging2.sh`: il riallineamento di staging2 (vedi "Riallineare staging2" in Deployment). Usa
  `dump-ripulito.sh` in modo `staff`, `uploads-filtri.txt` e `codici-finti.php`.
- `lvdt/wp-config-locale.php`: la configurazione locale. Il `wp-config.php` della radice, ignorato da git, fa il
  `require` di questo file e poi di `wp-settings.php`. Il secondo deve stare proprio lì: WP-CLI legge il
  `wp-config.php` e si rifiuta di partire ("Strange wp-config.php file") se non lo trova.

**I dati personali non lasciano il server.** Il dump completo non esiste mai, né sul server né sul Mac:
`dump-ripulito.sh` passa a `mysqldump` le tabelle una per una, ciascuna secondo la sua classe:

| Classe | Cosa arriva | Tabelle |
|---|---|---|
| `DATI` | struttura + dati | contenuti e configurazione |
| `FILTRATE` | solo una parte delle righe | `posts`, `postmeta`, `options` |
| `PERSONALI` | solo la struttura | utenti, ordini e lookup, commenti (sono anche le note degli ordini), sessioni, token di pagamento, `wc_ld_license_codes`, Action Scheduler (i job MailUp portano le email), invii dei form Elementor, log di sicurezza e delle email, utenti social |

**Unica eccezione agli utenti:** l'account del titolare (`UTENTI_DA_TENERE` nello script, oggi solo
`marketing@laviadelleterme.com`, utente 35) arriva con la sua riga di `users` e i suoi `usermeta`, senza le sessioni
(`session_tokens`). Lo ha chiesto l'utente il 2026-12-10, per entrare con le proprie credenziali. Gli altri utenti
restano fuori.

Una tabella che non sta in nessun elenco arriva **vuota**, con un avviso nell'output del pull: è un elenco consentito,
quindi la tabella di un plugin nuovo non passa finché non viene classificata.

Cosa viene tolto dalle tre tabelle filtrate:
- da `posts`: ordini, rimborsi, coupon (`_used_by` contiene le email di chi li ha usati), revisioni, e i **19.470
  allegati in `nsl_avatars/`**, che sono le foto profilo del social login;
- da `postmeta`: `_elementor_element_cache`, HTML già renderizzato;
- da `options`: transient, cache degli utenti, il log dei login falliti, le opzioni `acui_*` (la prima riga di un CSV
  di utenti importato) e le chiavi dei servizi esterni (Satispay, SMTP, Facebook, GA4, Nextend e altre).

Il filtro `perl` in fondo allo script fa due cose sul flusso del dump:
- Sostituisce con `x` le chiavi Stripe **live** e i `whsec_`, mantenendo la lunghezza perché stanno in opzioni
  serializzate. Le chiavi test restano, quindi in locale Stripe funziona in modalità test.
- Svuota i `value` dei campi `billing_`/`shipping_`/`account_` nel `post_content`. Elementor ci salva un HTML di
  riserva della pagina, renderizzato per chi la stava modificando: nella pagina Checkout (960) e nel template 116466
  c'erano nome, indirizzo e telefono dell'amministratore.

Il dump ripulito resta in `.ddev/.downloads/db.sql.gz` (ignorato da git). Per controllarlo, nel file cerca email (`grep -oiE '[a-z0-9._%+-]+@…'`), IP e numeri
di telefono. Il 2026-12-10 restavano solo indirizzi aziendali, il destinatario di una notifica d'ordine e l'account del
titolare.

**File.** Il core di WordPress si scarica da wordpress.org, alla stessa versione della produzione. Da
`wp-content/` invece rsync copia senza `--delete`:
- plugin, tema padre, mu-plugin e traduzioni. Il nostro plugin e il tema figlio restano quelli del repo;
- da `uploads`, solo i tipi di file elencati (immagini, font, pdf, video, css/js/json). Restano fuori `nsl_avatars`,
  `wc-logs`, `ur-logs`, `woocommerce_uploads`, `facebook_for_woocommerce`, `elementor/forms`, `ultimatemember`, le
  cache, i `*.csv`/`*.log`/`*.sql`/`*.zip` e i `Coupon_Ordine_*.pdf`.

Il `.gitignore` ignora core e contenuti scaricati: il repo traccia ancora solo il nostro plugin e il tema figlio.

**Cosa fa `dopo-il-pull.sh`.** Quasi tutti i comandi WP-CLI hanno `--skip-plugins --skip-themes`: con i plugin caricati
e nessun amministratore nel DB, WP-CLI si ferma con "No administrator user found", e SG Security vieta lo username
`admin`. Per lo stesso motivo gli utenti si creano per primi. La versione del core da scaricare sta in
`.ddev/.wp-version-produzione`, perché DDEV svuota `.ddev/.downloads` durante il pull. I passi:
- Sostituisce gli URL, anche nella forma `https:\/\/` del JSON di Elementor.
- Spegne i plugin che parlano con servizi esterni: WP Mail SMTP Pro (manderebbe le email fuori da Mailpit), GA4 Pro,
  Facebook, Nextend, SG Optimizer/Security e Cookiebot.
- Mette Stripe in `testmode` e crea i due utenti.
- Aggiunge **20 codici finti liberi** (`LOCALE-<id>-0001…`) per ogni prodotto o variazione con
  `_wc_ld_license_code = yes`: senza codici, `check_cart_codes_stock()` bloccherebbe il checkout.
- Lancia il cron di disponibilità, che fa letture vere su TermeGest.

**TermeGest in locale.** Con `WP_ENVIRONMENT_TYPE = 'local'` (impostata da `lvdt/wp-config-locale.php`)
`TermeGest_API::is_simulated()` è vera; su staging2 lo è per la costante `SKIANET_TERMEGEST_SIMULATO`. `set_venduto()` e `set_prenotazione()` allora non chiamano TermeGest e
restituiscono un esito positivo finto: i parametri vanno nel log `termegest-simulato`, e `Booking_TermeGest_Sync`
aggiunge all'ordine una nota "TermeGest SIMULATO". Le letture (`getDisponibilita*`) passano. Senza questo blocco un
ordine di prova manderebbe con la chiave di produzione i codici finti e i dati del cliente. E `set_venduto()` dà
`status => true` a ogni risposta senza eccezione, quindi un rifiuto di TermeGest scritto come testo farebbe partire
anche `setPrenotazione`, su una fascia oraria vera.
`Booking_Redirect` ha una sola mappa, con gli ID di produzione: sono quelli giusti per un DB copiato dalla produzione.
MailUp resta spento perché le sue costanti non ci sono.

### Deployment

Two GitHub Actions, both rsync over SSH (port 18765, same SiteGround account, secret `SSH_KEY`), both copying the
**tracked files of `main`** (our plugin and the child theme) minus **`.github/deploy-exclude.txt`** — one list read
with `--exclude-from` by both, so staging and production can't drift apart on what stays off the server (until
2026-12-11 the excludes were inline in `deploy.yml`). Both also build the plugin's `vendor/` from `composer.lock` and
upload it (see "Vendor in Production"). Neither touches the DB, nor any other plugin. Neither has `--delete`: a file removed from the repo, or newly
excluded, must be deleted from the server by hand.

- **`deploy.yml` → `staging2.laviadelleterme.it`**, automatically on every push to `main`.
- **`deploy-produzione.yml` → `laviadelleterme.it`**, only by hand: GitHub → Actions → "Deploy in produzione" → Run
  workflow (added 2026-12-11). **It is a dry run by default** ("Solo prova" ticked): it lists the files that would
  change, in the job's summary page, and uploads nothing; untick it and run again to upload. It refuses any branch but
  `main`, never runs twice at once, and pins the server's ed25519 host key (if SiteGround changes it, the deploy stops
  — replace the line in the workflow after checking the new key). rsync runs with `--checksum --no-times`, so only
  files whose content differs are written and the summary lists only real changes; each file is written to a temp
  name and renamed, so SiteGround Optimizer can't minify a half-written source (the 0-byte `.min.css` of 2026-11-11
  came from FTP). After a real upload it runs `wp sg purge` (page cache, memcached, PHP opcache), otherwise cached
  pages keep pointing at the previous theme version's CSS. **The log file must stay outside the workspace**
  (`$RUNNER_TEMP`): written into it, rsync would upload it to `public_html` too.

**Manual uploads**: before 2026-12-11 production had no CI deploy and was updated *only* via FTP/SFTP (Cyberduck),
and the user sometimes still uploads by hand to either environment. So both environments' actual state can diverge
from — or be ahead of — what's committed in this repo (e.g. `performance-optimization.php` existed on production
before it was committed here; on 2026-12-11 production still had theme 2.2.2 against 2.2.6 on `main`). Don't assume
"not committed" means "not live"; when debugging a live behavior discrepancy, ask whether the relevant files were
deployed (and how, and to which environment) rather than assuming git history reflects either environment. The
production workflow's dry run is the quickest way to see the drift.

### Riallineare staging2

Dal 2026-12-11 staging2 si riallinea alla produzione, file e DB, con **`bash .ddev/lvdt/riallinea-staging2.sh`**,
lanciato dal Mac dalla radice del repo. Chiede di scrivere `staging2` per confermare. Fino a quella data staging2 era
una copia **completa** e ferma a marzo 2026: 76.789 utenti e 69.436 ordini veri, `blog_public` = 1, Facebook e GA4
attivi, e i codici liberi veri della produzione con le scritture verso TermeGest non simulate.

Cosa fa:
1. Si ferma se staging2 non ha ancora il plugin con `SKIANET_TERMEGEST_SIMULATO`: il codice arriva col push.
2. Salva il DB di staging2 in `~/backup-staging2/db-<data>.sql.gz` sul server (se ne tengono tre). Salva anche, in
   `~/backup-staging2/opzioni/`, le opzioni proprie di staging2: `woocommerce_stripe_settings` (in modalita'
   test), `woocommerce_satispay_settings` (staging2 ha un activation code suo), e di WP Mail SMTP **`wp_mail_smtp`
   (credenziali) e `wp_mail_smtp_mail_key` (la chiave che cifra la password), sempre insieme**. Le altre opzioni
   `wp_mail_smtp*` registrano a che versione sono le tabelle del plugin e arrivano dal dump insieme alle tabelle:
   **non vanno ne' tolte ne' rimesse da staging2**. Al primo giro (2026-12-11) il dump le toglieva tutte e lo script
   rimetteva solo `wp_mail_smtp`. Il plugin ha creato una chiave nuova, e le email fallivano con "SMTP Error: Could not
   authenticate". Poi ha rifatto le migrazioni su tabelle gia' aggiornate, e si fermava alla 12 con "Duplicate key name
   'message_id'" a ogni pagina dell'admin.
3. Copia i file dalla produzione, sul server stesso. Copia core, plugin e temi cartella per cartella con `--delete`,
   tranne il nostro plugin e il tema figlio. Poi mu-plugin, traduzioni e `uploads`, con gli stessi filtri della copia
   locale. Infine cancella da `uploads` di staging2 i file personali rimasti dalla copia completa: avatar, log, form,
   PDF dei coupon, CSV.
4. Prende dalla produzione il dump ripulito (`dump-ripulito.sh` con secondo argomento **`staff`**). Rispetto al locale
   tiene tutti gli amministratori e gli shop manager, invece del solo titolare. Il dump passa dal Mac e viene
   cancellato alla fine. Poi `wp db clean` e import.
5. Sistema il sito:
   - sostituisce gli indirizzi e mette `blog_public` a 0;
   - rimette le opzioni salvate al passo 2, e Stripe resta comunque in modalita' test;
   - scrive `SKIANET_TERMEGEST_SIMULATO` nel wp-config;
   - spegne Facebook, GA4 Pro, Nextend e SG Optimizer, e accende Query Monitor. **WP Mail SMTP resta acceso** e spedisce
     davvero, all'indirizzo di chi ordina: le email del cliente arrivano nella casella dell'account usato per l'ordine.
     Il registro (WP Mail SMTP → Email Log) salva solo oggetto, destinatario ed esito, come in produzione: testo e
     allegati sono stati provati e tolti su richiesta il 2026-12-11;
   - crea 20 codici `STAGING-…` per prodotto;
   - svuota le cache e lancia il cron di disponibilita'.

Si entra con il proprio account di produzione, e solo lo staff. Gli account che esistevano solo su staging2 spariscono.
Se lo script si ferma dopo l'inizio dell'import, stampa il comando per reimportare il backup.

**Mai usare "Push to Live" dello strumento Staging di SiteGround.** Staging2 e' registrato li' come staging della
produzione, e quel bottone sovrascriverebbe la produzione con un DB senza clienti ne' ordini.

### Disabled/Legacy Components

- Files prefixed with `__` are disabled legacy code. None are left in the theme (the last four, in `woocommerce/emails/`, were deleted on 2026-08-25); the convention still applies elsewhere in the repo.
