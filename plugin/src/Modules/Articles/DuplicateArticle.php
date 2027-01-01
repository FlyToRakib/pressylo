<?php
/**
 * Copies an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Modules\Authors\ArticleBylineRepository;
use Pressylo\Modules\Taxonomy\DeskRepository;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For a series, or a story that comes every year.
 */
final class DuplicateArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles                $articles Finds and describes articles.
	 * @param ArticleWriter           $writer   Saves articles.
	 * @param ArticleBylineRepository $bylines  Names of authors.
	 * @param DeskRepository          $desks    All desks.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleWriter $writer,
		private readonly ArticleBylineRepository $bylines,
		private readonly DeskRepository $desks,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.duplicate_article',
			__( 'Copy an article', 'pressylo' ),
			__( 'Makes a new draft with the same text and details.', 'pressylo' ),
			ActionEffect::Write,
			'create_articles',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( Articles::get_fields() ),
			AuditGroup::Editorial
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
		$source = $this->articles->describe( $input['article_id'], $context->actor );
		$fields = array_intersect_key( $source, ArticleFields::get_input_fields() );
		// The new one has its own times and its own address.
		$fields = array_diff_key( $fields, array_flip( array( 'slug', 'due_at', 'embargo_until', 'expires_at', 'is_breaking' ) ) );
		if ( $fields['desk_id'] && ! $this->desks->find( $fields['desk_id'], AccessScope::everything() ) ) {
			$fields['desk_id'] = 0;
		}
		foreach ( array( 'lead_media', 'format_fields', 'search_settings' ) as $name ) {
			$fields[ $name ] = (array) $fields[ $name ];
		}
		/* translators: %s: headline. */
		$fields['headline']  = mb_substr( sprintf( __( 'Copy of %s', 'pressylo' ), $source['headline'] ), 0, 300 );
		$fields['topic_ids'] = array_column( $source['topics'], 'id' );
		$post                = $this->writer->create( $context->actor, $fields['headline'] );
		$row                 = $this->articles->find( $post->ID, $context->actor )[1];
		// The names come after the check, because the copy belongs to whoever made it.
		$bylines = $this->bylines->get_for( array( $input['article_id'] ) )[ $input['article_id'] ] ?? array();
		unset( $fields['bylines'] );
		$context->record_change( $this->writer->save( $post, $row, $row['lock_version'], $fields, $context->actor ) );
		if ( $bylines ) {
			$this->bylines->save( $post->ID, $bylines );
		}
		$context->raise_event( 'article_created', array( 'article_id' => $post->ID ) );
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
