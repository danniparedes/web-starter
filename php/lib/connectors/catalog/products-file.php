<?php
declare(strict_types=1);

/* ==========================================================================
   CATALOG connector: products-file
   Reads the products from config/products.php > products. No database: the agency
   edits that file. Another connector (a Google Sheet, a WooCommerce or Shopify
   feed) only has to return the same fields from items().
   Contract: php/lib/store/contracts.php > CatalogConnector.
   ========================================================================== */
return new class implements CatalogConnector {

    public function items(): array
    {
        return (array) store_config('products', []);
    }
};
