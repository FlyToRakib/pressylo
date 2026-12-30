<?php
/**
 * Step: email people of the team.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Extension\AutomationStep;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\Mailer;
use Pressylo\Platform\Newsroom\NewsroomAddress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They get it in any case, also when they have switched emails off.
 */
final class EmailTeam extends AutomationStep {

	/**
	 * What is needed.
	 *
	 * @param Mailer          $mailer Sends it.
	 * @param Policy          $policy Who belongs to the team.
	 * @param NewsroomAddress $newsroom Where the button leads.
	 */
	public function __construct(
		private readonly Mailer $mailer,
		private readonly Policy $policy,
		private readonly NewsroomAddress $newsroom,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'email_team';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Send an email to the team', 'pressylo' );
	}

	/**
	 * What the maker must be allowed to do.
	 */
	public function get_permission(): string {
		return 'manage_automations';
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array{label: string, kind: string, help?: string, choices?: list<array{value: string, label: string}>, is_required?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'people' => array(
				'label'       => __( 'Who', 'pressylo' ),
				'kind'        => 'people',
				'is_required' => true,
			),
			'title'  => array(
				'label'       => __( 'Title', 'pressylo' ),
				'kind'        => 'text',
				'help'        => __( '{headline}, {url} and {date} are filled in.', 'pressylo' ),
				'is_required' => true,
			),
			'text'   => array(
				'label' => __( 'Text', 'pressylo' ),
				'kind'  => 'long_text',
			),
		);
	}

	/**
	 * Does it.
	 *
	 * @param StepContext          $context  What has happened.
	 * @param array<string, mixed> $settings By name of the field.
	 * @return string One sentence about the result.
	 * @throws StepSkipped When there is nothing to do.
	 */
	public function run( StepContext $context, array $settings ): string {
		$count = 0;
		foreach ( array_map( intval( ... ), array_filter( explode( ',', $settings['people'] ) ) ) as $id ) {
			$user = get_userdata( $id );
			if ( ! $user || ! $this->policy->is_staff( $user ) ) {
				continue;
			}
			$this->mailer->queue(
				new EmailMessage(
					$user->user_email,
					'automation',
					get_user_locale( $user ),
					$settings['title'],
					array_values( array_filter( explode( "\n", $settings['text'] ), static fn( string $line ): bool => '' !== trim( $line ) ) ),
					$context->article_id ? __( 'Open the article', 'pressylo' ) : '',
					$context->article_id ? $this->newsroom->get_url( "articles/{$context->article_id}" ) : '',
					user_id: $id,
					record_type: $context->article_id ? 'post' : '',
					record_id: $context->article_id
				)
			);
			++$count;
		}
		if ( ! $count ) {
			throw new StepSkipped( esc_html__( 'Nobody was chosen.', 'pressylo' ) );
		}
		/* translators: %d: number of emails. */
		return sprintf( _n( '%d email is on its way.', '%d emails are on their way.', $count, 'pressylo' ), $count );
	}
}
