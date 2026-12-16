<?php
/* ORDER ADMIN — the shop's private page: see orders and change their status. The buyer sees the change
   on the Track order page and gets an email (tick "Email the buyer" off to change it silently).
   One shared password (php/lib/store/admin.php), never linked from the menu, always noindex.
   Talks only to the Orders and Notifications slots through order_all() and order_set_status(). */
require_once dirname(__DIR__) . '/php/bootstrap.php';

$page = ['id' => 'admin-orders', 'title' => 'Order admin', 'description' => 'Private page for the shop.', 'noindex' => true];
header('Cache-Control: no-store');
$flash = (string) ($_SESSION['admin_flash'] ?? '');
unset($_SESSION['admin_flash']);
$loggedIn = admin_logged_in();
$orders   = $loggedIn ? array_reverse(order_all()) : [];     // newest first
$statuses = order_statuses();
$action   = e(base_path() . '/php/handlers/admin.php');
require SITE_ROOT . '/partials/head.php';
?>
<body>

<?php require SITE_ROOT . '/partials/header.php'; ?>

  <main id="main">

    <!-- PAGE BANNER (short): h1 -->
    <section class="section section--page-banner" id="page-banner" aria-labelledby="page-title">
      <div class="column stack">
        <h1 id="page-title">Order admin</h1>
<?php if ($flash !== ''): ?>
        <div class="form__status" role="status"><?= e($flash) ?></div>
<?php endif; ?>
      </div>
    </section>

<?php if (!admin_enabled()): ?>
    <section class="section" id="admin-off" aria-label="Not set up">
      <div class="column column--narrow stack">
        <p>The order admin is not set up on this site. Make a password hash with <code>php tools/make-admin-password.php</code> and put it in <code>config/site.local.php</code>.</p>
      </div>
    </section>

<?php elseif (!$loggedIn): ?>
    <!-- LOG IN -->
    <section class="section" id="admin-login" aria-label="Log in">
      <div class="column column--narrow stack">
        <form class="form" action="<?= $action ?>" method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="login">
          <div class="form__field">
            <label class="form__label form__label--required" for="ad-password">Password</label>
            <input class="form__control" id="ad-password" name="password" type="password" autocomplete="current-password" required>
          </div>
          <div class="form__actions">
            <button class="btn btn--primary" type="submit">Log in</button>
          </div>
        </form>
      </div>
    </section>

<?php else: ?>
    <!-- ORDERS: newest first. Each order opens to its details and the status form. -->
    <section class="section" id="orders" aria-labelledby="orders-title">
      <div class="column stack stack--loose">
        <h2 id="orders-title">Orders (<?= count($orders) ?>)</h2>
<?php if (!$orders): ?>
        <p>No orders yet.</p>
<?php endif; ?>
<?php foreach ($orders as $o):
    $st = $statuses[$o['status']] ?? ['label' => $o['status'], 'message' => ''];
?>
        <details class="card stack">
          <summary><strong><?= e($o['id']) ?></strong> · <?= e($st['label']) ?> · <?= e($o['buyer']['name']) ?> · <?= e(date('Y-m-d H:i', (int) strtotime($o['time']))) ?></summary>
          <h3 class="visually-hidden">Order <?= e($o['id']) ?></h3>
          <div class="stack">
          <pre><?= e(order_text($o)) ?></pre>
          <form class="form" action="<?= $action ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="order" value="<?= e($o['id']) ?>">
            <div class="form__field">
              <label class="form__label" for="st-<?= e($o['id']) ?>">New status</label>
              <select class="form__control" id="st-<?= e($o['id']) ?>" name="status">
<?php foreach ($statuses as $key => $info): ?>
                <option value="<?= e($key) ?>"<?= $key === $o['status'] ? ' selected' : '' ?>><?= e($info['label']) ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div class="form__field">
              <label class="form__label" for="nt-<?= e($o['id']) ?>">Message to the buyer (optional)</label>
              <input class="form__control" id="nt-<?= e($o['id']) ?>" name="note" type="text" maxlength="500" autocomplete="off">
              <p class="form__hint">For example a tracking number or a pickup time.</p>
            </div>
            <div class="form__field">
              <label class="form__choice"><input type="checkbox" name="notify" value="yes" checked><span>Email the buyer</span></label>
            </div>
            <div class="form__actions">
              <button class="btn btn--primary" type="submit">Save status</button>
            </div>
          </form>
          </div>
        </details>
<?php endforeach; ?>
        <form action="<?= $action ?>" method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="logout">
          <button class="btn btn--outline" type="submit">Log out</button>
        </form>
      </div>
    </section>
<?php endif; ?>

  </main>

<?php require SITE_ROOT . '/partials/footer.php'; ?>
<?php require SITE_ROOT . '/partials/scripts.php'; ?>
</body>
</html>
