<?php
declare(strict_types=1);

/* ==========================================================================
   STORE ORDERS — turns the checkout form + the cart into an order:
   checks the fields, works out the totals again on the server, saves it as one
   file in storage/orders/ (ORD-20261215-4F7K.json), emails the shop and the buyer.
   The same file keeps the status history, so the buyer can follow the order on
   the Track order page (like WooCommerce's "Track your order").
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

/** Order numbers look like ORD-20261215-4F7K. Anything else is never a file name. */
function order_id_valid(string $id): bool
{
    return (bool) preg_match('/^[A-Z0-9]{2,10}-\d{8}-[A-Z2-9]{4}$/', $id);
}

function order_file(string $id): string
{
    return storage_path('orders/' . $id . '.json');
}

/** Save a new order as its own file (never overwrites: the number is new). */
function order_save(array $order): bool
{
    if (!order_id_valid((string) $order['id'])) {
        return false;
    }
    $json = json_encode($order, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    return file_put_contents(order_file($order['id']), $json, LOCK_EX) !== false;
}

/** Read an order by number, or null. */
function order_load(string $id): ?array
{
    if (!order_id_valid($id) || !is_file(order_file($id))) {
        return null;
    }
    $order = json_decode((string) file_get_contents(order_file($id)), true);
    return is_array($order) ? $order : null;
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
    if (!order_id_valid($id) || !isset(order_statuses()[$status]) || !is_file(order_file($id))) {
        return false;
    }
    $fh = fopen(order_file($id), 'c+');
    if (!$fh) {
        return false;
    }
    flock($fh, LOCK_EX);
    $order = json_decode((string) stream_get_contents($fh), true);
    if (!is_array($order)) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }
    $order['status']    = $status;
    $order['history'][] = ['time' => date('c'), 'status' => $status, 'note' => mb_substr(clean_text($note), 0, 500), 'public' => true];
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($order, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    flock($fh, LOCK_UN);
    fclose($fh);

    if ($notify) {
        order_mail_status($order, $note);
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

/** Footer for every email to the buyer: how to follow the order and how to reach the shop. */
function buyer_email_footer(array $order): string
{
    $co    = (array) config('company', []);
    $reach = trim(((string) ($co['email'] ?? '')) . ' ' . ((string) ($co['phone'] ?? '')));
    return "\nFollow your order any time (you will need your order number and this email address):\n"
         . order_track_link($order) . "\n"
         . ($reach !== '' ? "\nQuestions? " . $reach . "\n" : '')
         . "\n---\n" . config('site_name') . "\n";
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
    $receipt = "Thank you for your order. We will contact you soon to confirm it.\n\n" . $text;
    if ($order['payment'] === 'transfer' && transfer_instructions()) {
        $receipt .= "\nHow to pay by bank transfer:\n" . implode("\n", transfer_instructions()) . "\nPlease use " . $order['id'] . " as the reference.\n";
    }
    $receipt .= buyer_email_footer($order);
    if (!send_mail(['to' => (string) $order['buyer']['email'], 'subject' => 'Your order ' . $order['id'], 'body' => $receipt])) {
        error_log("order_mail: receipt not sent for {$order['id']}");
    }
    return $shop;
}

/** Tell the buyer their order changed (like WooCommerce's status emails). */
function order_mail_status(array $order, string $note = ''): bool
{
    $status = order_statuses()[$order['status']] ?? ['label' => $order['status'], 'message' => ''];
    $body   = "Order {$order['id']}: {$status['label']}\n\n" . $status['message'] . "\n";
    if (trim($note) !== '') {
        $body .= "\nMessage from the shop:\n" . clean_text($note) . "\n";
    }
    $body .= buyer_email_footer($order);
    $sent = send_mail(['to' => (string) $order['buyer']['email'], 'subject' => 'Order ' . $order['id'] . ': ' . $status['label'], 'body' => $body]);
    if (!$sent) {
        error_log("order_mail_status: email not sent for {$order['id']}");
    }
    return $sent;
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
