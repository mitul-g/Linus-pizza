<?php
/**
 * Table reservations (generic: guests per time slot, no table layout yet).
 *
 * - Front end: form in the "Tisch reservieren" section of the front page (#reserve).
 * - Back end: Reservierungen menu with status, one-click "Bestätigen" / "Ablehnen";
 *   the guest gets an e-mail for every status change.
 * - Guests see their reservations under "Meine Bestellungen" (cookie, like orders);
 *   logged-in customers see the ones made with their account.
 */

defined( 'ABSPATH' ) || exit;

const LINUS_RES_COOKIE = 'linus_reservations';

add_action(
	'init',
	function () {
		register_post_type(
			'linus_reservation',
			array(
				'labels'          => array(
					'name'          => linus_at( 'Reservierungen', 'Reservations' ),
					'singular_name' => linus_at( 'Reservierung', 'Reservation' ),
					'menu_name'     => linus_at( 'Reservierungen', 'Reservations' ),
					'all_items'     => linus_at( 'Alle Reservierungen', 'All reservations' ),
					'edit_item'     => linus_at( 'Reservierung bearbeiten', 'Edit reservation' ),
					'search_items'  => linus_at( 'Reservierungen suchen', 'Search reservations' ),
					'not_found'     => linus_at( 'Keine Reservierungen gefunden.', 'No reservations found.' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_position'   => 56,
				'menu_icon'       => 'dashicons-calendar-alt',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}
);

/* -------------------------------------------------------------------------
 * Slots & capacity
 * ---------------------------------------------------------------------- */

/** Time slots for a date (Y-m-d). Last slot one hour before closing. */
function linus_reservation_slots( $date ) {
	$b  = linus_business();
	$tz = new DateTimeZone( 'Europe/Berlin' );
	$d  = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, $tz );
	if ( ! $d ) {
		return array();
	}
	$day = (int) $d->format( 'N' );
	if ( empty( $b['hours'][ $day ] ) ) {
		return array();
	}

	list( $open, $close ) = $b['hours'][ $day ];
	$start = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $date . ' ' . $open, $tz );
	$end   = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $date . ' ' . $close, $tz )->modify( '-60 minutes' );
	$min   = linus_now()->modify( '+60 minutes' );
	$step  = '+' . (int) $b['reservation_slot_min'] . ' minutes';

	$slots = array();
	for ( $t = $start; $t <= $end; $t = $t->modify( $step ) ) {
		if ( $t > $min ) {
			$slots[] = $t->format( 'H:i' );
		}
	}
	return $slots;
}

function linus_reserved_guests( $date, $time ) {
	$ids = get_posts(
		array(
			'post_type'      => 'linus_reservation',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array( 'key' => '_res_date', 'value' => $date ),
				array( 'key' => '_res_time', 'value' => $time ),
				array( 'key' => '_res_status', 'value' => array( 'pending', 'confirmed' ), 'compare' => 'IN' ),
			),
		)
	);
	return array_sum( array_map( fn( $id ) => (int) get_post_meta( $id, '_res_guests', true ), $ids ) );
}

function linus_reservation_statuses() {
	return array(
		'pending'   => array( 'Angefragt', 'info' ),
		'confirmed' => array( 'Bestätigt', 'ok' ),
		'declined'  => array( 'Abgelehnt', 'bad' ),
		'cancelled' => array( 'Storniert', 'muted' ),
	);
}

/** Status labels in the admin user's dashboard language. */
function linus_reservation_statuses_admin() {
	$en = array( 'pending' => 'Requested', 'confirmed' => 'Confirmed', 'declined' => 'Declined', 'cancelled' => 'Cancelled' );
	$out = linus_reservation_statuses();
	if ( linus_admin_en() ) {
		foreach ( $out as $k => $v ) {
			$out[ $k ][0] = $en[ $k ];
		}
	}
	return $out;
}

function linus_reservation_status( $id ) {
	$all = linus_reservation_statuses();
	$s   = get_post_meta( $id, '_res_status', true ) ?: 'pending';
	return array( 'key' => $s, 'label' => linus_t( $all[ $s ][0] ?? $s ), 'tone' => $all[ $s ][1] ?? 'muted' );
}

/* -------------------------------------------------------------------------
 * Form submission (admin-post.php, works with and without JavaScript)
 * ---------------------------------------------------------------------- */
add_action( 'admin_post_linus_reserve', 'linus_handle_reservation' );
add_action( 'admin_post_nopriv_linus_reserve', 'linus_handle_reservation' );

function linus_handle_reservation() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified below.
	$wants_json = ! empty( $_POST['ajax'] );
	$respond    = function ( $ok, $message, $field = '' ) use ( $wants_json ) {
		if ( $wants_json ) {
			wp_send_json( array( 'ok' => $ok, 'message' => $message, 'field' => $field ), $ok ? 200 : 400 );
		}
		$url = add_query_arg( array( 'reservation' => $ok ? 'ok' : 'error', 'msg' => rawurlencode( $message ) ), home_url( '/' ) ) . '#reserve';
		wp_safe_redirect( $url );
		exit;
	};

	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'linus_reserve' ) ) {
		$respond( false, linus_t( 'Die Sitzung ist abgelaufen. Bitte lade die Seite neu und versuche es noch einmal.' ) );
	}
	if ( ! empty( $_POST['website'] ) ) { // Honeypot.
		$respond( true, linus_t( 'Danke! Deine Anfrage ist eingegangen.' ) );
	}

	$b      = linus_business();
	$name   = sanitize_text_field( wp_unslash( $_POST['res_name'] ?? '' ) );
	$phone  = sanitize_text_field( wp_unslash( $_POST['res_phone'] ?? '' ) );
	$email  = sanitize_email( wp_unslash( $_POST['res_email'] ?? '' ) );
	$date   = sanitize_text_field( wp_unslash( $_POST['res_date'] ?? '' ) );
	$time   = sanitize_text_field( wp_unslash( $_POST['res_time'] ?? '' ) );
	$guests = absint( $_POST['res_guests'] ?? 0 );
	$note   = sanitize_textarea_field( wp_unslash( $_POST['res_note'] ?? '' ) );
	$agree  = ! empty( $_POST['res_privacy'] );
	// phpcs:enable

	if ( strlen( $name ) < 2 ) {
		$respond( false, linus_t( 'Bitte gib deinen Namen an.' ), 'res_name' );
	}
	if ( strlen( preg_replace( '/\D/', '', $phone ) ) < 6 ) {
		$respond( false, linus_t( 'Bitte gib eine Telefonnummer an, unter der wir dich erreichen.' ), 'res_phone' );
	}
	if ( ! is_email( $email ) ) {
		$respond( false, linus_t( 'Bitte gib eine gültige E-Mail-Adresse an.' ), 'res_email' );
	}
	$today = linus_now()->format( 'Y-m-d' );
	$last  = linus_now()->modify( '+' . (int) $b['reservation_days'] . ' days' )->format( 'Y-m-d' );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || $date < $today || $date > $last ) {
		$respond( false, sprintf( linus_t( 'Bitte wähle ein Datum zwischen heute und den nächsten %s Tagen.' ), $b['reservation_days'] ), 'res_date' );
	}
	if ( ! in_array( $time, linus_reservation_slots( $date ), true ) ) {
		$respond( false, linus_t( 'Zu dieser Uhrzeit können wir leider keinen Tisch anbieten. Bitte wähle eine andere Zeit.' ), 'res_time' );
	}
	if ( $guests < 1 || $guests > (int) $b['reservation_max_party'] ) {
		$respond( false, sprintf( linus_t( 'Online reservierbar sind 1 bis %1$s Personen. Für größere Gruppen ruf uns bitte an: %2$s' ), $b['reservation_max_party'], $b['phone_display'] ), 'res_guests' );
	}
	if ( ! $agree ) {
		$respond( false, linus_t( 'Bitte stimme der Verarbeitung deiner Daten für die Reservierung zu.' ), 'res_privacy' );
	}
	if ( linus_reserved_guests( $date, $time ) + $guests > (int) $b['reservation_capacity'] ) {
		$respond( false, linus_t( 'Zu dieser Zeit sind wir leider schon voll. Bitte wähle eine andere Uhrzeit.' ), 'res_time' );
	}

	$id = wp_insert_post(
		array(
			'post_type'   => 'linus_reservation',
			'post_status' => 'publish',
			'post_title'  => sprintf( '%s · %s %s · %d P.', $name, $date, $time, $guests ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		$respond( false, linus_t( 'Das hat nicht geklappt. Bitte versuche es noch einmal.' ) );
	}

	$key  = wp_generate_password( 16, false );
	$meta = array(
		'_res_date'   => $date,
		'_res_time'   => $time,
		'_res_guests' => $guests,
		'_res_name'   => $name,
		'_res_phone'  => $phone,
		'_res_email'  => $email,
		'_res_note'   => $note,
		'_res_status' => 'pending',
		'_res_key'    => $key,
		'_res_lang'   => linus_lang(),
		'_res_user'   => get_current_user_id(),
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}

	linus_remember_reservation( $id, $key );
	linus_reservation_mail_restaurant( $id );
	linus_reservation_mail_guest( $id );

	$respond(
		true,
		sprintf(
			linus_t( 'Danke, %1$s! Deine Anfrage für %2$s Personen am %3$s um %4$s ist eingegangen. Wir bestätigen sie dir per E-Mail.' ),
			$name,
			$guests,
			linus_format_date( $date ),
			linus_time_label( $time )
		)
	);
}

function linus_format_date( $ymd ) {
	$ts = strtotime( $ymd . ' 12:00:00' );
	return linus_is_en() ? wp_date( 'D, j M Y', $ts ) : wp_date( 'D, j. M Y', $ts );
}

function linus_time_label( $hm ) {
	return $hm . ( linus_is_en() ? '' : ' Uhr' );
}

/* -------------------------------------------------------------------------
 * "My reservations": cookie for guests, user meta for accounts.
 * ---------------------------------------------------------------------- */
function linus_remember_reservation( $id, $key ) {
	$list  = array( $id => $key ) + linus_cookie_reservations();
	$list  = array_slice( $list, 0, 20, true );
	$value = implode( ',', array_map( fn( $i, $k ) => $i . ':' . $k, array_keys( $list ), $list ) );
	if ( ! headers_sent() ) {
		setcookie( LINUS_RES_COOKIE, $value, time() + YEAR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
	}
	$_COOKIE[ LINUS_RES_COOKIE ] = $value;
}

function linus_cookie_reservations() {
	$raw  = isset( $_COOKIE[ LINUS_RES_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ LINUS_RES_COOKIE ] ) ) : '';
	$list = array();
	foreach ( array_filter( explode( ',', $raw ) ) as $pair ) {
		$parts = explode( ':', $pair, 2 );
		if ( 2 === count( $parts ) && ctype_digit( $parts[0] ) ) {
			$list[ (int) $parts[0] ] = preg_replace( '/[^A-Za-z0-9]/', '', $parts[1] );
		}
	}
	return $list;
}

/** @return int[] reservation post IDs, newest date first. */
function linus_visible_reservations() {
	$ids = array();
	if ( is_user_logged_in() ) {
		$ids = get_posts(
			array(
				'post_type'      => 'linus_reservation',
				'posts_per_page' => 20,
				'fields'         => 'ids',
				'meta_key'       => '_res_user',
				'meta_value'     => get_current_user_id(),
			)
		);
	}
	foreach ( linus_cookie_reservations() as $id => $key ) {
		if ( 'linus_reservation' === get_post_type( $id ) && hash_equals( (string) get_post_meta( $id, '_res_key', true ), $key ) ) {
			$ids[] = $id;
		}
	}
	$ids = array_unique( array_map( 'intval', $ids ) );
	usort( $ids, fn( $a, $b ) => strcmp( get_post_meta( $b, '_res_date', true ) . get_post_meta( $b, '_res_time', true ), get_post_meta( $a, '_res_date', true ) . get_post_meta( $a, '_res_time', true ) ) );
	return $ids;
}

/* -------------------------------------------------------------------------
 * E-mails
 * ---------------------------------------------------------------------- */
function linus_restaurant_email() {
	$b = linus_business();
	return $b['email'] ?: get_option( 'admin_email' );
}

function linus_reservation_summary( $id ) {
	$m = fn( $k ) => get_post_meta( $id, $k, true );
	return implode(
		"\n",
		array_filter(
			array(
				'Name: ' . $m( '_res_name' ),
				'Datum: ' . wp_date( 'l, j. F Y', strtotime( $m( '_res_date' ) . ' 12:00:00' ) ),
				'Uhrzeit: ' . $m( '_res_time' ) . ' Uhr',
				'Personen: ' . $m( '_res_guests' ),
				'Telefon: ' . $m( '_res_phone' ),
				'E-Mail: ' . $m( '_res_email' ),
				$m( '_res_note' ) ? 'Anmerkung: ' . $m( '_res_note' ) : '',
			)
		)
	);
}

function linus_reservation_mail_restaurant( $id ) {
	$b    = linus_business();
	$link = admin_url( 'edit.php?post_type=linus_reservation' );
	$subj = sprintf( 'Neue Tischreservierung: %s, %s Uhr, %s Personen', wp_date( 'j.n.Y', strtotime( get_post_meta( $id, '_res_date', true ) . ' 12:00:00' ) ), get_post_meta( $id, '_res_time', true ), get_post_meta( $id, '_res_guests', true ) );
	$html = '<p>Es gibt eine neue Tischanfrage:</p><p>' . nl2br( esc_html( linus_reservation_summary( $id ) ) ) . '</p>'
		. '<p><a href="' . esc_url( $link ) . '" style="font-weight:bold">Jetzt bestätigen oder ablehnen</a></p>';
	if ( function_exists( 'linus_send_mail' ) ) {
		linus_send_mail( linus_restaurant_email(), $subj, 'Neue Tischreservierung', $html, get_post_meta( $id, '_res_email', true ) );
	} else {
		wp_mail( linus_restaurant_email(), $subj, wp_strip_all_tags( linus_reservation_summary( $id ) . "\n\n" . $link ) );
	}
}

function linus_reservation_mail_guest( $id ) {
	$b      = linus_business();
	$en     = 'en' === get_post_meta( $id, '_res_lang', true );
	$status = get_post_meta( $id, '_res_status', true );
	$date   = get_post_meta( $id, '_res_date', true );
	$time   = get_post_meta( $id, '_res_time', true );
	$guests = get_post_meta( $id, '_res_guests', true );
	$name   = get_post_meta( $id, '_res_name', true );

	$texts = array(
		'pending'   => $en
			? array( 'We received your table request', 'Thanks for your request, %1$s. Table for %2$s on %3$s at %4$s. We will confirm it shortly by e-mail.' )
			: array( 'Deine Tischanfrage ist eingegangen', 'Danke für deine Anfrage, %1$s. Tisch für %2$s Personen am %3$s um %4$s Uhr. Wir bestätigen dir die Reservierung in Kürze per E-Mail.' ),
		'confirmed' => $en
			? array( 'Your table is confirmed', 'Good news, %1$s! Your table for %2$s on %3$s at %4$s is confirmed. See you soon!' )
			: array( 'Dein Tisch ist bestätigt', 'Gute Nachrichten, %1$s! Dein Tisch für %2$s Personen am %3$s um %4$s Uhr ist bestätigt. Wir freuen uns auf dich!' ),
		'declined'  => $en
			? array( 'We could not confirm your table', 'Sorry, %1$s. We cannot offer a table for %2$s on %3$s at %4$s. Please call us or pick another time.' )
			: array( 'Leider kein Tisch frei', 'Leider, %1$s, können wir dir für %2$s Personen am %3$s um %4$s Uhr keinen Tisch anbieten. Ruf uns gern an oder wähle eine andere Zeit.' ),
		'cancelled' => $en
			? array( 'Your booking was cancelled', 'Hi %1$s, your booking for %2$s on %3$s at %4$s has been cancelled.' )
			: array( 'Deine Reservierung wurde storniert', 'Hallo %1$s, deine Reservierung für %2$s Personen am %3$s um %4$s Uhr wurde storniert.' ),
	);
	if ( empty( $texts[ $status ] ) ) {
		return;
	}

	$date_label = $en ? gmdate( 'l, j F Y', strtotime( $date ) ) : wp_date( 'l, j. F Y', strtotime( $date . ' 12:00:00' ) );
	$body       = '<p>' . esc_html( sprintf( $texts[ $status ][1], $name, $guests, $date_label, $time ) ) . '</p>'
		. '<p>' . esc_html( $b['name'] . ', ' . $b['street'] . ', ' . $b['zip'] . ' ' . $b['city'] . ' · ' . $b['phone_display'] ) . '</p>';

	if ( function_exists( 'linus_send_mail' ) ) {
		linus_send_mail( get_post_meta( $id, '_res_email', true ), $texts[ $status ][0] . ' – ' . $b['name'], $texts[ $status ][0], $body, linus_restaurant_email() );
	} else {
		wp_mail( get_post_meta( $id, '_res_email', true ), $texts[ $status ][0], wp_strip_all_tags( $body ) );
	}
}

/* -------------------------------------------------------------------------
 * Admin list: columns, filters by status, confirm / decline actions.
 * ---------------------------------------------------------------------- */
add_filter(
	'manage_linus_reservation_posts_columns',
	fn() => array(
		'cb'         => '<input type="checkbox" />',
		'res_when'   => linus_at( 'Datum & Uhrzeit', 'Date & time' ),
		'res_guests' => linus_at( 'Personen', 'Guests' ),
		'title'      => linus_at( 'Gast', 'Guest' ),
		'res_phone'  => linus_at( 'Kontakt', 'Contact' ),
		'res_note'   => linus_at( 'Anmerkung', 'Note' ),
		'res_status' => 'Status',
	)
);

add_action(
	'manage_linus_reservation_posts_custom_column',
	function ( $col, $id ) {
		$m = fn( $k ) => get_post_meta( $id, $k, true );
		switch ( $col ) {
			case 'res_when':
				echo '<strong>' . esc_html( wp_date( linus_admin_en() ? 'D, j M Y' : 'D, j. M Y', strtotime( $m( '_res_date' ) . ' 12:00:00' ) ) ) . '</strong><br>' . esc_html( $m( '_res_time' ) ) . ( linus_admin_en() ? '' : ' Uhr' );
				break;
			case 'res_guests':
				echo (int) $m( '_res_guests' );
				break;
			case 'res_phone':
				printf( '<a href="tel:%1$s">%2$s</a><br><a href="mailto:%3$s">%3$s</a>', esc_attr( preg_replace( '/[^+\d]/', '', $m( '_res_phone' ) ) ), esc_html( $m( '_res_phone' ) ), esc_html( $m( '_res_email' ) ) );
				break;
			case 'res_note':
				echo esc_html( $m( '_res_note' ) );
				break;
			case 'res_status':
				$s      = $m( '_res_status' ) ?: 'pending';
				$labels = linus_reservation_statuses_admin();
				$colors = array( 'pending' => '#2271b1', 'confirmed' => '#00a32a', 'declined' => '#d63638', 'cancelled' => '#787c82' );
				printf( '<span style="display:inline-block;padding:2px 10px;border-radius:99px;color:#fff;background:%s">%s</span>', esc_attr( $colors[ $s ] ?? '#787c82' ), esc_html( $labels[ $s ][0] ?? $s ) );
				foreach ( array( 'confirmed' => linus_at( 'Bestätigen', 'Confirm' ), 'declined' => linus_at( 'Ablehnen', 'Decline' ), 'cancelled' => linus_at( 'Stornieren', 'Cancel' ) ) as $to => $label ) {
					if ( $to !== $s ) {
						printf(
							' <a class="button button-small" href="%s">%s</a>',
							esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=linus_res_status&id=' . $id . '&to=' . $to ), 'linus_res_status_' . $id ) ),
							esc_html( $label )
						);
					}
				}
				break;
		}
	},
	10,
	2
);

add_filter( 'manage_edit-linus_reservation_sortable_columns', fn( $c ) => $c + array( 'res_when' => 'res_when' ) );

add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'linus_reservation' !== $q->get( 'post_type' ) ) {
			return;
		}
		// Upcoming first by default.
		$desc = 'res_when' === $q->get( 'orderby' ) && 'desc' === strtolower( (string) $q->get( 'order' ) );
		$q->set( 'meta_query', array( 'res_date_clause' => array( 'key' => '_res_date' ), 'res_time_clause' => array( 'key' => '_res_time' ) ) );
		$q->set( 'orderby', array( 'res_date_clause' => $desc ? 'DESC' : 'ASC', 'res_time_clause' => $desc ? 'DESC' : 'ASC' ) );
	}
);

add_action(
	'admin_post_linus_res_status',
	function () {
		$id = absint( $_GET['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'linus_res_status_' . $id );
		$to = sanitize_key( $_GET['to'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! current_user_can( 'edit_post', $id ) || ! isset( linus_reservation_statuses()[ $to ] ) ) {
			wp_die( esc_html( linus_at( 'Nicht erlaubt.', 'Not allowed.' ) ) );
		}
		update_post_meta( $id, '_res_status', $to );
		linus_reservation_mail_guest( $id );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=linus_reservation' ) );
		exit;
	}
);

// Badge with the number of open requests next to the menu item.
add_action(
	'admin_menu',
	function () {
		global $menu;
		$open = count(
			get_posts(
				array(
					'post_type'      => 'linus_reservation',
					'posts_per_page' => 50,
					'fields'         => 'ids',
					'meta_key'       => '_res_status',
					'meta_value'     => 'pending',
				)
			)
		);
		if ( ! $open ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( 'edit.php?post_type=linus_reservation' === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . $open . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	},
	99
);

// Edit screen: read-only details + status buttons instead of an empty title box.
add_action(
	'add_meta_boxes_linus_reservation',
	function () {
		add_meta_box(
			'linus_res_details',
			linus_at( 'Reservierung', 'Reservation' ),
			function ( $post ) {
				echo '<pre style="white-space:pre-wrap;font:inherit">' . esc_html( linus_reservation_summary( $post->ID ) ) . '</pre>';
				$s = linus_reservation_status( $post->ID );
				echo '<p>Status: <strong>' . esc_html( linus_reservation_statuses_admin()[ $s['key'] ][0] ) . '</strong></p>';
			},
			'linus_reservation',
			'normal',
			'high'
		);
	}
);
