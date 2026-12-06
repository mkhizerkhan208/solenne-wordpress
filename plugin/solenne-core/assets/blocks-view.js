/* Front-end behaviour for Solenne blocks. Works without GSAP (graceful fallbacks); uses it when the theme provides it. */
(() => {
	'use strict';
	const D = window.SolenneData || {};
	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const money = (n, short) => {
		if (!n) return 'Price on request';
		if (short) return n >= 1e6 ? '$' + (+(n / 1e6).toFixed(2)) + 'M' : '$' + Math.round(n / 1e3) + 'K';
		return '$' + Math.round(n).toLocaleString('en-US');
	};
	const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

	/* ---------- Cinematic hero ---------- */
	function hero(root) {
		root.classList.add('is-in');
		const hv = root.querySelector('video[data-s-hero-img]');
		if (hv && !reduced) {
			const start = () => { if (hv.dataset.src && !hv.src) hv.src = hv.dataset.src; const pr = hv.play(); if (pr) pr.catch(() => {}); };
			if (document.readyState === 'complete') setTimeout(start, 300); else addEventListener('load', () => setTimeout(start, 300), { once: true });
		}
		const frame = $('[data-s-hero-frame]', root);
		const img = $('[data-s-hero-img]', root);
		if (reduced || !frame) return;
		if (window.gsap && window.ScrollTrigger) {
			const tl = gsap.timeline({ scrollTrigger: { trigger: root, start: 'top top', end: 'bottom bottom', scrub: 0.6 } });
			tl.fromTo(frame, { '--inset': 1 }, { '--inset': 0, ease: 'none' }, 0)
				.fromTo(img, { scale: 1.18 }, { scale: 1, ease: 'none' }, 0)
				.to($('.s-hero__content', root), { yPercent: -18, opacity: 0, ease: 'none' }, 0.3);
		} else {
			const onScroll = () => {
				const r = root.getBoundingClientRect();
				const p = Math.min(1, Math.max(0, -r.top / (r.height - innerHeight)));
				frame.style.setProperty('--inset', String(1 - p));
				img.style.transform = `scale(${1.18 - 0.18 * p})`;
			};
			addEventListener('scroll', onScroll, { passive: true });
			onScroll();
		}
	}

	/* ---------- Featured: horizontal scroll while pinned ---------- */
	function featured(root) {
		const track = $('[data-s-featured-track]', root);
		const bar = $('[data-s-featured-bar]', root);
		if (!track || reduced || !window.gsap || !window.ScrollTrigger || innerWidth < 900) {
			root.classList.add('is-native');
			return;
		}
		const distance = () => track.scrollWidth - track.clientWidth + 80;
		gsap.to(track, {
			x: () => -distance(),
			ease: 'none',
			scrollTrigger: {
				trigger: root, start: 'top top', end: () => '+=' + distance(), scrub: 0.8, pin: root.querySelector('.s-featured__pin'), invalidateOnRefresh: true, anticipatePin: 1,
				onUpdate: (st) => bar && (bar.style.transform = `scaleX(${st.progress})`),
			},
		});
		$$('.s-feat-card__media img', track).forEach((im) => gsap.fromTo(im, { xPercent: -6 }, { xPercent: 6, ease: 'none', scrollTrigger: { trigger: root, start: 'top top', end: () => '+=' + distance(), scrub: true } }));
	}

	/* ---------- Film tour: one real clip per scroll step ---------- */
	function film(root) {
		const clips = $$('.s-film__clip', root);
		const caps = $$('.s-film__cap', root);
		const ticks = $$('.s-film__rail li', root);
		const n = clips.length;
		let current = -1;
		const load = (i) => { const v = clips[i]; if (v && !v.getAttribute('src') && v.dataset.src) { v.src = v.dataset.src; v.load(); } };
		const show = (i) => {
			if (i === current) return;
			current = i;
			clips.forEach((v, k) => {
				const on = k === i;
				v.classList.toggle('is-active', on);
				if (on) { load(k); const pr = v.play(); if (pr) pr.catch(() => {}); }
				else if (!v.paused) setTimeout(() => { if (!v.classList.contains('is-active')) v.pause(); }, 900);
			});
			caps.forEach((c, k) => c.classList.toggle('is-active', k === i));
			ticks.forEach((t, k) => { t.classList.toggle('is-active', k === i); t.classList.toggle('is-past', k < i); });
			load(i + 1); // pre-load the next scene so the crossfade never waits
		};
		const onScroll = () => {
			const r = root.getBoundingClientRect();
			const p = Math.min(0.9999, Math.max(0, -r.top / (r.height - innerHeight)));
			root.style.setProperty('--film-p', p.toFixed(4));
			show(Math.floor(p * n));
		};
		new IntersectionObserver(([e]) => {
			if (e.isIntersecting) { load(0); onScroll(); }
			else clips.forEach((v) => v.pause());
		}, { rootMargin: '300px' }).observe(root);
		addEventListener('scroll', onScroll, { passive: true });
		if (window.solenneLenis) window.solenneLenis.on('scroll', onScroll);
	}

	/* ---------- Maps (Leaflet) ---------- */
	const pin = (label, current) => window.L.divIcon({
		className: 's-pin' + (current ? ' s-pin--current' : ''),
		html: `<span>${esc(label)}</span>`,
		iconSize: null,
	});
	function makeMap(el) {
		const L = window.L;
		const map = L.map(el, { scrollWheelZoom: false, zoomControl: true, attributionControl: true });
		L.tileLayer(D.tiles, { attribution: D.attrib, maxZoom: 19 }).addTo(map);
		return map;
	}

	/* ---------- Explorer ---------- */
	function cardHTML(d) {
		const badge = d.status !== 'available' ? `<span class="s-badge s-badge--${esc(d.status)}">${esc(d.statusLabel)}</span>` : '';
		return `<article class="s-card is-new" data-id="${d.id}"><a class="s-card__link" href="${esc(d.url)}" data-cursor="View">
			<figure class="s-card__media">${d.image ? `<img src="${esc(d.image)}" srcset="${esc(d.imageSrcset)}" sizes="(max-width: 700px) 92vw, (max-width: 1100px) 46vw, 31vw" alt="${esc(d.imageAlt || d.title)}" loading="lazy" decoding="async">` : ''}${badge}</figure>
			<div class="s-card__body"><p class="s-card__loc">${esc(d.location)}${d.type ? ' · ' + esc(d.type) : ''}</p><h3 class="s-card__title">${esc(d.title)}</h3>
			<p class="s-card__specs"><span>${d.beds} bd</span><span>${d.baths} ba</span><span>${d.sqft.toLocaleString('en-US')} sq ft</span></p>
			<p class="s-card__price">${esc(d.priceLabel)}</p></div></a></article>`;
	}

	function explorer(root) {
		const form = $('[data-s-filters]', root);
		const grid = $('[data-s-grid]', root);
		const count = $('[data-s-count]', root);
		const more = $('[data-s-more]', root);
		const stage = $('.s-explorer__stage', root);
		const mapEl = $('[data-s-map]', root);
		const perPage = +root.dataset.perPage || 9;
		let state = JSON.parse(($('[data-s-initial]', root) || {}).textContent || '{"items":[],"total":0,"pages":1}');
		let page = 1;
		let map, layer;
		let ctrl;

		// Restore filters from the URL (shareable searches).
		const params = new URLSearchParams(location.search);
		let fromUrl = false;
		['location', 'type', 'price', 'beds', 'sort'].forEach((k) => { if (params.has(k) && form.elements[k]) { form.elements[k].value = params.get(k); fromUrl = true; } });

		const query = (p) => {
			const f = new FormData(form);
			const q = new URLSearchParams({ per_page: perPage, page: p, sort: f.get('sort') || 'featured' });
			['location', 'type', 'beds'].forEach((k) => f.get(k) && q.set(k, f.get(k)));
			const [min, max] = String(f.get('price') || '').split('-');
			if (min) q.set('min', +min * 1e6);
			if (max) q.set('max', +max * 1e6);
			return q;
		};

		const syncUrl = () => {
			const f = new FormData(form);
			const u = new URL(location.href);
			['location', 'type', 'price', 'beds', 'sort'].forEach((k) => { const v = f.get(k); v && !(k === 'sort' && v === 'featured') ? u.searchParams.set(k, v) : u.searchParams.delete(k); });
			history.replaceState(null, '', u);
		};

		const renderCount = () => { count.textContent = state.total === 1 ? '1 residence' : `${state.total} residences`; };

		const drawMap = () => {
			// Only build/refresh the map while it is visible: Leaflet measures its container, and a hidden
			// (display:none) container has no size, which leaves it zoomed out to the whole world.
			if (!mapEl || !window.L || stage.dataset.sStage !== 'map') return;
			if (!map) map = makeMap(mapEl);
			map.invalidateSize();
			if (layer) layer.remove();
			layer = window.L.featureGroup();
			state.items.filter((d) => d.lat && d.lng).forEach((d) => {
				window.L.marker([d.lat, d.lng], { icon: pin(d.priceShort) })
					.bindPopup(`<a class="s-mapcard" href="${esc(d.url)}">${d.image ? `<img src="${esc(d.image)}" alt="">` : ''}<span><b>${esc(d.title)}</b>${esc(d.location)} · ${esc(d.priceLabel)}</span></a>`, { closeButton: false, maxWidth: 260 })
					.addTo(layer);
			});
			layer.addTo(map);
			if (layer.getLayers().length) map.fitBounds(layer.getBounds().pad(0.25), { maxZoom: 12, animate: false });
		};

		const load = async (append) => {
			ctrl && ctrl.abort();
			ctrl = new AbortController();
			root.classList.add('is-loading');
			try {
				const res = await fetch(D.api + 'residences?' + query(page), { signal: ctrl.signal });
				const data = await res.json();
				state = append ? { ...data, items: state.items.concat(data.items) } : data;
				const html = data.items.map(cardHTML).join('');
				if (append) grid.insertAdjacentHTML('beforeend', html);
				else grid.innerHTML = html || '<p class="s-empty s-empty--grid">No residences match these filters. Try widening the price range.</p>';
				requestAnimationFrame(() => $$('.s-card.is-new', grid).forEach((c, i) => setTimeout(() => c.classList.remove('is-new'), i * 70)));
				renderCount();
				more.hidden = page >= data.pages;
				drawMap();
				window.ScrollTrigger && ScrollTrigger.refresh();
			} catch (e) {
				if (e.name !== 'AbortError') grid.insertAdjacentHTML('afterbegin', '<p class="s-empty">Could not load residences. Please refresh.</p>');
			} finally {
				root.classList.remove('is-loading');
			}
		};

		form.addEventListener('change', () => { page = 1; syncUrl(); load(false); });
		form.addEventListener('reset', () => setTimeout(() => { page = 1; syncUrl(); load(false); }));
		more && more.addEventListener('click', () => { page += 1; load(true); });
		$$('[data-s-view]', root).forEach((b) => b.addEventListener('click', () => {
			$$('[data-s-view]', root).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
			stage.dataset.sStage = b.dataset.sView;
			if (b.dataset.sView === 'map') drawMap();
		}));
		if (fromUrl) load(false);
	}

	function locationMap(el) {
		if (!window.L) return;
		const pts = JSON.parse(el.dataset.points || '[]');
		const cur = pts.find((p) => p.current);
		if (!cur) return;
		const map = makeMap(el);
		map.setView([cur.lat, cur.lng], 11);
		pts.filter((p) => p.lat && p.lng).forEach((p) => {
			const m = window.L.marker([p.lat, p.lng], { icon: pin(p.current ? p.title : p.priceShort, p.current), zIndexOffset: p.current ? 1000 : 0 }).addTo(map);
			if (!p.current) m.bindPopup(`<a class="s-mapcard" href="${esc(p.url)}">${p.image ? `<img src="${esc(p.image)}" alt="">` : ''}<span><b>${esc(p.title)}</b>${esc(p.priceLabel)}</span></a>`, { closeButton: false });
		});
		window.L.circle([cur.lat, cur.lng], { radius: 900, color: '#b08d57', weight: 1, fillOpacity: 0.08 }).addTo(map);
	}

	/* ---------- Gallery + lightbox ---------- */
	function gallery(root) {
		const dlg = $('[data-s-lightbox]', root);
		if (!dlg) return;
		const slides = $$('.s-lightbox__slide', dlg);
		const counter = $('[data-s-lb-count]', dlg);
		let i = 0;
		const show = (n) => {
			i = (n + slides.length) % slides.length;
			slides.forEach((s, k) => { s.hidden = k !== i; });
			counter.textContent = `${i + 1} / ${slides.length}`;
		};
		$$('[data-s-open]', root).forEach((b) => b.addEventListener('click', () => { show(+b.dataset.sOpen); dlg.showModal(); document.documentElement.classList.add('s-locked'); }));
		dlg.addEventListener('close', () => document.documentElement.classList.remove('s-locked'));
		dlg.addEventListener('click', (e) => {
			const act = e.target.closest('[data-s-lb]');
			if (act) { const a = act.dataset.sLb; a === 'close' ? dlg.close() : show(i + (a === 'next' ? 1 : -1)); }
			else if (e.target === dlg) dlg.close();
		});
		dlg.addEventListener('keydown', (e) => { if (e.key === 'ArrowRight') show(i + 1); if (e.key === 'ArrowLeft') show(i - 1); });
		let x0 = null;
		dlg.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
		dlg.addEventListener('touchend', (e) => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) show(i + (dx < 0 ? 1 : -1)); x0 = null; });
	}

	/* ---------- Mortgage calculator ---------- */
	function calc(root) {
		const f = $('form', root);
		const out = (k) => $(`[data-out="${k}"]`, root);
		const update = () => {
			const price = +f.price.value, downPct = +f.down.value, rate = +f.rate.value, years = +f.term.value;
			const loan = price * (1 - downPct / 100);
			const r = rate / 100 / 12, n = years * 12;
			const monthly = r ? (loan * r) / (1 - Math.pow(1 + r, -n)) : loan / n;
			const interest = monthly * n - loan;
			out('price').textContent = money(price, true);
			out('down').textContent = `${downPct}% · ${money(price * downPct / 100, true)}`;
			out('rate').textContent = rate.toFixed(2) + '%';
			out('monthly').textContent = money(monthly);
			out('loan').textContent = money(loan);
			out('interest').textContent = money(interest);
			const total = loan + interest || 1;
			$('[data-bar="principal"]', root).style.flexBasis = (loan / total) * 100 + '%';
			$('[data-bar="interest"]', root).style.flexBasis = (interest / total) * 100 + '%';
			$$('input[type=range]', f).forEach((r) => r.style.setProperty('--p', ((r.value - r.min) / (r.max - r.min)) * 100 + '%'));
		};
		f.addEventListener('input', update);
		update();
	}

	/* ---------- Viewing form ---------- */
	function viewing(form) {
		const status = $('[data-s-status]', form);
		const btn = $('button[type=submit]', form);
		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			const data = Object.fromEntries(new FormData(form));
			if (!data.name || data.name.trim().length < 2 || !/^\S+@\S+\.\S+$/.test(data.email || '')) {
				status.textContent = 'Please add your name and a valid email address.';
				status.className = 's-form__status is-error';
				(!data.name ? form.name : form.email).focus();
				return;
			}
			btn.disabled = true;
			form.classList.add('is-sending');
			status.textContent = 'Sending…';
			status.className = 's-form__status';
			try {
				const res = await fetch(D.api + 'viewing', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
				const json = await res.json();
				if (!res.ok) throw new Error(json.message || 'Something went wrong.');
				form.classList.add('is-sent');
				status.textContent = json.message;
				status.className = 's-form__status is-ok';
				form.reset();
			} catch (err) {
				status.textContent = err.message;
				status.className = 's-form__status is-error';
			} finally {
				btn.disabled = false;
				form.classList.remove('is-sending');
			}
		});
	}

	/* ---------- Counters ---------- */
	function counters() {
		const els = $$('[data-s-count-to]');
		if (!els.length) return;
		const run = (el) => {
			const to = +el.dataset.sCountTo, dec = +el.dataset.decimals || 0;
			if (reduced) { el.textContent = to.toFixed(dec); return; }
			const t0 = performance.now(), dur = 1800;
			const tick = (t) => {
				const p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 4);
				el.textContent = (to * e).toFixed(dec);
				if (p < 1) requestAnimationFrame(tick);
			};
			requestAnimationFrame(tick);
		};
		const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { run(e.target); io.unobserve(e.target); } }), { threshold: 0.6 });
		els.forEach((el) => { el.textContent = '0'; io.observe(el); });
	}

	/* ---------- Quotes ---------- */
	function quotes(root) {
		const items = $$('.s-quote', root), dots = $$('[data-s-quote]', root);
		let i = 0, timer;
		const go = (n) => {
			i = (n + items.length) % items.length;
			items.forEach((q, k) => { q.classList.toggle('is-active', k === i); q.setAttribute('aria-hidden', String(k !== i)); });
			dots.forEach((d, k) => d.classList.toggle('is-active', k === i));
			clearTimeout(timer);
			if (!reduced) timer = setTimeout(() => go(i + 1), 7000);
		};
		dots.forEach((d) => d.addEventListener('click', () => go(+d.dataset.sQuote)));
		root.addEventListener('mouseenter', () => clearTimeout(timer));
		root.addEventListener('mouseleave', () => go(i));
		go(0);
	}

	const init = () => {
		$$('[data-s-hero]').forEach(hero);
		$$('[data-s-featured]').forEach(featured);
		$$('[data-s-film]').forEach(film);
		$$('[data-s-explorer]').forEach(explorer);
		$$('[data-s-locmap]').forEach(locationMap);
		$$('[data-s-gallery]').forEach(gallery);
		$$('[data-s-calc]').forEach(calc);
		$$('[data-s-viewing]').forEach(viewing);
		$$('[data-s-quotes]').forEach(quotes);
		counters();
		window.ScrollTrigger && ScrollTrigger.refresh();
	};
	// The theme fires "solenne:ready" once GSAP/Lenis are set up; fall back to load for other themes.
	let started = false;
	const start = () => { if (!started) { started = true; init(); } };
	document.addEventListener('solenne:ready', start);
	window.addEventListener('load', () => setTimeout(start, 50));
})();
