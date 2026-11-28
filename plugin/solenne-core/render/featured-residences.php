<?php
/**
 * Horizontal, scroll-pinned showcase of featured residences.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$posts = get_posts(
	array(
		'post_type'   => 'solenne_property',
		'numberposts' => max( 1, (int) $attributes['count'] ),
		'orderby'     => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'meta_query'  => array( array( 'key' => '_solenne_status', 'value' => 'sold', 'compare' => '!=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	)
);
if ( ! $posts ) {
	echo '<p class="s-empty">' . esc_html__( 'Add residences to populate this section.', 'solenne-core' ) . '</p>';
	return;
}
?>
<section <?php echo solenne_wrapper( 's-featured', array( 'data-s-featured' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="s-featured__pin">
		<header class="s-featured__head">
			<p class="s-eyebrow"><?php esc_html_e( 'Featured', 'solenne-core' ); ?></p>
			<h2 class="s-featured__title" data-s-reveal><?php echo esc_html( $attributes['heading'] ); ?></h2>
			<div class="s-featured__progress" aria-hidden="true"><span data-s-featured-bar></span></div>
		</header>
		<div class="s-featured__track" data-s-featured-track>
			<?php foreach ( $posts as $i => $post ) : ?>
				<?php $d = solenne_property_card_data( $post ); ?>
				<a class="s-feat-card" href="<?php echo esc_url( $d['url'] ); ?>" data-cursor="View">
					<figure class="s-feat-card__media">
						<?php echo get_the_post_thumbnail( $post, 'large', array( 'loading' => $i < 2 ? 'eager' : 'lazy', 'sizes' => '(max-width: 768px) 85vw, 42vw' ) ); ?>
						<span class="s-feat-card__index"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					</figure>
					<div class="s-feat-card__body">
						<p class="s-feat-card__loc"><?php echo esc_html( $d['location'] ); ?></p>
						<h3 class="s-feat-card__title"><?php echo esc_html( $d['title'] ); ?></h3>
						<p class="s-feat-card__meta">
							<span><?php echo esc_html( $d['priceShort'] ); ?></span>
							<span><?php echo esc_html( $d['beds'] . ' bd · ' . $d['baths'] . ' ba' ); ?></span>
						</p>
					</div>
				</a>
			<?php endforeach; ?>
			<a class="s-feat-card s-feat-card--all" href="<?php echo esc_url( get_post_type_archive_link( 'solenne_property' ) ); ?>">
				<span><?php esc_html_e( 'View the full collection', 'solenne-core' ); ?></span><i aria-hidden="true">→</i>
			</a>
		</div>
	</div>
</section>
