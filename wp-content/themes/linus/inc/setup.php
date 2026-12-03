<?php
/**
 * Theme supports, menus and assets.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'linus', LINUS_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'woocommerce' );

		register_nav_menus(
			array(
				'primary' => 'Hauptnavigation',
				'legal'   => 'Rechtliches (Footer)',
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style(
			'linus-fonts',
			'https://fonts.googleapis.com/css2?family=Bowlby+One&family=Caveat:wght@600;700&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;1,9..144,500&family=Montserrat:wght@400;500;600;700;800&display=swap',
			array(),
			null
		);
		wp_enqueue_style( 'linus-main', LINUS_URI . '/assets/css/main.css', array(), filemtime( LINUS_DIR . '/assets/css/main.css' ) );

		if ( class_exists( 'WooCommerce' ) ) {
			wp_enqueue_style( 'linus-woo', LINUS_URI . '/assets/css/woocommerce.css', array( 'linus-main' ), filemtime( LINUS_DIR . '/assets/css/woocommerce.css' ) );
		}

		// Motion (the vanilla-JS engine behind Framer Motion). The site works fully without it.
		wp_enqueue_script( 'motion', 'https://cdn.jsdelivr.net/npm/motion@11.11.17/dist/motion.js', array(), null, array( 'strategy' => 'defer' ) );
		wp_enqueue_script( 'linus-app', LINUS_URI . '/assets/js/app.js', array( 'motion' ), filemtime( LINUS_DIR . '/assets/js/app.js' ), array( 'strategy' => 'defer' ) );

		$b = linus_business();
		wp_localize_script(
			'linus-app',
			'LINUS',
			array(
				'storeApi'     => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
				'ajaxAdd'      => class_exists( 'WC_AJAX' ) ? esc_url_raw( WC_AJAX::get_endpoint( 'linus_add' ) ) : '',
				'nonce'        => wp_create_nonce( 'wc_store_api' ),
				'checkoutUrl'  => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '',
				'hasWoo'       => class_exists( 'WooCommerce' ),
				'minOrder'     => (float) $b['min_order'],
				'freeDelivery' => (float) $b['free_delivery'],
				'lang'         => linus_lang(),
				'i18n'         => array(
					'added'      => linus_t( 'Zum Warenkorb hinzugefügt' ),
					'error'      => linus_t( 'Das hat nicht geklappt. Bitte versuche es noch einmal.' ),
					'empty'      => linus_t( 'Dein Warenkorb ist noch leer.' ),
					'minOrder'   => sprintf( linus_t( 'Noch %s bis zum Mindestbestellwert (ab %s, je nach Postleitzahl).' ), '%s', linus_price( $b['min_order'] ) ),
					'feeInfo'    => linus_t( 'Liefergebühr und Mindestbestellwert je nach Postleitzahl, an der Kasse berechnet.' ),
					'freeLeft'   => linus_t( 'Noch %s bis zur kostenlosen Lieferung.' ),
					'freeOk'     => linus_t( 'Kostenlose Lieferung ist dabei!' ),
					'remove'     => linus_t( 'Entfernen' ),
					'toMenu'     => linus_t( 'Zur Speisekarte' ),
					'less'       => linus_t( 'Menge verringern' ),
					'more'       => linus_t( 'Menge erhöhen' ),
					'items'      => linus_t( 'Artikel' ),
					'openCart'   => linus_t( 'Warenkorb öffnen' ),
					'openMenu'   => linus_t( 'Menü öffnen' ),
					'closeMenu'  => linus_t( 'Menü schließen' ),
					'loading'    => linus_t( 'Wird geladen…' ),
					'picker'     => array(
						'add'    => linus_t( 'In den Warenkorb' ),
						'close'  => linus_t( 'Schließen' ),
						'extras' => linus_t( 'Extras' ),
						'each'   => linus_t( 'je Extra' ),
					),
					'pw'         => function_exists( 'linus_password_i18n' ) ? linus_password_i18n() : array(),
				),
			)
		);
	}
);

// Hide animated elements before first paint (only when motion is allowed). A timeout reveals
// everything again if the scripts never load, so content can't get stuck invisible.
add_action(
	'wp_head',
	function () {
		echo "<script>(function(d){if(!matchMedia('(prefers-reduced-motion: reduce)').matches){d.classList.add('js-motion');setTimeout(function(){if(!window.__dpReady)d.classList.remove('js-motion')},2500)}})(document.documentElement);</script>\n";
	},
	1
);

// Favicon from the logo, unless a Site Icon is set under Customizer → Website-Informationen.
function linus_favicon_tags() {
	if ( has_site_icon() ) {
		return;
	}
	$img = LINUS_URI . '/assets/img/';
	printf( '<link rel="icon" href="%s" sizes="32x32" type="image/png">' . "\n", esc_url( $img . 'favicon-32.png' ) );
	printf( '<link rel="icon" href="%s" sizes="192x192" type="image/png">' . "\n", esc_url( $img . 'favicon-192.png' ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $img . 'apple-touch-icon.png' ) );
}
add_action( 'wp_head', 'linus_favicon_tags' );
add_action( 'admin_head', 'linus_favicon_tags' );
add_action( 'login_head', 'linus_favicon_tags' );

add_filter(
	'wp_resource_hints',
	function ( $urls, $relation ) {
		if ( 'preconnect' === $relation ) {
			$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
			$urls[] = 'https://images.unsplash.com';
		}
		return $urls;
	},
	10,
	2
);

/** Primary nav fallback so the header looks right before a menu is assigned. */
function linus_primary_nav() {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'nav__list',
				'depth'          => 1,
			)
		);
		return;
	}

	$home  = home_url( '/' );
	$items = array(
		linus_t( 'Start' )       => $home . '#top',
		linus_t( 'Speisekarte' ) => $home . '#menu',
		linus_t( 'Über uns' )    => $home . '#about',
		linus_t( 'Reservieren' ) => $home . '#reserve',
		linus_t( 'Angebote' )    => $home . '#offers',
		linus_t( 'Kontakt' )     => $home . '#contact',
	);

	echo '<ul class="nav__list">';
	foreach ( $items as $label => $url ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $label ) );
	}
	echo '</ul>';
}

function linus_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
}
