<?php
/**
 * Wrapper for WooCommerce archive / single product templates.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="section page woo-page">
	<div class="container">
		<?php woocommerce_content(); ?>
	</div>
</section>
<?php
get_footer();
