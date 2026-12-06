<?php
/**
 * Cinematic hero: framed image that opens to full-bleed as you scroll, with a line-by-line headline reveal.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$image = $attributes['image'] ?: solenne_theme_img( 'u07.webp' );
$words = preg_split( '/\s+/', trim( (string) $attributes['heading'] ) );
?>
<section <?php echo solenne_wrapper( 's-hero', array( 'data-s-hero' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="s-hero__sticky">
		<div class="s-hero__frame" data-s-hero-frame>
			<?php if ( ! empty( $attributes['useVideo'] ) && file_exists( get_theme_file_path( 'assets/video/s01.mp4' ) ) ) : ?>
				<link rel="preload" as="image" href="<?php echo esc_url( get_theme_file_uri( 'assets/video/s01.webp' ) ); ?>" fetchpriority="high">
				<?php // The poster paints first; the film is attached after the page has loaded (blocks-view.js). ?>
				<video class="s-hero__img" data-src="<?php echo esc_url( get_theme_file_uri( 'assets/video/s01.mp4' ) ); ?>" poster="<?php echo esc_url( get_theme_file_uri( 'assets/video/s01.webp' ) ); ?>" muted loop playsinline preload="none" aria-hidden="true" data-s-hero-img></video>
			<?php else : ?>
				<img class="s-hero__img" src="<?php echo esc_url( $image ); ?>" alt="" fetchpriority="high" decoding="async" data-s-hero-img>
			<?php endif; ?>
			<div class="s-hero__shade"></div>
		</div>
		<div class="s-hero__content">
			<?php if ( $attributes['eyebrow'] ) : ?>
				<p class="s-eyebrow s-hero__eyebrow" data-s-fade><?php echo esc_html( $attributes['eyebrow'] ); ?></p>
			<?php endif; ?>
			<h1 class="s-hero__title" aria-label="<?php echo esc_attr( $attributes['heading'] ); ?>">
				<?php foreach ( $words as $i => $word ) : ?>
					<span class="s-word" aria-hidden="true"><span style="--i:<?php echo (int) $i; ?>"><?php echo esc_html( $word ); ?></span></span>
				<?php endforeach; ?>
			</h1>
			<div class="s-hero__foot" data-s-fade>
				<p class="s-hero__text"><?php echo esc_html( $attributes['text'] ); ?></p>
				<?php if ( $attributes['ctaText'] ) : ?>
					<a class="s-btn s-btn--light" data-magnetic href="<?php echo esc_url( home_url( $attributes['ctaUrl'] ) ); ?>"><span><?php echo esc_html( $attributes['ctaText'] ); ?></span><i aria-hidden="true">→</i></a>
				<?php endif; ?>
			</div>
		</div>
		<div class="s-hero__scroll" aria-hidden="true"><span></span><?php esc_html_e( 'Scroll', 'solenne-core' ); ?></div>
	</div>
</section>
