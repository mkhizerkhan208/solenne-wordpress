<?php
/**
 * Small shared helpers.
 */

defined( 'ABSPATH' ) || exit;

/** Property meta schema: key => [type, label, rest schema type]. Single source of truth for the meta box, REST and seeding. */
function solenne_property_fields(): array {
	return array(
		'price'     => array( 'integer', __( 'Price (USD)', 'solenne-core' ) ),
		'status'    => array( 'string', __( 'Status', 'solenne-core' ) ),
		'beds'      => array( 'integer', __( 'Bedrooms', 'solenne-core' ) ),
		'baths'     => array( 'number', __( 'Bathrooms', 'solenne-core' ) ),
		'sqft'      => array( 'integer', __( 'Interior (sq ft)', 'solenne-core' ) ),
		'lot'       => array( 'number', __( 'Lot (acres)', 'solenne-core' ) ),
		'year'      => array( 'integer', __( 'Year completed', 'solenne-core' ) ),
		'address'   => array( 'string', __( 'Address (shown publicly)', 'solenne-core' ) ),
		'lat'       => array( 'number', __( 'Latitude', 'solenne-core' ) ),
		'lng'       => array( 'number', __( 'Longitude', 'solenne-core' ) ),
		'tagline'   => array( 'string', __( 'Tagline', 'solenne-core' ) ),
		'architect' => array( 'string', __( 'Architect', 'solenne-core' ) ),
	);
}

/** Allowed listing statuses. */
function solenne_statuses(): array {
	return array(
		'available'   => __( 'Available', 'solenne-core' ),
		'new-release' => __( 'New release', 'solenne-core' ),
		'off-market'  => __( 'Off-market', 'solenne-core' ),
		'sold'        => __( 'Sold', 'solenne-core' ),
	);
}

/** Read one property meta value with a default. */
function solenne_meta( int $post_id, string $key, $default = '' ) {
	$value = get_post_meta( $post_id, '_solenne_' . $key, true );
	return ( '' === $value || null === $value ) ? $default : $value;
}

/** $12,500,000 → "$12.5M" (short) or "$12,500,000" (long). */
function solenne_format_price( $price, bool $short = false ): string {
	$price = (int) $price;
	if ( $price <= 0 ) {
		return __( 'Price on request', 'solenne-core' );
	}
	if ( $short ) {
		if ( $price >= 1000000 ) {
			return '$' . rtrim( rtrim( number_format( $price / 1000000, 2 ), '0' ), '.' ) . 'M';
		}
		return '$' . number_format( $price / 1000 ) . 'K';
	}
	return '$' . number_format( $price );
}

/** Gallery attachment IDs for a property (featured image first). */
function solenne_gallery_ids( int $post_id ): array {
	$ids   = array_filter( array_map( 'absint', (array) get_post_meta( $post_id, '_solenne_gallery', true ) ) );
	$thumb = get_post_thumbnail_id( $post_id );
	if ( $thumb ) {
		array_unshift( $ids, $thumb );
	}
	return array_values( array_unique( $ids ) );
}

/** Compact array used by the REST API, explorer and map. */
function solenne_property_card_data( WP_Post $post ): array {
	$id       = $post->ID;
	$location = get_the_terms( $id, 'solenne_location' );
	$type     = get_the_terms( $id, 'solenne_type' );
	$status   = solenne_meta( $id, 'status', 'available' );
	$thumb    = get_post_thumbnail_id( $id );
	return array(
		'id'          => $id,
		'title'       => get_the_title( $post ),
		'url'         => get_permalink( $post ),
		'tagline'     => solenne_meta( $id, 'tagline' ),
		'price'       => (int) solenne_meta( $id, 'price', 0 ),
		'priceLabel'  => solenne_format_price( solenne_meta( $id, 'price', 0 ) ),
		'priceShort'  => solenne_format_price( solenne_meta( $id, 'price', 0 ), true ),
		'status'      => $status,
		'statusLabel' => solenne_statuses()[ $status ] ?? '',
		'beds'        => (int) solenne_meta( $id, 'beds', 0 ),
		'baths'       => (float) solenne_meta( $id, 'baths', 0 ),
		'sqft'        => (int) solenne_meta( $id, 'sqft', 0 ),
		'lat'         => (float) solenne_meta( $id, 'lat', 0 ),
		'lng'         => (float) solenne_meta( $id, 'lng', 0 ),
		'location'    => ( $location && ! is_wp_error( $location ) ) ? $location[0]->name : '',
		'type'        => ( $type && ! is_wp_error( $type ) ) ? $type[0]->name : '',
		'image'       => $thumb ? wp_get_attachment_image_url( $thumb, 'large' ) : '',
		'imageSrcset' => $thumb ? (string) wp_get_attachment_image_srcset( $thumb, 'large' ) : '',
		'imageAlt'    => $thumb ? (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) : '',
	);
}

/** Agency settings with defaults. */
function solenne_setting( string $key ): string {
	$defaults = array(
		'phone'   => '+1 (310) 555-0142',
		'email'   => 'private@solenne.example',
		'address' => '9200 Sunset Boulevard, West Hollywood, CA 90069',
		'hours'   => 'Mon–Sat · 9am–7pm PT · Viewings by appointment',
		'notify'  => get_option( 'admin_email' ),
	);
	$opts = (array) get_option( 'solenne_settings', array() );
	return (string) ( $opts[ $key ] ?? $defaults[ $key ] ?? '' );
}
