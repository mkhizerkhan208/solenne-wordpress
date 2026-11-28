<?php
/**
 * "Residence details" meta box: specs, map pin, features and a media-library gallery picker.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'add_meta_boxes_solenne_property',
	static function () {
		add_meta_box( 'solenne-details', __( 'Residence details', 'solenne-core' ), 'solenne_render_meta_box', 'solenne_property', 'normal', 'high' );
	}
);

function solenne_render_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'solenne_save_property', 'solenne_property_nonce' );
	$fields   = solenne_property_fields();
	$features = implode( "\n", (array) get_post_meta( $post->ID, '_solenne_features', true ) );
	$gallery  = array_filter( array_map( 'absint', (array) get_post_meta( $post->ID, '_solenne_gallery', true ) ) );
	?>
	<div class="solenne-mb">
		<div class="solenne-mb__grid">
			<?php foreach ( $fields as $key => $field ) : ?>
				<?php $value = get_post_meta( $post->ID, '_solenne_' . $key, true ); ?>
				<p class="solenne-mb__field solenne-mb__field--<?php echo esc_attr( $key ); ?>">
					<label for="solenne_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[1] ); ?></label>
					<?php if ( 'status' === $key ) : ?>
						<select id="solenne_status" name="solenne[status]">
							<?php foreach ( solenne_statuses() as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $value ?: 'available', $slug ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input id="solenne_<?php echo esc_attr( $key ); ?>" name="solenne[<?php echo esc_attr( $key ); ?>]"
							type="<?php echo in_array( $field[0], array( 'integer', 'number' ), true ) ? 'number' : 'text'; ?>"
							<?php echo 'number' === $field[0] ? 'step="any"' : ''; ?>
							value="<?php echo esc_attr( $value ); ?>" />
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
		</div>

		<p class="solenne-mb__field">
			<label for="solenne_features"><?php esc_html_e( 'Signature features (one per line)', 'solenne-core' ); ?></label>
			<textarea id="solenne_features" name="solenne_features" rows="6"><?php echo esc_textarea( $features ); ?></textarea>
		</p>

		<div class="solenne-mb__field">
			<label><?php esc_html_e( 'Gallery (the featured image is always shown first)', 'solenne-core' ); ?></label>
			<ul class="solenne-mb__gallery" data-solenne-gallery>
				<?php foreach ( $gallery as $id ) : ?>
					<li data-id="<?php echo esc_attr( $id ); ?>"><?php echo wp_get_attachment_image( $id, 'thumbnail' ); ?><button type="button" class="solenne-mb__remove" aria-label="<?php esc_attr_e( 'Remove image', 'solenne-core' ); ?>">×</button></li>
				<?php endforeach; ?>
			</ul>
			<input type="hidden" name="solenne_gallery" value="<?php echo esc_attr( implode( ',', $gallery ) ); ?>" data-solenne-gallery-input />
			<button type="button" class="button" data-solenne-gallery-add><?php esc_html_e( 'Add images', 'solenne-core' ); ?></button>
			<span class="description"><?php esc_html_e( 'Drag images to reorder.', 'solenne-core' ); ?></span>
		</div>
	</div>
	<?php
}

add_action(
	'save_post_solenne_property',
	static function ( int $post_id ) {
		if ( ! isset( $_POST['solenne_property_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['solenne_property_nonce'] ), 'solenne_save_property' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$input = isset( $_POST['solenne'] ) ? (array) wp_unslash( $_POST['solenne'] ) : array();
		foreach ( solenne_property_fields() as $key => $field ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$raw = $input[ $key ];
			switch ( $field[0] ) {
				case 'integer':
					$value = '' === $raw ? '' : absint( $raw );
					break;
				case 'number':
					$value = '' === $raw ? '' : (float) $raw;
					break;
				default:
					$value = sanitize_text_field( $raw );
			}
			if ( 'status' === $key && ! isset( solenne_statuses()[ $value ] ) ) {
				$value = 'available';
			}
			update_post_meta( $post_id, '_solenne_' . $key, $value );
		}
		if ( isset( $_POST['solenne_features'] ) ) {
			$lines = preg_split( '/\r\n|\r|\n/', sanitize_textarea_field( wp_unslash( $_POST['solenne_features'] ) ) );
			update_post_meta( $post_id, '_solenne_features', array_values( array_filter( array_map( 'trim', $lines ) ) ) );
		}
		if ( isset( $_POST['solenne_gallery'] ) ) {
			$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['solenne_gallery'] ) ) ) ) );
			update_post_meta( $post_id, '_solenne_gallery', array_values( $ids ) );
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		if ( in_array( $screen->id, array( 'solenne_property', 'edit-solenne_property', 'solenne_enquiry', 'edit-solenne_enquiry', 'dashboard', 'settings_page_solenne' ), true ) ) {
			wp_enqueue_style( 'solenne-admin', SOLENNE_CORE_URL . 'assets/admin.css', array(), SOLENNE_CORE_VERSION );
		}
		if ( 'solenne_property' === $screen->id ) {
			wp_enqueue_media();
			wp_enqueue_script( 'solenne-admin-gallery', SOLENNE_CORE_URL . 'assets/admin-gallery.js', array( 'jquery', 'jquery-ui-sortable' ), SOLENNE_CORE_VERSION, true );
		}
	}
);
