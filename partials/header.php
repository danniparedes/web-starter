<?php
/* HEADER — skip link + site header. Menu, logo and social icons come from config/site.php. */
$current = $page['id'] ?? '';
?>
  <a class="skip-link" href="#main">Skip to main content</a>

  <header class="section section--header">
    <div class="column thirds">

      <?= render_logo() ?>

      <nav class="nav" aria-label="Main">
        <button class="nav__toggle" type="button"
                aria-expanded="false" aria-controls="nav-list"
                data-js="nav-toggle">Menu</button>
        <?= render_menu(config('menu', []), $current) ?>
      </nav>

      <div class="header__actions">
        <?php if (store_enabled() && feature('store.headerCart')) : $cartCount = cart_count(); ?>
        <!-- CART LINK (switch: store.headerCart). Opens the Cart drawer on pages that have one,
             otherwise goes to the cart on the Store page. Hidden on a site without a store. -->
        <a class="cart-link" href="<?= e(url('store')) ?>#cart" data-js="cart-open">
          <svg class="cart-link__icon icon" aria-hidden="true" focusable="false"><use href="<?= e(asset('assets/icons/sprite.svg')) ?>#icon-cart"></use></svg>
          <span class="cart-link__count" data-js="cart-count"<?= $cartCount ? '' : ' hidden' ?>><?= $cartCount ?></span>
          <span class="visually-hidden">items in your cart</span>
        </a>
        <?php endif; ?>
        <?= render_social(config('social', [])) ?>
      </div>

    </div>
  </header>
