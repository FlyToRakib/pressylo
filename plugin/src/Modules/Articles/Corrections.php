<?php
/**
 * Corrects and retracts published articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Moment;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Readers must see that something was wrong. So nothing is changed in silence.
 */
final class Corrections {

	/**
	 * What is needed.
	 *
	 * @param CorrectionRepository $corrections All corrections.
	 * @param ArticleRecords       $records     Rows of articles.
	 */
	public function __construct(
		private readonly CorrectionRepository $corrections,
		private readonly ArticleRecords $records,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'               => $number,
			'article_id'       => $number,
			'headline'         => $text,
			'url'              => $text,
			'correction_type'  => $text,
			'body'             => $text,
			'approved_by_name' => $text,
			'published_at'     => $text,
		);
	}

	/**
	 * Adds one that readers see at once.
	 *
	 * @param WP_Post        $post    The article.
	 * @param CorrectionKind $kind    What was wrong.
	 * @param string         $body    What readers read.
	 * @param ActionContext  $context Who does it.
	 * @param string         $event   What happened.
	 * @return array<string, mixed>
	 * @throws ActionException When there are no words.
	 */
	public function add( WP_Post $post, CorrectionKind $kind, string $body, ActionContext $context, string $event ): array {
		$body = trim( wp_kses( $body, self::get_allowed_code() ) );
		if ( '' === trim( wp_strip_all_tags( $body ) ) ) {
			throw ActionException::invalid_input( array( 'body' => esc_html__( 'Please write what readers must know.', 'pressylo' ) ) );
		}
		$id = $this->corrections->insert(
			array(
				'article_id'      => $post->ID,
				'correction_type' => $kind->value,
				'body'            => $body,
				'approved_by'     => $context->actor->user_id,
				'published_at'    => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array(), array( $kind->value => $body ) ) );
		$context->raise_event(
			$event,
			array(
				'article_id'    => $post->ID,
				'correction_id' => $id,
			)
		);
		return $this->describe( $this->corrections->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found() );
	}

	/**
	 * One for the app.
	 *
	 * @param array<string, mixed> $row Row of the table.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$post = get_post( $row['article_id'] );
		return array(
			'id'               => $row['id'],
			'article_id'       => $row['article_id'],
			'headline'         => $post->post_title ?? '',
			'url'              => $post instanceof WP_Post && ArticleVisibility::is_public( $post, $this->records->get( $post ) ) ? (string) get_permalink( $post ) : '',
			'correction_type'  => $row['correction_type'],
			'body'             => $row['body'],
			'approved_by_name' => StaffAccounts::get_name( $row['approved_by'] ),
			'published_at'     => $row['published_at'],
		);
	}

	/**
	 * What was wrong, for readers.
	 *
	 * @param int $article_id A public article.
	 * @return list<array{type: string, label: string, body_html: string, published_at: string}>
	 */
	public function get_public( int $article_id ): array {
		return array_map(
			self::describe_for_readers( ... ),
			$this->corrections->find_for_article( $article_id )
		);
	}

	/**
	 * One correction for readers.
	 *
	 * @param array<string, mixed> $row Row of the table.
	 * @return array{type: string, label: string, body_html: string, published_at: string}
	 */
	public static function describe_for_readers( array $row ): array {
		return array(
			'type'         => (string) $row['correction_type'],
			'label'        => CorrectionKind::tryFrom( $row['correction_type'] )?->get_label() ?? '',
			'body_html'    => wpautop( wp_kses( $row['body'], self::get_allowed_code() ) ),
			'published_at' => Moment::format( $row['published_at'] ),
		);
	}

	/**
	 * Instead of a retracted text, readers see the explanation.
	 *
	 * @param string $content The text of a post.
	 */
	public function replace_retracted( string $content ): string {
		$post = get_post();
		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type || 'publish' !== $post->post_status || null === $this->records->get( $post )['retracted_at'] ) {
			return $content;
		}
		$row = $this->corrections->find_newest( $post->ID, CorrectionKind::Retraction );
		return sprintf(
			'<div class="pressylo-retraction" role="note"><p><strong>%s</strong></p>%s</div>',
			esc_html__( 'This article was retracted.', 'pressylo' ),
			wpautop( wp_kses( $row['body'] ?? '', self::get_allowed_code() ) )
		);
	}

	/**
	 * What may be in a correction: emphasis and links.
	 *
	 * @return array<string, array<string, bool>>
	 */
	private static function get_allowed_code(): array {
		return array(
			'a'      => array( 'href' => true ),
			'em'     => array(),
			'strong' => array(),
			'br'     => array(),
			'p'      => array(),
		);
	}
}
