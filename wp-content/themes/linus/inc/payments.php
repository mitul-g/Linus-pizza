<?php
/**
 * Payments.
 *
 * Today: cash on delivery / pickup (WooCommerce "Nachnahme"/COD gateway, renamed "Barzahlung").
 *
 * Online payment uses the two official plugins (no theme code changes needed):
 *   - Stripe:  "WooCommerce Stripe Payment Gateway" → WooCommerce → Einstellungen → Zahlungen → Stripe:
 *              API keys (test first). Card, Apple Pay, Google Pay, Klarna, SEPA can be switched on there.
 *   - PayPal:  "WooCommerce PayPal Payments" → WooCommerce → Einstellungen → Zahlungen → PayPal:
 *              "Connect PayPal" with the restaurant's PayPal Business login (sandbox first).
 *   Both appear automatically in the theme-styled payment area of the checkout. Orders paid online
 *   print as "BEZAHLT" on the kitchen/driver bon, cash orders as "BAR KASSIEREN".
 *
 * Hooks for later customisation:
 *   - filter `linus_payment_intro`   : text above the payment methods.
 *   - action `linus_before_payment`  : output extra markup (e.g. trust badges) above the methods.
 *   - filter `linus_gateway_order`   : array of gateway IDs in display order, e.g. [ 'stripe', 'cod' ].
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

function linus_online_payment_active() {
	$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->get_available_payment_gateways() : array();
	return (bool) array_diff( array_keys( $gateways ), array( 'cod', 'bacs', 'cheque' ) );
}

add_action(
	'woocommerce_review_order_before_payment',
	function () {
		$intro = linus_online_payment_active()
			? linus_t( 'Bezahle sicher online mit PayPal oder Karte, oder bar bei Lieferung bzw. Abholung.' )
			: linus_t( 'Du bezahlst bar bei Lieferung oder Abholung.' );

		printf(
			'<div class="pay-intro"><h3>%s %s</h3><p>%s</p></div>',
			linus_icon( 'lock', 18 ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_html( linus_t( 'Bezahlung' ) ),
			esc_html( apply_filters( 'linus_payment_intro', $intro ) )
		);

		do_action( 'linus_before_payment' );
	}
);

// Put gateways in a predictable order (Stripe first once installed, cash last).
add_filter(
	'woocommerce_available_payment_gateways',
	function ( $gateways ) {
		if ( is_admin() ) {
			return $gateways;
		}
		$order  = apply_filters( 'linus_gateway_order', array( 'ppcp-gateway', 'stripe', 'ppcp-credit-card-gateway', 'stripe_applepay', 'stripe_googlepay', 'stripe_klarna', 'stripe_sepa_debit', 'cod' ) );
		$sorted = array();
		foreach ( $order as $id ) {
			if ( isset( $gateways[ $id ] ) ) {
				$sorted[ $id ] = $gateways[ $id ];
				unset( $gateways[ $id ] );
			}
		}
		return $sorted + $gateways;
	}
);
