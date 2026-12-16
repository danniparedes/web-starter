<?php
/* ==========================================================================
   CART — receives "Add to cart" and the cart's quantity / Remove buttons.
   Posts: action=add   + sku, option, quantity
          action=update + qty[LINE KEY] (new quantities) and optionally remove=LINE KEY
   Then sends the visitor back: to the same page with the Cart drawer open when
   JavaScript is on (js=1), otherwise to the cart on the Store page.
   ========================================================================== */
require dirname(__DIR__) . '/bootstrap.php';

store_guard_post();

$action = (string) ($_POST['action'] ?? '');

if ($action === 'add') {
    $error = cart_add(
        clean_text((string) ($_POST['sku'] ?? '')),
        clean_text((string) ($_POST['option'] ?? '')),
        (int) ($_POST['quantity'] ?? 1)
    );
    if ($error !== '') {
        form_respond(false, $error, [], 422);
    }
    if (($_POST['js'] ?? '') === '1') {
        cart_flash_open();
        store_redirect(safe_back_url());
    }
    store_redirect(url('store#cart'));
}

if ($action === 'update') {
    foreach ((array) ($_POST['qty'] ?? []) as $key => $qty) {
        cart_set((string) $key, (int) $qty);
    }
    if (isset($_POST['remove'])) {
        cart_set((string) $_POST['remove'], 0);
    }
    if (($_POST['js'] ?? '') === '1' && ($_POST['from'] ?? '') === 'drawer') {
        cart_flash_open();
    }
    store_redirect(safe_back_url());
}

form_respond(false, 'This request was not accepted.', [], 400);
