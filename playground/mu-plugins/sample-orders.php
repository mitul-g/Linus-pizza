<?php
/**
 * Plugin Name: Linus local sample orders
 * Description: LOCAL TESTING ONLY (WordPress Playground). Adds a button on WooCommerce → Tagesbericht
 * that creates realistic test orders (cash / PayPal / card, delivery / pickup) for the last 14 days.
 * Lives in playground/mu-plugins, which is never uploaded to the live site. Also refuses to run on
 * any host other than localhost / 127.0.0.1.
 */

defined( 'ABSPATH' ) || exit;

function linus_sample_is_local() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	return in_array( $host, array( '127.0.0.1', 'localhost', '::1' ), true );
}

add_action(
	'admin_notices',
	function () {
		if ( ! linus_sample_is_local() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, 'linus-report' ) ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=linus_sample_orders' ), 'linus_sample_orders' );
		$msg = isset( $_GET['linus_samples'] ) ? '<strong>' . (int) $_GET['linus_samples'] . ' Testbestellungen angelegt.</strong> ' : ''; // phpcs:ignore
		printf(
			'<div class="notice notice-warning"><p>%s<strong>Nur lokal:</strong> Testbestellungen für die letzten 14 Tage anlegen (Bar, PayPal, Karte, Lieferung und Abholung). <a class="button" href="%s">Testbestellungen anlegen</a></p></div>',
			$msg, // phpcs:ignore WordPress.Security.EscapeOutput
			esc_url( $url )
		);
	}
);

add_action(
	'admin_post_linus_sample_orders',
	function () {
		check_admin_referer( 'linus_sample_orders' );
		if ( ! linus_sample_is_local() || ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_create_order' ) ) {
			wp_die( 'Only available on the local test site.' );
		}
		$products = wc_get_products( array( 'status' => 'publish', 'limit' => 200, 'return' => 'ids' ) );
		if ( ! $products ) {
			wp_die( 'No products found. Run Appearance → Linus setup first.' );
		}
		$names    = array( 'Lukas Schmidt', 'Anna Müller', 'Jonas Weber', 'Lea Fischer', 'Paul Wagner', 'Marie Becker', 'Ben Hoffmann', 'Sophie Schäfer', 'Elias Koch', 'Emma Bauer', 'Noah Richter', 'Mia Klein' );
		$streets  = array( 'Oststraße 40', 'Eisenbahnstraße 12', 'Dresdner Straße 7', 'Wurzner Straße 21', 'Riebeckstraße 3', 'Kohlgartenstraße 9' );
		$gateways = array(
			array( 'cod', 'Barzahlung' ),
			array( 'cod', 'Barzahlung' ),
			array( 'cod', 'Barzahlung' ),
			array( 'ppcp-gateway', 'PayPal' ),
			array( 'stripe', 'Kredit-/Debitkarte' ),
		);
		$tz      = new DateTimeZone( 'Europe/Berlin' );
		$created = 0;

		for ( $d = 13; $d >= 0; $d-- ) {
			$n = 0 === $d ? 12 : wp_rand( 6, 14 );
			for ( $i = 0; $i < $n; $i++ ) {
				$hour = 0 === $d ? wp_rand( 11, max( 11, (int) wp_date( 'G' ) ) ) : wp_rand( 11, 21 );
				$when = new DateTimeImmutable( 'today', $tz );
				$when = $when->modify( "-{$d} days" )->setTime( $hour, wp_rand( 0, 59 ) );
				if ( $when->getTimestamp() > time() ) {
					$when = new DateTimeImmutable( '-' . wp_rand( 5, 90 ) . ' minutes', $tz );
				}

				$order = wc_create_order();
				for ( $k = 0, $items = wp_rand( 1, 4 ); $k < $items; $k++ ) {
					$product = wc_get_product( $products[ array_rand( $products ) ] );
					if ( $product && $product->get_price() !== '' ) {
						$order->add_product( $product, wp_rand( 1, 10 ) > 8 ? 2 : 1 );
					}
				}
				$name   = explode( ' ', $names[ array_rand( $names ) ] );
				$pickup = wp_rand( 1, 100 ) <= 35;
				$order->set_address(
					array(
						'first_name' => $name[0],
						'last_name'  => $name[1],
						'address_1'  => $pickup ? '' : $streets[ array_rand( $streets ) ],
						'postcode'   => '04317',
						'city'       => 'Leipzig',
						'phone'      => '0157' . wp_rand( 1000000, 9999999 ),
						'email'      => 'test@example.com',
					),
					'billing'
				);
				$ship = new WC_Order_Item_Shipping();
				if ( $pickup ) {
					$ship->set_method_id( 'local_pickup' );
					$ship->set_method_title( 'Abholung' );
					$ship->set_total( 0 );
				} else {
					$ship->set_method_id( 'flat_rate' );
					$ship->set_method_title( 'Lieferung' );
					$ship->set_total( 2.5 );
				}
				$order->add_item( $ship );
				$gw = $gateways[ array_rand( $gateways ) ];
				$order->set_payment_method( $gw[0] );
				$order->set_payment_method_title( $gw[1] );
				$order->calculate_totals( false );
				$order->set_date_created( $when->getTimestamp() );
				if ( 'cod' !== $gw[0] ) {
					$order->set_date_paid( $when->getTimestamp() );
				}
				$order->add_meta_data( '_linus_sample', 1 );
				$roll   = wp_rand( 1, 100 );
				$status = $roll <= 4 ? 'cancelled' : ( 0 === $d ? 'processing' : 'completed' );
				$order->set_status( $status );
				$order->save();
				++$created;
			}
		}

		wp_safe_redirect( add_query_arg( 'linus_samples', $created, admin_url( 'admin.php?page=linus-report' ) ) );
		exit;
	}
);
