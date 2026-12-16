<?php
/* CHECKOUT — Checkout page: Checkout (Contact, Delivery, Payment + Order summary) and,
   after Place order, the Order confirmation. Header, footer, menu, chat bubble and the
   Cart drawer come from partials/ and config/site.php.
   Delivery and payment choices, prices and tax come from config/products.php.
   Place order posts to php/handlers/checkout.php, which checks everything again on the server.
   Card numbers are never typed on this site: the payment company's own secure page takes them.
   It stays out of search engines (noindex). */
require_once dirname(__DIR__) . '/php/bootstrap.php';

// After Place order: show the Order confirmation once, from the session.
$done = isset($_GET['done']) && !empty($_SESSION['last_order']) ? $_SESSION['last_order'] : null;

$lines      = cart_lines();
$flash      = $_SESSION['checkout'] ?? ['old' => [], 'errors' => []];
unset($_SESSION['checkout']);
$old        = (array) $flash['old'];
$errors     = (array) $flash['errors'];
$deliveries = checkout_deliveries();
$payments   = checkout_payments();
$delivery   = isset($deliveries[(string) ($old['delivery'] ?? '')]) ? (string) $old['delivery'] : (string) array_key_first($deliveries);
$payment    = isset($payments[(string) ($old['payment'] ?? '')]) ? (string) $old['payment'] : (string) array_key_first($payments);
$totals     = cart_totals($delivery);

/** Value to put back in a field after a mistake. */
$value = fn (string $name): string => e((string) ($old[$name] ?? ''));
/** Error line under a field, and the attributes that tie it to the field. */
$error = fn (string $name): string => isset($errors[$name]) ? '<p class="form__error" id="co-' . e($name) . '-error">' . e($errors[$name]) . '</p>' : '';
$aria  = fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="co-' . e($name) . '-error"' : '';

$page = ['id' => 'checkout', 'title' => $done ? 'Order received' : 'Checkout', 'description' => 'Checkout: delivery and payment details for your order.', 'noindex' => true];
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
            <li aria-current="page"><?= $done ? 'Order received' : 'Checkout' ?></li>
          </ol>
        </nav>
        <h1 id="page-title"><?= $done ? 'Order received' : 'Checkout' ?></h1>
      </div>
    </section>

<?php if ($done): $wa = order_whatsapp_link($done); $first = strtok((string) $done['buyer']['name'], ' '); ?>
    <!-- ORDER CONFIRMATION: thank you, order number, what happens next, summary. -->
    <section class="section section--alt section--order-done" id="order-done" aria-labelledby="done-title">
      <div class="column column--narrow stack">
        <span class="order-done__icon">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="<?= e(asset('assets/icons/sprite.svg')) ?>#icon-check"></use></svg>
        </span>
        <h2 id="done-title">Thank you, <?= e($first) ?>. Your order is in.</h2>
        <p class="lead">Order number <strong><?= e($done['id']) ?></strong>. We sent a copy to <?= e($done['buyer']['email']) ?>.</p>
        <?= render_transfer_box($done) ?>
        <ol class="steps">
          <li class="steps__item"><h3 class="steps__title">We confirm</h3><p>[We check stock and write to you on WhatsApp.]</p></li>
          <li class="steps__item"><h3 class="steps__title">You pay</h3><p>[Card: already paid. Transfer: send the receipt.]</p></li>
          <li class="steps__item"><h3 class="steps__title">We deliver</h3><p>[Delivery time and how to track it.]</p></li>
        </ol>
        <dl class="card summary">
          <div class="summary__row"><dt>Delivery</dt><dd><?= e($deliveries[$done['delivery']]['label'] ?? $done['delivery']) ?><?= $done['buyer']['city'] !== '' ? ', ' . e($done['buyer']['city']) : '' ?></dd></div>
          <div class="summary__row"><dt>Payment</dt><dd><?= e(((array) store_config('payments', []))[$done['payment']]['label'] ?? $done['payment']) ?></dd></div>
          <div class="summary__row summary__row--total"><dt>Total</dt><dd><?= e($done['totals']['total'] === null ? money($done['totals']['subtotal']) . ' + shipping' : money($done['totals']['total'])) ?></dd></div>
        </dl>
        <p class="order-done__actions">
<?php if ($wa !== ''): ?>
          <a class="btn btn--outline" href="<?= e($wa) ?>" target="_blank" rel="noopener">Send the order on WhatsApp</a>
<?php endif; ?>
          <a class="btn btn--primary" href="<?= e(url('track-order?order=' . rawurlencode($done['id']))) ?>">Track this order</a>
          <a class="btn btn--outline" href="<?= e(url('store')) ?>">Keep shopping</a>
        </p>
      </div>
    </section>

<?php elseif (!$lines): ?>
    <!-- EMPTY CART -->
    <section class="section" id="checkout" aria-labelledby="empty-title">
      <div class="column stack">
        <h2 id="empty-title">Your cart is empty</h2>
        <p>Add something from the store first.</p>
        <p><a class="btn btn--primary" href="<?= e(url('store')) ?>">Go to the store</a></p>
      </div>
    </section>

<?php else: ?>
    <!-- CHECKOUT: details form on the left, order summary on the right (summary first on phones). -->
    <section class="section section--checkout" id="checkout" aria-label="Checkout">
      <div class="column stack stack--loose">
        <ol class="checkout-steps" aria-label="Checkout progress">
          <li><a href="<?= e(url('store#cart')) ?>">Cart</a></li>
          <li aria-current="step">Details and payment</li>
          <li>Done</li>
        </ol>

        <div class="checkout">

          <form class="form form--groups checkout__form" action="php/handlers/checkout.php" method="post" data-js="checkout-form" novalidate>
            <?= store_form_fields() ?>
<?php if ($errors): ?>
            <div class="form__status form__status--error" role="alert">Please check: <?= e(implode(', ', array_map('field_label', array_keys($errors)))) ?>.</div>
<?php endif; ?>

            <!-- 1. CONTACT -->
            <fieldset class="form__group">
              <legend class="form__legend">1. Contact</legend>
              <div class="form__field">
                <label class="form__label form__label--required" for="co-email">Email</label>
                <input class="form__control" id="co-email" name="email" type="email" autocomplete="email" required value="<?= $value('email') ?>"<?= $aria('email') ?>>
                <?= $error('email') ?>
                <p class="form__hint">We send the order receipt here.</p>
              </div>
              <div class="form__field">
                <label class="form__label form__label--required" for="co-phone">Mobile phone (WhatsApp)</label>
                <input class="form__control" id="co-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" required value="<?= $value('phone') ?>"<?= $aria('phone') ?>>
                <?= $error('phone') ?>
              </div>
            </fieldset>

            <!-- 2. DELIVERY: choices from config/products.php > delivery -->
            <fieldset class="form__group">
              <legend class="form__legend">2. Delivery</legend>
              <fieldset class="form__choices radio-cards">
                <legend class="form__label">How do you want to receive it?</legend>
<?php foreach ($deliveries as $key => $d): $cents = price_cents((string) $d['price']); $t = cart_totals((string) $key); ?>
                <label class="radio-card">
                  <input type="radio" name="delivery" value="<?= e($key) ?>"<?= $key === $delivery ? ' checked' : '' ?>
                         data-js="delivery-choice" data-shipping="<?= e(totals_shipping_text($t)) ?>" data-total="<?= e(totals_total_text($t)) ?>">
                  <span class="radio-card__text">
                    <span class="radio-card__title"><?= e($d['label']) ?></span>
                    <span class="radio-card__detail"><?= e($d['detail'] ?? '') ?></span>
                  </span>
                  <span class="radio-card__aside"><?= $cents === 0 ? 'Free' : e(money($cents)) ?></span>
                </label>
<?php endforeach; ?>
                <?= $error('delivery') ?>
              </fieldset>
              <div class="form__row">
                <div class="form__field">
                  <label class="form__label form__label--required" for="co-name">Full name</label>
                  <input class="form__control" id="co-name" name="name" type="text" autocomplete="name" required value="<?= $value('name') ?>"<?= $aria('name') ?>>
                  <?= $error('name') ?>
                </div>
                <div class="form__field">
                  <label class="form__label" for="co-tax_id">ID or tax number (for the invoice)</label>
                  <input class="form__control" id="co-tax_id" name="tax_id" type="text" inputmode="numeric" autocomplete="off" value="<?= $value('tax_id') ?>">
                </div>
              </div>
              <!-- Address fields: required only for a delivery with needs_address (the server checks). -->
              <div class="form__field">
                <label class="form__label" for="co-address">Address</label>
                <input class="form__control" id="co-address" name="address" type="text" autocomplete="street-address" value="<?= $value('address') ?>"<?= $aria('address') ?>>
                <?= $error('address') ?>
              </div>
              <div class="form__row">
                <div class="form__field">
                  <label class="form__label" for="co-city">City</label>
                  <input class="form__control" id="co-city" name="city" type="text" autocomplete="address-level2" value="<?= $value('city') ?>"<?= $aria('city') ?>>
                  <?= $error('city') ?>
                </div>
                <div class="form__field">
                  <label class="form__label" for="co-region">Province</label>
                  <input class="form__control" id="co-region" name="region" type="text" autocomplete="address-level1" value="<?= $value('region') ?>"<?= $aria('region') ?>>
                  <?= $error('region') ?>
                </div>
              </div>
              <div class="form__field">
                <label class="form__label" for="co-notes">Delivery notes</label>
                <input class="form__control" id="co-notes" name="notes" type="text" autocomplete="off" aria-describedby="co-notes-hint" value="<?= $value('notes') ?>">
                <p class="form__hint" id="co-notes-hint">A landmark or a time that suits you.</p>
              </div>
            </fieldset>

            <!-- 3. PAYMENT: choices from config/products.php > payments (Card only once a payment company is set up) -->
            <fieldset class="form__group">
              <legend class="form__legend">3. Payment</legend>
              <fieldset class="form__choices radio-cards">
                <legend class="form__label">How do you want to pay?</legend>
<?php foreach ($payments as $key => $p): ?>
                <label class="radio-card">
                  <input type="radio" name="payment" value="<?= e($key) ?>"<?= $key === $payment ? ' checked' : '' ?>>
                  <span class="radio-card__text">
                    <span class="radio-card__title"><?= e($p['label']) ?></span>
                    <span class="radio-card__detail"><?= e($p['detail'] ?? '') ?></span>
                  </span>
                </label>
<?php endforeach; ?>
                <?= $error('payment') ?>
              </fieldset>
            </fieldset>

            <div class="form__field">
              <label class="form__choice">
                <input type="checkbox" name="terms" value="yes" required<?= ($old['terms'] ?? '') === 'yes' ? ' checked' : '' ?><?= $aria('terms') ?>>
                <span>I accept the <a href="<?= e(url('terms')) ?>">terms of sale</a> and the <a href="<?= e(url('privacy')) ?>">privacy policy</a>.</span>
              </label>
              <?= $error('terms') ?>
            </div>
            <div class="visually-hidden" aria-hidden="true">
              <label>Leave this field empty <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
            </div>
            <div class="form__actions">
              <button class="btn btn--primary" type="submit">Place order<span data-js="place-total"><?= $totals['total'] !== null ? ' &middot; ' . e(money($totals['total'])) : '' ?></span></button>
            </div>
            <p class="secure-note">
              <svg class="icon" aria-hidden="true" focusable="false"><use href="<?= e(asset('assets/icons/sprite.svg')) ?>#icon-lock"></use></svg>
              Secure checkout. Your details are sent encrypted.
            </p>
            <?= render_trust_points() ?>
          </form>

          <!-- ORDER SUMMARY: compact cart lines and totals. Folded on phones (js/main.js). -->
          <aside class="card checkout__summary" aria-labelledby="summary-title">
            <details class="checkout__fold" data-js="checkout-fold" open>
              <summary class="checkout__summary-title">
                <h2 id="summary-title">Order summary</h2>
                <span class="checkout__toggle">Show items</span>
              </summary>
              <ul class="cart-lines cart-lines--compact">
<?= render_cart_lines($lines, 'compact') ?>
              </ul>
            </details>
            <dl class="summary">
              <?= render_totals($totals) ?>
            </dl>
            <p class="drawer__note"><a href="<?= e(url('store#cart')) ?>">Edit cart</a></p>
          </aside>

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
