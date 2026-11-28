<?php
/**
 * Structured data: RealEstateAgent on the front page, RealEstateListing on residence pages.
 * Helps search engines show rich results (price, images, location).
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_head',
	static function () {
		$graph = array();

		if ( is_front_page() ) {
			$graph[] = array(
				'@type'     => 'RealEstateAgent',
				'@id'       => home_url( '/#agent' ),
				'name'      => get_bloginfo( 'name' ),
				'url'       => home_url( '/' ),
				'telephone' => solenne_setting( 'phone' ),
				'email'     => solenne_setting( 'email' ),
				'address'   => array( '@type' => 'PostalAddress', 'streetAddress' => solenne_setting( 'address' ) ),
				'areaServed' => 'Southern California',
			);
		}

		if ( is_singular( 'solenne_property' ) ) {
			$id     = get_queried_object_id();
			$d      = solenne_property_card_data( get_post( $id ) );
			$images = array_values( array_filter( array_map( static fn( $i ) => wp_get_attachment_image_url( $i, 'full' ), solenne_gallery_ids( $id ) ) ) );
			$graph[] = array(
				'@type'       => 'RealEstateListing',
				'name'        => $d['title'],
				'url'         => $d['url'],
				'description' => wp_strip_all_tags( get_the_excerpt( $id ) ),
				'image'       => $images,
				'datePosted'  => get_the_date( 'c', $id ),
				'offers'      => array(
					'@type'         => 'Offer',
					'price'         => $d['price'],
					'priceCurrency' => 'USD',
					'availability'  => 'sold' === $d['status'] ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
				),
				'about'       => array(
					'@type'               => 'SingleFamilyResidence',
					'numberOfRooms'       => $d['beds'],
					'numberOfBathroomsTotal' => $d['baths'],
					'floorSize'           => array( '@type' => 'QuantitativeValue', 'value' => $d['sqft'], 'unitCode' => 'FTK' ),
					'address'             => array( '@type' => 'PostalAddress', 'addressLocality' => $d['location'], 'addressRegion' => 'CA', 'addressCountry' => 'US' ),
					'geo'                 => array( '@type' => 'GeoCoordinates', 'latitude' => $d['lat'], 'longitude' => $d['lng'] ),
				),
			);
		}

		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
		}
	}
);
