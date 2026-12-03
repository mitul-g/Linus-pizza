<?php
/**
 * Customer accounts: simple password rule (at least 8 characters, nothing else),
 * "repeat password" on registration, and the same rule when changing / resetting it.
 * WooCommerce's strength meter is switched off; the theme shows its own red / green hints.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

const LINUS_PW_MIN = 8;

// No "very weak / weak / strong" meter and no hidden strength requirement.
add_filter( 'woocommerce_min_password_strength', fn() => 0 );
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_dequeue_script( 'wc-password-strength-meter' );
	},
	100
);

function linus_password_error( $password, $repeat = null ) {
	if ( mb_strlen( (string) $password ) < LINUS_PW_MIN ) {
		return sprintf( linus_t( 'Das Passwort muss mindestens %d Zeichen lang sein.' ), LINUS_PW_MIN );
	}
	if ( null !== $repeat && $password !== $repeat ) {
		return linus_t( 'Die Passwörter stimmen nicht überein.' );
	}
	return '';
}

// Registration (My Account).
add_filter(
	'woocommerce_process_registration_errors',
	function ( $errors, $username, $password, $email ) {
		if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) {
			$repeat = isset( $_POST['password2'] ) ? (string) wp_unslash( $_POST['password2'] ) : null; // phpcs:ignore
			$msg    = linus_password_error( $password, $repeat );
			if ( $msg ) {
				$errors->add( 'linus_password', $msg );
			}
		}
		return $errors;
	},
	10,
	4
);

// Account created at checkout.
add_action(
	'woocommerce_after_checkout_validation',
	function ( $data, $errors ) {
		if ( ! empty( $data['createaccount'] ) && ! empty( $data['account_password'] ) ) {
			$msg = linus_password_error( $data['account_password'] );
			if ( $msg ) {
				$errors->add( 'linus_password', $msg );
			}
		}
	},
	10,
	2
);

// "Account details" password change.
add_action(
	'woocommerce_save_account_details_errors',
	function ( $errors ) {
		$new = isset( $_POST['password_1'] ) ? (string) wp_unslash( $_POST['password_1'] ) : ''; // phpcs:ignore
		if ( '' !== $new ) {
			$msg = linus_password_error( $new );
			if ( $msg ) {
				$errors->add( 'linus_password', $msg );
			}
		}
	}
);

// Lost-password reset form.
add_action(
	'validate_password_reset',
	function ( $errors ) {
		$new = isset( $_POST['password_1'] ) ? (string) wp_unslash( $_POST['password_1'] ) : ''; // phpcs:ignore
		if ( '' !== $new ) {
			$msg = linus_password_error( $new );
			if ( $msg ) {
				$errors->add( 'linus_password', $msg );
			}
		}
	}
);

// Friendlier login errors (WooCommerce's default mentions usernames and links away).
add_filter(
	'login_errors',
	function ( $message ) {
		if ( ! is_admin() && ( false !== stripos( $message, 'password' ) || false !== stripos( $message, 'Passwort' ) || false !== stripos( $message, 'unknown' ) || false !== stripos( $message, 'unbekannt' ) || false !== stripos( $message, 'nicht registriert' ) ) ) {
			return linus_t( 'E-Mail-Adresse oder Passwort ist falsch. Bitte prüfe deine Eingabe.' );
		}
		return $message;
	}
);

/** Strings for the password hints in app.js. */
function linus_password_i18n() {
	return array(
		'pwMin'       => sprintf( linus_t( 'Mindestens %d Zeichen' ), LINUS_PW_MIN ),
		'pwOk'        => linus_t( 'Passwort ist in Ordnung' ),
		'pwMatch'     => linus_t( 'Passwörter stimmen überein' ),
		'pwNoMatch'   => linus_t( 'Passwörter stimmen nicht überein' ),
		'required'    => linus_t( 'Bitte ausfüllen.' ),
		'emailBad'    => linus_t( 'Bitte gib eine gültige E-Mail-Adresse an.' ),
		'showPw'      => linus_t( 'Passwort anzeigen' ),
		'hidePw'      => linus_t( 'Passwort verbergen' ),
	);
}
