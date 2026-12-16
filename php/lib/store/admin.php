<?php
declare(strict_types=1);

/* ==========================================================================
   STORE ADMIN — the small private page where the shop changes order statuses
   (pages/admin-orders.php). One shared password, no user accounts.
   The password is stored only as a hash in config/site.local.php:
       'admin' => ['password_hash' => '...']      (made with: php tools/make-admin-password.php)
   Empty hash = the page is switched off. The admin only talks to the Orders and
   Notifications slots (order_all, order_set_status), never to files or email directly.
   ========================================================================== */

/** How long a login lasts, in seconds. */
const ADMIN_SESSION_SECONDS = 7200;

/** Is the admin page set up? (a password hash exists and the store is on) */
function admin_enabled(): bool
{
    return store_enabled() && trim((string) config('admin.password_hash', '')) !== '';
}

function admin_logged_in(): bool
{
    return admin_enabled() && (int) ($_SESSION['admin_until'] ?? 0) > time();
}

/** Check the password; on success start a fresh session id (stops session fixation). */
function admin_login(string $password): bool
{
    if (!admin_enabled() || !password_verify($password, (string) config('admin.password_hash', ''))) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['admin_until'] = time() + ADMIN_SESSION_SECONDS;
    return true;
}

function admin_logout(): void
{
    unset($_SESSION['admin_until']);
    session_regenerate_id(true);
}
