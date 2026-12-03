<?php
/**
 * Large photo card used for "Unsere Lieblinge".
 *
 * @var array $args { product: WC_Product, tags: string[] }
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
$tags    = $args['tags'];
?>
<article class="pcard" data-reveal>
	<div class="pcard__media">
		<img src="<?php echo esc_url( linus_product_photo_url( $product, 640, $args['index'] ?? null ) ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" width="640" height="480" loading="lazy" decoding="async">
		<?php if ( $tags ) : ?>
			<div class="pcard__badges"><?php echo linus_tag_badges( $tags ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php endif; ?>
	</div>
	<div class="pcard__body">
		<h3 class="pcard__title"><?php echo esc_html( $product->get_name() ); ?></h3>
		<p class="pcard__desc"><?php echo esc_html( $product->get_short_description() ?: linus_t( 'Mit Tomatensauce, Käse, Oregano und Basilikum.' ) ); ?></p>
		<div class="pcard__foot">
			<span class="price"><?php echo esc_html( function_exists( 'linus_price_label' ) ? linus_price_label( $product ) : linus_price( $product->get_price() ) ); ?></span>
			<?php get_template_part( 'template-parts/add-button', null, array( 'product' => $product, 'label' => linus_t( 'In den Warenkorb' ) ) ); ?>
		</div>
	</div>
</article>
