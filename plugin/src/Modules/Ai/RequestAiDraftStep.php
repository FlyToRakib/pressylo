<?php
/**
 * Lets an automation ask AI for a draft.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\AutomationStep;
use Pressylo\Modules\Automations\StepContext;
use Pressylo\Modules\Automations\StepSkipped;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only when the owner has made this automatic. A person publishes it.
 */
final class RequestAiDraftStep extends AutomationStep {

	/**
	 * What is needed.
	 *
	 * @param AiCalls $calls Tells what is on.
	 */
	public function __construct( private readonly AiCalls $calls ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'request_ai_draft';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Let AI write a draft', 'pressylo' );
	}

	/**
	 * What the maker must be allowed to do.
	 */
	public function get_permission(): string {
		return 'use_ai';
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array{label: string, kind: string, help?: string, choices?: list<array{value: string, label: string}>, is_required?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'topic'       => array(
				'label'       => __( 'Topic', 'pressylo' ),
				'kind'        => 'text',
				'is_required' => true,
			),
			'instruction' => array(
				'label' => __( 'What do you want?', 'pressylo' ),
				'kind'  => 'long_text',
			),
			'source'      => array(
				'label' => __( 'Address of a source', 'pressylo' ),
				'kind'  => 'text',
			),
		);
	}

	/**
	 * Does it.
	 *
	 * @param StepContext          $context  What has happened.
	 * @param array<string, mixed> $settings By name of the field.
	 * @return string One sentence about the result.
	 * @throws StepSkipped When the owner does not want it.
	 */
	public function run( StepContext $context, array $settings ): string {
		if ( ! $this->calls->is_on( AiTask::WholeArticle, true ) ) {
			throw new StepSkipped( esc_html__( 'AI may not write drafts by itself. Settings, AI.', 'pressylo' ) );
		}
		$source = trim( (string) ( $settings['source'] ?? '' ) );
		$context->run(
			'ai.write_article',
			array(
				'topic'       => (string) $settings['topic'],
				'instruction' => (string) ( $settings['instruction'] ?? '' ),
				'sources'     => '' === $source ? array() : array( $source ),
			)
		);
		return __( 'AI is writing a draft.', 'pressylo' );
	}
}
