<?php
/**
 * Private-viewing request form → REST → "Enquiries" inbox in wp-admin + email to the advisor.
 *
 * @var array    $attributes
 * @var WP_Block $block
 */

defined( 'ABSPATH' ) || exit;

$pid       = solenne_block_property_id( $block );
$residence = $pid ? get_the_title( $pid ) : '';
$min_date  = wp_date( 'Y-m-d', strtotime( '+1 day' ) );
$options   = get_posts( array( 'post_type' => 'solenne_property', 'numberposts' => 30, 'orderby' => 'title', 'order' => 'ASC' ) );
?>
<section id="viewing" <?php echo solenne_wrapper( 's-viewing' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="s-viewing__intro">
		<p class="s-eyebrow"><?php esc_html_e( 'By appointment', 'solenne-core' ); ?></p>
		<h2 class="s-viewing__title" data-s-reveal><?php echo esc_html( $attributes['heading'] ); ?></h2>
		<p><?php echo esc_html( $attributes['text'] ); ?></p>
		<ul class="s-viewing__contact">
			<li><span><?php esc_html_e( 'Telephone', 'solenne-core' ); ?></span><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', solenne_setting( 'phone' ) ) ); ?>"><?php echo esc_html( solenne_setting( 'phone' ) ); ?></a></li>
			<li><span><?php esc_html_e( 'Email', 'solenne-core' ); ?></span><a href="mailto:<?php echo esc_attr( solenne_setting( 'email' ) ); ?>"><?php echo esc_html( solenne_setting( 'email' ) ); ?></a></li>
			<li><span><?php esc_html_e( 'Hours', 'solenne-core' ); ?></span><?php echo esc_html( solenne_setting( 'hours' ) ); ?></li>
		</ul>
	</div>

	<form class="s-form" data-s-viewing novalidate>
		<div class="s-form__row">
			<label class="s-input"><input name="name" autocomplete="name" required placeholder=" "><span><?php esc_html_e( 'Full name', 'solenne-core' ); ?></span></label>
			<label class="s-input"><input name="email" type="email" autocomplete="email" required placeholder=" "><span><?php esc_html_e( 'Email', 'solenne-core' ); ?></span></label>
		</div>
		<div class="s-form__row">
			<label class="s-input"><input name="phone" type="tel" autocomplete="tel" placeholder=" "><span><?php esc_html_e( 'Telephone (optional)', 'solenne-core' ); ?></span></label>
			<?php if ( $pid ) : ?>
				<label class="s-input s-input--static"><input value="<?php echo esc_attr( $residence ); ?>" readonly tabindex="-1"><span><?php esc_html_e( 'Residence', 'solenne-core' ); ?></span></label>
				<input type="hidden" name="property" value="<?php echo esc_attr( (string) $pid ); ?>">
			<?php else : ?>
				<label class="s-input s-input--select">
					<select name="property">
						<option value=""><?php esc_html_e( 'Any residence / general', 'solenne-core' ); ?></option>
						<?php foreach ( $options as $o ) : ?>
							<option value="<?php echo esc_attr( (string) $o->ID ); ?>"><?php echo esc_html( get_the_title( $o ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<span><?php esc_html_e( 'Residence', 'solenne-core' ); ?></span>
				</label>
			<?php endif; ?>
		</div>
		<div class="s-form__row">
			<label class="s-input"><input name="date" type="date" min="<?php echo esc_attr( $min_date ); ?>" placeholder=" "><span><?php esc_html_e( 'Preferred date', 'solenne-core' ); ?></span></label>
			<fieldset class="s-chips">
				<legend><?php esc_html_e( 'Time of day', 'solenne-core' ); ?></legend>
				<?php foreach ( array( 'Morning', 'Afternoon', 'Evening' ) as $i => $slot ) : ?>
					<label><input type="radio" name="time" value="<?php echo esc_attr( $slot ); ?>" <?php checked( 0, $i ); ?>><span><?php echo esc_html( $slot ); ?></span></label>
				<?php endforeach; ?>
			</fieldset>
		</div>
		<label class="s-input s-input--area"><textarea name="message" rows="3" placeholder=" "></textarea><span><?php esc_html_e( 'Anything we should know?', 'solenne-core' ); ?></span></label>
		<label class="s-hp" aria-hidden="true">Company<input name="company" tabindex="-1" autocomplete="off"></label>
		<div class="s-form__foot">
			<button class="s-btn" type="submit" data-magnetic><span><?php esc_html_e( 'Request viewing', 'solenne-core' ); ?></span><i aria-hidden="true">→</i></button>
			<p class="s-form__status" role="status" data-s-status></p>
		</div>
	</form>
</section>
