<?php
/**
 * Writes texts for other channels.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * As suggestions.
 */
final class WriteSocialTexts extends Action {

	/**
	 * What is needed.
	 *
	 * @param WritingHelp $help Asks.
	 */
	public function __construct( private readonly WritingHelp $help ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.write_social_texts',
			__( 'Write texts for social networks', 'pressylo' ),
			__( 'Texts for social networks, a push message and the newsletter.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'social_headline' => array( 'type' => 'string' ),
					'facebook'        => array( 'type' => 'string' ),
					'x'               => array( 'type' => 'string' ),
					'push_text'       => array( 'type' => 'string' ),
					'newsletter'      => array( 'type' => 'string' ),
				)
			),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 20,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$text = array( 'type' => 'string' );
		$data = $this->help->ask(
			$input['article_id'],
			$context->actor,
			AiTask::ChannelTexts,
			'You bring the stories of this newspaper to readers in other channels.',
			'Write: a headline for social networks (at most 100 letters), a post for Facebook (two or three sentences, no hashtags), a post for X (at most 220 letters), a push message (at most 120 letters) and two sentences for the newsletter. Leave out the address of the article.',
			array(
				'social_headline' => $text,
				'facebook'        => $text,
				'x'               => $text,
				'push_text'       => $text,
				'newsletter'      => $text,
			)
		);
		return array(
			'social_headline' => AiText::shorten( $data['social_headline'] ?? '', 150 ),
			'facebook'        => AiText::shorten( $data['facebook'] ?? '', 1000 ),
			'x'               => AiText::shorten( $data['x'] ?? '', 260 ),
			'push_text'       => AiText::shorten( $data['push_text'] ?? '', 150 ),
			'newsletter'      => AiText::shorten( $data['newsletter'] ?? '', 500 ),
		);
	}
}
