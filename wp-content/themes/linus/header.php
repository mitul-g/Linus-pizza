<?php
/**
 * Site header.
 */

defined( 'ABSPATH' ) || exit;

$b      = linus_business();
$status = linus_open_status();
$count  = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#31090a">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php echo esc_html( linus_t( 'Zum Inhalt springen' ) ); ?></a>

<div class="topbar">
	<div class="container topbar__inner">
		<span class="status <?php echo $status['open'] ? 'status--open' : 'status--closed'; ?>">
			<span class="status__dot" aria-hidden="true"></span><?php echo esc_html( $status['label'] ); ?>
		</span>
		<span class="topbar__info"><?php echo linus_icon( 'truck', 16 ); // phpcs:ignore ?><?php echo esc_html( sprintf( linus_t( 'Lieferung ab %1$s · Liefergebühr %2$s' ), linus_price( linus_delivery_from()['min_order'] ), linus_price( linus_delivery_from()['fee'] ) ) ); ?></span>
		<a class="topbar__phone" href="<?php echo esc_attr( linus_tel_href() ); ?>"><?php echo linus_icon( 'phone', 16 ); // phpcs:ignore ?><?php echo esc_html( $b['phone_display'] ); ?></a>
	</div>
</div>

<header class="header" data-header>
	<div class="scroll-progress" data-scroll-progress aria-hidden="true"></div>
	<div class="container header__inner">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $b['name'] . ' – ' . linus_t( 'Startseite' ) ); ?>">
			<img class="logo__img" src="<?php echo esc_url( LINUS_URI . '/assets/img/logo.png' ); ?>" width="60" height="60" alt="">

			<span class="logo__text">
				<span class="logo__name">LINUS PIZZA ECK</span>
				<span class="logo__sub"><?php echo esc_html( linus_t( 'Pizza Eck · Leipzig' ) ); ?></span>
			</span>
		</a>

		<nav class="nav" id="site-nav" aria-label="<?php echo esc_attr( linus_t( 'Hauptnavigation' ) ); ?>" data-nav>
			<?php linus_primary_nav(); ?>
			<a class="nav__extra" href="<?php echo esc_url( linus_page_url( 'bestellungen' ) ); ?>"><?php echo linus_icon( 'receipt', 20 ); // phpcs:ignore ?><?php linus_e( 'Meine Bestellungen' ); ?></a>
			<?php linus_lang_switch( 'lang-switch--nav' ); ?>
			<a class="btn btn--primary nav__cta" href="<?php echo esc_url( home_url( '/#menu' ) ); ?>"><?php echo esc_html( linus_t( 'Jetzt bestellen' ) ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
		</nav>

		<div class="header__actions">
			<?php linus_lang_switch( 'lang-switch--header' ); ?>
			<?php get_template_part( 'template-parts/account-menu' ); ?>
			<a class="icon-btn orders-link" href="<?php echo esc_url( linus_page_url( 'bestellungen' ) ); ?>" aria-label="<?php echo esc_attr( linus_t( 'Meine Bestellungen' ) ); ?>" title="<?php echo esc_attr( linus_t( 'Meine Bestellungen' ) ); ?>">
				<?php echo linus_icon( 'receipt', 22 ); // phpcs:ignore ?>
			</a>
			<button class="icon-btn cart-toggle" type="button" data-cart-open aria-controls="cart-drawer" aria-label="<?php echo esc_attr( linus_t( 'Warenkorb öffnen' ) ); ?>">
				<?php echo linus_icon( 'bag', 22 ); // phpcs:ignore ?>
				<span class="hdr-label"><?php linus_e( 'Warenkorb' ); ?></span>
				<span class="cart-count" data-cart-count <?php echo $count ? '' : 'hidden'; ?>><?php echo (int) $count; ?></span>
			</button>
			<a class="btn btn--primary header__cta" href="<?php echo esc_url( home_url( '/#menu' ) ); ?>"><?php echo esc_html( linus_t( 'Jetzt bestellen' ) ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
			<button class="icon-btn nav-toggle" type="button" data-nav-toggle aria-controls="site-nav" aria-expanded="false" aria-label="<?php echo esc_attr( linus_t( 'Menü öffnen' ) ); ?>">
				<?php echo linus_icon( 'menu', 24 ); // phpcs:ignore ?>
			</button>
		</div>
	</div>
</header>

<main id="main" tabindex="-1">
<?php if ( has_action( 'linus_notices' ) ) : ?>
	<div class="container notices"><?php do_action( 'linus_notices' ); ?></div>
<?php endif; ?>
