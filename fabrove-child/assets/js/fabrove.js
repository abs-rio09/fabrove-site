/* FabRove child theme interactions (vanilla JS + jQuery only for WooCommerce events). */
(function () {
	'use strict';
	var d = document, cfg = window.FabRove || {}, $ = window.jQuery;
	d.documentElement.classList.add('fr-js');

	function qs(s, c) { return (c || d).querySelector(s); }
	function qsa(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
	function decode(html) { var t = d.createElement('textarea'); t.innerHTML = html; return t.value; }
	function esc(s) { var t = d.createElement('div'); t.textContent = s == null ? '' : String(s); return t.innerHTML; }
	function debounce(fn, ms) { var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); }; }

	/* ---------------- Toast ---------------- */
	var toastTimer;
	function toast(html, type) {
		var el = qs('.fr-toast'); if (!el) return;
		type = type || 'cart';
		var icon = type === 'wish' ? '♥' : (type === 'info' ? 'i' : '✓');
		el.className = 'fr-toast fr-toast--' + type;
		el.innerHTML = '<span class="fr-toast__icon" aria-hidden="true">' + icon + '</span><span>' + html + '</span>'; el.classList.add('is-show');
		clearTimeout(toastTimer); toastTimer = setTimeout(function () { el.classList.remove('is-show'); }, 2800);
	}

	/* ---------------- Announcement bar rotation (mobile/tablet) ---------------- */
	function initAnnounce() {
		var items = qsa('.fr-announce__item'); if (items.length < 2) return;
		var i = 0, ticks = 0, paused = false, bar = qs('.fr-announce'), timer;
		['mouseenter', 'focusin', 'touchstart'].forEach(function (ev) { bar.addEventListener(ev, function () { paused = true; }, { passive: true }); });
		['mouseleave', 'focusout'].forEach(function (ev) { bar.addEventListener(ev, function () { paused = false; }); });
		timer = setInterval(function () {
			if (window.innerWidth > 1024 || d.hidden || paused) return;
			if (++ticks > items.length * 3) { clearInterval(timer); return; }
			var cur = items[i]; i = (i + 1) % items.length; var next = items[i];
			cur.classList.remove('is-active'); cur.classList.add('is-leaving');
			next.classList.remove('is-leaving'); next.classList.add('is-active');
			setTimeout(function () { cur.classList.remove('is-leaving'); }, 600);
		}, 3800);
	}

	/* ---------------- Reveal on scroll ---------------- */
	function initReveal() {
		var els = qsa('.fr-reveal');
		if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('is-visible'); }); return; }
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); } });
		}, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
		els.forEach(function (e) { io.observe(e); });
	}

	/* ---------------- Hero "Silk & Stitch": pause the background animation off-screen ---------------- */
	function initHeroSilk() {
		var hero = qs('.fr-hero'); if (!hero || !qs('.fr-silk', hero) || !('IntersectionObserver' in window)) return;
		new IntersectionObserver(function (en) { hero.classList.toggle('is-offscreen', !en[0].isIntersecting); }).observe(hero);
	}

	/* ---------------- Sliders ---------------- */
	function initSliders() {
		qsa('[data-fr-slider]').forEach(function (s) {
			var track = qs('ul.products', s); if (!track) return;
			var btns = qsa('.fr-slider__btn', s);
			function update() {
				var max = track.scrollWidth - track.clientWidth - 2;
				btns.forEach(function (b) {
					var dir = +b.getAttribute('data-dir');
					b.disabled = dir < 0 ? track.scrollLeft <= 2 : track.scrollLeft >= max;
				});
			}
			btns.forEach(function (b) {
				b.addEventListener('click', function () {
					var item = qs('li.product', track); var step = item ? item.getBoundingClientRect().width + 20 : track.clientWidth * .8;
					track.scrollBy({ left: step * +b.getAttribute('data-dir') * (window.innerWidth > 1024 ? 2 : 1), behavior: 'smooth' });
				});
			});
			track.addEventListener('scroll', debounce(update, 60), { passive: true });
			window.addEventListener('resize', debounce(update, 150));
			update();
		});
	}

	/* ---------------- Live search ---------------- */
	function initLiveSearch() {
		qsa('form.search-form, form.woocommerce-product-search').forEach(function (form) {
			var input = qs('input[type="search"], input.search-field', form); if (!input || input.dataset.frLive) return;
			input.dataset.frLive = '1'; input.setAttribute('autocomplete', 'off');
			var list = d.createElement('ul'); list.className = 'fr-live-results'; list.setAttribute('role', 'listbox');
			form.parentNode.insertBefore(list, form.nextSibling);
			var ctrl, last = '';
			var run = debounce(function () {
				var q = input.value.trim(); if (q === last) return; last = q;
				if (q.length < 2) { list.innerHTML = ''; return; }
				if (ctrl) ctrl.abort(); ctrl = 'AbortController' in window ? new AbortController() : null;
				list.innerHTML = [1, 2, 3].map(function () { return '<li class="fr-lr-skel" aria-hidden="true"><div class="fr-skel"></div><div><div class="fr-skel fr-skel-line is-sm"></div><div class="fr-skel fr-skel-line" style="width:25%"></div></div></li>'; }).join('');
				fetch(cfg.storeApi + '?per_page=6&search=' + encodeURIComponent(q), ctrl ? { signal: ctrl.signal } : {})
					.then(function (r) { return r.json(); })
					.then(function (items) {
						if (!Array.isArray(items) || !items.length) {
							list.innerHTML = '<li class="fr-lr-empty"><strong>' + esc(cfg.i18n.noResults) + '</strong><span>Try: ' +
								['Kurti', 'Saree', 'Three Piece'].map(function (w) { return '<a href="' + esc(cfg.shopUrl + '?s=' + encodeURIComponent(w) + '&post_type=product') + '">' + w + '</a>'; }).join(' · ') + '</span></li>';
							return;
						}
						var html = items.map(function (p) {
							var img = p.images && p.images[0] ? (p.images[0].thumbnail || p.images[0].src) : '';
							return '<li><a href="' + esc(p.permalink) + '">' + (img ? '<img src="' + esc(img) + '" alt="" loading="lazy">' : '<img alt="">') +
								'<span><span class="fr-lr-name">' + esc(decode(p.name)) + '</span><span class="fr-lr-price">' + (p.price_html || '') + '</span></span></a></li>';
						}).join('');
						html += '<li><a class="fr-lr-all" href="' + esc(cfg.shopUrl + (cfg.shopUrl.indexOf('?') > -1 ? '&' : '?') + 's=' + encodeURIComponent(q) + '&post_type=product') + '">' + esc(cfg.i18n.viewAll) + '</a></li>';
						list.innerHTML = html;
					}).catch(function () {});
			}, 220);
			input.addEventListener('input', run);
			input.addEventListener('keydown', function (e) {
				var links = qsa('a', list); if (!links.length) return;
				var idx = links.indexOf(qs('a.is-focus', list));
				if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
					e.preventDefault(); if (idx > -1) links[idx].classList.remove('is-focus');
					idx = e.key === 'ArrowDown' ? (idx + 1) % links.length : (idx - 1 + links.length) % links.length;
					links[idx].classList.add('is-focus'); links[idx].scrollIntoView({ block: 'nearest' });
				} else if (e.key === 'Enter' && idx > -1) { e.preventDefault(); window.location = links[idx].href; }
			});
		});
		// Make the search results product-only.
		qsa('#search-drawer form.search-form').forEach(function (f) {
			if (!qs('input[name="post_type"]', f)) { var h = d.createElement('input'); h.type = 'hidden'; h.name = 'post_type'; h.value = 'product'; f.appendChild(h); }
		});
	}

	/* ---------------- Modal ---------------- */
	var modal = qs('#fr-modal'), lastFocus;
	function openModal(content, small) {
		if (!modal) return;
		var body = qs('.fr-modal__body', modal);
		if (modal.hidden) lastFocus = d.activeElement; // keep the original trigger across skeleton → content
		modal.classList.toggle('is-small', !!small);
		if (content === 'loading') { body.classList.remove('is-loading'); body.innerHTML = '<div class="fr-qv fr-qv--skel" aria-busy="true" aria-label="Loading"><div class="fr-qv__media"><div class="fr-skel"></div></div><div class="fr-qv__summary"><div class="fr-skel fr-skel-line is-lg"></div><div class="fr-skel fr-skel-line is-sm"></div><div class="fr-skel fr-skel-line"></div><div class="fr-skel fr-skel-line"></div><div class="fr-skel fr-skel-line is-sm"></div><div class="fr-skel fr-skel-btn"></div></div></div>'; }
		else { body.classList.remove('is-loading'); body.innerHTML = ''; if (typeof content === 'string') body.innerHTML = content; else body.appendChild(content); }
		modal.hidden = false; d.documentElement.classList.add('fr-lock');
		var dlg = qs('.fr-modal__dialog', modal), h = qs('h2', body);
		if (h) { h.id = h.id || 'fr-modal-title'; dlg.setAttribute('aria-labelledby', h.id); dlg.removeAttribute('aria-label'); }
		else { dlg.removeAttribute('aria-labelledby'); dlg.setAttribute('aria-label', 'Loading'); }
		var c = qs('.fr-modal__close', modal); if (c) c.focus({ preventScroll: true });
	}
	function closeModal() {
		if (!modal || modal.hidden) return;
		modal.hidden = true; d.documentElement.classList.remove('fr-lock');
		qs('.fr-modal__body', modal).innerHTML = '';
		if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
	}
	/* Keep keyboard focus inside an open dialog/drawer (Tab / Shift+Tab wrap around). */
	function trapFocus(container, e) {
		var f = qsa('a[href],button:not([disabled]),input:not([type=hidden]):not([disabled]),select,textarea,[tabindex]:not([tabindex="-1"])', container)
			.filter(function (el) { return el.offsetParent !== null; });
		if (!f.length) return;
		var first = f[0], last = f[f.length - 1];
		if (e.shiftKey && d.activeElement === first) { e.preventDefault(); last.focus(); }
		else if (!e.shiftKey && d.activeElement === last) { e.preventDefault(); first.focus(); }
		else if (!container.contains(d.activeElement)) { e.preventDefault(); first.focus(); }
	}
	d.addEventListener('keydown', function (e) {
		if (e.key !== 'Tab') return;
		if (modal && !modal.hidden) trapFocus(qs('.fr-modal__dialog', modal), e);
		else if (d.body.classList.contains('fr-filters-open')) { var sd = qs('#secondary'); if (sd) trapFocus(sd, e); }
	});
	if (modal) {
		modal.addEventListener('click', function (e) { if (e.target.closest('[data-fr-close]')) closeModal(); });
		d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModal(); closeFilters(); } });
	}

	/* ---------------- Quick view ---------------- */
	d.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-fr-quickview]'); if (!btn) return;
		e.preventDefault();
		openModal('loading');
		var card = btn.closest('li.product'), link = card ? qs('a.woocommerce-LoopProduct-link, a[href*="/product/"]', card) : null;
		fetch(cfg.ajaxUrl + '?action=fabrove_quick_view&id=' + encodeURIComponent(btn.getAttribute('data-fr-quickview')) + '&nonce=' + encodeURIComponent(cfg.qvNonce || ''), { credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success) { closeModal(); if (link) window.location = link.href; return; }
				openModal(res.data.html);
				var body = qs('.fr-modal__body', modal);
				if ($) {
					var vf = $(body).find('.variations_form');
					if (vf.length && $.fn.wc_variation_form) vf.wc_variation_form();
				}
				syncWishButtons(body);
			}).catch(closeModal);
	});

	/* ---------------- AJAX add to cart for single/quick view simple products ---------------- */
	d.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form.matches || !form.matches('form.cart') || form.classList.contains('variations_form') || form.classList.contains('grouped_form')) return;
		var btn = qs('button[name="add-to-cart"], button.single_add_to_cart_button', form);
		var pid = (btn && btn.value) || (qs('input[name="add-to-cart"]', form) || {}).value;
		if (!pid || !cfg.wcAjaxUrl || !$) return;
		if (qs('input[type="file"]', form)) return;
		e.preventDefault();
		var data = new FormData(form); data.delete('add-to-cart'); data.append('product_id', pid);
		if (!data.get('quantity')) data.append('quantity', 1);
		btn && btn.classList.add('loading');
		fetch(cfg.wcAjaxUrl.replace('%%endpoint%%', 'add_to_cart'), { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				btn && btn.classList.remove('loading');
				if (!res || res.error) { if (res && res.product_url) window.location = res.product_url; else form.submit(); return; }
				$(d.body).trigger('added_to_cart', [res.fragments, res.cart_hash, $(btn)]);
				closeModal();
			}).catch(function () { btn && btn.classList.remove('loading'); form.submit(); });
	});

	// After any AJAX add to cart: toast + bump the cart count.
	if ($) {
		$(d.body).on('added_to_cart', function () {
			var cartUrl = (qs('.header-cart-button') || {}).href || '/cart/';
			toast(esc(cfg.i18n.added) + ' <a href="' + esc(cartUrl) + '">View cart</a>', 'cart');
			setTimeout(function () { qsa('.header-cart-total').forEach(function (b) { b.classList.remove('fr-bump'); void b.offsetWidth; b.classList.add('fr-bump'); }); }, 120);
		});
	}

	/* ---------------- Size guide ---------------- */
	d.addEventListener('click', function (e) {
		if (!e.target.closest('[data-fr-sizeguide]')) return;
		var tpl = qs('#fr-size-guide-tpl'); if (!tpl) return;
		e.preventDefault();
		// From inside quick view: replace contents (modal is single-instance).
		openModal(tpl.content.cloneNode(true), true);
	});

	/* ---------------- Sticky add to cart (mobile) ---------------- */
	function initStickyATC() {
		var bar = qs('.fr-sticky-atc'); if (!bar) return;
		var form = qs('.single-product div.product form.cart'); var target = form ? qs('.single_add_to_cart_button', form) || form : null;
		if (!target) return;
		var io = new IntersectionObserver(function (en) {
			var show = !en[0].isIntersecting && en[0].boundingClientRect.top < 0;
			bar.classList.toggle('is-show', show); bar.setAttribute('aria-hidden', show ? 'false' : 'true');
			d.body.classList.toggle('fr-sticky-visible', show && window.innerWidth <= 1024);
			qs('[data-fr-sticky-atc]', bar).tabIndex = show ? 0 : -1;
		});
		io.observe(target);
		qs('[data-fr-sticky-atc]', bar).addEventListener('click', function () {
			if (form.classList.contains('variations_form')) {
				form.scrollIntoView({ behavior: 'smooth', block: 'center' });
				var sel = qs('select', form); if (sel) setTimeout(function () { sel.focus(); }, 500);
			} else {
				var b = qs('.single_add_to_cart_button', form); if (b) b.click();
			}
		});
	}

	/* ---------------- Mobile filters (off-canvas sidebar) ---------------- */
	function closeFilters() {
		if (!d.body.classList.contains('fr-filters-open')) return;
		d.body.classList.remove('fr-filters-open'); var t = qs('[data-fr-filter-toggle]'), sd = qs('#secondary');
		if (sd) sd.removeAttribute('aria-modal');
		if (t) { t.setAttribute('aria-expanded', 'false'); t.focus(); }
	}
	function initFilters() {
		var toggle = qs('[data-fr-filter-toggle]'), side = qs('#secondary');
		if (!toggle || !side) { if (toggle) toggle.remove(); return; }
		d.body.classList.add('fr-has-filters');
		var head = d.createElement('div'); head.className = 'fr-filters-head';
		head.innerHTML = '<strong>Filter</strong><button type="button" aria-label="Close filters"><span class="fr-icon"><svg viewBox="0 0 24 24"><path d="M5 5l14 14M19 5 5 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span></button>';
		side.insertBefore(head, side.firstChild);
		side.setAttribute('aria-label', 'Filters'); side.setAttribute('role', 'dialog');
		toggle.setAttribute('aria-controls', 'secondary');
		toggle.addEventListener('click', function () {
			d.body.classList.add('fr-filters-open'); toggle.setAttribute('aria-expanded', 'true'); side.setAttribute('aria-modal', 'true');
			setTimeout(function () { var c = qs('.fr-filters-head button', side); if (c) c.focus(); }, 50);
		});
		qs('button', head).addEventListener('click', closeFilters);
		d.addEventListener('click', function (e) {
			if (d.body.classList.contains('fr-filters-open') && !e.target.closest('#secondary') && !e.target.closest('[data-fr-filter-toggle]')) closeFilters();
		});
		// Size list as chips, colours as swatches.
		qsa('#secondary .woocommerce-widget-layered-nav-list').forEach(function (ul) {
			var w = ul.closest('.widget'); var title = w ? (qs('.widget-title, h2', w) || {}).textContent || '' : '';
			if (/size|সাইজ/i.test(title)) ul.classList.add('fr-size-list');
			if (/colou?r|রং/i.test(title)) {
				var map = { black: '#1d1b1e', white: '#ffffff', red: '#b3263a', maroon: '#6d1a2b', pink: '#e6a1b8', purple: '#6a3d7a', plum: '#39243F', lilac: '#D8C8D9', blue: '#2f5fa7', navy: '#1f2a4d', green: '#2f7a4f', olive: '#6b6b2f', yellow: '#e8c547', mustard: '#c9a227', orange: '#e07b39', peach: '#f2b8a0', cream: '#f3ead8', beige: '#d9c7a7', grey: '#8d8a90', gray: '#8d8a90', golden: '#D2B07A', gold: '#D2B07A', brown: '#7a5236' };
				qsa('li a', ul).forEach(function (a) {
					var name = a.textContent.trim().toLowerCase(); var c = map[name];
					if (c) { var s = d.createElement('span'); s.className = 'fr-swatch'; s.style.background = c; a.insertBefore(s, a.firstChild); }
				});
			}
		});
	}

	/* ---------------- Wishlist (localStorage) ---------------- */
	var WL_KEY = 'fabrove_wishlist';
	function wlGet() { try { var v = JSON.parse(localStorage.getItem(WL_KEY) || '[]'); return Array.isArray(v) ? v.map(Number).filter(Boolean) : []; } catch (e) { return []; } }
	function wlSet(a) { try { localStorage.setItem(WL_KEY, JSON.stringify(a)); } catch (e) {} updateWishCount(); }
	function updateWishCount() {
		var n = wlGet().length;
		qsa('.fr-wish-count').forEach(function (c) { c.textContent = n ? String(n) : ''; c.setAttribute('data-count', n); });
	}
	function syncWishButtons(ctx) {
		var list = wlGet();
		qsa('[data-fr-wish]', ctx).forEach(function (b) {
			var on = list.indexOf(+b.getAttribute('data-fr-wish')) > -1;
			b.classList.toggle('is-active', on); b.setAttribute('aria-pressed', on ? 'true' : 'false');
			var label = qs('span:not(.fr-icon)', b); if (label) label.textContent = on ? 'Saved to wishlist' : 'Save to wishlist';
		});
	}
	d.addEventListener('click', function (e) {
		var b = e.target.closest('[data-fr-wish]'); if (!b) return;
		e.preventDefault(); e.stopPropagation();
		var id = +b.getAttribute('data-fr-wish'), list = wlGet(), i = list.indexOf(id);
		if (i > -1) { list.splice(i, 1); toast('Removed from wishlist', 'info'); } else { list.unshift(id); toast('Saved to wishlist <a href="' + esc(cfg.wishlistUrl) + '">View</a>', 'wish'); }
		wlSet(list.slice(0, 60)); syncWishButtons(d);
		b.classList.remove('fr-pop'); void b.offsetWidth; b.classList.add('fr-pop');
		var page = b.closest('[data-fr-wishlist-page]'); if (page) renderWishlist(page);
	});
	function renderWishlist(page) {
		var ids = wlGet();
		if (!ids.length) {
			page.innerHTML = '<div class="fr-empty"><div class="fr-empty__icon" aria-hidden="true"><span class="fr-icon"><svg viewBox="0 0 24 24"><path d="M12 21s-7.5-4.6-9.6-9.3C.9 8.3 3 4.5 6.7 4.5c2.1 0 3.6 1.1 4.3 2.4.7-1.3 2.2-2.4 4.3-2.4 3.7 0 5.8 3.8 4.3 7.2C19.5 16.4 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="1.4"/></svg></span></div>' +
				'<h2 class="fr-empty__title">Your wishlist is empty</h2><p class="fr-empty__text">' + esc(cfg.i18n.wishEmpty) + '</p>' +
				'<div class="fr-empty__actions"><a class="button fr-btn fr-btn--primary" href="' + esc(cfg.shopUrl) + '">Start shopping</a></div></div>';
			return;
		}
		page.innerHTML = '<div class="fr-wl-skel" aria-busy="true">' + ids.slice(0, 4).map(function () { return '<div><div class="fr-skel is-img"></div><div class="fr-skel fr-skel-line"></div><div class="fr-skel fr-skel-line is-sm"></div></div>'; }).join('') + '</div>';
		fetch(cfg.storeApi + '?per_page=60&include=' + ids.join(','))
			.then(function (r) { return r.json(); })
			.then(function (items) {
				if (!Array.isArray(items)) return;
				items.sort(function (a, b) { return ids.indexOf(a.id) - ids.indexOf(b.id); });
				var known = items.map(function (p) { return p.id; });
				if (known.length !== ids.length) wlSet(ids.filter(function (id) { return known.indexOf(id) > -1; }));
				if (!items.length) { renderWishlist(page); return; }
				page.innerHTML = '<ul class="products">' + items.map(function (p) {
					var img = p.images && p.images[0] ? (p.images[0].src) : '';
					var simple = p.type === 'simple' && p.is_purchasable && p.is_in_stock;
					var btn = simple
						? '<a href="?add-to-cart=' + p.id + '" data-quantity="1" data-product_id="' + p.id + '" class="button add_to_cart_button ajax_add_to_cart product_type_simple">' + esc(decode(p.add_to_cart.text || 'Add to cart')) + '</a>'
						: '<a href="' + esc(p.permalink) + '" class="button">' + esc(decode(p.add_to_cart.text || 'Select options')) + '</a>';
					return '<li class="product entry"><div class="fr-wl-remove"><button type="button" class="fr-wish-btn is-active" data-fr-wish="' + p.id + '" aria-label="' + esc(cfg.i18n.remove) + '"><span class="fr-icon"><svg viewBox="0 0 24 24"><path d="M5 5l14 14M19 5 5 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span></button></div>' +
						'<a class="woocommerce-loop-image-link" href="' + esc(p.permalink) + '">' + (img ? '<img src="' + esc(img) + '" alt="' + esc(decode(p.name)) + '" loading="lazy">' : '') + '</a>' +
						'<div class="product-details"><h2 class="woocommerce-loop-product__title"><a href="' + esc(p.permalink) + '">' + esc(decode(p.name)) + '</a></h2><span class="price">' + (p.price_html || '') + '</span><div class="product-action-wrap">' + btn + '</div></div></li>';
				}).join('') + '</ul>';
			}).catch(function () {});
	}

	/* ---------------- Mobile bottom nav: search opens the Kadence search drawer ---------------- */
	d.addEventListener('click', function (e) {
		var b = e.target.closest('[data-fr-open-search]'); if (!b) return;
		var t = qs('.search-toggle-open'); if (!t) return;
		e.preventDefault(); t.click();
	});

	/* ---------------- Checkout: live Bangladeshi mobile number check ---------------- */
	function bnToEn(v) { return v.replace(/[০-৯]/g, function (c) { return String(c.charCodeAt(0) - 2534); }); }
	function normPhone(v) { var n = bnToEn(v || '').replace(/\D+/g, ''); if (n.indexOf('880') === 0) n = n.slice(2); return n; }
	function initPhone() {
		var input = qs('#billing_phone'); if (!input || input.dataset.frPhone) return;
		input.dataset.frPhone = '1'; input.setAttribute('autocomplete', 'tel');
		var row = input.closest('.form-row'), msg = d.createElement('span');
		msg.className = 'fr-field-msg'; msg.id = 'fr-phone-msg'; msg.setAttribute('aria-live', 'polite');
		input.setAttribute('aria-describedby', (input.getAttribute('aria-describedby') || '') + ' fr-phone-msg');
		(row || input.parentNode).appendChild(msg);
		function check(final) {
			var n = normPhone(input.value), ok = /^01[3-9]\d{8}$/.test(n);
			if (!input.value.trim()) { msg.textContent = ''; row && row.classList.remove('fr-invalid', 'fr-valid'); return; }
			if (ok) { msg.textContent = '✓ ' + n; row && row.classList.add('fr-valid'); row && row.classList.remove('fr-invalid'); input.setAttribute('aria-invalid', 'false'); }
			else if (final || n.length >= 11) { msg.textContent = 'Enter an 11-digit number like 01XXXXXXXXX'; row && row.classList.add('fr-invalid'); row && row.classList.remove('fr-valid'); input.setAttribute('aria-invalid', 'true'); }
			else { msg.textContent = ''; row && row.classList.remove('fr-invalid', 'fr-valid'); }
		}
		input.addEventListener('input', function () { check(false); });
		input.addEventListener('blur', function () { check(true); if (/^01[3-9]\d{8}$/.test(normPhone(input.value))) input.value = normPhone(input.value); });
	}
	if ($) { $(d.body).on('updated_checkout init_checkout', initPhone); }

	/* ---------------- Account card: no double submit, focus the first error (show/hide password comes from WooCommerce) ---------------- */
	function initAuth() {
		var card = qs('.fr-auth'); if (!card) return;
		qsa('.fr-auth__form', card).forEach(function (form) {
			form.addEventListener('submit', function (e) {
				var btn = qs('.fr-auth__btn', form);
				if (form.getAttribute('data-sending')) { e.preventDefault(); return; }
				form.setAttribute('data-sending', '1');
				if (btn) { btn.setAttribute('aria-busy', 'true'); btn.classList.add('is-busy'); }
			});
		});
		window.addEventListener('pageshow', function (e) { if (e.persisted) qsa('.fr-auth__form', card).forEach(function (f) { f.removeAttribute('data-sending'); var b = qs('.fr-auth__btn', f); if (b) { b.removeAttribute('aria-busy'); b.classList.remove('is-busy'); } }); });
		var bad = qs('.fr-auth [aria-invalid="true"]', card);
		if (bad) bad.focus();
	}

	/* ---------------- Header: open cart drawer is handled by Kadence; keep wish count fresh ---------------- */
	function init() {
		initAnnounce(); initReveal(); initHeroSilk(); initSliders(); initLiveSearch(); initStickyATC(); initFilters(); initPhone(); initAuth();
		updateWishCount(); syncWishButtons(d);
		var page = qs('[data-fr-wishlist-page]'); if (page) renderWishlist(page);
	}
	if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', init); else init();
	window.addEventListener('storage', function (e) { if (e.key === WL_KEY) { updateWishCount(); syncWishButtons(d); } });
})();
