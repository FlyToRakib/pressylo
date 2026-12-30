<?php
/**
 * Step of an automation: send a push message.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Extension\AutomationStep;
use Pressylo\Modules\Automations\StepContext;
use Pressylo\Modules\Automations\StepSkipped;
use Pressylo\Modules\Readers\Readers;
use Pressylo\Platform\Actions\ActionException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * About the article that it is for.
 */
final class SendPushStep extends AutomationStep {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'send_push';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Send a push message to readers', 'pressylo' );
	}

	/**
	 * What the maker must be allowed to do.
	 */
	public function get_permission(): string {
		return 'manage_push';
	}

	/**
	 * It is about an article.
	 */
	public function needs_article(): bool {
		return true;
	}

	/**
	 * Readers see it.
	 */
	public function is_public(): bool {
		return true;
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array{label: string, kind: string, help?: string, choices?: list<array{value: string, label: string}>, is_required?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'audience' => array(
				'label'       => __( 'Who gets it?', 'pressylo' ),
				'kind'        => 'choice',
				'choices'     => array_map(
					static fn( string $kind ): array => array(
						'value' => $kind,
						'label' => PushAudience::get_label( $kind ),
					),
					PushAudience::KINDS
				),
				'is_required' => true,
			),
		);
	}

	/**
	 * Does it.
	 *
	 * @param StepContext          $context  What has happened.
	 * @param array<string, mixed> $settings By name of the field.
	 * @return string One sentence about the result.
	 * @throws StepSkipped     When there is nothing to do.
	 * @throws ActionException When something else is wrong.
	 */
	public function run( StepContext $context, array $settings ): string {
		try {
			$context->run(
				'web_push.send_push_message',
				array(
					'article_id' => $context->article_id,
					'audience'   => $settings['audience'],
				)
			);
		} catch ( ActionException $error ) {
			if ( in_array( $error->error_code, array( 'already_sent', 'quiet_time' ), true ) ) {
				throw new StepSkipped( $error->getMessage() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped where it was made.
			}
			throw $error;
		}
		return __( 'The message is on its way.', 'pressylo' );
	}
}
