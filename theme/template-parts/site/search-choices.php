<?php
/**
 * Choice of section and days in the search form.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_section = (int) get_query_var( 'cat' );
?>
<div class="pressylo-daily-search-choices">
	<label>
		<?php esc_html_e( 'Section', 'pressylo-daily' ); ?>
		<select name="cat">
			<option value=""><?php esc_html_e( 'All', 'pressylo-daily' ); ?></option>
			<?php foreach ( pressylo_daily_get_sections( 40 ) as $pressylo_daily_one ) : ?>
				<option value="<?php echo esc_attr( (string) $pressylo_daily_one['id'] ); ?>"<?php selected( $pressylo_daily_section, $pressylo_daily_one['id'] ); ?>><?php echo esc_html( $pressylo_daily_one['name'] ); ?></option>
			<?php endforeach; ?>
		</select>
	</label>
	<?php
	foreach ( array(
		'from_day'  => __( 'From', 'pressylo-daily' ),
		'until_day' => __( 'Until', 'pressylo-daily' ),
	) as $pressylo_daily_name => $pressylo_daily_label ) :
		?>
		<label>
			<?php echo esc_html( $pressylo_daily_label ); ?>
			<input type="date" name="<?php echo esc_attr( $pressylo_daily_name ); ?>" value="<?php echo esc_attr( pressylo_daily_read_search_day( $pressylo_daily_name ) ); ?>" max="<?php echo esc_attr( (string) wp_date( 'Y-m-d' ) ); ?>">
		</label>
	<?php endforeach; ?>
</div>
