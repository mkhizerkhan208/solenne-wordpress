<?php
/**
 * Client words: crossfading quotes with progress and keyboard controls.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$items = (array) $attributes['items'];
if ( ! $items ) {
	return;
}
?>
<section <?php echo solenne_wrapper( 's-quotes', array( 'data-s-quotes' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> aria-roledescription="carousel">
	<p class="s-eyebrow"><?php esc_html_e( 'Client words', 'solenne-core' ); ?></p>
	<div class="s-quotes__stage">
		<?php foreach ( $items as $i => $q ) : ?>
			<figure class="s-quote <?php echo 0 === $i ? 'is-active' : ''; ?>" aria-hidden="<?php echo 0 === $i ? 'false' : 'true'; ?>">
				<blockquote><p><?php echo esc_html( $q['quote'] ?? '' ); ?></p></blockquote>
				<figcaption><b><?php echo esc_html( $q['name'] ?? '' ); ?></b><span><?php echo esc_html( $q['role'] ?? '' ); ?></span></figcaption>
			</figure>
		<?php endforeach; ?>
	</div>
	<div class="s-quotes__nav">
		<?php foreach ( $items as $i => $q ) : ?>
			<button type="button" class="<?php echo 0 === $i ? 'is-active' : ''; ?>" data-s-quote="<?php echo esc_attr( (string) $i ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: quote number */ __( 'Quote %d', 'solenne-core' ), $i + 1 ) ); ?>"><span></span></button>
		<?php endforeach; ?>
	</div>
</section>
