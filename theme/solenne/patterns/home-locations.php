<?php
/**
 * Title: Home — locations
 * Slug: solenne/home-locations
 * Categories: solenne
 * Inserter: true
 */

$places = array(
	array( 'Malibu', 'malibu', 'u01.webp', 'Ocean-front and canyon' ),
	array( 'Bel Air', 'bel-air', 'u07.webp', 'Architectural estates' ),
	array( 'Montecito', 'montecito', 'u03.webp', 'Gardens and mountains' ),
	array( 'Beverly Hills', 'beverly-hills', 'u08.webp', 'Single-level pavilions' ),
);
?>
<!-- wp:group {"align":"full","className":"s-places","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"ivory","layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull s-places has-ivory-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:group {"align":"wide","layout":{"type":"flex","justifyContent":"space-between","verticalAlignment":"bottom","flexWrap":"wrap"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:heading {"className":"is-style-reveal","fontSize":"x-large"} -->
		<h2 class="wp-block-heading is-style-reveal has-x-large-font-size">Where we <em>work</em></h2>
		<!-- /wp:heading -->
		<!-- wp:paragraph {"className":"s-muted","style":{"layout":{"selfStretch":"fixed","flexSize":"380px"}}} -->
		<p class="s-muted">From the coast to the canyons and the desert, every community we work in is known street by street.</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
	<!-- wp:html -->
	<div class="s-places__grid alignwide">
		<?php foreach ( $places as $i => $p ) : ?>
			<a class="s-place" href="<?php echo esc_url( home_url( '/residences/?location=' . $p[1] ) ); ?>" data-cursor="Explore">
				<span class="s-place__img"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/' . $p[2] ) ); ?>" alt="" loading="lazy"></span>
				<span class="s-place__num">0<?php echo (int) $i + 1; ?></span>
				<span class="s-place__name"><?php echo esc_html( $p[0] ); ?></span>
				<span class="s-place__note"><?php echo esc_html( $p[3] ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
	<!-- /wp:html -->
</div>
<!-- /wp:group -->
