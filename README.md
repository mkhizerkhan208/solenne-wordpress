# Solenne Estates — premium WordPress build

A luxury real-estate website built as a **custom WordPress block theme + companion plugin**, from scratch, with no page builder and no premium plugins. It was made as a showcase by [Axelink Systems](https://axelink-systems.axelinksystems.workers.dev). *Solenne Estates is a fictional brand.*

▶ **[Open the live site](https://solenne.axelinksystems.com/)**. It opens instantly: a static snapshot of the WordPress front end on Cloudflare, with the forms answered by a small Worker using the plugin's rules (`static-demo/`).

▶ **[Try it with wp-admin](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/mkhizerkhan208/solenne-wordpress/main/blueprint-live.json)**. It runs the full site, including wp-admin, in your browser through WordPress Playground. The first load takes about 1–2 minutes while WordPress boots and imports the demo content.

## What's inside

### Front end
- **Real-time 3D fly-through (Phase 2)**:
  - The villa was modelled procedurally in **Blender** (`blender/build_villa.py`) and exported to GLB.
  - It renders in Three.js with soft shadows, bloom and a custom sky shader.
  - Scrolling flies the camera from an aerial approach, over the pool and through the glass into the living room, while the light moves from golden hour to night and the interiors light up.
- **WebGL effects**:
  - Liquid, chromatic hover distortion on every residence photograph.
  - A noise-driven liquid dissolve between gallery photographs.
- **Shared-element page transitions**: a residence card's photo expands to full screen and settles into the residence page's lead photograph. It works in every browser at any server speed.
- **Typography choreography**:
  - Hero letters assemble from scattered, blurred positions.
  - Labels scramble into place.
  - The footer wordmark leans away from the cursor.
- **Velocity marquee, film grain**, and optional **sound design** (synthesised with WebAudio, off by default, toggle in the corner).
- **Cinematic hero**: a framed photograph opens to full-bleed as you scroll, with a masked line-by-line headline reveal.
- **Horizontal featured collection**: pinned and scroll-driven (GSAP ScrollTrigger), with inner-image parallax and a progress bar.
- **Live residence explorer**:
  - Filter by location, type, price, bedrooms and sort order, with no page reload (custom REST API).
  - Results are shareable as URLs.
  - Grid / map toggle (Leaflet + OpenStreetMap).
  - The first page is server-rendered, for SEO and no-JS visitors.
- **Residence pages**:
  - Editorial gallery with a keyboard and swipe lightbox.
  - Specifications and signature features.
  - Location map that shows the rest of the collection.
  - Mortgage calculator.
  - Private-viewing request form.
- **Motion system**:
  - Lenis smooth scroll synced to ScrollTrigger.
  - Session-once preloader.
  - Page-transition curtain.
  - Custom cursor with contextual labels, and magnetic buttons.
  - Parallax and reveal block styles.
  - All of it respects `prefers-reduced-motion`.
- **Responsive** from 360 px phones to 4K. Accessible focus states, skip link and ARIA labels.

### WordPress / back end (Solenne Core plugin)
- `Residence` custom post type with Location and Type taxonomies, typed post meta (exposed to REST), and a meta box with a drag-to-reorder media-library gallery picker.
- **Viewing requests inbox**:
  - Form submissions are stored as a private post type.
  - Each request has a status (New / Contacted / Viewing booked / Closed) and a menu badge with the unread count.
  - The advisor is notified by email.
  - Protected by a honeypot and rate limiting.
- **Dashboard widget**: active listings, portfolio value and the latest requests.
- **Admin list tables**: thumbnails, sortable price column, status pills and specs.
- **Settings → Solenne**: agency phone, email, address and hours, used across the site, plus a one-click demo-content importer.
- **10 custom dynamic Gutenberg blocks**, all editable in the Site Editor with a live server-rendered preview.
- **Structured data**: `RealEstateAgent` and `RealEstateListing` JSON-LD, for rich results.

### Theme (Solenne)
- Full Site Editing block theme: `theme.json` design tokens (colour, fluid type, spacing), templates, template parts and patterns.
- Every page is editable by the client in **Appearance → Editor**. Nothing is hard-coded in PHP templates.

### Performance
- Fonts, Leaflet and all theme images are served from the site itself; the two main fonts are preloaded.
- Images are WebP; WordPress builds responsive sizes for the media library. Three.js loads as a minified ES module.

## Run it locally (no PHP, MySQL or XAMPP needed)

```bash
npm install
npx wp-playground-cli server --port 9400 \
  --mount-dir ./plugin/solenne-core /wordpress/wp-content/plugins/solenne-core \
  --mount-dir ./theme/solenne /wordpress/wp-content/themes/solenne \
  --blueprint ./blueprint.json --login
```
Then open http://127.0.0.1:9400.

To rebuild the instant static preview (with the server running): `cd static-demo`, `node export.mjs http://127.0.0.1:9400 public`, `npx wrangler deploy`. Demo content is imported automatically.

## Install on a real WordPress site
1. Upload `dist/solenne-core.zip` (Plugins → Add New → Upload) and activate it.
2. Upload `dist/solenne-theme.zip` (Appearance → Themes → Add New → Upload) and activate it.
3. Go to **Settings → Solenne** and click **Import demo content**, or add your own residences.

## Credits
- Photography: [Unsplash](https://unsplash.com), Unsplash License.
- Fonts: Cormorant Garamond and Manrope (OFL), self-hosted in `theme/solenne/assets/fonts`.
- Libraries: GSAP 3 and Lenis from jsDelivr; Leaflet bundled in `plugin/solenne-core/assets/vendor/leaflet`. Map data © OpenStreetMap contributors.
- Built by **Muhammad Khizr Khan**, [Axelink Systems](https://axelink-systems.axelinksystems.workers.dev).
