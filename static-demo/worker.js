// Solenne fast preview: serves the static snapshot and answers the plugin's public API
// (/wp-json/solenne/v1/residences with filters, sort and paging; POST viewing) from a snapshot.
// Nothing is stored and no email is sent: it is a demo. The full WordPress build runs in Playground.
import data from './data.json';

const json = (body, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'content-type': 'application/json; charset=utf-8', 'cache-control': 'no-store' } });
const err = (code, message, status) => json({ code, message, data: { status } }, status);
const STATUSES = ['available', 'new-release', 'off-market', 'sold'];
const clean = ({ _order, _new, _location, _type, ...item }) => item;

function residences(q) {
	const int = (k) => Math.max(0, parseInt(q.get(k) || '0', 10) || 0);
	const location = (q.get('location') || '').toLowerCase();
	const type = (q.get('type') || '').toLowerCase();
	const status = (q.get('status') || '').toLowerCase();
	const min = int('min'), max = int('max'), beds = int('beds');
	let list = data.residences.filter((r) =>
		(!location || r._location === location) &&
		(!type || r._type === type) &&
		(!STATUSES.includes(status) || r.status === status) &&
		(!min || r.price >= min) && (!max || r.price <= max) && (!beds || r.beds >= beds));
	const sort = q.get('sort') || 'featured';
	const by = {
		'price-desc': (a, b) => b.price - a.price,
		'price-asc': (a, b) => a.price - b.price,
		'size-desc': (a, b) => b.sqft - a.sqft,
		newest: (a, b) => a._new - b._new,
		featured: (a, b) => a._order - b._order,
	}[sort] || ((a, b) => a._order - b._order);
	list = list.slice().sort(by);
	const per = Math.max(1, Math.min(48, parseInt(q.get('per_page') || '12', 10) || 12));
	const page = Math.max(1, parseInt(q.get('page') || '1', 10) || 1);
	return { items: list.slice((page - 1) * per, page * per).map(clean), total: list.length, pages: Math.ceil(list.length / per) };
}

function viewing(b) {
	if (b.company) return json({ ok: true });
	const name = String(b.name || '').trim();
	if (name.length < 2 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(b.email || ''))) return err('solenne_invalid', 'Please enter your name and a valid email address.', 400);
	return json({ ok: true, demo: true, message: `Thank you, ${name.split(' ')[0]}. A private client advisor will confirm your viewing within one business day.` }, 201);
}

export default {
	async fetch(req, env) {
		const url = new URL(req.url);
		const p = url.pathname.replace(/^\/wp-json\/solenne\/v1\//, '').replace(/\/$/, '');
		if (p === url.pathname.replace(/\/$/, '')) return env.ASSETS.fetch(req);
		if (req.method === 'GET' && p === 'residences') return json(residences(url.searchParams));
		if (req.method === 'POST' && p === 'viewing') {
			let b = {};
			try { b = await req.json(); } catch (e) { /* empty body */ }
			return viewing(b);
		}
		return err('rest_no_route', 'No route was found matching the URL and request method.', 404);
	},
};
