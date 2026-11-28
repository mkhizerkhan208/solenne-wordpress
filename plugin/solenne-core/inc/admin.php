<?php
/**
 * Admin experience: list-table columns, enquiry inbox, menu badge and a dashboard widget.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Residences list ---------- */

add_filter(
	'manage_solenne_property_posts_columns',
	static function ( array $cols ): array {
		$new = array();
		foreach ( $cols as $key => $label ) {
			if ( 'title' === $key ) {
				$new['solenne_thumb'] = '';
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['solenne_price']  = __( 'Price', 'solenne-core' );
				$new['solenne_status'] = __( 'Status', 'solenne-core' );
				$new['solenne_specs']  = __( 'Specs', 'solenne-core' );
			}
		}
		return $new;
	}
);

add_action(
	'manage_solenne_property_posts_custom_column',
	static function ( string $col, int $post_id ) {
		switch ( $col ) {
			case 'solenne_thumb':
				echo get_the_post_thumbnail( $post_id, 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'solenne_price':
				echo esc_html( solenne_format_price( solenne_meta( $post_id, 'price', 0 ) ) );
				break;
			case 'solenne_status':
				$s = solenne_meta( $post_id, 'status', 'available' );
				printf( '<span class="solenne-pill solenne-pill--%s">%s</span>', esc_attr( $s ), esc_html( solenne_statuses()[ $s ] ?? $s ) );
				break;
			case 'solenne_specs':
				printf(
					/* translators: 1: beds 2: baths 3: sqft */
					esc_html__( '%1$s bd · %2$s ba · %3$s sq ft', 'solenne-core' ),
					esc_html( solenne_meta( $post_id, 'beds', '—' ) ),
					esc_html( solenne_meta( $post_id, 'baths', '—' ) ),
					esc_html( number_format( (int) solenne_meta( $post_id, 'sqft', 0 ) ) )
				);
				break;
		}
	},
	10,
	2
);

add_filter(
	'manage_edit-solenne_property_sortable_columns',
	static function ( array $cols ): array {
		$cols['solenne_price'] = 'solenne_price';
		return $cols;
	}
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( is_admin() && $q->is_main_query() && 'solenne_price' === $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', '_solenne_price' );
			$q->set( 'orderby', 'meta_value_num' );
		}
	}
);

/* ---------- Enquiry inbox ---------- */

function solenne_enquiry_states(): array {
	return array(
		'new'       => __( 'New', 'solenne-core' ),
		'contacted' => __( 'Contacted', 'solenne-core' ),
		'booked'    => __( 'Viewing booked', 'solenne-core' ),
		'closed'    => __( 'Closed', 'solenne-core' ),
	);
}

add_filter(
	'manage_solenne_enquiry_posts_columns',
	static function (): array {
		return array(
			'cb'                => '<input type="checkbox" />',
			'title'             => __( 'Request', 'solenne-core' ),
			'solenne_contact'   => __( 'Contact', 'solenne-core' ),
			'solenne_preferred' => __( 'Preferred time', 'solenne-core' ),
			'solenne_state'     => __( 'Status', 'solenne-core' ),
			'date'              => __( 'Received', 'solenne-core' ),
		);
	}
);

add_action(
	'manage_solenne_enquiry_posts_custom_column',
	static function ( string $col, int $id ) {
		$m = static fn( $k ) => (string) get_post_meta( $id, '_solenne_enquiry_' . $k, true );
		switch ( $col ) {
			case 'solenne_contact':
				printf( '<a href="mailto:%1$s">%1$s</a><br>%2$s', esc_attr( $m( 'email' ) ), esc_html( $m( 'phone' ) ) );
				break;
			case 'solenne_preferred':
				echo esc_html( trim( $m( 'date' ) . ' ' . $m( 'time' ) ) ?: '—' );
				break;
			case 'solenne_state':
				$s = $m( 'state' ) ?: 'new';
				printf( '<span class="solenne-pill solenne-pill--%s">%s</span>', esc_attr( $s ), esc_html( solenne_enquiry_states()[ $s ] ?? $s ) );
				break;
		}
	},
	10,
	2
);

add_filter(
	'post_row_actions',
	static function ( array $actions, WP_Post $post ): array {
		if ( 'solenne_enquiry' === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'] );
			$actions['edit'] = sprintf( '<a href="%s">%s</a>', esc_url( get_edit_post_link( $post ) ), esc_html__( 'Open', 'solenne-core' ) );
		}
		return $actions;
	},
	10,
	2
);

add_action(
	'add_meta_boxes_solenne_enquiry',
	static function () {
		remove_meta_box( 'submitdiv', 'solenne_enquiry', 'side' );
		add_meta_box( 'solenne-enquiry', __( 'Request details', 'solenne-core' ), 'solenne_render_enquiry_box', 'solenne_enquiry', 'normal', 'high' );
		add_meta_box( 'solenne-enquiry-state', __( 'Follow-up', 'solenne-core' ), 'solenne_render_enquiry_state', 'solenne_enquiry', 'side', 'high' );
	}
);

function solenne_render_enquiry_box( WP_Post $post ): void {
	$m        = static fn( $k ) => (string) get_post_meta( $post->ID, '_solenne_enquiry_' . $k, true );
	$property = (int) $m( 'property' );
	$rows     = array(
		__( 'Name', 'solenne-core' )      => esc_html( $m( 'name' ) ),
		__( 'Email', 'solenne-core' )     => sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $m( 'email' ) ) ),
		__( 'Phone', 'solenne-core' )     => esc_html( $m( 'phone' ) ?: '—' ),
		__( 'Residence', 'solenne-core' ) => $property ? sprintf( '<a href="%s">%s</a>', esc_url( get_edit_post_link( $property ) ), esc_html( get_the_title( $property ) ) ) : esc_html( $m( 'interest' ) ?: '—' ),
		__( 'Preferred', 'solenne-core' ) => esc_html( trim( $m( 'date' ) . ' ' . $m( 'time' ) ) ?: '—' ),
		__( 'Message', 'solenne-core' )   => nl2br( esc_html( $m( 'message' ) ?: '—' ) ),
	);
	echo '<table class="form-table solenne-enquiry-table"><tbody>';
	foreach ( $rows as $label => $html ) {
		printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $label ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</tbody></table>';
}

function solenne_render_enquiry_state( WP_Post $post ): void {
	wp_nonce_field( 'solenne_enquiry_state', 'solenne_enquiry_nonce' );
	$state = get_post_meta( $post->ID, '_solenne_enquiry_state', true ) ?: 'new';
	echo '<p><select name="solenne_enquiry_state" style="width:100%">';
	foreach ( solenne_enquiry_states() as $slug => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $slug ), selected( $state, $slug, false ), esc_html( $label ) );
	}
	echo '</select></p>';
	submit_button( __( 'Update', 'solenne-core' ), 'primary', 'save', false );
	printf( ' <a class="button" href="mailto:%s">%s</a>', esc_attr( get_post_meta( $post->ID, '_solenne_enquiry_email', true ) ), esc_html__( 'Reply', 'solenne-core' ) );
}

add_action(
	'save_post_solenne_enquiry',
	static function ( int $id ) {
		if ( isset( $_POST['solenne_enquiry_nonce'], $_POST['solenne_enquiry_state'] )
			&& wp_verify_nonce( sanitize_key( $_POST['solenne_enquiry_nonce'] ), 'solenne_enquiry_state' )
			&& current_user_can( 'edit_post', $id ) ) {
			$state = sanitize_key( $_POST['solenne_enquiry_state'] );
			if ( isset( solenne_enquiry_states()[ $state ] ) ) {
				update_post_meta( $id, '_solenne_enquiry_state', $state );
			}
		}
	}
);

/** Count of unanswered requests (cached for a minute). */
function solenne_new_enquiry_count(): int {
	$count = get_transient( 'solenne_new_enquiries' );
	if ( false === $count ) {
		$q     = new WP_Query(
			array(
				'post_type'      => 'solenne_enquiry',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( array( 'key' => '_solenne_enquiry_state', 'value' => 'new' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$count = (int) $q->found_posts;
		set_transient( 'solenne_new_enquiries', $count, MINUTE_IN_SECONDS );
	}
	return (int) $count;
}
add_action( 'save_post_solenne_enquiry', static fn() => delete_transient( 'solenne_new_enquiries' ), 20 );

add_action(
	'admin_menu',
	static function () {
		global $menu;
		$n = solenne_new_enquiry_count();
		if ( ! $n ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( 'edit.php?post_type=solenne_enquiry' === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $n . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	},
	99
);

/* ---------- Dashboard widget ---------- */

add_action(
	'wp_dashboard_setup',
	static function () {
		wp_add_dashboard_widget( 'solenne_overview', __( 'Solenne · Portfolio overview', 'solenne-core' ), 'solenne_dashboard_widget' );
		// Keep the overview at the top of the first column.
		global $wp_meta_boxes;
		$normal = $wp_meta_boxes['dashboard']['normal']['core'] ?? array();
		if ( isset( $normal['solenne_overview'] ) ) {
			$wp_meta_boxes['dashboard']['normal']['core'] = array( 'solenne_overview' => $normal['solenne_overview'] ) + $normal; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	}
);

function solenne_dashboard_widget(): void {
	$props = get_posts( array( 'post_type' => 'solenne_property', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
	$value = 0;
	$live  = 0;
	foreach ( $props as $pid ) {
		$status = solenne_meta( $pid, 'status', 'available' );
		if ( 'sold' !== $status ) {
			$value += (int) solenne_meta( $pid, 'price', 0 );
			++$live;
		}
	}
	$recent = get_posts( array( 'post_type' => 'solenne_enquiry', 'numberposts' => 5 ) );
	?>
	<div class="solenne-dash__stats">
		<div class="solenne-dash__stat"><b><?php echo esc_html( (string) $live ); ?></b><span><?php esc_html_e( 'Active listings', 'solenne-core' ); ?></span></div>
		<div class="solenne-dash__stat"><b><?php echo esc_html( solenne_format_price( $value, true ) ); ?></b><span><?php esc_html_e( 'Portfolio value', 'solenne-core' ); ?></span></div>
		<div class="solenne-dash__stat"><b><?php echo esc_html( (string) solenne_new_enquiry_count() ); ?></b><span><?php esc_html_e( 'New requests', 'solenne-core' ); ?></span></div>
	</div>
	<ul class="solenne-dash__list">
		<?php if ( ! $recent ) : ?>
			<li><?php esc_html_e( 'No viewing requests yet.', 'solenne-core' ); ?></li>
		<?php endif; ?>
		<?php foreach ( $recent as $e ) : ?>
			<?php $s = get_post_meta( $e->ID, '_solenne_enquiry_state', true ) ?: 'new'; ?>
			<li><a href="<?php echo esc_url( get_edit_post_link( $e ) ); ?>"><?php echo esc_html( get_the_title( $e ) ); ?></a><span class="solenne-pill solenne-pill--<?php echo esc_attr( $s ); ?>"><?php echo esc_html( solenne_enquiry_states()[ $s ] ?? $s ); ?></span></li>
		<?php endforeach; ?>
	</ul>
	<?php
}
