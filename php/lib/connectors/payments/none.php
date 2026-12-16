<?php
declare(strict_types=1);

/* ==========================================================================
   PAYMENTS connector: none
   No card payment company yet, so the Card choice is hidden on the Checkout page
   and nothing here runs. Bank transfer and cash on delivery do not need a connector.
   Contract: php/lib/store/contracts.php > PaymentsConnector.

   How to connect a card payment company (no card number ever touches this site):
     1. Copy this file to php/lib/connectors/payments/<company>.php.
     2. ready(): return true once the company's keys are set. Keep the keys in
        config/site.local.php, never in the repo.
     3. start($order): the order is already saved with status 'awaiting_payment'.
        Ask the company for a payment link and return it; the buyer pays on the
        company's secure page.
     4. Add a return / webhook handler in php/handlers/. It must check the payment
        WITH THE COMPANY before the order is marked paid (order_set_status). Never
        trust the address the buyer comes back on alone.
     5. In config/products.php set 'connectors' => ['payments' => '<company>'].
   Follow the company's own documentation for the calls.
   ========================================================================== */
return new class implements PaymentsConnector {

    public function ready(): bool
    {
        return false;
    }

    public function start(array $order): string
    {
        error_log("payments connector 'none' was asked to start a payment for order {$order['id']}");
        return '';
    }
};
