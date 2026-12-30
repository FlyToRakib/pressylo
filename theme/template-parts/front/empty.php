<?php
/**
 * Front page before the first article.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pressylo-daily-wide pressylo-daily-empty">
	<h2><?php esc_html_e( 'The first edition is being made', 'pressylo-daily' ); ?></h2>
	<p><?php esc_html_e( 'There are no articles yet. Please come back soon.', 'pressylo-daily' ); ?></p>
	<?php if ( current_user_can( 'edit_posts' ) ) : ?>
		<p><a class="pressylo-daily-button" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'Write the first article', 'pressylo-daily' ); ?></a></p>
	<?php endif; ?>
</div>
