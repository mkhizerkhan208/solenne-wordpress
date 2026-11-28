<?php
/**
 * Mortgage calculator. Uses the residence's price on residence pages; the block's default elsewhere.
 *
 * @var array    $attributes
 * @var WP_Block $block
 */

defined( 'ABSPATH' ) || exit;

$pid   = solenne_block_property_id( $block );
$price = $pid ? (int) solenne_meta( $pid, 'price', 0 ) : 0;
$price = $price ?: (int) $attributes['price'];
$rate  = (float) $attributes['rate'];
?>
<section <?php echo solenne_wrapper( 's-calc', array( 'data-s-calc' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="s-calc__intro">
		<p class="s-eyebrow"><?php esc_html_e( 'Financing', 'solenne-core' ); ?></p>
		<h2 class="s-calc__title"><?php esc_html_e( 'Estimate your monthly payment', 'solenne-core' ); ?></h2>
		<p class="s-calc__note"><?php esc_html_e( 'An illustration only. Our private-banking partners can structure jumbo financing tailored to you.', 'solenne-core' ); ?></p>
	</div>
	<form class="s-calc__form" onsubmit="return false">
		<label class="s-range">
			<span><?php esc_html_e( 'Purchase price', 'solenne-core' ); ?> <output data-out="price"></output></span>
			<input type="range" name="price" min="1000000" max="<?php echo esc_attr( (string) max( 40000000, $price * 2 ) ); ?>" step="50000" value="<?php echo esc_attr( (string) $price ); ?>">
		</label>
		<label class="s-range">
			<span><?php esc_html_e( 'Down payment', 'solenne-core' ); ?> <output data-out="down"></output></span>
			<input type="range" name="down" min="10" max="80" step="1" value="30">
		</label>
		<label class="s-range">
			<span><?php esc_html_e( 'Interest rate', 'solenne-core' ); ?> <output data-out="rate"></output></span>
			<input type="range" name="rate" min="2" max="10" step="0.05" value="<?php echo esc_attr( (string) $rate ); ?>">
		</label>
		<fieldset class="s-segment">
			<legend><?php esc_html_e( 'Term', 'solenne-core' ); ?></legend>
			<label><input type="radio" name="term" value="15"> 15 yr</label>
			<label><input type="radio" name="term" value="30" checked> 30 yr</label>
		</fieldset>
	</form>
	<div class="s-calc__result">
		<p class="s-calc__label"><?php esc_html_e( 'Estimated monthly', 'solenne-core' ); ?></p>
		<p class="s-calc__monthly" data-out="monthly">—</p>
		<div class="s-calc__bar" aria-hidden="true"><span data-bar="principal"></span><span data-bar="interest"></span></div>
		<dl class="s-calc__breakdown">
			<div><dt><?php esc_html_e( 'Loan amount', 'solenne-core' ); ?></dt><dd data-out="loan">—</dd></div>
			<div><dt><?php esc_html_e( 'Total interest', 'solenne-core' ); ?></dt><dd data-out="interest">—</dd></div>
		</dl>
	</div>
</section>
