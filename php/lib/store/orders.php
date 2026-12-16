<?php
declare(strict_types=1);

/* ==========================================================================
   STORE ORDERS — turns the checkout form + the cart into an order:
   checks the fields, works out the totals again on the server, saves the order and
   tells the shop and the buyer. The order keeps its status history, so the buyer can
   follow it on the Track order page (like WooCommerce's "Track your order").
   Where orders are kept and how people are told are connectors (orders and
   notifications slots, see connectors.php); this file never touches files or email.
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

    $order = [
        'id'       => order_new_id(),
        'time'     => date('c'),
        // Card and bank transfer wait for money; cash on delivery is simply received.
        'status'   => $payment === 'cash' ? 'received' : 'awaiting_payment',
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
        // Every status change adds a line here. public = true: the buyer sees it on the Track order page.
        'history'  => [],
    ];
    $order['history'][] = ['time' => $order['time'], 'status' => $order['status'], 'note' => '', 'public' => true];
    return $order;
}

/** Order numbers look like ORD-20261215-4F7K. Anything else is never used as a file name or key. */
function order_id_valid(string $id): bool
{
    return (bool) preg_match('/^[A-Z0-9]{2,10}-\d{8}-[A-Z2-9]{4}$/', $id);
}

/** Save a new order through the Orders connector. */
function order_save(array $order): bool
{
    return order_id_valid((string) $order['id']) && connector('orders')->save($order);
}

/** Read an order by number, or null. */
function order_load(string $id): ?array
{
    return order_id_valid($id) ? connector('orders')->load($id) : null;
}

/** Every order, oldest first. */
function order_all(): array
{
    return connector('orders')->all();
}

/**
 * Find an order for the Track order page: number AND email must match.
 * Same answer (null) for "no such order" and "wrong email", so nobody can probe which numbers exist.
 */
function order_find(string $id, string $email): ?array
{
    $order = order_load(strtoupper(trim($id)));
    if (!$order) {
        return null;
    }
    return hash_equals(strtolower((string) $order['buyer']['email']), strtolower(trim($email))) ? $order : null;
}

/**
 * The statuses an order can have. label = short name; message = what the buyer reads.
 * Texts are plain English and safe to adjust per client.
 */
function order_statuses(): array
{
    return [
        'received'         => ['label' => 'Order received',       'message' => 'We got your order and will confirm it shortly.'],
        'awaiting_payment' => ['label' => 'Waiting for payment',  'message' => 'We are waiting for your payment. Your order is reserved while we wait.'],
        'processing'       => ['label' => 'Preparing your order', 'message' => 'Payment confirmed. We are getting your order ready.'],
        'shipped'          => ['label' => 'On its way',           'message' => 'Your order has left us and is on its way to you.'],
        'ready'            => ['label' => 'Ready for pickup',     'message' => 'Your order is ready. Come and pick it up at the store.'],
        'completed'        => ['label' => 'Delivered',            'message' => 'Your order is complete. Thank you for buying from us!'],
        'cancelled'        => ['label' => 'Cancelled',            'message' => 'This order was cancelled.'],
        'refunded'         => ['label' => 'Refunded',             'message' => 'This order was refunded.'],
        'failed'           => ['label' => 'Payment failed',       'message' => 'The payment did not go through. Contact us and we will help you.'],
    ];
}

/**
 * The four steps shown on the Track order page, with the state of each.
 * Returns [] for cancelled, refunded and failed orders (the page shows a notice instead).
 * @return array<int, array{label:string, state:string}> state: done | current | todo
 */
function order_progress(array $order): array
{
    $pickup = empty(checkout_deliveries()[$order['delivery']]['needs_address']);
    $steps  = ['Order received', 'Payment confirmed', $pickup ? 'Ready for pickup' : 'On its way', 'Delivered'];
    // Which step each status has reached (0 = first).
    $reached = ['received' => 0, 'awaiting_payment' => 0, 'processing' => 1, 'shipped' => 2, 'ready' => 2, 'completed' => 3];
    if (!isset($reached[$order['status']])) {
        return [];
    }
    $now = $reached[$order['status']];
    $out = [];
    foreach ($steps as $i => $label) {
        $state = $i < $now || ($i === $now && $order['status'] === 'completed') ? 'done' : ($i === $now ? 'current' : 'todo');
        $out[] = ['label' => $label, 'state' => $state];
    }
    return $out;
}

/**
 * Change an order's status, keep the history and (optionally) email the buyer.
 * $note is shown to the buyer on the Track order page and in the email: a tracking
 * number, a pickup time. Returns false when the order or the status does not exist.
 */
function order_set_status(string $id, string $status, string $note = '', bool $notify = true): bool
{
    if (!order_id_valid($id) || !isset(order_statuses()[$status])) {
        return false;
    }
    $order = connector('orders')->update($id, function (array $order) use ($status, $note): array {
        $order['status']    = $status;
        $order['history'][] = ['time' => date('c'), 'status' => $status, 'note' => mb_substr(clean_text($note), 0, 500), 'public' => true];
        return $order;
    });
    if ($order === null) {
        return false;
    }
    if ($notify) {
        order_notify_status($order, $note);
    }
    return true;
}

/** Full web address of the Track order page for this order (for emails). Order number only: the buyer adds their email. */
function order_track_link(array $order): string
{
    $site = rtrim((string) (config('seo', [])['site_url'] ?? ''), '/');
    return $site . url('track-order?order=' . rawurlencode($order['id']));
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

/** Bank details the buyer needs to pay by transfer (config/products.php > payments > transfer > instructions). */
function transfer_instructions(): array
{
    $payments = (array) store_config('payments', []);
    $lines    = $payments['transfer']['instructions'] ?? [];
    return array_values(array_map('strval', (array) $lines));
}

/** Tell the shop and the buyer about a new order (Notifications connector). True when the shop was told. */
function order_notify_placed(array $order): bool
{
    return connector('notifications')->orderPlaced($order);
}

/** Tell the buyer the order changed (Notifications connector). */
function order_notify_status(array $order, string $note = ''): bool
{
    return connector('notifications')->statusChanged($order, $note);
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

/** WhatsApp link for a buyer's question about one order. '' when no WhatsApp number is set. */
function order_help_link(array $order): string
{
    $number = preg_replace('/\D/', '', (string) (config('whatsapp', [])['number'] ?? ''));
    if ($number === '') {
        return '';
    }
    return 'https://wa.me/' . $number . '?text=' . rawurlencode('Hello, I have a question about my order ' . $order['id'] . '.');
}
