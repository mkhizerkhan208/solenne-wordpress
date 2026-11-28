<?php
/**
 * Live residence explorer: filters update results and the map without a page reload (REST),
 * the first page is rendered on the server for SEO and no-JS visitors.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$per_page  = max( 3, (int) $attributes['perPage'] );
$locations = get_terms( array( 'taxonomy' => 'solenne_location', 'hide_empty' => true ) );
$types     = get_terms( array( 'taxonomy' => 'solenne_type', 'hide_empty' => true ) );
$req      = new WP_REST_Request( 'GET', '/solenne/v1/residences' );
$req->set_query_params( array( 'per_page' => $per_page ) );
$data      = rest_get_server()->response_to_data( rest_do_request( $req ), false );
$items     = $data['items'] ?? array();
$prices    = array(
	''         => __( 'Any price', 'solenne-core' ),
	'0-5'      => __( 'Up to $5M', 'solenne-core' ),
	'5-10'     => '$5M – $10M',
	'10-20'    => '$10M – $20M',
	'20-'      => __( '$20M +', 'solenne-core' ),
);
?>
<section <?php echo solenne_wrapper( 's-explorer', array( 'data-s-explorer' => '', 'data-per-page' => (string) $per_page ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<form class="s-filters" data-s-filters role="search" aria-label="<?php esc_attr_e( 'Filter residences', 'solenne-core' ); ?>">
		<label class="s-field">
			<span><?php esc_html_e( 'Location', 'solenne-core' ); ?></span>
			<select name="location">
				<option value=""><?php esc_html_e( 'All locations', 'solenne-core' ); ?></option>
				<?php foreach ( (array) $locations as $t ) : ?>
					<option value="<?php echo esc_attr( $t->slug ); ?>"><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="s-field">
			<span><?php esc_html_e( 'Residence', 'solenne-core' ); ?></span>
			<select name="type">
				<option value=""><?php esc_html_e( 'All types', 'solenne-core' ); ?></option>
				<?php foreach ( (array) $types as $t ) : ?>
					<option value="<?php echo esc_attr( $t->slug ); ?>"><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="s-field">
			<span><?php esc_html_e( 'Price', 'solenne-core' ); ?></span>
			<select name="price">
				<?php foreach ( $prices as $val => $label ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="s-field">
			<span><?php esc_html_e( 'Bedrooms', 'solenne-core' ); ?></span>
			<select name="beds">
				<option value=""><?php esc_html_e( 'Any', 'solenne-core' ); ?></option>
				<?php foreach ( array( 3, 4, 5, 6 ) as $b ) : ?>
					<option value="<?php echo esc_attr( (string) $b ); ?>"><?php echo esc_html( $b . '+' ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="s-field">
			<span><?php esc_html_e( 'Sort', 'solenne-core' ); ?></span>
			<select name="sort">
				<option value="featured"><?php esc_html_e( 'Featured', 'solenne-core' ); ?></option>
				<option value="price-desc"><?php esc_html_e( 'Price: high to low', 'solenne-core' ); ?></option>
				<option value="price-asc"><?php esc_html_e( 'Price: low to high', 'solenne-core' ); ?></option>
				<option value="size-desc"><?php esc_html_e( 'Largest first', 'solenne-core' ); ?></option>
			</select>
		</label>
		<button class="s-filters__reset" type="reset"><?php esc_html_e( 'Reset', 'solenne-core' ); ?></button>
	</form>

	<div class="s-explorer__bar">
		<p class="s-explorer__count" aria-live="polite" data-s-count>
			<?php
			/* translators: %d: number of residences */
			printf( esc_html( _n( '%d residence', '%d residences', (int) ( $data['total'] ?? 0 ), 'solenne-core' ) ), (int) ( $data['total'] ?? 0 ) );
			?>
		</p>
		<?php if ( $attributes['showMap'] ) : ?>
			<div class="s-toggle" role="group" aria-label="<?php esc_attr_e( 'View', 'solenne-core' ); ?>">
				<button type="button" aria-pressed="true" data-s-view="grid"><?php esc_html_e( 'Grid', 'solenne-core' ); ?></button>
				<button type="button" aria-pressed="false" data-s-view="map"><?php esc_html_e( 'Map', 'solenne-core' ); ?></button>
			</div>
		<?php endif; ?>
	</div>

	<div class="s-explorer__stage" data-s-stage="grid">
		<div class="s-grid" data-s-grid>
			<?php foreach ( $items as $d ) : ?>
				<?php include SOLENNE_CORE_DIR . 'render/partials/card.php'; ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $attributes['showMap'] ) : ?>
			<div class="s-explorer__map" data-s-map aria-label="<?php esc_attr_e( 'Map of residences', 'solenne-core' ); ?>"></div>
		<?php endif; ?>
	</div>

	<div class="s-explorer__more">
		<button class="s-btn s-btn--ghost" type="button" data-s-more <?php echo ( ( $data['pages'] ?? 1 ) > 1 ) ? '' : 'hidden'; ?>><span><?php esc_html_e( 'Load more residences', 'solenne-core' ); ?></span></button>
	</div>
	<script type="application/json" data-s-initial><?php echo wp_json_encode( $data ); ?></script>
</section>
