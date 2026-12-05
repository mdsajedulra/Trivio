/**
 * Trivio front-end. No dependencies; uses jQuery events only on the product page
 * where WooCommerce already loads it for variations.
 */
(function () {
	'use strict';

	var data = window.trivioData || { ajax: '/?wc-ajax=%%endpoint%%', i18n: {} };
	var t = data.i18n || {};
	var $ = function (s, c) { return (c || document).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
	var endpoint = function (name) { return data.ajax.replace('%%endpoint%%', name); };
	var bn = function (n) { return String(n).replace(/\d/g, function (d) { return '0123456789'[d]; }); };

	/* Drawer ------------------------------------------------------------ */
	var drawer = $('#drawer');
	var lastFocus = null;
	function openDrawer() {
		if (!drawer) { return; }
		var slot = $('.drawer__cats', drawer);
		var list = $('.cats__list');
		if (slot && list && !slot.firstChild) { slot.appendChild(list.cloneNode(true)); }
		lastFocus = document.activeElement;
		drawer.hidden = false;
		document.body.style.overflow = 'hidden';
		$$('.js-drawer-open').forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
		var close = $('.js-drawer-close', drawer);
		if (close) { close.focus(); }
	}
	function closeDrawer() {
		if (!drawer || drawer.hidden) { return; }
		drawer.hidden = true;
		document.body.style.overflow = '';
		$$('.js-drawer-open').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
		if (lastFocus) { lastFocus.focus(); }
	}
	document.addEventListener('click', function (e) {
		if (e.target.closest('.js-drawer-open')) { openDrawer(); }
		if (e.target.closest('.js-drawer-close')) { closeDrawer(); }
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeDrawer(); } });

	/* Toast ------------------------------------------------------------- */
	var toastEl = $('.toast');
	var toastTimer;
	function toast(msg, isError) {
		if (!toastEl) { return; }
		toastEl.innerHTML = '';
		toastEl.classList.toggle('is-error', !!isError);
		var span = document.createElement('span');
		span.textContent = msg;
		toastEl.appendChild(span);
		if (!isError && data.cartUrl) {
			var a = document.createElement('a');
			a.href = data.cartUrl;
			a.textContent = t.view || 'View cart';
			toastEl.appendChild(a);
		}
		toastEl.hidden = false;
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { toastEl.hidden = true; }, 4000);
	}

	/* Cart counter (works behind a full-page cache) --------------------- */
	function setCount(n) {
		$$('.js-cart-count').forEach(function (el) {
			el.textContent = bn(n);
			el.classList.toggle('is-empty', !n);
		});
	}
	function refreshCount() {
		fetch(endpoint('trivio_cart'), { credentials: 'same-origin', cache: 'no-store' })
			.then(function (r) { return r.json(); })
			.then(function (j) { setCount(j.count || 0); })
			.catch(function () {});
	}
	if (document.cookie.indexOf('woocommerce_items_in_cart') !== -1) {
		refreshCount();
	} else {
		setCount(0);
	}

	/* Ajax add to cart from product cards ------------------------------- */
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.js-add');
		if (!btn) { return; }
		e.preventDefault();
		var label = btn.innerHTML;
		btn.classList.add('is-loading');
		btn.textContent = t.adding || '...';
		var body = new URLSearchParams();
		body.append('product_id', btn.getAttribute('data-product'));
		body.append('quantity', '1');
		fetch(endpoint('add_to_cart'), {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (!j || j.error) {
					if (j && j.product_url) { window.location = j.product_url; return; }
					throw new Error('add');
				}
				toast(t.added || 'Added');
				refreshCount();
			})
			.catch(function () { toast(t.error || 'Error', true); })
			.then(function () { btn.classList.remove('is-loading'); btn.innerHTML = label; });
	});

	/* Quantity +/- buttons ------------------------------------------------ */
	function enhanceQty(root) {
		$$('.quantity', root).forEach(function (wrap) {
			var input = $('input.qty', wrap);
			if (!input || wrap.dataset.enhanced || input.type === 'hidden') { return; }
			wrap.dataset.enhanced = '1';
			var mk = function (txt, dir, aria) {
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'qty-btn';
				b.textContent = txt;
				b.setAttribute('aria-label', aria);
				b.addEventListener('click', function () {
					var step = parseFloat(input.step) || 1;
					var min = input.min !== '' ? parseFloat(input.min) : 0;
					var max = input.max !== '' ? parseFloat(input.max) : Infinity;
					var v = (parseFloat(input.value) || 0) + dir * step;
					v = Math.max(min, Math.min(max, v));
					input.value = v;
					input.dispatchEvent(new Event('change', { bubbles: true }));
					var upd = $('button[name="update_cart"]');
					if (upd) { upd.disabled = false; }
				});
				return b;
			};
			wrap.insertBefore(mk('−', -1, 'Decrease'), input);
			wrap.appendChild(mk('+', 1, 'Increase'));
		});
	}
	enhanceQty(document);
	document.body.addEventListener('updated_wc_div', function () { enhanceQty(document); });

	/* Sort dropdown submits itself ------------------------------------- */
	$$('.woocommerce-ordering select').forEach(function (s) {
		s.addEventListener('change', function () { s.form.submit(); });
	});

	/* Product gallery ---------------------------------------------------- */
	var main = $('.js-gallery-main');
	var origSrc = main ? main.getAttribute('src') : '';
	var origSet = main ? main.getAttribute('srcset') : '';
	function showImage(src, srcset) {
		if (!main || !src) { return; }
		main.setAttribute('src', src);
		if (srcset) { main.setAttribute('srcset', srcset); } else { main.removeAttribute('srcset'); }
	}
	$$('.gallery__thumb').forEach(function (th) {
		th.addEventListener('click', function () {
			$$('.gallery__thumb').forEach(function (x) { x.classList.remove('is-on'); });
			th.classList.add('is-on');
			showImage(th.getAttribute('data-src'), th.getAttribute('data-srcset'));
		});
	});

	/* Variation swatches: buttons that drive the hidden selects -------- */
	function buildSwatches(form) {
		$$('table.variations select', form).forEach(function (sel) {
			if (sel.dataset.swatched) { return; }
			sel.dataset.swatched = '1';
			sel.classList.add('is-swatched');
			var box = document.createElement('div');
			box.className = 'swatches';
			box.setAttribute('role', 'group');
			sel.parentNode.insertBefore(box, sel);
			function render() {
				box.innerHTML = '';
				Array.prototype.forEach.call(sel.options, function (opt) {
					if (!opt.value) { return; }
					var b = document.createElement('button');
					b.type = 'button';
					b.className = 'swatch' + (sel.value === opt.value ? ' is-on' : '');
					b.textContent = opt.text;
					b.setAttribute('aria-pressed', sel.value === opt.value ? 'true' : 'false');
					b.disabled = opt.disabled;
					b.addEventListener('click', function () {
						sel.value = sel.value === opt.value ? '' : opt.value;
						sel.dispatchEvent(new Event('change', { bubbles: true }));
						render();
					});
					box.appendChild(b);
				});
			}
			render();
			sel.addEventListener('trivio:refresh', render);
		});
	}

	var vform = $('form.variations_form');
	var buyNow = $('.buy-now');
	if (vform) {
		buildSwatches(vform);
		if (buyNow) { buyNow.disabled = true; }
		if (window.jQuery) {
			var jq = window.jQuery;
			jq(vform)
				.on('woocommerce_update_variation_values', function () {
					$$('table.variations select', vform).forEach(function (s) { s.dispatchEvent(new Event('trivio:refresh')); });
				})
				.on('found_variation', function (ev, v) {
					if (v && v.image && v.image.src) { showImage(v.image.src, v.image.srcset); }
					if (buyNow) { buyNow.disabled = !v.is_purchasable || !v.is_in_stock; }
				})
				.on('reset_data hide_variation', function () {
					showImage(origSrc, origSet);
					if (buyNow) { buyNow.disabled = true; }
				});
		}
	}

	/* Showcase spotlight ------------------------------------------------- */
	$$('[data-showcase]').forEach(function (section) {
		var dataEl = $('.show__data', section);
		var view = $('.spot-view', section);
		if (!dataEl || !view) { return; }
		var items;
		try { items = JSON.parse(dataEl.textContent); } catch (err) { return; }
		var img = $('.spot-view__img', view);
		var angles = $('.spot-view__angles', view);
		var nameEl = $('.spot-view__name', view);
		var priceEl = $('.spot-view__price', view);
		var statusEl = $('.spot-view__status', view);
		var addBtn = $('.spot-view__add', view);
		var link = $('.spot-view__link', view);
		var current = 0;
		var opener = null;

		function setImage(a) {
			if (!a) { img.removeAttribute('src'); return; }
			img.style.animation = 'none';
			void img.offsetWidth;
			img.style.animation = '';
			img.src = a.src;
			if (a.srcset) { img.srcset = a.srcset; img.sizes = '(max-width: 900px) 90vw, 55vw'; } else { img.removeAttribute('srcset'); }
		}

		function render(i) {
			current = (i + items.length) % items.length;
			var it = items[current];
			nameEl.textContent = it.name;
			priceEl.innerHTML = it.price;
			img.alt = it.name;
			statusEl.innerHTML = '<span class="pill ' + (it.pre ? 'pill--pre">Pre-order' : 'pill--ready">Ready stock') + '</span>';
			statusEl.appendChild(document.createTextNode(it.eta));
			link.href = it.url;
			if (it.simple) {
				addBtn.hidden = false;
				addBtn.setAttribute('data-product', it.id);
			} else {
				addBtn.hidden = true;
			}
			angles.innerHTML = '';
			if (it.spot.length > 1) {
				it.spot.forEach(function (a, n) {
					var b = document.createElement('button');
					b.type = 'button';
					b.className = 'spot-view__angle' + (n === 0 ? ' is-on' : '');
					b.textContent = a.label;
					b.setAttribute('aria-pressed', n === 0 ? 'true' : 'false');
					b.addEventListener('click', function () {
						$$('.spot-view__angle', angles).forEach(function (x) { x.classList.remove('is-on'); x.setAttribute('aria-pressed', 'false'); });
						b.classList.add('is-on');
						b.setAttribute('aria-pressed', 'true');
						setImage(a);
					});
					angles.appendChild(b);
				});
			}
			setImage(it.spot[0]);
		}

		function open(i, from) {
			opener = from || document.activeElement;
			render(i);
			view.hidden = false;
			document.body.style.overflow = 'hidden';
			$('.spot-view__close', view).focus();
		}
		function close() {
			view.hidden = true;
			document.body.style.overflow = '';
			if (opener) { opener.focus(); }
		}

		$$('.show__btn', section).forEach(function (btn) {
			btn.addEventListener('click', function () { open(parseInt(btn.getAttribute('data-index'), 10) || 0, btn); });
		});
		view.addEventListener('click', function (e) {
			if (e.target.closest('[data-close]') || e.target === view) { close(); return; }
			var step = e.target.closest('[data-step]');
			if (step) { render(current + parseInt(step.getAttribute('data-step'), 10)); }
		});
		document.addEventListener('keydown', function (e) {
			if (view.hidden) { return; }
			if (e.key === 'Escape') { close(); }
			if (e.key === 'ArrowRight') { render(current + 1); }
			if (e.key === 'ArrowLeft') { render(current - 1); }
		});
	});

	/* Live search -------------------------------------------------------- */
	$$('.js-qsearch').forEach(function (form) {
		var input = $('input[name="s"]', form);
		var panel = $('.qsearch__panel', form);
		if (!input || !panel) { return; }
		var cache = {};
		var timer = null;
		var active = -1;
		var lastQ = '';
		var esc = function (str) { return String(str).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
		var mark = function (text, q) {
			var safe = esc(text);
			var i = text.toLowerCase().indexOf(q.toLowerCase());
			if (i < 0 || !q) { return safe; }
			return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
		};
		function setOpen(open) {
			panel.hidden = !open;
			form.classList.toggle('is-open', open);
			input.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (!open) { active = -1; }
		}
		function items() { return $$('.qsearch__opt', panel); }
		function highlight(i) {
			var list = items();
			if (!list.length) { return; }
			active = (i + list.length) % list.length;
			list.forEach(function (el, n) { el.classList.toggle('is-active', n === active); el.setAttribute('aria-selected', n === active ? 'true' : 'false'); });
			list[active].scrollIntoView({ block: 'nearest' });
		}
		function render(res, q) {
			var html = '';
			if (res.cats && res.cats.length) {
				html += '<div class="qsearch__cats">' + res.cats.map(function (c) {
					return '<a class="qsearch__chip qsearch__opt" role="option" href="' + esc(c.url) + '"><b>' + mark(c.name, q) + '</b><span>' + c.count + '</span></a>';
				}).join('') + '</div>';
			}
			if (res.products && res.products.length) {
				html += '<p class="qsearch__label">Products</p><ul class="qsearch__list">' + res.products.map(function (p) {
					return '<li><a class="qsearch__item qsearch__opt" role="option" href="' + esc(p.url) + '">' +
						'<span class="qsearch__thumb">' + (p.img ? '<img src="' + esc(p.img) + '" alt="" loading="lazy" width="56" height="70">' : '') + '</span>' +
						'<span class="qsearch__meta"><span class="qsearch__cat">' + esc(p.cat || '') + '<i class="' + (p.pre ? 'is-pre">Pre-order' : 'is-ready">Ready stock') + '</i></span>' +
						'<span class="qsearch__name">' + mark(p.name, q) + '</span>' +
						'<span class="qsearch__price">' + esc(p.price) + (p.was ? ' <del>' + esc(p.was) + '</del>' : '') + '</span></span>' +
						'<span class="qsearch__arrow" aria-hidden="true">&rarr;</span></a></li>';
				}).join('') + '</ul>' +
					'<a class="qsearch__all qsearch__opt" role="option" href="' + esc(res.all) + '">See all ' + res.total + ' result' + (res.total === 1 ? '' : 's') + ' for &ldquo;' + esc(q) + '&rdquo;</a>';
			} else if (!res.cats || !res.cats.length) {
				html = '<div class="qsearch__empty"><b>No match for &ldquo;' + esc(q) + '&rdquo;</b><span>Try a shorter word, like &ldquo;shoe&rdquo; or &ldquo;wallet&rdquo;.</span></div>';
			}
			panel.innerHTML = html;
			active = -1;
			setOpen(true);
		}
		function run() {
			var q = input.value.trim();
			lastQ = q;
			if (q.length < 2) { setOpen(false); form.classList.remove('is-loading'); return; }
			if (cache[q]) { render(cache[q], q); return; }
			form.classList.add('is-loading');
			fetch(endpoint('trivio_search') + '&q=' + encodeURIComponent(q), { credentials: 'same-origin' })
				.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
				.then(function (res) { cache[q] = res; if (q === lastQ) { render(res, q); } })
				.catch(function () { if (q === lastQ) { setOpen(false); } })
				.then(function () { if (q === lastQ) { form.classList.remove('is-loading'); } });
		}
		input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 180); });
		input.addEventListener('focus', function () { form.classList.add('is-focus'); if (input.value.trim().length >= 2 && panel.innerHTML) { setOpen(true); } });
		input.addEventListener('blur', function () { form.classList.remove('is-focus'); });
		input.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowDown') { e.preventDefault(); if (panel.hidden) { run(); } else { highlight(active + 1); } }
			else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(active - 1); }
			else if (e.key === 'Enter' && active > -1 && !panel.hidden) { e.preventDefault(); items()[active].click(); }
			else if (e.key === 'Escape') { setOpen(false); }
		});
		form.addEventListener('submit', function (e) { if (!input.value.trim()) { e.preventDefault(); input.focus(); } });
		document.addEventListener('click', function (e) { if (!form.contains(e.target)) { setOpen(false); } });
		document.addEventListener('keydown', function (e) {
			var tag = (document.activeElement && document.activeElement.tagName) || '';
			if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(tag) && !document.activeElement.isContentEditable) { e.preventDefault(); input.focus(); input.select(); }
		});
	});

	/* Mobile buy bar ------------------------------------------------------ */
	var bar = $('[data-buybar]');
	var formWrap = $('.summary__form');
	if (bar && formWrap && 'IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			bar.hidden = entries[0].isIntersecting || entries[0].boundingClientRect.top > 0;
		});
		io.observe(formWrap);
		$('.js-buybar-go', bar).addEventListener('click', function () {
			var b = $('.buy-now');
			if (b && !b.disabled && !vform) { b.click(); return; }
			formWrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
		});
	}
})();
