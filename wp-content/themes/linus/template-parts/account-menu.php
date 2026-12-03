<?php
/**
 * Header account menu: "Anmelden" when logged out, dropdown with history / account / logout when logged in.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	return;
}

$account = wc_get_page_permalink( 'myaccount' );

if ( ! is_user_logged_in() ) : ?>
	<a class="icon-btn account-link" href="<?php echo esc_url( $account ); ?>" aria-label="<?php echo esc_attr( linus_t( 'Anmelden' ) ); ?>" title="<?php echo esc_attr( linus_t( 'Anmelden' ) ); ?>">
		<?php echo linus_icon( 'user', 22 ); // phpcs:ignore ?>
		<span class="hdr-label"><?php linus_e( 'Anmelden' ); ?></span>
	</a>
<?php else :
	$user = wp_get_current_user();
	$name = $user->first_name ?: $user->display_name;
	?>
	<details class="account-menu" data-account-menu>
		<summary class="icon-btn account-link is-logged-in" aria-label="<?php echo esc_attr( linus_t( 'Mein Konto' ) ); ?>">
			<span class="account-initial" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ); ?></span>
		</summary>
		<div class="account-menu__panel">
			<p class="account-menu__hello"><?php echo esc_html( sprintf( linus_t( 'Hallo, %s' ), $name ) ); ?></p>
			<a href="<?php echo esc_url( linus_page_url( 'bestellungen' ) ); ?>"><?php echo linus_icon( 'receipt', 18 ); // phpcs:ignore ?><?php linus_e( 'Meine Bestellungen' ); ?></a>
			<a href="<?php echo esc_url( $account ); ?>"><?php echo linus_icon( 'user', 18 ); // phpcs:ignore ?><?php linus_e( 'Mein Konto' ); ?></a>
			<a href="<?php echo esc_url( wc_logout_url( home_url( '/' ) ) ); ?>" class="account-menu__logout"><?php echo linus_icon( 'logout', 18 ); // phpcs:ignore ?><?php linus_e( 'Abmelden' ); ?></a>
		</div>
	</details>
<?php endif; ?>
