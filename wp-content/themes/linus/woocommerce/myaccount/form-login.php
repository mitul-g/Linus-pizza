<?php
/**
 * Login and registration as two separate screens that link to each other.
 *
 *   /mein-konto/                  → Anmelden
 *   /mein-konto/?action=register  → Konto erstellen
 *
 * Based on WooCommerce's myaccount/form-login.php (keeps its field names, nonces and hooks).
 *
 * @package Linus
 * @version 9.9.0
 */

defined( 'ABSPATH' ) || exit;

$can_register = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
$register     = $can_register && isset( $_GET['action'] ) && 'register' === $_GET['action']; // phpcs:ignore WordPress.Security.NonceVerification
$account_url  = wc_get_page_permalink( 'myaccount' );
$register_url = add_query_arg( 'action', 'register', $account_url );

do_action( 'woocommerce_before_customer_login_form' );
?>
<div class="auth" id="customer_login">
	<div class="auth__card" data-auth>
		<div class="auth__notices"><?php woocommerce_output_all_notices(); ?></div>
		<?php if ( ! $register ) : ?>

			<h2 class="auth__title"><?php linus_e( 'Anmelden' ); ?></h2>
			<p class="auth__lead"><?php linus_e( 'Melde dich an, um deine Bestellungen, Rechnungen und Reservierungen zu sehen.' ); ?></p>

			<form class="woocommerce-form woocommerce-form-login login" method="post" novalidate data-auth-form="login">
				<?php do_action( 'woocommerce_login_form_start' ); ?>

				<p class="field">
					<label for="username"><?php linus_e( 'E-Mail-Adresse' ); ?> <span class="req">*</span></label>
					<input type="text" name="username" id="username" autocomplete="username" required value="<?php echo ( ! empty( $_POST['username'] ) && is_string( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; // phpcs:ignore ?>">
					<span class="field__msg" data-msg-for="username"></span>
				</p>
				<p class="field">
					<label for="password"><?php linus_e( 'Passwort' ); ?> <span class="req">*</span></label>
					<span class="pw-wrap">
						<input type="password" name="password" id="password" autocomplete="current-password" required>
						<button type="button" class="pw-toggle" data-pw-toggle aria-label="<?php echo esc_attr( linus_t( 'Passwort anzeigen' ) ); ?>"><?php echo linus_icon( 'eye', 18 ); // phpcs:ignore ?></button>
					</span>
					<span class="field__msg" data-msg-for="password"></span>
				</p>

				<?php do_action( 'woocommerce_login_form' ); ?>

				<p class="auth__row">
					<label class="auth__remember"><input name="rememberme" type="checkbox" id="rememberme" value="forever"> <span><?php linus_e( 'Angemeldet bleiben' ); ?></span></label>
					<a class="auth__link" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php linus_e( 'Passwort vergessen?' ); ?></a>
				</p>

				<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
				<button type="submit" class="btn btn--primary btn--lg btn--block" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>"><?php linus_e( 'Anmelden' ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></button>

				<?php do_action( 'woocommerce_login_form_end' ); ?>
			</form>

			<?php if ( $can_register ) : ?>
				<p class="auth__switch"><?php linus_e( 'Noch kein Konto?' ); ?> <a href="<?php echo esc_url( $register_url ); ?>"><?php linus_e( 'Jetzt registrieren' ); ?></a></p>
			<?php endif; ?>

		<?php else : ?>

			<h2 class="auth__title"><?php linus_e( 'Konto erstellen' ); ?></h2>
			<p class="auth__lead"><?php linus_e( 'Mit Konto siehst du deine Bestellungen und Rechnungen auf jedem Gerät und bestellst schneller.' ); ?></p>

			<form method="post" class="woocommerce-form woocommerce-form-register register" action="<?php echo esc_url( $register_url ); ?>" novalidate data-auth-form="register" <?php do_action( 'woocommerce_register_form_tag' ); ?>>
				<?php do_action( 'woocommerce_register_form_start' ); ?>

				<?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>
					<p class="field">
						<label for="reg_username"><?php linus_e( 'Benutzername' ); ?> <span class="req">*</span></label>
						<input type="text" name="username" id="reg_username" autocomplete="username" required value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; // phpcs:ignore ?>">
					</p>
				<?php endif; ?>

				<p class="field">
					<label for="reg_email"><?php linus_e( 'E-Mail-Adresse' ); ?> <span class="req">*</span></label>
					<input type="email" name="email" id="reg_email" autocomplete="email" required value="<?php echo ( ! empty( $_POST['email'] ) ) ? esc_attr( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore ?>">
					<span class="field__msg" data-msg-for="reg_email"></span>
				</p>

				<?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
					<p class="field">
						<label for="reg_password"><?php linus_e( 'Passwort' ); ?> <span class="req">*</span></label>
						<span class="pw-wrap">
							<input type="password" name="password" id="reg_password" autocomplete="new-password" required minlength="8" data-pw-new>
							<button type="button" class="pw-toggle" data-pw-toggle aria-label="<?php echo esc_attr( linus_t( 'Passwort anzeigen' ) ); ?>"><?php echo linus_icon( 'eye', 18 ); // phpcs:ignore ?></button>
						</span>
						<span class="field__msg" data-msg-for="reg_password"><?php linus_e( 'Mindestens 8 Zeichen' ); ?></span>
					</p>
					<p class="field">
						<label for="reg_password2"><?php linus_e( 'Passwort wiederholen' ); ?> <span class="req">*</span></label>
						<span class="pw-wrap">
							<input type="password" name="password2" id="reg_password2" autocomplete="new-password" required data-pw-confirm="reg_password">
							<button type="button" class="pw-toggle" data-pw-toggle aria-label="<?php echo esc_attr( linus_t( 'Passwort anzeigen' ) ); ?>"><?php echo linus_icon( 'eye', 18 ); // phpcs:ignore ?></button>
						</span>
						<span class="field__msg" data-msg-for="reg_password2"></span>
					</p>
				<?php else : ?>
					<p class="auth__lead"><?php esc_html_e( 'A link to set a new password will be sent to your email address.', 'woocommerce' ); ?></p>
				<?php endif; ?>

				<?php do_action( 'woocommerce_register_form' ); ?>

				<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
				<button type="submit" class="btn btn--primary btn--lg btn--block" name="register" value="<?php esc_attr_e( 'Register', 'woocommerce' ); ?>"><?php linus_e( 'Konto erstellen' ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></button>

				<?php do_action( 'woocommerce_register_form_end' ); ?>
			</form>

			<p class="auth__switch"><?php linus_e( 'Schon ein Konto?' ); ?> <a href="<?php echo esc_url( $account_url ); ?>"><?php linus_e( 'Hier anmelden' ); ?></a></p>

		<?php endif; ?>
	</div>
</div>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
