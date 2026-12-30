<?php
/**
 * Action: post an article now.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleVisibility;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Once for each account.
 */
final class PublishSocialPost extends Action {

	/**
	 * What is needed.
	 *
	 * @param SocialPosts    $posts    Plans it.
	 * @param SocialAccounts $accounts The accounts.
	 * @param Articles       $articles Who sees an article.
	 */
	public function __construct(
		private readonly SocialPosts $posts,
		private readonly SocialAccounts $accounts,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'social_publishing.publish_social_post',
			__( 'Post an article', 'pressylo' ),
			__( 'Posts a public article in one account now. Empty text and picture take those of the account.', 'pressylo' ),
			ActionEffect::Write,
			'publish_social',
			InputFields::describe(
				array(
					'article_id'   => InputFields::id(),
					'account_id'   => InputFields::id(),
					'text'         => InputFields::text( 5000 ),
					'image'        => array( 'default' => '' ) + InputFields::choice( array( '', ...SocialAccounts::IMAGES ) ),
					'photocard_id' => InputFields::id( 0 ),
				),
				array( 'article_id', 'account_id' )
			),
			InputFields::describe( SocialPosts::get_fields() ),
			AuditGroup::Editorial,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the article is not public, or posted there already.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $article, $row ) = $this->articles->find_with( $input['article_id'], 'publish_social', $context->actor );
		if ( ! ArticleVisibility::is_public( $article, $row ) ) {
			throw ActionException::invalid_input( array( 'article_id' => esc_html__( 'The article is not public yet.', 'pressylo' ) ) );
		}
		$account = $this->accounts->find( $input['account_id'] );
		$values  = array(
			'text'         => (string) ( $input['text'] ?? '' ),
			'image'        => (string) $input['image'],
			'photocard_id' => (int) ( $input['photocard_id'] ?? 0 ),
		);
		$post    = $this->posts->plan( $article->ID, $account, $values, gmdate( 'Y-m-d H:i:s' ), $context->actor->user_id );
		$context->record_change( RecordChange::create( 'social_post', $post['id'], "{$account['name']}: {$article->post_title}", array(), array( 'status' => $post['status'] ) ) );
		return $this->posts->describe( $post );
	}
}
