<?php
/**
 * End of every page.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
</main>
<?php
/** Before the footer of the website. */
do_action( 'pressylo_daily_before_footer' );

get_template_part( 'template-parts/site/footer' );
get_template_part( 'template-parts/site/large-menu' );

/** After the footer of the website. */
do_action( 'pressylo_daily_after_footer' );

pressylo_daily_show_ad( 'phone_sticky' );
wp_footer();
?>
</body>
</html>
