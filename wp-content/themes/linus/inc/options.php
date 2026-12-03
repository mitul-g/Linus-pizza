<?php
/**
 * Dish options: sizes, pizza extras, "mit Käse überbacken", Beilage / Schärfe / Sorte.
 *
 * Options come from data/menu.json and are stored on the product as JSON (meta _linus_options).
 * The chosen options travel with the cart item (cart item data "linus"), set its price,
 * show in the cart / checkout / e-mails / invoice / bon, and are kept on the order line.
 * All prices are recalculated on the server from the product's options; the browser only
 * sends keys.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/**
 * Extras from the Linus menu.
 *
 *   pizza      – "Jeder Zusatzwunsch" 0,80 / 1,00 / 1,50 / 2,00 / 3,00 (Junior / 26 / 30 / Family / Party)
 *   wahl       – the ingredients a "5 Zutaten nach Wunsch" pizza or calzone comes with (no surcharge)
 *   extra      – "Extra Zutat +1,00 €" (Indisch, Gnocchi, Aufläufe, Salate, Fleischgerichte …)
 *   schnitzel  – Hähnchenschnitzel / Kroketten / Bratkartoffeln +1,00 €, plus extra ingredients
 *   griechisch – Kroketten / Bratkartoffeln +1,00 €, plus extra ingredients
 *   broetchen  – Joghurtdip or Tzatziki +1,00 €, plus extra ingredients
 * Prices are keyed by size key; items without sizes use the first price.
 */
function linus_ingredients() {
	return array( 'Jalapeños', 'Ananas', 'Artischocken', 'Bacon', 'Basilikum', 'BBQ-Soße', 'Bohnen', 'Brokkoli', 'Ei', 'Erbsen', 'Extra Käse', 'Feta', 'Gorgonzola', 'Gyros', 'Hackfleisch', 'Halloumi', 'Hähnchenbrustfilet', 'Kapern', 'Knoblauch', 'Lachs', 'Mais', 'Meeresfrüchte', 'Mozzarella', 'Oliven', 'Paprika', 'Parmesan', 'Peperoni', 'Pilze', 'Pute', 'Rote Zwiebel', 'Rucola', 'Salami', 'Scampi', 'Schinken', 'Soße Hollandaise', 'Spargel', 'Speck', 'Spinat', 'Thunfisch', 'Tomaten', 'Zwiebel' );
}

function linus_addon_groups() {
	$zutat = array(
		'key'    => 'zutat',
		'label'  => 'Extra Zutat',
		'prices' => array( 'any' => 1.00 ),
		'items'  => linus_ingredients(),
	);
	$beilage = array(
		'key'    => 'beilage',
		'label'  => 'Beilage tauschen',
		'prices' => array( 'any' => 1.00 ),
		'items'  => array( 'Kroketten statt Beilage', 'Bratkartoffeln statt Beilage' ),
	);
	return apply_filters(
		'linus_addon_groups',
		array(
			'pizza'      => array(
				array(
					'key'    => 'zutat',
					'label'  => 'Zusatzwunsch',
					'prices' => array( 'junior' => 0.80, '26' => 1.00, '30' => 1.50, 'family' => 2.00, 'party' => 3.00 ),
					'items'  => linus_ingredients(),
				),
			),
			'wahl'       => array(
				array(
					'key'    => 'wahl',
					'label'  => 'Deine 5 Zutaten (inklusive)',
					'prices' => array( 'any' => 0 ),
					'items'  => linus_ingredients(),
				),
			),
			'extra'      => array( $zutat ),
			'schnitzel'  => array(
				array(
					'key'    => 'fleisch',
					'label'  => 'Hähnchen',
					'prices' => array( 'any' => 1.00 ),
					'items'  => array( 'Hähnchenschnitzel statt Schweineschnitzel' ),
				),
				$beilage,
			),
			'griechisch' => array( $beilage, $zutat ),
			'broetchen'  => array(
				array(
					'key'    => 'dip',
					'label'  => 'Dip',
					'prices' => array( 'any' => 1.00 ),
					'items'  => array( 'Joghurtdip', 'Tzatziki' ),
				),
				$zutat,
			),
		)
	);
}

/** Option definition for a product (array, possibly empty). */
function linus_product_options( $product ) {
	$product = $product instanceof WC_Product ? $product : wc_get_product( $product );
	if ( ! $product ) {
		return array();
	}
	$id   = $product->get_parent_id() ?: $product->get_id();
	$json = get_post_meta( $id, '_linus_options', true );
	$opts = $json ? json_decode( $json, true ) : array();
	return is_array( $opts ) ? $opts : array();
}

function linus_option_of( $options, $type ) {
	foreach ( $options as $o ) {
		if ( ( $o['type'] ?? '' ) === $type ) {
			return $o;
		}
	}
	return null;
}

/**
 * Validates raw input against the product's options and returns the normalised selection:
 * [ size, size_label, extras[], cheese, choices{key=>value}, unit, lines[] ] — or WP_Error.
 * Missing values fall back to the first size / first choice, so a plain "add to cart" works too.
 */
function linus_build_selection( WC_Product $product, array $input ) {
	$options = linus_product_options( $product );
	$sel     = array(
		'size'    => '',
		'extras'  => array(),
		'cheese'  => false,
		'choices' => array(),
		'unit'    => (float) $product->get_regular_price(),
		'lines'   => array(),
	);
	if ( ! $options ) {
		return $sel;
	}

	// Size (sets the base price).
	$size_opt = linus_option_of( $options, 'size' );
	if ( $size_opt ) {
		$want   = isset( $input['size'] ) ? (string) $input['size'] : '';
		$choice = null;
		foreach ( $size_opt['choices'] as $c ) {
			if ( (string) $c['key'] === $want ) {
				$choice = $c;
			}
		}
		$choice            = $choice ?: $size_opt['choices'][0];
		$sel['size']       = (string) $choice['key'];
		$sel['unit']       = (float) $choice['price'];
		$sel['lines'][]    = array( 'key' => $size_opt['label'] ?? 'Größe', 'value' => $choice['label'] );
	}

	// Required choices without surcharge.
	foreach ( $options as $o ) {
		if ( 'choice' !== ( $o['type'] ?? '' ) ) {
			continue;
		}
		$want = isset( $input['choices'][ $o['key'] ] ) ? (string) $input['choices'][ $o['key'] ] : '';
		$val  = in_array( $want, $o['choices'], true ) ? $want : $o['choices'][0];
		$sel['choices'][ $o['key'] ] = $val;
		$sel['lines'][]              = array( 'key' => $o['label'], 'value' => $val );
	}

	// "Mit Käse überbacken" and similar surcharges.
	$toggle = linus_option_of( $options, 'toggle' );
	if ( $toggle && ! empty( $input['cheese'] ) ) {
		$sel['cheese']  = true;
		$sel['unit']   += (float) $toggle['price'];
		$sel['lines'][] = array( 'key' => $toggle['label'], 'value' => '+' . linus_price( $toggle['price'] ) );
	}

	// Pizza extras, priced by size.
	$addons = linus_option_of( $options, 'addons' );
	if ( $addons && ! empty( $input['extras'] ) && is_array( $input['extras'] ) ) {
		$groups = linus_addon_groups()[ $addons['group'] ] ?? array();
		$names  = array();
		foreach ( $groups as $g ) {
			foreach ( $g['items'] as $name ) {
				if ( in_array( $name, $input['extras'], true ) ) {
					$sel['extras'][] = $name;
					$sel['unit']    += (float) ( $g['prices'][ $sel['size'] ] ?? reset( $g['prices'] ) );
					$names[]         = $name;
				}
			}
		}
		if ( 'wahl' === $addons['group'] && count( $sel['extras'] ) > 5 ) {
			return new WP_Error( 'linus_too_many', linus_t( 'Bitte wähle höchstens 5 Zutaten.' ) );
		}
		if ( count( $sel['extras'] ) > 10 ) {
			return new WP_Error( 'linus_too_many', linus_t( 'Bitte wähle höchstens 10 Extras.' ) );
		}
		if ( $names ) {
			$sel['lines'][] = array( 'key' => 'Extras', 'value' => implode( ', ', $names ) );
		}
	}

	$sel['unit'] = round( $sel['unit'], 2 );
	return $sel;
}

/* -------------------------------------------------------------------------
 * Cart: attach the selection, price it, show it.
 * ---------------------------------------------------------------------- */

// Any add-to-cart (no-JS form, reorder, Store API) gets a valid default selection.
add_filter(
	'woocommerce_add_cart_item_data',
	function ( $data, $product_id, $variation_id ) {
		$product = wc_get_product( $variation_id ?: $product_id );
		if ( ! $product || ! linus_product_options( $product ) ) {
			return $data;
		}
		$input = $data['linus_input'] ?? ( $data['linus'] ?? array() );
		unset( $data['linus_input'] );
		$sel = linus_build_selection( $product, (array) $input );
		if ( ! is_wp_error( $sel ) ) {
			$data['linus'] = $sel;
		}
		return $data;
	},
	10,
	3
);

add_action(
	'woocommerce_before_calculate_totals',
	function ( $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			if ( ! empty( $item['linus']['unit'] ) ) {
				$item['data']->set_price( (float) $item['linus']['unit'] );
			}
		}
	},
	20
);

// Keep the selection when the cart is restored from the session.
add_filter(
	'woocommerce_get_cart_item_from_session',
	function ( $item, $values ) {
		if ( isset( $values['linus'] ) ) {
			$item['linus'] = $values['linus'];
		}
		return $item;
	},
	10,
	2
);

add_filter(
	'woocommerce_get_item_data',
	function ( $data, $item ) {
		foreach ( $item['linus']['lines'] ?? array() as $line ) {
			$data[] = array( 'key' => linus_t( $line['key'] ), 'value' => esc_html( $line['value'] ), 'display' => esc_html( $line['value'] ) );
		}
		return $data;
	},
	10,
	2
);

// Order line: visible meta (cart, e-mails, admin, invoice) + raw selection for "Nochmal bestellen".
add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $line, $key, $values ) {
		if ( empty( $values['linus'] ) ) {
			return;
		}
		foreach ( $values['linus']['lines'] as $l ) {
			$line->add_meta_data( $l['key'], $l['value'] );
		}
		$line->add_meta_data( '_linus_sel', wp_json_encode( $values['linus'] ) );
	},
	10,
	3
);

/* -------------------------------------------------------------------------
 * AJAX: add with options (?wc-ajax=linus_add). Returns the Store API cart.
 * ---------------------------------------------------------------------- */
function linus_ajax_add() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Adding to cart is not a privileged action (same as WooCommerce's ?add-to-cart).
	$raw     = json_decode( (string) file_get_contents( 'php://input' ), true );
	$raw     = is_array( $raw ) ? $raw : wp_unslash( $_POST );
	$id      = absint( $raw['id'] ?? 0 );
	$qty     = max( 1, min( 50, absint( $raw['quantity'] ?? 1 ) ) );
	$product = wc_get_product( $id );
	// phpcs:enable

	if ( ! $product || ! $product->is_purchasable() ) {
		wp_send_json_error( array( 'message' => linus_t( 'Das hat nicht geklappt. Bitte versuche es noch einmal.' ) ), 400 );
	}

	$input = array(
		'size'    => sanitize_text_field( (string) ( $raw['size'] ?? '' ) ),
		'cheese'  => ! empty( $raw['cheese'] ),
		'extras'  => array_map( 'sanitize_text_field', (array) ( $raw['extras'] ?? array() ) ),
		'choices' => array_map( 'sanitize_text_field', (array) ( $raw['choices'] ?? array() ) ),
	);
	$sel = linus_build_selection( $product, $input );
	if ( is_wp_error( $sel ) ) {
		wp_send_json_error( array( 'message' => $sel->get_error_message() ), 400 );
	}

	$key = WC()->cart->add_to_cart( $id, $qty, 0, array(), array( 'linus_input' => $input ) );
	if ( ! $key ) {
		$notices = wc_get_notices( 'error' );
		wc_clear_notices();
		$msg = $notices ? wp_strip_all_tags( $notices[0]['notice'] ) : linus_t( 'Das hat nicht geklappt. Bitte versuche es noch einmal.' );
		wp_send_json_error( array( 'message' => $msg ), 400 );
	}
	wp_send_json_success( array( 'key' => $key ) );
}
add_action( 'wc_ajax_linus_add', 'linus_ajax_add' );

/** Data for the product picker (sent to the page with each option product). */
function linus_picker_data( WC_Product $product ) {
	$options = linus_product_options( $product );
	if ( ! $options ) {
		return null;
	}
	$out = array(
		'id'      => $product->get_id(),
		'name'    => $product->get_name(),
		'desc'    => wp_strip_all_tags( $product->get_short_description() ),
		'base'    => (float) $product->get_regular_price(),
		'options' => array(),
	);
	foreach ( $options as $o ) {
		$o['label'] = linus_t( $o['label'] ?? '' );
		if ( 'size' === $o['type'] ) {
			foreach ( $o['choices'] as &$c ) {
				$c['label'] = linus_t( $c['label'] );
			}
			unset( $c );
		}
		if ( 'addons' === $o['type'] ) {
			$o['groups'] = array_map(
				function ( $g ) {
					$g['label'] = linus_t( $g['label'] );
					return $g;
				},
				linus_addon_groups()[ $o['group'] ] ?? array()
			);
		}
		$out['options'][] = $o;
	}
	return $out;
}

/** Price label for menu cards: "7,40 €" or "ab 7,40 €". */
function linus_price_label( WC_Product $product ) {
	$size = linus_option_of( linus_product_options( $product ), 'size' );
	if ( $size && count( $size['choices'] ) > 1 ) {
		return sprintf( linus_t( 'ab %s' ), linus_price( $size['choices'][0]['price'] ) );
	}
	return linus_price( $product->get_price() );
}

/** Short size list under the description: "26 cm 7,40 € · 30 cm 9,80 € · Party-Blech 28,00 €". */
function linus_size_summary( WC_Product $product ) {
	$size = linus_option_of( linus_product_options( $product ), 'size' );
	if ( ! $size || count( $size['choices'] ) < 2 ) {
		return '';
	}
	return implode(
		' · ',
		array_map( fn( $c ) => linus_t( $c['label'] ) . ' ' . linus_price( $c['price'] ), $size['choices'] )
	);
}
