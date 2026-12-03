<?php
/**
 * WooCommerce integration: one-page ordering, slim checkout, delivery rules.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-warning"><p><strong>Linus Pizza:</strong> Bitte installiere und aktiviere WooCommerce, damit Warenkorb und Kasse funktionieren.</p></div>';
		}
	);
	return;
}

/* -------------------------------------------------------------------------
 * Styles: keep WooCommerce's layout CSS, replace its light "general" skin.
 * ---------------------------------------------------------------------- */
add_filter(
	'woocommerce_enqueue_styles',
	function ( $styles ) {
		unset( $styles['woocommerce-general'] );
		return $styles;
	}
);

/* -------------------------------------------------------------------------
 * Routing: the menu lives on the front page, so product, shop and cart pages
 * send people there (or straight to checkout when the cart has items).
 * ---------------------------------------------------------------------- */
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || wp_doing_ajax() ) {
			return;
		}

		if ( is_product() ) {
			$terms = get_the_terms( get_the_ID(), 'product_cat' );
			$hash  = $terms && ! is_wp_error( $terms ) ? '#cat-' . $terms[0]->slug : '#menu';
			wp_safe_redirect( home_url( '/' . $hash ), 301 );
			exit;
		}

		if ( is_product_category() ) {
			wp_safe_redirect( home_url( '/#cat-' . get_queried_object()->slug ), 301 );
			exit;
		}

		if ( is_shop() || is_product_tag() ) {
			wp_safe_redirect( home_url( '/#menu' ), 301 );
			exit;
		}

		if ( is_cart() ) {
			$target = WC()->cart && ! WC()->cart->is_empty() ? wc_get_checkout_url() : home_url( '/#menu' );
			wp_safe_redirect( $target );
			exit;
		}
	}
);

// Empty cart at checkout goes back to the menu instead of WooCommerce's cart page.
add_filter( 'woocommerce_get_cart_url', fn() => home_url( '/#menu' ) );
add_filter( 'woocommerce_return_to_shop_redirect', fn() => home_url( '/#menu' ) );

// After a no-JavaScript add-to-cart, stay on the menu.
add_filter( 'woocommerce_add_to_cart_redirect', fn() => home_url( '/#menu' ) );
add_filter( 'wc_add_to_cart_message_html', fn( $message ) => preg_replace( '#<a [^>]*>.*?</a>#', '', $message ) );

// Print notices (e.g. from the no-JS add-to-cart fallback) on the front page.
add_action(
	'linus_notices',
	function () {
		if ( function_exists( 'wc_print_notices' ) && ! is_checkout() && ! is_account_page() ) {
			wc_print_notices();
		}
	}
);

/* -------------------------------------------------------------------------
 * Product photos: fall back to the theme's placeholder photography.
 * ---------------------------------------------------------------------- */
add_filter(
	'woocommerce_product_get_image',
	function ( $html, $product, $size, $attr, $placeholder, $image ) {
		if ( $product->get_image_id() ) {
			return $html;
		}
		return sprintf(
			'<img src="%s" alt="%s" width="160" height="120" loading="lazy" class="linus-thumb">',
			esc_url( linus_product_photo_url( $product, 240 ) ),
			esc_attr( $product->get_name() )
		);
	},
	10,
	6
);

/* -------------------------------------------------------------------------
 * Checkout fields: only what a delivery order needs.
 * Address labels/order are set on the shared address fields AND the DE locale,
 * because WooCommerce's checkout JS re-applies the country locale in the browser.
 * ---------------------------------------------------------------------- */
function linus_address_overrides() {
	return array(
		'first_name' => array( 'label' => linus_t( 'Vorname' ), 'priority' => 10, 'class' => array( 'form-row-first' ) ),
		'last_name'  => array( 'label' => linus_t( 'Nachname' ), 'priority' => 20, 'class' => array( 'form-row-last' ) ),
		'country'    => array( 'priority' => 50 ),
		'address_1'  => array( 'label' => linus_t( 'Straße und Hausnummer' ), 'placeholder' => linus_t( 'z. B. Oststraße 12' ), 'priority' => 60, 'class' => array( 'form-row-wide' ) ),
		'postcode'   => array( 'label' => linus_t( 'PLZ' ), 'priority' => 70, 'class' => array( 'form-row-first' ) ),
		'city'       => array( 'label' => linus_t( 'Ort' ), 'priority' => 80, 'class' => array( 'form-row-last' ) ),
	);
}

add_filter(
	'woocommerce_default_address_fields',
	function ( $fields ) {
		unset( $fields['company'], $fields['address_2'], $fields['state'] );
		foreach ( linus_address_overrides() as $key => $props ) {
			if ( isset( $fields[ $key ] ) ) {
				$fields[ $key ] = array_merge( $fields[ $key ], $props );
			}
		}
		return $fields;
	},
	1000
);

add_filter(
	'woocommerce_get_country_locale',
	function ( $locale ) {
		$de = $locale['DE'] ?? array();
		foreach ( array( 'address_1', 'postcode', 'city' ) as $key ) {
			$o          = linus_address_overrides()[ $key ];
			$de[ $key ] = array_merge( $de[ $key ] ?? array(), array( 'label' => $o['label'], 'priority' => $o['priority'] ) );
		}
		$de['state']     = array( 'required' => false, 'hidden' => true );
		$de['company']   = array( 'required' => false, 'hidden' => true );
		$de['address_2'] = array( 'required' => false, 'hidden' => true );
		$locale['DE']    = $de;
		return $locale;
	},
	1000
);

add_filter(
	'woocommerce_billing_fields',
	function ( $fields ) {
		if ( isset( $fields['billing_phone'] ) ) {
			$fields['billing_phone'] = array_merge( $fields['billing_phone'], array( 'label' => linus_t( 'Telefon (für Rückfragen)' ), 'required' => true, 'priority' => 90, 'class' => array( 'form-row-wide' ) ) );
		}
		if ( isset( $fields['billing_email'] ) ) {
			$fields['billing_email'] = array_merge( $fields['billing_email'], array( 'label' => linus_t( 'E-Mail (für die Bestellbestätigung)' ), 'priority' => 100, 'class' => array( 'form-row-wide' ) ) );
		}
		// Germany only: keep the country value for WooCommerce but don't show the field.
		if ( isset( $fields['billing_country'] ) ) {
			$fields['billing_country']['class'][] = 'is-hidden';
		}
		if ( isset( $fields['billing_city'] ) ) {
			$fields['billing_city']['default'] = linus_business()['city'];
		}
		if ( isset( $fields['billing_postcode'] ) ) {
			$fields['billing_postcode']['default'] = linus_business()['zip'];
		}
		return $fields;
	},
	1000
);

add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		$fields['order']['order_comments']['label']       = linus_t( 'Anmerkungen zur Bestellung' );
		$fields['order']['order_comments']['placeholder'] = linus_t( 'z. B. Klingel defekt, bitte anrufen · ohne Zwiebeln · extra scharf' );
		return $fields;
	},
	1000
);

/* -------------------------------------------------------------------------
 * Delivery time ("Wunschzeit") field.
 * ---------------------------------------------------------------------- */
function linus_delivery_slots() {
	$slots = array( 'asap' => linus_t( 'So schnell wie möglich' ) );
	$hours = linus_business()['hours'];
	$now   = linus_now();
	$day   = (int) $now->format( 'N' );

	if ( empty( $hours[ $day ] ) ) {
		return $slots;
	}

	$tz    = new DateTimeZone( 'Europe/Berlin' );
	$open  = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $now->format( 'Y-m-d' ) . ' ' . $hours[ $day ][0], $tz );
	$close = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $now->format( 'Y-m-d' ) . ' ' . $hours[ $day ][1], $tz );
	$start = max( $open, $now->modify( '+45 minutes' ) );

	// Round up to the next quarter hour.
	$minutes = (int) $start->format( 'i' );
	$start   = $start->setTime( (int) $start->format( 'H' ), 0 )->modify( '+' . ( (int) ceil( $minutes / 15 ) * 15 ) . ' minutes' );

	for ( $t = $start; $t < $close; $t = $t->modify( '+15 minutes' ) ) {
		$slots[ $t->format( 'H:i' ) ] = sprintf( linus_t( 'Heute um %s Uhr' ), $t->format( 'H:i' ) );
	}

	return $slots;
}

add_action(
	'woocommerce_before_order_notes',
	function ( $checkout ) {
		woocommerce_form_field(
			'linus_wish_time',
			array(
				'type'     => 'select',
				'label'    => linus_t( 'Wunschzeit' ),
				'required' => true,
				'class'    => array( 'form-row-wide' ),
				'options'  => linus_delivery_slots(),
			),
			$checkout->get_value( 'linus_wish_time' ) ?: 'asap'
		);
	}
);

add_action(
	'woocommerce_checkout_create_order',
	function ( $order, $data ) {
		$slots = linus_delivery_slots();
		$value = isset( $_POST['linus_wish_time'] ) ? sanitize_text_field( wp_unslash( $_POST['linus_wish_time'] ) ) : 'asap'; // phpcs:ignore WordPress.Security.NonceVerification
		$value = isset( $slots[ $value ] ) ? $value : 'asap';
		$order->update_meta_data( '_linus_wish_time_raw', $value );
		$order->update_meta_data( '_linus_wish_time', $slots[ $value ] );
	},
	10,
	2
);

/** Wish time in the current language (stored raw as 'asap' or 'HH:MM'). */
function linus_wish_time_label( $order ) {
	$raw = $order->get_meta( '_linus_wish_time_raw' );
	if ( 'asap' === $raw ) {
		return linus_t( 'So schnell wie möglich' );
	}
	if ( $raw ) {
		return $raw . ( linus_is_en() ? '' : ' Uhr' );
	}
	return (string) $order->get_meta( '_linus_wish_time' );
}

function linus_order_wish_time_html( $order ) {
	$time = linus_wish_time_label( $order );
	if ( $time ) {
		printf( '<p class="linus-wish-time"><strong>%s:</strong> %s</p>', esc_html( linus_t( 'Wunschzeit' ) ), esc_html( $time ) );
	}
}
add_action( 'woocommerce_admin_order_data_after_shipping_address', 'linus_order_wish_time_html' );
add_action( 'woocommerce_order_details_after_order_table', 'linus_order_wish_time_html' );
add_action(
	'woocommerce_email_after_order_table',
	function ( $order ) {
		linus_order_wish_time_html( $order );
	}
);

/* -------------------------------------------------------------------------
 * Delivery rules (fee + minimum by distance) live in inc/delivery.php.
 * ---------------------------------------------------------------------- */
function linus_is_pickup() {
	$chosen = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods' ) : array();
	foreach ( $chosen as $method ) {
		if ( is_string( $method ) && ( str_starts_with( $method, 'local_pickup' ) || str_starts_with( $method, 'pickup_location' ) ) ) {
			return true;
		}
	}
	return false;
}


/* -------------------------------------------------------------------------
 * Checkout chrome: step indicator and order type copy.
 * ---------------------------------------------------------------------- */
add_action(
	'woocommerce_before_checkout_form',
	function () {
		get_template_part( 'template-parts/checkout-steps', null, array( 'step' => 2 ) );
	},
	1
);

add_action(
	'woocommerce_before_thankyou',
	function () {
		get_template_part( 'template-parts/checkout-steps', null, array( 'step' => 3 ) );
	},
	1
);

add_filter( 'woocommerce_order_button_text', fn() => linus_t( 'Zahlungspflichtig bestellen' ) );
add_filter( 'woocommerce_shipping_package_name', fn() => linus_t( 'Lieferung oder Abholung' ) );
add_filter( 'woocommerce_enable_order_notes_field', '__return_true' );
add_filter( 'woocommerce_cart_needs_shipping_address', '__return_false' );
