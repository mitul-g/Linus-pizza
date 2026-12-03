<?php
/**
 * Business details (from the client's printed menu, 2026-12-03) and opening-hours helpers.
 *
 * Everything here can be overridden with the `linus_business` filter.
 */

defined( 'ABSPATH' ) || exit;

function linus_business() {
	static $data = null;
	if ( null !== $data ) {
		return $data;
	}

	$data = apply_filters(
		'linus_business',
		array(
			// From the client's printed menu (Linus Pizza Menua Organised.pdf, 2026-12-03).
			// TODO: house number, e-mail and opening hours are not on the menu – confirm with the client.
			'name'           => 'Linus Pizza Eck',
			'short_name'     => 'Linus Pizza',
			'tagline'        => 'Indische · Italienische · Mexikanische und Internationale Küche',
			'street'         => 'Oststraße',
			'zip'            => '04317',
			'city'           => 'Leipzig',
			'phone'          => '+49 341 1497756',
			'phone_display'  => '0341 - 149 77 56',
			'phone2_display' => '0341 - 149 77 57',
			'whatsapp'       => '+49 178 9128358',
			'whatsapp_display' => '0178 - 912 83 58',
			'fax_display'    => '0341 - 149 77 58',
			'website'        => 'https://www.linus-pizza.de/',
			'email'          => '',
			'rating'         => 0,   // Google rating; 0 hides the rating blocks until we have real numbers.
			'review_count'   => 0,
			'reviews_url'    => 'https://www.google.com/search?q=Linus+Pizza+Eck+Leipzig',
			'maps_url'       => 'https://www.google.com/maps/search/?api=1&query=Linus+Pizza+Eck+Oststra%C3%9Fe+Leipzig',
			'maps_embed'     => 'https://www.google.com/maps?q=Linus+Pizza+Eck,+Oststra%C3%9Fe,+Leipzig&output=embed',
			// Daily offers ("Tagesangebot", ISO day => text) and lunch offers ("Mittagsangebot").
			// Shown on the homepage; prices are charged by the staff, not changed automatically.
			'offers_daily'   => array(
				2 => array( 'Alle 26 cm Pizzen', '8,90 €', 'gilt auch für Calzone' ),
				3 => array( 'Alle Schnitzel', '10,99 €', '' ),
				4 => array( 'Nudeln Nr. 60–79', '8,50 €', '' ),
				5 => array( 'Alle indischen Gerichte 10,99 € · jede Familypizza', '19,50 €', '' ),
				6 => array( 'Jede Partypizza', '21,99 €', '' ),
				7 => array( 'Alle 30 cm Pizzen', '10,50 €', '' ),
			),
			'offers_lunch'   => array(
				array( 'Alle Nudelgerichte (60–79)', '8,50 €' ),
				array( 'Alle Schnitzel', '10,99 €' ),
				array( 'Alle normalen Pizzen Ø26 cm', '8,90 €' ),
				array( 'Alle indischen Gerichte', '10,99 €' ),
				array( 'Alle großen Salate', '6,99 €' ),
				array( 'Alle Aufläufe', '9,00 €' ),
			),
			// ISO day number (1 = Monday) => [ open, close ].
			'hours'          => array(
				1 => array( '11:00', '22:00' ),
				2 => array( '11:00', '22:00' ),
				3 => array( '11:00', '22:00' ),
				4 => array( '11:00', '22:00' ),
				5 => array( '11:00', '22:00' ),
				6 => array( '12:00', '22:00' ),
				7 => array( '12:00', '21:00' ),
			),
			// Ordering rules shown on the site and enforced at checkout.
			// Delivery fee and minimum order depend on the distance: see inc/delivery.php.
			'min_order'      => 9.00,  // Lowest minimum (postcode zone 1), used in texts and the cart.
			'free_delivery'  => 0,     // 0 = no free delivery.
			'delivery_time'  => '30–45 Min.',
			'pickup_time'    => '15–20 Min.',
			// Table reservations (generic until the table layout arrives).
			'reservation_capacity' => 40,  // Guests per time slot.
			'reservation_max_party' => 12, // Larger groups are asked to call.
			'reservation_days'     => 30,  // How far ahead guests can book.
			'reservation_slot_min' => 30,  // Slot length in minutes.
			// Invoice details. Confirm with the client / tax advisor before going live.
			'legal_name'     => 'Linus Pizza Eck',
			'owner'          => '',              // Inhaber, e.g. "Inh. …"
			'vat_id'         => '',              // USt-IdNr., only if the restaurant has one.
			'tax_number'     => '',              // Steuernummer – ask the client.
			'vat_food'       => 7,               // Delivery / takeaway food.
			'vat_drinks'     => 19,              // Drinks (and alcohol).
			'vat_delivery'   => 19,              // Delivery fee.
			'drink_categories' => array( 'getraenke', 'alkohol' ),
		)
	);

	return $data;
}

function linus_day_names() {
	return array_map( 'linus_t', array(
		1 => 'Montag',
		2 => 'Dienstag',
		3 => 'Mittwoch',
		4 => 'Donnerstag',
		5 => 'Freitag',
		6 => 'Samstag',
		7 => 'Sonntag',
	) );
}

/** "11:00 – 22:00 Uhr" in German, "11:00 – 22:00" in English. */
function linus_time_range( $from, $to ) {
	return $from . ' – ' . $to . ( linus_is_en() ? '' : ' Uhr' );
}

function linus_now() {
	return new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Berlin' ) );
}

/**
 * Returns [ 'open' => bool, 'label' => string ] for the current time in Leipzig.
 */
function linus_open_status() {
	$hours = linus_business()['hours'];
	$now   = linus_now();
	$day   = (int) $now->format( 'N' );
	$time  = $now->format( 'H:i' );

	if ( isset( $hours[ $day ] ) ) {
		list( $open, $close ) = $hours[ $day ];
		if ( $time >= $open && $time < $close ) {
			return array(
				'open'  => true,
				'label' => sprintf( linus_t( 'Jetzt geöffnet · bis %s Uhr' ), $close ),
			);
		}
		if ( $time < $open ) {
			return array(
				'open'  => false,
				'label' => sprintf( linus_t( 'Geschlossen · öffnet heute um %s Uhr' ), $open ),
			);
		}
	}

	// Open every day, so after closing time the next opening is always tomorrow.
	$next = $day % 7 + 1;

	return array(
		'open'  => false,
		'label' => sprintf( linus_t( 'Geschlossen · öffnet morgen um %s Uhr' ), $hours[ $next ][0] ),
	);
}

/**
 * Groups consecutive days with identical hours: "Mo – Fr 11:00 – 22:00".
 */
function linus_hours_compact() {
	$short  = array_map( 'linus_t', array( 1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So' ) );
	$hours  = linus_business()['hours'];
	$groups = array();

	foreach ( $hours as $day => $range ) {
		$key  = implode( '–', $range );
		$last = end( $groups );
		if ( $last && $last['key'] === $key && $last['to'] === $day - 1 ) {
			$groups[ key( $groups ) ]['to'] = $day;
		} else {
			$groups[] = array( 'key' => $key, 'from' => $day, 'to' => $day, 'range' => $range );
		}
	}

	return array_map(
		function ( $g ) use ( $short ) {
			$days = $g['from'] === $g['to'] ? $short[ $g['from'] ] : $short[ $g['from'] ] . ' – ' . $short[ $g['to'] ];
			return array( 'days' => $days, 'time' => linus_time_range( $g['range'][0], $g['range'][1] ) );
		},
		$groups
	);
}

function linus_price( $amount ) {
	if ( linus_is_en() ) {
		return '€' . number_format( (float) $amount, 2, '.', ',' );
	}
	return number_format( (float) $amount, 2, ',', '.' ) . ' €';
}

function linus_tel_href() {
	return 'tel:' . preg_replace( '/[^+\d]/', '', linus_business()['phone'] );
}
