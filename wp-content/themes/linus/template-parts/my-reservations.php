<?php
/**
 * "Meine Reservierungen" list on the orders page.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'linus_visible_reservations' ) ) {
	return;
}
$ids = linus_visible_reservations();
?>
<section class="my-res" aria-labelledby="my-res-title">
	<div class="my-res__head">
		<h2 id="my-res-title"><?php linus_e( 'Meine Reservierungen' ); ?></h2>
		<a class="link-arrow" href="<?php echo esc_url( home_url( '/#reserve' ) ); ?>"><?php linus_e( 'Tisch reservieren' ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
	</div>
	<?php if ( ! $ids ) : ?>
		<p class="muted-text"><?php linus_e( 'Noch keine Reservierungen.' ); ?></p>
	<?php else : ?>
		<ul class="res-list">
			<?php
			foreach ( $ids as $id ) :
				$status = linus_reservation_status( $id );
				$date   = get_post_meta( $id, '_res_date', true );
				$time   = get_post_meta( $id, '_res_time', true );
				$guests = (int) get_post_meta( $id, '_res_guests', true );
				$past   = $date < linus_now()->format( 'Y-m-d' );
				?>
				<li class="res-card<?php echo $past ? ' is-past' : ''; ?>">
					<span class="res-card__date">
						<strong><?php echo esc_html( wp_date( 'j', strtotime( $date . ' 12:00:00' ) ) ); ?></strong>
						<span><?php echo esc_html( wp_date( 'M', strtotime( $date . ' 12:00:00' ) ) ); ?></span>
					</span>
					<span class="res-card__body">
						<strong><?php echo esc_html( linus_format_date( $date ) ); ?> · <?php echo esc_html( linus_time_label( $time ) ); ?></strong>
						<span><?php echo esc_html( sprintf( linus_t( '%s Personen' ), $guests ) ); ?></span>
					</span>
					<span class="order-status order-status--<?php echo esc_attr( $status['tone'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
