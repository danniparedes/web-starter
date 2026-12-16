<?php
declare(strict_types=1);

/* ==========================================================================
   CARD PAYMENT — the store's way into the Payments connector (see connectors.php).
   While the connector is 'none' (no payment company set up), the Card choice is
   hidden on the Checkout page and nothing here runs.
   To connect a payment company: php/lib/connectors/payments/none.php explains the steps.
   ========================================================================== */

/** Is a card payment company connected and ready? */
function payment_card_ready(): bool
{
    return connector('payments')->ready();
}

/**
 * Start a card payment for a saved order.
 * @return string the company's payment page to send the buyer to, or '' when it failed.
 */
function payment_start(array $order): string
{
    return connector('payments')->start($order);
}
