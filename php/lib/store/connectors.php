<?php
declare(strict_types=1);

/* ==========================================================================
   STORE CONNECTORS — picks the connector for each slot and loads it.
   The choice is one line per slot in config/products.php > connectors:
       'connectors' => ['orders' => 'files', 'payments' => 'none', ...]
   The name is the file: 'files' loads php/lib/connectors/orders/files.php.
   Contracts (what a connector must do): contracts.php.
   ========================================================================== */
require_once __DIR__ . '/contracts.php';

/** Every slot, the contract it must follow and the connector used when the config names none. */
const STORE_SLOTS = [
    'orders'        => ['contract' => OrdersConnector::class,        'default' => 'files'],
    'payments'      => ['contract' => PaymentsConnector::class,      'default' => 'none'],
    'notifications' => ['contract' => NotificationsConnector::class, 'default' => 'email'],
    'catalog'       => ['contract' => CatalogConnector::class,       'default' => 'products-file'],
];

/**
 * The connector chosen for a slot: connector('orders')->save($order).
 * Loaded once per request. A wrong name stops with a clear message in the error log
 * instead of quietly using another connector: orders must never go to the wrong place.
 */
function connector(string $slot): object
{
    static $loaded = [];
    if (isset($loaded[$slot])) {
        return $loaded[$slot];
    }
    if (!isset(STORE_SLOTS[$slot])) {
        throw new InvalidArgumentException("Unknown connector slot '$slot'.");
    }

    $chosen = (array) store_config('connectors', []);
    $name   = trim((string) ($chosen[$slot] ?? ''));
    $name   = $name !== '' ? $name : STORE_SLOTS[$slot]['default'];
    // The name becomes part of a file path: letters, digits and dashes only.
    $file = preg_match('/^[a-z0-9-]{1,40}$/', $name) ? __DIR__ . "/../connectors/$slot/$name.php" : '';
    if ($file === '' || !is_file($file)) {
        throw new RuntimeException("Connector '$name' for slot '$slot' not found (config/products.php > connectors).");
    }

    $object   = require $file;
    $contract = STORE_SLOTS[$slot]['contract'];
    if (!($object instanceof $contract)) {
        throw new RuntimeException("Connector '$slot/$name' must return an object that implements $contract.");
    }
    return $loaded[$slot] = $object;
}
