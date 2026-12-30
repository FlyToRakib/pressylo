<?php
/**
 * Action: plan a post.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Modules\Articles\ArticleFields;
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
 * Without a time it goes out together with the article.
 */
final class ScheduleSocialPost extends Action {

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
			'social_publishing.schedule_social_post',
			__( 'Plan a post', 'pressylo' ),
			__( 'Plans a post for a time, or for the moment when the article is published.', 'pressylo' ),
			ActionEffect::Write,
			'publish_social',
			InputFields::describe(
				array(
					'article_id'   => InputFields::id(),
					'account_id'   => InputFields::id(),
					'send_at'      => ArticleFields::moment(),
					'text'         => InputFields::text( 5000 ),
					'image'        => array( 'default' => '' ) + InputFields::choice( array( '', ...SocialAccounts::IMAGES ) ),
					'photocard_id' => InputFields::id( 0 ),
				),
				array( 'article_id', 'account_id' )
			),
			InputFields::describe( SocialPosts::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the time is over, or the article is posted there already.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $article, $row ) = $this->articles->find_with( $input['article_id'], 'publish_social', $context->actor );
		$account               = $this->accounts->find( $input['account_id'] );
		$time                  = isset( $input['send_at'] ) ? (int) strtotime( $input['send_at'] ) : 0;
		if ( ( isset( $input['send_at'] ) && $time <= time() ) || ( ! $time && ArticleVisibility::is_public( $article, $row ) ) ) {
			throw ActionException::invalid_input( array( 'send_at' => esc_html__( 'Please choose a time in the future.', 'pressylo' ) ) );
		}
		$values = array(
			'text'         => (string) ( $input['text'] ?? '' ),
			'image'        => (string) $input['image'],
			'photocard_id' => (int) ( $input['photocard_id'] ?? 0 ),
		);
		$post   = $this->posts->plan( $article->ID, $account, $values, $time ? gmdate( 'Y-m-d H:i:s', $time ) : null, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'social_post', $post['id'], "{$account['name']}: {$article->post_title}", array(), array( 'status' => $post['status'] ) ) );
		return $this->posts->describe( $post );
	}
}
