<?php
/**
 * "Meine Bestellungen": order history for everyone.
 *
 * - Customers with an account see all orders of their account.
 * - Guests see the orders placed in this browser: every order is remembered in a cookie as
 *   "id:order_key" right when it is placed, and only shown when the key matches the order.
 * - "Nochmal bestellen" puts the same dishes back into the cart.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

const LINUS_ORDERS_COOKIE = 'linus_orders';

function linus_orders_page_url() {
	return linus_page_url( 'bestellungen' );
}

/** Order keys are mixed-case (wc_order_AbC123), so sanitize_key() would break them. */
function linus_clean_order_key( $key ) {
	return preg_replace( '/[^A-Za-z0-9_]/', '', (string) $key );
}

/** @return array<int,string> order id => order key */
function linus_cookie_orders() {
	$raw  = isset( $_COOKIE[ LINUS_ORDERS_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ LINUS_ORDERS_COOKIE ] ) ) : '';
	$list = array();
	foreach ( array_filter( explode( ',', $raw ) ) as $pair ) {
		$parts = explode( ':', $pair, 2 );
		if ( 2 === count( $parts ) && ctype_digit( $parts[0] ) ) {
			$list[ (int) $parts[0] ] = linus_clean_order_key( $parts[1] );
		}
	}
	return $list;
}

function linus_remember_order( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$list = array( $order->get_id() => $order->get_order_key() ) + linus_cookie_orders();
	$list = array_slice( $list, 0, 30, true );

	$value = implode(
		',',
		array_map( fn( $id, $key ) => $id . ':' . $key, array_keys( $list ), $list )
	);

	$_COOKIE[ LINUS_ORDERS_COOKIE ] = $value;
	if ( ! headers_sent() ) {
		setcookie( LINUS_ORDERS_COOKIE, $value, time() + YEAR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
	}
}
// Classic checkout (AJAX) and the block checkout both pass through one of these.
add_action( 'woocommerce_checkout_order_processed', 'linus_remember_order', 10, 1 );
add_action( 'woocommerce_store_api_checkout_order_processed', fn( $order ) => linus_remember_order( $order->get_id() ) );
add_action(
	'woocommerce_thankyou',
	function ( $order_id ) {
		if ( $order_id && ! isset( linus_cookie_orders()[ (int) $order_id ] ) ) {
			linus_remember_order( $order_id );
		}
	},
	1
);

/**
 * Orders to show: the account's orders plus any orders remembered in this browser.
 *
 * @return WC_Order[]
 */
function linus_visible_orders() {
	$orders = array();

	if ( is_user_logged_in() ) {
		foreach ( wc_get_orders( array( 'customer_id' => get_current_user_id(), 'limit' => 30, 'orderby' => 'date', 'order' => 'DESC' ) ) as $order ) {
			$orders[ $order->get_id() ] = $order;
		}
	}

	foreach ( linus_cookie_orders() as $id => $key ) {
		if ( isset( $orders[ $id ] ) ) {
			continue;
		}
		$order = wc_get_order( $id );
		if ( $order && hash_equals( $order->get_order_key(), $key ) ) {
			$orders[ $id ] = $order;
		}
	}

	uasort( $orders, fn( $a, $b ) => $b->get_date_created() <=> $a->get_date_created() );
	return array_values( $orders );
}

/** Status label + tone for the badge. */
function linus_order_status( WC_Order $order ) {
	$map = array(
		'pending'    => array( 'Ausstehend', 'muted' ),
		'on-hold'    => array( 'Neu', 'info' ),
		'processing' => array( 'In Zubereitung', 'warn' ),
		'ready'      => array( linus_order_is_pickup( $order ) ? 'Abholbereit' : 'Unterwegs', 'info' ),
		'completed'  => array( 'Fertig', 'ok' ),
		'cancelled'  => array( 'Storniert', 'bad' ),
		'failed'     => array( 'Fehlgeschlagen', 'bad' ),
		'refunded'   => array( 'Erstattet', 'muted' ),
	);
	$status = $map[ $order->get_status() ] ?? array( wc_get_order_status_name( $order->get_status() ), 'muted' );
	return array( 'label' => linus_t( $status[0] ), 'tone' => $status[1] );
}

function linus_order_is_pickup( WC_Order $order ) {
	foreach ( $order->get_shipping_methods() as $method ) {
		if ( in_array( $method->get_method_id(), array( 'local_pickup', 'pickup_location' ), true ) ) {
			return true;
		}
	}
	return false;
}

/* -------------------------------------------------------------------------
 * "Nochmal bestellen": add the order's dishes back to the cart.
 * ---------------------------------------------------------------------- */
function linus_reorder_url( WC_Order $order ) {
	return wp_nonce_url(
		add_query_arg( array( 'linus_reorder' => $order->get_id(), 'key' => $order->get_order_key() ), home_url( '/' ) ),
		'linus_reorder_' . $order->get_id()
	);
}

add_action(
	'wp_loaded',
	function () {
		if ( empty( $_GET['linus_reorder'] ) || empty( $_GET['key'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$id = absint( $_GET['linus_reorder'] ); // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'linus_reorder_' . $id );

		$order = wc_get_order( $id );
		$key   = linus_clean_order_key( wp_unslash( $_GET['key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $order || ! hash_equals( $order->get_order_key(), $key ) || ! WC()->cart ) {
			wp_safe_redirect( linus_orders_page_url() );
			exit;
		}

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product && $product->is_purchasable() ) {
				$sel = json_decode( (string) $item->get_meta( '_linus_sel' ), true );
				WC()->cart->add_to_cart( $product->get_id(), $item->get_quantity(), 0, array(), $sel ? array( 'linus_input' => $sel ) : array() );
			}
		}

		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	},
	30
);

/* -------------------------------------------------------------------------
 * Links into the history from the thank-you page and My Account.
 * ---------------------------------------------------------------------- */
add_action(
	'woocommerce_thankyou',
	function () {
		printf(
			'<p class="thankyou-actions"><a class="btn btn--primary" href="%1$s">%2$s %3$s</a> <a class="btn btn--ghost" href="%4$s">%5$s</a></p>',
			esc_url( linus_orders_page_url() ),
			esc_html( linus_t( 'Meine Bestellungen' ) ),
			linus_icon( 'arrow', 18 ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_url( home_url( '/#menu' ) ),
			esc_html( linus_t( 'Zur Speisekarte' ) )
		);
	},
	5
);

// Optional account at checkout so the history follows the customer to other devices.
add_filter( 'woocommerce_checkout_registration_enabled', '__return_true' );
add_filter( 'woocommerce_checkout_registration_required', '__return_false' );

/* -------------------------------------------------------------------------
 * Accounts: login lands on the order history; My Account links to it too.
 * ---------------------------------------------------------------------- */
add_filter( 'woocommerce_login_redirect', fn() => linus_orders_page_url() );
add_filter( 'woocommerce_registration_redirect', fn() => linus_orders_page_url() );
add_filter( 'woocommerce_logout_default_redirect_url', fn() => home_url( '/' ) );

add_filter(
	'woocommerce_account_menu_items',
	function ( $items ) {
		$new = array();
		foreach ( $items as $key => $label ) {
			if ( 'orders' === $key ) {
				$new['linus-history'] = linus_t( 'Bestellungen & Reservierungen' );
			}
			if ( 'downloads' === $key ) {
				continue; // Nothing to download in a restaurant shop.
			}
			$new[ $key ] = $label;
		}
		return $new;
	}
);

add_filter(
	'woocommerce_get_endpoint_url',
	function ( $url, $endpoint ) {
		return 'linus-history' === $endpoint ? linus_orders_page_url() : $url;
	},
	10,
	2
);
