<?php
/**
 * Choice of section and year in the search form.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_section = (int) get_query_var( 'cat' );
$pressylo_daily_year    = (int) get_query_var( 'year' );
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
	<label>
		<?php esc_html_e( 'Year', 'pressylo-daily' ); ?>
		<select name="year">
			<option value=""><?php esc_html_e( 'All', 'pressylo-daily' ); ?></option>
			<?php foreach ( pressylo_daily_get_years() as $pressylo_daily_one ) : ?>
				<option value="<?php echo esc_attr( (string) $pressylo_daily_one ); ?>"<?php selected( $pressylo_daily_year, $pressylo_daily_one ); ?>><?php echo esc_html( pressylo_daily_write_digits( (string) $pressylo_daily_one ) ); ?></option>
			<?php endforeach; ?>
		</select>
	</label>
</div>
