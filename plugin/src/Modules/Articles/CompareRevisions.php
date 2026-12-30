<?php
/**
 * Shows two versions side by side.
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
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The app marks what is different.
 */
final class CompareRevisions extends Action {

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
			'articles.compare_revisions',
			__( 'Compare versions', 'pressylo' ),
			__( 'Shows the text of two versions.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array(
					'article_id'       => InputFields::id(),
					'from_revision_id' => InputFields::id(),
					'to_revision_id'   => InputFields::id( 0 ),
				),
				array( 'article_id', 'from_revision_id' )
			),
			InputFields::describe(
				array(
					'from' => self::describe_version(),
					'to'   => self::describe_version(),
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
	 * @throws ActionException When there is no such version.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = $this->articles->find( $input['article_id'], $context->actor )[0];
		return array(
			'from' => self::read( Revisions::find( $post, $input['from_revision_id'], $context->actor ) ),
			'to'   => self::read( Revisions::find( $post, $input['to_revision_id'], $context->actor ) ),
		);
	}

	/**
	 * Schema of one version.
	 *
	 * @return array<string, mixed>
	 */
	private static function describe_version(): array {
		$text = array( 'type' => 'string' );
		return InputFields::describe(
			array(
				'headline'   => $text,
				'standfirst' => $text,
				'content'    => $text,
				'saved_at'   => $text,
			)
		);
	}

	/**
	 * One version.
	 *
	 * @param WP_Post $version A version or the article.
	 * @return array<string, string>
	 */
	private static function read( WP_Post $version ): array {
		return array(
			'headline'   => $version->post_title,
			'standfirst' => $version->post_excerpt,
			'content'    => $version->post_content,
			'saved_at'   => $version->post_modified_gmt,
		);
	}
}
