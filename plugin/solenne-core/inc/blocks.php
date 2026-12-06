<?php
/**
 * Dynamic (server-rendered) blocks. Each block is fully editable in the Site Editor;
 * the editor preview uses ServerSideRender so what you see is exactly what ships.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'solenne_register_blocks' );

function solenne_register_blocks(): void {
	$v = SOLENNE_CORE_VERSION;
	wp_register_style( 'solenne-leaflet', SOLENNE_CORE_URL . 'assets/vendor/leaflet/leaflet.css', array(), '1.9.4' );
	wp_register_script( 'solenne-leaflet', SOLENNE_CORE_URL . 'assets/vendor/leaflet/leaflet.js', array(), '1.9.4', true );
	wp_register_style( 'solenne-blocks', SOLENNE_CORE_URL . 'assets/blocks.css', array(), $v );
	wp_register_script( 'solenne-blocks-view', SOLENNE_CORE_URL . 'assets/blocks-view.js', array(), $v, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script(
		'solenne-blocks-view',
		'SolenneData',
		array(
			'api'      => esc_url_raw( rest_url( 'solenne/v1/' ) ),
			'tiles'    => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
			'attrib'   => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
		)
	);
	wp_register_script(
		'solenne-blocks-editor',
		SOLENNE_CORE_URL . 'assets/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
		$v,
		true
	);

	// ES modules (WP 6.5+ Script Modules API): Three.js from a CDN, mapped through WordPress's import map.
	if ( function_exists( 'wp_register_script_module' ) ) {
		wp_register_script_module( 'three', 'https://cdn.jsdelivr.net/npm/three@0.169.0/build/three.module.min.js', array(), '0.169.0' );
		wp_register_script_module( 'three/addons/loaders/GLTFLoader.js', 'https://cdn.jsdelivr.net/npm/three@0.169.0/examples/jsm/loaders/GLTFLoader.js', array( 'three' ), '0.169.0' );
		wp_register_script_module( 'three/addons/environments/RoomEnvironment.js', 'https://cdn.jsdelivr.net/npm/three@0.169.0/examples/jsm/environments/RoomEnvironment.js', array( 'three' ), '0.169.0' );
		foreach ( array( 'postprocessing/EffectComposer.js', 'postprocessing/RenderPass.js', 'postprocessing/UnrealBloomPass.js', 'postprocessing/OutputPass.js' ) as $addon ) {
			wp_register_script_module( 'three/addons/' . $addon, 'https://cdn.jsdelivr.net/npm/three@0.169.0/examples/jsm/' . $addon, array( 'three' ), '0.169.0' );
		}
		wp_register_script_module(
			'solenne-villa',
			SOLENNE_CORE_URL . 'assets/villa.js',
			array( 'three', 'three/addons/loaders/GLTFLoader.js', 'three/addons/environments/RoomEnvironment.js', 'three/addons/postprocessing/EffectComposer.js', 'three/addons/postprocessing/RenderPass.js', 'three/addons/postprocessing/UnrealBloomPass.js', 'three/addons/postprocessing/OutputPass.js' ),
			$v
		);
	}

	$map_view = array( 'solenne-leaflet', 'solenne-blocks-view' );
	$common   = array(
		'category'             => 'solenne',
		'editor_script_handles' => array( 'solenne-blocks-editor' ),
		'style_handles'        => array( 'solenne-blocks' ),
		'view_script_handles'  => array( 'solenne-blocks-view' ),
		'supports'             => array( 'align' => array( 'wide', 'full' ), 'anchor' => true, 'html' => false ),
	);

	$blocks = array(
		'cinematic-hero'      => array(
			'title'      => 'Cinematic hero',
			'attributes' => array(
				'eyebrow'  => array( 'type' => 'string', 'default' => 'Private residences · California' ),
				'heading'  => array( 'type' => 'string', 'default' => 'Homes that hold the light.' ),
				'text'     => array( 'type' => 'string', 'default' => 'A private collection of architectural residences from Malibu to Montecito, represented with discretion since 2009.' ),
				'image'    => array( 'type' => 'string', 'default' => '' ),
				'ctaText'  => array( 'type' => 'string', 'default' => 'Explore residences' ),
				'ctaUrl'   => array( 'type' => 'string', 'default' => '/residences/' ),
				'useVideo' => array( 'type' => 'boolean', 'default' => false ),
				'align'    => array( 'type' => 'string', 'default' => 'full' ),
			),
		),
		'film-tour'           => array(
			'title'      => 'Film tour (real footage, scroll-driven)',
			'attributes' => array(
				'eyebrow' => array( 'type' => 'string', 'default' => 'The film · A Los Angeles residence' ),
				'heading' => array( 'type' => 'string', 'default' => 'Walk through it, before you walk through it.' ),
				'align'   => array( 'type' => 'string', 'default' => 'full' ),
			),
		),
		'villa-flythrough'    => array(
			'title'      => '3D residence fly-through',
			'attributes' => array(
				'eyebrow' => array( 'type' => 'string', 'default' => 'Signature residence · The Glasshouse' ),
				'heading' => array( 'type' => 'string', 'default' => 'Step inside before you visit.' ),
				'model'   => array( 'type' => 'string', 'default' => '' ),
				'align'   => array( 'type' => 'string', 'default' => 'full' ),
			),
		),
		'featured-residences' => array(
			'title'      => 'Featured residences (horizontal scroll)',
			'attributes' => array(
				'heading' => array( 'type' => 'string', 'default' => 'The current collection' ),
				'count'   => array( 'type' => 'number', 'default' => 6 ),
				'align'   => array( 'type' => 'string', 'default' => 'full' ),
			),
		),
		'residence-explorer'  => array(
			'title'      => 'Residence explorer (filters + map)',
			'view'       => $map_view,
			'styles'     => array( 'solenne-leaflet', 'solenne-blocks' ),
			'attributes' => array(
				'perPage' => array( 'type' => 'number', 'default' => 9 ),
				'showMap' => array( 'type' => 'boolean', 'default' => true ),
				'align'   => array( 'type' => 'string', 'default' => 'wide' ),
			),
		),
		'residence-gallery'   => array(
			'title'      => 'Residence gallery',
			'context'    => array( 'postId', 'postType' ),
			'attributes' => array( 'align' => array( 'type' => 'string', 'default' => 'full' ) ),
		),
		'residence-specs'     => array(
			'title'      => 'Residence specifications',
			'context'    => array( 'postId', 'postType' ),
			'attributes' => array(),
		),
		'residence-map'       => array(
			'title'      => 'Residence location map',
			'context'    => array( 'postId', 'postType' ),
			'view'       => $map_view,
			'styles'     => array( 'solenne-leaflet', 'solenne-blocks' ),
			'attributes' => array( 'align' => array( 'type' => 'string', 'default' => 'wide' ) ),
		),
		'mortgage-calculator' => array(
			'title'      => 'Mortgage calculator',
			'context'    => array( 'postId', 'postType' ),
			'attributes' => array(
				'price' => array( 'type' => 'number', 'default' => 8500000 ),
				'rate'  => array( 'type' => 'number', 'default' => 6.4 ),
			),
		),
		'viewing-form'        => array(
			'title'      => 'Private viewing form',
			'context'    => array( 'postId', 'postType' ),
			'attributes' => array(
				'heading' => array( 'type' => 'string', 'default' => 'Arrange a private viewing' ),
				'text'    => array( 'type' => 'string', 'default' => 'Viewings are by appointment only. Share a preferred time and a client advisor will confirm within one business day.' ),
			),
		),
		'stats'               => array(
			'title'      => 'Animated stats',
			'attributes' => array(
				'items' => array(
					'type'    => 'array',
					'default' => array(
						array( 'value' => 2.4, 'prefix' => '$', 'suffix' => 'B', 'label' => 'In residences represented' ),
						array( 'value' => 17, 'prefix' => '', 'suffix' => '', 'label' => 'Years of private advisory' ),
						array( 'value' => 38, 'prefix' => '', 'suffix' => '%', 'label' => 'Of sales concluded off-market' ),
						array( 'value' => 96, 'prefix' => '', 'suffix' => '', 'label' => 'Average days to close' ),
					),
				),
			),
		),
		'testimonials'        => array(
			'title'      => 'Client words',
			'attributes' => array(
				'items' => array(
					'type'    => 'array',
					'default' => array(
						array( 'quote' => 'They understood what we were looking for before we could put it into words. We never saw a house that wasn’t right.', 'name' => 'A. & R. M.', 'role' => 'Purchasers, Montecito' ),
						array( 'quote' => 'Our home sold privately in nineteen days, without a single public listing. Discreet from the first call to the last signature.', 'name' => 'J. H.', 'role' => 'Seller, Bel Air' ),
						array( 'quote' => 'The most considered advisory team we have worked with on either coast.', 'name' => 'Family office', 'role' => 'New York & Los Angeles' ),
					),
				),
			),
		),
	);

	foreach ( $blocks as $slug => $def ) {
		$args = $common;
		$args['title']           = $def['title'];
		$args['attributes']      = $def['attributes'];
		$args['render_callback'] = static function ( array $attributes, string $content, WP_Block $block ) use ( $slug ) {
			$file = SOLENNE_CORE_DIR . 'render/' . $slug . '.php';
			if ( ! file_exists( $file ) ) {
				return '';
			}
			ob_start();
			include $file;
			return (string) ob_get_clean();
		};
		if ( isset( $def['context'] ) ) {
			$args['uses_context'] = $def['context'];
		}
		if ( isset( $def['view'] ) ) {
			$args['view_script_handles'] = $def['view'];
		}
		if ( isset( $def['styles'] ) ) {
			$args['style_handles'] = $def['styles'];
		}
		register_block_type( 'solenne/' . $slug, $args );
	}
}

add_filter(
	'block_categories_all',
	static function ( array $cats ): array {
		array_unshift( $cats, array( 'slug' => 'solenne', 'title' => __( 'Solenne', 'solenne-core' ), 'icon' => null ) );
		return $cats;
	}
);

/** Resolve the residence a block belongs to (block context → loop → queried object). */
function solenne_block_property_id( WP_Block $block ): int {
	$id = (int) ( $block->context['postId'] ?? 0 );
	if ( ! $id ) {
		$id = (int) get_the_ID();
	}
	if ( ! $id && is_singular( 'solenne_property' ) ) {
		$id = (int) get_queried_object_id();
	}
	return 'solenne_property' === get_post_type( $id ) ? $id : 0;
}

/** Wrapper attributes with our base class. */
function solenne_wrapper( string $class, array $extra = array() ): string {
	return get_block_wrapper_attributes( array_merge( array( 'class' => $class ), $extra ) );
}

/** A theme image URL (used for demo defaults). */
function solenne_theme_img( string $file ): string {
	return get_theme_file_uri( 'assets/img/' . $file );
}
