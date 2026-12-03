<?php
/**
 * One-click store setup: WooCommerce settings, pages, delivery zones, cash payment and the
 * full menu from data/menu.json. Safe to run again: products are matched by SKU and updated.
 *
 * Run it from Design → Linus Einrichtung, or with WP-CLI: `wp linus setup`.
 */

defined( 'ABSPATH' ) || exit;

function linus_run_setup() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return new WP_Error( 'no_woo', 'WooCommerce ist nicht aktiv.' );
	}

	$log   = array();
	$log[] = linus_setup_settings();
	$log[] = linus_setup_pages();
	$log[] = linus_setup_shipping();
	$log[] = linus_setup_payments();
	$log[] = linus_setup_emails();
	$log[] = linus_import_menu();

	flush_rewrite_rules();
	update_option( 'linus_setup_done', time() );

	return $log;
}

function linus_setup_settings() {
	$b = linus_business();

	$options = array(
		'woocommerce_store_address'                  => $b['street'],
		'woocommerce_store_city'                     => $b['city'],
		'woocommerce_store_postcode'                 => $b['zip'],
		'woocommerce_default_country'                => 'DE',
		'woocommerce_allowed_countries'              => 'specific',
		'woocommerce_specific_allowed_countries'     => array( 'DE' ),
		'woocommerce_ship_to_countries'              => '',
		'woocommerce_ship_to_destination'            => 'billing_only',
		'woocommerce_currency'                       => 'EUR',
		'woocommerce_currency_pos'                   => 'right_space',
		'woocommerce_price_thousand_sep'             => '.',
		'woocommerce_price_decimal_sep'              => ',',
		'woocommerce_price_num_decimals'             => 2,
		'woocommerce_prices_include_tax'             => 'yes',
		'woocommerce_calc_taxes'                     => 'no',
		'woocommerce_enable_coupons'                 => 'no',
		'woocommerce_enable_guest_checkout'          => 'yes',
		'woocommerce_checkout_phone_field'           => 'required',
		'woocommerce_checkout_company_field'         => 'hidden',
		'woocommerce_checkout_address_2_field'       => 'hidden',
		'woocommerce_enable_checkout_login_reminder' => 'yes',
		'woocommerce_enable_signup_and_login_from_checkout' => 'yes',
		'woocommerce_enable_myaccount_registration'  => 'yes',
		'woocommerce_registration_generate_username' => 'yes',
		'woocommerce_registration_generate_password' => 'no',
		'woocommerce_enable_reviews'                 => 'no',
		'woocommerce_cart_redirect_after_add'        => 'no',
		'woocommerce_enable_ajax_add_to_cart'        => 'yes',
		'woocommerce_coming_soon'                    => 'no',
		'woocommerce_store_pages_only'               => 'no',
		'woocommerce_onboarding_profile'             => array( 'skipped' => true ),
		'woocommerce_task_list_hidden'               => 'yes',
		'timezone_string'                            => 'Europe/Berlin',
		'date_format'                                => 'j. F Y',
		'time_format'                                => 'H:i',
		'start_of_week'                              => 1,
		'blogname'                                   => $b['name'] . ' Leipzig',
		'blogdescription'                            => 'Pizza, Pasta & Curry online bestellen',
		'permalink_structure'                        => '/%postname%/',
	);

	foreach ( $options as $key => $value ) {
		update_option( $key, $value );
	}

	return 'Shop-Einstellungen gesetzt (EUR, Deutschland, Gast-Bestellung).';
}

function linus_setup_pages() {
	$pages = array(
		'kasse'       => array( 'Kasse', '[woocommerce_checkout]', 'woocommerce_checkout_page_id' ),
		'warenkorb'   => array( 'Warenkorb', '[woocommerce_cart]', 'woocommerce_cart_page_id' ),
		'mein-konto'  => array( 'Mein Konto', '[woocommerce_my_account]', 'woocommerce_myaccount_page_id' ),
		'bestellungen' => array( 'Meine Bestellungen', '<!-- Inhalt kommt aus dem Theme (page-bestellungen.php). -->', '' ),
		'impressum'   => array( 'Impressum', linus_placeholder_legal( 'Impressum' ), '' ),
		'datenschutz' => array( 'Datenschutz', linus_placeholder_legal( 'Datenschutzerklärung' ), 'wp_page_for_privacy_policy' ),
		'agb'         => array( 'AGB', linus_placeholder_legal( 'Allgemeine Geschäftsbedingungen' ), 'woocommerce_terms_page_id' ),
	);

	foreach ( $pages as $slug => list( $title, $content, $option ) ) {
		$existing = $option ? (int) get_option( $option ) : 0;
		$page     = $existing ? get_post( $existing ) : get_page_by_path( $slug );

		$data = array(
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => $content,
		);

		if ( $page && 'trash' !== $page->post_status ) {
			$data['ID'] = $page->ID;
			// Keep legal texts the client may already have written; always reset shop pages to the
			// classic shortcodes the theme styles (WooCommerce creates block-based pages by default).
			if ( ! str_starts_with( $content, '[woocommerce' ) && trim( $page->post_content ) ) {
				unset( $data['post_content'] );
			}
			$id = wp_update_post( $data );
		} else {
			$id = wp_insert_post( $data );
		}

		if ( $option && $id ) {
			update_option( $option, $id );
		}
	}

	return 'Seiten angelegt: Kasse, Warenkorb, Mein Konto, Meine Bestellungen, Impressum, Datenschutz, AGB.';
}

function linus_placeholder_legal( $title ) {
	return '<!-- wp:paragraph --><p><strong>' . esc_html( $title ) . ':</strong> Bitte vor dem Livegang den rechtlich geprüften Text eintragen.</p><!-- /wp:paragraph -->';
}

function linus_setup_shipping() {
	// Delivery by distance + pickup (inc/delivery.php). Outside Germany: pickup only.
	$log  = linus_setup_distance_zone();
	$rest = new WC_Shipping_Zone( 0 );
	$has  = false;
	foreach ( $rest->get_shipping_methods() as $method ) {
		if ( 'local_pickup' === $method->id ) {
			$has = true;
		}
	}
	if ( ! $has ) {
		$id = $rest->add_shipping_method( 'local_pickup' );
		update_option( 'woocommerce_local_pickup_' . $id . '_settings', array( 'title' => 'Abholung im Laden', 'tax_status' => 'none', 'cost' => '' ) );
	}
	WC_Cache_Helper::get_transient_version( 'shipping', true );
	return $log . ' Abholung überall.';
}

function linus_setup_payments() {
	update_option(
		'woocommerce_cod_settings',
		array(
			'enabled'            => 'yes',
			'title'              => 'Barzahlung',
			'description'        => 'Du bezahlst bar bei Lieferung oder Abholung.',
			'instructions'       => 'Bitte halte den Betrag passend bereit. Danke für deine Bestellung!',
			'enable_for_methods' => array(),
			'enable_for_virtual' => 'yes',
		)
	);

	foreach ( array( 'bacs', 'cheque' ) as $gateway ) {
		$settings            = (array) get_option( 'woocommerce_' . $gateway . '_settings', array() );
		$settings['enabled'] = 'no';
		update_option( 'woocommerce_' . $gateway . '_settings', $settings );
	}

	return 'Barzahlung aktiviert. Stripe kann später als Plugin ergänzt werden.';
}

function linus_import_menu() {
	$file = LINUS_DIR . '/data/menu.json';
	$menu = json_decode( (string) file_get_contents( $file ), true );

	if ( empty( $menu['categories'] ) ) {
		return 'Speisekarte nicht gefunden: ' . $file;
	}

	$created = 0;
	$seen    = array();
	$updated = 0;
	$order   = 0;

	foreach ( $menu['categories'] as $cat_index => $cat ) {
		$term = term_exists( $cat['slug'], 'product_cat' );
		if ( ! $term ) {
			$term = wp_insert_term( $cat['name'], 'product_cat', array( 'slug' => $cat['slug'], 'description' => $cat['intro'] ) );
		} else {
			wp_update_term( (int) $term['term_id'], 'product_cat', array( 'name' => $cat['name'], 'description' => $cat['intro'] ) );
		}
		if ( is_wp_error( $term ) ) {
			continue;
		}
		$term_id = (int) $term['term_id'];
		update_term_meta( $term_id, 'order', $cat_index + 1 );

		foreach ( $cat['items'] as $item ) {
			$id      = wc_get_product_id_by_sku( $item['sku'] );
			$product = $id ? wc_get_product( $id ) : new WC_Product_Simple();
			$id ? $updated++ : $created++;

			$product->set_name( $item['name'] );
			$product->set_sku( $item['sku'] );
			$product->set_regular_price( $item['price'] );
			$product->set_short_description( $item['description'] );
			$product->set_category_ids( array( $term_id ) );
			$product->set_featured( ! empty( $item['featured'] ) );
			$product->set_menu_order( ++$order );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$product->set_tax_status( 'none' );
			$product->set_sold_individually( false );
			$product->set_reviews_allowed( false );
			$product_id = $product->save();

			wp_set_object_terms( $product_id, $item['tags'], 'product_tag' );

			// Sizes, extras, Beilage … (see inc/options.php).
			if ( ! empty( $item['options'] ) ) {
				update_post_meta( $product_id, '_linus_options', wp_slash( wp_json_encode( $item['options'], JSON_UNESCAPED_UNICODE ) ) );
			} else {
				delete_post_meta( $product_id, '_linus_options' );
			}
			$seen[] = $item['sku'];
		}
	}

	// Dishes that are no longer on the menu: unpublish (kept as drafts, so old orders stay intact).
	$retired = 0;
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'return' => 'objects' ) ) as $old ) {
		if ( str_starts_with( (string) $old->get_sku(), 'LP-' ) && ! in_array( $old->get_sku(), $seen, true ) ) {
			$old->set_status( 'draft' );
			$old->save();
			$retired++;
		}
	}

	// Category counts drive which sections show on the menu; make sure they are current.
	if ( function_exists( 'wc_recount_all_terms' ) ) {
		wc_recount_all_terms();
	}

	return sprintf( 'Speisekarte importiert: %d neu, %d aktualisiert, %d nicht mehr auf der Karte (als Entwurf).', $created, $updated, $retired );
}

/* -------------------------------------------------------------------------
 * Admin screen + first-run notice.
 * ---------------------------------------------------------------------- */
add_action(
	'admin_menu',
	function () {
		add_theme_page( linus_at( 'Linus Einrichtung', 'Linus setup' ), linus_at( 'Linus Einrichtung', 'Linus setup' ), 'manage_options', 'linus-setup', 'linus_setup_screen' );
	}
);

function linus_setup_screen() {
	$log = null;
	if ( isset( $_POST['linus_setup'] ) && check_admin_referer( 'linus_setup' ) && current_user_can( 'manage_options' ) ) {
		$log = linus_run_setup();
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( linus_at( 'Linus Einrichtung', 'Linus setup' ) ); ?></h1>
		<p><?php echo esc_html( linus_at( 'Richtet WooCommerce für den Lieferservice ein und importiert die komplette Speisekarte (data/menu.json). Kann jederzeit erneut ausgeführt werden; Preise und Beschreibungen werden dabei aus der Datei übernommen.', 'Sets up WooCommerce for the delivery service and imports the full menu (data/menu.json). Safe to run again; prices and descriptions are taken from the file.' ) ); ?></p>
		<?php if ( is_wp_error( $log ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $log->get_error_message() ); ?></p></div>
		<?php elseif ( $log ) : ?>
			<div class="notice notice-success"><ul><?php foreach ( $log as $line ) : ?><li><?php echo esc_html( $line ); ?></li><?php endforeach; ?></ul></div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'linus_setup' ); ?>
			<p><button class="button button-primary" name="linus_setup" value="1"><?php echo esc_html( linus_at( 'Einrichtung starten', 'Run setup' ) ); ?></button></p>
		</form>
	</div>
	<?php
}

add_action(
	'admin_notices',
	function () {
		if ( get_option( 'linus_setup_done' ) || ! current_user_can( 'manage_options' ) || ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>Linus Pizza:</strong> ' . esc_html( linus_at( 'Shop noch nicht eingerichtet.', 'Shop not set up yet.' ) ) . ' <a href="%s">' . esc_html( linus_at( 'Jetzt Speisekarte importieren', 'Import the menu now' ) ) . '</a></p></div>',
			esc_url( admin_url( 'themes.php?page=linus-setup' ) )
		);
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'linus setup',
		function () {
			$log = linus_run_setup();
			if ( is_wp_error( $log ) ) {
				WP_CLI::error( $log->get_error_message() );
			}
			foreach ( $log as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( 'Fertig.' );
		}
	);
}
