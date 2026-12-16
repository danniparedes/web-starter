<?php
/* ==========================================================================
   PRODUCTS — the store's catalog and checkout settings. No database: edit this file.
   - Prices are text with two decimals, without the currency sign: '19.90'.
     Leave a price '' while the client has not confirmed it: the page shows a
     [price] placeholder and the product cannot be bought.
   - Never type a price, delivery cost or tax rate without a document from the client.
   - SKU (the array key): letters, digits and dashes only. It never changes once
     the store is live (old orders point to it).
   - Photos: square, 800 x 800 for the grid, 1200 x 1200 for the product page
     (docs/2026-11-12_Media-Specs.md). Put them in assets/img/products/.
   Delete this file (with pages/store.php, product.php, checkout.php) on a site with no store.
   ========================================================================== */
return [

    'currency'        => 'USD',
    'currency_symbol' => '$',
    'per_page'        => 12,            // products per page in the store grid
    'max_quantity'    => 10,            // most of one item per order line

    /* Tax line in the totals. rate = percent as text ('12'), or '' for no tax line.
       included = true: prices already include it (the line only shows how much). */
    'tax' => ['label' => '[Tax name]', 'rate' => '', 'included' => true],

    /* Delivery choices on the Checkout page, in the order shown. price '' = "[price]" placeholder. */
    'delivery' => [
        'home'   => ['label' => 'Home delivery',        'price' => '', 'detail' => '[Delivery time, for example: 2 to 4 working days.]', 'needs_address' => true],
        'pickup' => ['label' => 'Pick up at the store', 'price' => '0.00', 'detail' => '[Store address and opening hours.]', 'needs_address' => false],
    ],

    /* Payment choices, in the order shown. Remove the ones the client does not take.
       'card' shows only once a payment company is connected (connectors > payments below);
       until then it is hidden. */
    'payments' => [
        'card'     => ['label' => 'Credit or debit card', 'detail' => 'After you press Place order you pay on the secure page of our payment company. We never see your card number.'],
        // instructions: the bank details, one line each. Shown on the Order confirmation and in the buyer's receipt.
        'transfer' => ['label' => 'Bank transfer',        'detail' => 'You get the bank details on the next page and by email. Your order ships once the payment arrives.',
                       'instructions' => ['[Bank name]', '[Account type and number]', '[Account holder]', '[ID or tax number of the account holder]']],
        'cash'     => ['label' => 'Cash on delivery',     'detail' => '[Only for some cities: say which.]'],
    ],

    /* Connectors: where each part of the store gets its work done. One name per slot; the name
       is a file in php/lib/connectors/<slot>/. Change a name to move that part to another tool
       (guide: docs/2026-12-15_Store-Guide.md, "Connectors"). The names below are the defaults.
         orders        files          orders saved as files in storage/orders/
         payments      none           no card payment company yet (Card choice hidden)
         notifications email          emails to the shop and the buyer
         catalog       products-file  the products list below */
    'connectors' => [
        'orders'        => 'files',
        'payments'      => 'none',
        'notifications' => 'email',
        'catalog'       => 'products-file',
    ],

    /* Reassurance lines shown under Place order and the Add to cart button. Short, true promises
       only: write what the client really does (delivery time, returns, support) and delete the rest. */
    'trust' => [
        '[Delivery promise, for example: delivered in X working days]',
        '[Returns promise, for example: returns accepted within X days]',
        '[Support promise, for example: we answer on WhatsApp]',
    ],

    /* Orders: each order is saved as storage/orders/ORD-...json (status history inside), the shop
       gets an email (mail.to, or 'to' here), the buyer a receipt and, later, an email at each
       status change. The buyer follows the order on the Track order page. */
    'orders' => [
        'prefix'  => 'ORD',             // order numbers look like ORD-20261215-4F7K
        'subject' => 'New order',       // email to the shop
        // 'to'   => 'orders@example.com',
    ],

    /* Categories: key (used in links) => label. A to Z by label. */
    'categories' => [
        'category-1' => '[Category 1]',
        'category-2' => '[Category 2]',
        'category-3' => '[Category 3]',
    ],

    /* The products. Fields:
       name, price, was (old price, '' = none), category (a key above), badge ('New', 'Sale' or ''),
       stock (true / false), summary (2 or 3 sentences), details (short list),
       options (['label' => 'Size', 'values' => ['S', 'M']] or []), images (file names in assets/img/products/). */
    'products' => [
        'SKU-001' => [
            'name' => '[Product name 1]', 'price' => '', 'was' => '', 'category' => 'category-1', 'badge' => 'New', 'stock' => true,
            'summary' => '[Two or three sentences: what it is, who it is for, why it is good.]',
            'details' => ['[Detail: material, size, weight]', '[Detail: what is in the box]', '[Detail: care or warranty]'],
            'options' => ['label' => '[Option: size, color...]', 'values' => ['[Option 1]', '[Option 2]']],
            'images'  => [],
        ],
        'SKU-002' => [
            'name' => '[Product name 2]', 'price' => '', 'was' => '', 'category' => 'category-2', 'badge' => '', 'stock' => true,
            'summary' => '[Two or three sentences.]', 'details' => [], 'options' => [], 'images' => [],
        ],
        'SKU-003' => [
            'name' => '[Product name 3]', 'price' => '', 'was' => '', 'category' => 'category-3', 'badge' => 'Sale', 'stock' => true,
            'summary' => '[Two or three sentences.]', 'details' => [], 'options' => [], 'images' => [],
        ],
    ],
];
