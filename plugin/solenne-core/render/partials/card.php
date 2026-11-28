<?php
/**
 * Residence card. Mirrored in assets/blocks-view.js (cardHTML) so client-side results look identical.
 *
 * @var array $d Output of solenne_property_card_data().
 */

defined( 'ABSPATH' ) || exit;
?>
<article class="s-card" data-id="<?php echo esc_attr( (string) $d['id'] ); ?>">
	<a class="s-card__link" href="<?php echo esc_url( $d['url'] ); ?>" data-cursor="View">
		<figure class="s-card__media">
			<?php if ( $d['image'] ) : ?>
				<img src="<?php echo esc_url( $d['image'] ); ?>" srcset="<?php echo esc_attr( $d['imageSrcset'] ); ?>" sizes="(max-width: 700px) 92vw, (max-width: 1100px) 46vw, 31vw" alt="<?php echo esc_attr( $d['imageAlt'] ?: $d['title'] ); ?>" loading="lazy" decoding="async">
			<?php endif; ?>
			<?php if ( 'available' !== $d['status'] ) : ?>
				<span class="s-badge s-badge--<?php echo esc_attr( $d['status'] ); ?>"><?php echo esc_html( $d['statusLabel'] ); ?></span>
			<?php endif; ?>
		</figure>
		<div class="s-card__body">
			<p class="s-card__loc"><?php echo esc_html( $d['location'] . ( $d['type'] ? ' · ' . $d['type'] : '' ) ); ?></p>
			<h3 class="s-card__title"><?php echo esc_html( $d['title'] ); ?></h3>
			<p class="s-card__specs"><span><?php echo esc_html( (string) $d['beds'] ); ?> bd</span><span><?php echo esc_html( (string) $d['baths'] ); ?> ba</span><span><?php echo esc_html( number_format( $d['sqft'] ) ); ?> sq ft</span></p>
			<p class="s-card__price"><?php echo esc_html( $d['priceLabel'] ); ?></p>
		</div>
	</a>
</article>
