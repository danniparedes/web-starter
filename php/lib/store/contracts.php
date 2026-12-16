<?php
declare(strict_types=1);

/* ==========================================================================
   STORE CONNECTOR CONTRACTS — the four "slots" of the store.
   Each slot has one small contract. The store code only talks to the contract,
   never to a specific tool, so a slot can be filled by a different connector
   (a file, a Google Sheet, a payment company...) without touching the pages.
   A connector is one file in php/lib/connectors/<slot>/<name>.php that returns
   an object implementing the contract. The loader is in connectors.php.
   Orders are plain arrays; their shape is built in orders.php > order_build().
   ========================================================================== */

/** Slot "orders": where finished orders are kept. */
interface OrdersConnector
{
    /** Keep a new order. Return false when it could not be saved. */
    public function save(array $order): bool;

    /** Read one order by number, or null when there is none. */
    public function load(string $id): ?array;

    /**
     * Change one order safely, even if two people change it at the same moment.
     * $change receives the saved order and returns the changed order.
     * @param callable(array): array $change
     * @return array|null the saved order, or null when the order does not exist
     */
    public function update(string $id, callable $change): ?array;

    /** Every order, oldest first (used by the status command and, later, an admin page). */
    public function all(): array;
}

/** Slot "payments": the card payment company. */
interface PaymentsConnector
{
    /** Can this connector take card payments right now? The Card choice stays hidden while this is false. */
    public function ready(): bool;

    /** Start a payment for a saved order. Return the company's payment page address, or '' on failure. */
    public function start(array $order): string;
}

/** Slot "notifications": how the shop and the buyer are told about an order. */
interface NotificationsConnector
{
    /** A new order was placed: tell the shop and send the buyer a receipt. True when the shop was told. */
    public function orderPlaced(array $order): bool;

    /** The order changed status. $note is the shop's message to the buyer ('' for none). True when sent. */
    public function statusChanged(array $order, string $note): bool;
}

/** Slot "catalog": where the products come from. */
interface CatalogConnector
{
    /**
     * The raw products, keyed by SKU. Same fields as the products file
     * (name, price as text, was, category, badge, stock, summary, details, options, images).
     * catalog.php cleans them and works out the prices in cents.
     */
    public function items(): array;
}
