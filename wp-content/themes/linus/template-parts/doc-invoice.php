<?php
/**
 * Receipt-style document ("Beleg"), modelled on a German restaurant receipt:
 * header, Bestell-ID / Re.-Nr. / date, lines "1x 13. Name 5,50 B", Gesamt,
 * payment, Netto / MwSt. / Brutto, VAT overview per letter, QR code (delivery: Google Maps
 * navigation to the customer; pickup: link to this invoice), thank-you.
 *
 * Used for two documents:
 * - invoice: the customer's Rechnung (print or save as PDF, 80 mm or A4).
 * - bon:     the kitchen / driver copy, adds delivery details and "Bar kassieren".
 *
 * Note: this is not a TSE-signed cash-register receipt. If the restaurant needs fiscal
 * receipts (KassenSichV), those keep coming from its certified POS.
 *
 * @var array $args { order: WC_Order, data: array, type?: string }
 */

defined( 'ABSPATH' ) || exit;

$order  = $args['order'];
$data   = $args['data'];
$type   = $args['type'] ?? 'invoice';
$is_bon = 'bon' === $type;
$b      = linus_business();
$pay    = linus_payment_summary( $order );
$pickup = function_exists( 'linus_order_is_pickup' ) && linus_order_is_pickup( $order );
$wish   = function_exists( 'linus_wish_time_label' ) ? linus_wish_time_label( $order ) : '';
$date   = $order->get_date_created();
$inv_ts = (int) $order->get_meta( '_linus_invoice_date' ) ?: ( $date ? $date->getTimestamp() : time() );

// VAT letters as on the sample: A = 19 %, B = 7 %, then C, D… for anything else.
$letters = array();
$next    = 'A';
foreach ( array_keys( $data['vat'] ) as $rate ) {
	$letters[ $rate ] = $next++;
}
$money = fn( $n ) => number_format( (float) $n, 2, ',', '.' );
$menu_no = function ( $sku ) {
	return preg_match( '/(\d+)$/', (string) $sku, $m ) ? (int) $m[1] . '. ' : '';
};
$net_total = array_sum( array_column( $data['vat'], 'net' ) );
$tax_total = array_sum( array_column( $data['vat'], 'tax' ) );
$address   = trim( $order->get_billing_address_1() . ', ' . $order->get_billing_postcode() . ' ' . $order->get_billing_city(), ', ' );
$doc_title = $is_bon ? ( $pickup ? 'ABHOLUNG' : 'LIEFERUNG' ) : linus_t( 'Beleg' );
// QR code: on delivery orders it opens Google Maps navigation to the customer's address,
// so the driver can scan the bill and drive. Pickup orders keep the link to the invoice.
$maps_dest = trim( implode( ', ', array_filter( array( $order->get_billing_address_1(), trim( $order->get_billing_postcode() . ' ' . $order->get_billing_city() ) ) ) ) );
$qr_is_map = ! $pickup && '' !== $maps_dest;
$qr_url    = $qr_is_map
	? 'https://www.google.com/maps/dir/?api=1&travelmode=driving&destination=' . rawurlencode( $maps_dest . ', Deutschland' )
	: linus_doc_url( $order, 'invoice' );
?><!doctype html>
<html lang="<?php echo esc_attr( linus_is_en() ? 'en' : 'de' ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( ( $is_bon ? 'Bon' : linus_t( 'Rechnung' ) ) . ' ' . linus_invoice_number( $order ) . ' – ' . $b['name'] ); ?></title>
<style>
	:root { --paper: #fff; --ink: #111; --muted: #555; }
	* { box-sizing: border-box; }
	body { margin: 0; background: #2a2420; color: var(--ink); font: 15px/1.45 "Courier New", ui-monospace, monospace; }
	.toolbar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; padding: 12px; background: #31090a; font-family: system-ui, sans-serif; }
	.toolbar button, .toolbar a { padding: 10px 18px; border-radius: 999px; border: 0; background: #ffb899; color: #31090a; font-weight: 700; font-size: 14px; cursor: pointer; text-decoration: none; }
	.toolbar a { background: transparent; color: #f7efe4; border: 1px solid rgba(255,255,255,.25); }
	.toolbar .size { background: transparent; color: #bdae9b; border: 1px solid rgba(255,255,255,.15); font-weight: 500; }
	.toolbar .size[aria-pressed="true"] { color: #ffb899; border-color: #ffb899; }
	.receipt { width: 80mm; max-width: calc(100% - 24px); margin: 24px auto 48px; padding: 18px 16px 22px; background: var(--paper); box-shadow: 0 20px 60px rgba(0,0,0,.5); }
	body.a4 .receipt { width: 120mm; font-size: 16px; padding: 28px 26px; }
	.c { text-align: center; }
	.r { text-align: right; }
	h1 { font-size: 20px; margin: 0 0 2px; letter-spacing: .04em; }
	.title { font-size: 22px; font-weight: 700; margin: 12px 0 6px; letter-spacing: .1em; }
	.big { font-size: 22px; font-weight: 700; }
	.muted { color: var(--muted); }
	hr { border: 0; border-top: 1px dashed #000; margin: 10px 0; }
	hr.solid { border-top-style: solid; }
	table { width: 100%; border-collapse: collapse; }
	td { padding: 2px 0; vertical-align: top; }
	td.amt { text-align: right; white-space: nowrap; padding-left: 8px; }
	td.vat { width: 1.4em; text-align: right; padding-left: 4px; }
	.kv td:first-child { padding-right: 8px; }
	.box { border: 2px solid #000; padding: 8px; margin: 8px 0; }
	.box .big { font-size: 24px; }
	.note { white-space: pre-wrap; }
	.qr { display: flex; justify-content: center; margin: 12px 0 6px; }
	.qr canvas, .qr img { width: 120px !important; height: 120px !important; }
	@media print {
		body { background: #fff; }
		.toolbar { display: none; }
		/* Fill the whole roll width: the page is exactly 80 mm with no margins, so the
		   receipt uses the full paper instead of a narrow strip in the middle. */
		html, body { width: 100%; }
		.receipt { box-shadow: none; margin: 0; width: 100%; max-width: none; padding: 1mm 2mm; }
		.receipt, .receipt * { color: #000 !important; }
		table, tr, .box { break-inside: avoid; }
		body.a4 .receipt { width: 100%; padding: 0; }
	}
</style>
<style id="page-size">@page { size: 80mm 300mm; margin: 0; }</style>
</head>
<body class="<?php echo $is_bon ? '' : 'a4'; ?>">
<div class="toolbar">
	<button type="button" data-print><?php echo esc_html( $is_bon ? 'Bon drucken' : linus_t( 'Drucken / als PDF speichern' ) ); ?></button>
	<button type="button" class="size" data-size="bon" aria-pressed="<?php echo $is_bon ? 'true' : 'false'; ?>">80 mm</button>
	<button type="button" class="size" data-size="a4" aria-pressed="<?php echo $is_bon ? 'false' : 'true'; ?>">A4</button>
	<?php if ( ! $is_bon ) : ?>
		<a href="<?php echo esc_url( linus_page_url( 'bestellungen' ) ); ?>"><?php linus_e( 'Meine Bestellungen' ); ?></a>
	<?php endif; ?>
</div>

<main class="receipt">
	<header class="c">
		<h1><?php echo esc_html( $b['legal_name'] ); ?></h1>
		<div><?php echo esc_html( $b['street'] ); ?></div>
		<div><?php echo esc_html( $b['zip'] . ' ' . $b['city'] ); ?></div>
		<div>Deutschland</div>
		<div>Tel. <?php echo esc_html( $b['phone_display'] ); ?></div>
		<?php if ( $b['email'] ) : ?><div><?php echo esc_html( $b['email'] ); ?></div><?php endif; ?>
		<?php if ( $b['owner'] ) : ?><div><?php echo esc_html( $b['owner'] ); ?></div><?php endif; ?>
		<?php if ( $b['tax_number'] ) : ?><div>Steuernummer: <?php echo esc_html( $b['tax_number'] ); ?></div><?php endif; ?>
		<?php if ( $b['vat_id'] ) : ?><div>USt-IdNr.: <?php echo esc_html( $b['vat_id'] ); ?></div><?php endif; ?>
		<div class="title"><?php echo esc_html( $doc_title ); ?></div>
	</header>

	<table class="kv">
		<tr><td><?php echo esc_html( linus_t( 'Bestell-ID' ) ); ?>:</td><td class="r"><?php echo esc_html( $order->get_order_number() ); ?></td></tr>
		<tr><td>Re.-Nr.:</td><td class="r"><?php echo esc_html( linus_invoice_number( $order ) ); ?></td></tr>
		<tr><td><?php echo esc_html( linus_t( 'Datum' ) ); ?>:</td><td class="r"><?php echo esc_html( wp_date( 'd.m.Y H:i', $inv_ts ) ); ?></td></tr>
		<?php if ( $wish ) : ?>
			<tr><td><?php echo esc_html( linus_t( 'Wunschzeit' ) ); ?>:</td><td class="r"><strong><?php echo esc_html( $wish ); ?></strong></td></tr>
		<?php endif; ?>
		<tr><td><?php echo esc_html( linus_t( 'Art' ) ); ?>:</td><td class="r"><?php echo esc_html( linus_t( $pickup ? 'Abholung' : 'Lieferung' ) ); ?></td></tr>
	</table>

	<?php if ( $is_bon ) : ?>
		<hr>
		<div class="box">
			<div class="big"><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></div>
			<div class="big"><?php echo esc_html( $order->get_billing_phone() ); ?></div>
			<?php if ( ! $pickup ) : ?>
				<div class="big"><?php echo esc_html( $order->get_billing_address_1() ); ?></div>
				<div><?php echo esc_html( $order->get_billing_postcode() . ' ' . $order->get_billing_city() ); ?></div>
			<?php endif; ?>
			<?php if ( $order->get_customer_note() ) : ?>
				<hr>
				<div class="note"><strong>Hinweis:</strong> <?php echo esc_html( $order->get_customer_note() ); ?></div>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<hr>
		<div>
			<div><?php echo esc_html( linus_t( 'Kunde' ) ); ?>: <?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></div>
			<?php if ( $address ) : ?><div><?php echo esc_html( $address ); ?></div><?php endif; ?>
		</div>
	<?php endif; ?>

	<hr>
	<table>
		<?php foreach ( $data['lines'] as $line ) : ?>
			<tr>
				<td><?php echo (int) $line['qty']; ?>x <?php echo esc_html( $menu_no( $line['sku'] ) . $line['name'] ); ?><?php foreach ( $line['meta'] ?? array() as $meta ) : ?><br><span class="muted">&nbsp;&nbsp;&nbsp;<?php echo esc_html( $meta ); ?></span><?php endforeach; ?><?php if ( $line['qty'] > 1 ) : ?><br><span class="muted">&nbsp;&nbsp;&nbsp;à <?php echo esc_html( $money( $line['unit'] ) ); ?></span><?php endif; ?></td>
				<td class="amt"><?php echo esc_html( $money( $line['total'] ) ); ?></td>
				<td class="vat"><?php echo esc_html( $letters[ (string) $line['rate'] ] ?? '' ); ?></td>
			</tr>
		<?php endforeach; ?>
	</table>
	<hr class="solid">
	<table>
		<tr class="big"><td><?php echo esc_html( linus_t( 'Gesamt' ) ); ?></td><td class="amt">EUR <?php echo esc_html( $money( $data['total'] ) ); ?></td></tr>
		<tr><td><?php echo esc_html( $pay['title'] ); ?></td><td class="amt"><?php echo esc_html( $money( $data['total'] ) ); ?></td></tr>
	</table>

	<?php if ( $is_bon ) : ?>
		<div class="box c">
			<?php if ( $pay['paid'] ) : ?>
				<div class="big">BEZAHLT</div>
				<div><?php echo esc_html( $pay['title'] ); ?> · nichts kassieren</div>
			<?php else : ?>
				<div class="big">BAR KASSIEREN</div>
				<div class="big">EUR <?php echo esc_html( $money( $data['total'] ) ); ?></div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<hr>
	<div class="title c" style="font-size:16px;margin:4px 0">GESAMT</div>
	<table>
		<tr><td>Netto</td><td class="amt"><?php echo esc_html( $money( $net_total ) ); ?></td></tr>
		<tr><td>MwSt.</td><td class="amt"><?php echo esc_html( $money( $tax_total ) ); ?></td></tr>
		<tr><td><strong>Brutto</strong></td><td class="amt"><strong><?php echo esc_html( $money( $data['total'] ) ); ?></strong></td></tr>
	</table>

	<hr>
	<div><?php echo esc_html( linus_t( 'Mehrwertsteuerübersicht' ) ); ?></div>
	<?php foreach ( $data['vat'] as $rate => $row ) : ?>
		<div><?php echo esc_html( sprintf( '%s=%s%% von %s: %s (%s)', $letters[ $rate ], number_format( (float) $rate, 1, '.', '' ), $money( $row['gross'] ), $money( $row['tax'] ), $money( $row['net'] ) ) ); ?></div>
	<?php endforeach; ?>
	<div class="muted" style="font-size:13px"><?php echo esc_html( linus_t( 'Brutto: MwSt. (Netto)' ) ); ?></div>

	<div class="qr" data-qr="<?php echo esc_attr( $qr_url ); ?>"></div>
	<?php if ( $qr_is_map ) : ?><p class="c" style="margin:0;font-size:13px"><strong><?php echo esc_html( linus_t( 'QR scannen: Navigation zur Lieferadresse' ) ); ?></strong></p><?php endif; ?>
	<p class="c" style="margin:6px 0 0"><?php echo esc_html( linus_t( $pickup ? 'Danke für Ihren Besuch!' : 'Danke für Ihre Bestellung!' ) ); ?></p>
	<p class="c muted" style="margin:2px 0 0;font-size:13px"><?php echo esc_html( preg_replace( '#^https?://#', '', home_url() ) ); ?></p>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
	(function () {
		var el = document.querySelector('[data-qr]');
		if (el && window.QRCode) { new QRCode(el, { text: el.dataset.qr, width: 240, height: 240, correctLevel: QRCode.CorrectLevel.M }); }
		// Tell the print dialog the real paper size: A4, or an 80 mm roll exactly as long as
		// the receipt. Without this, phones and tablets default to A4 and the receipt printer
		// gets a shrunken or mostly blank page.
		var pageStyle = document.getElementById('page-size');
		function setPageSize() {
			if (document.body.classList.contains('a4')) {
				pageStyle.textContent = '@page { size: A4; margin: 12mm; }';
				return;
			}
			// Margin 0 also stops the browser adding its own date / URL header line.
			var receipt = document.querySelector('.receipt');
			var mm = Math.ceil(receipt.scrollHeight * 25.4 / 96 * 1.1) + 8;
			pageStyle.textContent = '@page { size: 80mm ' + mm + 'mm; margin: 0; }';
		}
		function printNow() { setPageSize(); window.print(); }
		document.querySelectorAll('[data-size]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				document.body.classList.toggle('a4', btn.dataset.size === 'a4');
				document.querySelectorAll('[data-size]').forEach(function (b) { b.setAttribute('aria-pressed', String(b === btn)); });
				setPageSize();
			});
		});
		document.querySelector('[data-print]').addEventListener('click', printNow);
		window.addEventListener('beforeprint', setPageSize);
		window.addEventListener('load', setPageSize);
		<?php if ( $is_bon && isset( $_GET['autoprint'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		window.addEventListener('load', function () { setTimeout(printNow, 400); });
		<?php endif; ?>
	})();
</script>
</body>
</html>
