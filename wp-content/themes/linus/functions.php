<?php
/**
 * Linus Pizza theme bootstrap.
 */

defined( 'ABSPATH' ) || exit;

define( 'LINUS_VERSION', '1.0.0' );
define( 'LINUS_DIR', get_template_directory() );
define( 'LINUS_URI', get_template_directory_uri() );

require LINUS_DIR . '/inc/i18n.php';
require LINUS_DIR . '/inc/admin-lang.php';
require LINUS_DIR . '/inc/business.php';
require LINUS_DIR . '/inc/images.php';
require LINUS_DIR . '/inc/setup.php';
require LINUS_DIR . '/inc/menu.php';
require LINUS_DIR . '/inc/woocommerce.php';
require LINUS_DIR . '/inc/delivery.php';
require LINUS_DIR . '/inc/options.php';
require LINUS_DIR . '/inc/product-sizes.php';
require LINUS_DIR . '/inc/payments.php';
require LINUS_DIR . '/inc/importer.php';
require LINUS_DIR . '/inc/icons.php';
require LINUS_DIR . '/inc/orders.php';
require LINUS_DIR . '/inc/reservations.php';
require LINUS_DIR . '/inc/invoices.php';
require LINUS_DIR . '/inc/kitchen.php';
require LINUS_DIR . '/inc/sales-report.php';
require LINUS_DIR . '/inc/emails.php';
require LINUS_DIR . '/inc/accounts.php';
