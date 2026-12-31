<?php
/**
 * Action: how a post will look.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing is sent.
 */
final class PreviewSocialPost extends Action {

	/**
	 * What is needed.
	 *
	 * @param SocialPosts    $posts    Writes it.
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
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'social_publishing.preview_social_post',
			__( 'Preview a post', 'pressylo' ),
			__( 'Shows text and picture of a post in one account before it is sent.', 'pressylo' ),
			ActionEffect::Read,
			'publish_social',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'account_id' => InputFields::id(),
					'text'       => InputFields::text( 5000 ),
					'image'      => array( 'default' => '' ) + InputFields::choice( array( '', ...SocialAccounts::IMAGES ) ),
				),
				array( 'article_id', 'account_id' )
			),
			InputFields::describe(
				array(
					'text'          => $text,
					'title'         => $text,
					'website'       => $text,
					'image_url'     => $text,
					'is_link'       => array( 'type' => 'boolean' ),
					'letters_count' => array( 'type' => 'integer' ),
				)
			)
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
		$article = $this->articles->find_with( $input['article_id'], 'publish_social', $context->actor )[0];
		return $this->posts->preview( $article, $this->accounts->find( $input['account_id'] ), (string) ( $input['text'] ?? '' ), (string) $input['image'] );
	}
}
