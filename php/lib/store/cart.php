<?php
declare(strict_types=1);

/* ==========================================================================
   STORE CART — the visitor's cart, kept in their session (no database).
   The session holds only SKU, option and quantity. Names and prices are always
   read again from config/products.php, so a visitor can never change a price.
   ========================================================================== */

/** Line key: one line per product + option ("SKU-001|Blue"). */
function cart_key(string $sku, string $option): string
{
    return $sku . '|' . $option;
}

/** @return array<string, array{sku:string, option:string, qty:int}> */
function cart_raw(): array
{
    return isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
}

function cart_save(array $lines): void
{
    $_SESSION['cart'] = $lines;
}

function cart_max_qty(): int
{
    return max(1, (int) store_config('max_quantity', 10));
}

/** Add a product. Returns an error message, or '' when it worked. */
function cart_add(string $sku, string $option, int $qty): string
{
    $item = product($sku);
    if (!$item || !product_buyable($item)) {
        return 'This product cannot be bought right now.';
    }
    $options = product_options($item);
    if ($options && !in_array($option, $options, true)) {
        return 'Please choose an option.';
    }
    if (!$options) {
        $option = '';
    }
    $lines = cart_raw();
    $key   = cart_key($sku, $option);
    $now   = $lines[$key]['qty'] ?? 0;
    $lines[$key] = ['sku' => $sku, 'option' => $option, 'qty' => min(cart_max_qty(), $now + max(1, $qty))];
    cart_save($lines);
    return '';
}

/** Set the quantity of one line; 0 removes it. */
function cart_set(string $key, int $qty): void
{
    $lines = cart_raw();
    if (!isset($lines[$key])) {
        return;
    }
    if ($qty <= 0) {
        unset($lines[$key]);
    } else {
        $lines[$key]['qty'] = min(cart_max_qty(), $qty);
    }
    cart_save($lines);
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/**
 * The cart lines with product data and line totals. Products that left the
 * catalog, lost their price or went out of stock are dropped here.
 * @return array<int, array{key:string, sku:string, option:string, qty:int, name:string, cents:int, total:int, product:array}>
 */
function cart_lines(): array
{
    $out = [];
    foreach (cart_raw() as $key => $line) {
        $item = product((string) ($line['sku'] ?? ''));
        if (!$item || !product_buyable($item)) {
            continue;
        }
        $qty = max(1, min(cart_max_qty(), (int) ($line['qty'] ?? 1)));
        $out[] = [
            'key'     => (string) $key,
            'sku'     => $item['sku'],
            'option'  => (string) ($line['option'] ?? ''),
            'qty'     => $qty,
            'name'    => (string) $item['name'],
            'cents'   => (int) $item['cents'],
            'total'   => (int) $item['cents'] * $qty,
            'product' => $item,
        ];
    }
    return $out;
}

/** Number of items (not lines) for the header Cart link. */
function cart_count(): int
{
    return array_sum(array_column(cart_lines(), 'qty'));
}

/**
 * Totals. $delivery = a key of store_config('delivery'), or '' before the buyer picks one.
 * @return array{subtotal:int, shipping:?int, tax:?int, tax_included:bool, total:?int}
 * shipping / total are null while the delivery price is a placeholder.
 */
function cart_totals(string $delivery = ''): array
{
    $subtotal = array_sum(array_column(cart_lines(), 'total'));
    $options  = (array) store_config('delivery', []);
    $shipping = $delivery !== '' && isset($options[$delivery]) ? price_cents((string) $options[$delivery]['price']) : 0;

    $taxCfg   = (array) store_config('tax', []);
    $rate     = trim((string) ($taxCfg['rate'] ?? ''));
    $included = !empty($taxCfg['included']);
    $tax      = null;
    if ($rate !== '' && is_numeric($rate)) {
        // Included: the part of the price that is tax. Added: tax on top of the subtotal.
        $tax = $included
            ? (int) round($subtotal - $subtotal / (1 + (float) $rate / 100))
            : (int) round($subtotal * (float) $rate / 100);
    }
    $total = $shipping === null ? null : $subtotal + $shipping + ($tax !== null && !$included ? $tax : 0);

    return ['subtotal' => $subtotal, 'shipping' => $shipping, 'tax' => $tax, 'tax_included' => $included, 'total' => $total];
}

/** Show the Cart drawer open on the next page load (after Add to cart). */
function cart_flash_open(): void
{
    $_SESSION['cart_open'] = true;
}

/** Read and clear the "open the drawer" flag. */
function cart_take_open(): bool
{
    $open = !empty($_SESSION['cart_open']);
    unset($_SESSION['cart_open']);
    return $open;
}
