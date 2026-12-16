<?php
/* ==========================================================================
   CHECKOUT — receives Place order from the Checkout page.
   1. Same safety checks as every form (POST from this site, token, spam trap, rate limit).
   2. Checks the fields; on a mistake, goes back to the form with the answers kept.
   3. Builds the order from the cart (prices from config/products.php, never from the form).
   4. Saves it and tells the shop and the buyer (Orders and Notifications connectors).
   5. Card: sends the buyer to the payment company. Other methods: Order confirmation.
   ========================================================================== */
require dirname(__DIR__) . '/bootstrap.php';

store_guard_post();

// Spam trap: a person never fills it. Pretend it worked, do nothing.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    store_redirect(url('checkout'));
}
if (!rate_limit_ok('checkout')) {
    form_respond(false, 'Too many orders in a short time. Please try again later.', [], 429);
}
if (!cart_lines()) {
    store_redirect(url('checkout'));          // the page explains that the cart is empty
}

[$fields, $errors] = checkout_validate(collect_fields());
if ($errors) {
    $_SESSION['checkout'] = ['old' => $fields, 'errors' => $errors];
    store_redirect(url('checkout#checkout'));
}

$order = order_build($fields);
if (!order_save($order)) {
    error_log("checkout: could not save order {$order['id']}");
    form_respond(false, 'Sorry, we could not save your order. Please try again or contact us directly.', [], 500);
}
if (!order_notify_placed($order)) {
    error_log("checkout: shop email not sent for {$order['id']} (the order is saved)");
}

if ($order['payment'] === 'card') {
    $link = payment_start($order);
    if ($link === '') {
        form_respond(false, 'Card payment is not available right now. Your order ' . $order['id'] . ' is saved: we will contact you to finish it.', [], 502);
    }
    cart_clear();
    store_redirect($link);
}

cart_clear();
unset($_SESSION['checkout']);
$_SESSION['last_order'] = $order;
store_redirect(url('checkout?done=1#order-done'));
