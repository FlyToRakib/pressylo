<?php
/**
 * Action: all that is stored about oneself.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use WP_Comment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The person can look at it and save it as a file.
 */
final class GetOwnReaderAccount extends Action {

	private const MOST_COMMENTS = 1000;

	/**
	 * What is needed.
	 *
	 * @param ReaderShelf            $shelf What readers save and follow.
	 * @param SavedArticleRepository $saved Saved articles.
	 */
	public function __construct(
		private readonly ReaderShelf $shelf,
		private readonly SavedArticleRepository $saved,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.get_own_reader_account',
			__( 'Show my data', 'pressylo' ),
			__( 'Gives name, email, saved articles, what is followed, and own comments.', 'pressylo' ),
			ActionEffect::Read,
			'',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'name'       => array( 'type' => 'string' ),
					'email'      => array( 'type' => 'string' ),
					'created_at' => array( 'type' => 'string' ),
					'saved'      => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'follows'    => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'comments'   => InputFields::describe_list(
						array(
							'created_at' => array( 'type' => 'string' ),
							'article'    => array( 'type' => 'string' ),
							'text'       => array( 'type' => 'string' ),
						)
					),
				)
			),
			calls_per_minute: 5,
			is_interactive_only: true,
			is_about_own_account: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When nobody is signed in.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user     = get_userdata( $context->actor->user_id );
		$comments = get_comments(
			array(
				'user_id' => $context->actor->user_id,
				'number'  => self::MOST_COMMENTS,
				'orderby' => 'comment_ID',
			)
		);
		if ( ! $user ) {
			throw ActionException::permission_denied();
		}
		return array(
			'name'       => $user->display_name,
			'email'      => $user->user_email,
			'created_at' => (string) mysql2date( DATE_ATOM, $user->user_registered, false ),
			'saved'      => array_map( static fn( int $id ): string => (string) get_permalink( $id ), $this->saved->find_for( $user->ID, ReaderShelf::MOST_SAVED ) ),
			'follows'    => array_column( $this->shelf->list_followed( $user->ID ), 'name' ),
			'comments'   => array_map(
				static fn( WP_Comment $comment ): array => array(
					'created_at' => (string) mysql2date( DATE_ATOM, $comment->comment_date_gmt, false ),
					'article'    => (string) get_permalink( (int) $comment->comment_post_ID ),
					'text'       => $comment->comment_content,
				),
				array_values( array_filter( is_array( $comments ) ? $comments : array(), static fn( mixed $comment ): bool => $comment instanceof WP_Comment ) )
			),
		);
	}
}
