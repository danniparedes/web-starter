<?php
/* CART DRAWER — printed on every page of a site with a store (from partials/scripts.php).
   Opens after "Add to cart" (the handler sets a flag, data-open below) and from the header
   Cart link. Changing a quantity or pressing Remove posts to php/handlers/cart.php. */
if (!store_enabled()) {
    return;
}
$drawerLines = cart_lines();
$drawerOpen  = cart_take_open();
$drawerTotal = cart_totals();
?>
  <dialog class="drawer" data-js="cart-drawer" aria-labelledby="drawer-title"<?= $drawerOpen ? ' data-open' : '' ?>>
    <div class="drawer__head">
      <h2 id="drawer-title">Your cart</h2>
      <button class="drawer__close" type="button" data-js="cart-close">
        <svg class="icon" aria-hidden="true" focusable="false"><use href="<?= e(asset('assets/icons/sprite.svg')) ?>#icon-close"></use></svg>
        <span class="visually-hidden">Close cart</span>
      </button>
    </div>
<?php if (!$drawerLines): ?>
    <div class="drawer__body">
      <p>Your cart is empty.</p>
    </div>
    <div class="drawer__foot">
      <a class="btn btn--primary" href="<?= e(url('store')) ?>">Go to the store</a>
    </div>
<?php else: ?>
    <form class="drawer__body" action="php/handlers/cart.php" method="post" data-js="cart-form">
      <?= store_form_fields() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="from" value="drawer">
<?php if ($drawerOpen): ?>
      <p class="added" role="status">
        <svg class="icon" aria-hidden="true" focusable="false"><use href="<?= e(asset('assets/icons/sprite.svg')) ?>#icon-check"></use></svg>
        Added to your cart
      </p>
<?php endif; ?>
      <ul class="cart-lines">
<?= render_cart_lines($drawerLines) ?>
      </ul>
      <noscript><p><button class="btn btn--outline" type="submit">Update cart</button></p></noscript>
    </form>
    <div class="drawer__foot">
      <dl class="summary">
        <div class="summary__row summary__row--total"><dt>Subtotal</dt><dd><?= e(money($drawerTotal['subtotal'])) ?></dd></div>
      </dl>
      <p class="drawer__note">Shipping and taxes are worked out at checkout.</p>
      <a class="btn btn--primary" href="<?= e(url('checkout')) ?>">Checkout</a>
      <a class="btn btn--outline" href="<?= e(url('store#cart')) ?>">View cart</a>
    </div>
<?php endif; ?>
  </dialog>
