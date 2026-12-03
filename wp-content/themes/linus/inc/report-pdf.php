<?php
/**
 * PDF layout of the sales report (see inc/sales-report.php). Loaded only when a PDF is built.
 */

defined( 'ABSPATH' ) || exit;

class Linus_Report_PDF extends FPDF {

	const INK   = array( 29, 19, 5 );
	const GOLD  = array( 246, 179, 36 );
	const CASH  = array( 46, 125, 50 );
	const CARD  = array( 21, 101, 192 );
	const MUTED = array( 110, 104, 96 );
	const ZEBRA = array( 250, 246, 238 );

	/** @var array */
	public $r = array();
	/** @var bool */
	public $is_receipt = false;

	/** UTF-8 → Windows-1252 for the core fonts (€, ä, ö, ü, ß all exist there). */
	public static function t( $s ) {
		$s   = (string) $s;
		$out = function_exists( 'iconv' ) ? @iconv( 'UTF-8', 'windows-1252//TRANSLIT', $s ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return false === $out ? mb_convert_encoding( $s, 'Windows-1252', 'UTF-8' ) : $out;
	}

	public static function money( $n ) {
		return linus_report_money( $n );
	}

	private function color( array $rgb, $what = 'text' ) {
		if ( 'fill' === $what ) {
			$this->SetFillColor( $rgb[0], $rgb[1], $rgb[2] );
		} elseif ( 'draw' === $what ) {
			$this->SetDrawColor( $rgb[0], $rgb[1], $rgb[2] );
		} else {
			$this->SetTextColor( $rgb[0], $rgb[1], $rgb[2] );
		}
	}

	/** Cuts text so it fits into $w mm. */
	private function fit( $text, $w ) {
		$text = self::t( $text );
		if ( $this->GetStringWidth( $text ) <= $w - 2 ) {
			return $text;
		}
		while ( strlen( $text ) > 1 && $this->GetStringWidth( $text . "\x85" ) > $w - 2 ) {
			$text = substr( $text, 0, -1 );
		}
		return rtrim( $text ) . "\x85";
	}

	private function txt( $w, $h, $text, $align = 'L', $fill = false, $border = 0, $ln = 0 ) {
		$this->Cell( $w, $h, $this->fit( $text, $w ), $border, $ln, $align, $fill );
	}

	/* ------------------------------------------------------------------ A4 */

	public function Header() {
		if ( $this->is_receipt ) {
			return;
		}
		$b = linus_business();
		$this->color( self::GOLD, 'fill' );
		$this->Rect( 0, 0, 210, 4, 'F' );

		$this->SetXY( 15, 11 );
		$this->SetFont( 'Helvetica', 'B', 17 );
		$this->color( self::INK );
		$this->Cell( 90, 8, self::t( $b['legal_name'] ) );
		$this->SetFont( 'Helvetica', 'B', 13 );
		$this->Cell( 90, 8, self::t( linus_report_title( $this->r ) ), 0, 1, 'R' );

		$this->SetX( 15 );
		$this->SetFont( 'Helvetica', '', 8.5 );
		$this->color( self::MUTED );
		$line = $b['street'] . ' · ' . $b['zip'] . ' ' . $b['city'] . ' · Tel. ' . $b['phone_display'];
		$this->Cell( 110, 5, self::t( $line ) );
		$this->Cell( 70, 5, self::t( linus_at( 'Erstellt: ', 'Created: ' ) . wp_date( 'd.m.Y H:i', null, new DateTimeZone( 'Europe/Berlin' ) ) ), 0, 1, 'R' );
		if ( $b['tax_number'] ) {
			$this->SetX( 15 );
			$this->Cell( 110, 4.5, self::t( 'Steuernummer: ' . $b['tax_number'] ), 0, 1 );
		}
		$this->color( self::GOLD, 'draw' );
		$this->SetLineWidth( 0.6 );
		$this->Line( 15, $this->GetY() + 2, 195, $this->GetY() + 2 );
		$this->SetLineWidth( 0.2 );
		$this->SetY( $this->GetY() + 7 );
	}

	public function Footer() {
		if ( $this->is_receipt ) {
			return;
		}
		$this->SetY( -13 );
		$this->SetFont( 'Helvetica', '', 7.5 );
		$this->color( self::MUTED );
		$this->Cell( 120, 5, self::t( preg_replace( '#^https?://#', '', home_url() ) . ' · ' . linus_at( 'Interner Umsatzbericht aus dem Online-Shop, kein TSE-Kassenabschluss.', 'Internal sales report from the online shop, not a TSE cash register closing.' ) ) );
		$this->Cell( 60, 5, self::t( linus_at( 'Seite ', 'Page ' ) . $this->PageNo() . ' / {nb}' ), 0, 0, 'R' );
	}

	private function section( $title ) {
		if ( $this->GetY() > $this->PageBreakTrigger - 30 ) {
			$this->AddPage();
		}
		$this->Ln( 3 );
		$this->SetFont( 'Helvetica', 'B', 11 );
		$this->color( self::INK );
		$this->Cell( 0, 7, self::t( $title ), 0, 1 );
	}

	/**
	 * @param array $cols  [ [ title, width, align ], … ]
	 * @param array $rows  rows of cell texts
	 * @param array $foot  optional bold total row
	 */
	private function table( array $cols, array $rows, array $foot = array() ) {
		$h      = 5.8;
		$header = function () use ( $cols, $h ) {
			$this->SetFont( 'Helvetica', 'B', 8.5 );
			$this->color( self::INK, 'fill' );
			$this->SetTextColor( 255, 255, 255 );
			foreach ( $cols as $c ) {
				$this->txt( $c[1], $h, $c[0], $c[2] ?? 'L', true );
			}
			$this->Ln();
		};
		$header();
		$this->SetFont( 'Helvetica', '', 9 );
		$i = 0;
		foreach ( $rows as $row ) {
			if ( $this->GetY() + $h > $this->PageBreakTrigger ) {
				$this->AddPage();
				$header();
				$this->SetFont( 'Helvetica', '', 9 );
			}
			$this->color( self::ZEBRA, 'fill' );
			$this->color( self::INK );
			foreach ( $cols as $k => $c ) {
				$cell = $row[ $k ] ?? '';
				if ( is_array( $cell ) ) { // [ text, rgb ] coloured text.
					$this->color( $cell[1] );
					$this->txt( $c[1], $h, $cell[0], $c[2] ?? 'L', 1 === $i % 2 );
					$this->color( self::INK );
				} else {
					$this->txt( $c[1], $h, $cell, $c[2] ?? 'L', 1 === $i % 2 );
				}
			}
			$this->Ln();
			++$i;
		}
		if ( $foot ) {
			$this->SetFont( 'Helvetica', 'B', 9.5 );
			$this->color( self::INK, 'draw' );
			$this->Line( $this->GetX(), $this->GetY(), $this->GetX() + array_sum( array_column( $cols, 1 ) ), $this->GetY() );
			foreach ( $cols as $k => $c ) {
				$this->txt( $c[1], $h + 0.5, $foot[ $k ] ?? '', $c[2] ?? 'L' );
			}
			$this->Ln();
		}
	}

	private function kpi( $x, $y, $w, $label, $value, $sub, array $accent ) {
		$this->color( array( 252, 250, 246 ), 'fill' );
		$this->color( array( 225, 218, 205 ), 'draw' );
		$this->Rect( $x, $y, $w, 24, 'DF' );
		$this->color( $accent, 'fill' );
		$this->Rect( $x, $y, 1.6, 24, 'F' );
		$this->SetXY( $x + 5, $y + 3 );
		$this->SetFont( 'Helvetica', 'B', 7.5 );
		$this->color( self::MUTED );
		$this->Cell( $w - 7, 4, self::t( mb_strtoupper( $label ) ) );
		$this->SetXY( $x + 5, $y + 8 );
		$this->SetFont( 'Helvetica', 'B', 17 );
		$this->color( self::INK );
		$this->Cell( $w - 7, 8, self::t( $value ) );
		$this->SetXY( $x + 5, $y + 17 );
		$this->SetFont( 'Helvetica', '', 8.5 );
		$this->color( self::MUTED );
		$this->Cell( $w - 7, 4, self::t( $sub ) );
	}

	public function a4( array $r ) {
		$this->r = $r;
		$this->AliasNbPages();
		$this->SetMargins( 15, 15, 15 );
		$this->SetAutoPageBreak( true, 18 );
		$this->AddPage();
		$m      = array( __CLASS__, 'money' );
		$orders = fn( $n ) => sprintf( linus_at( '%d Bestellungen', '%d orders' ), $n );
		$share  = fn( $v ) => $r['total'] > 0 ? round( $v / $r['total'] * 100 ) . ' %' : '0 %';

		// Cash vs card: the two numbers the owner asks for first.
		$y = $this->GetY();
		$this->kpi( 15, $y, 88.5, linus_at( 'Bar', 'Cash' ), $m( $r['cats']['cash']['total'] ), $orders( $r['cats']['cash']['count'] ) . ' · ' . $share( $r['cats']['cash']['total'] ), self::CASH );
		$this->kpi( 106.5, $y, 88.5, linus_at( 'Karte / Online', 'Card / online' ), $m( $r['cats']['card']['total'] ), $orders( $r['cats']['card']['count'] ) . ' · ' . $share( $r['cats']['card']['total'] ), self::CARD );
		$y += 27;
		$this->kpi( 15, $y, 58, linus_at( 'Umsatz gesamt', 'Total sales' ), $m( $r['total'] ), $orders( $r['count'] ), self::GOLD );
		$this->kpi( 76, $y, 58, linus_at( 'Ø Bestellwert', 'Average order' ), $m( $r['avg'] ), linus_at( 'pro Bestellung', 'per order' ), self::GOLD );
		$this->kpi( 137, $y, 58, linus_at( 'Lieferung / Abholung', 'Delivery / pickup' ), $r['modes']['delivery']['count'] . ' / ' . $r['modes']['pickup']['count'], $m( $r['modes']['delivery']['total'] ) . ' / ' . $m( $r['modes']['pickup']['total'] ), self::GOLD );
		$this->SetY( $y + 27 );

		if ( ! $r['count'] ) {
			$this->Ln( 4 );
			$this->SetFont( 'Helvetica', '', 11 );
			$this->color( self::MUTED );
			$this->Cell( 0, 8, self::t( linus_at( 'Keine Bestellungen in diesem Zeitraum.', 'No orders in this period.' ) ), 0, 1 );
		}

		// By payment method.
		$this->section( linus_at( 'Nach Zahlungsart', 'By payment method' ) );
		$rows = array();
		foreach ( $r['methods'] as $row ) {
			$rows[] = array( $row['title'], array( linus_report_category_label( $row['cat'] ), 'cash' === $row['cat'] ? self::CASH : self::CARD ), $row['count'], $m( $row['total'] ) );
		}
		foreach ( array( 'cash', 'card' ) as $cat ) {
			$rows[] = array( linus_at( 'Summe ', 'Subtotal ' ) . linus_report_category_label( $cat ), array( linus_report_category_label( $cat ), 'cash' === $cat ? self::CASH : self::CARD ), $r['cats'][ $cat ]['count'], $m( $r['cats'][ $cat ]['total'] ) );
		}
		$this->table(
			array( array( linus_at( 'Zahlungsart', 'Payment method' ), 85 ), array( linus_at( 'Kategorie', 'Category' ), 40 ), array( linus_at( 'Anzahl', 'Orders' ), 22, 'R' ), array( linus_at( 'Betrag', 'Amount' ), 33, 'R' ) ),
			$rows,
			array( linus_at( 'Gesamt', 'Total' ), '', $r['count'], $m( $r['total'] ) )
		);

		// Delivery / pickup + adjustments.
		$this->section( linus_at( 'Lieferung / Abholung', 'Delivery / pickup' ) );
		$this->table(
			array( array( '', 125 ), array( linus_at( 'Anzahl', 'Orders' ), 22, 'R' ), array( linus_at( 'Betrag', 'Amount' ), 33, 'R' ) ),
			array(
				array( linus_at( 'Lieferung', 'Delivery' ), $r['modes']['delivery']['count'], $m( $r['modes']['delivery']['total'] ) ),
				array( linus_at( 'Abholung', 'Pickup' ), $r['modes']['pickup']['count'], $m( $r['modes']['pickup']['total'] ) ),
				array( linus_at( 'davon Liefergebühren', 'of which delivery fees' ), '', $m( $r['shipping'] ) ),
				array( linus_at( 'Erstattungen (bereits abgezogen)', 'Refunds (already deducted)' ), '', $m( -$r['refunds'] ) ),
				array( linus_at( 'Storniert / fehlgeschlagen (nicht im Umsatz)', 'Cancelled / failed (not in sales)' ), $r['void']['count'], $m( $r['void']['total'] ) ),
			)
		);

		// VAT.
		if ( $r['vat'] ) {
			$this->section( linus_at( 'MwSt.-Übersicht', 'VAT overview' ) );
			$rows = array();
			$sum  = array( 0, 0, 0 );
			foreach ( $r['vat'] as $rate => $v ) {
				$rows[] = array( $rate . ' %', $m( $v['net'] ), $m( $v['tax'] ), $m( $v['gross'] ) );
				$sum[0] += $v['net'];
				$sum[1] += $v['tax'];
				$sum[2] += $v['gross'];
			}
			$this->table(
				array( array( linus_at( 'Steuersatz', 'Rate' ), 72 ), array( linus_at( 'Netto', 'Net' ), 36, 'R' ), array( linus_at( 'MwSt.', 'VAT' ), 36, 'R' ), array( linus_at( 'Brutto', 'Gross' ), 36, 'R' ) ),
				$rows,
				array( linus_at( 'Gesamt', 'Total' ) . ( $r['refunds'] > 0 ? linus_at( ' (vor Erstattungen)', ' (before refunds)' ) : '' ), $m( $sum[0] ), $m( $sum[1] ), $m( $sum[2] ) )
			);
		}

		// Per day (ranges only).
		if ( ! $r['single'] && $r['days'] ) {
			$this->section( linus_at( 'Nach Tag', 'By day' ) );
			$rows = array();
			foreach ( $r['days'] as $day => $d ) {
				$rows[] = array( wp_date( 'D, d.m.Y', strtotime( $day . ' 12:00' ) ), $d['count'], array( $m( $d['cash'] ), self::CASH ), array( $m( $d['card'] ), self::CARD ), $m( $d['total'] ) );
			}
			$this->table(
				array( array( linus_at( 'Datum', 'Date' ), 52 ), array( linus_at( 'Bestellungen', 'Orders' ), 28, 'R' ), array( linus_at( 'Bar', 'Cash' ), 33, 'R' ), array( linus_at( 'Karte / Online', 'Card / online' ), 34, 'R' ), array( linus_at( 'Gesamt', 'Total' ), 33, 'R' ) ),
				$rows,
				array( linus_at( 'Gesamt', 'Total' ), $r['count'], $m( $r['cats']['cash']['total'] ), $m( $r['cats']['card']['total'] ), $m( $r['total'] ) )
			);
		}

		// Every order.
		if ( $r['rows'] ) {
			$this->section( linus_at( 'Bestellungen', 'Orders' ) );
			$rows = array();
			foreach ( $r['rows'] as $o ) {
				$rows[] = array(
					$o['time'],
					'#' . $o['number'],
					$o['customer'],
					'pickup' === $o['mode'] ? linus_at( 'Abholung', 'Pickup' ) : linus_at( 'Lieferung', 'Delivery' ),
					array( $o['method'], 'cash' === $o['cat'] ? self::CASH : self::CARD ),
					$m( $o['total'] ) . ( $o['refunded'] > 0 ? '*' : '' ),
				);
			}
			$this->table(
				array( array( linus_at( 'Zeit', 'Time' ), $r['single'] ? 16 : 24 ), array( linus_at( 'Nr.', 'No.' ), 18 ), array( linus_at( 'Kunde', 'Customer' ), $r['single'] ? 54 : 46 ), array( linus_at( 'Art', 'Type' ), 22 ), array( linus_at( 'Zahlung', 'Payment' ), 42 ), array( linus_at( 'Betrag', 'Amount' ), 28, 'R' ) ),
				$rows,
				array( linus_at( 'Gesamt', 'Total' ), '', '', '', '', $m( $r['total'] ) )
			);
			if ( $r['refunds'] > 0 ) {
				$this->SetFont( 'Helvetica', '', 7.5 );
				$this->color( self::MUTED );
				$this->Cell( 0, 5, self::t( linus_at( '* nach Teilerstattung', '* after partial refund' ) ), 0, 1 );
			}
		}

		// Top dishes.
		if ( $r['items'] ) {
			$this->section( linus_at( 'Meistverkaufte Artikel', 'Best-selling items' ) );
			$rows = array();
			foreach ( $r['items'] as $name => $it ) {
				$rows[] = array( $name, $it['qty'] . 'x', $m( $it['total'] ) );
			}
			$this->table( array( array( linus_at( 'Artikel', 'Item' ), 125 ), array( linus_at( 'Menge', 'Qty' ), 22, 'R' ), array( linus_at( 'Umsatz', 'Sales' ), 33, 'R' ) ), $rows );
		}

		// Sign-off for the daily cash count.
		if ( $this->GetY() > $this->PageBreakTrigger - 20 ) {
			$this->AddPage();
		}
		$this->Ln( 6 );
		$this->SetFont( 'Helvetica', '', 9 );
		$this->color( self::INK );
		$this->color( self::INK, 'draw' );
		$y = $this->GetY() + 8;
		$this->Line( 15, $y, 85, $y );
		$this->Line( 110, $y, 195, $y );
		$this->SetXY( 15, $y + 1 );
		$this->Cell( 70, 5, self::t( linus_at( 'Bargeld gezählt (Soll: ', 'Cash counted (expected: ' ) . $m( $r['cats']['cash']['total'] ) . ')' ) );
		$this->SetXY( 110, $y + 1 );
		$this->Cell( 85, 5, self::t( linus_at( 'Datum, Unterschrift', 'Date, signature' ) ) );
	}

	/* ---------------------------------------------------- 80 mm receipt */

	private function dashed() {
		$y = $this->GetY() + 1.5;
		$this->SetDrawColor( 0, 0, 0 );
		for ( $x = 4; $x < 76; $x += 2 ) {
			$this->Line( $x, $y, min( $x + 1, 76 ), $y );
		}
		$this->SetY( $y + 1.5 );
	}

	private function kv( $label, $value, $bold = false, $size = 9 ) {
		$this->SetFont( 'Helvetica', $bold ? 'B' : '', $size );
		$h  = $size * 0.48;
		$vw = $this->GetStringWidth( self::t( $value ) ) + 2;
		$this->txt( 72 - $vw, $h, $label );
		$this->Cell( $vw, $h, self::t( $value ), 0, 1, 'R' );
	}

	public function receipt( array $r ) {
		$this->r          = $r;
		$this->is_receipt = true;
		$this->SetMargins( 4, 4, 4 );
		$this->SetAutoPageBreak( false );
		$this->AddPage();
		$this->SetTextColor( 0, 0, 0 );
		$m = array( __CLASS__, 'money' );
		$b = linus_business();

		$this->SetFont( 'Helvetica', 'B', 13 );
		$this->Cell( 72, 6, self::t( $b['legal_name'] ), 0, 1, 'C' );
		$this->SetFont( 'Helvetica', '', 8.5 );
		$this->Cell( 72, 4, self::t( $b['street'] . ', ' . $b['zip'] . ' ' . $b['city'] ), 0, 1, 'C' );
		if ( $b['tax_number'] ) {
			$this->Cell( 72, 4, self::t( 'St.-Nr. ' . $b['tax_number'] ), 0, 1, 'C' );
		}
		$this->Ln( 2 );
		$this->SetFont( 'Helvetica', 'B', 14 );
		$this->Cell( 72, 7, self::t( $r['single'] ? linus_at( 'TAGESABSCHLUSS', 'DAY CLOSING' ) : linus_at( 'UMSATZBERICHT', 'SALES REPORT' ) ), 0, 1, 'C' );
		$this->SetFont( 'Helvetica', 'B', 10 );
		$this->Cell( 72, 5, self::t( $r['single'] ? $r['from']->format( 'd.m.Y' ) : $r['from']->format( 'd.m.Y' ) . ' – ' . $r['to']->format( 'd.m.Y' ) ), 0, 1, 'C' );
		$this->SetFont( 'Helvetica', '', 8 );
		$this->Cell( 72, 4, self::t( linus_at( 'Erstellt: ', 'Created: ' ) . wp_date( 'd.m.Y H:i', null, new DateTimeZone( 'Europe/Berlin' ) ) ), 0, 1, 'C' );
		$this->dashed();

		$this->kv( linus_at( 'UMSATZ GESAMT', 'TOTAL SALES' ), $m( $r['total'] ), true, 12 );
		$this->kv( linus_at( 'Bestellungen', 'Orders' ), (string) $r['count'] );
		$this->kv( linus_at( 'Ø Bestellwert', 'Average order' ), $m( $r['avg'] ) );
		$this->dashed();

		// The two boxes: cash in the drawer, card/online already paid.
		foreach ( array( 'cash', 'card' ) as $cat ) {
			$y = $this->GetY() + 1;
			$this->SetLineWidth( 0.5 );
			$this->Rect( 4, $y, 72, 13 );
			$this->SetLineWidth( 0.2 );
			$this->SetXY( 6, $y + 1.5 );
			$this->SetFont( 'Helvetica', 'B', 11 );
			$this->Cell( 34, 5, self::t( mb_strtoupper( linus_report_category_label( $cat ) ) ) );
			$this->SetFont( 'Helvetica', 'B', 14 );
			$this->Cell( 34, 5, self::t( $m( $r['cats'][ $cat ]['total'] ) ), 0, 1, 'R' );
			$this->SetX( 6 );
			$this->SetFont( 'Helvetica', '', 8 );
			$this->Cell( 68, 5, self::t( sprintf( linus_at( '%d Bestellungen', '%d orders' ), $r['cats'][ $cat ]['count'] ) . ( 'cash' === $cat ? linus_at( ' · gehört in die Kasse', ' · belongs in the till' ) : linus_at( ' · bereits bezahlt', ' · already paid' ) ) ), 0, 1 );
			$this->SetY( $y + 14 );
		}
		$this->Ln( 1 );
		$this->SetFont( 'Helvetica', 'B', 9 );
		$this->Cell( 72, 5, self::t( linus_at( 'Nach Zahlungsart', 'By payment method' ) ), 0, 1 );
		foreach ( $r['methods'] as $row ) {
			$this->kv( $row['count'] . 'x ' . $row['title'], $m( $row['total'] ) );
		}
		$this->dashed();

		$this->kv( sprintf( linus_at( 'Lieferung (%d)', 'Delivery (%d)' ), $r['modes']['delivery']['count'] ), $m( $r['modes']['delivery']['total'] ) );
		$this->kv( sprintf( linus_at( 'Abholung (%d)', 'Pickup (%d)' ), $r['modes']['pickup']['count'] ), $m( $r['modes']['pickup']['total'] ) );
		$this->kv( linus_at( 'davon Liefergebühren', 'of which delivery fees' ), $m( $r['shipping'] ) );
		if ( $r['refunds'] > 0 ) {
			$this->kv( linus_at( 'Erstattungen (abgezogen)', 'Refunds (deducted)' ), $m( -$r['refunds'] ) );
		}
		if ( $r['void']['count'] ) {
			$this->kv( sprintf( linus_at( 'Storniert (%d, nicht gezählt)', 'Cancelled (%d, not counted)' ), $r['void']['count'] ), $m( $r['void']['total'] ) );
		}

		if ( $r['vat'] ) {
			$this->dashed();
			$this->SetFont( 'Helvetica', 'B', 9 );
			$this->Cell( 72, 5, self::t( linus_at( 'MwSt.-Übersicht', 'VAT overview' ) ), 0, 1 );
			foreach ( $r['vat'] as $rate => $v ) {
				$this->kv( $rate . ' % ' . linus_at( 'von ', 'of ' ) . $m( $v['gross'] ), $m( $v['tax'] ) );
			}
		}

		if ( $r['rows'] ) {
			$this->dashed();
			$this->SetFont( 'Helvetica', 'B', 9 );
			$this->Cell( 72, 5, self::t( linus_at( 'Bestellungen', 'Orders' ) ), 0, 1 );
			$this->SetFont( 'Helvetica', '', 8 );
			foreach ( $r['rows'] as $o ) {
				$this->txt( $r['single'] ? 10 : 19, 4, $o['time'] );
				$this->txt( 12, 4, '#' . $o['number'] );
				$this->txt( $r['single'] ? 30 : 21, 4, $o['method'] );
				$this->Cell( 20, 4, self::t( $m( $o['total'] ) ), 0, 1, 'R' );
			}
		}

		$this->dashed();
		$this->Ln( 8 );
		$this->Line( 4, $this->GetY(), 76, $this->GetY() );
		$this->SetFont( 'Helvetica', '', 8 );
		$this->Cell( 72, 4, self::t( linus_at( 'Bargeld gezählt / Unterschrift', 'Cash counted / signature' ) ), 0, 1 );
		$this->Ln( 2 );
		$this->SetFont( 'Helvetica', '', 7 );
		$this->MultiCell( 72, 3.2, self::t( linus_at( 'Interner Bericht aus dem Online-Shop, kein TSE-Kassenabschluss.', 'Internal report from the online shop, not a TSE closing.' ) ), 0, 'C' );
	}
}
