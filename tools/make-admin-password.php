<?php
/* ==========================================================================
   MAKE ADMIN PASSWORD (command line) — turns a password into the hash the
   Order admin page needs. Paste the printed line into config/site.local.php.
   Usage:  php tools/make-admin-password.php "a long password or phrase"
   Use at least 12 characters. The password itself is never saved on the site.
   ========================================================================== */
if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}
$password = (string) ($argv[1] ?? '');
if (mb_strlen($password) < 12) {
    fwrite(STDERR, "Use a password of at least 12 characters.\nUsage: php tools/make-admin-password.php \"your password\"\n");
    exit(1);
}
echo "Add this to config/site.local.php (inside the returned array):\n\n";
echo "    'admin' => ['password_hash' => '" . password_hash($password, PASSWORD_DEFAULT) . "'],\n";
