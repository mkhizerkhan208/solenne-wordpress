<?php
/**
 * REST API: filterable residences (powers the live explorer + map) and private-viewing requests.
 *
 * GET  /wp-json/solenne/v1/residences?location=&type=&status=&min=&max=&beds=&sort=&page=
 * POST /wp-json/solenne/v1/viewing
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'solenne/v1',
			'/residences',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => 'solenne_rest_residences',
				'args'                => array(
					'location' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_title' ),
					'type'     => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_title' ),
					'status'   => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
					'min'      => array( 'type' => 'integer', 'minimum' => 0 ),
					'max'      => array( 'type' => 'integer', 'minimum' => 0 ),
					'beds'     => array( 'type' => 'integer', 'minimum' => 0 ),
					'sort'     => array( 'type' => 'string', 'enum' => array( 'featured', 'price-desc', 'price-asc', 'size-desc', 'newest' ), 'default' => 'featured' ),
					'page'     => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1 ),
					'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 48, 'default' => 12 ),
				),
			)
		);

		register_rest_route(
			'solenne/v1',
			'/viewing',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => 'solenne_rest_viewing',
				'args'                => array(
					'name'     => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'email'    => array( 'type' => 'string', 'required' => true, 'format' => 'email', 'sanitize_callback' => 'sanitize_email' ),
					'phone'    => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'date'     => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'time'     => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'property' => array( 'type' => 'integer', 'default' => 0 ),
					'interest' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'message'  => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field' ),
					'company'  => array( 'type' => 'string' ), // honeypot
				),
			)
		);
	}
);

function solenne_rest_residences( WP_REST_Request $req ): WP_REST_Response {
	$meta_query = array( 'relation' => 'AND' );
	$tax_query  = array( 'relation' => 'AND' );

	if ( $req['location'] ) {
		$tax_query[] = array( 'taxonomy' => 'solenne_location', 'field' => 'slug', 'terms' => $req['location'] );
	}
	if ( $req['type'] ) {
		$tax_query[] = array( 'taxonomy' => 'solenne_type', 'field' => 'slug', 'terms' => $req['type'] );
	}
	if ( $req['status'] && isset( solenne_statuses()[ $req['status'] ] ) ) {
		$meta_query[] = array( 'key' => '_solenne_status', 'value' => $req['status'] );
	}
	if ( $req['min'] ) {
		$meta_query[] = array( 'key' => '_solenne_price', 'value' => (int) $req['min'], 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	if ( $req['max'] ) {
		$meta_query[] = array( 'key' => '_solenne_price', 'value' => (int) $req['max'], 'compare' => '<=', 'type' => 'NUMERIC' );
	}
	if ( $req['beds'] ) {
		$meta_query[] = array( 'key' => '_solenne_beds', 'value' => (int) $req['beds'], 'compare' => '>=', 'type' => 'NUMERIC' );
	}

	$args = array(
		'post_type'      => 'solenne_property',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $req['per_page'],
		'paged'          => (int) $req['page'],
		'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery
		'tax_query'      => $tax_query,  // phpcs:ignore WordPress.DB.SlowDBQuery
	);

	switch ( $req['sort'] ) {
		case 'price-desc':
		case 'price-asc':
			$args['meta_key'] = '_solenne_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'price-desc' === $req['sort'] ? 'DESC' : 'ASC';
			break;
		case 'size-desc':
			$args['meta_key'] = '_solenne_sqft'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = 'meta_value_num';
			$args['order']    = 'DESC';
			break;
		case 'newest':
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
			break;
		default:
			$args['orderby'] = array( 'menu_order' => 'ASC', 'date' => 'DESC' );
	}

	$q     = new WP_Query( $args );
	$items = array_map( 'solenne_property_card_data', $q->posts );

	return new WP_REST_Response(
		array(
			'items' => $items,
			'total' => (int) $q->found_posts,
			'pages' => (int) $q->max_num_pages,
		)
	);
}

function solenne_rest_viewing( WP_REST_Request $req ) {
	// Honeypot: real visitors never fill the hidden "company" field.
	if ( ! empty( $req['company'] ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	// Light rate limit: 5 requests per IP per 10 minutes.
	$ip_key = 'solenne_rl_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$hits   = (int) get_transient( $ip_key );
	if ( $hits >= 5 ) {
		return new WP_Error( 'solenne_rate_limited', __( 'Too many requests. Please try again in a few minutes.', 'solenne-core' ), array( 'status' => 429 ) );
	}
	set_transient( $ip_key, $hits + 1, 10 * MINUTE_IN_SECONDS );

	$name  = trim( (string) $req['name'] );
	$email = (string) $req['email'];
	if ( strlen( $name ) < 2 || ! is_email( $email ) ) {
		return new WP_Error( 'solenne_invalid', __( 'Please enter your name and a valid email address.', 'solenne-core' ), array( 'status' => 400 ) );
	}

	$property_id = absint( $req['property'] );
	if ( $property_id && 'solenne_property' !== get_post_type( $property_id ) ) {
		$property_id = 0;
	}
	$subject = $property_id ? get_the_title( $property_id ) : ( $req['interest'] ?: __( 'General enquiry', 'solenne-core' ) );

	$enquiry_id = wp_insert_post(
		array(
			'post_type'   => 'solenne_enquiry',
			'post_status' => 'publish',
			/* translators: 1: visitor name, 2: residence or subject */
			'post_title'  => sprintf( __( '%1$s — %2$s', 'solenne-core' ), $name, $subject ),
		),
		true
	);
	if ( is_wp_error( $enquiry_id ) ) {
		return new WP_Error( 'solenne_save_failed', __( 'We could not save your request. Please call us instead.', 'solenne-core' ), array( 'status' => 500 ) );
	}

	$fields = array(
		'name'     => $name,
		'email'    => $email,
		'phone'    => (string) $req['phone'],
		'date'     => (string) $req['date'],
		'time'     => (string) $req['time'],
		'property' => $property_id,
		'interest' => (string) $req['interest'],
		'message'  => (string) $req['message'],
		'state'    => 'new',
	);
	foreach ( $fields as $key => $value ) {
		update_post_meta( $enquiry_id, '_solenne_enquiry_' . $key, $value );
	}

	$lines = array(
		__( 'A new private-viewing request has arrived.', 'solenne-core' ),
		'',
		'Name: ' . $name,
		'Email: ' . $email,
		'Phone: ' . $fields['phone'],
		'Residence: ' . $subject,
		'Preferred: ' . trim( $fields['date'] . ' ' . $fields['time'] ),
		'',
		$fields['message'],
		'',
		admin_url( 'post.php?post=' . $enquiry_id . '&action=edit' ),
	);
	wp_mail( solenne_setting( 'notify' ), '[Solenne] ' . wp_strip_all_tags( get_the_title( $enquiry_id ) ), implode( "\n", $lines ), array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );

	return new WP_REST_Response(
		array(
			'ok'      => true,
			/* translators: %s: first name */
			'message' => sprintf( __( 'Thank you, %s. A private client advisor will confirm your viewing within one business day.', 'solenne-core' ), strtok( $name, ' ' ) ),
		),
		201
	);
}
