<?php
/**
 * The most read articles and what the newspaper offers its readers.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, mixed> $args {
 *     @type bool $has_list     Whether the most read articles are shown.
 *     @type bool $has_services Whether newsletter and poll are shown too.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pressylo-daily-block pressylo-daily-wide pressylo-daily-most-read">
	<?php if ( ! empty( $args['has_list'] ) ) : ?>
		<section><?php pressylo_daily_show_most_read(); ?></section>
	<?php endif; ?>
	<?php
	if ( ! empty( $args['has_services'] ) ) {
		get_template_part( 'template-parts/site/reader-services' );
	}
	?>
</div>
