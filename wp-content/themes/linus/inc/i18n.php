<?php
/**
 * Two-language front end (Deutsch / English).
 *
 * - `?lang=en` or `?lang=de` sets a cookie and redirects back to the clean URL.
 * - The WordPress locale follows the cookie on the front end, so WooCommerce's own texts
 *   (checkout, order pages, e-mails sent during the request) switch language too.
 * - Theme texts are written in German and translated with linus_t() from the table below.
 *   Dish names and descriptions stay as on the restaurant's menu.
 */

defined( 'ABSPATH' ) || exit;

const LINUS_LANGS = array(
	'de' => array( 'label' => 'DE', 'name' => 'Deutsch', 'locale' => 'de_DE' ),
	'en' => array( 'label' => 'EN', 'name' => 'English', 'locale' => 'en_US' ),
);

function linus_lang() {
	static $lang = null;
	if ( null !== $lang ) {
		return $lang;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$requested = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '';
	$cookie    = isset( $_COOKIE['linus_lang'] ) ? sanitize_key( wp_unslash( $_COOKIE['linus_lang'] ) ) : '';
	$lang      = isset( LINUS_LANGS[ $requested ] ) ? $requested : ( isset( LINUS_LANGS[ $cookie ] ) ? $cookie : 'de' );
	return $lang;
}

function linus_is_en() {
	return 'en' === linus_lang();
}

/** Remember the choice and drop ?lang from the address. */
add_action(
	'init',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( is_admin() || wp_doing_ajax() || ! isset( $_GET['lang'] ) ) {
			return;
		}
		$lang = linus_lang();
		setcookie( 'linus_lang', $lang, time() + YEAR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), false );
		$_COOKIE['linus_lang'] = $lang;
		wp_safe_redirect( remove_query_arg( 'lang' ) );
		exit;
	},
	1
);

/** Front-end locale follows the visitor's choice; the admin keeps the site language. */
/** True for the dashboard and for AJAX / REST calls the dashboard makes (WooCommerce admin). */
function linus_is_admin_request() {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return true;
	}
	$uri     = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore
	$referer = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : ''; // phpcs:ignore
	return false !== strpos( $uri, '/wp-admin/' ) && false === strpos( $uri, 'admin-post.php' ) && false === strpos( $uri, 'admin-ajax.php' )
		|| false !== strpos( $referer, '/wp-admin/' );
}

function linus_filter_locale( $locale ) {
	if ( linus_is_admin_request() ) {
		return $locale; // The dashboard follows each user's own language (see admin bar switch).
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST && empty( $_COOKIE['linus_lang'] ) ) {
		return $locale;
	}
	return LINUS_LANGS[ linus_lang() ]['locale'];
}
add_filter( 'locale', 'linus_filter_locale', 20 );
add_filter( 'determine_locale', 'linus_filter_locale', 20 );

function linus_lang_url( $lang ) {
	return add_query_arg( 'lang', $lang );
}

/** Translate a German theme string. Unknown strings fall back to German. */
function linus_t( $de ) {
	if ( ! linus_is_en() ) {
		return $de;
	}
	$map = linus_translations();
	return $map[ $de ] ?? $de;
}

function linus_translations() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}

	$map = apply_filters(
		'linus_translations',
		array(
			// Header & navigation.
			'Zum Inhalt springen'                     => 'Skip to content',
			'Start'                                   => 'Home',
			'Speisekarte'                             => 'Menu',
			'Über uns'                                => 'About',
			'Bewertungen'                             => 'Reviews',
			'Kontakt'                                 => 'Contact',
			'Jetzt bestellen'                         => 'Order now',
			'Warenkorb öffnen'                        => 'Open cart',
			'Warenkorb schließen'                     => 'Close cart',
			'Menü öffnen'                             => 'Open menu',
			'Menü schließen'                          => 'Close menu',
			'Hauptnavigation'                         => 'Main navigation',
			'Meine Bestellungen'                      => 'My orders',
			'Bestellungen'                            => 'Orders',
			'Sprache'                                 => 'Language',
			// Linus Pizza Eck (Leipzig).
			'Bei Linus Pizza Eck in Leipzig gibt es indische, italienische, mexikanische und internationale Küche: über 40 Pizzen, Pasta, Schnitzel, Gyros und indische Currys. Frisch zubereitet und im Warmhaltebehälter zu dir geliefert.' => 'Linus Pizza Eck in Leipzig serves Indian, Italian, Mexican and international food: more than 40 pizzas, pasta, schnitzel, gyros and Indian curries. Freshly made and delivered in a heat-retaining box.',
			'Heiß &amp; frisch<br>aus Leipzig'        => 'Hot &amp; fresh<br>from Leipzig',
			'FRISCH · HEISS · LECKER · LEIPZIG · '    => 'FRESH · HOT · TASTY · LEIPZIG · ',
			'Jede Pizza mit Käse, Tomatensauce und Oregano, von Junior Ø22 cm bis zur Party-Pizza 60×40 cm.' => 'Every pizza comes with cheese, tomato sauce and oregano, from Junior Ø22 cm to the 60×40 cm party pizza.',
			'mitten in Leipzig'                       => 'in the heart of Leipzig',
			'Frisch gebackene Pizza bei Linus Pizza Eck' => 'Freshly baked pizza at Linus Pizza Eck',
			'Pizza aus dem Ofen'                      => 'Pizza from the oven',
			'Indisches Curry'                         => 'Indian curry',
			'Schnitzel mit Beilage'                   => 'Schnitzel with a side',
			'Bei Linus Pizza Eck kochen wir jeden Tag für Leipzig: knusprige Pizza, Calzone, Pasta, Schnitzel, Gyros und indische Currys wie Chicken Tikka oder Maghani Murgh. Alle Gerichte werden nach deiner Bestellung frisch zubereitet und im Warmhaltebehälter geliefert.' => 'At Linus Pizza Eck we cook for Leipzig every day: crispy pizza, calzone, pasta, schnitzel, gyros and Indian curries like Chicken Tikka or Maghani Murgh. Every dish is made fresh when you order and delivered in a heat-retaining box.',
			'Linus Kinderbox, Family- und Party-Pizza für alle.' => 'Linus kids box, family and party pizzas for everyone.',
			'Lieferservice Leipzig'                   => 'Delivery in Leipzig',
			'Indische, italienische, mexikanische und internationale Küche: frisch zubereitet und schnell bei dir in Leipzig.' => 'Indian, Italian, Mexican and international food: freshly made and quickly with you in Leipzig.',
			'Pizza Eck · Leipzig'                     => 'Pizza Eck · Leipzig',
			'z. B. Oststraße 12'                      => 'e.g. Oststraße 12',
			'Bitte wähle höchstens 5 Zutaten.'        => 'Please choose up to 5 toppings.',
			'Täglich<br>Angebote'                     => 'Daily<br>offers',
			'Angebote'                                => 'Offers',
			'Jeden Tag'                               => 'A deal',
			'ein Angebot'                             => 'every day',
			'Angebote gelten nicht an Feiertagen.'    => 'Offers do not apply on public holidays.',
			'Tagesangebot'                            => 'Daily offer',
			'Mittagsangebot'                          => 'Lunch offer',
			'Bestell per Telefon %1$s oder per SMS & WhatsApp %2$s.' => 'Order by phone on %1$s or by text & WhatsApp on %2$s.',
			'SMS & WhatsApp'                          => 'Text & WhatsApp',
			'Fax'                                     => 'Fax',
			'oder'                                    => 'or',
			'Alle 26 cm Pizzen'                       => 'All 26 cm pizzas',
			'gilt auch für Calzone'                   => 'calzone too',
			'Alle Schnitzel'                          => 'All schnitzels',
			'Nudeln Nr. 60–79'                        => 'Pasta no. 60–79',
			'Alle indischen Gerichte 10,99 € · jede Familypizza' => 'All Indian dishes €10.99 · every family pizza',
			'Jede Partypizza'                         => 'Every party pizza',
			'Alle 30 cm Pizzen'                       => 'All 30 cm pizzas',
			'Alle Nudelgerichte (60–79)'              => 'All pasta dishes (60–79)',
			'Alle normalen Pizzen Ø26 cm'             => 'All regular pizzas Ø26 cm',
			'Alle indischen Gerichte'                 => 'All Indian dishes',
			'Alle großen Salate'                      => 'All large salads',
			'Alle Aufläufe'                           => 'All bakes',
			'Sorte'                                   => 'Type',
			'Menge'                                   => 'Quantity',
			'Menü'                                    => 'Meal',
			'Flasche'                                 => 'Bottle',
			'Nudelsorte'                              => 'Pasta',
			'Basis'                                   => 'Base',
			'Dressing'                                => 'Dressing',
			'Soße'                                    => 'Sauce',
			'Sauce'                                   => 'Sauce',
			'Zusatzwunsch'                            => 'Extra topping',
			'Extra Zutat'                             => 'Extra ingredient',
			'Deine 5 Zutaten (inklusive)'             => 'Your 5 toppings (included)',
			'Beilage tauschen'                        => 'Swap side',
			'Hähnchen'                                => 'Chicken',
			'Dip'                                     => 'Dip',
			'Mit Tzatziki'                            => 'With tzatziki',
			'Mit Käse'                                => 'With cheese',
			'Junior Ø22 cm'                           => 'Junior Ø22 cm',
			'Normal Ø26 cm'                           => 'Regular Ø26 cm',
			'Groß Ø30 cm'                             => 'Large Ø30 cm',
			'Family 46×33 cm'                         => 'Family 46×33 cm',
			'Party 60×40 cm'                          => 'Party 60×40 cm',
			'Pizza Eck · Leipzig'                    => 'Pizza Eck · Leipzig',
			'Startseite'                              => 'Home page',

			// Opening status & hours.
			'Jetzt geöffnet · bis %s Uhr'             => 'Open now · until %s',
			'Geschlossen · öffnet heute um %s Uhr'    => 'Closed · opens today at %s',
			'Geschlossen · öffnet morgen um %s Uhr'   => 'Closed · opens tomorrow at %s',
			'Montag'                                  => 'Monday',
			'Dienstag'                                => 'Tuesday',
			'Mittwoch'                                => 'Wednesday',
			'Donnerstag'                              => 'Thursday',
			'Freitag'                                 => 'Friday',
			'Samstag'                                 => 'Saturday',
			'Sonntag'                                 => 'Sunday',
			'Mo'                                      => 'Mon',
			'Di'                                      => 'Tue',
			'Mi'                                      => 'Wed',
			'Do'                                      => 'Thu',
			'Fr'                                      => 'Fri',
			'Sa'                                      => 'Sat',
			'So'                                      => 'Sun',
			'Heute'                                   => 'Today',

			// Hero.
			'Frisch aus dem Ofen'                     => 'Fresh from the oven',
			'Pizza für'                               => 'Pizza for',
			'jeden Hunger'                            => 'every appetite',
			'Speisekarte ansehen'                     => 'View menu',
			'Frische<br>Zutaten'                      => 'Fresh<br>ingredients',
			'Lieferung<br>%s'                         => 'Delivery<br>%s',
			'Abholung<br>%s'                          => 'Pickup<br>%s',
			'%s bei<br>Google'                        => '%s on<br>Google',
			'Heiße Pizza mit zerlaufendem Käse'       => 'Hot pizza with melting cheese',

			// Sections.
			'Wonach ist dir heute?'                   => 'What are you craving today?',
			'Unsere Lieblinge'                        => 'Our favourites',
			'Beliebte'                                => 'Popular',
			'Pizzen'                                  => 'pizzas',
			'Alle Pizzen'                             => 'All pizzas',
			'In den Warenkorb'                        => 'Add to cart',
			'Hinzufügen'                              => 'Add',
			'%s in den Warenkorb legen'               => 'Add %s to cart',
			'Mit Tomatensauce, Käse, Oregano und Basilikum.' => 'With tomato sauce, cheese, oregano and basil.',
			'Scharf'                                  => 'Spicy',
			'Vegetarisch'                             => 'Vegetarian',
			'Unser Restaurant'                        => 'Our restaurant',
			'Dein Pizzaservice'                       => 'Your pizza place',
			'Gemütlicher Gastraum mit warmem Licht'   => 'Cosy dining room with warm light',
			'%s Google-Bewertungen'                   => '%s Google reviews',
			'Frisch gebacken'                         => 'Freshly baked',
			'Pizza, Pasta und Aufläufe kommen heiß aus dem Ofen.' => 'Pizza, pasta and bakes come hot out of the oven.',
			'Für die ganze Familie'                   => 'For the whole family',
			'Pizza trifft Curry'                      => 'Pizza meets curry',
			'Italienische Klassiker und indische Spezialitäten.' => 'Italian classics and Indian specialities.',
			'So findest du uns'                       => 'How to find us',
			'Alles, was'                              => 'Everything that',
			'satt macht'                              => 'fills you up',
			'Wähle aus %1$s Gerichten. Mindestbestellwert für Lieferung %2$s, ab %3$s liefern wir kostenlos.' => 'Choose from %1$s dishes. Minimum order for delivery %2$s, free delivery from %3$s.',
			'Die Speisekarte ist noch leer.'          => 'The menu is still empty.',
			'Kategorien'                              => 'Categories',
			'Speisekarte durchsuchen'                 => 'Search the menu',
			'Gericht oder Zutat suchen'               => 'Search dish or ingredient',
			'Keine Gerichte gefunden. Versuch es mit einem anderen Suchbegriff.' => 'No dishes found. Try another search.',
			'Allergene und Zusatzstoffe erfährst du telefonisch unter' => 'Ask us about allergens and additives on',
			'Ab %s liefern wir'                       => 'From %s delivery is',
			'kostenlos'                               => 'free',
			'Bestell online, zahl bar bei Lieferung oder hol dein Essen in %s selbst ab.' => 'Order online, pay cash on delivery or collect your food in %s.',
			'Bestellung starten'                      => 'Start your order',
			'Liefer&shy;gebühr'                       => 'Delivery fee',
			'Was'                                     => 'What',
			'sagt'                                    => 'says',
			'Unsere Gäste bewerten uns auf Google. Lies dort, was sie über Pizza, Lieferzeit und Service schreiben, oder hinterlass nach deiner Bestellung selbst eine Bewertung.' => 'Our guests rate us on Google. Read what they say about the pizza, delivery time and service, or leave your own review after your order.',
			'Bewertungen auf Google lesen'            => 'Read reviews on Google',
			'%s von 5 Sternen'                        => '%s out of 5 stars',
			'%s Bewertungen auf Google'               => '%s reviews on Google',
			'Lieferung, Abholung und vor Ort essen'   => 'Delivery, pickup and dine-in',
			'10–20 € pro Person'                      => '€10–20 per person',
			'Täglich geöffnet'                        => 'Open every day',
			'Besuch uns'                              => 'Visit us',
			'So findest du'                           => 'How to find',
			'uns'                                     => 'us',
			'Adresse'                                 => 'Address',
			'Telefon'                                 => 'Phone',
			'Öffnungszeiten'                          => 'Opening hours',
			'Route planen'                            => 'Get directions',
			'Beim Laden der Karte werden Daten an Google übertragen.' => 'Loading the map sends data to Google.',
			'Karte laden'                             => 'Load map',

			// Footer.
			'Alle Preise inkl. MwSt.'                 => 'All prices incl. VAT.',
			'Impressum'                               => 'Legal notice',
			'Datenschutz'                             => 'Privacy',
			'AGB'                                     => 'Terms',

			// Cart drawer.
			'Deine Bestellung'                        => 'Your order',
			'Dein Warenkorb wird geladen…'            => 'Loading your cart…',
			'Zwischensumme'                           => 'Subtotal',
			'Liefergebühr und Abholung wählst du an der Kasse.' => 'Choose delivery or pickup at checkout.',
			'Zur Kasse'                               => 'Checkout',
			'Zum Warenkorb hinzugefügt'               => 'Added to cart',
			'Das hat nicht geklappt. Bitte versuche es noch einmal.' => 'That didn’t work. Please try again.',
			'Dein Warenkorb ist noch leer.'           => 'Your cart is empty.',
			'Noch %s bis zum Mindestbestellwert für Lieferung.' => '%s more to reach the delivery minimum.',
			'Noch %s bis zur kostenlosen Lieferung.'  => '%s more for free delivery.',
			'Kostenlose Lieferung ist dabei!'         => 'Free delivery unlocked!',
			'Entfernen'                               => 'Remove',
			'Zur Speisekarte'                         => 'Back to the menu',
			'Menge verringern'                        => 'Decrease quantity',
			'Menge erhöhen'                           => 'Increase quantity',
			'Artikel'                                 => 'items',

			// Checkout.
			'Bestellschritte'                         => 'Order steps',
			'Auswahl'                                 => 'Choose',
			'Kasse'                                   => 'Checkout',
			'Bestätigt'                               => 'Confirmed',
			'Vorname'                                 => 'First name',
			'Nachname'                                => 'Last name',
			'Straße und Hausnummer'                   => 'Street and house number',
			'PLZ'                                     => 'Postcode',
			'Ort'                                     => 'Town',
			'Telefon (für Rückfragen)'                => 'Phone (in case we have questions)',
			'E-Mail (für die Bestellbestätigung)'     => 'Email (for your confirmation)',
			'Anmerkungen zur Bestellung'              => 'Order notes',
			'z. B. Klingel defekt, bitte anrufen · ohne Zwiebeln · extra scharf' => 'e.g. doorbell broken, please call · no onions · extra spicy',
			'Wunschzeit'                              => 'Preferred time',
			'So schnell wie möglich'                  => 'As soon as possible',
			'Heute um %s Uhr'                         => 'Today at %s',
			'Der Mindestbestellwert für Lieferung beträgt %1$s. Es fehlen noch %2$s, oder wähle „Abholung“.' => 'The minimum order for delivery is %1$s. Add %2$s more, or choose pickup.',
			'Zahlungspflichtig bestellen'             => 'Place order (payment due)',
			'Lieferung oder Abholung'                 => 'Delivery or pickup',
			'Bezahlung'                               => 'Payment',
			'Du bezahlst bar bei Lieferung oder Abholung.' => 'You pay cash on delivery or pickup.',
			'Bezahle sicher mit Karte, Apple Pay oder Google Pay, oder bar bei Lieferung.' => 'Pay securely by card, Apple Pay or Google Pay, or cash on delivery.',

			// Orders page.
			'Bestellung'                              => 'Order',
			'Bestellnummer'                           => 'Order number',
			'Status'                                  => 'Status',
			'Gesamt'                                  => 'Total',
			'Details ansehen'                         => 'View details',
			'Noch keine Bestellungen.'                => 'No orders yet.',
			'Sobald du bestellst, erscheint deine Bestellung hier.' => 'As soon as you order, it will appear here.',
			'Hier siehst du alle Bestellungen, die du auf diesem Gerät aufgegeben hast.' => 'Here are all orders you have placed on this device.',
			'Hier siehst du alle Bestellungen deines Kundenkontos.' => 'Here are all orders in your customer account.',
			'Mit Kundenkonto siehst du deine Bestellungen auf jedem Gerät.' => 'With a customer account you can see your orders on any device.',
			'Anmelden oder Konto erstellen'           => 'Log in or create an account',
			'Mein Konto'                              => 'My account',
			'Nochmal bestellen'                       => 'Order again',
			'Abholung'                                => 'Pickup',
			'Lieferung'                               => 'Delivery',
			'Diese Bestellungen sind nur auf diesem Gerät gespeichert.' => 'These orders are only saved on this device.',
			'Neu'                                     => 'New',
			'In Zubereitung'                          => 'Being prepared',
			'Fertig'                                  => 'Done',
			'Storniert'                               => 'Cancelled',
			'Ausstehend'                              => 'Pending',
			'Fehlgeschlagen'                          => 'Failed',
			'Erstattet'                               => 'Refunded',

			// Reservations.
			'Reservieren'                             => 'Reserve',
			'Tisch reservieren'                       => 'Book a table',
			'Lieber bei uns'                          => 'Rather eat',
			'vor Ort essen?'                          => 'with us?',
			'Reserviere deinen Tisch online. Wir bestätigen dir die Reservierung per E-Mail. Für Gruppen über %1$s Personen ruf uns an: %2$s.' => 'Book your table online and we will confirm it by e-mail. For groups of more than %1$s, please call us: %2$s.',
			'Bestätigung per E-Mail'                  => 'Confirmation by e-mail',
			'1 bis %s Personen online'                => '1 to %s guests online',
			'Deine Reservierungen unter „Meine Bestellungen“' => 'Your bookings under “My orders”',
			'Datum'                                   => 'Date',
			'Uhrzeit'                                 => 'Time',
			'Personen'                                => 'Guests',
			'%s Personen'                             => '%s guests',
			'Name'                                    => 'Name',
			'E-Mail'                                  => 'E-mail',
			'Anmerkung'                               => 'Note',
			'optional'                                => 'optional',
			'z. B. Kinderstuhl, Geburtstag, Allergien' => 'e.g. high chair, birthday, allergies',
			'Ich bin einverstanden, dass meine Angaben zur Bearbeitung der Reservierung gespeichert werden (%s).' => 'I agree that my details are stored to handle the booking (%s).',
			'Tisch anfragen'                          => 'Request table',
			'An diesem Tag haben wir geschlossen.'    => 'We are closed on this day.',
			'Die Sitzung ist abgelaufen. Bitte lade die Seite neu und versuche es noch einmal.' => 'Your session expired. Please reload the page and try again.',
			'Danke! Deine Anfrage ist eingegangen.'   => 'Thanks! We received your request.',
			'Bitte gib deinen Namen an.'              => 'Please enter your name.',
			'Bitte gib eine Telefonnummer an, unter der wir dich erreichen.' => 'Please enter a phone number we can reach you on.',
			'Bitte gib eine gültige E-Mail-Adresse an.' => 'Please enter a valid e-mail address.',
			'Bitte wähle ein Datum zwischen heute und den nächsten %s Tagen.' => 'Please pick a date between today and the next %s days.',
			'Zu dieser Uhrzeit können wir leider keinen Tisch anbieten. Bitte wähle eine andere Zeit.' => 'We cannot offer a table at this time. Please choose another time.',
			'Online reservierbar sind 1 bis %1$s Personen. Für größere Gruppen ruf uns bitte an: %2$s' => 'Online bookings are for 1 to %1$s guests. For larger groups please call us: %2$s',
			'Bitte stimme der Verarbeitung deiner Daten für die Reservierung zu.' => 'Please agree to us storing your details for the booking.',
			'Zu dieser Zeit sind wir leider schon voll. Bitte wähle eine andere Uhrzeit.' => 'We are fully booked at this time. Please choose another time.',
			'Danke, %1$s! Deine Anfrage für %2$s Personen am %3$s um %4$s ist eingegangen. Wir bestätigen sie dir per E-Mail.' => 'Thanks, %1$s! Your request for %2$s guests on %3$s at %4$s has been received. We will confirm it by e-mail.',
			'Angefragt'                               => 'Requested',
			'Abgelehnt'                               => 'Declined',
			'Meine Reservierungen'                    => 'My bookings',
			'Noch keine Reservierungen.'              => 'No bookings yet.',

			// Invoices.
			'Rechnung'                                => 'Invoice',
			'Rechnung herunterladen'                  => 'Download invoice',
			'Liefergebühr'                            => 'Delivery fee',
			'Dieses Dokument ist nicht verfügbar.'    => 'This document is not available.',
			'Bezahlt'                                 => 'Paid',
			'Bar kassieren'                           => 'Collect cash',
			'Beleg'                                   => 'Receipt',
			'Drucken / als PDF speichern'             => 'Print / save as PDF',
			'Bestell-ID'                              => 'Order ID',
			'Art'                                     => 'Type',
			'Kunde'                                   => 'Customer',
			'Mehrwertsteuerübersicht'                 => 'VAT summary',
			'Brutto: MwSt. (Netto)'                   => 'Gross: VAT (net)',
			'Danke für Ihren Besuch!'                 => 'Thank you for your visit!',
			'Danke für Ihre Bestellung!'              => 'Thank you for your order!',
			'QR scannen: Navigation zur Lieferadresse' => 'Scan QR: directions to delivery address',
			'Bezahle sicher online mit PayPal oder Karte, oder bar bei Lieferung bzw. Abholung.' => 'Pay securely online with PayPal or card, or cash on delivery or pickup.',

			// Account & payments.
			'Anmelden'                                => 'Log in',
			'Abmelden'                                => 'Log out',
			'Hallo, %s'                               => 'Hi, %s',
			'Bestellungen & Reservierungen'           => 'Orders & bookings',
			'Bezahlt am %1$s mit %2$s'                => 'Paid on %1$s with %2$s',
			'Transaktions-ID'                         => 'Transaction ID',
			'%s · Zahlung ausstehend'                 => '%s · payment pending',
			'%s · zahlbar bei Lieferung oder Abholung' => '%s · pay on delivery or pickup',
			'Unterwegs'                               => 'On its way',
			'Abholbereit'                             => 'Ready for pickup',

			// Login / register.
			'Melde dich an, um deine Bestellungen, Rechnungen und Reservierungen zu sehen.' => 'Log in to see your orders, invoices and bookings.',
			'E-Mail-Adresse'                          => 'E-mail address',
			'Passwort'                                => 'Password',
			'Passwort anzeigen'                       => 'Show password',
			'Passwort verbergen'                      => 'Hide password',
			'Angemeldet bleiben'                      => 'Stay logged in',
			'Passwort vergessen?'                     => 'Forgot password?',
			'Noch kein Konto?'                        => 'No account yet?',
			'Jetzt registrieren'                      => 'Register now',
			'Konto erstellen'                         => 'Create account',
			'Mit Konto siehst du deine Bestellungen und Rechnungen auf jedem Gerät und bestellst schneller.' => 'With an account you see your orders and invoices on any device and order faster.',
			'Benutzername'                            => 'Username',
			'Mindestens 8 Zeichen'                    => 'At least 8 characters',
			'Mindestens %d Zeichen'                   => 'At least %d characters',
			'Passwort wiederholen'                    => 'Repeat password',
			'Schon ein Konto?'                        => 'Already have an account?',
			'Hier anmelden'                           => 'Log in here',
			'Das Passwort muss mindestens %d Zeichen lang sein.' => 'The password must be at least %d characters long.',
			'Die Passwörter stimmen nicht überein.'   => 'The passwords do not match.',
			'E-Mail-Adresse oder Passwort ist falsch. Bitte prüfe deine Eingabe.' => 'E-mail address or password is wrong. Please check and try again.',
			'Passwort ist in Ordnung'                 => 'Password looks good',
			'Passwörter stimmen überein'              => 'Passwords match',
			'Passwörter stimmen nicht überein'        => 'Passwords do not match',
			'Bitte ausfüllen.'                        => 'Please fill this in.',
			'Wird geladen…'                           => 'Loading…',

			// Dish options.
			'Größe'                                   => 'Size',
			'Extras'                                  => 'Extras',
			'je Extra'                                => 'per extra',
			'Schließen'                               => 'Close',
			'Beilage'                                 => 'Side',
			'Schärfe'                                 => 'Spice level',
			'Sorte'                                   => 'Brand',
			'Wein'                                    => 'Wine',
			'Geschmack'                               => 'Taste',
			'Gemüse'                                  => 'Vegetables',
			'Käse, Fleisch, Wurst, Fisch'             => 'Cheese, meat, sausage, fish',
			'Mit Käse überbacken'                     => 'Baked with cheese',
			'ab %s'                                   => 'from %s',
			'klein'                                   => 'small',
			'groß'                                    => 'large',
			'Party-Blech'                             => 'Party tray',
			'Bitte wähle höchstens 10 Extras.'        => 'Please choose at most 10 extras.',

			// Redesigned homepage (2026-12).
			'Heute nur' => 'Today only',
			'Mindestbestellwert ab' => 'Minimum order from',
			'je nach Postleitzahl' => 'depending on postcode',
			'Lieferung %s' => 'Delivery %s',
			'%s von 5 Sternen' => '%s out of 5 stars',
			'Hausgemacht in Leipzig' => 'Homemade in Leipzig',
			'„Frisch gebacken, heiß geliefert, direkt an deine Tür.“' => '“Freshly baked, delivered hot, right to your door.”',
			'Frische Pizza mit Basilikum, von oben' => 'Fresh pizza with basil, seen from above',
			'Unsere Gäste' => 'Our guests',
			'Pizzastück mit langgezogenem Käse' => 'Pizza slice with a long cheese pull',
			'Gast beißt in ein Stück Pizza' => 'Guest biting into a slice of pizza',
			'Pizza, Curry, Burger & mehr' => 'Pizza, curry, burgers & more',
			'Weiter nach unten' => 'Scroll down',
			'Warenkorb' => 'Cart',
			'%s Gerichte' => '%s dishes',
			'Abholung ist immer möglich.' => 'Pickup is always possible.',
			'Alle Gerichte werden erst nach deiner Bestellung frisch zubereitet.' => 'Every dish is cooked fresh after you order.',
			'Andere PLZ? Ruf uns an: %s' => 'Different postcode? Call us: %s',
			'Bei Linus Pizza Eck kochen wir jeden Tag für Leipzig: knusprige Pizza in fünf Größen, Calzone, Pasta, Schnitzel, Gyros und indische Currys wie Chicken Tikka oder Maghani Murgh.' => 'At Linus Pizza Eck we cook for Leipzig every day: crispy pizza in five sizes, calzone, pasta, schnitzel, gyros and Indian curries like Chicken Tikka or Maghani Murgh.',
			'Bestell, wie du willst' => 'Order your way',
			'Curry' => 'Curry',
			'Curry &' => 'Curry &',
			'Frisch' => 'Fresh',
			'Frisch zubereitet' => 'Freshly made',
			'Für alle etwas' => 'Something for everyone',
			'Gerichte' => 'Dishes',
			'Heiß' => 'Hot',
			'Heiß geliefert' => 'Delivered hot',
			'Hunger?' => 'Hungry?',
			'Im Warmhaltebehälter zu dir, Lieferkosten nur %s.' => 'Brought to you in a heat-keeping box, delivery only %s.',
			'Indische, italienische, mexikanische und internationale Küche. Frisch zubereitet, nachdem du bestellt hast, und im Warmhaltebehälter zu dir geliefert.' => 'Indian, Italian, Mexican and international food. Cooked fresh once you order and delivered to you in a heat-keeping box.',
			'Lecker' => 'Tasty',
			'Lieferkosten' => 'Delivery',
			'Lieferkosten %s. Der Mindestbestellwert hängt von deiner Postleitzahl ab.' => 'Delivery costs %s. The minimum order depends on your postcode.',
			'Linus?' => 'Linus?',
			'Online, per Telefon %1$s oder per SMS & WhatsApp %2$s.' => 'Online, by phone %1$s or by text & WhatsApp %2$s.',
			'Pizza,' => 'Pizza,',
			'Pizza-Größen' => 'Pizza sizes',
			'So findest' => 'How to',
			'Telefonisch bestellen' => 'Order by phone',
			'Unsere' => 'Our',
			'Unsere beliebten' => 'Our favourite',
			'Von der Linus Kinderbox bis zur Party-Pizza 60×40 cm, dazu Currys, Gyros und Schnitzel.' => 'From the Linus kids box to the 60×40 cm party pizza, plus curries, gyros and schnitzel.',
			'Warum' => 'Why',
			'Wir liefern' => 'We deliver',
			'Wonach ist' => 'What are you',
			'Wähle aus %1$s Gerichten. Mindestbestellwert für Lieferung je nach Postleitzahl ab %2$s, Liefergebühr %3$s.' => 'Choose from %1$s dishes. Minimum order for delivery from %2$s depending on your postcode, delivery fee %3$s.',
			'ab %s Bestellwert' => 'from %s order value',
			'dir heute?' => 'craving today?',
			'du uns' => 'find us',
			'heiß.' => 'hot.',
			'in deinen Kiez' => 'to your neighbourhood',
			'mehr' => 'more',
			'Über' => 'About',

			// 404 & misc.
			'Ups!'                                    => 'Oops!',
			'Diese Seite ist schon aufgegessen.'      => 'This page has already been eaten.',
			'Die Speisekarte ist aber noch da.'       => 'The menu is still here though.',
			'Nichts gefunden'                         => 'Nothing found',
		)
	);

	return $map;
}

/** DE | EN segmented switch. */
function linus_lang_switch( $class = '' ) {
	printf( '<div class="lang-switch %s" role="group" aria-label="%s">', esc_attr( $class ), esc_attr( linus_t( 'Sprache' ) ) );
	foreach ( LINUS_LANGS as $code => $lang ) {
		$current = linus_lang() === $code;
		printf(
			'<a href="%1$s" hreflang="%2$s" lang="%2$s" title="%3$s"%4$s>%5$s</a>',
			esc_url( linus_lang_url( $code ) ),
			esc_attr( $code ),
			esc_attr( $lang['name'] ),
			$current ? ' aria-current="true" class="is-active"' : '',
			esc_html( $lang['label'] )
		);
	}
	echo '</div>';
}

/** Category names in the current language. */
function linus_cat_name( $term ) {
	$en = array(
		'vorspeisen'        => 'Starters & Bakes',
		'salate'            => 'Salads',
		'pizza'             => 'Pizza',
		'pasta'             => 'Pasta',
		'pasta-ueberbacken' => 'Baked Pasta',
		'schnitzel'         => 'Schnitzel',
		'burger-snacks'     => 'Burgers & Snacks',
		'chicken'           => 'Chicken & Curry',
		'kinder'            => 'Kids’ Meals',
		'griechisch'        => 'Greek',
		'desserts'          => 'Desserts',
		'getraenke'         => 'Soft Drinks',
		'bier-wein'         => 'Beer & Wine',
	);
	return linus_is_en() && isset( $en[ $term->slug ] ) ? $en[ $term->slug ] : $term->name;
}

function linus_cat_intro( $term ) {
	$en = array(
		'pizza'     => 'Every pizza comes with tomato sauce, cheese, oregano and basil.',
		'schnitzel' => 'Every dish is served with a side of your choice.',
	);
	return linus_is_en() && isset( $en[ $term->slug ] ) ? $en[ $term->slug ] : $term->description;
}

/** Echo a translated string, escaped. */
function linus_e( $de ) {
	echo esc_html( linus_t( $de ) );
}

/** Echo a translated string that contains simple markup (<br>, entities). */
function linus_h( $de ) {
	echo wp_kses( linus_t( $de ), array( 'br' => array(), 'em' => array(), 'strong' => array() ) );
}

/** 4,2 or 4.2 depending on language. */
function linus_decimal( $n, $decimals = 1 ) {
	return linus_is_en() ? number_format( (float) $n, $decimals, '.', ',' ) : number_format( (float) $n, $decimals, ',', '.' );
}

/** Page titles of the shop/legal pages in English. */
function linus_page_title_en( $title, $post_id = 0 ) {
	if ( ! linus_is_en() || is_admin() || ! $post_id || 'page' !== get_post_type( $post_id ) ) {
		return $title;
	}
	$map = array(
		'kasse'        => 'Checkout',
		'warenkorb'    => 'Cart',
		'mein-konto'   => 'My account',
		'bestellungen' => 'My orders',
		'impressum'    => 'Legal notice',
		'datenschutz'  => 'Privacy policy',
		'agb'          => 'Terms & conditions',
	);
	$slug = get_post_field( 'post_name', $post_id );
	return $map[ $slug ] ?? $title;
}
add_filter( 'the_title', 'linus_page_title_en', 10, 2 );
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_page() ) {
			$parts['title'] = linus_page_title_en( $parts['title'], get_queried_object_id() );
		}
		if ( linus_is_en() && isset( $parts['tagline'] ) ) {
			$parts['tagline'] = 'Order pizza, pasta & curry online';
		}
		return $parts;
	}
);

/* -------------------------------------------------------------------------
 * WooCommerce texts that come from settings (not from translation files).
 * ---------------------------------------------------------------------- */
function linus_shop_text( $text ) {
	if ( ! linus_is_en() ) {
		return $text;
	}
	$map = array(
		'Lieferung'                                                  => 'Delivery',
		'Lieferung (kostenlos)'                                      => 'Delivery (free)',
		'Abholung im Laden'                                          => 'Pickup at the restaurant',
		'Barzahlung'                                                 => 'Cash',
		'Du bezahlst bar bei Lieferung oder Abholung.'               => 'You pay cash on delivery or pickup.',
		'Bitte halte den Betrag passend bereit. Danke für deine Bestellung!' => 'Please have the exact amount ready. Thanks for your order!',
	);
	return $map[ $text ] ?? $text;
}
add_filter( 'woocommerce_shipping_rate_label', 'linus_shop_text' );
add_filter( 'woocommerce_order_shipping_method', 'linus_shop_text' );
add_filter( 'woocommerce_gateway_title', 'linus_shop_text' );
add_filter( 'woocommerce_gateway_description', 'linus_shop_text' );

// English number format: €12.50 instead of 12,50 €.
add_filter( 'wc_get_price_decimal_separator', fn( $sep ) => linus_is_en() ? '.' : $sep );
add_filter( 'wc_get_price_thousand_separator', fn( $sep ) => linus_is_en() ? ',' : $sep );
add_filter( 'woocommerce_price_format', fn( $format ) => linus_is_en() ? '%1$s%2$s' : $format );
