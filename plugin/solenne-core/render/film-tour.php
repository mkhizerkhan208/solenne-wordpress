<?php
/**
 * Film tour: real cinematic footage of a Los Angeles residence, one scene per scroll step.
 * Scenes crossfade on a pinned full-screen stage; only the scene on screen is loaded and playing.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$scenes = array(
	array( 's01', __( 'Arrival', 'solenne-core' ), __( 'Beverly Hills, from the air. Ten acres of ridge, lawn and glass.', 'solenne-core' ) ),
	array( 's02', __( 'The hillside', 'solenne-core' ), __( 'Terraces stepped into the canyon, every level facing the light.', 'solenne-core' ) ),
	array( 's03', __( 'On the ridge', 'solenne-core' ), __( 'A glass pavilion at golden hour, the city somewhere below the haze.', 'solenne-core' ) ),
	array( 's04', __( 'The living pavilion', 'solenne-core' ), __( 'Double-height glass on three sides. Walls that simply disappear.', 'solenne-core' ) ),
	array( 's05', __( 'The great room', 'solenne-core' ), __( 'Oak beams, linen and stone, built for long evenings with family.', 'solenne-core' ) ),
	array( 's06', __( 'The kitchen', 'solenne-core' ), __( 'A single slab of Calacatta and a scullery behind it for the real work.', 'solenne-core' ) ),
	array( 's07', __( 'Principal suite', 'solenne-core' ), __( 'Morning light, the canopy outside, nothing else.', 'solenne-core' ) ),
	array( 's08', __( 'The bath', 'solenne-core' ), __( 'A freestanding tub beneath a porthole window. Quiet, by design.', 'solenne-core' ) ),
	array( 's09', __( 'Evening', 'solenne-core' ), __( 'The lounge opens to the pool as the sun goes down.', 'solenne-core' ) ),
	array( 's10', __( 'The coast', 'solenne-core' ), __( 'Twenty minutes west, Malibu. We represent homes there too.', 'solenne-core' ) ),
);
$n = count( $scenes );
?>
<section <?php echo solenne_wrapper( 's-film', array( 'data-s-film' => '', 'style' => '--scenes:' . $n ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="s-film__sticky">
		<div class="s-film__stage">
			<?php foreach ( $scenes as $i => $s ) : ?>
				<?php $base = get_theme_file_uri( 'assets/video/' . $s[0] ); ?>
				<video class="s-film__clip <?php echo 0 === $i ? 'is-active' : ''; ?>" muted loop playsinline preload="none"
					poster="<?php echo esc_url( $base . '.webp' ); ?>" data-src="<?php echo esc_url( $base . '.mp4' ); ?>" aria-hidden="true"></video>
			<?php endforeach; ?>
			<div class="s-film__shade" aria-hidden="true"></div>
		</div>

		<header class="s-film__head">
			<p class="s-eyebrow"><?php echo esc_html( $attributes['eyebrow'] ); ?></p>
			<h2 class="s-film__title"><?php echo esc_html( $attributes['heading'] ); ?></h2>
		</header>

		<div class="s-film__captions" aria-live="polite">
			<?php foreach ( $scenes as $i => $s ) : ?>
				<div class="s-film__cap <?php echo 0 === $i ? 'is-active' : ''; ?>" data-scene="<?php echo (int) $i; ?>">
					<span class="s-film__num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) . ' / ' . str_pad( (string) $n, 2, '0', STR_PAD_LEFT ) ); ?></span>
					<h3><?php echo esc_html( $s[1] ); ?></h3>
					<p><?php echo esc_html( $s[2] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>

		<ol class="s-film__rail" aria-hidden="true">
			<?php foreach ( $scenes as $i => $s ) : ?>
				<li class="<?php echo 0 === $i ? 'is-active' : ''; ?>"><span></span><em><?php echo esc_html( $s[1] ); ?></em></li>
			<?php endforeach; ?>
		</ol>
		<p class="s-film__credit"><?php esc_html_e( 'Film · Los Angeles', 'solenne-core' ); ?></p>
	</div>
</section>
