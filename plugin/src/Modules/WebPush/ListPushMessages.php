<?php
/**
 * Action: list push messages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;
use Pressylo\Platform\Data\Moment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The newest first.
 */
final class ListPushMessages extends Action {

	/**
	 * What is needed.
	 *
	 * @param PushMessageRepository $messages All messages.
	 */
	public function __construct( private readonly PushMessageRepository $messages ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'web_push.list_push_messages',
			__( 'Show push messages', 'pressylo' ),
			__( 'Lists push messages for readers with their results, the newest first.', 'pressylo' ),
			ActionEffect::Read,
			'manage_push',
			InputFields::describe( ListQuery::get_schema_fields( array( 'audience' => InputFields::choice( PushAudience::KINDS ) ) ), array() ),
			InputFields::describe_page( self::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- They are the same for everybody who may see them.
		return $this->messages->list( AccessScope::everything(), ListQuery::from_input( $input ) )->to_output( self::describe( ... ) );
	}

	/**
	 * Schema of a message.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'id'          => array( 'type' => 'integer' ),
			'article_id'  => array( 'type' => 'integer' ),
			'title'       => array( 'type' => 'string' ),
			'text'        => array( 'type' => 'string' ),
			'url'         => array( 'type' => 'string' ),
			'audience'    => InputFields::choice( PushAudience::KINDS ),
			'status'      => InputFields::choice( PushMessageRepository::STATES ),
			'created_at'  => array( 'type' => 'string' ),
			'sent_count'  => array( 'type' => 'integer' ),
			'click_count' => array( 'type' => 'integer' ),
			'problem'     => array( 'type' => 'string' ),
		);
	}

	/**
	 * A message for people and programs.
	 *
	 * @param array<string, mixed> $row The message.
	 * @return array<string, mixed>
	 */
	public static function describe( array $row ): array {
		return array(
			'id'          => $row['id'],
			'article_id'  => (int) $row['article_id'],
			'title'       => $row['title'],
			'text'        => $row['body'],
			'url'         => $row['article_id'] ? (string) get_permalink( $row['article_id'] ) : $row['target_url'],
			'audience'    => $row['audience'],
			'status'      => $row['status'],
			'created_at'  => Moment::format( $row['created_at'] ),
			'sent_count'  => $row['sent_count'],
			'click_count' => $row['click_count'],
			'problem'     => $row['problem'],
		);
	}
}
