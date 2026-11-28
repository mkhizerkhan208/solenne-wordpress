/* Solenne FX layer — WebGL liquid hover + liquid slide transitions, letter choreography, scramble labels,
   cursor-reactive footer wordmark, velocity marquee, shared-element page transitions and optional sound.
   Every effect is progressive: no WebGL / reduced motion / touch → the site still works and looks finished. */
(() => {
	'use strict';
	const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

	/* =========================================================
	   1. WebGL: one renderer, used for hover distortion and slide transitions
	   ========================================================= */
	const GL = (() => {
		if (reduced) return null;
		const canvas = document.createElement('canvas');
		canvas.className = 's-fxgl';
		const gl = canvas.getContext('webgl', { premultipliedAlpha: false, alpha: true, antialias: false });
		if (!gl) return null;
		const vs = 'attribute vec2 p; varying vec2 vUv; void main(){ vUv = p * .5 + .5; gl_Position = vec4(p, 0., 1.); }';
		const noise = `
			vec3 mod289(vec3 x){return x-floor(x*(1./289.))*289.;} vec2 mod289(vec2 x){return x-floor(x*(1./289.))*289.;}
			vec3 permute(vec3 x){return mod289(((x*34.)+1.)*x);}
			float snoise(vec2 v){const vec4 C=vec4(.211324865405187,.366025403784439,-.577350269189626,.024390243902439);
			vec2 i=floor(v+dot(v,C.yy));vec2 x0=v-i+dot(i,C.xx);vec2 i1=(x0.x>x0.y)?vec2(1.,0.):vec2(0.,1.);
			vec4 x12=x0.xyxy+C.xxzz;x12.xy-=i1;i=mod289(i);vec3 p=permute(permute(i.y+vec3(0.,i1.y,1.))+i.x+vec3(0.,i1.x,1.));
			vec3 m=max(.5-vec3(dot(x0,x0),dot(x12.xy,x12.xy),dot(x12.zw,x12.zw)),0.);m=m*m;m=m*m;
			vec3 x=2.*fract(p*C.www)-1.;vec3 h=abs(x)-.5;vec3 ox=floor(x+.5);vec3 a0=x-ox;
			m*=1.79284291400159-.85373472095314*(a0*a0+h*h);vec3 g;g.x=a0.x*x0.x+h.x*x0.y;g.yz=a0.yz*x12.xz+h.yz*x12.yw;
			return 130.*dot(m,g);}`;
		// Shared "cover" UV so images keep object-fit: cover.
		const cover = 'vec2 coverUv(vec2 uv, vec2 plane, vec2 img){ float rs = plane.x/plane.y, ri = img.x/img.y; vec2 s = rs < ri ? vec2(rs/ri, 1.) : vec2(1., ri/rs); return (uv - .5) * s + .5; }';
		const hoverFs = `precision highp float; varying vec2 vUv; uniform sampler2D uTex; uniform vec2 uPlane, uImg, uMouse, uVel; uniform float uStr, uTime;
			${noise} ${cover}
			void main(){
				vec2 uv = vUv; uv.y = 1. - uv.y;
				vec2 m = uMouse; float d = distance(uv * vec2(uPlane.x/uPlane.y, 1.), m * vec2(uPlane.x/uPlane.y, 1.));
				float ripple = smoothstep(.45, 0., d) * uStr;
				float n = snoise(uv * 3.2 + uTime * .35);
				vec2 offs = (uVel * 1.2 + vec2(n) * .018) * ripple;
				offs += normalize(uv - m + 1e-4) * sin(d * 38. - uTime * 6.) * .006 * ripple;
				vec2 cuv = coverUv(uv, uPlane, uImg);
				float r = texture2D(uTex, cuv + offs * 1.25).r;
				float g = texture2D(uTex, cuv + offs).g;
				float b = texture2D(uTex, cuv + offs * .8).b;
				gl_FragColor = vec4(r, g, b, 1.);
			}`;
		const slideFs = `precision highp float; varying vec2 vUv; uniform sampler2D uA, uB; uniform vec2 uPlane, uImgA, uImgB; uniform float uP, uTime;
			${noise} ${cover}
			void main(){
				vec2 uv = vUv; uv.y = 1. - uv.y;
				float n = snoise(uv * 2.6 + uTime * .2) * .5 + .5;
				float edge = smoothstep(uP - .22, uP + .22, n * .9 + uv.x * .1 + .05);
				float wave = sin(uv.y * 14. + uTime * 4.) * .03 * (1. - abs(uP - .5) * 2.);
				vec4 a = texture2D(uA, coverUv(uv + vec2(wave * uP, 0.), uPlane, uImgA));
				vec4 b = texture2D(uB, coverUv(uv - vec2(wave * (1. - uP), 0.), uPlane, uImgB));
				gl_FragColor = mix(b, a, edge);
			}`;
		const compile = (type, src) => { const s = gl.createShader(type); gl.shaderSource(s, src); gl.compileShader(s); return s; };
		const program = (fs) => {
			const p = gl.createProgram();
			gl.attachShader(p, compile(gl.VERTEX_SHADER, vs));
			gl.attachShader(p, compile(gl.FRAGMENT_SHADER, fs));
			gl.linkProgram(p);
			if (!gl.getProgramParameter(p, gl.LINK_STATUS)) return null;
			return p;
		};
		const hover = program(hoverFs), slide = program(slideFs);
		if (!hover || !slide) return null;
		const buf = gl.createBuffer();
		gl.bindBuffer(gl.ARRAY_BUFFER, buf);
		gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
		const cache = new Map();
		const texture = (img) => {
			if (cache.has(img.currentSrc || img.src)) return cache.get(img.currentSrc || img.src);
			const t = gl.createTexture();
			gl.bindTexture(gl.TEXTURE_2D, t);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
			try { gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, img); } catch (e) { return null; }
			const entry = { t, w: img.naturalWidth, h: img.naturalHeight };
			cache.set(img.currentSrc || img.src, entry);
			return entry;
		};
		const use = (p, uniforms) => {
			gl.useProgram(p);
			const loc = gl.getAttribLocation(p, 'p');
			gl.bindBuffer(gl.ARRAY_BUFFER, buf);
			gl.enableVertexAttribArray(loc);
			gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
			Object.entries(uniforms).forEach(([k, v]) => {
				const u = gl.getUniformLocation(p, k);
				if (Array.isArray(v)) v.length === 2 ? gl.uniform2fv(u, v) : gl.uniform3fv(u, v); else gl.uniform1f(u, v);
			});
		};
		const bindTex = (p, name, unit, t) => { gl.activeTexture(gl.TEXTURE0 + unit); gl.bindTexture(gl.TEXTURE_2D, t); gl.uniform1i(gl.getUniformLocation(p, name), unit); };
		const size = (w, h) => {
			const dpr = Math.min(devicePixelRatio, 1.5);
			canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
			gl.viewport(0, 0, canvas.width, canvas.height);
		};
		const draw = () => gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
		return { canvas, gl, hover, slide, texture, use, bindTex, size, draw };
	})();

	/* ---------- 1a. Liquid hover on images ---------- */
	if (GL && fine) {
		const sel = '.s-card__media, .s-feat-card__media, .s-place, .s-related .wp-block-post-featured-image, .s-posts .wp-block-post-featured-image, .s-gallery__item';
		let active = null, img = null, tex = null, str = 0, target = 0, mouse = [0.5, 0.5], last = [0.5, 0.5], vel = [0, 0], raf = 0, t0 = performance.now();
		const host = GL.canvas;
		const loop = () => {
			raf = requestAnimationFrame(loop);
			str += (target - str) * 0.08;
			vel[0] += ((mouse[0] - last[0]) * 6 - vel[0]) * 0.12;
			vel[1] += ((mouse[1] - last[1]) * 6 - vel[1]) * 0.12;
			last = mouse.slice();
			if (!active || !tex) return;
			const r = active.getBoundingClientRect();
			Object.assign(host.style, { left: r.left + 'px', top: r.top + 'px', width: r.width + 'px', height: r.height + 'px' });
			if (host.width !== Math.round(r.width * Math.min(devicePixelRatio, 1.5))) GL.size(r.width, r.height);
			GL.use(GL.hover, { uPlane: [r.width, r.height], uImg: [tex.w, tex.h], uMouse: mouse, uVel: vel, uStr: str, uTime: (performance.now() - t0) / 1000 });
			GL.bindTex(GL.hover, 'uTex', 0, tex.t);
			GL.draw();
			if (target === 0 && str < 0.01) { host.classList.remove('is-on'); active = null; cancelAnimationFrame(raf); raf = 0; }
		};
		document.addEventListener('mouseover', (e) => {
			const el = e.target.closest(sel);
			if (!el || el === active) return;
			const im = el.querySelector('img');
			if (!im || !im.complete || !im.naturalWidth) return;
			const t = GL.texture(im);
			if (!t) return;
			active = el; img = im; tex = t; target = 1;
			if (host.parentNode !== document.body) document.body.appendChild(host);
			host.style.borderRadius = getComputedStyle(el).borderRadius;
			host.classList.add('is-on');
			if (!raf) raf = requestAnimationFrame(loop);
		});
		document.addEventListener('mousemove', (e) => {
			if (!active) return;
			const r = active.getBoundingClientRect();
			mouse = [clamp((e.clientX - r.left) / r.width, 0, 1), clamp((e.clientY - r.top) / r.height, 0, 1)];
			if (!active.contains(e.target)) target = 0;
		}, { passive: true });
		document.addEventListener('mouseout', (e) => { if (active && !active.contains(e.relatedTarget)) target = 0; });
		addEventListener('scroll', () => { if (active) target = 0; }, { passive: true });
	}

	/* ---------- 1b. Liquid transition between lightbox photographs ---------- */
	if (GL) {
		$$('[data-s-lightbox]').forEach((dlg) => {
			const stage = dlg.querySelector('.s-lightbox__stage');
			const slides = $$('.s-lightbox__slide', dlg);
			let busy = false, prev = slides.findIndex((s) => !s.hidden);
			const run = (from, to) => {
				const a = slides[from].querySelector('img'), b = slides[to].querySelector('img');
				if (!a || !b || !a.complete || !b.complete) return;
				const ta = GL.texture(a), tb = GL.texture(b);
				if (!ta || !tb) return;
				busy = true;
				const r = stage.getBoundingClientRect();
				stage.appendChild(GL.canvas);
				GL.canvas.classList.add('is-on', 'is-slide');
				Object.assign(GL.canvas.style, { left: '0', top: '0', width: '100%', height: '100%', position: 'absolute', borderRadius: '0' });
				GL.size(r.width, r.height);
				const t0 = performance.now(), dur = 1100;
				const step = (now) => {
					const p = clamp((now - t0) / dur, 0, 1), e = p < 0.5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2;
					GL.use(GL.slide, { uPlane: [r.width, r.height], uImgA: [ta.w, ta.h], uImgB: [tb.w, tb.h], uP: 1 - e, uTime: now / 1000 });
					GL.bindTex(GL.slide, 'uA', 0, ta.t);
					GL.bindTex(GL.slide, 'uB', 1, tb.t);
					GL.draw();
					if (p < 1) requestAnimationFrame(step);
					else { GL.canvas.classList.remove('is-on', 'is-slide'); GL.canvas.removeAttribute('style'); document.body.appendChild(GL.canvas); busy = false; }
				};
				requestAnimationFrame(step);
			};
			new MutationObserver(() => {
				const now = slides.findIndex((s) => !s.hidden);
				if (now !== prev && prev > -1 && dlg.open && !busy) run(prev, now);
				prev = now;
			}).observe(stage, { attributes: true, subtree: true, attributeFilter: ['hidden'] });
		});
	}

	/* =========================================================
	   2. Typography choreography
	   ========================================================= */
	// 2a. Hero headline: letters arrive from scattered, blurred positions.
	$$('.s-hero__title').forEach((h) => {
		if (reduced) return;
		h.classList.add('s-hero__title--chars');
		let k = 0;
		$$('.s-word > span', h).forEach((w) => {
			const text = w.textContent;
			w.textContent = '';
			[...text].forEach((ch) => {
				const s = document.createElement('span');
				s.className = 's-ch';
				s.textContent = ch;
				s.style.setProperty('--x', (Math.random() * 2 - 1) * 60 + 'px');
				s.style.setProperty('--y', (Math.random() * 2 - 1) * 80 + 'px');
				s.style.setProperty('--r', (Math.random() * 2 - 1) * 40 + 'deg');
				s.style.setProperty('--k', k++);
				w.appendChild(s);
			});
		});
	});

	// 2b. Scramble eyebrow labels as they enter.
	const glyphs = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789·/—';
	const scramble = (el) => {
		const final = el.textContent;
		if (!final.trim() || el.dataset.scrambled) return;
		el.dataset.scrambled = '1';
		const len = final.length;
		let frame = 0;
		const total = 26;
		const tick = () => {
			frame++;
			const solved = Math.floor((frame / total) * len);
			el.textContent = [...final].map((c, i) => (i < solved || c === ' ' ? c : glyphs[(Math.random() * glyphs.length) | 0])).join('');
			if (frame < total) requestAnimationFrame(tick); else el.textContent = final;
		};
		tick();
	};
	if (!reduced) {
		const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { scramble(e.target); io.unobserve(e.target); } }), { threshold: 0.6 });
		$$('.s-eyebrow, .is-style-eyebrow:not(.wp-block-post-terms)').forEach((el) => { if (!el.querySelector('*')) io.observe(el); });
	}

	// 2c. Footer wordmark: letters lean away from the cursor.
	$$('.s-footer__word').forEach((w) => {
		if (reduced || !fine) return;
		const text = w.textContent;
		w.textContent = '';
		const chars = [...text].map((c) => { const s = document.createElement('span'); s.textContent = c; w.appendChild(s); return s; });
		const foot = w.closest('.s-footer');
		let mx = -9999, my = -9999, raf = 0;
		const render = () => {
			raf = 0;
			chars.forEach((s) => {
				const r = s.getBoundingClientRect();
				const dx = r.left + r.width / 2 - mx, dy = r.top + r.height / 2 - my;
				const d = Math.hypot(dx, dy), f = clamp(1 - d / 420, 0, 1);
				s.style.transform = `translate(${(dx / (d || 1)) * f * 50}px, ${(dy / (d || 1)) * f * 30}px) rotate(${(dx / (d || 1)) * f * 10}deg)`;
				s.style.color = `rgba(244,239,231,${0.035 + f * 0.22})`;
			});
		};
		foot.addEventListener('mousemove', (e) => { mx = e.clientX; my = e.clientY; if (!raf) raf = requestAnimationFrame(render); });
		foot.addEventListener('mouseleave', () => { mx = my = -9999; if (!raf) raf = requestAnimationFrame(render); });
	});

	/* =========================================================
	   3. Velocity marquee + skew
	   ========================================================= */
	$$('[data-s-marquee]').forEach((m) => {
		const track = m.querySelector('.s-marquee__track');
		if (!track || reduced) return;
		track.innerHTML += track.innerHTML; // seamless loop
		let x = 0, v = 0, lastY = scrollY, w = track.scrollWidth / 2;
		addEventListener('resize', () => { w = track.scrollWidth / 2; });
		const loop = () => {
			const dy = scrollY - lastY; lastY = scrollY;
			v += (dy * 0.25 - v) * 0.1;
			x -= 0.6 + Math.abs(v) * 0.9;
			if (-x >= w) x += w;
			track.style.transform = `translate3d(${x}px,0,0) skewX(${clamp(-v * 0.6, -14, 14)}deg)`;
			requestAnimationFrame(loop);
		};
		loop();
	});

	/* =========================================================
	   5. Sound design (off by default, WebAudio synthesis — no audio files)
	   ========================================================= */
	const btn = document.createElement('button');
	btn.className = 's-sound';
	btn.type = 'button';
	btn.setAttribute('aria-pressed', 'false');
	btn.innerHTML = '<span class="s-sound__bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span><span class="s-sound__label">Sound off</span>';
	document.body.appendChild(btn);
	let ctx = null, on = false;
	try { on = localStorage.getItem('solenne-sound') === '1'; } catch (e) { /* ignore */ }
	const audio = () => { if (!ctx) ctx = new (window.AudioContext || window.webkitAudioContext)(); if (ctx.state === 'suspended') ctx.resume(); return ctx; };
	const blip = (freq = 880, dur = 0.09, vol = 0.035, type = 'sine') => {
		if (!on) return;
		const a = audio(), o = a.createOscillator(), g = a.createGain(), f = a.createBiquadFilter();
		o.type = type; o.frequency.setValueAtTime(freq, a.currentTime);
		o.frequency.exponentialRampToValueAtTime(freq * 0.6, a.currentTime + dur);
		f.type = 'lowpass'; f.frequency.value = 2400;
		g.gain.setValueAtTime(0, a.currentTime);
		g.gain.linearRampToValueAtTime(vol, a.currentTime + 0.008);
		g.gain.exponentialRampToValueAtTime(0.0001, a.currentTime + dur);
		o.connect(f).connect(g).connect(a.destination);
		o.start(); o.stop(a.currentTime + dur + 0.02);
	};
	const whoosh = () => {
		if (!on) return;
		const a = audio(), len = a.sampleRate * 0.6, b = a.createBuffer(1, len, a.sampleRate), d = b.getChannelData(0);
		for (let i = 0; i < len; i++) d[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / len, 2);
		const s = a.createBufferSource(), f = a.createBiquadFilter(), g = a.createGain();
		s.buffer = b; f.type = 'bandpass'; f.Q.value = 0.8;
		f.frequency.setValueAtTime(300, a.currentTime); f.frequency.exponentialRampToValueAtTime(2200, a.currentTime + 0.5);
		g.gain.value = 0.05;
		s.connect(f).connect(g).connect(a.destination); s.start();
	};
	const setSound = (v) => {
		on = v;
		btn.setAttribute('aria-pressed', String(on));
		btn.classList.toggle('is-on', on);
		btn.querySelector('.s-sound__label').textContent = on ? 'Sound on' : 'Sound off';
		try { localStorage.setItem('solenne-sound', on ? '1' : '0'); } catch (e) { /* ignore */ }
	};
	setSound(on);
	btn.addEventListener('click', () => { setSound(!on); if (on) blip(660, 0.18, 0.05); });
	document.addEventListener('mouseover', (e) => { if (e.target.closest('a, button, [data-cursor]') && !e.target.closest('.s-sound')) blip(1320, 0.05, 0.012); });
	document.addEventListener('click', (e) => {
		const a = e.target.closest('a[href]');
		if (a && new URL(a.href, location.href).origin === location.origin && !a.getAttribute('href').startsWith('#')) whoosh();
		else if (e.target.closest('button')) blip(520, 0.1, 0.03, 'triangle');
	});
})();
