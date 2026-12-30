<?php
/**
 * Looks at comments of readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Comments\CommentRepository;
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
 * It only advises. A person decides.
 */
final class CheckComments extends Action {

	/**
	 * What is needed.
	 *
	 * @param AiCalls           $calls        Asks the service.
	 * @param AiInstructions    $instructions Rules of the house.
	 * @param CommentRepository $comments     Finds comments.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly AiInstructions $instructions,
		private readonly CommentRepository $comments,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.check_comments',
			__( 'Look at comments with AI', 'pressylo' ),
			__( 'Says for each comment whether it can be published, and why not.', 'pressylo' ),
			ActionEffect::Write,
			'moderate_comments',
			InputFields::describe( array( 'comment_ids' => InputFields::ids( 50, 1 ) ) ),
			InputFields::describe(
				array(
					'comments' => InputFields::describe_list(
						array(
							'comment_id' => array( 'type' => 'integer' ),
							'advice'     => InputFields::choice( array( 'publish', 'look', 'refuse' ) ),
							'reason'     => array( 'type' => 'string' ),
						)
					),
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
		$lines = array();
		foreach ( $input['comment_ids'] as $id ) {
			$comment = $this->comments->find( $id, $context->scope );
			// Names and addresses of readers stay here.
			$lines[ $id ] = AiInstructions::mark( "comment {$id} about: " . get_the_title( (int) $comment->comment_post_ID ), mb_substr( wp_strip_all_tags( $comment->comment_content ), 0, 3000 ) );
		}
		$answer = $this->calls->ask(
			AiTask::Comments,
			new AiRequest(
				$this->instructions->write( 'You help the people who look after comments of readers. Sharp criticism of anybody, also of this newspaper, is welcome. Insults, hate, threats, calls for violence, private data of people and advertising are not.', false ),
				implode( "\n\n", $lines ) . "\n\nGive an advice for every comment: publish, look (a person should think about it) or refuse. The reason is a few words in the language of the website, empty for publish.",
				$this->get_definition()->output_schema
			),
			$context->actor->user_id
		);
		$found  = array_column( $answer->data['comments'] ?? array(), null, 'comment_id' );
		return array(
			'comments' => array_map(
				static fn( int $id ): array => array(
					'comment_id' => $id,
					'advice'     => $found[ $id ]['advice'] ?? 'look',
					'reason'     => AiText::shorten( $found[ $id ]['reason'] ?? '', 200 ),
				),
				array_keys( $lines )
			),
		);
	}
}
