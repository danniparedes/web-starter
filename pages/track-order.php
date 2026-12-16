<?php
/* TRACK ORDER — the buyer types the order number and the email used at checkout and sees where
   the order is: four-step progress, the shop's notes (tracking number, pickup time) and a summary.
   Like WooCommerce's "Track your order". The order number is in the receipt email and on the
   Order confirmation; the shop changes the status (php/lib/store/orders.php > order_set_status).
   Number AND email must match, and a wrong answer never says which one was wrong.
   Header, footer, menu, chat bubble and the Cart drawer come from partials/ and config/site.php. */
require_once dirname(__DIR__) . '/php/bootstrap.php';

$sent   = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$number = strtoupper(clean_text((string) ($sent ? ($_POST['order'] ?? '') : ($_GET['order'] ?? ''))));
$email  = clean_text((string) ($_POST['email'] ?? ''));
$order  = null;
$problem = '';

if ($sent) {
    if (!store_enabled() || !origin_ok() || !csrf_check((string) ($_POST['csrf_token'] ?? ''))) {
        $problem = 'Your session expired. Please try again.';
    } elseif (trim((string) ($_POST['website'] ?? '')) !== '') {
        $problem = 'We could not find an order with those details.';      // spam trap: act as if it failed
    } elseif (!rate_limit_ok('track', 20)) {      // 20 looks in 10 minutes: buyers refresh, guessers do not get far
        $problem = 'Too many tries in a short time. Please wait a few minutes and try again.';
    } elseif ($number === '' || $email === '') {
        $problem = 'Please enter your order number and your email.';
    } else {
        $order = order_find($number, $email);
        if (!$order) {
            $problem = 'We could not find an order with those details. Check the number and the email you used at checkout.';
        }
    }
}

$page = ['id' => 'track-order', 'title' => 'Track your order', 'description' => 'See where your order is.', 'noindex' => true];
require SITE_ROOT . '/partials/head.php';
?>
<body>

<?php require SITE_ROOT . '/partials/header.php'; ?>

  <main id="main">

    <!-- PAGE BANNER (short): breadcrumb + h1 -->
    <section class="section section--page-banner" id="page-banner" aria-labelledby="page-title">
      <div class="column stack">
        <nav aria-label="Breadcrumb">
          <ol class="breadcrumb">
            <li><a href="<?= e(url('index')) ?>">Home</a></li>
            <li><a href="<?= e(url('store')) ?>">Store</a></li>
            <li aria-current="page">Track your order</li>
          </ol>
        </nav>
        <h1 id="page-title">Track your order</h1>
        <p class="lead">Enter your order number and the email you used at checkout.</p>
      </div>
    </section>

    <!-- LOOKUP FORM -->
    <section class="section" id="track-form" aria-label="Find your order">
      <div class="column column--narrow stack">
        <form class="form" action="<?= e(url('track-order')) ?>" method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<?php if ($problem !== ''): ?>
          <div class="form__status form__status--error" role="alert"><?= e($problem) ?></div>
<?php endif; ?>
          <div class="form__field">
            <label class="form__label form__label--required" for="tr-order">Order number</label>
            <input class="form__control" id="tr-order" name="order" type="text" autocomplete="off" autocapitalize="characters" required value="<?= e($number) ?>" aria-describedby="tr-order-hint">
            <p class="form__hint" id="tr-order-hint">It is in your receipt email, for example ORD-20261215-4F7K.</p>
          </div>
          <div class="form__field">
            <label class="form__label form__label--required" for="tr-email">Email</label>
            <input class="form__control" id="tr-email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
          </div>
          <div class="visually-hidden" aria-hidden="true">
            <label>Leave this field empty <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
          </div>
          <div class="form__actions">
            <button class="btn btn--primary" type="submit">Track order</button>
          </div>
        </form>
      </div>
    </section>

<?php if ($order):
    $statuses = order_statuses();
    $status   = $statuses[$order['status']] ?? ['label' => $order['status'], 'message' => ''];
    $steps    = order_progress($order);
    $deliveries = checkout_deliveries();
    $help     = order_help_link($order);
    $latest   = (string) (end($order['history'])['note'] ?? '');
?>
    <!-- ORDER STATUS: where it is now, the four steps, notes from the shop, summary -->
    <section class="section section--alt section--track" id="track-result" aria-labelledby="track-title">
      <div class="column stack stack--loose">

        <div class="stack">
          <h2 id="track-title">Order <?= e($order['id']) ?></h2>
          <p><span class="badge<?= in_array($order['status'], ['completed', 'processing', 'shipped', 'ready'], true) ? ' badge--success' : (in_array($order['status'], ['cancelled', 'failed', 'refunded'], true) ? ' badge--sale' : '') ?>"><?= e($status['label']) ?></span></p>
          <p class="lead"><?= e($status['message']) ?></p>
<?php if ($latest !== ''): ?>
          <p><strong>Message from the shop:</strong> <?= e($latest) ?></p>
<?php endif; ?>
        </div>

<?php if ($steps): ?>
        <ol class="order-track" aria-label="Order progress">
<?php foreach ($steps as $step): ?>
          <li class="order-track__step order-track__step--<?= e($step['state']) ?>"<?= $step['state'] === 'current' ? ' aria-current="step"' : '' ?>>
            <span><?= e($step['label']) ?><?= $step['state'] === 'done' ? '<span class="visually-hidden"> (done)</span>' : '' ?></span>
          </li>
<?php endforeach; ?>
        </ol>
<?php endif; ?>

        <div class="halves halves--top">
          <div class="stack">
            <h3>History</h3>
            <ul class="order-notes">
<?php foreach (array_reverse($order['history']) as $entry): if (empty($entry['public'])) { continue; } ?>
              <li class="order-notes__item">
                <time class="order-notes__time" datetime="<?= e($entry['time']) ?>"><?= e(date('j M Y, H:i', (int) strtotime($entry['time']))) ?></time>
                <strong><?= e($statuses[$entry['status']]['label'] ?? $entry['status']) ?></strong>
<?php if (($entry['note'] ?? '') !== ''): ?>
                <span><?= e($entry['note']) ?></span>
<?php endif; ?>
              </li>
<?php endforeach; ?>
            </ul>
          </div>

          <div class="stack">
            <h3>Your order</h3>
            <ul class="cart-lines cart-lines--compact">
<?php foreach ($order['lines'] as $l): ?>
              <li class="cart-line">
                <figure class="figure figure--square cart-line__thumb">
                  <span class="figure__placeholder">IMG</span>
                  <span class="cart-line__qty"><span class="visually-hidden">Quantity: </span><?= (int) $l['qty'] ?></span>
                </figure>
                <div class="cart-line__info">
                  <p class="cart-line__name"><?= e($l['name']) ?></p>
<?php if ($l['option'] !== ''): ?>
                  <p class="cart-line__meta"><?= e($l['option']) ?></p>
<?php endif; ?>
                </div>
                <p class="cart-line__price"><?= e(money((int) $l['total'])) ?></p>
              </li>
<?php endforeach; ?>
            </ul>
            <dl class="card summary">
              <div class="summary__row"><dt>Delivery</dt><dd><?= e($deliveries[$order['delivery']]['label'] ?? $order['delivery']) ?><?= $order['buyer']['city'] !== '' ? ', ' . e($order['buyer']['city']) : '' ?></dd></div>
              <div class="summary__row summary__row--total"><dt>Total</dt><dd><?= e(totals_total_text($order['totals'])) ?></dd></div>
            </dl>
<?php if ($help !== ''): ?>
            <p><a class="btn btn--outline" href="<?= e($help) ?>" target="_blank" rel="noopener">Ask about this order on WhatsApp</a></p>
<?php endif; ?>
          </div>
        </div>

      </div>
    </section>
<?php endif; ?>

  </main>

<?php
require SITE_ROOT . '/partials/footer.php';
require SITE_ROOT . '/partials/chat-bubble.php';
require SITE_ROOT . '/partials/scripts.php';
?>
</body>
</html>
