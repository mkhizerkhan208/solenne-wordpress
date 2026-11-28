/* Solenne — real-time 3D fly-through of The Glasshouse (model built in Blender, exported as GLB).
   Scroll drives a spline camera path and the time of day (golden hour → blue hour → night). */
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/addons/postprocessing/UnrealBloomPass.js';
import { OutputPass } from 'three/addons/postprocessing/OutputPass.js';

const root = document.querySelector('[data-s-villa]');
if (root) init(root);

function init(root) {
	const canvas = root.querySelector('canvas');
	const loader = root.querySelector('[data-s-villa-loader]');
	const progressBar = root.querySelector('[data-s-villa-progress]');
	const rail = root.querySelector('[data-s-villa-bar]');
	const chapters = [...root.querySelectorAll('.s-villa__chapter')];
	const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const mobile = innerWidth < 760;

	let renderer;
	try {
		renderer = new THREE.WebGLRenderer({ canvas, antialias: !mobile, powerPreference: 'high-performance' });
	} catch (e) {
		root.classList.add('is-fallback');
		return;
	}
	renderer.setPixelRatio(Math.min(devicePixelRatio, mobile ? 1.25 : 1.5));
	renderer.outputColorSpace = THREE.SRGBColorSpace;
	renderer.toneMapping = THREE.ACESFilmicToneMapping;
	renderer.toneMappingExposure = 1.05;
	renderer.shadowMap.enabled = !mobile;
	renderer.shadowMap.type = THREE.PCFSoftShadowMap;

	const scene = new THREE.Scene();
	const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 900);

	// Reflections from a neutral studio environment.
	const pmrem = new THREE.PMREMGenerator(renderer);
	scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
	scene.environmentIntensity = 0.55;

	/* ---------- Sky dome with a time-of-day gradient + sun glow ---------- */
	const skyUniforms = {
		uTop: { value: new THREE.Color() }, uMid: { value: new THREE.Color() }, uHorizon: { value: new THREE.Color() },
		uSunDir: { value: new THREE.Vector3() }, uSunColor: { value: new THREE.Color() }, uSunSize: { value: 0.0 }, uStars: { value: 0 },
	};
	const sky = new THREE.Mesh(
		new THREE.SphereGeometry(600, 48, 24),
		new THREE.ShaderMaterial({
			side: THREE.BackSide, depthWrite: false, uniforms: skyUniforms,
			vertexShader: 'varying vec3 vDir; void main(){ vDir = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.0); }',
			fragmentShader: `
				uniform vec3 uTop, uMid, uHorizon, uSunColor, uSunDir; uniform float uSunSize, uStars; varying vec3 vDir;
				float hash(vec3 p){ return fract(sin(dot(p, vec3(12.9898,78.233,45.164)))*43758.5453); }
				void main(){
					float h = clamp(vDir.y, -0.2, 1.0);
					vec3 c = mix(uHorizon, uMid, smoothstep(0.0, 0.22, h));
					c = mix(c, uTop, smoothstep(0.18, 0.75, h));
					float s = max(dot(normalize(vDir), normalize(uSunDir)), 0.0);
					c += uSunColor * (pow(s, 64.0) * 1.4 + pow(s, 6.0) * 0.35) * uSunSize;
					vec3 g = floor(vDir * 420.0);
					float star = step(0.9965, hash(g)) * smoothstep(0.15, 0.6, h) * uStars;
					c += vec3(star);
					gl_FragColor = vec4(c, 1.0);
				}`,
		})
	);
	scene.add(sky);
	scene.fog = new THREE.Fog(0xffffff, 70, 380);

	/* ---------- Post-processing: soft bloom on lights, fire and the sun ---------- */
	const composer = new EffectComposer(renderer);
	composer.addPass(new RenderPass(scene, camera));
	const bloom = new UnrealBloomPass(new THREE.Vector2(512, 512), 0.55, 0.65, 0.82);
	if (!mobile) composer.addPass(bloom);
	composer.addPass(new OutputPass());

	/* ---------- Lights ---------- */
	const hemi = new THREE.HemisphereLight(0xffffff, 0x1a1712, 0.4);
	scene.add(hemi);
	const sun = new THREE.DirectionalLight(0xffffff, 3.6);
	sun.castShadow = !mobile;
	sun.shadow.mapSize.set(2048, 2048);
	Object.assign(sun.shadow.camera, { left: -45, right: 45, top: 45, bottom: -45, near: 1, far: 220 });
	sun.shadow.bias = -0.0004;
	sun.shadow.normalBias = 0.03;
	scene.add(sun, sun.target);
	const interior = [
		new THREE.PointLight(0xffb46b, 0, 16, 1.6), // living
		new THREE.PointLight(0xffb46b, 0, 14, 1.6), // kitchen
		new THREE.PointLight(0xff7a2e, 0, 8, 1.8),  // fireplace
		new THREE.PointLight(0xffc07a, 0, 18, 1.6), // upstairs
		new THREE.PointLight(0x4fd2ff, 0, 14, 1.8), // pool glow
	];
	const B = (x, y, z) => new THREE.Vector3(x, z, -y); // Blender (Z up) → three (Y up)
	[B(-3.5, 1.5, 3.1), B(6, 2.5, 3.0), B(-6.5, 4.3, 1.9), B(5, 1.5, 6.6), B(1, -9.25, 0.8)].forEach((p, i) => { interior[i].position.copy(p); scene.add(interior[i]); });

	/* ---------- Model ---------- */
	const emissive = [];
	let water = null;
	new GLTFLoader().load(
		root.dataset.sVilla,
		(gltf) => {
			gltf.scene.traverse((o) => {
				if (!o.isMesh) return;
				o.castShadow = o.receiveShadow = true;
				const m = o.material;
				const name = (m && m.name) || '';
				if (name === 'Glass') {
					o.material = new THREE.MeshPhysicalMaterial({ color: 0xcfe3e6, roughness: 0.04, metalness: 0.0, transparent: true, opacity: 0.16, envMapIntensity: 1.6, clearcoat: 1, side: THREE.DoubleSide, depthWrite: false });
					o.castShadow = false;
				} else if (name === 'Water') {
					water = o.material = new THREE.MeshPhysicalMaterial({ color: 0x0b6f80, roughness: 0.06, metalness: 0.1, emissive: 0x0aa4c4, emissiveIntensity: 0.25, clearcoat: 1, clearcoatRoughness: 0.05, envMapIntensity: 1.4 });
					o.castShadow = false;
				} else if (name === 'WarmLight' || name === 'Fire') {
					m.emissiveIntensity = 0;
					emissive.push({ m, max: name === 'Fire' ? 5 : 2.4 });
					o.castShadow = false;
				} else if (name === 'Hills') {
					o.castShadow = false;
					m.fog = true;
				}
				if (m && m.map) m.map.anisotropy = 8;
			});
			scene.add(gltf.scene);
			loader.classList.add('is-done');
			root.classList.add('is-ready');
		},
		(e) => { if (e.total) progressBar.style.transform = `scaleX(${e.loaded / e.total})`; },
		() => { root.classList.add('is-fallback'); }
	);

	/* ---------- Camera path (Blender coordinates for readability) ---------- */
	// One continuous, gently curving glide (centripetal spline = no overshoot). The look-target always stays
	// several metres ahead of the camera, so the view never whips round, even indoors.
	const pos = new THREE.CatmullRomCurve3([
		B(44, -56, 30), B(30, -40, 16), B(17, -27, 7), B(7, -18.5, 3), B(1, -12, 2.2), B(-1.5, -6.5, 2.0), B(-1.6, -2.6, 2.1), B(0.4, -1.4, 2.35),
	], false, 'centripetal');
	const look = new THREE.CatmullRomCurve3([
		B(0, 0, 2.5), B(-0.5, 0, 2.4), B(-1.5, 0.5, 2.2), B(-2.5, 1.5, 2.0), B(-3.5, 3, 1.7), B(-4.5, 4, 1.55), B(-5.5, 4.6, 1.45), B(-6.5, 5, 1.35),
	], false, 'centripetal');

	/* ---------- Time of day palette ---------- */
	const keys = [
		{ t: 0.0, top: '#4a6a96', mid: '#b9a3a0', hor: '#f0c9a0', sun: '#ffc98a', sunI: 4.2, sunEl: 9, hemi: 0.45, exp: 1.0, fog: '#d9b89a', glow: 1.0, stars: 0, lights: 0.12, env: 0.45, bloom: 0.35 },
		{ t: 0.42, top: '#2b3f6b', mid: '#86708a', hor: '#e2a483', sun: '#ff9f6b', sunI: 2.4, sunEl: 3.5, hemi: 0.32, exp: 0.95, fog: '#a98a86', glow: 0.9, stars: 0.05, lights: 0.45, env: 0.32, bloom: 0.5 },
		{ t: 0.7, top: '#0f1a36', mid: '#2c3557', hor: '#5e5168', sun: '#ff8a5a', sunI: 0.5, sunEl: -2, hemi: 0.18, exp: 0.92, fog: '#2f3349', glow: 0.35, stars: 0.6, lights: 0.85, env: 0.16, bloom: 0.75 },
		{ t: 1.0, top: '#060a16', mid: '#11172a', hor: '#232840', sun: '#ff8a5a', sunI: 0.1, sunEl: -6, hemi: 0.12, exp: 0.9, fog: '#181c2c', glow: 0.1, stars: 1, lights: 1.0, env: 0.1, bloom: 0.9 },
	];
	const cA = new THREE.Color(), cB = new THREE.Color();
	const mixHex = (a, b, f, out) => out.copy(cA.set(a)).lerp(cB.set(b), f);
	const lerp = (a, b, f) => a + (b - a) * f;
	function applyTime(t) {
		let i = 0;
		while (i < keys.length - 2 && t > keys[i + 1].t) i++;
		const a = keys[i], b = keys[i + 1], f = THREE.MathUtils.smoothstep(t, a.t, b.t);
		mixHex(a.top, b.top, f, skyUniforms.uTop.value);
		mixHex(a.mid, b.mid, f, skyUniforms.uMid.value);
		mixHex(a.hor, b.hor, f, skyUniforms.uHorizon.value);
		mixHex(a.sun, b.sun, f, skyUniforms.uSunColor.value);
		mixHex(a.fog, b.fog, f, scene.fog.color);
		skyUniforms.uSunSize.value = lerp(a.glow, b.glow, f);
		skyUniforms.uStars.value = lerp(a.stars, b.stars, f);
		const el = THREE.MathUtils.degToRad(lerp(a.sunEl, b.sunEl, f));
		const az = THREE.MathUtils.degToRad(-28);
		const dir = new THREE.Vector3(Math.cos(el) * Math.sin(az), Math.sin(el), -Math.cos(el) * Math.cos(az));
		skyUniforms.uSunDir.value.copy(dir);
		sun.position.copy(dir).multiplyScalar(120);
		sun.color.copy(skyUniforms.uSunColor.value);
		sun.intensity = Math.max(0, lerp(a.sunI, b.sunI, f));
		hemi.intensity = lerp(a.hemi, b.hemi, f);
		hemi.color.copy(skyUniforms.uMid.value).lerp(new THREE.Color('#ffffff'), 0.4);
		renderer.toneMappingExposure = lerp(a.exp, b.exp, f);
		scene.environmentIntensity = lerp(a.env, b.env, f);
		bloom.strength = lerp(a.bloom, b.bloom, f);
		const L = lerp(a.lights, b.lights, f);
		emissive.forEach((e) => { e.m.emissiveIntensity = e.max * L; });
		interior[0].intensity = 9 * L; interior[1].intensity = 8 * L; interior[2].intensity = 10 * L; interior[3].intensity = 10 * L; interior[4].intensity = 7 * L;
		if (water) water.emissiveIntensity = 0.1 + 0.45 * L;
	}

	/* ---------- Scroll + pointer ---------- */
	let target = 0, current = 0, mx = 0, my = 0, smx = 0, smy = 0, visible = false, last = performance.now();
	const readScroll = () => {
		const r = root.getBoundingClientRect();
		target = THREE.MathUtils.clamp(-r.top / (r.height - innerHeight), 0, 1);
	};
	addEventListener('scroll', readScroll, { passive: true });
	if (window.solenneLenis) window.solenneLenis.on('scroll', readScroll);
	addEventListener('pointermove', (e) => { mx = e.clientX / innerWidth - 0.5; my = e.clientY / innerHeight - 0.5; }, { passive: true });
	new IntersectionObserver(([e]) => { visible = e.isIntersecting; }, { rootMargin: '200px' }).observe(root);

	const resize = () => {
		const w = canvas.clientWidth, h = canvas.clientHeight;
		renderer.setSize(w, h, false);
		composer.setSize(w, h);
		bloom.resolution.set(w / 2, h / 2);
		camera.aspect = w / h;
		camera.fov = w / h < 1 ? 58 : 42;
		camera.updateProjectionMatrix();
	};
	addEventListener('resize', resize);
	resize();
	readScroll();
	current = target;

	const tmpL = new THREE.Vector3(), right = new THREE.Vector3(), up = new THREE.Vector3(0, 1, 0);
	const lookM = new THREE.Matrix4(), targetQ = new THREE.Quaternion();
	const ease = (t) => t * t * (3 - 2 * t); // gentle in/out, no sudden acceleration
	const damp = (k, dt) => 1 - Math.exp(-k * dt); // frame-rate independent smoothing

	// Adaptive quality: if frames run slow (integrated GPUs), step down resolution → bloom → shadows.
	let frameAvg = 16, frames = 0, tier = 0;
	const degrade = () => {
		tier++;
		if (tier === 1) { renderer.setPixelRatio(1); resize(); }
		else if (tier === 2) { composer.passes.forEach((pass) => { if (pass === bloom) pass.enabled = false; }); }
		else if (tier === 3) { renderer.shadowMap.enabled = false; scene.traverse((o) => { if (o.material) o.material.needsUpdate = true; }); }
	};
	let placed = false;

	function frame(now) {
		requestAnimationFrame(frame);
		const raw = now - last;
		const dt = Math.min(0.05, raw / 1000);
		last = now;
		if (!visible) return;
		if (raw < 200) { frameAvg += (raw - frameAvg) * 0.05; if (++frames > 90 && frameAvg > 26 && tier < 3) { degrade(); frames = 0; } }

		current += (target - current) * (reduced ? 1 : damp(5, dt));
		smx += (mx - smx) * damp(2.5, dt);
		smy += (my - smy) * damp(2.5, dt);
		const p = ease(current);
		pos.getPointAt(p, camera.position);
		look.getPointAt(p, tmpL);
		// Very small pointer parallax outdoors only; none once inside, so walls and furniture stay rock-steady.
		const amp = reduced ? 0 : THREE.MathUtils.lerp(0.8, 0, THREE.MathUtils.smoothstep(p, 0.4, 0.75));
		right.subVectors(tmpL, camera.position).cross(up).normalize();
		camera.position.addScaledVector(right, smx * amp);
		camera.position.y -= smy * amp * 0.35;
		// Turn smoothly toward the look target instead of snapping to it.
		lookM.lookAt(camera.position, tmpL, up);
		targetQ.setFromRotationMatrix(lookM);
		if (!placed || reduced) { camera.quaternion.copy(targetQ); placed = true; }
		else camera.quaternion.slerp(targetQ, damp(6, dt));
		applyTime(current);
		if (water && !reduced) water.clearcoatRoughness = 0.05 + Math.sin(now * 0.002) * 0.03;

		rail && (rail.style.transform = `scaleY(${current})`);
		const idx = Math.min(chapters.length - 1, Math.floor(current * chapters.length * 0.999));
		chapters.forEach((c, i) => c.classList.toggle('is-active', i === idx));
		root.style.setProperty('--villa-p', current.toFixed(3));
		composer.render();
	}
	requestAnimationFrame(frame);
}
