<?php
/**
 * Residences (public) and private-viewing enquiries (admin only).
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'solenne_register_post_types' );

function solenne_register_post_types(): void {
	register_post_type(
		'solenne_property',
		array(
			'labels'        => array(
				'name'               => __( 'Residences', 'solenne-core' ),
				'singular_name'      => __( 'Residence', 'solenne-core' ),
				'add_new_item'       => __( 'Add new residence', 'solenne-core' ),
				'edit_item'          => __( 'Edit residence', 'solenne-core' ),
				'all_items'          => __( 'All residences', 'solenne-core' ),
				'search_items'       => __( 'Search residences', 'solenne-core' ),
				'not_found'          => __( 'No residences found', 'solenne-core' ),
				'menu_name'          => __( 'Residences', 'solenne-core' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => 'residences',
			'rewrite'       => array( 'slug' => 'residence', 'with_front' => false ),
			'menu_icon'     => 'dashicons-admin-home',
			'menu_position' => 5,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
			'template'      => array(
				array( 'core/paragraph', array( 'placeholder' => __( 'Describe the residence…', 'solenne-core' ) ) ),
			),
		)
	);

	register_taxonomy(
		'solenne_location',
		'solenne_property',
		array(
			'labels'            => array(
				'name'          => __( 'Locations', 'solenne-core' ),
				'singular_name' => __( 'Location', 'solenne-core' ),
			),
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'residences/location' ),
		)
	);

	register_taxonomy(
		'solenne_type',
		'solenne_property',
		array(
			'labels'            => array(
				'name'          => __( 'Residence types', 'solenne-core' ),
				'singular_name' => __( 'Residence type', 'solenne-core' ),
			),
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'residences/type' ),
		)
	);

	foreach ( solenne_property_fields() as $key => $field ) {
		register_post_meta(
			'solenne_property',
			'_solenne_' . $key,
			array(
				'type'          => $field[0],
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => static fn() => current_user_can( 'edit_posts' ),
			)
		);
	}
	register_post_meta(
		'solenne_property',
		'_solenne_features',
		array(
			'type'          => 'array',
			'single'        => true,
			'show_in_rest'  => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ) ),
			'auth_callback' => static fn() => current_user_can( 'edit_posts' ),
		)
	);
	register_post_meta(
		'solenne_property',
		'_solenne_gallery',
		array(
			'type'          => 'array',
			'single'        => true,
			'show_in_rest'  => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) ),
			'auth_callback' => static fn() => current_user_can( 'edit_posts' ),
		)
	);

	register_post_type(
		'solenne_enquiry',
		array(
			'labels'          => array(
				'name'          => __( 'Viewing requests', 'solenne-core' ),
				'singular_name' => __( 'Viewing request', 'solenne-core' ),
				'edit_item'     => __( 'Viewing request', 'solenne-core' ),
				'all_items'     => __( 'Viewing requests', 'solenne-core' ),
				'menu_name'     => __( 'Enquiries', 'solenne-core' ),
				'not_found'     => __( 'No viewing requests yet.', 'solenne-core' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_rest'    => false,
			'menu_icon'       => 'dashicons-calendar-alt',
			'menu_position'   => 6,
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);
}

/** Thumbnail sizes tuned for the theme. */
add_action(
	'after_setup_theme',
	static function () {
		add_image_size( 'solenne-card', 900, 1125, true );
		add_image_size( 'solenne-wide', 2000, 1125, true );
	}
);
