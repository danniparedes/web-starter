<?php /* SCRIPTS — last thing before </body>. Also prints the cookie banner (only when analytics is set up). */
require SITE_ROOT . '/partials/consent.php';
require SITE_ROOT . '/partials/cart-drawer.php';   // prints nothing on a site without a store
?>
  <script src="<?= e(asset('js/main.js')) ?>" defer></script>
