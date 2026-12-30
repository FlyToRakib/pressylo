<?php
/**
 * Saves while somebody writes.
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
 * A draft is really saved. The text of a published article is only kept for the person until "Update".
 */
final class AutosaveArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles      $articles Finds and describes articles.
	 * @param ArticleWriter $writer   Saves articles.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleWriter $writer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.autosave_article',
			__( 'Save while writing', 'pressylo' ),
			__( 'Keeps the text without making a version.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe( ArticleFields::get_reference_fields() + ArticleFields::get_input_fields(), array( 'article_id', 'version' ) ),
			InputFields::describe(
				array(
					'version'     => array( 'type' => 'integer' ),
					'saved_at'    => array( 'type' => 'string' ),
					'autosave_id' => array( 'type' => 'integer' ),
				)
			),
			is_audited: false,
			calls_per_minute: 60
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_editable( $input['article_id'], $context->actor );
		$answer             = array(
			'version'     => $row['lock_version'],
			'saved_at'    => gmdate( 'Y-m-d H:i:s' ),
			'autosave_id' => 0,
		);
		if ( in_array( $post->post_status, ArticleAccess::PUBLIC_STATES, true ) ) {
			$answer['autosave_id'] = self::keep_text( $post, $input );
			return $answer;
		}
		$this->writer->save( $post, $row, $input['version'], array_diff_key( $input, ArticleFields::get_reference_fields() ), $context->actor, keeps_version: false );
		return array( 'version' => $input['version'] + 1 ) + $answer;
	}

	/**
	 * Keeps the text of one person beside the published one.
	 *
	 * @param WP_Post              $post  The article.
	 * @param array<string, mixed> $input What was sent.
	 * @throws ActionException When WordPress refuses it.
	 */
	private static function keep_text( WP_Post $post, array $input ): int {
		require_once ABSPATH . 'wp-admin/includes/post.php';
		$id = wp_create_post_autosave(
			wp_slash(
				array(
					'post_ID'      => $post->ID,
					'post_type'    => 'post',
					'post_title'   => sanitize_text_field( $input['headline'] ?? $post->post_title ),
					'post_content' => $input['content'] ?? $post->post_content,
					'post_excerpt' => sanitize_textarea_field( $input['standfirst'] ?? $post->post_excerpt ),
				)
			)
		);
		if ( is_wp_error( $id ) ) {
			throw new ActionException( 'not_saved', esc_html( $id->get_error_message() ), 409 );
		}
		return (int) $id;
	}
}
