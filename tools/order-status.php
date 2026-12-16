<?php
/* ==========================================================================
   ORDER STATUS (command line) — list orders or change an order's status.
   The buyer sees the change on the Track order page and gets an email.

   Usage (run inside the project folder):
     php tools/order-status.php --list
     php tools/order-status.php ORD-20261215-4F7K shipped "Tracking number: 123456"
     php tools/order-status.php ORD-20261215-4F7K processing --no-email
   Statuses: received, awaiting_payment, processing, shipped, ready, completed,
             cancelled, refunded, failed.
   The optional text is shown to the buyer (tracking number, pickup time).
   ========================================================================== */
if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}
define('SITE_NO_SESSION', true);          // no cookie or session in a script
require dirname(__DIR__) . '/php/bootstrap.php';

$args = array_slice($argv, 1);
$notify = !in_array('--no-email', $args, true);
$args = array_values(array_filter($args, fn ($a) => $a !== '--no-email'));

if (($args[0] ?? '') === '--list' || !$args) {
    $files = glob(storage_path('orders/') . '*.json') ?: [];
    sort($files);
    foreach ($files as $file) {
        $o = json_decode((string) file_get_contents($file), true);
        if (is_array($o)) {
            printf("%s  %-17s  %s  %s\n", $o['id'], $o['status'], date('Y-m-d H:i', (int) strtotime($o['time'])), $o['buyer']['name']);
        }
    }
    echo $files ? '' : "No orders yet.\n";
    exit(0);
}

[$id, $status] = [strtoupper($args[0]), (string) ($args[1] ?? '')];
$note = (string) ($args[2] ?? '');
if (!order_set_status($id, $status, $note, $notify)) {
    fwrite(STDERR, "Not changed. Check the order number and the status (" . implode(', ', array_keys(order_statuses())) . ").\n");
    exit(1);
}
echo "$id is now '$status'" . ($notify ? ' (buyer emailed).' : ' (no email sent).') . "\n";
