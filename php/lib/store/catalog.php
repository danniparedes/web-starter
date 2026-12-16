<?php
declare(strict_types=1);

/* ==========================================================================
   STORE CATALOG — reads config/products.php and prepares products for pages.
   Money is handled in cents (whole numbers) so totals never get rounding errors.
   ========================================================================== */

/** Is the store set up on this site? (products file present and the cart switch on) */
function store_enabled(): bool
{
    return is_file(SITE_ROOT . '/config/products.php') && feature('store.cart');
}

/** Read a store setting: store_config('delivery'). The file is read once per request. */
function store_config(?string $key = null, $default = null)
{
    static $data = null;
    if ($data === null) {
        $file = SITE_ROOT . '/config/products.php';
        $data = is_file($file) ? (array) require $file : [];
    }
    if ($key === null) {
        return $data;
    }
    return $data[$key] ?? $default;
}

/** '19.90' -> 1990. Returns null for '' (price not confirmed yet) or anything that is not a price. */
function price_cents(string $price): ?int
{
    $price = trim($price);
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $price)) {
        return null;
    }
    [$whole, $part] = array_pad(explode('.', $price), 2, '0');
    return (int) $whole * 100 + (int) str_pad($part, 2, '0');
}

/** 1990 -> '$19.90'. null -> '[$00.00]' placeholder. */
function money(?int $cents): string
{
    if ($cents === null) {
        return '[$00.00]';
    }
    return store_config('currency_symbol', '$') . number_format($cents / 100, 2, '.', ',');
}

/** Every product from the Catalog connector, keyed by SKU, cleaned, with 'sku' and 'cents' added. */
function products(): array
{
    static $list = null;
    if ($list === null) {
        $list = [];
        foreach (connector('catalog')->items() as $sku => $item) {
            $sku = (string) $sku;
            if (!preg_match('/^[A-Za-z0-9-]{1,40}$/', $sku)) {
                continue;
            }
            $item = (array) $item + ['name' => '', 'price' => '', 'was' => '', 'category' => '', 'badge' => '', 'stock' => true,
                                     'summary' => '', 'details' => [], 'options' => [], 'images' => []];
            $item['sku']       = $sku;
            $item['cents']     = price_cents((string) $item['price']);
            $item['was_cents'] = price_cents((string) $item['was']);
            $list[$sku] = $item;
        }
    }
    return $list;
}

function product(string $sku): ?array
{
    return products()[$sku] ?? null;
}

/** Can this product be put in the cart? (confirmed price and in stock) */
function product_buyable(array $item): bool
{
    return $item['cents'] !== null && !empty($item['stock']);
}

/** Option values of a product ([] when it has none). */
function product_options(array $item): array
{
    return array_values(array_map('strval', (array) ($item['options']['values'] ?? [])));
}

/** Link to a product photo, or '' to show the placeholder. $n = 0 for the main photo. */
function product_image(array $item, int $n = 0): string
{
    $file = (string) ($item['images'][$n] ?? '');
    return ($file !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $file)) ? asset('assets/img/products/' . $file) : '';
}

/**
 * The store grid: search (q), category, sort and page from the address.
 * @return array{items: array, page: int, pages: int, q: string, category: string, sort: string}
 */
function catalog_query(array $get): array
{
    $q        = mb_substr(trim((string) ($get['q'] ?? '')), 0, 60);
    $category = (string) ($get['category'] ?? '');
    $sort     = (string) ($get['sort'] ?? 'new');
    $items    = array_values(products());

    if ($category !== '' && isset(store_config('categories', [])[$category])) {
        $items = array_values(array_filter($items, fn ($p) => $p['category'] === $category));
    } else {
        $category = '';
    }
    if ($q !== '') {
        $items = array_values(array_filter($items, fn ($p) => mb_stripos($p['name'] . ' ' . $p['summary'], $q) !== false));
    }
    // 'new' keeps the order of the products file (newest first is the editor's job).
    if ($sort === 'price-asc' || $sort === 'price-desc') {
        usort($items, function ($a, $b) use ($sort) {
            $diff = ($a['cents'] ?? PHP_INT_MAX) <=> ($b['cents'] ?? PHP_INT_MAX);
            return $sort === 'price-asc' ? $diff : -$diff;
        });
    } else {
        $sort = 'new';
    }

    $per   = max(1, (int) store_config('per_page', 12));
    $pages = max(1, (int) ceil(count($items) / $per));
    $page  = min($pages, max(1, (int) ($get['page'] ?? 1)));

    return [
        'items'    => array_slice($items, ($page - 1) * $per, $per),
        'page'     => $page,
        'pages'    => $pages,
        'q'        => $q,
        'category' => $category,
        'sort'     => $sort,
    ];
}

/** Store handlers: stop unless this is a POST from this site with a valid token, on a site with a store. */
function store_guard_post(): void
{
    if (!store_enabled()) {
        form_respond(false, 'This site has no store.', [], 404);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        form_respond(false, 'Please use the buttons on the website.', [], 405);
    }
    if (!origin_ok()) {
        form_respond(false, 'This request was not accepted.', [], 403);
    }
    if (!csrf_check((string) ($_POST['csrf_token'] ?? ''))) {
        form_respond(false, 'Your session expired. Please reload the page and try again.', [], 403);
    }
}

/** Send the visitor to another page (303: the browser loads it with GET). */
function store_redirect(string $to): void
{
    header('Cache-Control: no-store');
    header('Location: ' . $to, true, 303);
    exit;
}
