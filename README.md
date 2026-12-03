# Linus Pizza Eck – WordPress-Shop

Online-Bestellseite für **Linus Pizza Eck, Oststraße (Hausnummer folgt), Leipzig** – Tel. 0341 - 149 77 56 / 57, SMS & WhatsApp 0178 - 912 83 58, www.linus-pizza.de.
Gleiche Funktionen wie das Dhillon-Pizza-Projekt; das Theme wird später durch ein neues Design ersetzt.
WordPress + WooCommerce mit eigenem dunklen Theme (`wp-content/themes/linus`).

## Was drin ist

| Bereich | Umsetzung |
|---|---|
| Startseite | Hero, Kategorien, beliebte Pizzen, Tages- und Mittagsangebote, Über uns, komplette Speisekarte, Liefer-Banner (PLZ-Zonen), Google-Bewertung (ausgeblendet, solange keine Zahlen hinterlegt sind), Anfahrt & Öffnungszeiten |
| Speisekarte | 189 Gerichte in 21 Kategorien aus `data/menu.json` (Quelle: „Linus Pizza Menua Organised.pdf“ vom Kunden, 03.12.2026; erzeugt mit `node data/build-menu.js`) mit Suche und Filtern „Vegetarisch“ / „Scharf“. Pizza in 5 Größen (Junior Ø22 / Normal Ø26 / Groß Ø30 / Family 46×33 / Party 60×40) mit Zusatzwünschen 0,80–3,00 € je Größe |
| Warenkorb | Seitenleiste über die WooCommerce Store API, ohne Neuladen; ohne JavaScript funktioniert der normale WooCommerce-Weg |
| Kasse | WooCommerce-Kasse, reduziert auf Name, Telefon, E-Mail, Adresse, Wunschzeit, Anmerkungen; Lieferung oder Abholung |
| Regeln | Lieferung nach PLZ (`inc/delivery.php`): ab 9 € → 04317, 04315, 04318, 04103, 04299 · ab 15 € → 04347, 04329, 04328, 04289, 04316, 04275 · ab 20 € → 04107, 04319, 04277, 04288, 04279. Lieferkosten 1,00 €. Andere PLZ: nur Abholung (oder anrufen) |
| Bezahlung | Barzahlung bei Lieferung/Abholung; PayPal und Stripe über die offiziellen Plugins (siehe unten) |
| Tischreservierung | Abschnitt „Tisch reservieren“ (`#reserve`): Datum, Uhrzeit (aus den Öffnungszeiten), Personen, Kontakt. Kapazität pro Zeitfenster (Standard 40 Gäste), max. 12 Personen online. Admin: Menü „Reservierungen“ mit Bestätigen/Ablehnen, Gast bekommt jeweils eine E-Mail. Gäste sehen ihre Reservierungen unter „Meine Bestellungen“ |
| Rechnung & Bon | Jede Bestellung bekommt eine Rechnungsnummer (RE-2026-00001). Beleg im Stil eines Kassenbons (80 mm oder A4, „Drucken / als PDF speichern“): Kunden über „Meine Bestellungen“/„Mein Konto“, Personal über die Bestellung. Bon für Küche/Fahrer mit Adresse, Telefon, Hinweis und „BEZAHLT“ bzw. „BAR KASSIEREN“. MwSt.-Übersicht A=19 % (Getränke, Liefergebühr), B=7 % (Speisen) |
| Meine Bestellungen | Seite `/bestellungen/` (Beleg-Symbol im Header): Gäste sehen alle Bestellungen, die auf diesem Gerät aufgegeben wurden (Cookie mit Bestellnummer + Bestellschlüssel), Kunden mit Konto alle Bestellungen ihres Kontos. Status, Positionen, Wunschzeit, „Details ansehen“ und „Nochmal bestellen“. Konto kann optional an der Kasse angelegt werden |
| Sprache | DE/EN-Umschalter im Header (mobil im Menü). Theme-Texte, Kasse, WooCommerce-Texte, Preise und Kategorien wechseln die Sprache; Gerichtsnamen und -beschreibungen bleiben wie auf der Original-Speisekarte. Übersetzungen in `inc/i18n.php` |
| Kundenkonto | Konto-Symbol im Header: „Anmelden“ (Login/Registrieren) bzw. Menü mit Meine Bestellungen, Mein Konto, Abmelden. Bestellverlauf zeigt Zahlungsart, Bezahlt-am und Transaktions-ID |
| E-Mails | Restaurant: neue Bestellung, Stornierung, fehlgeschlagene Zahlung, jede neue Tischanfrage. Kunde: Bestellung eingegangen, „Unterwegs“/„Abholbereit“ (eigener Status mit Ein-Klick-Button in der Bestellliste), abgeschlossen, storniert, erstattet, Konto erstellt; Tischanfrage eingegangen/bestätigt/abgelehnt/storniert. Live-Server braucht funktionierenden Mailversand (z. B. Plugin „WP Mail SMTP“ mit dem Restaurant-Postfach) |
| Admin-Sprache | In der Admin-Leiste „Dashboard: Deutsch / English“ – jede:r Admin wählt die eigene Dashboard-Sprache; die Website bleibt deutsch |
| Animation | Motion (die Vanilla-JS-Engine von Framer Motion), respektiert „Bewegung reduzieren“ |

Geschäftsdaten (Adresse, Telefon, Öffnungszeiten, Lieferregeln) stehen an einer Stelle:
`wp-content/themes/linus/inc/business.php`.

> Noch offen (nicht auf der Speisekarte): Hausnummer, Bestell-E-Mail, Steuernummer/USt-IdNr., Öffnungszeiten (aktuell Platzhalter 11–22 Uhr), Liefer-/Abholzeiten. Die Tages- und Mittagsangebote werden auf der Startseite angezeigt, aber nicht automatisch an der Kasse berechnet.

## Lokal starten (ohne PHP-Installation)

Braucht nur Node.js. WordPress Playground startet WordPress mit PHP als WebAssembly, installiert WooCommerce, aktiviert das Theme und importiert die Speisekarte:

```bash
npx @wp-playground/cli@latest server --blueprint=playground/blueprint.json --mount=wp-content/themes/linus:/wordpress/wp-content/themes/linus --mount=playground/mu-plugins:/wordpress/wp-content/mu-plugins --port=9400
```

Danach http://127.0.0.1:9400 öffnen (Admin ist automatisch eingeloggt, sonst `admin` / `password`). Änderungen am Theme sind sofort sichtbar; die Datenbank ist bei jedem Start frisch. Lokal werden keine echten E-Mails verschickt: Sie landen unter **Werkzeuge → E-Mail-Log (lokal)** (`playground/mu-plugins/local-mail-log.php`, nicht auf den Live-Server hochladen).

## Auf einer echten WordPress-Installation

1. Ordner `wp-content/themes/linus` nach `wp-content/themes/` hochladen.
2. Plugin **WooCommerce** installieren und aktivieren.
3. Theme **Linus Pizza** aktivieren.
4. **Design → Linus Einrichtung → Einrichtung starten** (oder `wp linus setup`).
   Setzt Währung/Land, legt Kasse-, Warenkorb- und Rechtsseiten an, richtet Lieferzone und Barzahlung ein und importiert die Speisekarte. Kann wiederholt werden (Produkte werden über die SKU aktualisiert).
5. Impressum, Datenschutz und AGB mit geprüften Texten füllen.

## PayPal und Stripe

Beide Plugins sind im Playground-Blueprint schon installiert. Live:

1. **Stripe:** Plugin „WooCommerce Stripe Payment Gateway“ → WooCommerce → Einstellungen → Zahlungen → Stripe → API-Schlüssel (erst Test `pk_test_…`/`sk_test_…`, dann live). Apple Pay, Google Pay, Klarna, SEPA dort zuschaltbar.
2. **PayPal:** Plugin „WooCommerce PayPal Payments“ → Zahlungen → PayPal → „Connect PayPal“ mit dem PayPal-Business-Login (erst Sandbox).

Online bezahlte Bestellungen erscheinen auf dem Bon als „BEZAHLT“.

> Hinweis: Der Beleg ist kein TSE-signierter Kassenbeleg (KassenSichV). MwSt.-Sätze und Rechnungsangaben (Inhaber, Steuernummer, USt-IdNr.) in `inc/business.php` mit dem Steuerberater abstimmen.


## Fotos

Bis eigene Fotos da sind, nutzt das Theme lizenzfreie Unsplash-Bilder pro Kategorie (`inc/images.php`).
Sobald in WooCommerce ein Produktbild gesetzt ist, wird dieses verwendet.

## Dateien

```
playground/blueprint.json          Lokale Vorschau mit WordPress Playground
wp-content/themes/linus/
  data/menu.json                   Speisekarte (Kategorien, Preise, Tags, Lieblinge)
  inc/business.php                 Adresse, Telefon, Öffnungszeiten, Lieferregeln
  inc/woocommerce.php              Kasse, Wunschzeit, Mindestbestellwert, Weiterleitungen
  inc/payments.php                 Barzahlung + Stripe-Haken
  inc/orders.php                   Bestellverlauf, „Nochmal bestellen“
  inc/reservations.php             Tischreservierung (Formular, Admin, E-Mails)
  inc/invoices.php                 Rechnungsnummer, MwSt., Rechnung & Bon
  template-parts/doc-invoice.php   Beleg-Layout (Rechnung / Bon)
  inc/i18n.php                     Sprachumschalter und englische Texte
  page-bestellungen.php            Seite „Meine Bestellungen“
  inc/importer.php                 Einrichtung & Import (Admin-Seite und WP-CLI)
  assets/css/main.css              Design-Tokens und Seitenlayout
  assets/css/woocommerce.css       Kasse und Bestellbestätigung
  assets/js/app.js                 Warenkorb, Speisekarten-Suche, Animationen
```
