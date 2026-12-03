<?php
/**
 * One-page storefront (Linus Pizza Eck design, 2026-12-03):
 * hero, about strip, ticker, popular pizzas, categories, daily offers, why Linus,
 * delivery postcodes, full menu, reservation, order banner, contact.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$b        = linus_business();
$photos   = linus_photos();
$cats     = class_exists( 'WooCommerce' ) ? linus_menu_categories() : array();
$status   = linus_open_status();
$today    = (int) linus_now()->format( 'N' );
$dishes   = $cats ? array_sum( wp_list_pluck( $cats, 'count' ) ) : 0;
$deal     = $b['offers_daily'][ $today ] ?? null;
$delivery = linus_delivery_from();
?>

<section class="lp-hero" id="top">
	<div class="lp-hero__glow" aria-hidden="true"></div>
	<div class="container lp-hero__grid">
		<div class="lp-hero__copy">
			<h1 class="lp-hero__title" data-hero-item>
				<span><?php linus_e( 'Pizza,' ); ?></span>
				<span><?php linus_e( 'Curry &' ); ?></span>
				<span class="is-accent"><?php linus_e( 'mehr' ); ?></span>
			</h1>
			<p class="lp-hero__lead" data-hero-item><?php linus_e( 'Indische, italienische, mexikanische und internationale Küche. Frisch zubereitet, nachdem du bestellt hast, und im Warmhaltebehälter zu dir geliefert.' ); ?></p>
			<div class="lp-hero__ctas" data-hero-item>
				<a class="btn btn--primary btn--lg" href="#menu"><?php linus_e( 'Jetzt bestellen' ); ?> <?php echo linus_icon( 'arrow', 20 ); // phpcs:ignore ?></a>
				<a class="lp-hero__phone" href="<?php echo esc_attr( linus_tel_href() ); ?>"><?php echo linus_icon( 'phone', 18 ); // phpcs:ignore ?><span><small><?php linus_e( 'Telefonisch bestellen' ); ?></small><?php echo esc_html( $b['phone_display'] ); ?></span></a>
			</div>
			<p class="lp-hero__status status <?php echo $status['open'] ? 'status--open' : 'status--closed'; ?>" data-hero-item><span class="status__dot" aria-hidden="true"></span><?php echo esc_html( $status['label'] ); ?></p>
		</div>

		<div class="lp-hero__center">
			<figure class="lp-hero__quote" data-hero-quote>
				<?php if ( ! empty( $b['rating'] ) ) : ?>
					<span class="lp-hero__stars" aria-label="<?php echo esc_attr( sprintf( linus_t( '%s von 5 Sternen' ), number_format_i18n( (float) $b['rating'], 1 ) ) ); ?>"><?php echo str_repeat( linus_icon( 'star', 16 ), 5 ); // phpcs:ignore ?></span>
				<?php else : ?>
					<span class="lp-hero__eyebrow"><?php echo linus_icon( 'flame', 16 ); // phpcs:ignore ?><?php linus_e( 'Hausgemacht in Leipzig' ); ?></span>
				<?php endif; ?>
				<blockquote><?php linus_e( '„Frisch gebacken, heiß geliefert, direkt an deine Tür.“' ); ?></blockquote>
			</figure>

			<div class="lp-hero__food" data-hero-plate>
				<div class="lp-hero__spin">
					<img src="<?php echo esc_url( linus_unsplash( $photos['hero_cutout'], 900, 900 ) ); ?>" alt="<?php echo esc_attr( linus_t( 'Frische Pizza mit Basilikum, von oben' ) ); ?>" width="900" height="900" fetchpriority="high">
				</div>
			</div>

			<svg class="lp-fly lp-fly--basil1" viewBox="0 0 64 40" aria-hidden="true"><path d="M2 20C14 2 44-2 62 18 44 38 14 38 2 20z" fill="#3f9b3a"/><path d="M6 20h52" stroke="#2c7a2a" stroke-width="2"/></svg>
			<svg class="lp-fly lp-fly--chili" viewBox="0 0 40 120" aria-hidden="true"><path d="M20 10c10 0 14 10 12 30-3 32-10 60-22 76-4-30 0-66 2-88 1-12 2-18 8-18z" fill="#d7261e"/><path d="M20 12c0-6 4-10 10-10" stroke="#3f8a2e" stroke-width="5" stroke-linecap="round" fill="none"/></svg>
			<svg class="lp-fly lp-fly--tomato" viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="28" fill="#e2392d"/><circle cx="30" cy="30" r="21" fill="#f05a44"/><g fill="#ffd9a8"><ellipse cx="30" cy="17" rx="4" ry="6"/><ellipse cx="18" cy="36" rx="4" ry="6" transform="rotate(60 18 36)"/><ellipse cx="42" cy="36" rx="4" ry="6" transform="rotate(-60 42 36)"/></g></svg>
			<svg class="lp-hero__sparkle" viewBox="0 0 40 40" aria-hidden="true"><path d="M20 2c2 10 8 16 18 18-10 2-16 8-18 18-2-10-8-16-18-18C12 18 18 12 20 2z" fill="currentColor"/></svg>

			<div class="lp-hero__offer lp-hand" data-seal>
				<?php if ( $deal ) : ?>
					<span class="lp-hero__offer-top"><?php linus_e( 'Heute nur' ); ?></span>
					<strong><?php echo esc_html( $deal[1] ); ?></strong>
					<span class="lp-hero__offer-what"><?php echo esc_html( linus_t( $deal[0] ) ); ?></span>
				<?php else : ?>
					<span class="lp-hero__offer-top"><?php linus_e( 'Mindestbestellwert ab' ); ?></span>
					<strong><?php echo esc_html( linus_price( $delivery['min_order'] ) ); ?></strong>
					<span class="lp-hero__offer-what"><?php linus_e( 'je nach Postleitzahl' ); ?></span>
				<?php endif; ?>
			</div>
		</div>

		<aside class="lp-hero__side" aria-label="<?php echo esc_attr( linus_t( 'Unsere Gäste' ) ); ?>">
			<div class="lp-hero__photo" data-hero-photo>
				<img src="<?php echo esc_url( linus_unsplash( $photos['hero_guest'], 420, 900 ) ); ?>" alt="<?php echo esc_attr( linus_t( 'Gast beißt in ein Stück Pizza' ) ); ?>" width="420" height="900" loading="eager">
			</div>
			<div class="lp-hero__proof" data-hero-proof>
				<div class="lp-hero__avatars" aria-hidden="true">
					<?php foreach ( array( 'pizza', 'indisch', 'american', 'desserts' ) as $slug ) : ?>
						<img src="<?php echo esc_url( linus_unsplash( $photos['categories'][ $slug ], 96, 96 ) ); ?>" alt="" width="48" height="48" loading="eager">
					<?php endforeach; ?>
				</div>
				<?php if ( ! empty( $b['rating'] ) && ! empty( $b['review_count'] ) ) : ?>
					<p><strong><?php echo esc_html( sprintf( linus_t( '%s Google-Bewertungen' ), number_format_i18n( (int) $b['review_count'] ) ) ); ?></strong>
					<span class="lp-hero__rating"><?php echo str_repeat( linus_icon( 'star', 14 ), 5 ); // phpcs:ignore ?> <?php echo esc_html( number_format_i18n( (float) $b['rating'], 1 ) ); ?></span></p>
				<?php else : ?>
					<p><strong><?php echo esc_html( sprintf( linus_t( '%s Gerichte' ), $dishes ? $dishes . '+' : '150+' ) ); ?></strong>
					<span><?php linus_e( 'Pizza, Curry, Burger & mehr' ); ?></span></p>
				<?php endif; ?>
			</div>
		</aside>
	</div>
	<a class="lp-hero__scroll" href="#about" aria-label="<?php echo esc_attr( linus_t( 'Weiter nach unten' ) ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg></a>
</section>

<section class="lp-about" id="about" aria-labelledby="about-title">
	<div class="container lp-about__grid">
		<h2 id="about-title" class="lp-display lp-about__title"><?php linus_e( 'Über' ); ?><br><?php linus_e( 'uns' ); ?></h2>
		<div class="lp-about__text">
			<span class="lp-burst" aria-hidden="true"></span>
			<p><?php linus_e( 'Bei Linus Pizza Eck kochen wir jeden Tag für Leipzig: knusprige Pizza in fünf Größen, Calzone, Pasta, Schnitzel, Gyros und indische Currys wie Chicken Tikka oder Maghani Murgh.' ); ?></p>
		</div>
		<dl class="lp-stats">
			<div><dt><?php linus_e( 'Gerichte' ); ?></dt><dd><?php echo esc_html( $dishes ?: '180' ); ?>+</dd></div>
			<div><dt><?php linus_e( 'Pizza-Größen' ); ?></dt><dd>5</dd></div>
		</dl>
	</div>
</section>

<div class="lp-ticker" aria-hidden="true">
	<?php
	$words = array( linus_t( 'Frisch' ), linus_t( 'Heiß' ), linus_t( 'Lecker' ), 'Leipzig', linus_t( 'Pizza' ), linus_t( 'Curry' ) );
	foreach ( array( 'lp-ticker__row', 'lp-ticker__row lp-ticker__row--tilt' ) as $row ) :
		?>
		<div class="<?php echo esc_attr( $row ); ?>"><div class="lp-ticker__track">
			<?php for ( $i = 0; $i < 4; $i++ ) : ?>
				<?php foreach ( $words as $word ) : ?>
					<span><?php echo esc_html( $word ); ?></span><span class="lp-ticker__star">✺</span>
				<?php endforeach; ?>
			<?php endfor; ?>
		</div></div>
	<?php endforeach; ?>
</div>

<?php
$featured = class_exists( 'WooCommerce' ) ? linus_featured_products( 8 ) : array();
if ( $featured ) :
	?>
<section class="lp-section lp-popular" aria-labelledby="fav-title">
	<div class="container">
		<h2 id="fav-title" class="lp-display lp-center"><?php linus_e( 'Unsere beliebten' ); ?><br><?php linus_e( 'Pizzen' ); ?></h2>
		<p class="lp-sub lp-center"><?php linus_e( 'Jede Pizza mit Käse, Tomatensauce und Oregano, von Junior Ø22 cm bis zur Party-Pizza 60×40 cm.' ); ?></p>
		<div class="lp-popular__grid" data-stagger>
			<?php foreach ( $featured as $i => $product ) : ?>
				<?php linus_render_product( $product, 'feature', $i ); ?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php if ( $cats ) : ?>
<section class="lp-section lp-dark lp-cats" aria-labelledby="cats-title">
	<div class="container">
		<h2 id="cats-title" class="lp-display lp-center is-accent"><?php linus_e( 'Wonach ist' ); ?><br><?php linus_e( 'dir heute?' ); ?></h2>
		<ul class="lp-cats__grid" data-stagger>
			<?php foreach ( $cats as $cat ) : ?>
				<li data-stagger-item>
					<a class="lp-cat" href="#cat-<?php echo esc_attr( $cat->slug ); ?>">
						<span class="lp-cat__head">
							<strong><?php echo esc_html( linus_cat_name( $cat ) ); ?></strong>
							<?php echo linus_icon( 'arrow', 18, 'lp-cat__arrow' ); // phpcs:ignore ?>
						</span>
						<small><?php echo esc_html( sprintf( linus_t( '%s Gerichte' ), $cat->count ) ); ?></small>
						<img src="<?php echo esc_url( linus_category_photo_url( $cat->slug, 480 ) ); ?>" alt="" width="480" height="300" loading="lazy">
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php endif; ?>

<?php if ( ! empty( $b['offers_daily'] ) || ! empty( $b['offers_lunch'] ) ) : ?>
<section class="lp-section lp-deals" id="offers" aria-labelledby="offers-title">
	<div class="container lp-deals__grid">
		<div class="lp-deals__media" aria-hidden="true">
			<span class="lp-deals__sun"></span>
			<img src="<?php echo esc_url( linus_unsplash( $photos['pizza'][1], 700, 700 ) ); ?>" alt="" width="700" height="700" loading="lazy">
		</div>
		<div class="lp-deals__copy">
			<h2 id="offers-title" class="lp-display"><?php linus_e( 'Jeden Tag' ); ?><br><?php linus_e( 'ein Angebot' ); ?></h2>
			<p class="lp-sub"><?php linus_e( 'Angebote gelten nicht an Feiertagen.' ); ?></p>
			<div class="offers__grid">
				<div class="offers__card" data-reveal>
					<h3><?php linus_e( 'Tagesangebot' ); ?></h3>
					<ul class="offers__list">
						<?php foreach ( $b['offers_daily'] as $day => $offer ) : ?>
							<li class="<?php echo $day === $today ? 'is-today' : ''; ?>">
								<span class="offers__day"><?php echo esc_html( linus_day_names()[ $day ] ); ?><?php echo $day === $today ? ' <em class="today">' . esc_html( linus_t( 'Heute' ) ) . '</em>' : ''; ?></span>
								<span class="offers__what"><?php echo esc_html( linus_t( $offer[0] ) ); ?><?php echo $offer[2] ? ' <small>(' . esc_html( linus_t( $offer[2] ) ) . ')</small>' : ''; ?></span>
								<strong class="offers__price"><?php echo esc_html( $offer[1] ); ?></strong>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div class="offers__card offers__card--lunch" data-reveal>
					<h3><?php linus_e( 'Mittagsangebot' ); ?></h3>
					<ul class="offers__list">
						<?php foreach ( $b['offers_lunch'] as $offer ) : ?>
							<li>
								<span class="offers__what"><?php echo esc_html( linus_t( $offer[0] ) ); ?></span>
								<strong class="offers__price"><?php echo esc_html( $offer[1] ); ?></strong>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="offers__fine"><?php echo esc_html( sprintf( linus_t( 'Bestell per Telefon %1$s oder per SMS & WhatsApp %2$s.' ), $b['phone_display'], $b['whatsapp_display'] ) ); ?></p>
				</div>
			</div>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="lp-section lp-yellow lp-why" aria-labelledby="why-title">
	<div class="container">
		<h2 id="why-title" class="lp-display lp-center"><?php linus_e( 'Warum' ); ?><br><?php linus_e( 'Linus?' ); ?></h2>
		<ul class="lp-why__grid" data-stagger>
			<li data-stagger-item>
				<?php echo linus_icon( 'flame', 30 ); // phpcs:ignore ?>
				<h3><?php linus_e( 'Frisch zubereitet' ); ?></h3>
				<p><?php linus_e( 'Alle Gerichte werden erst nach deiner Bestellung frisch zubereitet.' ); ?></p>
			</li>
			<li data-stagger-item>
				<?php echo linus_icon( 'truck', 30 ); // phpcs:ignore ?>
				<h3><?php linus_e( 'Heiß geliefert' ); ?></h3>
				<p><?php echo esc_html( sprintf( linus_t( 'Im Warmhaltebehälter zu dir, Lieferkosten nur %s.' ), linus_price( $delivery['fee'] ) ) ); ?></p>
			</li>
			<li data-stagger-item>
				<?php echo linus_icon( 'heart', 30 ); // phpcs:ignore ?>
				<h3><?php linus_e( 'Für alle etwas' ); ?></h3>
				<p><?php linus_e( 'Von der Linus Kinderbox bis zur Party-Pizza 60×40 cm, dazu Currys, Gyros und Schnitzel.' ); ?></p>
			</li>
			<li data-stagger-item>
				<?php echo linus_icon( 'phone', 30 ); // phpcs:ignore ?>
				<h3><?php linus_e( 'Bestell, wie du willst' ); ?></h3>
				<p><?php echo esc_html( sprintf( linus_t( 'Online, per Telefon %1$s oder per SMS & WhatsApp %2$s.' ), $b['phone_display'], $b['whatsapp_display'] ) ); ?></p>
			</li>
		</ul>
	</div>
</section>

<section class="lp-section lp-dark lp-area" aria-labelledby="area-title">
	<div class="container">
		<h2 id="area-title" class="lp-display lp-center is-accent"><?php linus_e( 'Wir liefern' ); ?><br><?php linus_e( 'in deinen Kiez' ); ?></h2>
		<p class="lp-sub lp-center"><?php echo esc_html( sprintf( linus_t( 'Lieferkosten %s. Der Mindestbestellwert hängt von deiner Postleitzahl ab.' ), linus_price( $delivery['fee'] ) ) ); ?></p>
		<div class="lp-area__map">
			<?php foreach ( linus_delivery_tiers() as $n => $tier ) : ?>
				<div class="lp-area__tier lp-area__tier--<?php echo (int) $n + 1; ?>">
					<p class="lp-area__min"><?php echo esc_html( sprintf( linus_t( 'ab %s' ), linus_price( $tier['min_order'] ) ) ); ?></p>
					<ul>
						<?php foreach ( $tier['zips'] as $zip ) : ?>
							<li><?php echo linus_icon( 'pin', 14 ); // phpcs:ignore ?><?php echo esc_html( $zip ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="lp-sub lp-center"><?php echo esc_html( sprintf( linus_t( 'Andere PLZ? Ruf uns an: %s' ), $b['phone_display'] ) ); ?> · <?php linus_e( 'Abholung ist immer möglich.' ); ?></p>
	</div>
</section>

<section class="lp-menu" id="menu" aria-labelledby="menu-title">
	<div class="container">
		<div class="lp-menu__head">
			<h2 id="menu-title" class="lp-serif"><?php linus_e( 'Unsere' ); ?> <span class="is-accent"><?php linus_e( 'Speisekarte' ); ?></span></h2>
			<p class="lp-sub"><?php echo esc_html( sprintf( linus_t( 'Wähle aus %1$s Gerichten. Mindestbestellwert für Lieferung je nach Postleitzahl ab %2$s, Liefergebühr %3$s.' ), $dishes, linus_price( $delivery['min_order'] ), linus_price( $delivery['fee'] ) ) ); ?></p>
		</div>
	</div>

	<?php if ( ! $cats ) : ?>
		<div class="container"><p class="notice"><?php linus_e( 'Die Speisekarte ist noch leer.' ); ?> Im Admin-Bereich unter <em>Design → Linus Einrichtung</em> kannst du sie mit einem Klick importieren.</p></div>
	<?php else : ?>
		<div class="menu-bar" data-menu-bar>
			<div class="container menu-bar__inner">
				<nav class="menu-tabs" aria-label="<?php echo esc_attr( linus_t( 'Kategorien' ) ); ?>" data-menu-tabs>
					<?php foreach ( $cats as $i => $cat ) : ?>
						<a class="menu-tab<?php echo 0 === $i ? ' is-active' : ''; ?>" href="#cat-<?php echo esc_attr( $cat->slug ); ?>" data-tab="cat-<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( linus_cat_name( $cat ) ); ?></a>
					<?php endforeach; ?>
				</nav>
				<div class="menu-tools">
					<label class="search">
						<span class="screen-reader-text"><?php linus_e( 'Speisekarte durchsuchen' ); ?></span>
						<?php echo linus_icon( 'search', 18 ); // phpcs:ignore ?>
						<input type="search" placeholder="<?php echo esc_attr( linus_t( 'Gericht oder Zutat suchen' ) ); ?>" data-menu-search autocomplete="off">
					</label>
					<button type="button" class="filter" aria-pressed="false" data-filter="vegetarisch"><?php echo linus_icon( 'sprout', 16 ); // phpcs:ignore ?><?php linus_e( 'Vegetarisch' ); ?></button>
					<button type="button" class="filter" aria-pressed="false" data-filter="scharf"><?php echo linus_icon( 'flame', 16 ); // phpcs:ignore ?><?php linus_e( 'Scharf' ); ?></button>
				</div>
			</div>
		</div>

		<div class="container menu__body">
			<?php foreach ( $cats as $cat ) : ?>
				<section class="menu-cat" id="cat-<?php echo esc_attr( $cat->slug ); ?>" aria-labelledby="h-<?php echo esc_attr( $cat->slug ); ?>" data-menu-cat>
					<header class="menu-cat__head">
						<h3 id="h-<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( linus_cat_name( $cat ) ); ?></h3>
						<?php if ( $cat->description ) : ?>
							<p><?php echo esc_html( linus_cat_intro( $cat ) ); ?></p>
						<?php endif; ?>
					</header>
					<div class="menu-cat__list">
						<?php foreach ( linus_menu_products( $cat->slug ) as $product ) : ?>
							<?php linus_render_product( $product, 'row' ); ?>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endforeach; ?>
			<p class="menu__empty" data-menu-empty hidden><?php linus_e( 'Keine Gerichte gefunden. Versuch es mit einem anderen Suchbegriff.' ); ?></p>
			<p class="menu__source"><?php linus_e( 'Allergene und Zusatzstoffe erfährst du telefonisch unter' ); ?> <a href="<?php echo esc_attr( linus_tel_href() ); ?>"><?php echo esc_html( $b['phone_display'] ); ?></a>.</p>
		</div>
	<?php endif; ?>
</section>

<?php get_template_part( 'template-parts/reservation-form' ); ?>

<section class="lp-section lp-cream lp-banner-wrap">
	<div class="container">
		<div class="lp-banner" data-reveal>
			<div class="lp-banner__copy">
				<h2 class="lp-display"><?php linus_e( 'Hunger?' ); ?><br><?php linus_e( 'Wir liefern' ); ?><br><?php linus_e( 'heiß.' ); ?></h2>
				<p><?php echo esc_html( sprintf( linus_t( 'Bestell online, zahl bar bei Lieferung oder hol dein Essen in %s selbst ab.' ), $b['pickup_time'] ) ); ?></p>
				<a class="btn btn--dark" href="#menu"><?php linus_e( 'Bestellung starten' ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
			</div>
			<div class="lp-banner__media" aria-hidden="true">
				<img src="<?php echo esc_url( linus_unsplash( $photos['pizza'][4], 700, 700 ) ); ?>" alt="" width="700" height="700" loading="lazy">
				<span class="lp-banner__badge"><strong><?php echo esc_html( linus_price( $delivery['fee'] ) ); ?></strong><?php linus_e( 'Lieferkosten' ); ?></span>
			</div>
		</div>
	</div>
</section>

<section class="lp-section lp-cream lp-contact" id="contact" aria-labelledby="contact-title">
	<div class="container contact__grid">
		<div class="contact__info" data-reveal>
			<h2 id="contact-title" class="lp-display"><?php linus_e( 'So findest' ); ?><br><?php linus_e( 'du uns' ); ?></h2>
			<ul class="info-list">
				<li>
					<span class="info-list__icon"><?php echo linus_icon( 'pin', 22 ); // phpcs:ignore ?></span>
					<span><strong><?php linus_e( 'Adresse' ); ?></strong><?php echo esc_html( $b['street'] ); ?>, <?php echo esc_html( $b['zip'] . ' ' . $b['city'] ); ?></span>
				</li>
				<li>
					<span class="info-list__icon"><?php echo linus_icon( 'phone', 22 ); // phpcs:ignore ?></span>
					<span><strong><?php linus_e( 'Telefon' ); ?></strong><a href="<?php echo esc_attr( linus_tel_href() ); ?>"><?php echo esc_html( $b['phone_display'] ); ?></a><?php if ( ! empty( $b['phone2_display'] ) ) : ?> <?php linus_e( 'oder' ); ?> <?php echo esc_html( $b['phone2_display'] ); ?><?php endif; ?></span>
				</li>
				<?php if ( ! empty( $b['whatsapp'] ) ) : ?>
				<li>
					<span class="info-list__icon"><?php echo linus_icon( 'mail', 22 ); // phpcs:ignore ?></span>
					<span><strong><?php linus_e( 'SMS & WhatsApp' ); ?></strong><a href="<?php echo esc_url( 'https://wa.me/' . preg_replace( '/\D/', '', $b['whatsapp'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $b['whatsapp_display'] ); ?></a><?php if ( ! empty( $b['fax_display'] ) ) : ?><br><small><?php echo esc_html( linus_t( 'Fax' ) . ': ' . $b['fax_display'] ); ?></small><?php endif; ?></span>
				</li>
				<?php endif; ?>
				<?php if ( $b['email'] ) : ?>
				<li>
					<span class="info-list__icon"><?php echo linus_icon( 'mail', 22 ); // phpcs:ignore ?></span>
					<span><strong><?php linus_e( 'E-Mail' ); ?></strong><a href="mailto:<?php echo esc_attr( $b['email'] ); ?>"><?php echo esc_html( $b['email'] ); ?></a></span>
				</li>
				<?php endif; ?>
				<li>
					<span class="info-list__icon"><?php echo linus_icon( 'clock', 22 ); // phpcs:ignore ?></span>
					<span>
						<strong><?php linus_e( 'Öffnungszeiten' ); ?></strong>
						<span class="status <?php echo $status['open'] ? 'status--open' : 'status--closed'; ?>"><span class="status__dot" aria-hidden="true"></span><?php echo esc_html( $status['label'] ); ?></span>
					</span>
				</li>
			</ul>
			<table class="hours">
				<caption class="screen-reader-text"><?php linus_e( 'Öffnungszeiten' ); ?></caption>
				<tbody>
				<?php foreach ( linus_day_names() as $num => $day ) : ?>
					<tr<?php echo $num === $today ? ' class="is-today"' : ''; ?>>
						<th scope="row"><?php echo esc_html( $day ); ?><?php echo $num === $today ? ' <span class="today">' . esc_html( linus_t( 'Heute' ) ) . '</span>' : ''; ?></th>
						<td><?php echo esc_html( linus_time_range( $b['hours'][ $num ][0], $b['hours'][ $num ][1] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<a class="btn btn--dark" href="<?php echo esc_url( $b['maps_url'] ); ?>" target="_blank" rel="noopener"><?php linus_e( 'Route planen' ); ?> <?php echo linus_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
		</div>

		<div class="map" data-map data-src="<?php echo esc_url( $b['maps_embed'] ); ?>" data-reveal>
			<div class="map__consent">
				<?php echo linus_icon( 'pin', 36 ); // phpcs:ignore ?>
				<p><strong><?php echo esc_html( $b['street'] . ', ' . $b['city'] ); ?></strong></p>
				<p><?php linus_e( 'Beim Laden der Karte werden Daten an Google übertragen.' ); ?></p>
				<button type="button" class="btn btn--ghost" data-map-load><?php linus_e( 'Karte laden' ); ?></button>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
