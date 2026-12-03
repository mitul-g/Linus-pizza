<?php
/**
 * Menu (Speisekarte) data helpers built on WooCommerce products.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product categories in menu order (set by the importer via term meta `order`).
 *
 * @return WP_Term[]
 */
function linus_menu_categories() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'meta_key'   => 'order',
			'orderby'    => 'meta_value_num',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) || ! $terms ) {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) );
	}

	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * @return WC_Product[]
 */
function linus_menu_products( $category_slug ) {
	return wc_get_products(
		array(
			'status'   => 'publish',
			'limit'    => -1,
			'category' => array( $category_slug ),
			'orderby'  => 'menu_order',
			'order'    => 'ASC',
		)
	);
}

/**
 * @return WC_Product[]
 */
function linus_featured_products( $limit = 8 ) {
	return wc_get_products(
		array(
			'status'   => 'publish',
			'limit'    => $limit,
			'featured' => true,
			'orderby'  => 'menu_order',
			'order'    => 'ASC',
		)
	);
}

function linus_product_tags( $product ) {
	$tags = wp_get_post_terms( $product->get_id(), 'product_tag', array( 'fields' => 'slugs' ) );
	return is_wp_error( $tags ) ? array() : $tags;
}

/**
 * Renders one menu card. $variant: 'feature' (big photo card) or 'row' (compact list row).
 */
function linus_render_product( $product, $variant = 'row', $index = null ) {
	get_template_part(
		'template-parts/product',
		$variant,
		array(
			'product' => $product,
			'tags'    => linus_product_tags( $product ),
			'index'   => $index,
		)
	);
}

function linus_tag_badges( $tags ) {
	$out = '';
	if ( in_array( 'scharf', $tags, true ) ) {
		$out .= '<span class="badge badge--hot">' . linus_icon( 'flame', 14 ) . esc_html( linus_t( 'Scharf' ) ) . '</span>';
	}
	if ( in_array( 'vegetarisch', $tags, true ) ) {
		$out .= '<span class="badge badge--veg">' . linus_icon( 'sprout', 14 ) . esc_html( linus_t( 'Vegetarisch' ) ) . '</span>';
	}
	return $out;
}
