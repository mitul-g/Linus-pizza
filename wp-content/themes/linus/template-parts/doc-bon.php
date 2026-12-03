<?php
/**
 * Kitchen / driver bon: same receipt layout as the invoice, plus delivery details
 * and a clear "BEZAHLT" / "BAR KASSIEREN" box.
 *
 * @var array $args { order: WC_Order, data: array }
 */

defined( 'ABSPATH' ) || exit;

$args['type'] = 'bon';
include __DIR__ . '/doc-invoice.php';
