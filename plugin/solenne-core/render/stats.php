<?php
/**
 * Animated counters.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;
?>
<section <?php echo solenne_wrapper( 's-stats' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php foreach ( (array) $attributes['items'] as $item ) : ?>
		<?php $value = (float) ( $item['value'] ?? 0 ); ?>
		<div class="s-stat" data-s-reveal>
			<p class="s-stat__value">
				<span><?php echo esc_html( $item['prefix'] ?? '' ); ?></span><span data-s-count-to="<?php echo esc_attr( (string) $value ); ?>" data-decimals="<?php echo esc_attr( floor( $value ) == $value ? '0' : '1' ); ?>"><?php echo esc_html( (string) $value ); ?></span><span><?php echo esc_html( $item['suffix'] ?? '' ); ?></span>
			</p>
			<p class="s-stat__label"><?php echo esc_html( $item['label'] ?? '' ); ?></p>
		</div>
	<?php endforeach; ?>
</section>
