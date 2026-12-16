<?php
/* PRODUCT — one product: photos on the left, details and the buy box on the right.
   The product comes from config/products.php by its SKU: product?sku=SKU-001.
   An unknown SKU shows the 404 page. Photos: main 1200 x 1200, thumbnails 800 x 800. */
require_once dirname(__DIR__) . '/php/bootstrap.php';
$item = store_enabled() ? product((string) ($_GET['sku'] ?? '')) : null;
if (!$item) {
    http_response_code(404);
    require SITE_ROOT . '/pages/404.php';
    return;
}
$options = product_options($item);
$page = ['id' => 'product', 'title' => (string) $item['name'], 'description' => mb_substr((string) $item['summary'], 0, 160), 'noindex' => true];
require SITE_ROOT . '/partials/head.php';
?>
<body>

<?php require SITE_ROOT . '/partials/header.php'; ?>

  <main id="main">

    <!-- PRODUCT DETAIL: photos on the left, details and buy box on the right -->
    <section class="section section--product-detail" id="product-detail" aria-labelledby="page-title">
      <div class="column stack">
        <nav aria-label="Breadcrumb">
          <ol class="breadcrumb">
            <li><a href="<?= e(url('index')) ?>">Home</a></li>
            <li><a href="<?= e(url('store')) ?>">Store</a></li>
            <li aria-current="page"><?= e($item['name']) ?></li>
          </ol>
        </nav>
        <div class="halves halves--top">
          <div class="stack">
            <?= render_product_figure($item, 0, 'figure figure--square', '1200 × 1200') ?>
<?php if (count((array) $item['images']) > 1): ?>
            <ul class="thumbs" aria-label="More photos">
<?php for ($n = 1; $n < count((array) $item['images']); $n++): ?>
              <li><?= render_product_figure($item, $n) ?></li>
<?php endfor; ?>
            </ul>
<?php endif; ?>
          </div>
          <div class="stack">
<?php if (!empty($item['stock'])): ?>
            <span class="badge badge--success">In stock</span>
<?php else: ?>
            <span class="badge">Out of stock</span>
<?php endif; ?>
            <h1 id="page-title"><?= e($item['name']) ?></h1>
            <?= render_price($item) ?>
            <p><?= e($item['summary']) ?></p>
<?php if (product_buyable($item)): ?>
            <form class="form" action="php/handlers/cart.php" method="post" data-js="add-to-cart">
              <?= store_form_fields() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="sku" value="<?= e($item['sku']) ?>">
<?php if ($options): ?>
              <div class="form__field">
                <label class="form__label form__label--required" for="pd-option"><?= e($item['options']['label'] ?? 'Option') ?></label>
                <select class="form__control" id="pd-option" name="option" required>
                  <option value="">Choose one&hellip;</option>
<?php foreach ($options as $value): ?>
                  <option value="<?= e($value) ?>"><?= e($value) ?></option>
<?php endforeach; ?>
                </select>
              </div>
<?php endif; ?>
              <div class="form__field">
                <label class="form__label form__label--required" for="pd-qty">Quantity</label>
                <div class="qty" data-js="qty">
                  <button class="qty__btn" type="button" data-js="qty-down" aria-label="One less">&minus;</button>
                  <input class="qty__input" id="pd-qty" name="quantity" type="number" min="1" max="<?= cart_max_qty() ?>" value="1" required>
                  <button class="qty__btn" type="button" data-js="qty-up" aria-label="One more">+</button>
                </div>
              </div>
              <div class="form__actions">
                <button class="btn btn--primary" type="submit">Add to cart</button>
              </div>
            </form>
            <?= render_trust_points() ?>
<?php else: ?>
            <p class="drawer__note"><?= empty($item['stock']) ? 'This product is out of stock.' : 'Price coming soon.' ?></p>
<?php endif; ?>
<?php if ($item['details']): ?>
            <ul class="list">
<?php foreach ((array) $item['details'] as $detail): ?>
              <li><?= e($detail) ?></li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
          </div>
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
