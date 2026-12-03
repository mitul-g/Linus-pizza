<?php
/**
 * E-mails for order updates and table bookings.
 *
 * Orders (WooCommerce's own e-mails, switched on and pointed at the restaurant by the setup):
 *   Restaurant: new order, cancelled order, failed payment.
 *   Customer:   order received (In Zubereitung), on its way / ready for pickup (custom status
 *               below), completed, cancelled, refunded, notes from the restaurant.
 * Bookings (inc/reservations.php): restaurant gets every new request; the guest gets
 *   "request received", "confirmed" or "declined".
 *
 * All mails use WooCommerce's e-mail template, so they share one look and the shop's sender.
 * Real delivery on the live server needs working mail (recommended: an SMTP plugin with the
 * restaurant's mailbox).
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/* -------------------------------------------------------------------------
 * Custom order status: "Unterwegs" (delivery) / "Abholbereit" (pickup).
 * ---------------------------------------------------------------------- */
add_action(
	'init',
	function () {
		register_post_status(
			'wc-ready',
			array(
				'label'                     => linus_at( 'Unterwegs / Abholbereit', 'On its way / Ready' ),
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders */
				'label_count'               => _n_noop( 'Unterwegs / Abholbereit <span class="count">(%s)</span>', 'Unterwegs / Abholbereit <span class="count">(%s)</span>' ),
			)
		);
	}
);

add_filter(
	'wc_order_statuses',
	function ( $statuses ) {
		$new = array();
		foreach ( $statuses as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'wc-processing' === $key ) {
				$new['wc-ready'] = linus_at( 'Unterwegs / Abholbereit', 'On its way / Ready' );
			}
		}
		return $new;
	}
);

// Counts as "paid" like processing, and can still be completed afterwards.
add_filter( 'woocommerce_order_is_paid_statuses', fn( $s ) => array_merge( $s, array( 'ready' ) ) );
add_filter(
	'bulk_actions-woocommerce_page_wc-orders',
	fn( $a ) => array( 'mark_ready' => linus_at( 'Status ändern: Unterwegs / Abholbereit', 'Change status to on its way / ready' ) ) + $a
);
add_filter(
	'bulk_actions-edit-shop_order',
	fn( $a ) => array( 'mark_ready' => linus_at( 'Status ändern: Unterwegs / Abholbereit', 'Change status to on its way / ready' ) ) + $a
);

// One-click "Unterwegs" button in the order list next to "Fertig".
add_filter(
	'woocommerce_admin_order_actions',
	function ( $actions, $order ) {
		if ( $order->has_status( 'processing' ) ) {
			$actions = array(
				'linus_ready' => array(
					'url'    => wp_nonce_url( admin_url( 'admin-ajax.php?action=woocommerce_mark_order_status&status=ready&order_id=' . $order->get_id() ), 'woocommerce-mark-order-status' ),
					'name'   => linus_at( 'Unterwegs / Abholbereit', 'On its way / Ready' ),
					'action' => 'linus-ready',
				),
			) + $actions;
		}
		return $actions;
	},
	5,
	2
);
add_action(
	'admin_head',
	function () {
		echo '<style>.order-status.status-ready{background:#ffb899;color:#31090a}.wc-action-button-linus-ready::after{content:"\f538" !important;font-family:dashicons !important}</style>';
	}
);

/* -------------------------------------------------------------------------
 * Customer e-mail for the custom status.
 * ---------------------------------------------------------------------- */
add_action(
	'woocommerce_order_status_ready',
	function ( $order_id, $order ) {
		$pickup = function_exists( 'linus_order_is_pickup' ) && linus_order_is_pickup( $order );
		$en     = 'en' === $order->get_meta( '_linus_lang' );
		$b      = linus_business();

		if ( $pickup ) {
			$heading = $en ? 'Your order is ready for pickup' : 'Deine Bestellung ist abholbereit';
			$text    = $en
				? sprintf( 'Hi %1$s, your order #%2$s is ready. You can pick it up now at %3$s, %4$s.', $order->get_billing_first_name(), $order->get_order_number(), $b['street'], $b['city'] )
				: sprintf( 'Hallo %1$s, deine Bestellung #%2$s ist fertig. Du kannst sie jetzt bei uns abholen: %3$s, %4$s.', $order->get_billing_first_name(), $order->get_order_number(), $b['street'], $b['city'] );
		} else {
			$heading = $en ? 'Your order is on its way' : 'Deine Bestellung ist unterwegs';
			$text    = $en
				? sprintf( 'Hi %1$s, our driver is on the way with order #%2$s.', $order->get_billing_first_name(), $order->get_order_number() )
				: sprintf( 'Hallo %1$s, unser Fahrer ist mit deiner Bestellung #%2$s unterwegs zu dir.', $order->get_billing_first_name(), $order->get_order_number() );
		}

		$cash = 'cod' === $order->get_payment_method()
			? '<p>' . esc_html( sprintf( $en ? 'Please have %s in cash ready.' : 'Bitte halte %s bar bereit.', wp_strip_all_tags( wc_price( $order->get_total() ) ) ) ) . '</p>'
			: '';

		linus_send_mail( $order->get_billing_email(), $heading . ' – ' . $b['name'], $heading, '<p>' . esc_html( $text ) . '</p>' . $cash . linus_mail_order_link( $order, $en ) );
	},
	10,
	2
);

/** Remember the shop language of the order so later e-mails use it. */
add_action(
	'woocommerce_checkout_create_order',
	function ( $order ) {
		$order->update_meta_data( '_linus_lang', linus_lang() );
	}
);

function linus_mail_order_link( WC_Order $order, $en = false ) {
	return sprintf(
		'<p><a href="%1$s" style="font-weight:bold">%2$s</a></p>',
		esc_url( linus_orders_page_url() ),
		esc_html( $en ? 'See your orders' : 'Zu deinen Bestellungen' )
	);
}

/** Send an HTML e-mail in the WooCommerce template. */
function linus_send_mail( $to, $subject, $heading, $html, $reply_to = '' ) {
	$mailer  = WC()->mailer();
	$message = $mailer->wrap_message( $heading, $html );
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( $reply_to ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}
	return $mailer->send( $to, $subject, $message, $headers );
}

/* -------------------------------------------------------------------------
 * WooCommerce e-mail settings applied by the setup (inc/importer.php).
 * ---------------------------------------------------------------------- */
function linus_setup_emails() {
	$b          = linus_business();
	$restaurant = linus_restaurant_email();

	update_option( 'woocommerce_email_from_name', $b['name'] );
	update_option( 'woocommerce_email_base_color', '#ffb899' );
	update_option( 'woocommerce_email_background_color', '#1a1410' );
	update_option( 'woocommerce_email_body_background_color', '#ffffff' );
	update_option( 'woocommerce_email_text_color', '#31090a' );
	update_option( 'woocommerce_email_footer_text', $b['name'] . ' · ' . $b['street'] . ', ' . $b['zip'] . ' ' . $b['city'] . ' · ' . $b['phone_display'] );

	// Restaurant.
	foreach ( array( 'new_order', 'cancelled_order', 'failed_order' ) as $id ) {
		$settings              = (array) get_option( 'woocommerce_' . $id . '_settings', array() );
		$settings['enabled']   = 'yes';
		$settings['recipient'] = $restaurant;
		update_option( 'woocommerce_' . $id . '_settings', $settings );
	}

	// Customer.
	foreach ( array( 'customer_on_hold_order', 'customer_processing_order', 'customer_completed_order', 'customer_refunded_order', 'customer_note', 'customer_cancelled_order', 'customer_new_account', 'customer_reset_password' ) as $id ) {
		$settings            = (array) get_option( 'woocommerce_' . $id . '_settings', array() );
		$settings['enabled'] = 'yes';
		update_option( 'woocommerce_' . $id . '_settings', $settings );
	}

	return sprintf( 'E-Mails aktiviert: Restaurant (%s) und Kunden.', $restaurant );
}
