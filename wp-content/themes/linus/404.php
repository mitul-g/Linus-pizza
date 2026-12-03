<?php
/**
 * 404 page.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="section page page--center">
	<div class="container container--narrow">
		<p class="script"><?php linus_e( 'Ups!' ); ?></p>
		<h1 class="page__title"><?php linus_e( 'Diese Seite ist schon aufgegessen.' ); ?></h1>
		<p><?php linus_e( 'Die Speisekarte ist aber noch da.' ); ?></p>
		<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/#menu' ) ); ?>"><?php linus_e( 'Zur Speisekarte' ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
	</div>
</section>
<?php
get_footer();
