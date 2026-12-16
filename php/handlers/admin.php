<?php
/* ==========================================================================
   ADMIN — receives the Order admin page forms: log in, log out, change a status.
   Same safety checks as every form (POST from this site, token), plus a strict
   rate limit on log in attempts. Status changes need a valid admin session.
   ========================================================================== */
require dirname(__DIR__) . '/bootstrap.php';

store_guard_post();                              // POST only, same site, CSRF token
if (!admin_enabled()) {
    form_respond(false, 'The order admin is not set up.', [], 404);
}

$action = (string) ($_POST['action'] ?? '');
$back   = url('admin-orders');

if ($action === 'login') {
    if (!rate_limit_ok('admin-login', 5, 900)) {         // 5 tries in 15 minutes
        $_SESSION['admin_flash'] = 'Too many tries. Please wait a few minutes.';
    } elseif (!admin_login((string) ($_POST['password'] ?? ''))) {
        $_SESSION['admin_flash'] = 'That password is not right.';
    }
    store_redirect($back);
}

if (!admin_logged_in()) {
    store_redirect($back);                               // not logged in: show the login form
}

if ($action === 'logout') {
    admin_logout();
    store_redirect($back);
}

if ($action === 'status') {
    $id     = strtoupper(clean_text((string) ($_POST['order'] ?? '')));
    $status = (string) ($_POST['status'] ?? '');
    $note   = clean_text((string) ($_POST['note'] ?? ''));
    $notify = ($_POST['notify'] ?? '') === 'yes';
    $_SESSION['admin_flash'] = order_set_status($id, $status, $note, $notify)
        ? "Order $id updated" . ($notify ? ' and the buyer was emailed.' : ' (no email sent).')
        : "Order $id was not changed. Check the status and try again.";
}
store_redirect($back . '#orders');
