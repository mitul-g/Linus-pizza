<?php
/**
 * Add-to-cart button. Works without JavaScript (posts to WooCommerce's add-to-cart handler);
 * app.js upgrades it to an in-place Store API call with the cart drawer.
 *
 * @var array $args { product: WC_Product, label?: string, compact?: bool }
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
$compact = ! empty( $args['compact'] );
$label   = sprintf( linus_t( '%s in den Warenkorb legen' ), $product->get_name() );
?>
<form class="add-form" method="post" action="<?php echo esc_url( home_url( '/#menu' ) ); ?>">
	<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>"
		class="btn btn--primary add-btn<?php echo $compact ? ' add-btn--icon' : ''; ?>"
		data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
		<?php $picker = function_exists( 'linus_picker_data' ) ? linus_picker_data( $product ) : null; ?>
		<?php if ( $picker ) : ?>data-picker="<?php echo esc_attr( wp_json_encode( $picker ) ); ?>" aria-haspopup="dialog"<?php endif; ?>
		aria-label="<?php echo esc_attr( $label ); ?>">
		<span class="add-btn__icon" aria-hidden="true"><?php echo linus_icon( 'plus', 18 ); // phpcs:ignore ?></span>
		<span class="add-btn__done" aria-hidden="true"><?php echo linus_icon( 'check', 18 ); // phpcs:ignore ?></span>
		<?php if ( ! $compact ) : ?>
			<span class="add-btn__label"><?php echo esc_html( $args['label'] ?? linus_t( 'Hinzufügen' ) ); ?></span>
		<?php endif; ?>
	</button>
</form>
