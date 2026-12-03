<?php
/**
 * Compact menu row used in the full Speisekarte.
 *
 * @var array $args { product: WC_Product, tags: string[] }
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
$tags    = $args['tags'];
$desc    = $product->get_short_description();
?>
<article class="mrow" data-name="<?php echo esc_attr( mb_strtolower( $product->get_name() . ' ' . wp_strip_all_tags( $desc ) ) ); ?>" data-tags="<?php echo esc_attr( implode( ' ', $tags ) ); ?>">
	<img class="mrow__img" src="<?php echo esc_url( linus_product_photo_url( $product, 240 ) ); ?>" alt="" width="96" height="96" loading="lazy" decoding="async">
	<div class="mrow__body">
		<h3 class="mrow__title"><?php echo esc_html( $product->get_name() ); ?> <?php echo linus_tag_badges( $tags ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h3>
		<?php if ( $desc ) : ?>
			<p class="mrow__desc"><?php echo esc_html( wp_strip_all_tags( $desc ) ); ?></p>
		<?php endif; ?>
		<?php $sizes = function_exists( 'linus_size_summary' ) ? linus_size_summary( $product ) : ''; ?>
		<?php if ( $sizes ) : ?>
			<p class="mrow__sizes"><?php echo esc_html( $sizes ); ?></p>
		<?php endif; ?>
	</div>
	<div class="mrow__side">
		<span class="price"><?php echo esc_html( function_exists( 'linus_price_label' ) ? linus_price_label( $product ) : linus_price( $product->get_price() ) ); ?></span>
		<?php get_template_part( 'template-parts/add-button', null, array( 'product' => $product, 'compact' => true ) ); ?>
	</div>
</article>
