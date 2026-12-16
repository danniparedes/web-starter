# Store guide

How the optional online store works, how to set it up for a client, and what is still missing. Plain-English version first, technical details after.

## In plain English (for the client)

- Shoppers browse the products, add them to a cart, and check out on one page: contact, delivery, payment.
- The shop gets an email with every order, and the shopper gets a receipt. A copy of every order is kept on the server.
- Shoppers can **follow their order**: the receipt has a link to the Track order page, where the order number and email show a four-step progress bar and the shop's notes (a tracking number, a pickup time). Each status change also emails the shopper. This is the same idea as WooCommerce's "Track your order".
- Bank transfer details appear on the confirmation page and in the receipt, and short promises (delivery, returns, support) sit under the Place order button.
- Payment by **bank transfer** and **cash on delivery** works from day one: the shop confirms the order with the buyer by WhatsApp or email.
- Payment by **card** needs a payment company (a separate contract with its own fees). The buyer pays on that company's secure page, so card numbers never touch the website. Until a company is connected, the Card choice is simply not shown.
- There is no admin panel. Products and prices live in one file that the agency updates under the maintenance plan.

## What is built

| Part (Name Index) | File | What it does |
|---|---|---|
| Product list | `config/products.php` | Products, prices, categories, delivery and payment choices, tax line |
| Store page | `pages/store.php` | Store tools (search, sort, categories), Product grid, Cart, Trust cards |
| Product page | `pages/product.php` | One product (`product?sku=SKU-001`): photos, option, Quantity stepper, Add to cart |
| Cart drawer | `partials/cart-drawer.php` | Opens after Add to cart and from the header Cart link, on every page |
| Checkout page | `pages/checkout.php` | Checkout form + Order summary; Order confirmation after Place order |
| Cart handler | `php/handlers/cart.php` | Add, change quantity, remove |
| Track order page | `pages/track-order.php` | Number + email lookup; progress, history, summary, WhatsApp help |
| Status tool | `tools/order-status.php` | Lists orders and changes a status from the command line (see below) |
| Checkout handler | `php/handlers/checkout.php` | Checks, saves, emails, then confirmation (or the payment company for cards) |
| Store library | `php/lib/store/` | `catalog.php`, `cart.php`, `orders.php`, `payment.php`, `view.php`, plus `connectors.php` and `contracts.php` (see Connectors) |
| Connectors | `php/lib/connectors/` | One file per connector, in a folder per slot: `orders/files.php`, `payments/none.php`, `notifications/email.php`, `catalog/products-file.php` |

The static design copies `templates/store.html` and `templates/checkout.html` show the same design with sample content. Their forms carry `data-demo`, so nothing is sent.

## Set it up for a client (step by step)

1. **Products:** fill `config/products.php`. Prices are text with two decimals (`'19.90'`), without the sign. A price left `''` shows "Price coming soon" and cannot be bought. Use only prices the client confirmed in writing.
2. **Photos:** put them in `assets/img/products/` (800 x 800 for the grid, 1200 x 1200 for the product page) and list the file names in each product's `images`.
3. **Delivery and payment:** keep only the choices the client really offers. Write their real delivery times and costs. For `tax`, set the rate only from the client's accountant (leave `''` for no tax line).
4. **Order emails:** they go to `mail.to` (or `orders.to` in the products file). The mail settings must work first (Launch Guide Step 3).
5. **WhatsApp:** set `whatsapp.number` in `config/site.php`. The Order confirmation then offers "Send the order on WhatsApp".
6. **Legal:** the terms of sale (delivery, returns, refunds) come from the client or their lawyer. The Terms page is structure only.
7. **Test** (Launch Guide Step 8, plus): place one order with each payment method; check the shop email, the receipt and `storage/orders/`.

No store? Delete `config/products.php`, `pages/store.php`, `pages/product.php` and `pages/checkout.php`. The header Cart link and the drawer disappear on their own.

## How it works (technical)

- **No database.** The cart lives in the visitor's PHP session and holds only SKU, option and quantity. Names and prices are read again from `config/products.php` on every request, so a visitor cannot change a price.
- **Money in cents** (whole numbers) to avoid rounding errors; `money()` formats it.
- **Every post** goes through `store_guard_post()`: POST only, same-site origin, CSRF token. The checkout also has the spam-trap field and the rate limit used by the forms.
- **Orders** are saved by the Orders connector. The default (`files`) writes one file each, `storage/orders/ORD-20261215-4F7K.json` (private folder), with the status history inside. Order numbers look like `ORD-20261215-4F7K`.
- **JavaScript is optional.** With it, Add to cart comes back to the same page with the drawer open (`js=1`), and quantity changes save on their own. Without it, Add to cart goes to the cart on the Store page and an "Update cart" button appears.

## Order status

**Web page (normal way):** `index.php?p=admin-orders` (never linked from the menu, always hidden from search engines). One shared password, no accounts. Log in, open an order, pick the new status, optionally write a message for the buyer (tracking number, pickup time), keep "Email the buyer" ticked, Save. To switch it on, make a password hash and paste the printed line into `config/site.local.php`:

```
php tools/make-admin-password.php "a long password or phrase"
```

Security: only the hash is stored; 5 log in tries per 15 minutes; a login lasts 2 hours; every action needs the site's form token; with no hash the page is off. It only uses the Orders and Notifications slots, so it keeps working when those connectors change. Use the site over HTTPS (Launch Guide).

**Command line (backup):**

Statuses: received, awaiting_payment (card and bank transfer start here), processing, shipped, ready (pickup), completed, cancelled, refunded, failed. Their names and the text the buyer reads are in `order_statuses()` in `php/lib/store/orders.php`.

Today the status is changed from the command line, inside the project folder:

```
php tools/order-status.php --list
php tools/order-status.php ORD-20261215-4F7K processing "Payment received, thank you"
php tools/order-status.php ORD-20261215-4F7K shipped "Tracking number: 123456"
```

The note is shown to the buyer on the Track order page and in the email. Add `--no-email` to change a status silently. The Track order page asks for the number AND the email, answers the same way for "no such order" and "wrong email", and limits how often one visitor can look.

## Connectors

The store is split into four **slots**. Each slot does one job and has a small fixed contract (`php/lib/store/contracts.php`). A **connector** is one file that fills a slot. The pages never talk to a specific tool, only to the slot, so one part can move to another tool for a client without touching the rest.

| Slot | Job | Connector today | Could be later |
|------|-----|-----------------|----------------|
| Orders | Keep orders and their status history | `files` (one file per order) | Google Sheet, database |
| Payments | Take card payments | `none` (Card choice hidden) | A payment company |
| Notifications | Tell the shop and the buyer | `email` | WhatsApp |
| Catalog | Where the products come from | `products-file` (`config/products.php`) | Google Sheet, WooCommerce or Shopify feed |

**Choose a connector:** one line per slot in `config/products.php`:

```php
'connectors' => [
    'orders'        => 'files',
    'payments'      => 'none',
    'notifications' => 'email',
    'catalog'       => 'products-file',
],
```

The name is the file: `'files'` loads `php/lib/connectors/orders/files.php`. A name that does not exist stops the store with a message in the error log, on purpose: orders must never go to the wrong place without anyone noticing.

**Add a connector** (paid work per client; build only the ones a client uses):

1. Copy the closest file in `php/lib/connectors/<slot>/` and rename it.
2. Make it return an object that implements the slot's contract (the methods are listed and explained in `contracts.php`).
3. Keep any secret keys in `config/site.local.php`, never in the repo.
4. Put its name in `config/products.php` > `connectors`.
5. Test the whole flow again: place an order, change its status, open Track order.

No connectors for Google Sheets, WhatsApp or WooCommerce exist yet; this is where they would go.

## Card payments (not built yet)

The Payments slot is ready for a payment company; the default connector, `php/lib/connectors/payments/none.php`, hides the Card choice. To connect a company, follow the steps written at the top of that file:

1. Add `php/lib/connectors/payments/<company>.php` with `ready()` and `start($order)` (the "create payment link" call).
2. Add a return or webhook handler in `php/handlers/` that **checks the payment with the company** before marking the order paid. Never trust the address the buyer comes back on by itself.
3. Keep the company's secret keys in `config/site.local.php`, never in the repo.
4. Set `'payments' => '<company>'` in `config/products.php` > `connectors`.

Pick the company with the client (fees, payout times and what they ask from the business vary): check each company's current terms on its own website before quoting anything.

## Not included

Stock counts that go down by themselves, discount codes, shopper accounts, shipping by weight or zone, and invoices. Offer them as separate paid work.
