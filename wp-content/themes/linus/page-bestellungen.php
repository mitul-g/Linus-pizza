<?php
/**
 * "Meine Bestellungen" — order history (page slug: bestellungen).
 */

defined( 'ABSPATH' ) || exit;

get_header();

$orders    = function_exists( 'linus_visible_orders' ) ? linus_visible_orders() : array();
$logged_in = is_user_logged_in();
?>
<section class="section page orders-page">
	<div class="container container--narrow">
		<p class="eyebrow"><?php echo esc_html( linus_t( 'Bestellungen' ) ); ?></p>
		<h1 class="page__title"><?php echo esc_html( linus_t( 'Meine Bestellungen' ) ); ?></h1>
		<p class="section__lead">
			<?php echo esc_html( linus_t( $logged_in ? 'Hier siehst du alle Bestellungen deines Kundenkontos.' : 'Hier siehst du alle Bestellungen, die du auf diesem Gerät aufgegeben hast.' ) ); ?>
		</p>

		<?php if ( ! $orders ) : ?>
			<div class="orders-empty" data-reveal>
				<?php echo linus_icon( 'receipt', 44 ); // phpcs:ignore ?>
				<h2><?php echo esc_html( linus_t( 'Noch keine Bestellungen.' ) ); ?></h2>
				<p><?php echo esc_html( linus_t( 'Sobald du bestellst, erscheint deine Bestellung hier.' ) ); ?></p>
				<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/#menu' ) ); ?>"><?php echo esc_html( linus_t( 'Zur Speisekarte' ) ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
			</div>
		<?php else : ?>
			<ol class="orders" data-stagger>
				<?php
				foreach ( $orders as $order ) :
					$status = linus_order_status( $order );
					$items  = $order->get_items();
					$date   = $order->get_date_created();
					$wish   = linus_wish_time_label( $order );
					?>
					<li class="order-card" data-stagger-item>
						<header class="order-card__head">
							<div>
								<h2 class="order-card__title"><?php echo esc_html( linus_t( 'Bestellung' ) ); ?> #<?php echo esc_html( $order->get_order_number() ); ?></h2>
								<p class="order-card__meta">
									<?php echo esc_html( $date ? wp_date( linus_is_en() ? 'j M Y, H:i' : 'j. M Y, H:i', $date->getTimestamp() ) : '' ); ?>
									· <?php echo esc_html( linus_t( linus_order_is_pickup( $order ) ? 'Abholung' : 'Lieferung' ) ); ?>
									<?php if ( $wish ) : ?>
										· <?php echo esc_html( $wish ); ?>
									<?php endif; ?>
								</p>
							</div>
							<span class="order-status order-status--<?php echo esc_attr( $status['tone'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span>
						</header>

						<ul class="order-card__items">
							<?php foreach ( $items as $item ) : ?>
								<li><span class="qty-badge"><?php echo (int) $item->get_quantity(); ?>×</span><?php echo esc_html( $item->get_name() ); ?></li>
							<?php endforeach; ?>
						</ul>

						<?php
						$pay_title = function_exists( 'linus_shop_text' ) ? linus_shop_text( $order->get_payment_method_title() ) : $order->get_payment_method_title();
						$paid_at   = $order->get_date_paid();
						$txn       = $order->get_transaction_id();
						$online    = 'cod' !== $order->get_payment_method();
						?>
						<p class="order-card__pay">
							<?php echo linus_icon( 'lock', 16 ); // phpcs:ignore ?>
							<span>
								<?php if ( $online && $paid_at ) : ?>
									<?php echo esc_html( sprintf( linus_t( 'Bezahlt am %1$s mit %2$s' ), wp_date( linus_is_en() ? 'j M Y, H:i' : 'j. M Y, H:i', $paid_at->getTimestamp() ), $pay_title ) ); ?>
									<?php if ( $txn ) : ?><br><small><?php echo esc_html( linus_t( 'Transaktions-ID' ) . ': ' . $txn ); ?></small><?php endif; ?>
								<?php elseif ( $online ) : ?>
									<?php echo esc_html( sprintf( linus_t( '%s · Zahlung ausstehend' ), $pay_title ) ); ?>
								<?php else : ?>
									<?php echo esc_html( sprintf( linus_t( '%s · zahlbar bei Lieferung oder Abholung' ), $pay_title ) ); ?>
								<?php endif; ?>
							</span>
						</p>
						<footer class="order-card__foot">
							<span class="order-card__total"><?php echo esc_html( linus_t( 'Gesamt' ) ); ?> <strong><?php echo esc_html( linus_price( $order->get_total() ) ); ?></strong></span>
							<span class="order-card__actions">
								<a class="btn btn--ghost" href="<?php echo esc_url( $order->get_checkout_order_received_url() ); ?>"><?php echo esc_html( linus_t( 'Details ansehen' ) ); ?></a>
								<?php if ( $logged_in && function_exists( 'linus_doc_url' ) && (int) $order->get_customer_id() === get_current_user_id() ) : ?>
									<a class="btn btn--ghost" target="_blank" href="<?php echo esc_url( linus_doc_url( $order, 'invoice' ) ); ?>"><?php echo linus_icon( 'receipt', 16 ); // phpcs:ignore ?> <?php echo esc_html( linus_t( 'Rechnung' ) ); ?></a>
								<?php endif; ?>
								<a class="btn btn--primary" href="<?php echo esc_url( linus_reorder_url( $order ) ); ?>"><?php echo esc_html( linus_t( 'Nochmal bestellen' ) ); ?></a>
							</span>
						</footer>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/my-reservations' ); ?>

		<?php if ( ! $logged_in ) : ?>
			<aside class="orders-account">
				<?php echo linus_icon( 'users', 22 ); // phpcs:ignore ?>
				<p><?php echo esc_html( linus_t( 'Diese Bestellungen sind nur auf diesem Gerät gespeichert.' ) ); ?> <?php echo esc_html( linus_t( 'Mit Kundenkonto siehst du deine Bestellungen auf jedem Gerät.' ) ); ?></p>
				<a class="btn btn--ghost" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php echo esc_html( linus_t( 'Anmelden oder Konto erstellen' ) ); ?></a>
			</aside>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
