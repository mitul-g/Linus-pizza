<?php
/**
 * Delivery by postcode (Linus menu, 2026-12-03).
 *
 *   PLZ 04317, 04315, 04318, 04103, 04299           minimum order  9 €
 *   PLZ 04347, 04329, 04328, 04289, 04316, 04275    minimum order 15 €
 *   PLZ 04107, 04319, 04277, 04288, 04279           minimum order 20 €
 *   Delivery fee ("Lieferkosten") 1,00 € everywhere. Other postcodes: pickup only, or call.
 *
 * The postcode the customer types at checkout decides the zone; no external service is needed.
 * Change the lists here (or with the `linus_delivery_tiers` filter).
 *
 * The WooCommerce shop does not calculate tax itself (all prices are gross), so the fee charged
 * is the gross amount. LINUS_DELIVERY_FEE_IS_NET decides how the numbers are read:
 *   true  = the numbers are net, 19 % is added on top.
 *   false = the numbers already include 19 % (the printed menu says "inkl. ges. MwSt.").
 * Invoices always show the fee with 19 % MwSt. extracted (see inc/invoices.php).
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'LINUS_DELIVERY_FEE_IS_NET' ) ) {
	define( 'LINUS_DELIVERY_FEE_IS_NET', false );
}

/** Zones, lowest minimum first. */
function linus_delivery_tiers() {
	return apply_filters(
		'linus_delivery_tiers',
		array(
			array( 'zips' => array( '04317', '04315', '04318', '04103', '04299' ), 'min_order' => 9.00, 'fee' => 1.00 ),
			array( 'zips' => array( '04347', '04329', '04328', '04289', '04316', '04275' ), 'min_order' => 15.00, 'fee' => 1.00 ),
			array( 'zips' => array( '04107', '04319', '04277', '04288', '04279' ), 'min_order' => 20.00, 'fee' => 1.00 ),
		)
	);
}

/** All postcodes we deliver to. */
function linus_delivery_zips() {
	return array_merge( ...array_map( fn( $t ) => $t['zips'], linus_delivery_tiers() ) );
}

/** The amount the customer pays for a tier (gross). */
function linus_delivery_fee_gross( array $tier ) {
	$fee = (float) $tier['fee'];
	if ( LINUS_DELIVERY_FEE_IS_NET ) {
		$fee *= 1 + (float) linus_business()['vat_delivery'] / 100;
	}
	return round( $fee, 2 );
}

/** Tier for a postcode, or null when we don't deliver there. */
function linus_delivery_tier_for( $postcode ) {
	$postcode = preg_replace( '/\D/', '', (string) $postcode );
	foreach ( linus_delivery_tiers() as $tier ) {
		if ( in_array( $postcode, $tier['zips'], true ) ) {
			return $tier;
		}
	}
	return null;
}

/**
 * Everything checkout needs for one address.
 *
 * @return array{status: string, zip?: string, tier?: array, fee?: float}
 *   status: ok | too_far (postcode outside the area) | incomplete
 */
function linus_delivery_quote( $street, $postcode, $city ) {
	$zip = preg_replace( '/\D/', '', (string) $postcode );
	if ( 5 !== strlen( $zip ) ) {
		return array( 'status' => 'incomplete' );
	}
	$tier = linus_delivery_tier_for( $zip );
	if ( ! $tier ) {
		return array( 'status' => 'too_far', 'zip' => $zip );
	}
	return array(
		'status' => 'ok',
		'zip'    => $zip,
		'tier'   => $tier,
		'fee'    => linus_delivery_fee_gross( $tier ),
	);
}

/** Quote for the current checkout (shipping address, else billing address). */
function linus_delivery_quote_for_cart() {
	if ( ! function_exists( 'WC' ) || ! WC()->customer ) {
		return array( 'status' => 'incomplete' );
	}
	$c = WC()->customer;
	return linus_delivery_quote(
		$c->get_shipping_address_1() ?: $c->get_billing_address_1(),
		$c->get_shipping_postcode() ?: $c->get_billing_postcode(),
		$c->get_shipping_city() ?: $c->get_billing_city()
	);
}

/* -------------------------------------------------------------------------
 * Shipping method "Lieferung nach PLZ"
 * ---------------------------------------------------------------------- */
add_action(
	'woocommerce_shipping_init',
	function () {
		if ( class_exists( 'Linus_Distance_Shipping' ) ) {
			return;
		}

		class Linus_Distance_Shipping extends WC_Shipping_Method {
			public function __construct( $instance_id = 0 ) {
				$this->id                 = 'linus_distance';
				$this->instance_id        = absint( $instance_id );
				$this->method_title       = 'Lieferung nach PLZ';
				$this->method_description = 'Liefergebühr und Mindestbestellwert nach Postleitzahl (Linus Theme, inc/delivery.php).';
				$this->supports           = array( 'shipping-zones', 'instance-settings' );
				$this->instance_form_fields = array(
					'title' => array(
						'title'   => 'Titel',
						'type'    => 'text',
						'default' => 'Lieferung',
					),
				);
				$this->init_settings();
				$this->title      = $this->get_option( 'title', 'Lieferung' );
				$this->tax_status = 'none';
			}

			public function calculate_shipping( $package = array() ) {
				$d     = $package['destination'] ?? array();
				$quote = linus_delivery_quote( $d['address_1'] ?? ( $d['address'] ?? '' ), $d['postcode'] ?? '', $d['city'] ?? '' );
				if ( 'ok' !== $quote['status'] ) {
					return; // Outside the area / no postcode: only pickup is offered, checkout explains why.
				}
				$this->add_rate(
					array(
						'id'        => $this->get_rate_id(),
						'label'     => $this->title,
						'cost'      => $quote['fee'],
						'taxes'     => false,
						'meta_data' => array( 'PLZ' => $quote['zip'] ),
					)
				);
			}
		}
	}
);

add_filter(
	'woocommerce_shipping_methods',
	function ( $methods ) {
		$methods['linus_distance'] = 'Linus_Distance_Shipping';
		return $methods;
	}
);

/**
 * Delivery zone: all of Germany, the postcode decides (see linus_delivery_tiers()).
 */
function linus_setup_distance_zone() {
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return '';
	}
	$zone = null;
	foreach ( WC_Shipping_Zones::get_zones() as $z ) {
		if ( 'Liefergebiet' === $z['zone_name'] ) {
			$zone = new WC_Shipping_Zone( $z['id'] );
			break;
		}
	}
	if ( ! $zone ) {
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_order( 1 );
	}
	$zone->set_zone_name( 'Liefergebiet' );
	$zone->set_locations( array( array( 'code' => 'DE', 'type' => 'country' ) ) );
	$zone->save();

	$has_distance = false;
	$has_pickup   = false;
	foreach ( $zone->get_shipping_methods() as $instance_id => $method ) {
		if ( in_array( $method->id, array( 'flat_rate', 'free_shipping' ), true ) ) {
			$zone->delete_shipping_method( $instance_id );
		} elseif ( 'linus_distance' === $method->id ) {
			$has_distance = true;
		} elseif ( 'local_pickup' === $method->id ) {
			$has_pickup = true;
		}
	}
	if ( ! $has_distance ) {
		$id = $zone->add_shipping_method( 'linus_distance' );
		update_option( 'woocommerce_linus_distance_' . $id . '_settings', array( 'title' => 'Lieferung' ) );
		// Delivery first, pickup second.
		global $wpdb;
		$wpdb->update( $wpdb->prefix . 'woocommerce_shipping_zone_methods', array( 'method_order' => 0 ), array( 'instance_id' => $id ) );
	}
	if ( ! $has_pickup ) {
		$id = $zone->add_shipping_method( 'local_pickup' );
		update_option( 'woocommerce_local_pickup_' . $id . '_settings', array( 'title' => 'Abholung im Laden', 'tax_status' => 'none', 'cost' => '' ) );
	}
	WC_Cache_Helper::get_transient_version( 'shipping', true );

	return sprintf( 'Liefergebiet: %d Postleitzahlen, sonst nur Abholung.', count( linus_delivery_zips() ) );
}

add_action(
	'admin_init',
	function () {
		if ( '2' !== get_option( 'linus_delivery_zone_version' ) && class_exists( 'WC_Shipping_Zones' ) ) {
			linus_setup_distance_zone();
			update_option( 'linus_delivery_zone_version', '2' );
		}
	}
);

/* -------------------------------------------------------------------------
 * Checkout: minimum order per postcode + messages
 * ---------------------------------------------------------------------- */
function linus_cart_items_total() {
	return (float) WC()->cart->get_subtotal() + (float) WC()->cart->get_subtotal_tax();
}

/** Message for the current address, or '' (HTML-safe text + type). */
function linus_delivery_message() {
	if ( ! WC()->cart ) {
		return array( '', '' );
	}
	$quote = linus_delivery_quote_for_cart();
	$phone = linus_business()['phone_display'];

	switch ( $quote['status'] ) {
		case 'too_far':
			return array(
				sprintf(
					linus_t( 'In die PLZ %1$s liefern wir online leider nicht. Ruf uns für eine Lieferung bitte an: %2$s. Abholung ist immer möglich.' ),
					$quote['zip'],
					$phone
				),
				'error',
			);
		case 'ok':
			$total = linus_cart_items_total();
			$min   = (float) $quote['tier']['min_order'];
			$info  = sprintf(
				linus_t( 'PLZ %1$s: Liefergebühr %2$s, Mindestbestellwert %3$s.' ),
				$quote['zip'],
				linus_price( $quote['fee'] ),
				linus_price( $min )
			);
			if ( $total < $min ) {
				return array( $info . ' ' . sprintf( linus_t( 'Es fehlen noch %s, oder wähle „Abholung“.' ), linus_price( $min - $total ) ), 'error' );
			}
			return array( $info, 'info' );
	}
	return array( linus_t( 'Gib deine Postleitzahl ein, dann zeigen wir Liefergebühr und Mindestbestellwert.' ), 'info' );
}

add_action(
	'woocommerce_review_order_after_shipping',
	function () {
		list( $text, $type ) = linus_delivery_message();
		// With pickup chosen, only say why delivery is missing (postcode outside the area).
		if ( linus_is_pickup() && 'error' !== $type ) {
			return;
		}
		if ( linus_is_pickup() && 'ok' === linus_delivery_quote_for_cart()['status'] ) {
			return;
		}
		if ( $text ) {
			printf(
				'<tr class="linus-delivery-note linus-delivery-note--%1$s"><td colspan="2">%2$s</td></tr>',
				esc_attr( $type ),
				esc_html( $text )
			);
		}
	}
);

function linus_check_minimum() {
	if ( ! WC()->cart || linus_is_pickup() ) {
		return;
	}
	$quote = linus_delivery_quote_for_cart();
	if ( 'ok' !== $quote['status'] ) {
		list( $text ) = linus_delivery_message();
		wc_add_notice( $text ?: linus_t( 'Lieferung ist für diese Adresse nicht möglich. Bitte wähle „Abholung“.' ), 'error' );
		return;
	}
	$min   = (float) $quote['tier']['min_order'];
	$total = linus_cart_items_total();
	if ( $total > 0 && $total < $min ) {
		wc_add_notice(
			sprintf(
				linus_t( 'Für PLZ %1$s beträgt der Mindestbestellwert für Lieferung %2$s. Es fehlen noch %3$s, oder wähle „Abholung“.' ),
				$quote['zip'],
				linus_price( $min ),
				linus_price( $min - $total )
			),
			'error'
		);
	}
}
add_action( 'woocommerce_checkout_process', 'linus_check_minimum' );

/** Lowest minimum and the fee, for the header, promo and cart. */
function linus_delivery_from() {
	$tiers = linus_delivery_tiers();
	return array(
		'min_order' => (float) min( wp_list_pluck( $tiers, 'min_order' ) ),
		'fee'       => (float) min( array_map( 'linus_delivery_fee_gross', $tiers ) ),
	);
}

/* -------------------------------------------------------------------------
 * English texts for this file.
 * ---------------------------------------------------------------------- */
add_filter(
	'linus_translations',
	function ( $map ) {
		return array_merge(
			$map,
			array(
				'In die PLZ %1$s liefern wir online leider nicht. Ruf uns für eine Lieferung bitte an: %2$s. Abholung ist immer möglich.' => 'We don\'t deliver online to postcode %1$s. For a delivery please call us: %2$s. Pickup is always possible.',
				'PLZ %1$s: Liefergebühr %2$s, Mindestbestellwert %3$s.' => 'Postcode %1$s: delivery fee %2$s, minimum order %3$s.',
				'Es fehlen noch %s, oder wähle „Abholung“.' => 'Add %s more, or choose pickup.',
				'Gib deine Postleitzahl ein, dann zeigen wir Liefergebühr und Mindestbestellwert.' => 'Enter your postcode and we\'ll show the delivery fee and minimum order.',
				'Lieferung ist für diese Adresse nicht möglich. Bitte wähle „Abholung“.' => 'Delivery isn\'t possible to this address. Please choose pickup.',
				'Für PLZ %1$s beträgt der Mindestbestellwert für Lieferung %2$s. Es fehlen noch %3$s, oder wähle „Abholung“.' => 'For postcode %1$s the minimum order for delivery is %2$s. Add %3$s more, or choose pickup.',
				'PLZ'                                      => 'Postcode',
				'Lieferung ab %1$s · Liefergebühr %2$s'    => 'Delivery from %1$s · fee %2$s',
				'Wähle aus %1$s Gerichten. Mindestbestellwert für Lieferung je nach Postleitzahl ab %2$s, Liefergebühr %3$s.' => 'Choose from %1$s dishes. Minimum order for delivery depends on your postcode, from %2$s; delivery fee %3$s.',
				'Wir liefern' => 'We deliver',
				'in deinen Kiez'                           => 'to your neighbourhood',
				'ab %1$s Bestellwert: PLZ %2$s'            => 'from %1$s order: postcodes %2$s',
				'Andere PLZ? Ruf uns an: %s'               => 'Other postcode? Call us: %s',
				'Liefer&shy;gebühr'                        => 'Delivery fee',
				'Noch %s bis zum Mindestbestellwert (ab %s, je nach Postleitzahl).' => '%s more to the minimum order (from %s, depending on your postcode).',
				'Liefergebühr und Mindestbestellwert je nach Postleitzahl, an der Kasse berechnet.' => 'Delivery fee and minimum order depend on your postcode, worked out at checkout.',
				'Liefergebühren inkl. 19 % MwSt.'          => 'Delivery fees incl. 19% VAT',
			)
		);
	}
);

/* Shipping-rate meta label ("PLZ") in English on the front end. */
add_filter(
	'woocommerce_order_item_display_meta_key',
	function ( $key ) {
		return 'PLZ' === $key ? linus_t( 'PLZ' ) : $key;
	}
);
