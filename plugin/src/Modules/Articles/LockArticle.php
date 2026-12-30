<?php
/**
 * Tells others that somebody is writing.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same sign as in wp-admin, so both know about each other. It never blocks saving.
 */
final class LockArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles $articles Finds and describes articles.
	 */
	public function __construct( private readonly Articles $articles ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.lock_article',
			__( 'Start writing', 'pressylo' ),
			__( 'Shows others that somebody is writing, or tells who is.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'takes_over' => InputFields::flag(),
				),
				array( 'article_id' )
			),
			InputFields::describe(
				array(
					'is_own'         => array( 'type' => 'boolean' ),
					'locked_by_name' => array( 'type' => 'string' ),
				)
			),
			is_audited: false
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not allowed.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = $this->articles->find_editable( $input['article_id'], $context->actor )[0];
		require_once ABSPATH . 'wp-admin/includes/post.php';
		$other = $input['takes_over'] ? 0 : (int) wp_check_post_lock( $post->ID );
		if ( ! $other ) {
			wp_set_post_lock( $post->ID );
		}
		$person = $other ? get_userdata( $other ) : false;
		return array(
			'is_own'         => ! $other,
			'locked_by_name' => $person ? $person->display_name : '',
		);
	}
}
