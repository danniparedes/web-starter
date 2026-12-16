<?php
declare(strict_types=1);

/* ==========================================================================
   NOTIFICATIONS connector: email
   Emails the shop when an order arrives, sends the buyer a receipt, and emails
   the buyer at each status change. Uses the site's mail settings (send_mail()).
   The texts come from orders.php (order_text, order_statuses, transfer_instructions).
   Contract: php/lib/store/contracts.php > NotificationsConnector.
   ========================================================================== */
return new class implements NotificationsConnector {

    /** Footer for every email to the buyer: how to follow the order and how to reach the shop. */
    private function footer(array $order): string
    {
        $company = (array) config('company', []);
        $reach   = trim(((string) ($company['email'] ?? '')) . ' ' . ((string) ($company['phone'] ?? '')));
        return "\nFollow your order any time (you will need your order number and this email address):\n"
             . order_track_link($order) . "\n"
             . ($reach !== '' ? "\nQuestions? " . $reach . "\n" : '')
             . "\n---\n" . config('site_name') . "\n";
    }

    /** Email the shop and send the buyer a receipt. True when the shop email went out. */
    public function orderPlaced(array $order): bool
    {
        $text = order_text($order);
        $cfg  = (array) store_config('orders', []);
        $shop = send_mail([
            'to'         => (string) ($cfg['to'] ?? config('mail.to')),
            'subject'    => (string) ($cfg['subject'] ?? 'New order') . ' ' . $order['id'],
            'body'       => $text,
            'reply_to'   => (string) $order['buyer']['email'],
            'reply_name' => (string) $order['buyer']['name'],
        ]);

        $receipt = "Thank you for your order. We will contact you soon to confirm it.\n\n" . $text;
        if ($order['payment'] === 'transfer' && transfer_instructions()) {
            $receipt .= "\nHow to pay by bank transfer:\n" . implode("\n", transfer_instructions())
                      . "\nPlease use " . $order['id'] . " as the reference.\n";
        }
        $receipt .= $this->footer($order);
        if (!send_mail(['to' => (string) $order['buyer']['email'], 'subject' => 'Your order ' . $order['id'], 'body' => $receipt])) {
            error_log("notifications/email: receipt not sent for {$order['id']}");
        }
        return $shop;
    }

    /** Tell the buyer their order changed (like WooCommerce's status emails). */
    public function statusChanged(array $order, string $note): bool
    {
        $status = order_statuses()[$order['status']] ?? ['label' => $order['status'], 'message' => ''];
        $body   = "Order {$order['id']}: {$status['label']}\n\n" . $status['message'] . "\n";
        if (trim($note) !== '') {
            $body .= "\nMessage from the shop:\n" . clean_text($note) . "\n";
        }
        $body .= $this->footer($order);
        $sent = send_mail(['to' => (string) $order['buyer']['email'], 'subject' => 'Order ' . $order['id'] . ': ' . $status['label'], 'body' => $body]);
        if (!$sent) {
            error_log("notifications/email: status email not sent for {$order['id']}");
        }
        return $sent;
    }
};
