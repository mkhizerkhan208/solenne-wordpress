<?php
/**
 * Location map for one residence, with the other residences in the collection as quiet markers.
 *
 * @var array    $attributes
 * @var WP_Block $block
 */

defined( 'ABSPATH' ) || exit;

$pid = solenne_block_property_id( $block );
if ( ! $pid || ! solenne_meta( $pid, 'lat' ) ) {
	echo '<p class="s-empty">' . esc_html__( 'Add a latitude and longitude to show the map.', 'solenne-core' ) . '</p>';
	return;
}
$points = array_map(
	static function ( WP_Post $p ) use ( $pid ) {
		$d            = solenne_property_card_data( $p );
		$d['current'] = $p->ID === $pid;
		return $d;
	},
	get_posts( array( 'post_type' => 'solenne_property', 'numberposts' => 30 ) )
);
?>
<section <?php echo solenne_wrapper( 's-locmap' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="s-locmap__head">
		<p class="s-eyebrow"><?php esc_html_e( 'Location', 'solenne-core' ); ?></p>
		<p class="s-locmap__address"><?php echo esc_html( solenne_meta( $pid, 'address' ) ); ?></p>
		<p class="s-locmap__note"><?php esc_html_e( 'Exact address shared with qualified buyers after a viewing is confirmed.', 'solenne-core' ); ?></p>
	</div>
	<div class="s-locmap__map" data-s-locmap data-points="<?php echo esc_attr( wp_json_encode( $points ) ); ?>"></div>
</section>
