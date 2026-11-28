<?php
/**
 * Demo content importer (used by the Playground blueprint and Settings → Solenne).
 * Everything is fictional. Photographs are from Unsplash (Unsplash License) and ship with the theme.
 */

defined( 'ABSPATH' ) || exit;

/** Import a theme image into the media library once; returns the attachment ID. */
function solenne_seed_image( string $file, string $alt ): int {
	$map = (array) get_option( 'solenne_demo_media', array() );
	if ( isset( $map[ $file ] ) && get_post( $map[ $file ] ) ) {
		return (int) $map[ $file ];
	}
	$path = get_theme_file_path( 'assets/img/' . $file );
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$upload = wp_upload_bits( 'solenne-' . $file, null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => $alt,
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	$map[ $file ] = $id;
	update_option( 'solenne_demo_media', $map, false );
	return (int) $id;
}

function solenne_seed_term( string $name, string $tax ): int {
	$t = term_exists( $name, $tax );
	if ( ! $t ) {
		$t = wp_insert_term( $name, $tax );
	}
	return is_wp_error( $t ) ? 0 : (int) ( is_array( $t ) ? $t['term_id'] : $t );
}

function solenne_seed_post( array $args ): int {
	$existing = get_page_by_path( $args['post_name'], OBJECT, $args['post_type'] );
	if ( $existing ) {
		return (int) $existing->ID;
	}
	$args['post_status'] = 'publish';
	$id                  = wp_insert_post( $args );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_solenne_demo', 1 );
	}
	return is_wp_error( $id ) ? 0 : (int) $id;
}

function solenne_seed_demo(): void {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 600 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	$alts = array(
		'u01.jpg' => 'Contemporary villa with terraces above a turquoise pool',
		'u02.jpg' => 'White modern residence reflected in a long pool',
		'u03.jpg' => 'Bright white villa with pool and outdoor lounge',
		'u04.jpg' => 'Architectural villa with glass balconies above a pool',
		'u05.jpg' => 'White villa entrance framed by planting',
		'u06.jpg' => 'Lit traditional estate at dusk across a lawn',
		'u07.jpg' => 'Glass house glowing at dusk among trees',
		'u08.jpg' => 'Long modern pavilion with pool and lawn',
		'u09.jpg' => 'Hillside residence silhouetted against a violet sky',
		'u10.jpg' => 'Mid-century pavilion opening onto a pool',
		'u11.jpg' => 'Warm living room with long window and lounge chairs',
		'u12.jpg' => 'Classic white drawing room with coffered ceiling',
		'u13.jpg' => 'Sunlit family room with sea views',
		'u14.jpg' => 'Double-height living room with linear fireplace',
		'u15.jpg' => 'Open kitchen with island and pendant lights',
		'u16.jpg' => 'Dark timber bar with sculptural light',
		'u17.jpg' => 'Calm bedroom with garden views',
		'u18.jpg' => 'Principal suite with upholstered bed',
		'u19.jpg' => 'Infinity pool above the ocean',
		'u20.jpg' => 'Penthouse lounge above the city at dusk',
		'u21.jpg' => 'Marble bathroom with walk-in shower',
		'u22.jpg' => 'Stone bathroom with freestanding tub',
	);
	$img = array();
	foreach ( $alts as $file => $alt ) {
		$img[ $file ] = solenne_seed_image( $file, $alt );
	}

	$residences = array(
		array( 'The Glasshouse', 'Bel Air', 'Architectural', 38000000, 'new-release', 7, 11, 14200, 2.6, 2023, 'Studio Arden', 'A glass pavilion suspended in old oaks', 34.0866, -118.4520, 'u07.jpg', array( 'u14.jpg', 'u16.jpg', 'u20.jpg', 'u22.jpg', 'u13.jpg', 'u17.jpg' ),
			array( 'Floor-to-ceiling glass on three elevations', 'Sixty-foot pool beneath heritage oaks', 'Wine gallery for 1,400 bottles', 'Wellness level with spa, gym and cold plunge', 'Twelve-car gallery garage' ) ),
		array( 'Casa Lumière', 'Malibu', 'Contemporary villa', 24500000, 'available', 6, 8, 9800, 2.1, 2021, 'Marlow & Keane', 'Terraced villa above Point Dume', 34.0259, -118.7798, 'u01.jpg', array( 'u11.jpg', 'u15.jpg', 'u17.jpg', 'u21.jpg', 'u19.jpg' ),
			array( 'Ocean views from every principal room', 'Infinity-edge pool and sunset terrace', 'Private path to the beach', 'Guest house with kitchenette', 'Solar array with battery storage' ) ),
		array( 'Hillcrest Pavilion', 'Beverly Hills', 'Estate', 29500000, 'off-market', 8, 12, 16400, 3.0, 2020, 'Ortega Studio', 'A single-level pavilion on the flats', 34.0736, -118.4004, 'u08.jpg', array( 'u11.jpg', 'u15.jpg', 'u22.jpg', 'u20.jpg', 'u18.jpg' ),
			array( 'Single-level living across 16,400 sq ft', 'Resort pool with cabana and outdoor kitchen', 'Screening room for twelve', 'Staff wing with separate entrance', 'Gated motor court' ) ),
		array( 'Coastline Residence', 'Malibu', 'Contemporary villa', 19800000, 'available', 5, 7, 7600, 1.4, 2022, 'Studio Arden', 'Quiet modernism on Broad Beach Road', 34.0360, -118.6919, 'u02.jpg', array( 'u19.jpg', 'u11.jpg', 'u15.jpg', 'u17.jpg' ),
			array( 'Reflecting pool entrance', 'Retractable glass walls to the terrace', 'Chef’s kitchen with scullery', 'Principal suite with ocean deck' ) ),
		array( 'Villa Serein', 'Montecito', 'Contemporary villa', 17900000, 'available', 6, 7, 8900, 2.4, 2019, 'Haldane Architects', 'Light, lawn and the Santa Ynez mountains', 34.4361, -119.6320, 'u03.jpg', array( 'u12.jpg', 'u18.jpg', 'u21.jpg', 'u15.jpg' ),
			array( 'Mountain and ocean views', 'Olive grove and kitchen garden', 'Pool house with outdoor shower', 'Library with fireplace' ) ),
		array( 'Ridge House', 'Hollywood Hills', 'Architectural', 14200000, 'new-release', 5, 6, 6800, 0.9, 2024, 'Marlow & Keane', 'Cantilevered over the city lights', 34.1190, -118.3460, 'u09.jpg', array( 'u16.jpg', 'u20.jpg', 'u14.jpg', 'u13.jpg' ),
			array( 'Cantilevered living level with city views', 'Rooftop deck with fire pit', 'Wine wall and bar', 'Smart-home automation throughout' ) ),
		array( 'Pacific Terrace', 'Laguna Beach', 'Contemporary villa', 12750000, 'available', 4, 5, 5400, 0.7, 2018, 'Ortega Studio', 'Every room faces the Pacific', 33.5427, -117.7854, 'u04.jpg', array( 'u19.jpg', 'u13.jpg', 'u17.jpg', 'u21.jpg' ),
			array( 'Glass balconies on every level', 'Pool with water slide and spa', 'Rooftop terrace', 'Two-bedroom guest level' ) ),
		array( 'White Cove Villa', 'Newport Coast', 'Contemporary villa', 11500000, 'available', 5, 6, 6100, 0.8, 2020, 'Haldane Architects', 'Gated, private and minutes to Crystal Cove', 33.5900, -117.8400, 'u05.jpg', array( 'u13.jpg', 'u17.jpg', 'u22.jpg' ),
			array( 'Gated community with 24-hour security', 'Courtyard entry with planting by Ruiz Landscapes', 'Home office with separate entrance', 'Three-car garage with EV charging' ) ),
		array( 'Maison du Parc', 'Pasadena', 'Estate', 9400000, 'sold', 7, 8, 11200, 2.9, 2008, 'Whitcombe & Lyle', 'A lit estate across formal lawns', 34.1478, -118.1445, 'u06.jpg', array( 'u18.jpg', 'u12.jpg', 'u21.jpg' ),
			array( 'Formal gardens and tennis court', 'Grand reception hall', 'Wine cellar and tasting room', 'Carriage house' ) ),
		array( 'Desert Light House', 'Palm Springs', 'Mid-century', 6950000, 'available', 4, 5, 4800, 1.1, 1962, 'Restored by Studio Arden', 'A restored mid-century icon', 33.8303, -116.5453, 'u10.jpg', array( 'u12.jpg', 'u17.jpg', 'u21.jpg' ),
			array( 'Sensitively restored 1962 pavilion', 'Mountain views from the pool', 'Original terrazzo floors', 'Outdoor living room with fireplace' ) ),
	);

	foreach ( $residences as $order => $r ) {
		list( $title, $loc, $type, $price, $status, $beds, $baths, $sqft, $lot, $year, $architect, $tagline, $lat, $lng, $hero, $gallery, $features ) = $r;
		$id = solenne_seed_post(
			array(
				'post_type'    => 'solenne_property',
				'post_title'   => $title,
				'post_name'    => sanitize_title( $title ),
				'menu_order'   => $order,
				'post_excerpt' => $tagline . '. ' . sprintf( '%d bedrooms, %s sq ft in %s.', $beds, number_format( $sqft ), $loc ),
				'post_content' => solenne_seed_property_body( $title, $loc, $architect, $year ),
			)
		);
		if ( ! $id ) {
			continue;
		}
		set_post_thumbnail( $id, $img[ $hero ] );
		wp_set_object_terms( $id, array( solenne_seed_term( $loc, 'solenne_location' ) ), 'solenne_location' );
		wp_set_object_terms( $id, array( solenne_seed_term( $type, 'solenne_type' ) ), 'solenne_type' );
		$meta = compact( 'price', 'status', 'beds', 'baths', 'sqft', 'lot', 'year', 'tagline', 'architect', 'lat', 'lng' );
		$meta['address'] = $loc . ', California';
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, '_solenne_' . $k, $v );
		}
		update_post_meta( $id, '_solenne_features', $features );
		update_post_meta( $id, '_solenne_gallery', array_values( array_filter( array_map( static fn( $f ) => $img[ $f ] ?? 0, $gallery ) ) ) );
	}

	// Pages.
	$home    = solenne_seed_post( array( 'post_type' => 'page', 'post_title' => 'Home', 'post_name' => 'home', 'post_content' => '' ) );
	$journal = solenne_seed_post( array( 'post_type' => 'page', 'post_title' => 'Journal', 'post_name' => 'journal', 'post_content' => '' ) );
	solenne_seed_post( array( 'post_type' => 'page', 'post_title' => 'The Studio', 'post_name' => 'studio', 'post_content' => '<!-- wp:pattern {"slug":"solenne/studio-page"} /-->' ) );
	solenne_seed_post( array( 'post_type' => 'page', 'post_title' => 'Private Viewing', 'post_name' => 'contact', 'post_content' => '<!-- wp:pattern {"slug":"solenne/contact-page"} /-->' ) );

	// Journal.
	$posts = array(
		array( 'The quiet market: why trophy homes now sell off-market', 'u20.jpg', 'Market', 'More than a third of the homes we represent above $15M never appear on a public portal. Privacy is part of it, but so is price discovery.' ),
		array( 'Designing for light: a conversation on glass, oak and shadow', 'u14.jpg', 'Architecture', 'How a house is oriented decides how it feels at four in the afternoon. We walked through The Glasshouse with its design team.' ),
		array( 'Montecito, slowly: a buyer’s field guide', 'u03.jpg', 'Places', 'Lanes, lemon groves and a village that still closes early. What to know before you look at the hillsides above Santa Barbara.' ),
	);
	foreach ( $posts as $p ) {
		$pid = solenne_seed_post(
			array(
				'post_type'    => 'post',
				'post_title'   => $p[0],
				'post_name'    => sanitize_title( $p[0] ),
				'post_excerpt' => $p[3],
				'post_content' => '<!-- wp:paragraph {"className":"s-lede"} --><p class="s-lede">' . esc_html( $p[3] ) . '</p><!-- /wp:paragraph -->'
					. '<!-- wp:paragraph --><p>This is sample editorial content for the Solenne Estates theme demo. Journal posts use the standard WordPress editor, so the studio can publish market notes, interviews and neighbourhood guides without touching code.</p><!-- /wp:paragraph -->'
					. '<!-- wp:quote --><blockquote class="wp-block-quote"><p>A house should be judged at the hour you love most.</p></blockquote><!-- /wp:quote -->'
					. '<!-- wp:paragraph --><p>Every block here, from pull quotes to image galleries, inherits the theme’s typography and colour system automatically.</p><!-- /wp:paragraph -->',
			)
		);
		if ( $pid ) {
			set_post_thumbnail( $pid, $img[ $p[1] ] );
			wp_set_post_categories( $pid, array( solenne_seed_term( $p[2], 'category' ) ) );
		}
	}

	// Remove WordPress's default sample content.
	foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
		$p = get_page_by_path( $slug, OBJECT, $type );
		if ( $p ) {
			wp_delete_post( $p->ID, true );
		}
	}

	// Site settings.
	update_option( 'blogname', 'Solenne Estates' );
	update_option( 'blogdescription', 'Private residences in California' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	update_option( 'page_for_posts', $journal );
	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'solenne_demo_seeded', time() );

	// Demo polish: skip WordPress's welcome panel and editor guide for the admin.
	foreach ( get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) ) as $uid ) {
		update_user_meta( $uid, 'show_welcome_panel', 0 );
		$prefs = (array) get_user_meta( $uid, 'wp_persisted_preferences', true );
		$prefs['core/edit-post'] = array_merge( (array) ( $prefs['core/edit-post'] ?? array() ), array( 'welcomeGuide' => false ) );
		$prefs['core/edit-site'] = array_merge( (array) ( $prefs['core/edit-site'] ?? array() ), array( 'welcomeGuide' => false, 'welcomeGuideStyles' => false, 'welcomeGuidePage' => false, 'welcomeGuideTemplate' => false ) );
		$prefs['_modified']      = gmdate( 'c' );
		update_user_meta( $uid, 'wp_persisted_preferences', $prefs );
	}
	flush_rewrite_rules();
}

function solenne_seed_property_body( string $title, string $loc, string $architect, int $year ): string {
	$p1 = sprintf( '%1$s is one of a small number of residences in %2$s designed around a single idea: that a house should change with the light. Completed in %3$d by %4$s, it opens to its grounds on every side.', $title, $loc, $year, $architect );
	$p2 = 'Principal rooms are arranged along the long axis of the site, so mornings arrive in the kitchen and evenings settle across the living pavilion. Materials are few and honest: oak, limestone, bronze and glass.';
	$p3 = 'Shown by private appointment. Detailed floor plans, disclosures and the full photographic portfolio are available to qualified buyers.';
	return '<!-- wp:paragraph {"className":"s-lede"} --><p class="s-lede">' . esc_html( $p1 ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:paragraph --><p>' . esc_html( $p2 ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:paragraph --><p>' . esc_html( $p3 ) . '</p><!-- /wp:paragraph -->';
}
