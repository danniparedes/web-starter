<?php
/* STORE — Store page: Store tools, Product grid, Cart, Trust cards.
   Header, footer, menu, chat bubble and the Cart drawer come from partials/ and config/site.php.
   Products, prices and categories come from config/products.php (no database): edit them there.
   Each product has its own page (pages/product.php?sku=...). Add to cart and the cart buttons
   post to php/handlers/cart.php; Checkout is pages/checkout.php.
   Keep it out of search engines (noindex) until the client has confirmed every price. */
require_once dirname(__DIR__) . '/php/bootstrap.php';
$view  = catalog_query($_GET);
$lines = cart_lines();
$page = ['id' => 'store', 'title' => 'Store', 'description' => '[One sentence: what the store sells.]', 'noindex' => true];
require SITE_ROOT . '/partials/head.php';
?>
<body>

<?php require SITE_ROOT . '/partials/header.php'; ?>

  <main id="main">

    <!-- PAGE BANNER: breadcrumb, h1, intro -->
    <section class="section section--page-banner" id="page-banner" aria-labelledby="page-title">
      <div class="column stack">
        <nav aria-label="Breadcrumb">
          <ol class="breadcrumb">
            <li><a href="<?= url('index') ?>">Home</a></li>
            <li aria-current="page">Store</li>
          </ol>
        </nav>
        <h1 id="page-title">Store</h1>
        <p class="lead">[One sentence about what you sell and who it is for.]</p>
<?php if (store_enabled()): ?>
        <p><a href="<?= e(url('track-order')) ?>">Already ordered? Track your order</a></p>
<?php endif; ?>
      </div>
    </section>

    <!-- STORE TOOLS: search, sort, categories (switch: store.filters).
         The form sends ?q=...&sort=... to this same page; categories come from config/products.php. -->
    <section class="section section--store-tools" id="store-tools" data-feature="store.filters" aria-label="Search and filter products">
      <div class="column stack">
        <form class="toolbar" role="search" action="<?= e(url('store')) ?>" method="get">
          <?php if (config('routing', 'query') !== 'pretty'): ?><input type="hidden" name="p" value="store"><?php endif; ?>
          <?php if ($view['category'] !== ''): ?><input type="hidden" name="category" value="<?= e($view['category']) ?>"><?php endif; ?>
          <div class="form__field">
            <label class="form__label" for="st-q">Search</label>
            <input class="form__control" id="st-q" name="q" type="search" autocomplete="off" value="<?= e($view['q']) ?>">
          </div>
          <div class="form__field">
            <label class="form__label" for="st-sort">Sort by</label>
            <select class="form__control" id="st-sort" name="sort">
<?php foreach (['new' => 'Newest', 'price-asc' => 'Price: low to high', 'price-desc' => 'Price: high to low'] as $value => $label): ?>
              <option value="<?= e($value) ?>"<?= $view['sort'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <button class="btn btn--primary" type="submit">Apply</button>
        </form>
        <ul class="chips" aria-label="Categories">
          <li><a class="chip" href="<?= e(url('store')) ?>"<?= $view['category'] === '' ? ' aria-current="true"' : '' ?>>All</a></li>
<?php foreach ((array) store_config('categories', []) as $key => $label): ?>
          <li><a class="chip" href="<?= e(url('store?category=' . rawurlencode((string) $key))) ?>"<?= $view['category'] === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?></a></li>
<?php endforeach; ?>
        </ul>
      </div>
    </section>

    <!-- PRODUCT GRID: one Product card per product in config/products.php. Photos: square, 800 x 800. -->
    <section class="section section--products" id="products" aria-labelledby="products-title">
      <div class="column stack stack--loose">
        <h2 id="products-title" class="visually-hidden">Products</h2>
<?php if (!$view['items']): ?>
        <p>No products match your search. <a href="<?= e(url('store')) ?>">See all products</a></p>
<?php endif; ?>
        <div class="grid grid--narrow">
<?php foreach ($view['items'] as $item): $link = url('product?sku=' . rawurlencode($item['sku'])); ?>
          <article class="card product">
            <a href="<?= e($link) ?>" tabindex="-1" aria-hidden="true"><?= render_product_figure($item) ?></a>
            <?= render_product_badge($item) ?>
            <h3 class="card__title"><a href="<?= e($link) ?>"><?= e($item['name']) ?></a></h3>
            <?= render_price($item) ?>
<?php if (!product_buyable($item)): ?>
            <p class="drawer__note"><?= empty($item['stock']) ? 'Out of stock' : 'Price coming soon' ?></p>
<?php elseif (product_options($item)): ?>
            <a class="btn btn--primary" href="<?= e($link) ?>">Choose options<span class="visually-hidden">: <?= e($item['name']) ?></span></a>
<?php else: ?>
            <form class="product__buy" action="php/handlers/cart.php" method="post" data-js="add-to-cart">
              <?= store_form_fields() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="sku" value="<?= e($item['sku']) ?>">
              <button class="btn btn--primary" type="submit">Add to cart<span class="visually-hidden">: <?= e($item['name']) ?></span></button>
            </form>
<?php endif; ?>
          </article>
<?php endforeach; ?>
        </div>
<?php if ($view['pages'] > 1): ?>
        <nav aria-label="Pagination">
          <ul class="pagination">
<?php for ($n = 1; $n <= $view['pages']; $n++):
        $query = http_build_query(array_filter(['category' => $view['category'], 'q' => $view['q'], 'sort' => $view['sort'] !== 'new' ? $view['sort'] : '', 'page' => $n > 1 ? $n : ''])); ?>
            <li><a class="pagination__link" href="<?= e(url('store' . ($query !== '' ? '?' . $query : ''))) ?>"<?= $n === $view['page'] ? ' aria-current="page"' : '' ?>><?= $n ?></a></li>
<?php endfor; ?>
          </ul>
        </nav>
<?php endif; ?>
      </div>
    </section>

    <!-- CART (switch: store.cart): the cart page part of the Store page.
         Quantities and Remove post to php/handlers/cart.php; Checkout goes to the Checkout page. -->
    <section class="section section--cart" id="cart" data-feature="store.cart" aria-labelledby="cart-title">
      <div class="column stack">
        <h2 id="cart-title">Your cart</h2>
<?php if (!$lines): ?>
        <p>Your cart is empty.</p>
<?php else: ?>
        <div class="checkout">
          <form action="php/handlers/cart.php" method="post" data-js="cart-form">
            <?= store_form_fields() ?>
            <input type="hidden" name="action" value="update">
            <ul class="cart-lines" aria-label="Cart items">
<?= render_cart_lines($lines) ?>
            </ul>
            <noscript><p><button class="btn btn--outline" type="submit">Update cart</button></p></noscript>
          </form>
          <div class="stack">
            <dl class="card summary">
              <?= render_totals(cart_totals(), false) ?>
            </dl>
            <a class="btn btn--primary" href="<?= e(url('checkout')) ?>">Checkout</a>
            <p class="drawer__note">[Short note: delivery times, returns, accepted payment methods.]</p>
          </div>
        </div>
<?php endif; ?>
      </div>
    </section>

    <!-- TRUST CARDS (switch: store.trust): reassurance before buying -->
    <section class="section section--alt section--trust" id="trust" data-feature="store.trust" aria-labelledby="trust-title">
      <div class="column stack">
        <h2 id="trust-title">[Why buy from us]</h2>
        <div class="grid">
          <div class="card"><h3 class="card__title">[Delivery]</h3><p>[One sentence.]</p></div>
          <div class="card"><h3 class="card__title">[Returns]</h3><p>[One sentence.]</p></div>
          <div class="card"><h3 class="card__title">[Secure payment]</h3><p>[One sentence.]</p></div>
        </div>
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
