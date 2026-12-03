/**
 * Builds data/menu.json from the client's printed menu
 * ("Linus Pizza Menua Organised.pdf", Linus Pizza Eck Leipzig, received 2026-12-03).
 *
 *   node data/build-menu.js
 *
 * Item numbers are the menu numbers from the PDF; the SKU is "LP-" + that number, which is also
 * what the receipt prints ("2x 2. Margherita"). Options:
 *   size   – required choice with its own price (Pizza Junior / 26 / 30 / Family / Party, 10 / 15 Stk. …)
 *   addons – extras from a group in inc/options.php (pizza, wahl, extra, schnitzel, griechisch, broetchen)
 *   toggle – one optional surcharge ("mit Tzatziki +1,00 €", "mit Käse +1,00 €")
 *   choice – required choice without surcharge (Beilage, Nudelsorte, Dressing, Sorte)
 */
const fs = require('fs');
const path = require('path');

const p = (s) => s.replace(',', '.');
const sizes = (label, ...list) => ({ type: 'size', key: 'size', label, choices: list.map(([key, l, price]) => ({ key, label: l, price: p(price) })) });
const choice = (key, label, choices) => ({ type: 'choice', key, label, choices });
const addons = (group) => ({ type: 'addons', group });
const toggle = (label, price) => ({ type: 'toggle', key: 'cheese', label, price: p(price) });
const TZATZIKI = toggle('Mit Tzatziki', '1,00');
const EXTRA = addons('extra');
const VEG = ['vegetarisch'];
const HOT = ['scharf'];

// "Beliebte Pizzen" on the homepage (only items in the pizza category count).
const featured = ['Margherita', 'Salami', 'Hawaii', 'Linus Spezialitäten', 'Indische Spezialitäten', 'Quattro Formaggi', 'Mafia', 'Mykonos'];

function item(no, name, description, price, opts = {}) {
	const options = opts.options || [];
	const sizeOpt = options.find((o) => o.type === 'size');
	const base = sizeOpt ? sizeOpt.choices[0].price : p(price);
	const num = String(no);
	return {
		sku: 'LP-' + num.padStart(3, '0'),
		number: /^\d+$/.test(num) ? no : num,
		name,
		description,
		price: base,
		tags: opts.tags || [],
		featured: false,
		...(options.length ? { options } : {}),
	};
}

const categories = [];
const cat = (slug, name, intro, items) => categories.push({ slug, name, intro, items });

/* ---------------------------------------------------------------- Pizza */
const pizzaSizes = (a, b, c, d, e) => sizes('Größe',
	['junior', 'Junior Ø22 cm', a],
	['26', 'Normal Ø26 cm', b],
	['30', 'Groß Ø30 cm', c],
	['family', 'Family 46×33 cm', d],
	['party', 'Party 60×40 cm', e]);
const STD = ['6,00', '8,90', '10,50', '18,50', '22,00'];
const SPEZ = ['7,50', '9,90', '12,99', '22,00', '27,00'];
const pizza = (no, name, desc, prices, extra = {}) => item(no, name, desc, prices[0], {
	tags: extra.tags,
	// One addons group per dish: "5 Zutaten nach Wunsch" brings its own (inclusive) list instead.
	options: [pizzaSizes(...prices), ...(extra.options || [addons('pizza')])].concat(extra.options && !extra.options.some((o) => o.type === 'addons') ? [addons('pizza')] : []),
});

cat('pizza', 'Pizza', 'Alle mit Käse (Edamer 40 %), Tomatensauce & Oregano. Jeder Zusatzwunsch: Junior 0,80 € · Normal 1,00 € · Groß 1,50 € · Family 2,00 € · Party 3,00 €.', [
	item(1, 'Pizzabrot', 'mit Tomaten- oder Knoblauchsauce', '2,50', {
		tags: VEG,
		options: [sizes('Größe', ['26', 'Normal Ø26 cm', '2,50'], ['30', 'Groß Ø30 cm', '3,00']), choice('sauce', 'Sauce', ['Tomatensauce', 'Knoblauchsauce'])],
	}),
	pizza(2, 'Margherita', 'Tomatensauce, Käse', STD, { tags: VEG }),
	pizza(3, 'Funghi', 'Champignons', STD, { tags: VEG }),
	pizza(4, 'Salami', 'mit Salami', STD),
	pizza(5, 'Prosciutto', 'Vorderschinken', STD),
	pizza(6, 'Roma', 'Salami und Vorderschinken', SPEZ),
	pizza(7, 'Hawaii', 'Vorderschinken, Ananas, Curry', SPEZ),
	pizza(8, 'Regina', 'Vorderschinken, Champignons, Peperoni', SPEZ),
	pizza(9, 'Royal', 'Vorderschinken, Salami, Champignons, Peperoni, Oliven', SPEZ),
	pizza(10, 'Ancona', 'Vorderschinken, Salami, Champignons, Zwiebeln', SPEZ),
	pizza(11, 'Indische Spezialitäten', 'Vorderschinken, Salami, Zwiebeln, Champignons, Curry, gekochte Eier, Knoblauch, indische Gewürze', SPEZ),
	pizza(12, 'Milano', 'Vorderschinken, Salami, Speck, Jalapeños, Knoblauch, Zwiebeln, Hackfleisch', SPEZ, { tags: HOT }),
	pizza(13, 'Gyros', 'Zwiebeln, Gyros, auf Wunsch mit Tzatziki (+1,00 €)', SPEZ, { options: [TZATZIKI] }),
	pizza(14, 'Mykonos', 'Gyros, Hähnchen, Zwiebeln, Mais, Hirtenkäse, auf Wunsch mit Tzatziki (+1,00 €)', SPEZ, { options: [TZATZIKI] }),
	pizza(15, 'Vier Ecken', 'Salami, Vorderschinken, Hähnchenfleisch, Gyros, Zwiebeln', SPEZ),
	pizza(16, 'Atlanta', 'Hackfleisch, Hähnchenbrustfilet, Mais, Zwiebeln, Hirtenkäse', SPEZ),
	pizza(17, 'Linus Spezialitäten', 'Hähnchenfleisch, Brokkoli, Zwiebeln, indische Gewürze', SPEZ),
	pizza(18, 'Nizza', 'Thunfisch, Zwiebeln', SPEZ),
	pizza(19, 'Tonno', 'Thunfisch, Zwiebeln, Knoblauch, Kapern', SPEZ),
	pizza(20, 'Frutti di Mare', 'Meeresfrüchte, Knoblauch, Zwiebeln', SPEZ),
	pizza(21, 'Salmone', 'Lachs, frische Tomaten, Mozzarella', SPEZ),
	pizza(22, 'Scampi', 'Scampi, Artischocken, Zwiebeln, Oliven, Knoblauch', SPEZ),
	pizza(23, 'Tornado', 'Salami, Thunfisch, Zwiebeln, Peperoni, Ei', SPEZ),
	pizza(24, 'Amore', 'Vorderschinken, Mozzarella, Zwiebeln, Paprika, Oliven', SPEZ),
	pizza(25, '4 Jahreszeiten', 'Salami, Vorderschinken, Champignons, Paprika', SPEZ),
	pizza(26, 'Pizza vegetarisch', 'Champignons, Zwiebeln, Paprika, auf Wunsch scharf', SPEZ, { tags: VEG, options: [choice('spice', 'Schärfe', ['normal', 'scharf'])] }),
	pizza(27, 'Ruccola Pizza', 'frische Tomaten, Parmesan, Ruccola, Mozzarella', SPEZ, { tags: VEG }),
	pizza(28, 'Ruccola Spezial', 'Scampi, Bacon, Ruccola, Parmesan, Tomate', SPEZ),
	pizza(29, 'Spinaci', 'Vorderschinken, Blattspinat, Mozzarella, Ei, Tomate', SPEZ),
	pizza(30, 'Quattro Formaggi', 'Mozzarella, Gorgonzola, Parmesankäse, Edamer', SPEZ, { tags: VEG }),
	pizza(31, 'Chicken Curry', 'Curry-Tomatensauce, Hähnchenfleisch, Ananas', SPEZ),
	pizza(32, 'Hollandaise', 'Hähnchenfleisch, Brokkoli, Spargel, Soße Hollandaise', SPEZ),
	pizza(33, 'Hollandaise II', 'Vorderschinken, Zwiebeln, Hähnchenbrust, Brokkoli, Mais', SPEZ),
	pizza(34, 'Mafia', 'Hähnchenbrust, Vorderschinken, Brokkoli, Paprika, scharf', SPEZ, { tags: HOT }),
	pizza(35, 'Barbeque', 'Barbequesauce, Hackfleisch, Salami, Zwiebeln, Mais', SPEZ),
	pizza(36, 'Barbeque Bacon', 'Barbequesauce, Hackfleisch, Bacon, Mais', SPEZ),
	pizza(37, 'Istanbul', 'Halloumi, Hirtenkäse, Gyros, Zwiebeln, scharf', SPEZ, { tags: HOT }),
	pizza(38, 'Hot Dog', 'Wiener Würstchen, Gewürzgurken, Röstzwiebeln, Barbequesauce, Ketchup', SPEZ),
	pizza(39, '5 Zutaten nach Wunsch', 'Wähle unten deine 5 Zutaten.', ['7,50', '10,50', '12,99', '22,00', '27,00'], { options: [addons('wahl')] }),
	pizza(40, 'American Hot', 'Salami, Röstzwiebeln, Jalapeños', SPEZ, { tags: HOT }),
	pizza(41, 'New York', 'BBQ-Sauce, Hähnchen, Paprika, Röstzwiebeln', SPEZ),
	pizza(42, 'Vegetarisch 2', 'Auberginen, Zucchini, Mais, Brokkoli', SPEZ, { tags: VEG }),
	pizza(43, 'Pommes Pizza', 'Curryketchup, Pommes, Mozzarella, Curry', SPEZ, { tags: VEG }),
	pizza(44, 'Capriciosa', 'Vorderschinken, Mozzarella, frische Tomaten, Basilikum', SPEZ),
]);

/* ---------------------------------------------------------------- Calzone */
const calzoneSizes = sizes('Größe', ['26', 'Ø26 cm', '9,99'], ['30', 'Ø30 cm', '12,99']);
const calzone = (no, name, desc, more = [], tags = []) => item(no, name, desc, '9,99', { tags, options: [calzoneSizes, ...more] });
cat('calzone', 'Calzone', 'Gefüllte, zusammengeklappte Pizza.', [
	calzone(46, 'Calzone Classic', 'Vorderschinken, Salami, Paprika, Hackfleisch'),
	calzone(47, 'Calzone Mozzarella', 'Mozzarella, Vorderschinken, Champignons, Ei'),
	calzone(48, 'Calzone Gyros', 'Gyros, Zwiebeln, Champignons, auf Wunsch mit Tzatziki (+1,00 €)', [TZATZIKI]),
	calzone(49, 'Calzone Vegetaria', 'gebratene Champignons, Paprika, Brokkoli, Zwiebeln, Mais', [], VEG),
	calzone(50, 'Calzone Pollo', 'Hähnchenbrustfilet, Paprika, Mais, Hackfleisch'),
	calzone(51, 'Calzone nach Wahl', '5 Zutaten Ihrer Wahl', [addons('wahl')]),
]);

/* ---------------------------------------------------------------- Nudeln */
const NUDEL = choice('pasta', 'Nudelsorte', ['Spaghetti', 'Makkaroni', 'Tortellini', 'Rigatoni']);
const nudel = (no, name, desc, price, tags = []) => item(no, name, desc, price, { tags, options: [NUDEL] });
cat('nudeln', 'Nudelgerichte', 'Auf Wunsch mit Spaghetti, Makkaroni, Tortellini oder Rigatoni. Mittagsangebot: alle Nudelgerichte (60–79) 8,50 €.', [
	nudel(60, 'Napoli', 'mit Tomatensoße', '8,90', VEG),
	nudel(61, 'Bolognese', 'mit Hackfleischsoße', '8,90'),
	nudel(62, 'Carbonara – original', 'Vorderschinkenspeck, Parmesan, Ei-Sahnesoße', '9,50'),
	nudel(63, 'Alla Tonno', 'Thunfisch, Zwiebeln und Tomatensoße', '9,50'),
	nudel(64, 'Frutti di Mare', 'Tomaten, Meeresfrüchte und Knoblauch', '9,50'),
	nudel(67, 'Arrabiata – original', 'Zwiebeln, Chilischote, Speck, Knoblauch, Tomatensoße, Parmesan', '9,50', HOT),
	nudel(68, 'Vegetara', 'Brokkoli, Zucchini, Zwiebeln und Tomaten-Sahnesoße', '9,50', VEG),
	nudel(70, 'Alla Panna', 'Vorderschinken, Champignons, Sahnesoße und Parmesankäse', '9,50'),
	nudel(71, 'Primavera', 'Erbsen, Tomaten, Sahne, Tomaten-Sahnesoße und Vorderschinken', '9,50'),
	nudel(72, 'Alla Gorgonzola', 'Vorderschinken, Gorgonzola und Sahnesoße', '9,50'),
	nudel(74, 'Alla Spinaci', 'Spinat in Sahnesoße und Vorderschinken', '9,50'),
	nudel(75, 'Euro Nudel', 'Hühnerbrust, Brokkoli und Sahnesoße', '9,50'),
	nudel(76, 'Alla Brokkoli', 'Brokkoli, Erbsen, Vorderschinken und Sahnesoße', '9,50'),
	nudel(77, 'Formaggi', 'Sahnesoße mit 4 verschiedenen Käsesorten', '9,50', VEG),
	nudel(78, 'Salmone', 'mit Lachssahnesoße', '9,50'),
	nudel(79, 'Nudeln Gyros', 'Gyrosfleisch und Soße', '9,50'),
]);

/* ---------------------------------------------------------------- Gnocchi */
cat('gnocchi', 'Gnocchi', 'Extra Zutat +1,00 €.', [
	item(85, 'Gnocchi Napoli', 'mit Tomaten- oder Hackfleischsoße', '9,50', { options: [choice('sauce', 'Soße', ['Tomatensoße', 'Hackfleischsoße']), EXTRA] }),
	item(86, 'Gnocchi Spezial', 'mit frischen Tomaten, Mozzarella, Basilikum, Olivenöl', '9,50', { tags: VEG, options: [EXTRA] }),
	item(87, 'Gnocchi Carbonara', 'mit Vorderschinken, Ei, Champignons in Sahnesoße', '9,50', { options: [EXTRA] }),
	item(88, 'Gnocchi Gorgonzola', 'mit Gorgonzolasoße', '9,50', { tags: VEG, options: [EXTRA] }),
]);

/* ---------------------------------------------------------------- Überbackenes */
cat('ueberbackenes', 'Überbackenes', 'Aus dem Ofen, mit Käse überbacken.', [
	item(97, 'Lasagne', 'hausgemachter italienischer Nudelauflauf', '9,99'),
	item(99, 'Maccheroni', 'mit frischen Champignons, Paprika, Zwiebel, Hirtenkäse und Tomatensoße', '9,99', { tags: VEG }),
	item(100, 'Brokkoli Spezial', 'Rigatoni auf Spinat mit Käse', '9,99', { tags: VEG }),
	item(102, 'Tortellini al Forno', 'mit Vorderschinken, frischen Champignons, Rahmsoße, Käse', '9,99'),
]);

/* ---------------------------------------------------------------- Aufläufe */
const BASIS = choice('base', 'Basis', ['mit Kartoffeln', 'mit Nudeln']);
const auflauf = (no, name, desc, tags = []) => item(no, name, desc, '9,99', { tags, options: [BASIS, EXTRA] });
cat('auflaeufe', 'Kartoffelaufläufe', 'Mit Käse überbacken, wahlweise mit Nudeln. Mittagsangebot: alle Aufläufe 9,00 €. Extra Zutat +1,00 €.', [
	auflauf(115, 'Brokkoli-Kartoffel-Auflauf', 'Vorderschinken, Champignons, Sahnesoße'),
	auflauf(116, 'Auflauf Hähnchen', 'Brokkoli, Hähnchen, Zwiebeln, Erbsen, Kartoffeln, Tomatensoße'),
	auflauf(120, 'Hackfleisch-Auflauf', 'Kartoffeln, Blumenkohl, Vorderschinken, Hackfleischsoße'),
	auflauf(122, 'Ananas-Hähnchen-Auflauf', 'Hähnchenbrust, Ananas, Kartoffeln, Sahnesoße'),
	auflauf(124, 'Indien-Topf-Broccoli', 'Hähnchenfleisch, Blumenkohl, Champignons, Sahnesoße'),
	auflauf(126, 'Kartoffel-Tomaten-Mozzarella-Auflauf', 'mit frischer Petersilie', VEG),
	auflauf(127, 'Gyros-Auflauf', 'Paprika, Zwiebeln, Kartoffeln, Tomaten-Sahnesoße'),
	auflauf(128, 'Vegetarischer Auflauf', 'Brokkoli, Spinat, Möhren, Sahnesoße', VEG),
	auflauf(129, 'Kartoffel-Auflauf Spargel', 'Spargel, Hähnchenbrust, Brokkoli, Hollandaisesoße'),
]);

/* ---------------------------------------------------------------- Salate */
const DRESSING = choice('dressing', 'Dressing', ['Joghurtdressing', 'Balsamico', 'Frenchdressing']);
const salat = (no, name, desc, price, tags = []) => item(no, name, desc, price, { tags, options: [DRESSING, EXTRA] });
cat('salate', 'Salate', 'Alle mit hausgemachtem Joghurtdressing (auf Wunsch Balsamico- oder Frenchdressing). Mittagsangebot: alle großen Salate 6,99 €. Extra Zutat +1,00 €.', [
	salat(137, 'Insalata Curioli', 'Gurken- und Tomatensalat', '7,00', VEG),
	salat(138, 'Gemischter Salat', 'Eisbergsalat, Tomaten, Gurken, Zwiebeln, frische Paprika, Mais und Möhren', '7,00', VEG),
	salat(140, 'Nizza', 'großer gemischter Salat mit Thunfisch, Krabben und Ei', '8,50'),
	salat(141, 'Griechischer Salat', 'gemischter Salat mit Hirtenkäse, Käse, Oliven und Peperoni', '8,50', VEG),
	salat(142, 'Amerikanischer Salat', 'gemischter Salat mit Pute, Vorderschinken, Käse, Ei und Oliven', '8,50'),
	salat(143, 'Salat Hawaii', 'großer gemischter Salat mit Vorderschinken, Ananas, Käse und Ei', '8,50'),
	salat(145, 'Chefsalat', 'großer gemischter Salat mit Vorderschinken, Mais, Käse und Ei', '8,50'),
	salat(147, 'Chicken Salat', 'gebratene Hähnchenbrust mit Zwiebeln, Paprika, Mozzarella, Mais und Ei', '8,50'),
	salat(148, 'Salat Rot-Weiß', 'Tomaten, Mozzarella, Basilikum', '8,50', VEG),
]);

/* ---------------------------------------------------------------- Fisch */
cat('fisch', 'Fisch', '', [
	item(156, 'Backfisch', 'mit Pommes und Salat', '10,99'),
]);

/* ---------------------------------------------------------------- Schnitzel */
const SCHNITZEL_SIDE = choice('side', 'Beilage', ['Pommes', 'Nudeln', 'Reis']);
const schnitzel = (no, name, desc) => item(no, name, desc, '12,99', { options: [SCHNITZEL_SIDE, addons('schnitzel')] });
cat('schnitzel', 'Schnitzel-Spezialitäten', 'Alle mit Pommes, Nudeln oder Reis und Salat. Auf Wunsch Hähnchenschnitzel +1,00 €, Kroketten oder Bratkartoffeln +1,00 €. Mittagsangebot: alle Schnitzel 10,99 €.', [
	schnitzel(160, 'Schnitzel Champignon', 'Champignons und Zwiebeln in Weißweinsoße'),
	schnitzel(163, 'Schnitzel „Wiener Art“', ''),
	schnitzel(164, 'Jäger-Schnitzel', 'mit Jäger- oder Rahmsoße'),
	schnitzel(165, 'Zigeuner-Schnitzel', 'mit Zigeunersoße'),
	schnitzel(166, 'Zwiebel-Champignon-Schnitzel', 'gebratene Zwiebeln und frische Champignons'),
	schnitzel(167, 'Holsteiner-Schnitzel', 'mit Spiegelei, Pommes und Salat'),
	schnitzel(168, 'Spargel-Schnitzel', 'mit Spargel und Soße Hollandaise'),
	schnitzel(169, 'Hawaii-Schnitzel', 'mit Ananas und Käse überbacken'),
	schnitzel(170, 'Schlemmer-Schnitzel', 'mit frischen Champignonköpfen und Sauce Béarnaise'),
	schnitzel(171, 'Brokkoli-Schnitzel', 'mit Brokkoli und Sauce Béarnaise'),
	schnitzel(172, 'Bolognese-Schnitzel', 'mit Bolognesesoße, Vorderschinken und Käse überbacken'),
	schnitzel(173, 'Schnitzel Blumenkohl', 'mit Blumenkohl und Sauce Hollandaise'),
	schnitzel(174, 'Schnitzel-Spezial', 'mit Hirtenkäse überbacken in Tomaten-Sahnesoße'),
	schnitzel(175, 'Schnitzel Mozzarella', 'mit Mozzarella, frischen Tomaten und Käse überbacken'),
	schnitzel(180, 'Gorgonzola-Schnitzel', 'mit Gorgonzolasahnesoße'),
	schnitzel(182, 'Cordon Bleu', ''),
]);

/* ---------------------------------------------------------------- Fleischgerichte */
const MEAT_SIDE = choice('side', 'Beilage', ['Pommes', 'Kroketten', 'Reis']);
const fleisch = (no, name, desc) => item(no, name, desc, '13,50', { options: [MEAT_SIDE, EXTRA] });
cat('fleisch', 'Fleischgerichte', 'Alle mit Pommes, Kroketten oder Reis und Salat. Extra Zutat +1,00 €.', [
	fleisch(185, 'Scaloppine al Spinaci', '3 kleine Steaks mit Spinat und Käse überbacken'),
	fleisch(188, 'Scaloppine Gorgonzola', '3 kleine Steaks mit Käse überbacken'),
	fleisch(189, 'Scaloppine al Funghi', '3 Medaillons mit Champignons in Sahnesoße'),
]);

/* ---------------------------------------------------------------- Griechisch */
const GR_SIDE = choice('side', 'Beilage', ['Pommes', 'Nudeln', 'Reis']);
const gr = (no, name, desc, withSide = true) => item(no, name, desc, '13,00', { options: [...(withSide ? [GR_SIDE] : []), addons('griechisch')] });
cat('griechisch', 'Griechische Spezialitäten', 'Mit Pommes, Nudeln oder Reis und Salat. Auf Wunsch Kroketten oder Bratkartoffeln +1,00 €. Extra Zutat +1,00 €.', [
	gr(205, 'Gyros Hawaii', 'Gyros mit Ananas, Sahnesauce und Käse überbacken, mit Pommes und Tzatziki', false),
	gr(206, 'Gyros aus dem Backofen', 'mit Käse überbacken und Pommes, Tzatziki und Tomatensoße', false),
	gr(207, 'Gyros Spezial', 'frische Champignons, Zwiebeln, Tomaten, Sahnesoße, Tzatziki und Pommes', false),
	gr(208, 'Gyros Teller', 'mit Tzatziki und Pommes', false),
	gr(209, 'Gyros Zucchini', 'Gyros mit Paprika, Zucchini, Tomatensahnesauce und Käse überbacken, dazu Pommes', false),
	gr(210, 'Halloumi-Teller', 'mit Hähnchen, Halloumi, Pommes und Tzatziki', false),
]);

/* ---------------------------------------------------------------- Indisch */
const INDIAN_SIDE = choice('side', 'Beilage', ['Reis', 'Indisches Fladenbrot']);
const indisch = (no, name, desc, price, tags = []) => item(no, name, desc, price, { tags, options: [INDIAN_SIDE, EXTRA] });
cat('indisch', 'Indische Hauptgerichte', 'Alle mit Salatbeilage und wahlweise mit Reis oder indischem Fladenbrot. Extra Zutat +1,00 €.', [
	indisch(239, 'Maghani Murgh', 'Hähnchen mit frischen Tomaten in Joghurt-Sahnesoße', '12,99'),
	indisch(240, 'Chicken Curry', 'Hähnchen in Soße', '12,99'),
	indisch(241, 'Murgh Palak', 'Hähnchenbrust in Spinat gekocht', '12,99'),
	indisch(247, 'Chicken Tikka', 'Hähnchenfleisch pikant im Ofen geröstet, scharf', '12,99', HOT),
	indisch(248, 'Chicken Vindaloo', 'Hähnchenfleisch in scharfer Currysoße, Kartoffeln', '12,99', HOT),
	indisch(249, 'Chicken Chilli', 'mit Paprika und Tomaten in scharfer Soße', '12,99', HOT),
	indisch(252, 'Murgh Handi Biryani', 'Reispfanne mit Hähnchenbrust', '12,99'),
	indisch(253, 'Chicken Kashmeri', 'mit Hähnchenfleisch, Apfel und Ananas-Curry-Soße', '12,99'),
	indisch(254, 'Chicken Madras', 'mit Hähnchen in scharfer Currysoße, mit Tomaten und Zitrone', '12,99', HOT),
	indisch(257, 'Chicken Korma', 'Curry mit Mandeln, Kokosnuss, Kardamom, mit Sahne verfeinert', '12,99'),
	indisch(258, 'Chicken Masala', 'Curry mit Tomaten, Koriander, gekochtem Ei und verschiedenen Gewürzen', '12,99'),
	indisch(266, 'Mango Chicken Curry', 'Hähnchenfleisch mit Mango, Currysoße und indischen Gewürzen', '12,99'),
]);

cat('indisch-vegetarisch', 'Indisch vegetarisch', 'Alle mit Salatbeilage und wahlweise mit Reis oder indischem Fladenbrot. Extra Zutat +1,00 €.', [
	indisch(243, 'Rajmah Curry', 'Kidneybohnen mit Currysoße und indischen Gewürzen', '12,00', VEG),
	indisch(244, 'Mushroom Curry', 'Champignons mit indischen Gewürzen', '12,00', VEG),
	indisch(245, 'Alu Gobi', 'Blumenkohl mit Kartoffeln in Currysoße', '12,00', VEG),
	indisch(246, 'Bhrta', 'Auberginen gegrillt mit Zwiebeln und Tomaten nach indischer Art', '12,00', VEG),
	indisch(250, 'Palak Panir', 'Spinat mit hausgemachtem Käse nach indischer Art, in Currysoße', '12,00', VEG),
	indisch(251, 'Matar Panir', 'Erbsen mit hausgemachtem Käse in Currysoße', '12,00', VEG),
	indisch(430, 'Egg Curry', 'gekochte Eier (3 Stück) nach indischer Art', '12,00', VEG),
	indisch(432, 'Mix Vegetable', 'nach indischer Art', '12,00', VEG),
	indisch(263, 'Chana Masala', 'Kichererbsen in würziger Currysoße', '12,00', VEG),
	indisch(264, 'Dal Makhani', 'verschiedene indische Linsen, Zwiebel, Ingwer, Tomaten und Currysoße', '12,00', VEG),
	indisch(267, 'Paneer Korma', 'hausgemachter Käse mit Curry-Sahnesoße, Mandeln und Kokosnuss', '12,00', VEG),
	indisch(268, 'Chilli Paneer', 'hausgemachter Käse mit frischen Paprika, Tomatensauce und scharfen Gewürzen', '12,00', [...VEG, ...HOT]),
]);

/* ---------------------------------------------------------------- American Food */
cat('american', 'American Food', '', [
	item(276, 'Hamburger', '', '5,00'),
	item(277, 'Cheeseburger', '', '6,90'),
	item(278, 'Big Burger', 'auf Wunsch mit Käse (+1,00 €)', '8,50', { options: [toggle('Mit Käse', '1,00')] }),
	item('278a', 'Big Burger XXL', 'mit Pommes', '9,90'),
	item(290, 'Crunchy Chickenburger', 'mit crunchy Chicken, Tomaten, Salat, Zwiebeln und Remouladensauce', '6,99'),
	item(291, 'Barbeque Bacon Burger', 'mit BBQ-Sauce, Gewürzgurken, Tomaten, Salat und Käse', '7,00'),
	item(292, 'Hot Burger', 'mit Jalapeños, Gurken, Tomaten, Salat, Zwiebeln und Käse', '7,50', { tags: HOT }),
	item(279, 'Pommes oder Kroketten', '10 Stk., mit Mayo und Ketchup', '4,50', { tags: VEG, options: [choice('kind', 'Sorte', ['Pommes', 'Kroketten'])] }),
	item(280, 'Chicken Nuggets', 'mit Pommes', '8,50', { options: [sizes('Menge', ['10', '10 Stk.', '8,50'], ['15', '15 Stk.', '12,50'])] }),
	item(281, 'Soße extra', 'Mayonnaise, Ketchup oder Asiasoße', '1,00', { options: [choice('sauce', 'Soße', ['Mayonnaise', 'Ketchup', 'Asiasoße'])] }),
	item(282, 'Currywurst', 'mit Pommes Frites', '7,00'),
	item(285, 'Chicken Wings', 'mit Pommes und Asiasoße', '8,50', {
		options: [sizes('Menge', ['6', '6 Stk.', '8,50'], ['12', '12 Stk.', '13,00']), choice('spice', 'Schärfe', ['normal', 'scharf'])],
	}),
	item(287, 'Country Potatoes', 'mit Tzatziki', '4,50', { tags: VEG }),
	item(288, 'Mix', '5 Chicken Wings, 5 Chicken Nuggets, 5 Kroketten mit Asiasoße', '9,00'),
	item(289, 'Tzatziki oder Joghurt', '', '1,00', {
		tags: VEG,
		options: [sizes('Menge', ['125', '125 g', '1,00'], ['200', '200 g', '2,00']), choice('kind', 'Sorte', ['Tzatziki', 'Joghurt'])],
	}),
]);

/* ---------------------------------------------------------------- Fladenbrot */
cat('fladenbrot', 'Fladenbrot (gerollt)', 'Alle mit Salat, Tomaten, Gurken und Joghurtdressing.', [
	item(300, 'Fladenbrot Hawaii', 'mit Vorderschinken und Ananas', '7,00'),
	item(301, 'Fladenbrot Halloumi', 'mit Halloumi', '7,00', { tags: VEG }),
	item(303, 'Fladenbrot Hähnchen', 'mit Hähnchenbrust und Champignons', '7,00'),
	item(304, 'Gerolltes Fladenbrot Gyros', 'mit Gyros, Hirtenkäse, Zwiebeln, Tzatziki', '7,00'),
]);

/* ---------------------------------------------------------------- Pizzabrötchen */
const broetchen = (no, name, desc, tags = []) => item(no, name, desc, '9,99', { tags, options: [addons('broetchen')] });
cat('pizzabroetchen', 'Gefüllte Pizzabrötchen', '10 Stück. Mit Joghurtdip oder Tzatziki +1,00 €, Extra Zutat +1,00 €.', [
	broetchen(315, 'Pizzabrötchen Salami', '10 Stk. mit Käse und Salami'),
	broetchen(316, 'Pizzabrötchen Prosciutto', '10 Stk. mit Käse und Vorderschinken'),
	broetchen(317, 'Pizzabrötchen Hawaii', '10 Stk. mit Käse, Vorderschinken und Ananas'),
	broetchen(318, 'Pizzabrötchen Tonno', '10 Stk. mit Käse, Thunfisch und Zwiebeln'),
	broetchen(319, 'Pizzabrötchen Italia', '10 Stk. mit Käse, Mozzarella und Tomaten', VEG),
]);

/* ---------------------------------------------------------------- Omelette */
cat('omelette', 'Omelette', '', [
	item(325, 'Bauernfrühstück', 'Kartoffeln, Speck, Zwiebeln und saure Gurken', '9,99'),
	item(326, 'Euro Omelette', 'Tomaten, Vorderschinken und Hirtenkäse', '9,99'),
]);

/* ---------------------------------------------------------------- Kinder */
const KIDS = sizes('Menü', ['nuggets', '5 Chicken Nuggets', '7,00'], ['burger', 'Hamburger', '7,99'], ['margherita', 'Pizza Margherita', '9,00'], ['salami', 'Pizza Salami', '9,00']);
cat('kinderbox', 'Linus Kinderbox', 'Die Box für coole Kids: dazu Pommes, 1 Lolly, 1 Spielzeug, 1 Getränk.', [
	item(504, 'Kinderbox für Mädchen', 'mit Pommes, 1 Lolly, 1 Spielzeug, 1 Getränk', '7,00', { options: [KIDS] }),
	item(505, 'Kinderbox für Jungen', 'mit Pommes, 1 Lolly, 1 Spielzeug, 1 Getränk', '7,00', { options: [KIDS] }),
]);

/* ---------------------------------------------------------------- Desserts */
cat('desserts', 'Desserts', 'Weitere Sorten auf Anfrage.', [
	item(359, "Ben & Jerry's 100 ml", '', '4,50', { tags: VEG, options: [choice('flavour', 'Sorte', ['Cookie Dough', 'Strawberry Cheesecake'])] }),
	item(360, "Ben & Jerry's 500 ml", '', '8,50', { tags: VEG, options: [choice('flavour', 'Sorte', ['Half Baked', 'Cookie Dough', 'Chocolate Fudge Brownie'])] }),
	item(354, 'Tiramisu', '100 ml', '4,50', { tags: VEG }),
]);

/* ---------------------------------------------------------------- Getränke */
cat('getraenke', 'Getränke', '', [
	item(394, 'Mineralwasser', '1,0 l', '2,00'),
	item(395, 'Saft', '1,0 l', '3,50', { options: [choice('kind', 'Sorte', ['Orangensaft', 'Apfelsaft', 'Multivitaminsaft'])] }),
	item(396, 'Cola, Fanta, Sprite', '1,0 l', '3,50', { options: [choice('kind', 'Sorte', ['Cola', 'Fanta', 'Sprite'])] }),
	item(397, 'Exotische Säfte', '1,0 l', '3,50', { options: [choice('kind', 'Sorte', ['Lycheesaft', 'Guavensaft', 'Mangosaft'])] }),
	item(398, 'Mango Lassi', '0,4 l', '4,50'),
	item(399, 'Red Bull', '0,25 l', '3,50'),
	item(401, 'Club Mate', '0,5 l', '3,00'),
]);

cat('alkohol', 'Bier, Wein & Spirituosen', 'Abgabe von Alkohol nur an Personen ab 18 Jahren. Weitere Getränke auf Anfrage.', [
	item(368, 'Bier 0,5 l', '', '2,50', {
		options: [sizes('Sorte',
			['urkrostitzer', 'Urkrostitzer 4,9 %', '2,50'],
			['radeberger', 'Radeberger 4,8 %', '2,50'],
			['becks', 'Becks 4,9 %', '2,50'],
			['hasseroeder', 'Hasseröder 4,9 %', '2,50'],
			['alkoholfrei', 'Alkoholfreies Bier', '2,50'],
			['mixery', 'Mixery', '2,50'],
			['radler', 'Radler 2,7 %', '2,50'],
			['sternburg', 'Sternburg 5,2 %', '1,90'])],
	}),
	item(370, 'Kiste Bier', '20 Flaschen, zzgl. 3 € Pfand', '29,00'),
	item(380, 'Sekt Rotkäppchen', '11 %, 0,75 l', '10,50'),
	item(400, 'Rotwein', 'Lambrusco 11 % (lieblich) oder Merlot 12 % (trocken)', '9,00', {
		options: [sizes('Flasche', ['lambrusco075', 'Lambrusco 0,75 l', '9,00'], ['merlot075', 'Merlot 0,75 l', '9,00'], ['lambrusco15', 'Lambrusco 1,5 l', '13,50'])],
	}),
	item(385, 'Weißwein', '0,75 l, trocken', '9,00', { options: [choice('kind', 'Sorte', ['Pinot Grigio 11 %', 'Chardonnay 11 %'])] }),
	item(386, 'Goldkrone', '0,7 l', '13,00'),
	item(387, 'Wodka', '0,7 l', '15,00'),
	item(388, 'Whisky', '0,7 l', '20,00'),
	item(389, 'Likör', '18 % Vol., 0,7 l', '9,50', { options: [choice('kind', 'Sorte', ['Pfefferminzlikör', 'Saure Kirsche'])] }),
]);

categories.find((c) => c.slug === 'pizza').items.forEach((i) => { i.featured = featured.includes(i.name); });

const out = {
	source: 'Linus Pizza Menua Organised.pdf (vom Kunden, 03.12.2026)',
	categories,
};
fs.writeFileSync(path.join(__dirname, 'menu.json'), JSON.stringify(out, null, 1) + '\n');
const count = categories.reduce((n, c) => n + c.items.length, 0);
const skus = categories.flatMap((c) => c.items.map((i) => i.sku));
if (new Set(skus).size !== skus.length) throw new Error('Duplicate SKU');
console.log(categories.map((c) => c.name + ': ' + c.items.length).join(', '), '— total', count);
