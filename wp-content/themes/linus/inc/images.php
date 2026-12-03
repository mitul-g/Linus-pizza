<?php
/**
 * Placeholder photography (Unsplash, free licence) until the restaurant supplies its own photos.
 *
 * To use real photos: set a product image in WooCommerce. The theme always prefers the
 * product's own image and only falls back to these URLs when none is set.
 */

defined( 'ABSPATH' ) || exit;

function linus_unsplash( $id, $w = 800, $h = 0 ) {
	$url = 'https://images.unsplash.com/photo-' . $id . '?auto=format&fit=crop&q=70&w=' . (int) $w;
	if ( $h ) {
		$url .= '&h=' . (int) $h;
	}
	return $url;
}

function linus_photos() {
	return apply_filters(
		'linus_photos',
		array(
			'hero'       => '1542834369-f10ebf06d3e0',
			'hero_cutout' => '1769458313988-2cd932ab2777', // pizza slice with cheese pull (centre pill stack)
			'hero_guest' => '1691158440000-215d7326a258', // guest eating pizza (side card)
			'restaurant' => '1517248135467-4c7edcad34c4',
			'oven'       => '1579751626657-72bc17010498',
			'promo'      => '1593560708920-61dd98c46a4e',
			'pizza'      => array(
				'1574071318508-1cdbab80d002',
				'1585238342024-78d387f4a707',
				'1593560708920-61dd98c46a4e',
				'1513104890138-7c749659a591',
				'1565299624946-b28f40a0ae38',
				'1594007654729-407eedc4be65',
				'1590947132387-155cc02f3212',
				'1604382354936-07c5d9983bd3',
			),
			'categories' => array(
				'pizza'               => '1574071318508-1cdbab80d002',
				'calzone'             => '1536964549204-cce9eab227bd',
				'nudeln'              => '1621996346565-e3dbc646d9a9',
				'gnocchi'             => '1621996346565-e3dbc646d9a9',
				'ueberbackenes'       => '1574894709920-11b28e7367e3',
				'auflaeufe'           => '1574894709920-11b28e7367e3',
				'salate'              => '1540420773420-3366772f4999',
				'fisch'               => '1579208030886-b937da0925dc',
				'schnitzel'           => '1599921841143-819065a55cc6',
				'fleisch'             => '1599921841143-819065a55cc6',
				'griechisch'          => '1529006557810-274b9b2fc783',
				'indisch'             => '1626082927389-6cd097cdc6ec',
				'indisch-vegetarisch' => '1565557623262-b51c2513a641',
				'american'            => '1568901346375-23c9450c58cd',
				'fladenbrot'          => '1529006557810-274b9b2fc783',
				'pizzabroetchen'      => '1513104890138-7c749659a591',
				'omelette'            => '1525351484163-7529414344d8',
				'kinderbox'           => '1562967914-608f82629710',
				'desserts'            => '1570197788417-0e82375c9371',
				'getraenke'           => '1554866585-cd94860890b7',
				'alkohol'             => '1608270586620-248524c67de9',
			),
			// Individual dishes that deserve a different photo from their category.
			'items'      => array(
				'Chicken Curry'  => '1588166524941-3bf61a9c41db',
				'Maghani Murgh'  => '1585937421612-70a008356fbe',
				'Murgh Palak'    => '1565557623262-b51c2513a641',
			),
		)
	);
}

/**
 * Photo URL for a product: own image > item override > pizza rotation > category photo.
 */
function linus_product_photo_url( $product, $w = 600, $index = null ) {
	if ( ! $product ) {
		return linus_unsplash( linus_photos()['categories']['pizza'], $w, (int) round( $w * 0.75 ) );
	}

	$image_id = $product->get_image_id();
	if ( $image_id ) {
		$src = wp_get_attachment_image_url( $image_id, $w > 500 ? 'large' : 'medium_large' );
		if ( $src ) {
			return $src;
		}
	}

	$photos = linus_photos();
	$name   = $product->get_name();
	$h      = (int) round( $w * 0.75 );

	if ( isset( $photos['items'][ $name ] ) ) {
		return linus_unsplash( $photos['items'][ $name ], $w, $h );
	}

	$slug = linus_product_category_slug( $product );

	if ( 'pizza' === $slug ) {
		$pool = $photos['pizza'];
		// Featured cards pass their position so neighbours never share a photo.
		$slot = null === $index ? $product->get_menu_order() : (int) $index;
		return linus_unsplash( $pool[ $slot % count( $pool ) ], $w, $h );
	}

	$id = $photos['categories'][ $slug ] ?? $photos['categories']['pizza'];
	return linus_unsplash( $id, $w, $h );
}

function linus_product_category_slug( $product ) {
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		return $terms[0]->slug;
	}
	return 'pizza';
}

function linus_category_photo_url( $slug, $w = 400 ) {
	$cats = linus_photos()['categories'];
	return linus_unsplash( $cats[ $slug ] ?? $cats['pizza'], $w, $w );
}
