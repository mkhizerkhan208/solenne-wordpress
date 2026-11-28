/* Solenne — smooth scroll, preloader, page transitions, cursor, reveals and parallax. */
(() => {
	'use strict';
	const html = document.documentElement;
	html.classList.add('js');
	const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const hasGsap = !!(window.gsap && window.ScrollTrigger);
	if (hasGsap) gsap.registerPlugin(ScrollTrigger);

	/* ---------- Smooth scroll (Lenis) synced to ScrollTrigger ---------- */
	let lenis = null;
	if (!reduced && window.Lenis) {
		lenis = new Lenis({ lerp: 0.085, smoothWheel: true, wheelMultiplier: 0.95 });
		if (hasGsap) {
			lenis.on('scroll', ScrollTrigger.update);
			gsap.ticker.add((t) => lenis.raf(t * 1000));
			gsap.ticker.lagSmoothing(0);
		} else {
			const raf = (t) => { lenis.raf(t); requestAnimationFrame(raf); };
			requestAnimationFrame(raf);
		}
		window.solenneLenis = lenis;
		// Anchor links scroll smoothly too.
		document.addEventListener('click', (e) => {
			const a = e.target.closest('a[href^="#"]');
			if (!a || a.getAttribute('href').length < 2) return;
			const target = document.querySelector(a.getAttribute('href'));
			if (target) { e.preventDefault(); lenis.scrollTo(target, { offset: -90, duration: 1.4 }); }
		});
	}

	/* ---------- Preloader (first visit of the session only) ---------- */
	const pre = document.querySelector('.s-preloader');
	const counter = document.querySelector('[data-s-count-load]');
	let seen = false;
	try { seen = sessionStorage.getItem('solenne-seen') === '1'; } catch (e) { /* private mode */ }
	const finishLoad = () => {
		html.classList.add('is-loaded');
		try { sessionStorage.setItem('solenne-seen', '1'); } catch (e) { /* ignore */ }
		setTimeout(() => { if (pre) pre.style.display = 'none'; }, 1200);
	};
	if (!pre || seen || reduced) {
		html.classList.add('s-seen', 'is-loaded');
	} else {
		lenis && lenis.stop();
		let n = 0;
		const tick = () => {
			n = Math.min(100, n + Math.max(1, Math.round((100 - n) / 9)));
			counter && (counter.textContent = n);
			if (n < 100) setTimeout(tick, 28);
			else setTimeout(() => { finishLoad(); lenis && lenis.start(); }, 250);
		};
		tick();
	}

	/* ---------- Page transitions (curtain) ---------- */
	if (!reduced) {
		document.addEventListener('click', (e) => {
			const a = e.target.closest('a');
			if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.hasAttribute('download')) return;
			const url = new URL(a.href, location.href);
			if (url.origin !== location.origin || url.pathname.startsWith('/wp-admin') || url.pathname.startsWith('/wp-login') || (url.pathname === location.pathname && url.hash)) return;
			if (url.href === location.href) return;
			e.preventDefault();
			// Shared-element transition: a residence photo expands to fill the screen, then the next page
			// picks it up and settles it into its lead photograph (works in every browser, at any server speed).
			const img = url.pathname.startsWith('/residence/') && a.querySelector('.s-card__media img, .s-feat-card__media img, .wp-block-post-featured-image img');
			if (img && img.complete) {
				const r = img.getBoundingClientRect();
				const src = img.currentSrc || img.src;
				const fly = document.createElement('div');
				fly.className = 's-fly';
				fly.style.cssText = `left:${r.left}px;top:${r.top}px;width:${r.width}px;height:${r.height}px;background-image:url("${src}")`;
				document.body.appendChild(fly);
				try { sessionStorage.setItem('s-expand', src); } catch (err) { /* ignore */ }
				html.classList.add('is-expanding');
				requestAnimationFrame(() => requestAnimationFrame(() => {
					fly.style.cssText += ';left:0;top:0;width:100vw;height:100vh;border-radius:0';
				}));
				setTimeout(() => { location.href = url.href; }, 900);
				return;
			}
			html.classList.add('is-leaving');
			setTimeout(() => { location.href = url.href; }, 650);
		});
		addEventListener('pageshow', (e) => { if (e.persisted) { html.classList.remove('is-leaving', 'is-expanding'); document.querySelectorAll('.s-fly').forEach((f) => f.remove()); } });
	}

	/* ---------- Arrival: settle the expanded photo into this page's lead photograph ---------- */
	if (html.classList.contains('s-arriving')) {
		const src = html.dataset.arrive;
		const land = () => {
			const fly = document.createElement('div');
			fly.className = 's-fly';
			fly.style.cssText = `left:0;top:0;width:100vw;height:100vh;border-radius:0;background-image:url("${src}");transition:none`;
			document.body.appendChild(fly);
			html.classList.remove('s-arriving');
			const lead = document.querySelector('.s-gallery__item img');
			requestAnimationFrame(() => requestAnimationFrame(() => {
				fly.style.transition = '';
				if (lead) {
					const r = lead.getBoundingClientRect();
					fly.style.cssText += `;left:${r.left}px;top:${r.top}px;width:${r.width}px;height:${r.height}px;border-radius:0`;
					setTimeout(() => { fly.classList.add('is-gone'); setTimeout(() => fly.remove(), 600); }, 950);
				} else {
					fly.classList.add('is-gone');
					setTimeout(() => fly.remove(), 700);
				}
			}));
		};
		document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', land) : land();
	}

	/* ---------- Header: solid after scrolling, hides on the way down ---------- */
	const head = document.querySelector('.s-header-wrap');
	if (head) {
		let last = 0;
		const hero = document.querySelector('[data-s-hero]');
		const onScroll = (y) => {
			const threshold = hero ? Math.max(60, hero.offsetHeight - innerHeight - 40) : 30;
			head.classList.toggle('is-solid', y > threshold || !document.body.classList.contains('s-has-hero'));
			head.classList.toggle('is-hidden', y > 300 && y > last && !document.querySelector('.wp-block-navigation__responsive-container.is-menu-open'));
			last = y;
		};
		lenis ? lenis.on('scroll', ({ scroll }) => onScroll(scroll)) : addEventListener('scroll', () => onScroll(scrollY), { passive: true });
		onScroll(scrollY);
	}

	/* ---------- Split headings into masked lines ---------- */
	const splitLines = (el) => {
		if (el.dataset.split) return;
		el.dataset.split = '1';
		const nodes = [...el.childNodes];
		const words = [];
		el.textContent = '';
		nodes.forEach((node) => {
			if (node.nodeName === 'BR') { words.push({ br: true }); return; }
			const isEm = node.nodeName === 'EM';
			(node.textContent || '').split(/(\s+)/).forEach((w) => { if (w.trim()) words.push({ w, em: isEm }); });
		});
		const spans = words.map((t) => {
			if (t.br) return document.createElement('br');
			const s = document.createElement(t.em ? 'em' : 'span');
			s.textContent = t.w + ' ';
			s.className = 's-w';
			el.appendChild(s);
			return s;
		});
		// Group by rendered line.
		let lines = [], top = null, line = [];
		spans.forEach((s) => {
			if (s.nodeName === 'BR') { lines.push(line); line = []; top = null; return; }
			if (top !== null && Math.abs(s.offsetTop - top) > 4) { lines.push(line); line = []; }
			top = s.offsetTop; line.push(s);
		});
		lines.push(line);
		el.textContent = '';
		lines.filter((l) => l.length).forEach((l, i) => {
			const outer = document.createElement('span');
			outer.className = 's-line';
			outer.style.setProperty('--l', i);
			const inner = document.createElement('span');
			l.forEach((s) => inner.appendChild(s));
			outer.appendChild(inner);
			el.appendChild(outer);
		});
	};

	const reveal = () => {
		const targets = $$('.is-style-reveal, [data-s-reveal]');
		if (reduced) { targets.forEach((t) => t.classList.add('is-in')); return; }
		$$('.is-style-reveal').forEach(splitLines);
		const io = new IntersectionObserver((es) => es.forEach((e) => {
			if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
		}), { rootMargin: '0px 0px -12% 0px' });
		// Stagger siblings that enter together.
		$$('[data-s-reveal]').forEach((el) => {
			const sibs = [...el.parentElement.children].filter((c) => c.hasAttribute('data-s-reveal'));
			el.style.setProperty('--d', (sibs.indexOf(el) % 6) * 0.08 + 's');
		});
		targets.forEach((t) => io.observe(t));
	};

	/* ---------- Parallax images ---------- */
	const parallax = () => {
		if (reduced || !hasGsap) return;
		$$('.is-style-parallax img').forEach((img) => {
			gsap.fromTo(img, { yPercent: -7 }, { yPercent: 7, ease: 'none', scrollTrigger: { trigger: img.closest('figure') || img, start: 'top bottom', end: 'bottom top', scrub: true } });
		});
		$$('.s-closing .wp-block-cover__image-background').forEach((img) => {
			gsap.fromTo(img, { yPercent: -8, scale: 1.18 }, { yPercent: 8, scale: 1.05, ease: 'none', scrollTrigger: { trigger: img.closest('.s-closing'), start: 'top bottom', end: 'bottom top', scrub: true } });
		});
		$$('.s-place').forEach((card, i) => {
			gsap.from(card, { y: 80 + (i % 2) * 60, opacity: 0, duration: 1.4, ease: 'expo.out', scrollTrigger: { trigger: card, start: 'top 92%' } });
		});
	};

	/* ---------- Cursor + magnetic buttons ---------- */
	const cursor = document.querySelector('.s-cursor');
	if (cursor && fine && !reduced) {
		const label = cursor.querySelector('.s-cursor__label');
		let x = innerWidth / 2, y = innerHeight / 2, cx = x, cy = y;
		addEventListener('mousemove', (e) => { x = e.clientX; y = e.clientY; cursor.classList.add('is-visible'); }, { passive: true });
		document.addEventListener('mouseleave', () => cursor.classList.remove('is-visible'));
		const loop = () => { cx += (x - cx) * 0.2; cy += (y - cy) * 0.2; cursor.style.transform = `translate3d(${cx}px, ${cy}px, 0)`; requestAnimationFrame(loop); };
		loop();
		document.addEventListener('mouseover', (e) => {
			const t = e.target.closest('[data-cursor]');
			cursor.classList.toggle('is-label', !!t);
			label.textContent = t ? t.dataset.cursor : '';
		});
		$$('[data-magnetic], .wp-block-button__link').forEach((b) => {
			b.addEventListener('mousemove', (e) => {
				const r = b.getBoundingClientRect();
				b.style.transform = `translate(${(e.clientX - r.left - r.width / 2) * 0.18}px, ${(e.clientY - r.top - r.height / 2) * 0.3}px)`;
			});
			b.addEventListener('mouseleave', () => { b.style.transform = ''; });
			b.style.transition = 'transform .5s cubic-bezier(.2,.7,.1,1), background .5s, color .5s, border-color .5s';
		});
	}

	const ready = () => {
		reveal();
		parallax();
		document.dispatchEvent(new CustomEvent('solenne:ready'));
		if (hasGsap) setTimeout(() => ScrollTrigger.refresh(), 300);
	};
	if (document.fonts && document.fonts.ready) document.fonts.ready.then(ready); else addEventListener('load', ready);
	addEventListener('load', () => hasGsap && ScrollTrigger.refresh());
})();
