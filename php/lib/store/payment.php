<?php
declare(strict_types=1);

/* ==========================================================================
   CARD PAYMENT — the slot for the client's payment company.
   Until a company is set up ('payment.provider' in config/products.php is ''),
   the Card choice is hidden on the Checkout page and nothing here runs.

   How card payment works with any company (no card number ever touches this site):
     1. Place order saves the order with status 'awaiting_payment'.
     2. payment_start() asks the company for a payment link and sends the buyer there.
     3. The buyer pays on the company's secure page.
     4. The company sends the buyer back (and usually tells the site in the background,
        a "webhook"); a new handler checks the payment WITH THE COMPANY before the
        order is marked paid. Never trust the address the buyer comes back on alone.
   To add a company: write its two calls below (create the payment link; check a payment),
   keep its secret keys in config/site.local.php (never in the repo), and add the
   return / webhook handler in php/handlers/. Follow the company's own documentation.
   ========================================================================== */

/** Is a card payment company set up? */
function payment_card_ready(): bool
{
    return trim((string) (store_config('payment', [])['provider'] ?? '')) !== '';
}

/**
 * Start a card payment for a saved order.
 * @return string the company's payment page to send the buyer to, or '' when it failed.
 */
function payment_start(array $order): string
{
    $provider = (string) (store_config('payment', [])['provider'] ?? '');
    // switch ($provider) { case 'example': return example_create_link($order); }
    error_log("payment_start: no code for payment provider '$provider' (order {$order['id']})");
    return '';
}
