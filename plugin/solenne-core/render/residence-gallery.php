<?php
/**
 * Residence gallery: editorial mosaic that opens a full-screen, keyboard-navigable lightbox.
 *
 * @var array    $attributes
 * @var WP_Block $block
 */

defined( 'ABSPATH' ) || exit;

$pid = solenne_block_property_id( $block );
$ids = $pid ? solenne_gallery_ids( $pid ) : array();
if ( ! $ids ) {
	echo '<p class="s-empty">' . esc_html__( 'Add a featured image and gallery images to this residence.', 'solenne-core' ) . '</p>';
	return;
}
$total = count( $ids );
?>
<section <?php echo solenne_wrapper( 's-gallery', array( 'data-s-gallery' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="s-gallery__mosaic s-gallery__mosaic--<?php echo esc_attr( (string) min( $total, 5 ) ); ?>">
		<?php foreach ( array_slice( $ids, 0, 5 ) as $i => $id ) : ?>
			<button class="s-gallery__item" type="button" data-s-open="<?php echo esc_attr( (string) $i ); ?>" data-cursor="Open">
				<?php echo wp_get_attachment_image( $id, 0 === $i ? 'solenne-wide' : 'large', false, array( 'loading' => 0 === $i ? 'eager' : 'lazy' ) ); ?>
				<?php if ( 4 === $i && $total > 5 ) : ?>
					<span class="s-gallery__more">+<?php echo esc_html( (string) ( $total - 5 ) ); ?></span>
				<?php endif; ?>
			</button>
		<?php endforeach; ?>
	</div>
	<button class="s-btn s-btn--ghost s-gallery__all" type="button" data-s-open="0">
		<?php
		/* translators: %d: number of photographs */
		printf( esc_html__( 'View all %d photographs', 'solenne-core' ), (int) $total );
		?>
	</button>

	<dialog class="s-lightbox" data-s-lightbox aria-label="<?php esc_attr_e( 'Photographs', 'solenne-core' ); ?>">
		<div class="s-lightbox__stage">
			<?php foreach ( $ids as $i => $id ) : ?>
				<figure class="s-lightbox__slide" data-index="<?php echo esc_attr( (string) $i ); ?>" <?php echo $i ? 'hidden' : ''; ?>>
					<?php echo wp_get_attachment_image( $id, 'full', false, array( 'loading' => 'lazy', 'sizes' => '100vw' ) ); ?>
				</figure>
			<?php endforeach; ?>
		</div>
		<div class="s-lightbox__ui">
			<span class="s-lightbox__count" data-s-lb-count>1 / <?php echo esc_html( (string) $total ); ?></span>
			<button type="button" class="s-lightbox__btn" data-s-lb="prev" aria-label="<?php esc_attr_e( 'Previous', 'solenne-core' ); ?>">←</button>
			<button type="button" class="s-lightbox__btn" data-s-lb="next" aria-label="<?php esc_attr_e( 'Next', 'solenne-core' ); ?>">→</button>
			<button type="button" class="s-lightbox__btn" data-s-lb="close" aria-label="<?php esc_attr_e( 'Close', 'solenne-core' ); ?>">✕</button>
		</div>
	</dialog>
</section>
