/**
 * Linus Pizza — front-end behaviour.
 *
 * - Motion (vanilla Framer Motion engine) for entrance, scroll and cart micro-interactions.
 * - WooCommerce Store API cart: add without page reload, slide-out drawer, quantity edits.
 * - Menu tabs, search and filters.
 *
 * Everything degrades gracefully: without JS the add buttons post to WooCommerce directly,
 * and without Motion content is simply shown without animation.
 */
(function () {
	'use strict';

	const CFG = window.LINUS || {};
	const doc = document.documentElement;
	const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	const M = window.Motion && !reduceMotion ? window.Motion : null;

	window.__dpReady = true;
	if (!M) doc.classList.remove('js-motion');

	const $ = (sel, root = document) => root.querySelector(sel);
	const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

	const spring = { type: 'spring', stiffness: 260, damping: 26 };
	const easeOut = [0.22, 1, 0.36, 1];

	/* ------------------------------------------------------------------
	 * Entrance + scroll animations
	 * ---------------------------------------------------------------- */
	function initMotion() {
		if (!M) return;
		const { animate, inView, stagger, scroll } = M;

		const heroItems = $$('[data-hero-item]');
		if (heroItems.length) {
			animate(heroItems, { opacity: [0, 1], y: [28, 0] }, { delay: stagger(0.09, { startDelay: 0.1 }), duration: 0.7, ease: easeOut });
		}

		const plate = $('[data-hero-plate]');
		const hero = $('.lp-hero');
		// Pill stacks: the three bands of each photo slide in from alternating sides.
		const pills = (stack, delay) => {
			const rows = $$('.lp-pills__row', stack);
			rows.forEach((row, i) => animate(row, { opacity: [0, 1], x: [i % 2 ? 60 : -60, 0] }, { delay: delay + i * 0.12, type: 'spring', stiffness: 140, damping: 18 }));
		};
		if (plate) {
			animate(plate, { opacity: [0, 1] }, { duration: 0.01 });
			pills(plate, 0.15);
			if (scroll && hero) {
				scroll(animate(plate, { y: [0, 70] }, { ease: 'linear' }), { target: hero, offset: ['start start', 'end start'] });
			}
		}

		const quote = $('[data-hero-quote]');
		if (quote) {
			animate(quote, { opacity: [0, 1], y: [-18, 0] }, { delay: 0.35, duration: 0.6, ease: easeOut });
			const stars = $$('.lp-hero__stars .icon', quote);
			if (stars.length) animate(stars, { scale: [0, 1], rotate: [-60, 0] }, { delay: stagger(0.06, { startDelay: 0.55 }), type: 'spring', stiffness: 420, damping: 14 });
		}

		const photo = $('[data-hero-photo]');
		if (photo) {
			animate(photo, { opacity: [0, 1] }, { duration: 0.01 });
			pills(photo, 0.45);
			if (scroll && hero) scroll(animate(photo, { y: [0, -50] }, { ease: 'linear' }), { target: hero, offset: ['start start', 'end start'] });
		}

		const proof = $('[data-hero-proof]');
		if (proof) {
			animate(proof, { opacity: [0, 1], y: [20, 0] }, { delay: 0.7, duration: 0.6, ease: easeOut });
			const avatars = $$('.lp-hero__avatars img', proof);
			if (avatars.length) animate(avatars, { scale: [0, 1] }, { delay: stagger(0.07, { startDelay: 0.8 }), type: 'spring', stiffness: 380, damping: 16 });
		}

		const seal = $('[data-seal]');
		if (seal) animate(seal, { opacity: [0, 1], scale: [0, 1] }, { delay: 0.9, type: 'spring', stiffness: 320, damping: 14 });

		// Headings and intros further down fade up as they scroll in. Only elements below the
		// fold are tagged, so nothing that is already visible on load flickers.
		const fold = window.innerHeight;
		$$('main section:not(.lp-hero) :is(h2, .eyebrow, .lp-kicker, .section-head > p, .lp-section__lead)').forEach((el) => {
			if (el.closest('[data-reveal], [data-stagger]')) return;
			if (el.getBoundingClientRect().top < fold) return;
			el.setAttribute('data-reveal', '');
			el.style.opacity = '0';
		});

		// Scroll progress bar in the header.
		const bar = $('[data-scroll-progress]');
		if (bar && scroll) scroll(animate(bar, { scaleX: [0, 1] }, { ease: 'linear' }));

		// Motion v11 passes the IntersectionObserverEntry, v12 the element: accept both.
		const node = (x) => (x && x.target) || x;

		inView('[data-reveal]', (hit) => {
			const el = node(hit);
			if (el.closest('[data-stagger]')) return;
			animate(el, { opacity: [0, 1], y: [36, 0] }, { duration: 0.7, ease: easeOut });
		}, { amount: 0.2 });

		inView('[data-stagger]', (hit) => {
			const group = node(hit);
			const kids = $$('[data-stagger-item], [data-reveal]', group);
			animate(kids, { opacity: [0, 1], y: [24, 0] }, { delay: stagger(0.06), duration: 0.55, ease: easeOut });
		}, { amount: 0.15 });
	}

	/* ------------------------------------------------------------------
	 * Header: scrolled state, mobile nav, active section link
	 * ---------------------------------------------------------------- */
	function initHeader() {
		const header = $('[data-header]');
		// At the very top the nav sits transparent over the hero (as in the reference); once the
		// visitor scrolls it turns into the floating pill, which drops in with a spring.
		let scrolled = null;
		const onScroll = () => {
			if (!header) return;
			const now = window.scrollY > 40;
			if (now === scrolled) return;
			scrolled = now;
			header.classList.toggle('is-scrolled', now);
			const inner = $('.header__inner', header);
			if (M && inner) {
				if (now) M.animate(inner, { y: [-18, 0], scale: [0.98, 1] }, { type: 'spring', stiffness: 380, damping: 28 });
				else M.animate(inner, { y: [6, 0] }, { duration: 0.3, ease: easeOut });
			}
		};
		onScroll();
		window.addEventListener('scroll', onScroll, { passive: true });

		const toggle = $('[data-nav-toggle]');
		const nav = $('[data-nav]');
		if (toggle && nav) {
			const setOpen = (open) => {
				nav.classList.toggle('is-open', open);
				toggle.setAttribute('aria-expanded', String(open));
				toggle.setAttribute('aria-label', open ? CFG.i18n.closeMenu : CFG.i18n.openMenu);
				if (open && M) M.animate(nav, { opacity: [0, 1], y: [-12, 0] }, { duration: 0.25, ease: easeOut });
			};
			toggle.addEventListener('click', () => setOpen(!nav.classList.contains('is-open')));
			nav.addEventListener('click', (e) => { if (e.target.closest('a')) setOpen(false); });
			document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
		}

		// Highlight the nav link of the section in view.
		const links = $$('.nav__list a[href*="#"]');
		const sections = links.map((a) => document.getElementById(a.hash.slice(1))).filter(Boolean);
		if ('IntersectionObserver' in window && sections.length) {
			const io = new IntersectionObserver((entries) => {
				entries.forEach((entry) => {
					if (!entry.isIntersecting) return;
					links.forEach((a) => a.classList.toggle('is-active', a.hash === '#' + entry.target.id));
				});
			}, { rootMargin: '-45% 0px -50% 0px' });
			sections.forEach((s) => io.observe(s));
		}
	}

	/* ------------------------------------------------------------------
	 * Menu: active tab, search, filters
	 * ---------------------------------------------------------------- */
	function initMenu() {
		const tabsWrap = $('[data-menu-tabs]');
		const cats = $$('[data-menu-cat]');
		if (!tabsWrap || !cats.length) return;

		const tabs = $$('[data-tab]', tabsWrap);
		const setActive = (id) => {
			tabs.forEach((t) => {
				const on = t.dataset.tab === id;
				t.classList.toggle('is-active', on);
				if (on) {
					t.setAttribute('aria-current', 'true');
					const left = t.offsetLeft - tabsWrap.clientWidth / 2 + t.clientWidth / 2;
					tabsWrap.scrollTo({ left, behavior: reduceMotion ? 'auto' : 'smooth' });
				} else {
					t.removeAttribute('aria-current');
				}
			});
		};

		if ('IntersectionObserver' in window) {
			const io = new IntersectionObserver((entries) => {
				entries.forEach((entry) => { if (entry.isIntersecting) setActive(entry.target.id); });
			}, { rootMargin: '-30% 0px -65% 0px' });
			cats.forEach((c) => io.observe(c));
		}

		const search = $('[data-menu-search]');
		const filters = $$('[data-filter]');
		const empty = $('[data-menu-empty]');
		const active = new Set();

		const apply = () => {
			const q = (search ? search.value : '').trim().toLowerCase();
			let total = 0;
			cats.forEach((cat) => {
				let visible = 0;
				$$('.mrow', cat).forEach((row) => {
					const tags = (row.dataset.tags || '').split(' ');
					const ok = (!q || row.dataset.name.includes(q)) && [...active].every((f) => tags.includes(f));
					row.hidden = !ok;
					if (ok) visible++;
				});
				cat.hidden = visible === 0;
				const tab = tabs.find((t) => t.dataset.tab === cat.id);
				if (tab) tab.hidden = visible === 0;
				total += visible;
			});
			if (empty) empty.hidden = total > 0;
		};

		let t;
		if (search) {
			search.addEventListener('input', () => { clearTimeout(t); t = setTimeout(apply, 120); });
		}
		filters.forEach((btn) => btn.addEventListener('click', () => {
			const f = btn.dataset.filter;
			const on = !active.has(f);
			on ? active.add(f) : active.delete(f);
			btn.setAttribute('aria-pressed', String(on));
			apply();
		}));
	}

	/* ------------------------------------------------------------------
	 * Map: load Google Maps only after consent
	 * ---------------------------------------------------------------- */
	function initMap() {
		$$('[data-map]').forEach((map) => {
			const btn = $('[data-map-load]', map);
			if (!btn) return;
			btn.addEventListener('click', () => {
				const iframe = document.createElement('iframe');
				iframe.src = map.dataset.src;
				iframe.title = 'Karte: Linus Pizza Eck, Leipzig';
				iframe.loading = 'lazy';
				iframe.referrerPolicy = 'no-referrer-when-downgrade';
				map.innerHTML = '';
				map.appendChild(iframe);
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Cart (WooCommerce Store API)
	 * ---------------------------------------------------------------- */
	const Cart = {
		nonce: CFG.nonce || '',
		data: null,
		photos: new Map(),
		lastFocus: null,

		async api(path, method = 'GET', body) {
			const res = await fetch(CFG.storeApi + path, {
				method,
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', Nonce: this.nonce },
				body: body ? JSON.stringify(body) : undefined,
			});
			const next = res.headers.get('Nonce');
			if (next) this.nonce = next;
			const json = await res.json().catch(() => ({}));
			if (!res.ok) throw new Error(json.message || CFG.i18n.error);
			return json;
		},

		money(minor) {
			const unit = this.data ? this.data.totals.currency_minor_unit : 2;
			return fmtMoney(Number(minor) / Math.pow(10, unit));
		},

		subtotal() {
			if (!this.data) return 0;
			const t = this.data.totals;
			return (Number(t.total_items) + Number(t.total_items_tax || 0)) / Math.pow(10, t.currency_minor_unit);
		},

		init() {
			if (!CFG.hasWoo || !CFG.storeApi) return;

			// Remember each product's photo from the menu so the drawer can show it.
			$$('[data-product-id]').forEach((btn) => {
				const card = btn.closest('.pcard, .mrow');
				const img = card && $('img', card);
				if (img && !this.photos.has(btn.dataset.productId)) this.photos.set(btn.dataset.productId, img.currentSrc || img.src);
			});

			this.drawer = $('[data-cart-drawer]');
			this.scrim = $('.drawer-scrim');
			this.list = $('[data-cart-items]');
			this.foot = $('[data-cart-foot]');
			this.fab = this.createFab();

			document.addEventListener('submit', (e) => {
				const form = e.target.closest('.add-form');
				if (!form) return;
				e.preventDefault();
				const btn = form.querySelector('[data-product-id]');
				if (btn && btn.dataset.picker) Picker.open(btn); else this.add(btn);
			});

			$$('[data-cart-open]').forEach((b) => b.addEventListener('click', () => this.open(b)));
			$$('[data-cart-close]').forEach((b) => b.addEventListener('click', () => this.close()));
			document.addEventListener('keydown', (e) => {
				if (e.key === 'Escape' && this.drawer && !this.drawer.hidden) this.close();
				if (e.key === 'Tab' && this.drawer && !this.drawer.hidden) this.trapFocus(e);
			});

			if (this.list) {
				this.list.addEventListener('click', (e) => {
					const btn = e.target.closest('[data-qty], [data-remove]');
					if (!btn) return;
					const row = btn.closest('[data-key]');
					const item = this.data.items.find((i) => i.key === row.dataset.key);
					if (!item) return;
					const qty = btn.dataset.remove !== undefined ? 0 : item.quantity + Number(btn.dataset.qty);
					this.setQty(row, item.key, qty);
				});
			}

			this.refresh();
		},

		async refresh() {
			try {
				this.render(await this.api('cart'));
			} catch (err) {
				if (this.list) this.list.innerHTML = '<p class="drawer__empty">' + CFG.i18n.error + '</p>';
			}
		},

		async add(btn) {
			if (!btn || btn.classList.contains('is-loading')) return;
			btn.classList.add('is-loading');
			btn.setAttribute('aria-busy', 'true');
			try {
				const cart = await this.api('cart/add-item', 'POST', { id: Number(btn.dataset.productId), quantity: 1 });
				this.render(cart);
				try { this.flyToCart(btn); } catch (e) { /* decorative only */ }
				btn.classList.add('is-added');
				setTimeout(() => btn.classList.remove('is-added'), 1400);
				const card = btn.closest('.pcard, .mrow');
				const name = card ? $('h3', card).firstChild.textContent.trim() : '';
				toast((name ? name + ' · ' : '') + CFG.i18n.added);
			} catch (err) {
				toast(err.message, true);
			} finally {
				btn.classList.remove('is-loading');
				btn.removeAttribute('aria-busy');
			}
		},

		async setQty(row, key, qty) {
			row.classList.add('is-busy');
			try {
				const cart = qty <= 0
					? await this.api('cart/remove-item', 'POST', { key })
					: await this.api('cart/update-item', 'POST', { key, quantity: qty });
				if (qty <= 0 && M) await M.animate(row, { opacity: 0, x: 40 }, { duration: 0.2 });
				this.render(cart);
			} catch (err) {
				row.classList.remove('is-busy');
				toast(err.message, true);
			}
		},

		render(cart) {
			const prevCount = this.data ? this.data.items_count : null;
			this.data = cart;
			const count = cart.items_count;

			$$('[data-cart-count]').forEach((el) => {
				el.textContent = count;
				el.hidden = count === 0;
				if (M && prevCount !== null && count > prevCount) {
					M.animate(el, { scale: [1, 1.5, 1] }, { duration: 0.45, ease: easeOut });
				}
			});

			if (this.fab) {
				this.fab.classList.toggle('is-visible', count > 0);
				document.body.classList.toggle('has-fab', count > 0);
				$('[data-fab-count]', this.fab).textContent = count + ' ' + CFG.i18n.items;
				$('[data-fab-total]', this.fab).textContent = this.money(Number(cart.totals.total_items) + Number(cart.totals.total_items_tax || 0));
			}

			if (!this.list) return;

			if (!count) {
				this.list.innerHTML = '<div class="drawer__empty">' + icon('bag', 40) + '<p>' + CFG.i18n.empty + '</p><a class="btn btn--ghost" href="#menu" data-cart-close>' + CFG.i18n.toMenu + '</a></div>';
				$$('[data-cart-close]', this.list).forEach((b) => b.addEventListener('click', () => this.close()));
				this.foot.hidden = true;
				this.progress(0);
				return;
			}

			this.list.innerHTML = cart.items.map((item) => {
				const photo = (item.images && item.images[0] && item.images[0].thumbnail) || this.photos.get(String(item.id)) || '';
				const line = Number(item.totals.line_subtotal) + Number(item.totals.line_subtotal_tax || 0);
				return '<div class="citem" data-key="' + item.key + '">'
					+ (photo ? '<img src="' + esc(photo) + '" alt="" width="60" height="60" loading="lazy">' : '<span></span>')
					+ '<div><p class="citem__name">' + item.name + '</p>' + (item.item_data && item.item_data.length ? '<p class="citem__meta">' + item.item_data.map((d) => esc(d.name || d.key) + ': ' + esc(d.display || d.value)).join(' · ') + '</p>' : '')
					+ '<span class="qty"><button type="button" data-qty="-1" aria-label="' + CFG.i18n.less + '">' + icon('minus', 16) + '</button>'
					+ '<output aria-live="polite">' + item.quantity + '</output>'
					+ '<button type="button" data-qty="1" aria-label="' + CFG.i18n.more + '">' + icon('plus', 16) + '</button></span>'
					+ '<button type="button" class="citem__remove" data-remove>' + CFG.i18n.remove + '</button></div>'
					+ '<span class="citem__price">' + this.money(line) + '</span></div>';
			}).join('');

			$('[data-cart-subtotal]').textContent = this.money(Number(cart.totals.total_items) + Number(cart.totals.total_items_tax || 0));
			this.foot.hidden = false;
			this.progress(this.subtotal());
		},

		progress(sub) {
			const wrap = $('[data-cart-progress]');
			if (!wrap) return;
			const text = $('[data-cart-progress-text]', wrap);
			const bar = $('[data-cart-progress-bar]', wrap);
			const fmt = fmtMoney;
			wrap.hidden = sub <= 0;
			if (sub <= 0) return;

			const free = CFG.freeDelivery > 0;
			if (sub < CFG.minOrder) {
				text.textContent = CFG.i18n.minOrder.replace('%s', fmt(CFG.minOrder - sub));
			} else if (free && sub < CFG.freeDelivery) {
				text.textContent = CFG.i18n.freeLeft.replace('%s', fmt(CFG.freeDelivery - sub));
			} else {
				text.textContent = free ? CFG.i18n.freeOk : CFG.i18n.feeInfo;
			}
			bar.style.width = Math.min(100, (sub / (free ? CFG.freeDelivery : CFG.minOrder)) * 100) + '%';
		},

		open(trigger) {
			if (!this.drawer) return;
			this.lastFocus = trigger || document.activeElement;
			this.drawer.hidden = false;
			this.scrim.hidden = false;
			document.body.classList.add('is-locked');
			if (M) {
				M.animate(this.scrim, { opacity: [0, 1] }, { duration: 0.2 });
				M.animate(this.drawer, { x: ['100%', '0%'] }, spring);
				M.animate($$('.citem', this.drawer), { opacity: [0, 1], x: [24, 0] }, { delay: M.stagger(0.04, { startDelay: 0.12 }), duration: 0.3 });
			}
			const close = $('[data-cart-close]', this.drawer);
			if (close) close.focus();
		},

		async close() {
			if (!this.drawer || this.drawer.hidden) return;
			if (M) {
				await Promise.all([
					M.animate(this.drawer, { x: '100%' }, { duration: 0.22, ease: [0.4, 0, 1, 1] }),
					M.animate(this.scrim, { opacity: 0 }, { duration: 0.18 }),
				]);
			}
			this.drawer.hidden = true;
			this.scrim.hidden = true;
			document.body.classList.remove('is-locked');
			if (this.lastFocus && this.lastFocus.focus) this.lastFocus.focus();
		},

		trapFocus(e) {
			const focusables = $$('a[href], button:not([disabled]), input, [tabindex]:not([tabindex="-1"])', this.drawer).filter((el) => el.offsetParent !== null);
			if (!focusables.length) return;
			const first = focusables[0];
			const last = focusables[focusables.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		},

		createFab() {
			if (!this.drawer) return null;
			const fab = document.createElement('button');
			fab.type = 'button';
			fab.className = 'fab-cart';
			fab.setAttribute('aria-label', CFG.i18n.openCart);
			fab.innerHTML = '<span>' + icon('bag', 20) + '<span data-fab-count></span></span><span data-fab-total></span>';
			fab.addEventListener('click', () => this.open(fab));
			document.body.appendChild(fab);
			return fab;
		},

		// A thumbnail of the dish arcs from the button into the cart icon.
		flyToCart(btn) {
			if (!M) return;
			const card = btn.closest('.pcard, .mrow');
			const img = card && $('img', card);
			const target = (this.fab && this.fab.classList.contains('is-visible') && this.fab.offsetParent) ? this.fab : $('.cart-toggle');
			if (!img || !target) return;

			const from = img.getBoundingClientRect();
			const to = target.getBoundingClientRect();
			const size = 56;
			const ghost = document.createElement('img');
			ghost.src = img.currentSrc || img.src;
			ghost.alt = '';
			Object.assign(ghost.style, {
				position: 'fixed', left: from.left + from.width / 2 - size / 2 + 'px', top: from.top + from.height / 2 - size / 2 + 'px',
				width: size + 'px', height: size + 'px', borderRadius: '50%', objectFit: 'cover', zIndex: 200, pointerEvents: 'none',
				boxShadow: '0 10px 30px rgba(0,0,0,.6)',
			});
			document.body.appendChild(ghost);

			const dx = to.left + to.width / 2 - (from.left + from.width / 2);
			const dy = to.top + to.height / 2 - (from.top + from.height / 2);
			M.animate(ghost, {
				x: [0, dx * 0.5, dx],
				y: [0, Math.min(dy, 0) - 80, dy],
				scale: [1, 0.8, 0.25],
				opacity: [1, 1, 0.3],
			}, { duration: 0.7, ease: 'easeInOut' }).then(() => {
				ghost.remove();
				M.animate(target, { scale: [1, 1.15, 1] }, { duration: 0.3 });
			});
		},
	};

	/* ------------------------------------------------------------------
	 * Dish picker: size, extras, "mit Käse überbacken", Beilage / Schärfe.
	 * Prices mirror inc/options.php; the server recalculates them.
	 * ---------------------------------------------------------------- */
	const Picker = {
		el: null,
		data: null,
		btn: null,
		state: null,

		t() { return (CFG.i18n && CFG.i18n.picker) || {}; },

		ensure() {
			if (this.el) return;
			const t = this.t();
			this.el = document.createElement('div');
			this.el.className = 'picker';
			this.el.hidden = true;
			this.el.innerHTML = '<div class="picker__scrim" data-picker-close></div>'
				+ '<section class="picker__sheet" role="dialog" aria-modal="true" aria-labelledby="picker-title">'
				+ '<header class="picker__head"><div><h2 id="picker-title"></h2><p class="picker__desc"></p></div>'
				+ '<button type="button" class="icon-btn" data-picker-close aria-label="' + esc(t.close || '') + '">' + icon('x', 20) + '</button></header>'
				+ '<div class="picker__body"></div>'
				+ '<footer class="picker__foot"><span class="qty picker__qty"><button type="button" data-pq="-1" aria-label="' + esc(CFG.i18n.less) + '">' + icon('minus', 16) + '</button><output>1</output><button type="button" data-pq="1" aria-label="' + esc(CFG.i18n.more) + '">' + icon('plus', 16) + '</button></span>'
				+ '<button type="button" class="btn btn--primary btn--lg picker__add" data-picker-add><span>' + esc(t.add || '') + '</span><strong data-picker-total></strong></button></footer>'
				+ '</section>';
			document.body.appendChild(this.el);

			this.el.addEventListener('click', (e) => {
				if (e.target.closest('[data-picker-close]')) { this.close(); return; }
				const q = e.target.closest('[data-pq]');
				if (q) { this.state.qty = Math.max(1, Math.min(50, this.state.qty + Number(q.dataset.pq))); this.update(); }
				if (e.target.closest('[data-picker-add]')) this.submit();
			});
			this.el.addEventListener('change', (e) => {
				const input = e.target;
				if (input.name === 'size') this.state.size = input.value;
				else if (input.name === 'cheese') this.state.cheese = input.checked;
				else if (input.name === 'extra') {
					const set = new Set(this.state.extras);
					if (input.checked) set.add(input.value); else set.delete(input.value);
					this.state.extras = [...set];
				} else if (input.dataset.choice) this.state.choices[input.dataset.choice] = input.value;
				this.update();
			});
			document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && this.el && !this.el.hidden) this.close(); });
		},

		open(btn) {
			this.ensure();
			this.btn = btn;
			this.data = JSON.parse(btn.dataset.picker);
			const t = this.t();
			const opts = this.data.options;
			const size = opts.find((o) => o.type === 'size');
			this.state = { size: size ? size.choices[0].key : '', extras: [], cheese: false, choices: {}, qty: 1 };

			$('#picker-title', this.el).textContent = this.data.name;
			$('.picker__desc', this.el).textContent = this.data.desc || '';
			let html = '';
			opts.forEach((o) => {
				if (o.type === 'size') {
					html += '<fieldset class="picker__group"><legend>' + esc(o.label) + '</legend><div class="chips">'
						+ o.choices.map((c, i) => '<label class="chip"><input type="radio" name="size" value="' + esc(c.key) + '"' + (i === 0 ? ' checked' : '') + '><span>' + esc(c.label) + '<small>' + fmtMoney(+c.price) + '</small></span></label>').join('')
						+ '</div></fieldset>';
				} else if (o.type === 'choice') {
					this.state.choices[o.key] = o.choices[0];
					html += '<fieldset class="picker__group"><legend>' + esc(o.label) + '</legend><div class="chips">'
						+ o.choices.map((c, i) => '<label class="chip"><input type="radio" name="choice-' + esc(o.key) + '" data-choice="' + esc(o.key) + '" value="' + esc(c) + '"' + (i === 0 ? ' checked' : '') + '><span>' + esc(c) + '</span></label>').join('')
						+ '</div></fieldset>';
				} else if (o.type === 'toggle') {
					html += '<fieldset class="picker__group"><label class="check check--wide"><input type="checkbox" name="cheese" value="1"><span>' + esc(o.label) + '</span><small>+' + fmtMoney(+o.price) + '</small></label></fieldset>';
				} else if (o.type === 'addons') {
					o.groups.forEach((g) => {
						html += '<fieldset class="picker__group"><legend>' + esc(t.extras || 'Extras') + ': ' + esc(g.label) + ' <span class="picker__each" data-each="' + esc(g.key) + '"></span></legend><div class="checks">'
							+ g.items.map((name) => '<label class="check"><input type="checkbox" name="extra" value="' + esc(name) + '"><span>' + esc(name) + '</span></label>').join('')
							+ '</div></fieldset>';
					});
				}
			});
			$('.picker__body', this.el).innerHTML = html;
			$('.picker__body', this.el).scrollTop = 0;
			this.update();

			this.el.hidden = false;
			document.body.classList.add('is-locked');
			const sheet = $('.picker__sheet', this.el);
			if (M) {
				M.animate($('.picker__scrim', this.el), { opacity: [0, 1] }, { duration: 0.2 });
				M.animate(sheet, { y: [40, 0], opacity: [0, 1] }, spring);
			}
			const first = $('input', sheet);
			if (first) first.focus();
		},

		close() {
			if (!this.el || this.el.hidden) return;
			this.el.hidden = true;
			document.body.classList.remove('is-locked');
			if (this.btn) this.btn.focus();
		},

		unit() {
			const opts = this.data.options;
			const s = this.state;
			const size = opts.find((o) => o.type === 'size');
			let total = size ? +(size.choices.find((c) => c.key === s.size) || size.choices[0]).price : +this.data.base;
			const toggle = opts.find((o) => o.type === 'toggle');
			if (toggle && s.cheese) total += +toggle.price;
			const addons = opts.find((o) => o.type === 'addons');
			if (addons) {
				addons.groups.forEach((g) => {
					const each = g.prices[s.size] != null ? g.prices[s.size] : Object.values(g.prices)[0];
					g.items.forEach((name) => { if (s.extras.includes(name)) total += +each; });
				});
			}
			return Math.round(total * 100) / 100;
		},

		update() {
			const addons = this.data.options.find((o) => o.type === 'addons');
			if (addons) {
				addons.groups.forEach((g) => {
					const each = g.prices[this.state.size] != null ? g.prices[this.state.size] : Object.values(g.prices)[0];
					const el = $('[data-each="' + g.key + '"]', this.el);
					if (el) el.textContent = '(+' + fmtMoney(+each) + ' ' + (this.t().each || '') + ')';
				});
			}
			$('output', $('.picker__qty', this.el)).textContent = this.state.qty;
			$('[data-picker-total]', this.el).textContent = fmtMoney(this.unit() * this.state.qty);
		},

		async submit() {
			const add = $('[data-picker-add]', this.el);
			add.disabled = true;
			add.classList.add('is-loading');
			try {
				const res = await fetch(CFG.ajaxAdd, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ id: this.data.id, quantity: this.state.qty, size: this.state.size, extras: this.state.extras, cheese: this.state.cheese, choices: this.state.choices }),
				});
				const json = await res.json().catch(() => ({}));
				if (!res.ok || !json.success) throw new Error((json.data && json.data.message) || CFG.i18n.error);
				const btn = this.btn;
				this.close();
				await Cart.refresh();
				try { Cart.flyToCart(btn); } catch (e) { /* decorative only */ }
				toast(this.data.name + ' · ' + CFG.i18n.added);
			} catch (err) {
				toast(err.message, true);
			} finally {
				add.disabled = false;
				add.classList.remove('is-loading');
			}
		},
	};

	/* ------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------- */
	const ICONS = {
		bag: '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
		plus: '<path d="M5 12h14"/><path d="M12 5v14"/>',
		minus: '<path d="M5 12h14"/>',
		check: '<path d="M20 6 9 17l-5-5"/>',
		alert: '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
	};
	function icon(name, size) {
		return '<svg class="icon" width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICONS[name] + '</svg>';
	}
	function fmtMoney(n) {
		return new Intl.NumberFormat(CFG.lang === 'en' ? 'en-IE' : 'de-DE', { style: 'currency', currency: 'EUR' }).format(n);
	}
	function esc(s) {
		return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	}

	let toastTimer;
	function toast(message, isError) {
		const el = $('[data-toast]');
		if (!el) return;
		el.innerHTML = icon(isError ? 'alert' : 'check', 18) + '<span></span>';
		el.lastChild.textContent = message;
		el.classList.toggle('is-error', !!isError);
		el.hidden = false;
		if (M) M.animate(el, { opacity: [0, 1], y: [16, 0] }, spring);
		clearTimeout(toastTimer);
		toastTimer = setTimeout(async () => {
			if (M) await M.animate(el, { opacity: 0, y: 10 }, { duration: 0.18 });
			el.hidden = true;
		}, 3200);
	}

	/* ------------------------------------------------------------------
	 * Table reservation form: time slots per date + submit without reload
	 * ---------------------------------------------------------------- */
	function initReserve() {
		const form = $('[data-reserve-form]');
		if (!form) return;
		const cfg = JSON.parse(form.dataset.config || '{}');
		const dateEl = form.querySelector('[name="res_date"]');
		const timeEl = form.querySelector('[data-res-time]');
		const status = $('[data-reserve-status]', form);
		const submit = $('[data-reserve-submit]', form);

		const pad = (n) => String(n).padStart(2, '0');
		const toMin = (hm) => { const [h, m] = hm.split(':').map(Number); return h * 60 + m; };

		function fillSlots() {
			const value = dateEl.value;
			const keep = timeEl.value;
			timeEl.innerHTML = '';
			if (!value) return;
			const day = ((new Date(value + 'T12:00:00').getDay() + 6) % 7) + 1; // ISO 1..7
			const hours = cfg.hours[day];
			const slots = [];
			if (hours) {
				const last = toMin(hours[1]) - 60;
				const minNow = value === cfg.today ? cfg.nowMin + 60 : -1;
				for (let t = toMin(hours[0]); t <= last; t += cfg.step) {
					if (t > minNow) slots.push(pad(Math.floor(t / 60)) + ':' + pad(t % 60));
				}
			}
			if (!slots.length) {
				const o = new Option(cfg.closed, '');
				o.disabled = true;
				timeEl.add(o);
				return;
			}
			slots.forEach((s) => timeEl.add(new Option(s + cfg.uhr, s)));
			timeEl.value = slots.includes(keep) ? keep : (slots.includes('19:00') ? '19:00' : slots[0]);
		}
		dateEl.addEventListener('change', fillSlots);
		fillSlots();

		function show(ok, message) {
			status.hidden = false;
			status.className = 'reserve-form__status ' + (ok ? 'is-ok' : 'is-error');
			status.textContent = message;
			if (M) M.animate(status, { opacity: [0, 1], y: [-8, 0] }, { duration: 0.3 });
			status.scrollIntoView({ block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
		}

		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
			if (!form.checkValidity()) {
				const bad = form.querySelector(':invalid');
				if (bad) { bad.setAttribute('aria-invalid', 'true'); bad.focus(); }
				show(false, bad && bad.validationMessage ? bad.validationMessage : CFG.i18n.error);
				return;
			}
			submit.disabled = true;
			submit.classList.add('is-loading');
			try {
				const body = new FormData(form);
				body.append('ajax', '1');
				// getAttribute: form.action is shadowed by the hidden <input name="action">.
				const res = await fetch(form.getAttribute('action'), { method: 'POST', body, credentials: 'same-origin' });
				const json = await res.json();
				show(!!json.ok, json.message || CFG.i18n.error);
				if (json.ok) {
					form.querySelectorAll('input[type=text], input[type=tel], textarea').forEach((el) => { if (el.name !== 'res_name') el.value = ''; });
					form.querySelector('[name="res_privacy"]').checked = false;
				} else if (json.field) {
					const el = form.querySelector('[name="' + json.field + '"]');
					if (el) { el.setAttribute('aria-invalid', 'true'); el.focus(); }
				}
			} catch (err) {
				show(false, CFG.i18n.error);
			} finally {
				submit.disabled = false;
				submit.classList.remove('is-loading');
			}
		});
	}

	/* ------------------------------------------------------------------
	 * Page loading indicator: top bar + spinner when leaving the page
	 * (links, language switch, normal form posts). Same-page #anchors excluded.
	 * ---------------------------------------------------------------- */
	function initLoader() {
		const el = document.createElement('div');
		el.className = 'page-loader';
		el.setAttribute('role', 'status');
		el.setAttribute('aria-live', 'polite');
		el.innerHTML = '<span class="page-loader__bar"></span><span class="page-loader__box"><span class="page-loader__spin" aria-hidden="true"></span><span class="page-loader__text"></span></span>';
		document.body.appendChild(el);
		let timer;

		const show = () => {
			$('.page-loader__text', el).textContent = CFG.i18n.loading || '';
			el.classList.add('is-active');
			clearTimeout(timer);
			// The spinner box only appears if the next page takes a moment.
			timer = setTimeout(() => el.classList.add('is-slow'), 350);
		};
		const hide = () => {
			clearTimeout(timer);
			el.classList.remove('is-active', 'is-slow');
		};
		window.addEventListener('pageshow', hide);

		document.addEventListener('click', (e) => {
			const a = e.target.closest('a[href]');
			if (!a || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
			if (a.target && a.target !== '_self') return;
			if (a.hasAttribute('download') || a.dataset.noLoader !== undefined) return;
			let url;
			try { url = new URL(a.href, location.href); } catch (err) { return; }
			if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
			const samePage = url.pathname === location.pathname && url.search === location.search;
			if (samePage && (url.hash || a.getAttribute('href').startsWith('#'))) return;
			// Let other handlers (cart drawer, map, menu) decide first.
			setTimeout(() => { if (!e.defaultPrevented) show(); }, 0);
		});

		document.addEventListener('submit', (e) => {
			const form = e.target;
			if (form.matches('.add-form, [data-reserve-form], .woocommerce-checkout')) return;
			setTimeout(() => { if (!e.defaultPrevented) show(); }, 0);
		});
	}

	/* ------------------------------------------------------------------
	 * Login / register: red / green hints, 8-character passwords, show password
	 * ---------------------------------------------------------------- */
	function initAuth() {
		const pw = (CFG.i18n && CFG.i18n.pw) || {};

		$$('[data-pw-toggle]').forEach((btn) => btn.addEventListener('click', () => {
			const input = btn.parentElement.querySelector('input');
			const show = input.type === 'password';
			input.type = show ? 'text' : 'password';
			btn.setAttribute('aria-label', show ? pw.hidePw : pw.showPw);
			btn.classList.toggle('is-on', show);
		}));

		const msgFor = (input) => document.querySelector('[data-msg-for="' + input.id + '"]');
		const mark = (input, ok, text) => {
			input.classList.toggle('is-valid', ok === true);
			input.classList.toggle('is-invalid', ok === false);
			input.setAttribute('aria-invalid', ok === false ? 'true' : 'false');
			const msg = msgFor(input);
			if (msg) {
				msg.textContent = text || '';
				msg.classList.toggle('is-ok', ok === true);
				msg.classList.toggle('is-bad', ok === false);
			}
		};

		const checkNew = (input, strict) => {
			const v = input.value;
			if (!v && !strict) return mark(input, null, pw.pwMin);
			return v.length >= 8 ? mark(input, true, pw.pwOk) : mark(input, false, pw.pwMin);
		};
		const checkConfirm = (input, strict) => {
			const other = document.getElementById(input.dataset.pwConfirm);
			if (!input.value && !strict) return mark(input, null, '');
			return input.value && input.value === other.value ? mark(input, true, pw.pwMatch) : mark(input, false, pw.pwNoMatch);
		};

		$$('[data-pw-new]').forEach((input) => input.addEventListener('input', () => {
			checkNew(input, false);
			$$('[data-pw-confirm="' + input.id + '"]').forEach((c) => { if (c.value) checkConfirm(c, false); });
		}));
		$$('[data-pw-confirm]').forEach((input) => input.addEventListener('input', () => checkConfirm(input, false)));

		$$('[data-auth-form]').forEach((form) => {
			// A failed login comes back with a WooCommerce error: highlight the fields in red.
			if (form.dataset.authForm === 'login' && document.querySelector('.woocommerce-error')) {
				$$('input[type=text], input[type=password]', form).forEach((i) => i.classList.add('is-invalid'));
			}
			$$('input', form).forEach((i) => i.addEventListener('input', () => {
				if (i.dataset.pwNew === undefined && i.dataset.pwConfirm === undefined) mark(i, null, '');
			}));

			form.addEventListener('submit', (e) => {
				let firstBad = null;
				$$('input[required]', form).forEach((input) => {
					let ok = true;
					if (input.dataset.pwNew !== undefined) ok = input.value.length >= 8;
					else if (input.dataset.pwConfirm !== undefined) ok = !!input.value && input.value === document.getElementById(input.dataset.pwConfirm).value;
					else if (input.type === 'email') ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim());
					else ok = input.value.trim() !== '';

					if (input.dataset.pwNew !== undefined) checkNew(input, true);
					else if (input.dataset.pwConfirm !== undefined) checkConfirm(input, true);
					else mark(input, ok ? null : false, ok ? '' : (input.type === 'email' && input.value ? pw.emailBad : pw.required));

					if (!ok && !firstBad) firstBad = input;
				});
				if (firstBad) {
					e.preventDefault();
					firstBad.focus();
				}
			});
		});
	}

	initMotion();
	initHeader();
	initMenu();
	initMap();
	initReserve();
	initAuth();
	initLoader();
	Cart.init();
})();
