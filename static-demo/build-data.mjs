// Snapshot of every residence plus which location and type it belongs to, so the Worker can
// filter, sort and page /wp-json/solenne/v1/residences the way the plugin does.
export default async function (base, getJSON) {
	const all = [];
	for (let page = 1; ; page++) {
		const r = await getJSON(`/wp-json/solenne/v1/residences?per_page=48&page=${page}`);
		all.push(...r.items);
		if (page >= r.pages) break;
	}
	const html = await fetch(base + '/residences/', { headers: { Cookie: 'playground_auto_login_already_happened=1' } }).then((r) => r.text());
	const opts = (name) => {
		const start = html.indexOf(`<select name="${name}">`);
		if (start < 0) return [];
		const sel = html.slice(start, html.indexOf('</select>', start));
		return [...sel.matchAll(/<option[^>]*value="([^"]+)"/g)].map((m) => m[1]);
	};
	const member = async (key, slug) => {
		const ids = [];
		for (let page = 1; ; page++) {
			const r = await getJSON(`/wp-json/solenne/v1/residences?per_page=48&page=${page}&${key}=${encodeURIComponent(slug)}`);
			ids.push(...r.items.map((i) => i.id));
			if (page >= r.pages || !r.pages) break;
		}
		return ids;
	};
	const tag = {};
	for (const key of ['location', 'type']) for (const slug of opts(key)) for (const id of await member(key, slug)) (tag[id] ||= {})[key] = slug;
	const newest = [];
	for (let page = 1; ; page++) {
		const r = await getJSON(`/wp-json/solenne/v1/residences?per_page=48&page=${page}&sort=newest`);
		newest.push(...r.items.map((i) => i.id));
		if (page >= r.pages) break;
	}
	return { residences: all.map((it, order) => ({ ...it, _order: order, _new: newest.indexOf(it.id), _location: tag[it.id]?.location || '', _type: tag[it.id]?.type || '' })) };
}
