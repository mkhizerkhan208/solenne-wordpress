<?php
/**
 * Title: Home — journal + closing image
 * Slug: solenne/home-journal
 * Categories: solenne
 * Inserter: true
 */
?>
<!-- wp:group {"align":"full","className":"s-journal","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull s-journal" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--70)">
	<!-- wp:group {"align":"wide","layout":{"type":"flex","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:heading {"className":"is-style-reveal","fontSize":"x-large"} -->
		<h2 class="wp-block-heading is-style-reveal has-x-large-font-size">From the <em>journal</em></h2>
		<!-- /wp:heading -->
		<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"className":"is-style-ghost"} --><div class="wp-block-button is-style-ghost"><a class="wp-block-button__link wp-element-button" href="/journal/">All stories</a></div><!-- /wp:button --></div><!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->
	<!-- wp:query {"queryId":7,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false},"align":"wide","className":"s-posts"} -->
	<div class="wp-block-query alignwide s-posts">
		<!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->
			<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"4/3","className":"s-post__img"} /-->
			<!-- wp:post-terms {"term":"category","className":"is-style-eyebrow s-post__cat"} /-->
			<!-- wp:post-title {"isLink":true,"level":3,"className":"s-post__title"} /-->
			<!-- wp:post-excerpt {"excerptLength":22,"className":"s-muted"} /-->
		<!-- /wp:post-template -->
	</div>
	<!-- /wp:query -->
</div>
<!-- /wp:group -->

<!-- wp:cover {"url":"<?php echo esc_url( get_theme_file_uri( 'assets/img/u20.webp' ) ); ?>","dimRatio":50,"overlayColor":"ink","minHeight":92,"minHeightUnit":"vh","contentPosition":"bottom left","align":"full","className":"s-closing"} -->
<div class="wp-block-cover alignfull has-custom-content-position is-position-bottom-left s-closing" style="min-height:92vh"><span aria-hidden="true" class="wp-block-cover__background has-ink-background-color has-background-dim-50 has-background-dim"></span><img class="wp-block-cover__image-background" alt="" src="<?php echo esc_url( get_theme_file_uri( 'assets/img/u20.webp' ) ); ?>" data-object-fit="cover"/><div class="wp-block-cover__inner-container">
	<!-- wp:paragraph {"className":"is-style-eyebrow"} --><p class="is-style-eyebrow">Off-market</p><!-- /wp:paragraph -->
	<!-- wp:heading {"className":"is-style-reveal","fontSize":"huge"} -->
	<h2 class="wp-block-heading is-style-reveal has-huge-font-size">Some homes are <em>never listed.</em></h2>
	<!-- /wp:heading -->
	<!-- wp:paragraph {"style":{"layout":{"selfStretch":"fit"}},"className":"s-closing__text"} -->
	<p class="s-closing__text">Register privately and we will introduce you to residences before, or instead of, a public launch.</p>
	<!-- /wp:paragraph -->
	<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"className":"s-btn-light"} --><div class="wp-block-button s-btn-light"><a class="wp-block-button__link wp-element-button" href="/contact/">Register privately</a></div><!-- /wp:button --></div><!-- /wp:buttons -->
</div></div>
<!-- /wp:cover -->
