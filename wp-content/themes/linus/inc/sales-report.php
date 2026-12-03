<?php
/**
 * Sales report ("Tagesbericht") as PDF.
 *
 * WooCommerce → Tagesbericht / Daily report. Pick a day (or a range: week, month) and get:
 * - Umsatz split into BAR (cash on delivery / pickup) and KARTE / ONLINE (PayPal, Stripe, cards…),
 *   with a line per payment method,
 * - number of orders, average order, delivery vs. pickup, delivery fees, refunds, cancellations,
 * - VAT overview (7 % food / 19 % drinks + delivery fee, same split as on the invoices),
 * - per-day table when a range is chosen, every order with time / customer / payment, top dishes.
 *
 * "PDF herunterladen" builds a real PDF file on the server (FPDF, bundled in inc/lib/fpdf), in A4
 * or as an 80 mm strip for the receipt printer (day closing / Kassenabschluss).
 *
 * Counted orders: every status except pending, failed, cancelled, refunded and checkout drafts,
 * by the time the order was placed (Europe/Berlin). Partial refunds are subtracted.
 * Not a TSE / KassenSichV closing: that keeps coming from a certified cash register if one is used.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/* -------------------------------------------------------------------------
 * Data
 * ---------------------------------------------------------------------- */

/** Statuses that count as a sale. */
function linus_report_statuses() {
	$all = array_keys( wc_get_order_statuses() ); // "wc-processing", …
	$out = array_diff( $all, array( 'wc-pending', 'wc-failed', 'wc-cancelled', 'wc-refunded', 'wc-checkout-draft' ) );
	return apply_filters( 'linus_report_statuses', array_values( $out ) );
}

/** "cash" for cash on delivery / pickup, "card" for everything paid online. */
function linus_report_category( WC_Order $order ) {
	$cash = apply_filters( 'linus_report_cash_methods', array( 'cod', 'cash', 'cash_on_delivery' ) );
	return in_array( $order->get_payment_method(), $cash, true ) || '' === $order->get_payment_method() ? 'cash' : 'card';
}

function linus_report_category_label( $cat ) {
	return 'cash' === $cat ? linus_at( 'Bar', 'Cash' ) : linus_at( 'Karte / Online', 'Card / online' );
}

/** Validates Y-m-d, falls back to today in Leipzig. */
function linus_report_day( $value ) {
	$tz = new DateTimeZone( 'Europe/Berlin' );
	$d  = is_string( $value ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', $value, $tz ) : false;
	return $d ?: new DateTimeImmutable( 'today', $tz );
}

/**
 * Builds the report for $from … $to (inclusive, Y-m-d).
 */
function linus_sales_report( $from, $to = '' ) {
	$start = linus_report_day( $from );
	$end   = $to ? linus_report_day( $to ) : $start;
	if ( $end < $start ) {
		list( $start, $end ) = array( $end, $start );
	}
	if ( $start->diff( $end )->days > 366 ) {
		$end = $start->modify( '+366 days' );
	}
	$end_ts = $end->modify( '+1 day' )->getTimestamp() - 1;

	$orders = wc_get_orders(
		array(
			'type'         => 'shop_order',
			'status'       => linus_report_statuses(),
			'date_created' => $start->getTimestamp() . '...' . $end_ts,
			'limit'        => -1,
			'orderby'      => 'date',
			'order'        => 'ASC',
		)
	);
	$void = wc_get_orders(
		array(
			'type'         => 'shop_order',
			'status'       => array( 'wc-cancelled', 'wc-refunded', 'wc-failed' ),
			'date_created' => $start->getTimestamp() . '...' . $end_ts,
			'limit'        => -1,
		)
	);

	$r = array(
		'from'      => $start,
		'to'        => $end,
		'single'    => $start->format( 'Y-m-d' ) === $end->format( 'Y-m-d' ),
		'count'     => 0,
		'gross'     => 0.0, // Before refunds.
		'refunds'   => 0.0,
		'total'     => 0.0, // After refunds: the real takings.
		'cats'      => array(
			'cash' => array( 'count' => 0, 'total' => 0.0 ),
			'card' => array( 'count' => 0, 'total' => 0.0 ),
		),
		'methods'   => array(),
		'modes'     => array(
			'delivery' => array( 'count' => 0, 'total' => 0.0 ),
			'pickup'   => array( 'count' => 0, 'total' => 0.0 ),
		),
		'shipping'  => 0.0,
		'vat'       => array(),
		'days'      => array(),
		'items'     => array(),
		'rows'      => array(),
		'void'      => array( 'count' => count( $void ), 'total' => 0.0 ),
	);

	foreach ( $void as $order ) {
		$r['void']['total'] += (float) $order->get_total();
	}

	foreach ( $orders as $order ) {
		if ( ! $order instanceof WC_Order ) {
			continue;
		}
		$gross    = (float) $order->get_total();
		$refunded = (float) $order->get_total_refunded();
		$net      = $gross - $refunded;
		$cat      = linus_report_category( $order );
		$pickup   = function_exists( 'linus_order_is_pickup' ) && linus_order_is_pickup( $order );
		$mode     = $pickup ? 'pickup' : 'delivery';
		$created  = $order->get_date_created();
		$ts       = $created ? $created->getTimestamp() : time();
		$day      = wp_date( 'Y-m-d', $ts, new DateTimeZone( 'Europe/Berlin' ) );
		$title    = $order->get_payment_method_title() ?: ( 'cash' === $cat ? linus_at( 'Barzahlung', 'Cash' ) : $order->get_payment_method() );
		$title    = function_exists( 'linus_shop_text' ) ? linus_shop_text( $title ) : $title;

		++$r['count'];
		$r['gross']   += $gross;
		$r['refunds'] += $refunded;
		$r['total']   += $net;

		++$r['cats'][ $cat ]['count'];
		$r['cats'][ $cat ]['total'] += $net;

		$mkey = $cat . '|' . $title;
		if ( ! isset( $r['methods'][ $mkey ] ) ) {
			$r['methods'][ $mkey ] = array( 'title' => $title, 'cat' => $cat, 'count' => 0, 'total' => 0.0 );
		}
		++$r['methods'][ $mkey ]['count'];
		$r['methods'][ $mkey ]['total'] += $net;

		++$r['modes'][ $mode ]['count'];
		$r['modes'][ $mode ]['total'] += $net;

		$r['shipping'] += (float) $order->get_shipping_total() + (float) $order->get_shipping_tax();

		if ( ! isset( $r['days'][ $day ] ) ) {
			$r['days'][ $day ] = array( 'count' => 0, 'cash' => 0.0, 'card' => 0.0, 'total' => 0.0 );
		}
		++$r['days'][ $day ]['count'];
		$r['days'][ $day ][ $cat ] += $net;
		$r['days'][ $day ]['total'] += $net;

		if ( function_exists( 'linus_invoice_data' ) ) {
			$inv = linus_invoice_data( $order );
			foreach ( $inv['vat'] as $rate => $v ) {
				foreach ( array( 'net', 'tax', 'gross' ) as $k ) {
					$r['vat'][ $rate ][ $k ] = ( $r['vat'][ $rate ][ $k ] ?? 0 ) + $v[ $k ];
				}
			}
		}

		foreach ( $order->get_items() as $item ) {
			$name = $item->get_name();
			if ( ! isset( $r['items'][ $name ] ) ) {
				$r['items'][ $name ] = array( 'qty' => 0, 'total' => 0.0 );
			}
			$r['items'][ $name ]['qty']   += (int) $item->get_quantity();
			$r['items'][ $name ]['total'] += (float) $item->get_total() + (float) $item->get_total_tax();
		}

		$r['rows'][] = array(
			'time'     => wp_date( $r['single'] ? 'H:i' : 'd.m. H:i', $ts, new DateTimeZone( 'Europe/Berlin' ) ),
			'number'   => $order->get_order_number(),
			'customer' => trim( $order->get_formatted_billing_full_name() ) ?: '—',
			'mode'     => $mode,
			'cat'      => $cat,
			'method'   => $title,
			'status'   => wc_get_order_status_name( $order->get_status() ),
			'refunded' => $refunded,
			'total'    => $net,
		);
	}

	krsort( $r['vat'], SORT_NUMERIC );
	ksort( $r['days'] );
	uasort( $r['methods'], fn( $a, $b ) => strcmp( $b['cat'], $a['cat'] ) ?: $b['total'] <=> $a['total'] ); // Cash first.
	uasort( $r['items'], fn( $a, $b ) => $b['qty'] <=> $a['qty'] ?: $b['total'] <=> $a['total'] );
	$r['items'] = array_slice( $r['items'], 0, 10, true );
	$r['avg']   = $r['count'] ? $r['total'] / $r['count'] : 0;

	return $r;
}

function linus_report_money( $n, $currency = true ) {
	if ( linus_admin_en() ) {
		return ( $n < 0 ? '-' : '' ) . ( $currency ? '€' : '' ) . number_format( abs( (float) $n ), 2, '.', ',' );
	}
	return number_format( (float) $n, 2, ',', '.' ) . ( $currency ? ' €' : '' );
}

function linus_report_title( array $r ) {
	if ( $r['single'] ) {
		return linus_at( 'Tagesbericht', 'Daily report' ) . ' ' . $r['from']->format( 'd.m.Y' );
	}
	return linus_at( 'Umsatzbericht', 'Sales report' ) . ' ' . $r['from']->format( 'd.m.Y' ) . ' – ' . $r['to']->format( 'd.m.Y' );
}

function linus_report_url( $from, $to, $args = array() ) {
	return add_query_arg(
		array_merge( array( 'page' => 'linus-report', 'from' => $from, 'to' => $to ), $args ),
		admin_url( 'admin.php' )
	);
}

function linus_report_pdf_url( $from, $to, $format = 'a4', $inline = false ) {
	return wp_nonce_url(
		add_query_arg(
			array_filter(
				array(
					'action' => 'linus_sales_pdf',
					'from'   => $from,
					'to'     => $to,
					'format' => $format,
					'inline' => $inline ? 1 : 0,
				)
			),
			admin_url( 'admin-post.php' )
		),
		'linus_sales_pdf'
	);
}

/* -------------------------------------------------------------------------
 * Admin screen
 * ---------------------------------------------------------------------- */
add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'woocommerce',
			linus_at( 'Tagesbericht', 'Daily report' ),
			linus_at( 'Tagesbericht', 'Daily report' ),
			'manage_woocommerce',
			'linus-report',
			'linus_report_screen'
		);
	},
	60
);

function linus_report_screen() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$from = linus_report_day( isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '' )->format( 'Y-m-d' );
	$to   = isset( $_GET['to'] ) && '' !== $_GET['to'] ? linus_report_day( sanitize_text_field( wp_unslash( $_GET['to'] ) ) )->format( 'Y-m-d' ) : $from;
	// phpcs:enable
	$r     = linus_sales_report( $from, $to );
	$from  = $r['from']->format( 'Y-m-d' );
	$to    = $r['to']->format( 'Y-m-d' );
	$today = new DateTimeImmutable( 'today', new DateTimeZone( 'Europe/Berlin' ) );
	$m     = 'linus_report_money';

	$presets = array(
		array( linus_at( 'Heute', 'Today' ), $today, $today ),
		array( linus_at( 'Gestern', 'Yesterday' ), $today->modify( '-1 day' ), $today->modify( '-1 day' ) ),
		array( linus_at( 'Diese Woche', 'This week' ), $today->modify( 'monday this week' ), $today ),
		array( linus_at( 'Dieser Monat', 'This month' ), $today->modify( 'first day of this month' ), $today ),
		array( linus_at( 'Letzter Monat', 'Last month' ), $today->modify( 'first day of last month' ), $today->modify( 'last day of last month' ) ),
	);
	?>
	<div class="wrap dh-report">
		<style>
			.dh-report .dh-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:end;margin:16px 0}
			.dh-report .dh-bar label{display:flex;flex-direction:column;font-weight:600;gap:4px}
			.dh-report .dh-presets{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 16px}
			.dh-report .dh-presets a.current{background:#31090a;color:#ffb899;border-color:#31090a}
			.dh-report{max-width:1400px}
			.dh-report .dh-pdf{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 20px}
			.dh-report .dh-pdf .button{display:inline-flex;align-items:center;gap:6px}
			.dh-report .dh-pdf .dashicons{width:20px;height:20px;font-size:20px;line-height:1}
			.dh-report .dh-card{margin:0;max-width:none;min-width:0}
			.dh-report .dh-pdf .button-primary{background:#c8901a;border-color:#a87610}
			.dh-report .dh-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:20px}
			.dh-report .dh-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px 16px}
			.dh-report .dh-card small{display:block;color:#646970;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
			.dh-report .dh-card strong{display:block;font-size:24px;line-height:1.3;margin-top:4px}
			.dh-report .dh-card span{color:#646970}
			.dh-report .dh-card.is-cash{border-left:4px solid #2e7d32}
			.dh-report .dh-card.is-card{border-left:4px solid #1565c0}
			.dh-report .dh-card.is-total{border-left:4px solid #ffb899}
			.dh-report .dh-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-bottom:16px}
			.dh-report h2{margin:18px 0 8px;font-size:15px}
			.dh-report td.num,.dh-report th.num{text-align:right;white-space:nowrap}
			.dh-report .dh-tag{display:inline-block;padding:1px 8px;border-radius:999px;font-size:12px}
			.dh-report .dh-tag.is-cash{background:#e8f5e9;color:#1b5e20}
			.dh-report .dh-tag.is-card{background:#e3f2fd;color:#0d47a1}
			.dh-report tfoot td{font-weight:700}
		</style>

		<h1><?php echo esc_html( linus_report_title( $r ) ); ?></h1>

		<form method="get" class="dh-bar">
			<input type="hidden" name="page" value="linus-report">
			<label><?php echo esc_html( linus_at( 'Von', 'From' ) ); ?><input type="date" name="from" value="<?php echo esc_attr( $from ); ?>" max="<?php echo esc_attr( $today->format( 'Y-m-d' ) ); ?>"></label>
			<label><?php echo esc_html( linus_at( 'Bis', 'To' ) ); ?><input type="date" name="to" value="<?php echo esc_attr( $to ); ?>" max="<?php echo esc_attr( $today->format( 'Y-m-d' ) ); ?>"></label>
			<button class="button"><?php echo esc_html( linus_at( 'Anzeigen', 'Show' ) ); ?></button>
		</form>

		<div class="dh-presets">
			<?php foreach ( $presets as $p ) : ?>
				<?php $current = $p[1]->format( 'Y-m-d' ) === $from && $p[2]->format( 'Y-m-d' ) === $to; ?>
				<a class="button<?php echo $current ? ' current' : ''; ?>" href="<?php echo esc_url( linus_report_url( $p[1]->format( 'Y-m-d' ), $p[2]->format( 'Y-m-d' ) ) ); ?>"><?php echo esc_html( $p[0] ); ?></a>
			<?php endforeach; ?>
		</div>

		<div class="dh-pdf">
			<a class="button button-primary button-hero" href="<?php echo esc_url( linus_report_pdf_url( $from, $to, 'a4' ) ); ?>"><span class="dashicons dashicons-pdf"></span><?php echo esc_html( linus_at( 'PDF herunterladen (A4)', 'Download PDF (A4)' ) ); ?></a>
			<a class="button button-hero" target="_blank" href="<?php echo esc_url( linus_report_pdf_url( $from, $to, 'a4', true ) ); ?>"><?php echo esc_html( linus_at( 'PDF ansehen / drucken', 'View / print PDF' ) ); ?></a>
			<a class="button button-hero" target="_blank" href="<?php echo esc_url( linus_report_pdf_url( $from, $to, '80', true ) ); ?>"><span class="dashicons dashicons-printer"></span><?php echo esc_html( linus_at( 'Kassenabschluss 80 mm', 'Day closing 80 mm' ) ); ?></a>
		</div>

		<div class="dh-cards">
			<div class="dh-card is-total"><small><?php echo esc_html( linus_at( 'Umsatz gesamt', 'Total sales' ) ); ?></small><strong><?php echo esc_html( $m( $r['total'] ) ); ?></strong><span><?php echo esc_html( sprintf( linus_at( '%d Bestellungen', '%d orders' ), $r['count'] ) ); ?></span></div>
			<div class="dh-card is-cash"><small><?php echo esc_html( linus_at( 'Bar', 'Cash' ) ); ?></small><strong><?php echo esc_html( $m( $r['cats']['cash']['total'] ) ); ?></strong><span><?php echo esc_html( sprintf( linus_at( '%d Bestellungen', '%d orders' ), $r['cats']['cash']['count'] ) ); ?></span></div>
			<div class="dh-card is-card"><small><?php echo esc_html( linus_at( 'Karte / Online', 'Card / online' ) ); ?></small><strong><?php echo esc_html( $m( $r['cats']['card']['total'] ) ); ?></strong><span><?php echo esc_html( sprintf( linus_at( '%d Bestellungen', '%d orders' ), $r['cats']['card']['count'] ) ); ?></span></div>
			<div class="dh-card"><small><?php echo esc_html( linus_at( 'Ø Bestellwert', 'Average order' ) ); ?></small><strong><?php echo esc_html( $m( $r['avg'] ) ); ?></strong><span><?php echo esc_html( sprintf( linus_at( 'Lieferung %1$d · Abholung %2$d', 'Delivery %1$d · Pickup %2$d' ), $r['modes']['delivery']['count'], $r['modes']['pickup']['count'] ) ); ?></span></div>
		</div>

		<?php if ( ! $r['count'] ) : ?>
			<div class="notice notice-info inline"><p><?php echo esc_html( linus_at( 'Keine Bestellungen in diesem Zeitraum.', 'No orders in this period.' ) ); ?></p></div>
		<?php endif; ?>

		<div class="dh-grid">
			<div>
				<h2><?php echo esc_html( linus_at( 'Nach Zahlungsart', 'By payment method' ) ); ?></h2>
				<table class="widefat striped">
					<thead><tr><th><?php echo esc_html( linus_at( 'Zahlungsart', 'Method' ) ); ?></th><th><?php echo esc_html( linus_at( 'Kategorie', 'Category' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'Anzahl', 'Orders' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'Betrag', 'Amount' ) ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $r['methods'] as $row ) : ?>
						<tr><td><?php echo esc_html( $row['title'] ); ?></td><td><span class="dh-tag is-<?php echo esc_attr( $row['cat'] ); ?>"><?php echo esc_html( linus_report_category_label( $row['cat'] ) ); ?></span></td><td class="num"><?php echo (int) $row['count']; ?></td><td class="num"><?php echo esc_html( $m( $row['total'] ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
					<tfoot><tr><td colspan="2"><?php echo esc_html( linus_at( 'Gesamt', 'Total' ) ); ?></td><td class="num"><?php echo (int) $r['count']; ?></td><td class="num"><?php echo esc_html( $m( $r['total'] ) ); ?></td></tr></tfoot>
				</table>
			</div>
			<div>
				<h2><?php echo esc_html( linus_at( 'Lieferung / Abholung', 'Delivery / pickup' ) ); ?></h2>
				<table class="widefat striped">
					<tbody>
						<tr><td><?php echo esc_html( linus_at( 'Lieferung', 'Delivery' ) ); ?></td><td class="num"><?php echo (int) $r['modes']['delivery']['count']; ?></td><td class="num"><?php echo esc_html( $m( $r['modes']['delivery']['total'] ) ); ?></td></tr>
						<tr><td><?php echo esc_html( linus_at( 'Abholung', 'Pickup' ) ); ?></td><td class="num"><?php echo (int) $r['modes']['pickup']['count']; ?></td><td class="num"><?php echo esc_html( $m( $r['modes']['pickup']['total'] ) ); ?></td></tr>
						<tr><td><?php echo esc_html( linus_at( 'davon Liefergebühren', 'of which delivery fees' ) ); ?></td><td></td><td class="num"><?php echo esc_html( $m( $r['shipping'] ) ); ?></td></tr>
						<tr><td><?php echo esc_html( linus_at( 'Erstattungen (abgezogen)', 'Refunds (deducted)' ) ); ?></td><td></td><td class="num"><?php echo esc_html( $m( -$r['refunds'] ) ); ?></td></tr>
						<tr><td><?php echo esc_html( linus_at( 'Storniert / fehlgeschlagen (nicht gezählt)', 'Cancelled / failed (not counted)' ) ); ?></td><td class="num"><?php echo (int) $r['void']['count']; ?></td><td class="num"><?php echo esc_html( $m( $r['void']['total'] ) ); ?></td></tr>
					</tbody>
				</table>
				<h2><?php echo esc_html( linus_at( 'MwSt.-Übersicht', 'VAT overview' ) ); ?></h2>
				<table class="widefat striped">
					<thead><tr><th><?php echo esc_html( linus_at( 'Satz', 'Rate' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'Netto', 'Net' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'MwSt.', 'VAT' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'Brutto', 'Gross' ) ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $r['vat'] as $rate => $v ) : ?>
						<tr><td><?php echo esc_html( $rate . ' %' ); ?></td><td class="num"><?php echo esc_html( $m( $v['net'] ) ); ?></td><td class="num"><?php echo esc_html( $m( $v['tax'] ) ); ?></td><td class="num"><?php echo esc_html( $m( $v['gross'] ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<?php if ( ! $r['single'] && $r['days'] ) : ?>
			<h2><?php echo esc_html( linus_at( 'Nach Tag', 'By day' ) ); ?></h2>
			<table class="widefat striped">
				<thead><tr><th><?php echo esc_html( linus_at( 'Datum', 'Date' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'Bestellungen', 'Orders' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'Bar', 'Cash' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'Karte / Online', 'Card / online' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'Gesamt', 'Total' ) ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $r['days'] as $day => $d ) : ?>
					<tr><td><a href="<?php echo esc_url( linus_report_url( $day, $day ) ); ?>"><?php echo esc_html( wp_date( 'D, d.m.Y', strtotime( $day . ' 12:00' ) ) ); ?></a></td><td class="num"><?php echo (int) $d['count']; ?></td><td class="num"><?php echo esc_html( $m( $d['cash'] ) ); ?></td><td class="num"><?php echo esc_html( $m( $d['card'] ) ); ?></td><td class="num"><strong><?php echo esc_html( $m( $d['total'] ) ); ?></strong></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php if ( $r['rows'] ) : ?>
			<h2><?php echo esc_html( linus_at( 'Bestellungen', 'Orders' ) ); ?></h2>
			<table class="widefat striped">
				<thead><tr><th><?php echo esc_html( linus_at( 'Zeit', 'Time' ) ); ?></th><th><?php echo esc_html( linus_at( 'Nr.', 'No.' ) ); ?></th><th><?php echo esc_html( linus_at( 'Kunde', 'Customer' ) ); ?></th><th><?php echo esc_html( linus_at( 'Art', 'Type' ) ); ?></th><th><?php echo esc_html( linus_at( 'Zahlung', 'Payment' ) ); ?></th><th><?php echo esc_html( linus_at( 'Status', 'Status' ) ); ?></th><th class="num"><?php echo esc_html( linus_at( 'Betrag', 'Amount' ) ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $r['rows'] as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row['time'] ); ?></td>
						<td>#<?php echo esc_html( $row['number'] ); ?></td>
						<td><?php echo esc_html( $row['customer'] ); ?></td>
						<td><?php echo esc_html( 'pickup' === $row['mode'] ? linus_at( 'Abholung', 'Pickup' ) : linus_at( 'Lieferung', 'Delivery' ) ); ?></td>
						<td><span class="dh-tag is-<?php echo esc_attr( $row['cat'] ); ?>"><?php echo esc_html( $row['method'] ); ?></span></td>
						<td><?php echo esc_html( $row['status'] ); ?></td>
						<td class="num"><?php echo esc_html( $m( $row['total'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * PDF
 * ---------------------------------------------------------------------- */
add_action(
	'admin_post_linus_sales_pdf',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html( linus_at( 'Keine Berechtigung.', 'Not allowed.' ) ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'linus_sales_pdf' );
		$from   = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$to     = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		$format = isset( $_GET['format'] ) && '80' === $_GET['format'] ? '80' : 'a4';
		$inline = ! empty( $_GET['inline'] );

		$r = linus_sales_report( $from, $to );
		linus_report_send_pdf( $r, $format, $inline );
		exit;
	}
);

/** Builds the PDF and returns its bytes. */
function linus_report_pdf( array $r, $format = 'a4' ) {
	require_once __DIR__ . '/lib/fpdf/fpdf.php';
	require_once __DIR__ . '/report-pdf.php';
	if ( '80' === $format ) {
		// Two passes: measure the strip, then print it exactly that long.
		$probe = new Linus_Report_PDF( 'P', 'mm', array( 80, 2000 ) );
		$probe->receipt( $r );
		$height = (int) ceil( $probe->GetY() ) + 12;
		$pdf    = new Linus_Report_PDF( 'P', 'mm', array( 80, max( 120, $height ) ) );
		$pdf->receipt( $r );
	} else {
		$pdf = new Linus_Report_PDF( 'P', 'mm', 'A4' );
		$pdf->a4( $r );
	}
	return $pdf->Output( 'S' );
}

function linus_report_filename( array $r, $format = 'a4' ) {
	$name = $r['single']
		? linus_at( 'Tagesbericht', 'Daily-report' ) . '_' . $r['from']->format( 'Y-m-d' )
		: linus_at( 'Umsatzbericht', 'Sales-report' ) . '_' . $r['from']->format( 'Y-m-d' ) . '_' . $r['to']->format( 'Y-m-d' );
	return 'Linus-Pizza_' . $name . ( '80' === $format ? '_80mm' : '' ) . '.pdf';
}

function linus_report_send_pdf( array $r, $format, $inline ) {
	$bytes = linus_report_pdf( $r, $format );
	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Length: ' . strlen( $bytes ) );
	header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . linus_report_filename( $r, $format ) . '"' );
	header( 'X-Robots-Tag: noindex' );
	echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput
}
