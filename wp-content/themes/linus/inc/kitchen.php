<?php
/**
 * Kitchen screen ("Küchen-Bildschirm") with auto-print of new orders.
 *
 * A full-screen page for the tablet / PC next to the receipt printer:
 *   https://example.com/?linus_kitchen=1   (staff only; also linked in the admin bar + WooCommerce menu)
 *
 * - Checks for new orders every few seconds, plays a loud chime and shows the order.
 * - With "Auto-Druck" on, it prints the kitchen bon (same layout as template-parts/doc-invoice.php)
 *   by itself. Each order is printed once: the screen marks it on the server, so a reload or a
 *   second device does not print it again. "Nochmal drucken" reprints by hand.
 * - Only orders from the last 60 minutes are auto-printed, so older orders are never printed
 *   in a burst when the screen is opened for the first time.
 *
 * How "automatic" it is depends on the device, because a web page can only open the print dialog:
 * - Windows PC with Chrome/Edge started with --kiosk-printing: fully silent, no click.
 * - Android tablet/phone: the print dialog opens by itself with the bon, staff taps "Print" once
 *   (choose the receipt printer / RawBT once, Android remembers it).
 * For printing with no device at all, Epson "Server Direct Print" can be added later (the printer
 * itself fetches new orders from the site); it needs a network model such as TM-m30II/III.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

const LINUS_KITCHEN_WINDOW = HOUR_IN_SECONDS; // Auto-print orders placed within this time.

function linus_kitchen_url() {
	return add_query_arg( 'linus_kitchen', '1', home_url( '/' ) );
}

function linus_kitchen_can() {
	return current_user_can( 'manage_woocommerce' );
}

/** Orders that belong on the screen: paid or cash orders that are not done yet, newest first. */
function linus_kitchen_orders() {
	$orders = wc_get_orders(
		array(
			'status'       => array( 'processing', 'on-hold' ),
			'date_created' => '>' . ( time() - 12 * HOUR_IN_SECONDS ),
			'limit'        => 40,
			'orderby'      => 'date',
			'order'        => 'DESC',
			'type'         => 'shop_order',
		)
	);
	$out = array();
	foreach ( $orders as $order ) {
		$created = $order->get_date_created();
		$ts      = $created ? $created->getTimestamp() : 0;
		$printed = (int) $order->get_meta( '_linus_bon_printed' );
		$items   = array();
		foreach ( $order->get_items() as $item ) {
			$items[] = (int) $item->get_quantity() . '× ' . $item->get_name();
		}
		$pickup = linus_order_is_pickup( $order );
		$pay    = linus_payment_summary( $order );
		$out[]  = array(
			'id'       => $order->get_id(),
			'number'   => $order->get_order_number(),
			'time'     => $ts ? wp_date( 'H:i', $ts ) : '',
			'name'     => $order->get_formatted_billing_full_name(),
			'phone'    => $order->get_billing_phone(),
			'address'  => $pickup ? '' : trim( $order->get_billing_address_1() . ', ' . $order->get_billing_postcode() . ' ' . $order->get_billing_city(), ', ' ),
			'pickup'   => $pickup,
			'total'    => number_format( (float) $order->get_total(), 2, ',', '.' ),
			'cash'     => ! $pay['paid'],
			'note'     => $order->get_customer_note(),
			'items'    => $items,
			'printed'  => $printed > 0,
			'auto'     => ! $printed && $ts > time() - LINUS_KITCHEN_WINDOW,
			'bon'      => linus_doc_url( $order, 'bon' ),
			'edit'     => $order->get_edit_order_url(),
		);
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * AJAX: list orders, claim an order for printing.
 * ---------------------------------------------------------------------- */
add_action(
	'wp_ajax_linus_kitchen_poll',
	function () {
		check_ajax_referer( 'linus_kitchen', 'nonce' );
		if ( ! linus_kitchen_can() ) {
			wp_send_json_error( null, 403 );
		}
		nocache_headers();
		wp_send_json_success( array( 'orders' => linus_kitchen_orders(), 'now' => wp_date( 'H:i:s' ) ) );
	}
);

/**
 * Mark an order as printed. With claim=1 it only succeeds for the first device that asks,
 * so two open screens never print the same order twice.
 */
add_action(
	'wp_ajax_linus_kitchen_printed',
	function () {
		check_ajax_referer( 'linus_kitchen', 'nonce' );
		if ( ! linus_kitchen_can() ) {
			wp_send_json_error( null, 403 );
		}
		$order = wc_get_order( absint( $_POST['order'] ?? 0 ) );
		if ( ! $order ) {
			wp_send_json_error( null, 404 );
		}
		$claim = ! empty( $_POST['claim'] );
		if ( $claim ) {
			// Short lock so two screens polling at the same moment cannot both win.
			$lock = 'linus_kprint_' . $order->get_id();
			if ( ! add_option( $lock, time(), '', false ) ) {
				wp_send_json_success( array( 'claimed' => false ) );
			}
			$order = wc_get_order( $order->get_id() ); // Fresh copy after taking the lock.
			if ( (int) $order->get_meta( '_linus_bon_printed' ) ) {
				delete_option( $lock );
				wp_send_json_success( array( 'claimed' => false ) );
			}
		}
		$order->update_meta_data( '_linus_bon_printed', time() );
		$order->save();
		if ( $claim ) {
			$order->add_order_note( linus_at( 'Bon automatisch gedruckt (Küchen-Bildschirm).', 'Bon printed automatically (kitchen screen).' ) );
			delete_option( 'linus_kprint_' . $order->get_id() );
		}
		wp_send_json_success( array( 'claimed' => true ) );
	}
);

/* -------------------------------------------------------------------------
 * Links for staff.
 * ---------------------------------------------------------------------- */
add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( ! linus_kitchen_can() ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'linus-kitchen',
				'title' => '<span class="ab-icon dashicons dashicons-printer" style="top:2px"></span><span class="ab-label">' . esc_html( linus_at( 'Küchen-Bildschirm', 'Kitchen screen' ) ) . '</span>',
				'href'  => linus_kitchen_url(),
				'meta'  => array( 'target' => '_blank' ),
			)
		);
	},
	90
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'woocommerce',
			linus_at( 'Küchen-Bildschirm', 'Kitchen screen' ),
			linus_at( 'Küchen-Bildschirm (Auto-Druck)', 'Kitchen screen (auto print)' ),
			'manage_woocommerce',
			'linus-kitchen',
			function () {
				wp_safe_redirect( linus_kitchen_url() );
				exit;
			},
			1
		);
	},
	60
);
// The submenu callback runs after headers are sent, so redirect before the page renders.
add_action(
	'load-woocommerce_page_linus-kitchen',
	function () {
		wp_safe_redirect( linus_kitchen_url() );
		exit;
	}
);

/* -------------------------------------------------------------------------
 * The screen itself.
 * ---------------------------------------------------------------------- */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['linus_kitchen'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( linus_kitchen_url() ) );
			exit;
		}
		if ( ! linus_kitchen_can() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
		linus_kitchen_render();
		exit;
	},
	4
);

function linus_kitchen_render() {
	$en   = linus_admin_en();
	$t    = array(
		'title'      => linus_at( 'Küchen-Bildschirm', 'Kitchen screen' ),
		'start'      => linus_at( 'Starten', 'Start' ),
		'startHint'  => linus_at( 'Tippe auf Starten, damit Ton, Bildschirm-wach und Auto-Druck funktionieren. Diese Seite einfach offen lassen.', 'Tap Start so sound, keep-awake and auto print work. Then just leave this page open.' ),
		'auto'       => linus_at( 'Auto-Druck', 'Auto print' ),
		'sound'      => linus_at( 'Ton', 'Sound' ),
		'test'       => linus_at( 'Testton', 'Test sound' ),
		'live'       => linus_at( 'Live', 'Live' ),
		'offline'    => linus_at( 'Keine Verbindung – versuche erneut …', 'No connection – retrying …' ),
		'empty'      => linus_at( 'Keine offenen Bestellungen. Neue Bestellungen erscheinen hier automatisch.', 'No open orders. New orders appear here automatically.' ),
		'new'        => linus_at( 'NEU', 'NEW' ),
		'printed'    => linus_at( 'Gedruckt', 'Printed' ),
		'notPrinted' => linus_at( 'Nicht gedruckt', 'Not printed' ),
		'printing'   => linus_at( 'Druckt …', 'Printing …' ),
		'reprint'    => linus_at( 'Bon drucken', 'Print bon' ),
		'open'       => linus_at( 'Bestellung öffnen', 'Open order' ),
		'pickup'     => linus_at( 'Abholung', 'Pickup' ),
		'delivery'   => linus_at( 'Lieferung', 'Delivery' ),
		'cash'       => linus_at( 'Bar kassieren', 'Collect cash' ),
		'paid'       => linus_at( 'Bezahlt', 'Paid' ),
		'note'       => linus_at( 'Hinweis', 'Note' ),
		'lastCheck'  => linus_at( 'Zuletzt geprüft', 'Last checked' ),
		'help'       => linus_at( 'Tipp: Auf Android öffnet sich bei jeder neuen Bestellung der Druckdialog mit dem Bon – einmal auf „Drucken“ tippen. Auf einem Windows-PC druckt Chrome ganz ohne Klick, wenn es mit --kiosk-printing gestartet wird.', 'Tip: on Android the print dialog opens with the bon for every new order – tap “Print” once. On a Windows PC, Chrome prints with no click at all when started with --kiosk-printing.' ),
	);
	$cfg = array(
		'ajax'   => admin_url( 'admin-ajax.php' ),
		'nonce'  => wp_create_nonce( 'linus_kitchen' ),
		'poll'   => 8000,
		't'      => $t,
	);
	?><!doctype html>
<html lang="<?php echo $en ? 'en' : 'de'; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#31090a">
<title><?php echo esc_html( $t['title'] . ' – ' . linus_business()['name'] ); ?></title>
<?php if ( function_exists( 'linus_favicon_tags' ) ) { linus_favicon_tags(); } ?>
<style>
	:root { --bg: #31090a; --card: #551e21; --line: rgba(255,255,255,.1); --text: #ffffff; --muted: #ead3c9; --gold: #ffb899; --gold-text: #ffb899; --ok: #3fb950; --bad: #f85149; }
	* { box-sizing: border-box; }
	html, body { margin: 0; background: var(--bg); color: var(--text); font: 16px/1.4 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
	.bar { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px; padding: 12px 16px; background: rgba(13,10,7,.95); border-bottom: 1px solid var(--line); }
	.bar h1 { font-size: 20px; margin: 0; flex: 1 1 auto; }
	.status { display: inline-flex; align-items: center; gap: 8px; color: var(--muted); font-size: 14px; }
	.dot { width: 12px; height: 12px; border-radius: 50%; background: var(--muted); }
	.status.live .dot { background: var(--ok); box-shadow: 0 0 0 0 rgba(63,185,80,.6); animation: pulse 2s infinite; }
	.status.off .dot { background: var(--bad); }
	@keyframes pulse { 70% { box-shadow: 0 0 0 10px rgba(63,185,80,0); } 100% { box-shadow: 0 0 0 0 rgba(63,185,80,0); } }
	.toggle { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px; border: 1px solid var(--line); background: transparent; color: var(--text); font: inherit; font-weight: 600; cursor: pointer; }
	.toggle[aria-pressed="true"] { border-color: var(--gold); color: var(--gold-text); }
	.toggle[aria-pressed="false"] { color: var(--muted); text-decoration: line-through; }
	.btn { padding: 10px 16px; border-radius: 999px; border: 0; background: var(--gold); color: #31090a; font: inherit; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-block; }
	.btn.ghost { background: transparent; color: var(--text); border: 1px solid var(--line); font-weight: 600; }
	#orders { padding: 16px; display: grid; gap: 14px; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); align-items: start; }
	.empty { grid-column: 1 / -1; text-align: center; color: var(--muted); padding: 60px 16px; font-size: 18px; }
	.order { background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 16px; }
	.order.fresh { border-color: var(--gold); box-shadow: 0 0 0 3px rgba(255,184,153,.35); animation: flash 1s ease-in-out 6; }
	@keyframes flash { 50% { box-shadow: 0 0 0 8px rgba(246,179,36,.15); } }
	.order .top { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
	.order .no { font-size: 26px; font-weight: 800; }
	.order .time { font-size: 22px; font-weight: 700; color: var(--gold-text); }
	.tags { display: flex; flex-wrap: wrap; gap: 6px; margin: 8px 0; }
	.tag { font-size: 13px; font-weight: 700; padding: 3px 10px; border-radius: 999px; background: rgba(255,255,255,.08); }
	.tag.new { background: var(--gold); color: #31090a; }
	.tag.cash { background: rgba(248,81,73,.2); color: #ffb3ad; }
	.tag.ok { background: rgba(63,185,80,.18); color: #8fe19c; }
	.tag.warn { background: rgba(248,81,73,.2); color: #ffb3ad; }
	.who { font-weight: 700; font-size: 18px; }
	.addr, .phone { color: var(--muted); }
	ul { margin: 10px 0; padding-left: 18px; }
	li { margin: 2px 0; font-size: 17px; }
	.note { background: rgba(255,184,153,.18); border-left: 3px solid var(--gold); padding: 6px 10px; margin: 8px 0; white-space: pre-wrap; }
	.total { font-size: 20px; font-weight: 800; margin: 8px 0; }
	.actions { display: flex; flex-wrap: wrap; gap: 8px; }
	.overlay { position: fixed; inset: 0; z-index: 5; display: grid; place-items: center; background: rgba(13,10,7,.96); padding: 24px; text-align: center; }
	.overlay[hidden] { display: none; }
	.overlay .btn { font-size: 22px; padding: 18px 48px; }
	.overlay p { color: var(--muted); max-width: 460px; margin: 18px auto 0; }
	.help { color: var(--muted); font-size: 13px; padding: 0 16px 24px; }
	#print-area { display: none; }
	@media print {
		.bar, #orders, .overlay, .help { display: none !important; }
		html, body { background: #fff !important; }
		#print-area { display: block; }
	}
</style>
<style id="bon-css"></style>
<style id="page-size">@page { size: 80mm 300mm; margin: 0; }</style>
</head>
<body>
<div class="bar">
	<h1><?php echo esc_html( $t['title'] ); ?></h1>
	<span class="status" id="status"><span class="dot"></span><span id="status-text">…</span></span>
	<button type="button" class="toggle" id="t-auto" aria-pressed="true">🖨 <?php echo esc_html( $t['auto'] ); ?></button>
	<button type="button" class="toggle" id="t-sound" aria-pressed="true">🔔 <?php echo esc_html( $t['sound'] ); ?></button>
	<button type="button" class="btn ghost" id="test-sound"><?php echo esc_html( $t['test'] ); ?></button>
	<a class="btn ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders' ) ); ?>">WooCommerce</a>
</div>
<div id="orders"><div class="empty"><?php echo esc_html( $t['empty'] ); ?></div></div>
<p class="help"><?php echo esc_html( $t['help'] ); ?></p>
<div id="print-area"></div>

<div class="overlay" id="overlay">
	<div>
		<button type="button" class="btn" id="start">▶ <?php echo esc_html( $t['start'] ); ?></button>
		<p><?php echo esc_html( $t['startHint'] ); ?></p>
	</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
	var C = <?php echo wp_json_encode( $cfg ); ?>;
	var T = C.t;
	var $ = function (id) { return document.getElementById(id); };
	var store = {
		get: function (k, d) { try { var v = localStorage.getItem('linus_kitchen_' + k); return v === null ? d : v === '1'; } catch (e) { return d; } },
		set: function (k, v) { try { localStorage.setItem('linus_kitchen_' + k, v ? '1' : '0'); } catch (e) {} }
	};
	var autoPrint = store.get('auto', true);
	var sound = store.get('sound', true);
	var known = null;          // order ids seen so far (null until the first poll)
	var fresh = {};            // ids to highlight
	var queue = [];            // ids waiting to print
	var printing = false;
	var orders = {};
	var audio = null;
	var wakeLock = null;

	function setToggle(btn, on) { btn.setAttribute('aria-pressed', String(on)); }
	setToggle($('t-auto'), autoPrint);
	setToggle($('t-sound'), sound);
	$('t-auto').addEventListener('click', function () { autoPrint = !autoPrint; store.set('auto', autoPrint); setToggle(this, autoPrint); if (autoPrint) { poll(); } });
	$('t-sound').addEventListener('click', function () { sound = !sound; store.set('sound', sound); setToggle(this, sound); });
	$('test-sound').addEventListener('click', function () { chime(true); });

	/* ---- Sound: a "ding dong" doorbell, made in the browser, no audio file needed. ---- */
	function chime(force) {
		if (!sound && !force) { return; }
		try {
			audio = audio || new (window.AudioContext || window.webkitAudioContext)();
			if (audio.state === 'suspended') { audio.resume(); }
			var out = audio.createGain();
			out.gain.value = 1.5; // Loud, but still below clipping.
			out.connect(audio.destination);
			var t0 = audio.currentTime + 0.05;
			// Ding (E5) – dong (C5), played twice so it is heard in a busy kitchen. Each note is a
			// soft bell: the tone plus two quieter overtones that fade out slowly.
			[[659.25, 0], [523.25, 0.6], [659.25, 1.9], [523.25, 2.5]].forEach(function (note) {
				[[1, 0.55], [2, 0.15], [3, 0.06]].forEach(function (h) {
					var o = audio.createOscillator(), g = audio.createGain(), at = t0 + note[1];
					o.type = 'sine';
					o.frequency.value = note[0] * h[0];
					g.gain.setValueAtTime(0.0001, at);
					g.gain.exponentialRampToValueAtTime(h[1], at + 0.012);
					g.gain.exponentialRampToValueAtTime(0.0001, at + 1.6);
					o.connect(g); g.connect(out);
					o.start(at); o.stop(at + 1.65);
				});
			});
		} catch (e) {}
		if (navigator.vibrate) { navigator.vibrate([300, 150, 300]); }
	}

	/* ---- Keep the screen on while this page is open. ---- */
	function keepAwake() {
		if (!('wakeLock' in navigator) || document.visibilityState !== 'visible') { return; }
		navigator.wakeLock.request('screen').then(function (l) { wakeLock = l; }).catch(function () {});
	}
	document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { keepAwake(); poll(); } });

	/* ---- Server calls ---- */
	function post(action, data) {
		var body = new URLSearchParams(Object.assign({ action: action, nonce: C.nonce }, data || {}));
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: body }).then(function (r) {
			if (!r.ok) { throw new Error(r.status); }
			return r.json();
		});
	}

	var timer = null;
	function poll() {
		clearTimeout(timer);
		post('linus_kitchen_poll').then(function (res) {
			if (!res || !res.success) { throw new Error('bad'); }
			$('status').className = 'status live';
			$('status-text').textContent = T.live + ' · ' + T.lastCheck + ' ' + res.data.now;
			handle(res.data.orders);
		}).catch(function () {
			$('status').className = 'status off';
			$('status-text').textContent = T.offline;
		}).then(function () { timer = setTimeout(poll, C.poll); });
	}

	function handle(list) {
		var firstRun = known === null;
		var ring = false;
		known = known || {};
		orders = {};
		list.forEach(function (o) {
			orders[o.id] = o;
			if (!known[o.id]) {
				known[o.id] = true;
				if (!firstRun || o.auto) { fresh[o.id] = true; ring = true; }
			}
			if (autoPrint && o.auto && !o.printed && queue.indexOf(o.id) < 0) { queue.push(o.id); }
		});
		render();
		if (ring) { chime(); }
		next();
	}

	/* ---- List ---- */
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function render() {
		var ids = Object.keys(orders).sort(function (a, b) { return b - a; });
		if (!ids.length) { $('orders').innerHTML = '<div class="empty">' + esc(T.empty) + '</div>'; return; }
		$('orders').innerHTML = ids.map(function (id) {
			var o = orders[id];
			var state = queue.indexOf(o.id) >= 0 ? '<span class="tag">' + esc(T.printing) + '</span>'
				: (o.printed ? '<span class="tag ok">✓ ' + esc(T.printed) + '</span>' : '<span class="tag warn">' + esc(T.notPrinted) + '</span>');
			return '<article class="order' + (fresh[o.id] ? ' fresh' : '') + '">' +
				'<div class="top"><span class="no">#' + esc(o.number) + '</span><span class="time">' + esc(o.time) + '</span></div>' +
				'<div class="tags">' + (fresh[o.id] ? '<span class="tag new">' + esc(T['new']) + '</span>' : '') +
				'<span class="tag">' + esc(o.pickup ? T.pickup : T.delivery) + '</span>' +
				'<span class="tag ' + (o.cash ? 'cash' : 'ok') + '">' + esc(o.cash ? T.cash : T.paid) + '</span>' + state + '</div>' +
				'<div class="who">' + esc(o.name) + '</div>' +
				(o.phone ? '<div class="phone">' + esc(o.phone) + '</div>' : '') +
				(o.address ? '<div class="addr">' + esc(o.address) + '</div>' : '') +
				'<ul>' + o.items.map(function (i) { return '<li>' + esc(i) + '</li>'; }).join('') + '</ul>' +
				(o.note ? '<div class="note"><strong>' + esc(T.note) + ':</strong> ' + esc(o.note) + '</div>' : '') +
				'<div class="total">EUR ' + esc(o.total) + '</div>' +
				'<div class="actions"><button type="button" class="btn" data-print="' + o.id + '">🖨 ' + esc(T.reprint) + '</button>' +
				'<a class="btn ghost" target="_blank" href="' + esc(o.edit) + '">' + esc(T.open) + '</a></div>' +
				'</article>';
		}).join('');
	}
	$('orders').addEventListener('click', function (e) {
		var b = e.target.closest('[data-print]');
		if (!b) { return; }
		var id = +b.getAttribute('data-print');
		delete fresh[id];
		printBon(orders[id], false);
	});

	/* ---- Printing ---- */
	function next() {
		if (printing || !queue.length || !autoPrint) { return; }
		var id = queue[0];
		var o = orders[id];
		if (!o) { queue.shift(); next(); return; }
		printing = true;
		post('linus_kitchen_printed', { order: id, claim: 1 }).then(function (res) {
			if (res && res.success && res.data.claimed) { return printBon(o, true); }
			o.printed = true; // Another screen printed it already.
		}).catch(function () {}).then(function () {
			queue.shift();
			printing = false;
			render();
			setTimeout(next, 1500);
		});
	}

	/**
	 * Load the bon page, put its receipt into #print-area and print this page. Printing the
	 * top page (not an iframe) is what works reliably on Android Chrome.
	 */
	function printBon(o, auto) {
		return fetch(o.bon, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
			var doc = new DOMParser().parseFromString(html, 'text/html');
			var receipt = doc.querySelector('.receipt');
			if (!receipt) { throw new Error('no receipt'); }
			var css = doc.querySelector('head style') ? doc.querySelector('head style').textContent : '';
			var area = $('print-area');
			area.innerHTML = '';
			area.appendChild(document.importNode(receipt, true));
			var qr = area.querySelector('[data-qr]');
			if (qr && window.QRCode) { new QRCode(qr, { text: qr.getAttribute('data-qr'), width: 240, height: 240, correctLevel: QRCode.CorrectLevel.M }); }
			return new Promise(function (resolve) {
				// Size the paper the same way the bon page does: 80 mm wide, as long as the receipt.
				area.style.display = 'block';
				area.style.position = 'absolute';
				area.style.left = '-10000px';
				area.style.width = '400px'; // Room for the full 80 mm receipt, as on the bon page.
				// Measure with the bon's own fonts; this all runs before the next paint, so the
				// screen never shows the bon styles.
				$('bon-css').textContent = css;
				var mm = Math.ceil(area.querySelector('.receipt').scrollHeight * 25.4 / 96 * 1.1) + 8;
				$('bon-css').textContent = '@media print {' + css + '}';
				area.removeAttribute('style');
				$('page-size').textContent = '@page { size: 80mm ' + mm + 'mm; margin: 0; }';
				setTimeout(function () {
					var done = false;
					var finish = function () { if (done) { return; } done = true; window.removeEventListener('afterprint', finish); resolve(); };
					window.addEventListener('afterprint', finish);
					window.print();
					// Desktop print() blocks until done; Android returns at once and fires
					// afterprint later. Never wait forever.
					setTimeout(finish, 60000);
				}, 300);
			}).then(function () {
				if (!auto) { post('linus_kitchen_printed', { order: o.id }).catch(function () {}); }
				o.printed = true;
			});
		}).catch(function () { if (!auto) { window.open(o.bon + '&autoprint=1', '_blank'); } });
	}

	/* ---- Start ---- */
	$('start').addEventListener('click', function () {
		$('overlay').hidden = true;
		chime(true);
		keepAwake();
		poll();
	});
})();
</script>
</body>
</html>
	<?php
}
