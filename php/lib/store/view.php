<?php
declare(strict_types=1);

/* ==========================================================================
   STORE VIEWS — markup shared by the Store, Product and Checkout pages and the
   Cart drawer. Same classes as the design in templates/store.html and
   templates/checkout.html (Name Index: Cart line, Quantity stepper, Product card).
   ========================================================================== */

/** Hidden fields every store form sends: security token + "JavaScript is on" flag (set by js/main.js). */
function store_form_fields(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'
         . '<input type="hidden" name="js" value="0" data-js="js-flag">';
}

/** Product photo, or the grey placeholder when there is none. */
function render_product_figure(array $item, int $n = 0, string $class = 'figure figure--square', string $size = '800 × 800'): string
{
    $src = product_image($item, $n);
    $inner = $src !== ''
        ? '<img src="' . e($src) . '" alt="' . e($item['name']) . '" loading="lazy">'
        : '<span class="figure__placeholder" data-size="' . e($size) . '">IMAGE</span>';
    return '<figure class="' . e($class) . '">' . $inner . '</figure>';
}

/** Price line: now, and the old price crossed out when there is one. */
function render_price(array $item): string
{
    $was = $item['was_cents'] !== null
        ? '<span class="price__was"><span class="visually-hidden">Was </span>' . e(money($item['was_cents'])) . '</span> '
        : '';
    return '<p class="price">' . $was . '<span class="price__now">' . e(money($item['cents'])) . '</span></p>';
}

/** Small label on a product card: New, Sale, Out of stock. */
function render_product_badge(array $item): string
{
    if (empty($item['stock'])) {
        return '<span class="badge">Out of stock</span>';
    }
    $badge = (string) $item['badge'];
    if ($badge === '') {
        return '';
    }
    return '<span class="badge' . (strcasecmp($badge, 'sale') === 0 ? ' badge--sale' : '') . '">' . e($badge) . '</span>';
}

/**
 * Cart lines.
 * $mode 'edit'    : Quantity stepper + Remove (inside a cart update form)
 *       'compact' : small photo with the quantity on it (Checkout summary)
 */
function render_cart_lines(array $lines, string $mode = 'edit'): string
{
    $html = '';
    foreach ($lines as $l) {
        $name = e($l['name']);
        $meta = $l['option'] !== '' ? '<p class="cart-line__meta">' . e($l['option']) . '</p>' : '';
        $src  = product_image($l['product']);
        $img  = $src !== '' ? '<img src="' . e($src) . '" alt="" loading="lazy">' : '<span class="figure__placeholder">IMG</span>';
        $link = e(url('product?sku=' . rawurlencode($l['sku'])));

        if ($mode === 'compact') {
            $html .= '<li class="cart-line"><figure class="figure figure--square cart-line__thumb">' . $img
                   . '<span class="cart-line__qty"><span class="visually-hidden">Quantity: </span>' . $l['qty'] . '</span></figure>'
                   . '<div class="cart-line__info"><p class="cart-line__name">' . $name . '</p>' . $meta . '</div>'
                   . '<p class="cart-line__price">' . e(money($l['total'])) . '</p></li>' . "\n";
            continue;
        }
        $key = e($l['key']);
        $max = cart_max_qty();
        $html .= '<li class="cart-line"><figure class="figure figure--square cart-line__thumb">' . $img . '</figure>'
               . '<div class="cart-line__info"><p class="cart-line__name"><a href="' . $link . '">' . $name . '</a></p>' . $meta
               . '<div class="cart-line__actions"><div class="qty" data-js="qty">'
               . '<button class="qty__btn" type="button" data-js="qty-down" aria-label="One less ' . $name . '">&minus;</button>'
               . '<input class="qty__input" type="number" name="qty[' . $key . ']" min="0" max="' . $max . '" value="' . $l['qty'] . '" aria-label="Quantity of ' . $name . '">'
               . '<button class="qty__btn" type="button" data-js="qty-up" aria-label="One more ' . $name . '">+</button></div>'
               . '<button class="cart-line__remove" type="submit" name="remove" value="' . $key . '">Remove<span class="visually-hidden"> ' . $name . '</span></button>'
               . '</div></div><p class="cart-line__price">' . e(money($l['total'])) . '</p></li>' . "\n";
    }
    return $html;
}

/** Summary rows: subtotal, shipping, tax, total. */
function render_totals(array $t, bool $withShipping = true): string
{
    // data-js hooks let js/main.js update Shipping and Total when the buyer picks another delivery.
    $row = fn ($dt, $dd, $extra = '', $hook = '') => '<div class="summary__row' . $extra . '"><dt>' . e($dt) . '</dt><dd'
        . ($hook !== '' ? ' data-js="' . $hook . '"' : '') . '>' . e($dd) . '</dd></div>';
    $html = $row('Subtotal', money($t['subtotal']));
    if ($withShipping) {
        $html .= $row('Shipping', totals_shipping_text($t), '', 'total-shipping');
    } else {
        $html .= $row('Shipping', 'Worked out at checkout');
    }
    if ($t['tax'] !== null) {
        $label = (string) (store_config('tax', [])['label'] ?? 'Tax');
        $html .= $row(($t['tax_included'] ? 'Includes ' : '') . $label, money($t['tax']));
    }
    $total = $withShipping ? $t['total'] : $t['subtotal'] + ($t['tax'] !== null && !$t['tax_included'] ? $t['tax'] : 0);
    $html .= $row('Total', $withShipping ? totals_total_text($t) : money($total), ' summary__row--total', $withShipping ? 'total-amount' : '');
    return $html;
}

function totals_shipping_text(array $t): string
{
    return $t['shipping'] === null ? 'To confirm' : ($t['shipping'] === 0 ? 'Free' : money($t['shipping']));
}

function totals_total_text(array $t): string
{
    return $t['total'] === null ? money($t['subtotal']) . ' + shipping' : money($t['total']);
}

/**
 * Reassurance lines (config/products.php > trust): short promises under Place order and the buy box.
 * Remove a line you cannot keep; an empty list prints nothing.
 */
function render_trust_points(): string
{
    $points = array_filter(array_map('strval', (array) store_config('trust', [])), fn ($t) => trim($t) !== '');
    if (!$points) {
        return '';
    }
    $icon = '<svg class="icon icon--small" aria-hidden="true" focusable="false"><use href="' . e(asset('assets/icons/sprite.svg')) . '#icon-check"></use></svg>';
    $html = '<ul class="trust-points" aria-label="Our promises">';
    foreach ($points as $text) {
        $html .= '<li>' . $icon . '<span>' . e($text) . '</span></li>';
    }
    return $html . '</ul>';
}

/** Bank details block for the Order confirmation (transfer orders only). */
function render_transfer_box(array $order): string
{
    if ($order['payment'] !== 'transfer' || !transfer_instructions()) {
        return '';
    }
    $html = '<div class="card stack"><h3 class="card__title">How to pay by bank transfer</h3><ul class="list">';
    foreach (transfer_instructions() as $line) {
        $html .= '<li>' . e($line) . '</li>';
    }
    return $html . '</ul><p>Please use <strong>' . e($order['id']) . '</strong> as the reference. We start preparing your order when the payment arrives.</p></div>';
}
