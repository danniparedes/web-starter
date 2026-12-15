<?php
/* CHECKOUT — Checkout page (Checkout + Order confirmation). Header, footer, menu and chat bubble
   come from partials/ and config/site.php. Edit the content between <main> and </main>.
   DESIGN ONLY, like the Store page: Place order checks the fields and then scrolls to the Order
   confirmation; nothing is saved, sent or charged (php/handlers/checkout.php does not exist yet).
   Card numbers are never typed on this site: the payment company's own secure page takes them.
   Do not launch this page until the store is built. It stays out of search engines (noindex). */
require_once dirname(__DIR__) . '/php/bootstrap.php';
$page = ['id' => 'checkout', 'title' => 'Checkout', 'description' => 'Checkout: delivery and payment details for your order.', 'noindex' => true];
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
            <li><a href="<?= url('index') ?>">Home</a></li>
            <li><a href="<?= url('store') ?>">Store</a></li>
            <li aria-current="page">Checkout</li>
          </ol>
        </nav>
        <h1 id="page-title">Checkout</h1>
      </div>
    </section>

    <!-- CHECKOUT: details form on the left, order summary on the right (summary first on phones).
         One page, three groups, like most online shops: Contact, Delivery, Payment.
         BACKEND: the PHP stage (php/handlers/checkout.php) checks the cart again on the server,
         saves the order and sends the buyer to the payment company or to the Order confirmation.
         Card details are NEVER typed on this site: the payment company's secure page takes them. -->
    <section class="section section--checkout" id="checkout" aria-label="Checkout">
      <div class="column stack stack--loose">
        <ol class="checkout-steps" aria-label="Checkout progress">
          <li><a href="<?= url('store') ?>#cart">Cart</a></li>
          <li aria-current="step">Details and payment</li>
          <li>Done</li>
        </ol>

        <div class="checkout">

          <form class="form form--groups checkout__form" action="php/handlers/checkout.php" method="post" data-js="checkout-form" novalidate>

            <!-- 1. CONTACT -->
            <fieldset class="form__group">
              <legend class="form__legend">1. Contact</legend>
              <div class="form__field">
                <label class="form__label form__label--required" for="co-email">Email</label>
                <input class="form__control" id="co-email" name="email" type="email" autocomplete="email" required>
                <p class="form__hint" id="co-email-hint">We send the order receipt here.</p>
              </div>
              <div class="form__field">
                <label class="form__label form__label--required" for="co-phone">Mobile phone (WhatsApp)</label>
                <input class="form__control" id="co-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" required>
              </div>
            </fieldset>

            <!-- 2. DELIVERY -->
            <fieldset class="form__group">
              <legend class="form__legend">2. Delivery</legend>
              <fieldset class="form__choices radio-cards">
                <legend class="form__label">How do you want to receive it?</legend>
                <label class="radio-card">
                  <input type="radio" name="delivery" value="home" checked>
                  <span class="radio-card__text">
                    <span class="radio-card__title">Home delivery</span>
                    <span class="radio-card__detail">[Delivery time, for example: 2 to 4 working days.]</span>
                  </span>
                  <span class="radio-card__aside">[$00.00]</span>
                </label>
                <label class="radio-card">
                  <input type="radio" name="delivery" value="pickup">
                  <span class="radio-card__text">
                    <span class="radio-card__title">Pick up at the store</span>
                    <span class="radio-card__detail">[Store address and opening hours.]</span>
                  </span>
                  <span class="radio-card__aside">Free</span>
                </label>
              </fieldset>
              <div class="form__row">
                <div class="form__field">
                  <label class="form__label form__label--required" for="co-name">Full name</label>
                  <input class="form__control" id="co-name" name="name" type="text" autocomplete="name" required>
                </div>
                <div class="form__field">
                  <label class="form__label" for="co-taxid">ID or tax number (for the invoice)</label>
                  <input class="form__control" id="co-taxid" name="tax_id" type="text" inputmode="numeric" autocomplete="off">
                </div>
              </div>
              <div class="form__field">
                <label class="form__label form__label--required" for="co-address">Address</label>
                <input class="form__control" id="co-address" name="address" type="text" autocomplete="street-address" required>
              </div>
              <div class="form__row">
                <div class="form__field">
                  <label class="form__label form__label--required" for="co-city">City</label>
                  <input class="form__control" id="co-city" name="city" type="text" autocomplete="address-level2" required>
                </div>
                <div class="form__field">
                  <label class="form__label form__label--required" for="co-region">Province</label>
                  <select class="form__control" id="co-region" name="region" autocomplete="address-level1" required>
                    <option value="">Choose one&hellip;</option>
                    <option value="[region-1]">[Province 1]</option>
                    <option value="[region-2]">[Province 2]</option>
                  </select>
                </div>
              </div>
              <div class="form__field">
                <label class="form__label" for="co-notes">Delivery notes</label>
                <input class="form__control" id="co-notes" name="notes" type="text" autocomplete="off" aria-describedby="co-notes-hint">
                <p class="form__hint" id="co-notes-hint">A landmark or a time that suits you.</p>
              </div>
            </fieldset>

            <!-- 3. PAYMENT: keep only the methods the client really takes. -->
            <fieldset class="form__group">
              <legend class="form__legend">3. Payment</legend>
              <fieldset class="form__choices radio-cards">
                <legend class="form__label">How do you want to pay?</legend>
                <label class="radio-card">
                  <input type="radio" name="payment" value="card" checked>
                  <span class="radio-card__text">
                    <span class="radio-card__title">Credit or debit card</span>
                    <span class="radio-card__detail">After you press Place order you pay on the secure page of [Payment company]. We never see your card number.</span>
                  </span>
                  <span class="radio-card__aside">[Card logos]</span>
                </label>
                <label class="radio-card">
                  <input type="radio" name="payment" value="transfer">
                  <span class="radio-card__text">
                    <span class="radio-card__title">Bank transfer</span>
                    <span class="radio-card__detail">We send the bank details by email and WhatsApp. Your order ships once the payment arrives.</span>
                  </span>
                </label>
                <label class="radio-card">
                  <input type="radio" name="payment" value="cash">
                  <span class="radio-card__text">
                    <span class="radio-card__title">Cash on delivery</span>
                    <span class="radio-card__detail">[Only for some cities: say which.]</span>
                  </span>
                </label>
              </fieldset>
            </fieldset>

            <div class="form__field">
              <label class="form__choice">
                <input type="checkbox" name="terms" value="yes" required>
                <span>I accept the <a href="<?= url('terms') ?>">terms of sale</a> and the <a href="<?= url('privacy') ?>">privacy policy</a>.</span>
              </label>
            </div>
            <div class="visually-hidden" aria-hidden="true">
              <label>Leave this field empty <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
            </div>
            <div class="form__actions">
              <button class="btn btn--primary" type="submit">Place order &middot; [$00.00]</button>
            </div>
            <p class="secure-note">
              <svg class="icon" aria-hidden="true" focusable="false"><use href="<?= e(asset('assets/icons/sprite.svg')) ?>#icon-lock"></use></svg>
              Secure checkout. Your details are sent encrypted.
            </p>
          </form>

          <!-- ORDER SUMMARY: compact cart lines, discount code, totals.
               Folded on phones (js/main.js); always open from tablets up. -->
          <aside class="card checkout__summary" aria-labelledby="summary-title">
            <details class="checkout__fold" data-js="checkout-fold" open>
              <summary class="checkout__summary-title">
                <h2 id="summary-title" class="h3">Order summary</h2>
                <span class="checkout__toggle">Show items</span>
              </summary>
              <ul class="cart-lines cart-lines--compact">
              <li class="cart-line">
                <figure class="figure figure--square cart-line__thumb">
                  <span class="figure__placeholder">IMG</span>
                  <span class="cart-line__qty"><span class="visually-hidden">Quantity: </span>1</span>
                </figure>
                <div class="cart-line__info">
                  <p class="cart-line__name">[Product name 1]</p>
                  <p class="cart-line__meta">[Option 1]</p>
                </div>
                <p class="cart-line__price">[$00.00]</p>
              </li>
              <li class="cart-line">
                <figure class="figure figure--square cart-line__thumb">
                  <span class="figure__placeholder">IMG</span>
                  <span class="cart-line__qty"><span class="visually-hidden">Quantity: </span>2</span>
                </figure>
                <div class="cart-line__info">
                  <p class="cart-line__name">[Product name 3]</p>
                  <p class="cart-line__meta">[Option 2]</p>
                </div>
                <p class="cart-line__price">[$00.00]</p>
              </li>
              </ul>
            </details>
            <form class="checkout__discount" action="php/handlers/checkout.php" method="post" data-feature="store.discount">
              <label class="visually-hidden" for="co-code">Discount code</label>
              <input class="form__control" id="co-code" name="code" type="text" placeholder="Discount code" autocomplete="off">
              <button class="btn btn--outline" type="submit">Apply</button>
            </form>
            <dl class="summary">
              <div class="summary__row"><dt>Subtotal</dt><dd>[$00.00]</dd></div>
              <div class="summary__row"><dt>Shipping</dt><dd>[$00.00]</dd></div>
              <div class="summary__row"><dt>[Tax name]</dt><dd>[$00.00]</dd></div>
              <div class="summary__row summary__row--total"><dt>Total</dt><dd>[$00.00]</dd></div>
            </dl>
            <p class="drawer__note"><a href="<?= url('store') ?>#cart">Edit cart</a></p>
          </aside>

        </div>
      </div>
    </section>

    <!-- ORDER CONFIRMATION: shown after Place order (the PHP stage shows it on its own,
         with the real order number; here it sits under the form so the design can be seen). -->
    <section class="section section--alt section--order-done" id="order-done" aria-labelledby="done-title">
      <div class="column column--narrow stack">
        <span class="order-done__icon">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="<?= e(asset('assets/icons/sprite.svg')) ?>#icon-check"></use></svg>
        </span>
        <h2 id="done-title">Thank you, [First name]. Your order is in.</h2>
        <p class="lead">Order number <strong>[#0000]</strong>. We sent a copy to [email].</p>
        <ol class="steps">
          <li class="steps__item"><h3 class="steps__title">We confirm</h3><p>[We check stock and write to you on WhatsApp.]</p></li>
          <li class="steps__item"><h3 class="steps__title">You pay</h3><p>[Card: already paid. Transfer: send the receipt.]</p></li>
          <li class="steps__item"><h3 class="steps__title">We deliver</h3><p>[Delivery time and how to track it.]</p></li>
        </ol>
        <dl class="card summary">
          <div class="summary__row"><dt>Delivery</dt><dd>[Home delivery, City]</dd></div>
          <div class="summary__row"><dt>Payment</dt><dd>[Bank transfer]</dd></div>
          <div class="summary__row summary__row--total"><dt>Total</dt><dd>[$00.00]</dd></div>
        </dl>
        <p><a class="btn btn--primary" href="<?= url('store') ?>">Keep shopping</a></p>
      </div>
    </section>
  </main>

<?php
require SITE_ROOT . '/partials/footer.php';
require SITE_ROOT . '/partials/chat-bubble.php';
require SITE_ROOT . '/partials/scripts.php';
?>
</body>
</html>
