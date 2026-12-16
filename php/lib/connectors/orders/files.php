<?php
declare(strict_types=1);

/* ==========================================================================
   ORDERS connector: files
   Keeps each order as its own JSON file in storage/orders/ (ORD-20261215-4F7K.json).
   No database, nothing to install. Good for a small shop: a few orders a day.
   Contract: php/lib/store/contracts.php > OrdersConnector.
   ========================================================================== */
return new class implements OrdersConnector {

    /** Path of an order's file, or null when the number is not a valid order number. */
    private function path(string $id): ?string
    {
        return order_id_valid($id) ? storage_path('orders/' . $id . '.json') : null;
    }

    private function encode(array $order): string
    {
        return json_encode($order, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /** Never overwrites: a new order number is new. */
    public function save(array $order): bool
    {
        $file = $this->path((string) ($order['id'] ?? ''));
        return $file !== null && file_put_contents($file, $this->encode($order), LOCK_EX) !== false;
    }

    public function load(string $id): ?array
    {
        $file = $this->path($id);
        if ($file === null || !is_file($file)) {
            return null;
        }
        $order = json_decode((string) file_get_contents($file), true);
        return is_array($order) ? $order : null;
    }

    /** Locks the file while changing it, so two changes at once do not overwrite each other. */
    public function update(string $id, callable $change): ?array
    {
        $file = $this->path($id);
        if ($file === null || !is_file($file) || !($fh = fopen($file, 'c+'))) {
            return null;
        }
        flock($fh, LOCK_EX);
        $order   = json_decode((string) stream_get_contents($fh), true);
        $changed = is_array($order) ? $change($order) : null;
        if (is_array($changed)) {
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, $this->encode($changed));
        }
        flock($fh, LOCK_UN);
        fclose($fh);
        return is_array($changed) ? $changed : null;
    }

    public function all(): array
    {
        $files = glob(storage_path('orders/') . '*.json') ?: [];
        sort($files);
        $orders = [];
        foreach ($files as $file) {
            $order = json_decode((string) file_get_contents($file), true);
            if (is_array($order)) {
                $orders[] = $order;
            }
        }
        return $orders;
    }
};
