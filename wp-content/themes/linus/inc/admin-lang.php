<?php
/**
 * Dashboard language per user.
 *
 * The site (shop, e-mails to guests) stays German; each admin picks their own dashboard
 * language from the admin bar ("Dashboard: Deutsch / English"). This is WordPress' own
 * per-user language setting (Profile → Language), made one click away. WordPress and
 * WooCommerce ship English built in, so no language pack is needed for it.
 */

defined( 'ABSPATH' ) || exit;

function linus_admin_en() {
	return 0 === strpos( get_user_locale(), 'en' );
}

/** Admin-facing text in the current user's dashboard language. */
function linus_at( $de, $en ) {
	return linus_admin_en() ? $en : $de;
}

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$en = linus_admin_en();
		$bar->add_node(
			array(
				'id'    => 'linus-admin-lang',
				'title' => '<span class="ab-icon dashicons dashicons-translation" style="top:2px"></span><span class="ab-label">' . ( $en ? 'Dashboard: English' : 'Dashboard: Deutsch' ) . '</span>',
				'href'  => false,
			)
		);
		foreach ( array( 'de_DE' => 'Deutsch', 'en_US' => 'English' ) as $code => $label ) {
			$bar->add_node(
				array(
					'parent' => 'linus-admin-lang',
					'id'     => 'linus-admin-lang-' . $code,
					'title'  => ( get_user_locale() === $code ? '✓ ' : '' ) . $label,
					'href'   => wp_nonce_url( admin_url( 'admin-post.php?action=linus_admin_lang&to=' . $code ), 'linus_admin_lang' ),
				)
			);
		}
	},
	100
);

add_action(
	'admin_post_linus_admin_lang',
	function () {
		check_admin_referer( 'linus_admin_lang' );
		$to = isset( $_GET['to'] ) && 'en_US' === $_GET['to'] ? 'en_US' : 'de_DE';
		update_user_meta( get_current_user_id(), 'locale', $to );
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}
);
