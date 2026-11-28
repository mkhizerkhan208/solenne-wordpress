<?php
/**
 * Settings → Solenne: agency contact details used across the theme, plus the demo-content importer.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_options_page( __( 'Solenne', 'solenne-core' ), __( 'Solenne', 'solenne-core' ), 'manage_options', 'solenne', 'solenne_render_settings' );
	}
);

add_action(
	'admin_init',
	static function () {
		register_setting(
			'solenne',
			'solenne_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => static function ( $input ) {
					$input = (array) $input;
					return array(
						'phone'   => sanitize_text_field( $input['phone'] ?? '' ),
						'email'   => sanitize_email( $input['email'] ?? '' ),
						'address' => sanitize_text_field( $input['address'] ?? '' ),
						'hours'   => sanitize_text_field( $input['hours'] ?? '' ),
						'notify'  => sanitize_email( $input['notify'] ?? '' ),
					);
				},
			)
		);
	}
);

function solenne_render_settings(): void {
	$fields = array(
		'phone'   => __( 'Phone', 'solenne-core' ),
		'email'   => __( 'Public email', 'solenne-core' ),
		'address' => __( 'Office address', 'solenne-core' ),
		'hours'   => __( 'Hours', 'solenne-core' ),
		'notify'  => __( 'Send viewing requests to', 'solenne-core' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Solenne settings', 'solenne-core' ); ?></h1>
		<?php if ( isset( $_GET['solenne_seeded'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Demo content imported.', 'solenne-core' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'solenne' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( $fields as $key => $label ) : ?>
					<tr>
						<th scope="row"><label for="solenne_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td><input class="regular-text" id="solenne_<?php echo esc_attr( $key ); ?>" name="solenne_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( solenne_setting( $key ) ); ?>"></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Demo content', 'solenne-core' ); ?></h2>
		<p><?php esc_html_e( 'Creates the sample residences, pages, journal posts and menu shown in the theme demo. Safe to run more than once: existing demo items are skipped.', 'solenne-core' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="solenne_seed">
			<?php wp_nonce_field( 'solenne_seed' ); ?>
			<?php submit_button( __( 'Import demo content', 'solenne-core' ), 'secondary' ); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_solenne_seed',
	static function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'solenne_seed' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'solenne-core' ) );
		}
		solenne_seed_demo();
		wp_safe_redirect( admin_url( 'options-general.php?page=solenne&solenne_seeded=1' ) );
		exit;
	}
);
