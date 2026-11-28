<?php
/**
 * Residence specifications: price, status, key figures and signature features.
 *
 * @var array    $attributes
 * @var WP_Block $block
 */

defined( 'ABSPATH' ) || exit;

$pid = solenne_block_property_id( $block );
if ( ! $pid ) {
	echo '<p class="s-empty">' . esc_html__( 'Residence specifications appear on residence pages.', 'solenne-core' ) . '</p>';
	return;
}
$d        = solenne_property_card_data( get_post( $pid ) );
$features = (array) get_post_meta( $pid, '_solenne_features', true );
$figures  = array_filter(
	array(
		__( 'Bedrooms', 'solenne-core' )  => $d['beds'] ?: '',
		__( 'Bathrooms', 'solenne-core' ) => $d['baths'] ?: '',
		__( 'Interior', 'solenne-core' )  => $d['sqft'] ? number_format( $d['sqft'] ) . ' sq ft' : '',
		__( 'Grounds', 'solenne-core' )   => solenne_meta( $pid, 'lot' ) ? solenne_meta( $pid, 'lot' ) . ' acres' : '',
		__( 'Completed', 'solenne-core' ) => solenne_meta( $pid, 'year' ),
		__( 'Architect', 'solenne-core' ) => solenne_meta( $pid, 'architect' ),
	)
);
?>
<section <?php echo solenne_wrapper( 's-specs' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="s-specs__price-row">
		<div>
			<p class="s-eyebrow"><?php echo esc_html( $d['statusLabel'] ); ?></p>
			<p class="s-specs__price"><?php echo esc_html( $d['priceLabel'] ); ?></p>
		</div>
		<a class="s-btn" href="#viewing" data-magnetic><span><?php esc_html_e( 'Request a viewing', 'solenne-core' ); ?></span><i aria-hidden="true">→</i></a>
	</div>
	<dl class="s-specs__figures">
		<?php foreach ( $figures as $label => $value ) : ?>
			<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( (string) $value ); ?></dd></div>
		<?php endforeach; ?>
	</dl>
	<?php if ( $features ) : ?>
		<div class="s-specs__features">
			<h2 class="s-specs__subhead"><?php esc_html_e( 'Signature features', 'solenne-core' ); ?></h2>
			<ul>
				<?php foreach ( $features as $f ) : ?>
					<li data-s-reveal><?php echo esc_html( $f ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
</section>
