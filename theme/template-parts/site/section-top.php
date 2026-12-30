<?php
/**
 * What editors placed at the top of a section.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, mixed> $args {
 *     @type string               $layout "section_standard" or "section_large".
 *     @type array<string, array> $zones  Each with "articles".
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_ids  = array( ...( $args['zones']['lead_story']['articles'] ?? array() ), ...( $args['zones']['top_stories']['articles'] ?? array() ) );
$pressylo_daily_wide = 'section_large' === $args['layout'];
if ( $pressylo_daily_wide ) {
	get_template_part(
		'template-parts/front/look-wide-feature',
		null,
		array(
			'label'    => '',
			'url'      => '',
			'articles' => array( array_shift( $pressylo_daily_ids ) ),
			'is_first' => true,
		)
	);
}
?>
<div class="pressylo-daily-wide pressylo-daily-block">
	<div class="<?php echo $pressylo_daily_wide ? 'pressylo-daily-grid' : 'pressylo-daily-lead-grid'; ?>">
		<?php
		foreach ( $pressylo_daily_ids as $pressylo_daily_number => $pressylo_daily_id ) {
			$pressylo_daily_is_first = 0 === $pressylo_daily_number && ! $pressylo_daily_wide;
			pressylo_daily_show_card(
				$pressylo_daily_id,
				'standard',
				array(
					'has_intro' => $pressylo_daily_is_first,
					'is_first'  => $pressylo_daily_is_first,
					'level'     => 'h2',
				)
			);
		}
		?>
	</div>
</div>
