<?php
declare(strict_types=1);

/* ==========================================================================
   STORE ORDERS — turns the checkout form + the cart into an order:
   checks the fields, works out the totals again on the server, saves a copy in
   storage/orders/, emails the shop and the buyer.
   ========================================================================== */

/** Delivery and payment choices the Checkout page may offer. */
function checkout_deliveries(): array
{
    return (array) store_config('delivery', []);
}

function checkout_payments(): array
{
    $list = (array) store_config('payments', []);
    if (!payment_card_ready()) {
        unset($list['card']);           // no payment company yet: no card choice
    }
    return $list;
}

/** New order number: PREFIX-YYYYMMDD-XXXX (letters and digits that are easy to read aloud). */
function order_new_id(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code  = '';
    for ($i = 0; $i < 4; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) (store_config('orders', [])['prefix'] ?? 'ORD'))) ?: 'ORD';
    return $prefix . '-' . date('Ymd') . '-' . $code;
}

/**
 * Check the posted checkout fields.
 * @return array{0: array, 1: array<string,string>} [clean fields, errors]
 */
function checkout_validate(array $fields): array
{
    $deliveries = checkout_deliveries();
    $payments   = checkout_payments();
    $delivery   = (string) ($fields['delivery'] ?? '');
    $required   = ['email', 'phone', 'name', 'delivery', 'payment', 'terms'];
    if (!empty($deliveries[$delivery]['needs_address'])) {
        array_push($required, 'address', 'city', 'region');
    }
    $errors = validate_fields($fields, $required);

    if (!isset($errors['delivery']) && !isset($deliveries[$delivery])) {
        $errors['delivery'] = 'Please choose how you want to receive it.';
    }
    if (!isset($errors['payment']) && !isset($payments[(string) ($fields['payment'] ?? '')])) {
        $errors['payment'] = 'Please choose how you want to pay.';
    }
    if (!isset($errors['terms']) && ($fields['terms'] ?? '') !== 'yes') {
        $errors['terms'] = 'Please accept the terms of sale.';
    }
    if (!isset($errors['phone']) && !preg_match('/^[0-9 +()-]{7,20}$/', (string) ($fields['phone'] ?? ''))) {
        $errors['phone'] = 'Please enter a phone number with digits only.';
    }
    return [$fields, $errors];
}

/** Build the order from the cart and the checked fields. */
function order_build(array $fields): array
{
    $delivery = (string) $fields['delivery'];
    $payment  = (string) $fields['payment'];
    $totals   = cart_totals($delivery);
    $lines    = array_map(fn ($l) => [
        'sku' => $l['sku'], 'name' => $l['name'], 'option' => $l['option'],
        'qty' => $l['qty'], 'price' => $l['cents'], 'total' => $l['total'],
    ], cart_lines());

    return [
        'id'       => order_new_id(),
        'time'     => date('c'),
        'status'   => $payment === 'card' ? 'awaiting_payment' : 'new',
        'currency' => (string) store_config('currency', 'USD'),
        'buyer'    => [
            'name'    => $fields['name'] ?? '',
            'email'   => $fields['email'] ?? '',
            'phone'   => $fields['phone'] ?? '',
            'tax_id'  => $fields['tax_id'] ?? '',
            'address' => $fields['address'] ?? '',
            'city'    => $fields['city'] ?? '',
            'region'  => $fields['region'] ?? '',
            'notes'   => $fields['notes'] ?? '',
        ],
        'delivery' => $delivery,
        'payment'  => $payment,
        'lines'    => $lines,
        'totals'   => $totals,           // cents; shipping/total null = "price to confirm"
        'visitor'  => substr(visitor_hash(), 0, 16),
    ];
}

/** Save a copy: one JSON line per order in storage/orders/orders-YYYY-MM.jsonl */
function order_save(array $order): bool
{
    return append_jsonl('orders/orders-' . date('Y-m') . '.jsonl', $order);
}

/** The order as plain text, for both emails and the WhatsApp message. */
function order_text(array $order): string
{
    $deliveries = checkout_deliveries();
    $payments   = (array) store_config('payments', []);
    $t = "Order {$order['id']}\n\n";
    foreach ($order['lines'] as $l) {
        $t .= $l['qty'] . ' x ' . $l['name'] . ($l['option'] !== '' ? ' (' . $l['option'] . ')' : '') . ' = ' . money($l['total']) . "\n";
    }
    $tot = $order['totals'];
    $t .= "\nSubtotal: " . money($tot['subtotal']);
    $t .= "\nShipping: " . ($tot['shipping'] === null ? 'to confirm' : money($tot['shipping']));
    if ($tot['tax'] !== null) {
        $label = (string) (store_config('tax', [])['label'] ?? 'Tax');
        $t .= "\n" . $label . ($tot['tax_included'] ? ' (included)' : '') . ': ' . money($tot['tax']);
    }
    $t .= "\nTotal: " . ($tot['total'] === null ? money($tot['subtotal']) . ' + shipping to confirm' : money($tot['total']));
    $b = $order['buyer'];
    $t .= "\n\nDelivery: " . ($deliveries[$order['delivery']]['label'] ?? $order['delivery']);
    if ($b['address'] !== '') {
        $t .= "\nAddress: {$b['address']}, {$b['city']}, {$b['region']}";
    }
    if ($b['notes'] !== '') {
        $t .= "\nNotes: {$b['notes']}";
    }
    $t .= "\nPayment: " . ($payments[$order['payment']]['label'] ?? $order['payment']);
    $t .= "\n\nName: {$b['name']}\nEmail: {$b['email']}\nPhone: {$b['phone']}";
    if ($b['tax_id'] !== '') {
        $t .= "\nID or tax number: {$b['tax_id']}";
    }
    return $t . "\n";
}

/** Email the shop and send the buyer a receipt. Returns true when the shop email went out. */
function order_mail(array $order): bool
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
    $receipt = "Thank you for your order. We will contact you soon to confirm it.\n\n" . $text
             . "\n---\n" . config('site_name') . "\n";
    if (!send_mail(['to' => (string) $order['buyer']['email'], 'subject' => 'Your order ' . $order['id'], 'body' => $receipt])) {
        error_log("order_mail: receipt not sent for {$order['id']}");
    }
    return $shop;
}

/** WhatsApp link that sends the shop the order (shown on the Order confirmation). '' when no number is set. */
function order_whatsapp_link(array $order): string
{
    $number = preg_replace('/\D/', '', (string) (config('whatsapp', [])['number'] ?? ''));
    if ($number === '') {
        return '';
    }
    return 'https://wa.me/' . $number . '?text=' . rawurlencode("Hello, I just placed an order on the website.\n\n" . order_text($order));
}
