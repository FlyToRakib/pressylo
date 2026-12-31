<?php
/**
 * Describes a picture.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\MediaLibrary\MediaItems;
use Pressylo\Modules\MediaLibrary\MediaScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For people who cannot see it.
 */
final class DescribeImage extends Action {

	/**
	 * What is needed.
	 *
	 * @param AiCalls        $calls        Asks the service.
	 * @param AiInstructions $instructions Rules of the house.
	 * @param MediaItems     $items        Finds files.
	 * @param MediaScope     $scope        Whose files.
	 * @param PictureReader  $pictures     Pictures for the service.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly AiInstructions $instructions,
		private readonly MediaItems $items,
		private readonly MediaScope $scope,
		private readonly PictureReader $pictures,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.describe_image',
			__( 'Describe a picture', 'pressylo' ),
			__( 'Says what can be seen on a picture of the library, and drafts a caption.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'attachment_id' => InputFields::id() ) ),
			InputFields::describe( self::get_fields() ),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 20,
			saves_itself: true
		);
	}

	/**
	 * What it answers.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function get_fields(): array {
		return array(
			'alt_text' => array( 'type' => 'string' ),
			'caption'  => array( 'type' => 'string' ),
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is no picture.
	 */
	public function run( array $input, ActionContext $context ): array {
		$id      = $input['attachment_id'];
		$row     = $this->items->find( array( $id ), $this->scope->get( $context->actor ) )[ $id ];
		$file    = $this->pictures->read( $id ) ?? throw new ActionException( 'ai_not_possible', esc_html__( 'This file is no picture that AI can read, or it is too large.', 'pressylo' ), 409 );
		$caption = (string) get_post( (int) $row['attachment_id'] )?->post_excerpt;
		$answer  = $this->calls->ask(
			AiTask::Media,
			new AiRequest(
				$this->instructions->write( 'You describe photos of a newspaper for people who cannot see them.' ),
				( '' === $caption ? '' : AiInstructions::mark( 'caption', $caption ) . "\n\n" ) . '"alt_text": say in one sentence of at most 140 letters what can be seen. Do not begin with "Photo of". "caption": the draft of a caption as it stands below a photo in a newspaper, one sentence of at most 200 letters. Where a name, a place or a day is needed and nobody has told it to you, write three dots. In both, name a person only when the caption above does.',
				InputFields::describe( self::get_fields() ),
				array( $file )
			),
			$context->actor->user_id
		);
		return array(
			'alt_text' => AiText::shorten( $answer->data['alt_text'] ?? '', 300 ),
			'caption'  => AiText::shorten( $answer->data['caption'] ?? '', 500 ),
		);
	}
}
