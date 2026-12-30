<?php
/**
 * Ends the sign that somebody is writing.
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
 * When the editor is closed.
 */
final class ReleaseArticleLock extends Action {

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
			'articles.release_article_lock',
			__( 'Stop writing', 'pressylo' ),
			__( 'Removes the own sign.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_released' => array( 'type' => 'boolean' ) ) ),
			is_audited: false
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such article.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post   = $this->articles->find( $input['article_id'], $context->actor )[0];
		$holder = (int) ( explode( ':', (string) get_post_meta( $post->ID, '_edit_lock', true ) )[1] ?? 0 );
		$is_own = $holder > 0 && $holder === $context->actor->user_id;
		if ( $is_own && $post->ID > 0 ) {
			delete_post_meta( $post->ID, '_edit_lock' );
		}
		return array( 'is_released' => $is_own );
	}
}
