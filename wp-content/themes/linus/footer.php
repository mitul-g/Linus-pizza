<?php
/**
 * Site footer + cart drawer.
 */

defined( 'ABSPATH' ) || exit;

$b = linus_business();
?>
</main>

<footer class="footer">
	<div class="container footer__grid">
		<div class="footer__brand">
			<a class="logo logo--footer" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<img class="logo__img" src="<?php echo esc_url( LINUS_URI . '/assets/img/logo-full.png' ); ?>" width="220" height="116" alt="" loading="lazy">
				<span class="screen-reader-text"><?php echo esc_html( linus_business()['name'] ); ?></span>
			</a>
			<p><?php echo esc_html( linus_t( 'Indische, italienische, mexikanische und internationale Küche: frisch zubereitet und schnell bei dir in Leipzig.' ) ); ?></p>
		</div>

		<div>
			<h2 class="footer__title"><?php echo esc_html( linus_t( 'Speisekarte' ) ); ?></h2>
			<ul class="footer__links">
				<?php foreach ( array_slice( linus_menu_categories(), 0, 6 ) as $cat ) : ?>
					<li><a href="<?php echo esc_url( home_url( '/#cat-' . $cat->slug ) ); ?>"><?php echo esc_html( linus_cat_name( $cat ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>

		<div>
			<h2 class="footer__title"><?php echo esc_html( linus_t( 'Kontakt' ) ); ?></h2>
			<ul class="footer__contact">
				<li><?php echo linus_icon( 'pin', 18 ); // phpcs:ignore ?><span><?php echo esc_html( $b['street'] ); ?><br><?php echo esc_html( $b['zip'] . ' ' . $b['city'] ); ?></span></li>
				<li><?php echo linus_icon( 'phone', 18 ); // phpcs:ignore ?><a href="<?php echo esc_attr( linus_tel_href() ); ?>"><?php echo esc_html( $b['phone_display'] ); ?></a></li>
				<?php if ( $b['email'] ) : ?>
					<li><?php echo linus_icon( 'mail', 18 ); // phpcs:ignore ?><a href="mailto:<?php echo esc_attr( $b['email'] ); ?>"><?php echo esc_html( $b['email'] ); ?></a></li>
				<?php endif; ?>
			</ul>
		</div>

		<div>
			<h2 class="footer__title"><?php echo esc_html( linus_t( 'Öffnungszeiten' ) ); ?></h2>
			<ul class="footer__hours">
				<?php foreach ( linus_hours_compact() as $row ) : ?>
					<li><span><?php echo esc_html( $row['days'] ); ?></span><span><?php echo esc_html( $row['time'] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>

	<p class="footer__wordmark" aria-hidden="true">LINUS</p>
	<div class="container footer__bottom">
		<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( $b['name'] ); ?>. <?php echo esc_html( linus_t( 'Alle Preise inkl. MwSt.' ) ); ?></p>
		<?php if ( has_nav_menu( 'legal' ) ) : ?>
			<?php wp_nav_menu( array( 'theme_location' => 'legal', 'container' => false, 'menu_class' => 'footer__legal', 'depth' => 1 ) ); ?>
		<?php else : ?>
			<ul class="footer__legal">
				<li><a href="<?php echo esc_url( linus_page_url( 'impressum' ) ); ?>"><?php echo esc_html( linus_t( 'Impressum' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( linus_page_url( 'datenschutz' ) ); ?>"><?php echo esc_html( linus_t( 'Datenschutz' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( linus_page_url( 'agb' ) ); ?>"><?php echo esc_html( linus_t( 'AGB' ) ); ?></a></li>
			</ul>
		<?php endif; ?>
	</div>
</footer>

<?php if ( class_exists( 'WooCommerce' ) && ! is_checkout() ) : ?>
	<div class="drawer-scrim" data-cart-close hidden></div>
	<aside class="drawer" id="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-title" hidden data-cart-drawer>
		<header class="drawer__head">
			<h2 id="cart-title"><?php echo esc_html( linus_t( 'Deine Bestellung' ) ); ?></h2>
			<button class="icon-btn" type="button" data-cart-close aria-label="<?php echo esc_attr( linus_t( 'Warenkorb schließen' ) ); ?>"><?php echo linus_icon( 'x', 22 ); // phpcs:ignore ?></button>
		</header>
		<div class="drawer__progress" data-cart-progress hidden>
			<p data-cart-progress-text></p>
			<div class="progress" aria-hidden="true"><span data-cart-progress-bar></span></div>
		</div>
		<div class="drawer__body" data-cart-items aria-live="polite">
			<p class="drawer__empty"><?php echo esc_html( linus_t( 'Dein Warenkorb wird geladen…' ) ); ?></p>
		</div>
		<footer class="drawer__foot" data-cart-foot hidden>
			<div class="drawer__row"><span><?php echo esc_html( linus_t( 'Zwischensumme' ) ); ?></span><strong data-cart-subtotal>0,00 €</strong></div>
			<p class="drawer__note"><?php echo esc_html( linus_t( 'Liefergebühr und Abholung wählst du an der Kasse.' ) ); ?></p>
			<a class="btn btn--primary btn--block" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php echo esc_html( linus_t( 'Zur Kasse' ) ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
		</footer>
	</aside>
<?php endif; ?>

<div class="toast" role="status" aria-live="polite" data-toast hidden></div>

<?php wp_footer(); ?>
</body>
</html>
