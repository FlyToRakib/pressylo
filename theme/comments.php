<?php
/**
 * Comments, closed at first so the page stays short.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( post_password_required() ) {
	return;
}

$pressylo_daily_count = (int) get_comments_number();
?>
<details class="pressylo-daily-comments" id="comments">
	<summary>
		<?php
		echo esc_html(
			0 === $pressylo_daily_count ? __( 'Write a comment', 'pressylo-daily' ) : sprintf(
				/* translators: %s: number of comments. */
				_n( 'Show %s comment', 'Show %s comments', $pressylo_daily_count, 'pressylo-daily' ),
				pressylo_daily_write_digits( number_format_i18n( $pressylo_daily_count ) )
			)
		);
		?>
	</summary>
	<?php if ( have_comments() ) : ?>
		<h2 class="screen-reader-text"><?php esc_html_e( 'Comments', 'pressylo-daily' ); ?></h2>
		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'avatar_size' => 40,
					'short_ping'  => true,
				)
			);
			?>
		</ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php if ( ! comments_open() ) : ?>
		<p><?php esc_html_e( 'New comments are not possible here.', 'pressylo-daily' ); ?></p>
	<?php endif; ?>
	<?php comment_form(); ?>
</details>
