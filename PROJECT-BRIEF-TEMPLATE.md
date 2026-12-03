# Project brief: Restaurant online ordering website

> Fill in every `[ ]` blank for the new client. The features below are the same ones built for a previous pizza restaurant project. Give this whole file to Claude at the start of the project.

## 1. Client details (fill in)

- Business name: [ ]
- Address: [ ]
- Phone: [ ]
- Order notification email: [ ]
- Tax number / VAT ID: [ ]
- Country / language(s): [ e.g. Germany, German + English ]
- Currency: [ € ]
- Domain: [ ]
- Hosting: [ e.g. Hostinger Business ]
- Existing menu source (link or PDF): [ ]
- Old website (if any): [ ]
- Logo + brand colours: [ ]
- Payment methods: [ cash / card on delivery / PayPal / Stripe ]
- Delivery area and fees: [ ]
- Opening hours: [ ]

## 2. Tech stack

- WordPress + WooCommerce
- Custom theme (dark, warm accent colour, modern, mobile first). Use the `ui-ux-pro-max` and `framer-motion-animator` skills for design and animation.
- Local preview with WordPress Playground (`npx @wp-playground/cli@latest server --blueprint=playground/blueprint.json ...`, port 9400). Vercel/Netlify can't run WordPress.
- Git repo: [ ]. Never push without asking me first.
- Deploy: zip the theme, upload in WP admin (Themes > Upload > Replace), clear cache. Claude does the upload end to end; don't hand me manual steps.

## 3. Features (same as previous project)

### Storefront
- One-page menu with all dishes, categories, sticky category nav, search
- Dish sizes and prices stored in product meta (not Woo variations), with a "Sizes & Prices" box on the product edit screen
- Slide-out cart
- Checkout: delivery or pickup, desired time, payment method
- Delivery fees by distance (tiered by km from the restaurant), shown on the homepage
- Table reservations with confirmation emails
- Language switch (e.g. DE / EN) on the site
- Header account menu, login / register screens, password strength feedback
- Order history page for customers
- Loading bar and smooth animations
- QR code (plain + branded + printable A6 card) pointing to the site

### Restaurant / admin side
- Invoice + kitchen bon (receipt), formatted for 80 mm thermal printers (Epson) and A4
- Kitchen screen page: polls for new orders, chime sound, "NEW" flash, auto-prints the bon (Windows Chrome `--kiosk-printing` for zero tap)
- Bill QR code showing the delivery address (opens in maps)
- Daily sales report: cash vs card split, VAT, order list, top items, A4 + 80 mm PDF, monthly report
- Per-user admin dashboard language (developer in English, client in their language)
- Emails for order status and bookings (needs SMTP plugin on live)
- One-click "Run setup" that imports the menu, delivery zone and payment settings (warn client never to run it again after editing products)

### Documents for the client
- Project agreement / feature list + terms (Word, in client language + English; client language prevails; template, not legal advice)
- Product care guide for the client (how to add/edit dishes, sizes, prices; rules: simple products only, don't run setup again, new categories need the developer)

## 4. Legal pages (fill in for the country)
- Impressum / imprint, privacy policy, terms, cookie notice: [ ]

## 5. Rules for Claude
- Ask before any git push or live change I haven't approved.
- I enter all passwords myself.
- Never touch other sites on the same hosting account: [ list ]
- Keep features the same as above unless I say otherwise; only branding, menu, business details and delivery zones change.
