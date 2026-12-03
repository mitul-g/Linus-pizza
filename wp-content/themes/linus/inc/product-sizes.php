<?php
/**
 * "Größen & Preise" box on the WooCommerce product screen.
 *
 * Dish sizes (Pizza 26 cm / 30 cm / Party-Blech, Salat klein / groß, Getränke 0,33 l / 1,0 l …)
 * live in the product meta _linus_options (see inc/options.php). This box lets the restaurant
 * rename, re-price, add and remove sizes without touching code. The first size is the
 * "ab …" price on the menu, so the normal WooCommerce price is kept in sync with it.
 *
 * Pizza extras are priced per size key (26 / 30 / party); a new size without one of those keys
 * uses the first extras price.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/** Admin text in the user's admin language (falls back to German). */
function linus_sizes_t( $de, $en ) {
	return function_exists( 'linus_at' ) ? linus_at( $de, $en ) : $de;
}

add_action(
	'add_meta_boxes_product',
	function () {
		add_meta_box( 'linus-sizes', linus_sizes_t( 'Größen & Preise', 'Sizes & prices' ), 'linus_sizes_box', 'product', 'normal', 'high' );
	}
);

function linus_sizes_box( $post ) {
	$json    = get_post_meta( $post->ID, '_linus_options', true );
	$options = $json ? json_decode( $json, true ) : array();
	$size    = null;
	foreach ( (array) $options as $o ) {
		if ( ( $o['type'] ?? '' ) === 'size' ) {
			$size = $o;
		}
	}
	$rows   = $size ? $size['choices'] : array();
	$rows[] = array( 'key' => '', 'label' => '', 'price' => '' );
	$rows[] = array( 'key' => '', 'label' => '', 'price' => '' );
	$fmt    = fn( $p ) => '' === $p ? '' : number_format( (float) $p, 2, ',', '' );

	wp_nonce_field( 'linus_sizes', 'linus_sizes_nonce' );
	?>
	<p style="margin-top:0">
		<?php
		echo esc_html(
			linus_sizes_t(
				'Jede Zeile ist eine Größe, die der Kunde beim Bestellen wählt. Die erste Zeile ist der „ab“-Preis auf der Speisekarte. Zum Entfernen „Löschen“ anhaken. Neue Größe: in eine leere Zeile schreiben. Ohne Größen gilt der normale Preis oben.',
				'Each row is a size the customer picks when ordering. The first row is the "from" price on the menu. Tick "Delete" to remove a size. New size: fill in an empty row. Without sizes the regular price above is used.'
			)
		);
		?>
	</p>
	<table class="widefat striped" style="max-width:560px">
		<thead>
			<tr>
				<th><?php echo esc_html( linus_sizes_t( 'Größe (Name)', 'Size (name)' ) ); ?></th>
				<th><?php echo esc_html( linus_sizes_t( 'Preis in €', 'Price in €' ) ); ?></th>
				<th><?php echo esc_html( linus_sizes_t( 'Löschen', 'Delete' ) ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $rows as $i => $r ) : ?>
			<tr>
				<td>
					<input type="hidden" name="linus_sizes[<?php echo (int) $i; ?>][key]" value="<?php echo esc_attr( $r['key'] ); ?>">
					<input type="text" name="linus_sizes[<?php echo (int) $i; ?>][label]" value="<?php echo esc_attr( $r['label'] ); ?>" placeholder="<?php echo esc_attr( linus_sizes_t( 'z. B. 30 cm', 'e.g. 30 cm' ) ); ?>" style="width:100%">
				</td>
				<td><input type="text" inputmode="decimal" name="linus_sizes[<?php echo (int) $i; ?>][price]" value="<?php echo esc_attr( $fmt( $r['price'] ) ); ?>" placeholder="12,90" style="width:100px"></td>
				<td><?php if ( '' !== $r['key'] ) : ?><input type="checkbox" name="linus_sizes[<?php echo (int) $i; ?>][delete]" value="1"><?php endif; ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description"><?php echo esc_html( linus_sizes_t( 'Nach dem Speichern erscheinen hier wieder zwei leere Zeilen für weitere Größen.', 'After saving, two empty rows appear again for more sizes.' ) ); ?></p>
	<?php
}

/** Runs after WooCommerce has saved its own fields, so the regular price can follow the first size. */
add_action(
	'woocommerce_process_product_meta',
	function ( $post_id ) {
		if ( ! isset( $_POST['linus_sizes_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['linus_sizes_nonce'] ), 'linus_sizes' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}

		$json    = get_post_meta( $post_id, '_linus_options', true );
		$options = $json ? json_decode( $json, true ) : array();
		$options = is_array( $options ) ? $options : array();

		$choices = array();
		$used    = array();
		foreach ( (array) wp_unslash( $_POST['linus_sizes'] ?? array() ) as $row ) {
			$label = trim( sanitize_text_field( (string) ( $row['label'] ?? '' ) ) );
			$price = str_replace( array( '€', ' ' ), '', (string) ( $row['price'] ?? '' ) );
			$price = str_replace( ',', '.', $price );
			if ( ! empty( $row['delete'] ) || '' === $label || ! is_numeric( $price ) ) {
				continue;
			}
			$key = sanitize_key( (string) ( $row['key'] ?? '' ) );
			if ( '' === $key ) {
				$key = sanitize_title( $label ) ?: 'size';
			}
			$base = $key;
			for ( $n = 2; in_array( $key, $used, true ); $n++ ) {
				$key = $base . '-' . $n;
			}
			$used[]    = $key;
			$choices[] = array( 'key' => $key, 'label' => $label, 'price' => number_format( (float) $price, 2, '.', '' ) );
		}

		$found = false;
		foreach ( $options as $i => $o ) {
			if ( ( $o['type'] ?? '' ) === 'size' ) {
				$found = true;
				if ( $choices ) {
					$options[ $i ]['choices'] = $choices;
				} else {
					unset( $options[ $i ] );
				}
			}
		}
		if ( ! $found && $choices ) {
			array_unshift( $options, array( 'type' => 'size', 'key' => 'size', 'label' => 'Größe', 'choices' => $choices ) );
		}
		$options = array_values( $options );

		if ( $options ) {
			update_post_meta( $post_id, '_linus_options', wp_slash( wp_json_encode( $options, JSON_UNESCAPED_UNICODE ) ) );
		} else {
			delete_post_meta( $post_id, '_linus_options' );
		}

		// The first size is the "ab …" price; keep WooCommerce's own price the same.
		if ( $choices ) {
			$product = wc_get_product( $post_id );
			if ( $product && (float) $product->get_regular_price() !== (float) $choices[0]['price'] ) {
				$product->set_regular_price( $choices[0]['price'] );
				$product->set_sale_price( '' );
				$product->save();
			}
		}

		// The menu page lists every dish, so refresh the LiteSpeed cache.
		do_action( 'litespeed_purge_all' );
	},
	50
);
