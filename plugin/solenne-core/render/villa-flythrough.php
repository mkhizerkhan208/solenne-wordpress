<?php
/**
 * Real-time 3D fly-through of a residence (model built in Blender, rendered with Three.js).
 * Scroll drives the camera from an aerial approach, over the pool, through the glass and into the living room,
 * while the light moves from golden hour to night.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$model = $attributes['model'] ?: get_theme_file_uri( 'assets/models/villa.glb' );
wp_enqueue_script_module( 'solenne-villa' );

$chapters = array(
	array( '01', __( 'Arrival', 'solenne-core' ), __( 'Bel Air at golden hour. Two volumes of glass and oak set into old trees.', 'solenne-core' ) ),
	array( '02', __( 'The water', 'solenne-core' ), __( 'Sixty feet of still water, level with the terrace and the horizon.', 'solenne-core' ) ),
	array( '03', __( 'Through the glass', 'solenne-core' ), __( 'Walls that disappear. The living pavilion opens on three sides.', 'solenne-core' ) ),
	array( '04', __( 'Evening', 'solenne-core' ), __( 'The fire is lit, the kitchen glows. The house changes with the light.', 'solenne-core' ) ),
);
?>
<section <?php echo solenne_wrapper( 's-villa', array( 'data-s-villa' => esc_url( $model ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="s-villa__sticky">
		<canvas class="s-villa__canvas" aria-label="<?php esc_attr_e( 'Interactive 3D fly-through of The Glasshouse', 'solenne-core' ); ?>" role="img"></canvas>
		<div class="s-villa__vignette" aria-hidden="true"></div>
		<div class="s-villa__loader" data-s-villa-loader><span><?php esc_html_e( 'Building the house', 'solenne-core' ); ?></span><i><b data-s-villa-progress></b></i></div>
		<header class="s-villa__head">
			<p class="s-eyebrow"><?php echo esc_html( $attributes['eyebrow'] ); ?></p>
			<h2 class="s-villa__title"><?php echo esc_html( $attributes['heading'] ); ?></h2>
		</header>
		<ol class="s-villa__chapters">
			<?php foreach ( $chapters as $i => $c ) : ?>
				<li class="s-villa__chapter" data-chapter="<?php echo (int) $i; ?>">
					<span class="s-villa__num"><?php echo esc_html( $c[0] ); ?></span>
					<h3><?php echo esc_html( $c[1] ); ?></h3>
					<p><?php echo esc_html( $c[2] ); ?></p>
				</li>
			<?php endforeach; ?>
		</ol>
		<div class="s-villa__rail" aria-hidden="true"><span data-s-villa-bar></span></div>
		<p class="s-villa__credit"><?php esc_html_e( 'Real-time 3D · modelled in Blender', 'solenne-core' ); ?></p>
	</div>
</section>
