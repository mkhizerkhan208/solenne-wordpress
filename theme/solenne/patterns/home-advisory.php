<?php
/**
 * Title: Home — advisory (image + services)
 * Slug: solenne/home-advisory
 * Categories: solenne
 * Inserter: true
 */
?>
<!-- wp:group {"align":"full","className":"s-advisory","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull s-advisory" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
	<div class="wp-block-columns alignwide">
		<!-- wp:column {"width":"46%","className":"s-advisory__media"} -->
		<div class="wp-block-column s-advisory__media" style="flex-basis:46%">
			<!-- wp:image {"aspectRatio":"4/5","scale":"cover","sizeSlug":"large","className":"is-style-parallax"} -->
			<figure class="wp-block-image size-large is-style-parallax"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/u19.webp' ) ); ?>" alt="Infinity pool above the ocean" style="aspect-ratio:4/5;object-fit:cover"/></figure>
			<!-- /wp:image -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"className":"s-advisory__copy"} -->
		<div class="wp-block-column s-advisory__copy">
			<!-- wp:paragraph {"className":"is-style-eyebrow"} --><p class="is-style-eyebrow">Advisory</p><!-- /wp:paragraph -->
			<!-- wp:heading {"className":"is-style-reveal","fontSize":"x-large"} -->
			<h2 class="wp-block-heading is-style-reveal has-x-large-font-size">Three ways we work, <em>one standard.</em></h2>
			<!-- /wp:heading -->
			<!-- wp:group {"className":"s-services","layout":{"type":"default"}} -->
			<div class="wp-block-group s-services">
				<!-- wp:group {"className":"s-service","layout":{"type":"default"}} -->
				<div class="wp-block-group s-service">
					<!-- wp:paragraph {"className":"s-service__num"} --><p class="s-service__num">01</p><!-- /wp:paragraph -->
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Private acquisition</h3><!-- /wp:heading -->
					<!-- wp:paragraph --><p>We search the whole market, including homes that never reach a portal, and present only what truly fits your brief.</p><!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
				<!-- wp:group {"className":"s-service","layout":{"type":"default"}} -->
				<div class="wp-block-group s-service">
					<!-- wp:paragraph {"className":"s-service__num"} --><p class="s-service__num">02</p><!-- /wp:paragraph -->
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Discreet sale</h3><!-- /wp:heading -->
					<!-- wp:paragraph --><p>Film, photography and a private-buyer campaign, with an off-market option when privacy matters more than reach.</p><!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
				<!-- wp:group {"className":"s-service","layout":{"type":"default"}} -->
				<div class="wp-block-group s-service">
					<!-- wp:paragraph {"className":"s-service__num"} --><p class="s-service__num">03</p><!-- /wp:paragraph -->
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Development advisory</h3><!-- /wp:heading -->
					<!-- wp:paragraph --><p>From land to launch, we help architects and developers shape homes for the buyers we meet every week.</p><!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
