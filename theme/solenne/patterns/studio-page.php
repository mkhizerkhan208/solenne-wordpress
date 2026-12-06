<?php
/**
 * Title: Page — The Studio
 * Slug: solenne/studio-page
 * Categories: solenne
 * Inserter: true
 */
?>
<!-- wp:group {"align":"wide","className":"s-pagehead","style":{"spacing":{"padding":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide s-pagehead">
	<!-- wp:paragraph {"className":"is-style-eyebrow"} --><p class="is-style-eyebrow">The Studio</p><!-- /wp:paragraph -->
	<!-- wp:heading {"level":1,"className":"is-style-reveal","fontSize":"huge"} -->
	<h1 class="wp-block-heading is-style-reveal has-huge-font-size">Fewer homes. <em>Closer attention.</em></h1>
	<!-- /wp:heading -->
</div>
<!-- /wp:group -->

<!-- wp:image {"align":"full","aspectRatio":"21/9","scale":"cover","sizeSlug":"full","className":"is-style-parallax"} -->
<figure class="wp-block-image alignfull size-full is-style-parallax"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/u13.webp' ) ); ?>" alt="Sunlit family room with sea views" style="aspect-ratio:21/9;object-fit:cover"/></figure>
<!-- /wp:image -->

<!-- wp:columns {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"},"blockGap":{"left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns alignwide" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:column {"width":"40%"} -->
	<div class="wp-block-column" style="flex-basis:40%">
		<!-- wp:paragraph {"className":"is-style-eyebrow"} --><p class="is-style-eyebrow">Our approach</p><!-- /wp:paragraph -->
		<!-- wp:heading {"className":"is-style-reveal","fontSize":"x-large"} --><h2 class="wp-block-heading is-style-reveal has-x-large-font-size">A small team, by design.</h2><!-- /wp:heading -->
	</div>
	<!-- /wp:column -->
	<!-- wp:column -->
	<div class="wp-block-column">
		<!-- wp:paragraph {"className":"s-lede"} --><p class="s-lede">Solenne was founded on a simple belief: that the most important homes deserve an advisor who has walked every room, knows every neighbour and answers the phone at nine at night.</p><!-- /wp:paragraph -->
		<!-- wp:paragraph --><p>We take on fewer than thirty instructions a year. Each is handled by a partner and a single client advisor from first conversation to keys. Our photographers, filmmakers and stylists are the same people every time, so the work is consistent and the details are never lost.</p><!-- /wp:paragraph -->
		<!-- wp:paragraph --><p>This is a fictional studio, created as a demonstration of what a premium WordPress site for a real-estate brand can do.</p><!-- /wp:paragraph -->
	</div>
	<!-- /wp:column -->
</div>
<!-- /wp:columns -->

<!-- wp:solenne/stats {"align":"wide"} /-->

<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"},"margin":{"top":"var:preset|spacing|60"}}},"backgroundColor":"ink","textColor":"ivory","layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull has-ivory-color has-ink-background-color has-text-color has-background" style="margin-top:var(--wp--preset--spacing--60);padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:solenne/testimonials {"align":"wide"} /-->
</div>
<!-- /wp:group -->
