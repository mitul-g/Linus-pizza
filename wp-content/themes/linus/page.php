<?php
/**
 * Default page template (Impressum, Datenschutz, AGB …).
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="section page">
	<div class="container<?php echo function_exists( 'is_checkout' ) && ( is_checkout() || is_account_page() ) ? '' : ' container--narrow'; ?>">
		<?php if ( have_posts() ) : ?>
			<?php while ( have_posts() ) : the_post(); ?>
				<article <?php post_class( 'entry' ); ?>>
					<h1 class="page__title"><?php the_title(); ?></h1>
					<div class="entry__content"><?php the_content(); ?></div>
				</article>
			<?php endwhile; ?>
		<?php else : ?>
			<h1 class="page__title"><?php linus_e( 'Nichts gefunden' ); ?></h1>
			<p><a class="btn btn--primary" href="<?php echo esc_url( home_url( '/#menu' ) ); ?>"><?php linus_e( 'Zur Speisekarte' ); ?></a></p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
