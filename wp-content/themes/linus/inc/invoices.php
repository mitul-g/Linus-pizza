<?php
/**
 * Invoices and printed bills.
 *
 * - Every order gets a running invoice number (RE-2026-00001) once it is placed.
 * - Rechnung (A4): customers open it from "Meine Bestellungen" / "Mein Konto"; staff from the order.
 *   Print it or "Save as PDF" in the browser's print dialog.
 * - Bon (80 mm thermal printer): kitchen / driver copy with address, phone, wish time and
 *   whether to collect cash. Staff only, from the order screen or the order list.
 *
 * VAT (Germany): delivery/takeaway food 7 %, drinks 19 %, delivery fee 19 %. Prices are gross,
 * so the VAT is extracted from each line. Rates live in inc/business.php; confirm them with
 * the restaurant's tax advisor.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/* -------------------------------------------------------------------------
 * Invoice number
 * ---------------------------------------------------------------------- */
function linus_invoice_number( WC_Order $order, $create = true ) {
	$number = $order->get_meta( '_linus_invoice_number' );
	if ( $number || ! $create ) {
		return $number;
	}

	$year = wp_date( 'Y' );
	$seq  = (array) get_option( 'linus_invoice_seq', array() );
	$next = (int) ( $seq[ $year ] ?? 0 ) + 1;
	$seq[ $year ] = $next;
	update_option( 'linus_invoice_seq', $seq, false );

	$number = sprintf( 'RE-%s-%05d', $year, $next );
	$order->update_meta_data( '_linus_invoice_number', $number );
	$order->update_meta_data( '_linus_invoice_date', time() );
	$order->save();
	return $number;
}

foreach ( array( 'woocommerce_order_status_processing', 'woocommerce_order_status_completed', 'woocommerce_order_status_on-hold' ) as $hook ) {
	add_action(
		$hook,
		function ( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				linus_invoice_number( $order );
			}
		}
	);
}

/* -------------------------------------------------------------------------
 * VAT breakdown
 * ---------------------------------------------------------------------- */
function linus_item_vat_rate( WC_Order_Item_Product $item ) {
	$b       = linus_business();
	$product = $item->get_product();
	if ( $product ) {
		$slugs = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		if ( ! is_wp_error( $slugs ) && array_intersect( $slugs, (array) $b['drink_categories'] ) ) {
			return (float) $b['vat_drinks'];
		}
	}
	return (float) $b['vat_food'];
}

/**
 * Rows for the invoice table and the VAT summary.
 *
 * @return array{lines: array, vat: array<string, array{net: float, tax: float, gross: float}>, total: float}
 */
function linus_invoice_data( WC_Order $order ) {
	$b     = linus_business();
	$lines = array();
	$vat   = array();

	$add_vat = function ( $rate, $gross ) use ( &$vat ) {
		$key = (string) $rate;
		$net = $gross / ( 1 + $rate / 100 );
		$vat[ $key ]['gross'] = ( $vat[ $key ]['gross'] ?? 0 ) + $gross;
		$vat[ $key ]['net']   = ( $vat[ $key ]['net'] ?? 0 ) + $net;
		$vat[ $key ]['tax']   = ( $vat[ $key ]['tax'] ?? 0 ) + ( $gross - $net );
	};

	foreach ( $order->get_items() as $item ) {
		$gross = (float) $item->get_total() + (float) $item->get_total_tax();
		$qty   = max( 1, (int) $item->get_quantity() );
		$rate  = linus_item_vat_rate( $item );
		$sku   = $item->get_product() ? $item->get_product()->get_sku() : '';
		$lines[] = array(
			'qty'   => $qty,
			'name'  => $item->get_name(),
			'sku'   => $sku,
			'meta'  => array_values(
				array_map(
					fn( $m ) => wp_strip_all_tags( $m->display_key ) . ': ' . wp_strip_all_tags( $m->display_value ),
					$item->get_formatted_meta_data()
				)
			),
			'unit'  => $gross / $qty,
			'total' => $gross,
			'rate'  => $rate,
		);
		$add_vat( $rate, $gross );
	}

	$shipping = (float) $order->get_shipping_total() + (float) $order->get_shipping_tax();
	if ( $shipping > 0 ) {
		$lines[] = array(
			'qty'   => 1,
			'name'  => linus_t( 'Liefergebühr' ),
			'sku'   => '',
			'unit'  => $shipping,
			'total' => $shipping,
			'rate'  => (float) $b['vat_delivery'],
		);
		$add_vat( (float) $b['vat_delivery'], $shipping );
	}

	foreach ( $order->get_fees() as $fee ) {
		$gross = (float) $fee->get_total() + (float) $fee->get_total_tax();
		$lines[] = array( 'qty' => 1, 'name' => $fee->get_name(), 'sku' => '', 'unit' => $gross, 'total' => $gross, 'rate' => (float) $b['vat_food'] );
		$add_vat( (float) $b['vat_food'], $gross );
	}

	krsort( $vat, SORT_NUMERIC );
	return array( 'lines' => $lines, 'vat' => $vat, 'total' => (float) $order->get_total() );
}

/* -------------------------------------------------------------------------
 * Access + URLs
 * ---------------------------------------------------------------------- */
function linus_doc_url( WC_Order $order, $type = 'invoice' ) {
	return add_query_arg(
		array(
			'linus_doc' => $type,
			'order'       => $order->get_id(),
			'key'         => $order->get_order_key(),
		),
		home_url( '/' )
	);
}

function linus_can_view_doc( WC_Order $order, $type ) {
	if ( current_user_can( 'manage_woocommerce' ) ) {
		return true;
	}
	if ( 'invoice' !== $type ) {
		return false; // The kitchen / driver bon is for staff only.
	}
	$key = isset( $_GET['key'] ) ? preg_replace( '/[^A-Za-z0-9_]/', '', wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id() ) {
		return true;
	}
	return $key && hash_equals( $order->get_order_key(), $key );
}

add_action(
	'template_redirect',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['linus_doc'] ) || empty( $_GET['order'] ) ) {
			return;
		}
		$type  = sanitize_key( $_GET['linus_doc'] );
		$order = wc_get_order( absint( $_GET['order'] ) );
		// phpcs:enable
		if ( ! $order || ! in_array( $type, array( 'invoice', 'bon' ), true ) || ! linus_can_view_doc( $order, $type ) ) {
			wp_die( esc_html( linus_t( 'Dieses Dokument ist nicht verfügbar.' ) ), '', array( 'response' => 403 ) );
		}

		linus_invoice_number( $order );
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
		get_template_part( 'template-parts/doc', $type, array( 'order' => $order, 'data' => linus_invoice_data( $order ) ) );
		exit;
	},
	5
);

/* -------------------------------------------------------------------------
 * Buttons for staff: order screen meta box + order list actions.
 * ---------------------------------------------------------------------- */
add_action(
	'add_meta_boxes',
	function () {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}
		foreach ( array_unique( $screens ) as $screen ) {
			add_meta_box(
				'linus_print',
				linus_at( 'Drucken', 'Print' ),
				function ( $post_or_order ) {
					$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
					if ( ! $order ) {
						return;
					}
					$number = linus_invoice_number( $order, false );
					printf(
						'<p><a class="button button-primary" style="width:100%%;text-align:center" target="_blank" href="%1$s">%4$s</a></p><p><a class="button" style="width:100%%;text-align:center" target="_blank" href="%2$s">%5$s</a></p>%3$s',
						esc_url( linus_doc_url( $order, 'bon' ) ),
						esc_url( linus_doc_url( $order, 'invoice' ) ),
						$number ? '<p style="margin:0;color:#646970">' . esc_html( linus_at( 'Rechnungsnr. ', 'Invoice no. ' ) . $number ) . '</p>' : '',
						esc_html( linus_at( 'Bon drucken (Küche / Fahrer)', 'Print bon (kitchen / driver)' ) ),
						esc_html( linus_at( 'Rechnung (A4)', 'Invoice (A4)' ) )
					);
				},
				$screen,
				'side',
				'high'
			);
		}
	}
);

add_filter(
	'woocommerce_admin_order_actions',
	function ( $actions, $order ) {
		$actions['linus_bon'] = array(
			'url'    => linus_doc_url( $order, 'bon' ),
			'name'   => linus_at( 'Bon drucken', 'Print bon' ),
			'action' => 'linus-bon',
		);
		return $actions;
	},
	10,
	2
);

add_action(
	'admin_head',
	function () {
		echo '<style>.wc-action-button-linus-bon::after{content:"\f193" !important;font-family:dashicons !important}</style>';
		echo '<script>document.addEventListener("click",function(e){var a=e.target.closest(".wc-action-button-linus-bon");if(a){a.target="_blank";}});</script>';
	}
);

/* -------------------------------------------------------------------------
 * Buttons for customers: My Account order list + theme order history.
 * ---------------------------------------------------------------------- */
add_filter(
	'woocommerce_my_account_my_orders_actions',
	function ( $actions, $order ) {
		$actions['linus_invoice'] = array(
			'url'  => linus_doc_url( $order, 'invoice' ),
			'name' => linus_t( 'Rechnung' ),
		);
		return $actions;
	},
	10,
	2
);

add_action(
	'woocommerce_order_details_after_order_table',
	function ( $order ) {
		if ( is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id() ) {
			printf(
				'<p><a class="btn btn--ghost" target="_blank" href="%s">%s %s</a></p>',
				esc_url( linus_doc_url( $order, 'invoice' ) ),
				linus_icon( 'receipt', 18 ), // phpcs:ignore WordPress.Security.EscapeOutput
				esc_html( linus_t( 'Rechnung herunterladen' ) )
			);
		}
	},
	20
);

/** Payment line for documents: paid online vs. cash to collect. */
function linus_payment_summary( WC_Order $order ) {
	$method = $order->get_payment_method();
	$title  = linus_shop_text( $order->get_payment_method_title() ?: '—' );
	$paid   = 'cod' !== $method && $order->is_paid();
	return array(
		'paid'  => $paid,
		'title' => $title,
		'label' => $paid ? linus_t( 'Bezahlt' ) : linus_t( 'Bar kassieren' ),
	);
}
