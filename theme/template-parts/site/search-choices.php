<?php
/**
 * Search with a choice of section and year. A normal form, without scripts.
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
<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<div class="search-form">
		<label>
			<span class="screen-reader-text"><?php esc_html_e( 'Search for', 'pressylo-daily' ); ?></span>
			<input type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>">
		</label>
		<button type="submit" class="search-submit"><?php esc_html_e( 'Search', 'pressylo-daily' ); ?></button>
	</div>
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
</form>
