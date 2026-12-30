<?php
/**
 * A poll with its result. A script shows the one or the other.
 *
 * @var array<string, mixed> $poll See Polls::describe().
 *
 * @package Pressylo
 */

declare( strict_types=1 );

use Pressylo\Platform\Forms\PublicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pressylo-poll" data-poll="<?php echo absint( $poll['id'] ); ?>" data-ends="<?php echo esc_attr( (string) $poll['ends_at'] ); ?>">
	<p class="pressylo-poll-question"><?php echo esc_html( $poll['question'] ); ?></p>
	<?php
	if ( $poll['is_open'] ) {
		PublicForms::print(
			'polls.vote_in_poll',
			array(
				'poll_id'   => array(
					'label' => '',
					'kind'  => 'hidden',
					'value' => $poll['id'],
				),
				'option_id' => array(
					'label'       => __( 'Your answer', 'pressylo' ),
					'kind'        => 'choice',
					'is_required' => true,
					'choices'     => array_map(
						static fn( array $option ): array => array(
							'value' => $option['id'],
							'label' => $option['text'],
						),
						$poll['options']
					),
				),
			),
			__( 'Vote', 'pressylo' ),
			__( 'Thank you.', 'pressylo' )
		);
	}
	?>
	<div class="pressylo-poll-result" tabindex="-1"<?php echo $poll['is_open'] ? ' hidden' : ''; ?>>
		<ul>
			<?php foreach ( $poll['options'] as $pressylo_option ) : ?>
				<li data-option="<?php echo absint( $pressylo_option['id'] ); ?>">
					<span><?php echo esc_html( $pressylo_option['text'] ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( $pressylo_option['percent'] ) ); ?>%</strong>
					<progress max="100" value="<?php echo absint( $pressylo_option['percent'] ); ?>" aria-hidden="true"></progress>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="pressylo-form-hint">
			<?php esc_html_e( 'Votes:', 'pressylo' ); ?>
			<span class="pressylo-poll-count"><?php echo esc_html( number_format_i18n( $poll['vote_count'] ) ); ?></span>.
			<?php esc_html_e( 'Everybody could take part, so this is not representative.', 'pressylo' ); ?>
		</p>
	</div>
</div>
