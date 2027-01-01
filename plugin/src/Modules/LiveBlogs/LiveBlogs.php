<?php
/**
 * Work with live blogs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\Authors\AuthorProfileRepository;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Database;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * After each change the file for browsers is written again.
 */
final class LiveBlogs {

	/**
	 * Entries in the file. Who comes back after a longer time loads the page again.
	 */
	private const IN_FILE = 50;

	/**
	 * What is needed.
	 *
	 * @param Articles                $articles        Finds articles.
	 * @param LiveBlogRepository      $live_blogs      Live blogs.
	 * @param LiveUpdateRepository    $updates         Their entries.
	 * @param AuthorProfileRepository $profiles        Who writes.
	 * @param LiveFile                $file            For browsers.
	 * @param Database                $database        For work after saving.
	 * @param LiveBlogView            $view            Writes entries.
	 * @param PublicArticles          $public_articles What readers may see.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly LiveBlogRepository $live_blogs,
		private readonly LiveUpdateRepository $updates,
		private readonly AuthorProfileRepository $profiles,
		private readonly LiveFile $file,
		private readonly Database $database,
		private readonly LiveBlogView $view,
		private readonly PublicArticles $public_articles,
	) {
	}

	/**
	 * The article of a live blog that a person may work on.
	 *
	 * @param int   $article_id The article.
	 * @param Actor $actor      Who asks.
	 * @throws ActionException When it is no live blog.
	 */
	public function find_article( int $article_id, Actor $actor ): WP_Post {
		list( $post, $row ) = $this->articles->find_with( $article_id, 'manage_live_blogs', $actor );
		if ( StoryFormat::LiveBlog->value !== $row['story_format'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This article is not a live blog. Please choose the format "Live blog" first.', 'pressylo' ), 409 );
		}
		return $post;
	}

	/**
	 * An entry with its article.
	 *
	 * @param int   $id    The entry.
	 * @param Actor $actor Who asks.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find_update( int $id, Actor $actor ): array {
		$row = $this->updates->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
		$this->find_article( $row['article_id'], $actor );
		return $row;
	}

	/**
	 * The profile of a person who writes an entry. 0 when there is none.
	 *
	 * @param Actor $actor Who writes.
	 */
	public function get_profile_id( Actor $actor ): int {
		return (int) ( $this->profiles->find_by_user( $actor->user_id )['id'] ?? 0 );
	}

	/**
	 * Something changed: browsers hear of it after it is saved.
	 *
	 * @param int                  $article_id The article.
	 * @param array<string, mixed> $changes    New values of the live blog.
	 */
	public function change( int $article_id, array $changes = array() ): void {
		$this->live_blogs->find_or_create( $article_id );
		$this->live_blogs->change( $article_id, $changes );
		$this->database->after_commit( fn() => $this->write_file( $article_id ) );
	}

	/**
	 * Writes the file, or takes it away when readers may not see the article.
	 *
	 * @param int $article_id The article.
	 */
	public function write_file( int $article_id ): void {
		$row = $this->live_blogs->find_for_article( $article_id );
		if ( ! $row ) {
			return;
		}
		$content = $this->describe_for_readers( $article_id );
		if ( $content ) {
			$this->file->write( $row['public_key'], $content );
		} else {
			$this->file->remove( $row['public_key'] );
		}
	}

	/**
	 * What browsers get.
	 *
	 * @param int $article_id The article.
	 * @return array<string, mixed>|null Null when readers may not see it.
	 */
	public function describe_for_readers( int $article_id ): ?array {
		$row = $this->live_blogs->find_for_article( $article_id );
		if ( ! $row || ! $this->public_articles->keep_listed( array( $article_id ) ) ) {
			return null;
		}
		$live = $this->view->get( $article_id, self::IN_FILE );
		return array(
			'revision' => $row['revision'],
			'status'   => $row['status'],
			'label'    => $live['label'],
			'count'    => $this->updates->count_for_article( $article_id ),
			'updates'  => array_map(
				fn( array $update ): array => array(
					'id'   => $update['id'],
					'html' => $this->view->render_update( $update ),
				),
				$live['updates']
			),
		);
	}

	/**
	 * Text of an entry as code: paragraphs and links.
	 *
	 * @param string $body What was written.
	 */
	public static function write_body( string $body ): string {
		return wpautop( make_clickable( wp_kses( $body, self::get_allowed_code() ) ) );
	}

	/**
	 * What may stand in an entry.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function get_allowed_code(): array {
		return array(
			'p'          => array(),
			'br'         => array(),
			'strong'     => array(),
			'em'         => array(),
			'ul'         => array(),
			'ol'         => array(),
			'li'         => array(),
			'blockquote' => array(),
			'a'          => array( 'href' => true ),
		);
	}

	/**
	 * Schema of an entry for the Newsroom.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		$flag   = array( 'type' => 'boolean' );
		return array(
			'id'            => $number,
			'version'       => $number,
			'article_id'    => $number,
			'headline'      => $text,
			'body'          => $text,
			'image_id'      => $number,
			'image_url'     => $text,
			'video_url'     => $text,
			'author_name'   => $text,
			'is_key_moment' => $flag,
			'is_pinned'     => $flag,
			'published_at'  => $text,
			'updated_at'    => $text,
		);
	}

	/**
	 * An entry for the Newsroom.
	 *
	 * @param array<string, mixed> $row The entry.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$picture = $row['image_id'] ? wp_get_attachment_image_url( $row['image_id'], 'medium' ) : '';
		$profile = $row['author_profile_id'] ? $this->profiles->find( $row['author_profile_id'], AccessScope::everything() ) : null;
		return array(
			'id'            => $row['id'],
			'version'       => $row['lock_version'],
			'article_id'    => $row['article_id'],
			'headline'      => $row['headline'],
			'body'          => $row['body'],
			'image_id'      => $row['image_id'],
			'image_url'     => $picture ? $picture : '',
			'video_url'     => $row['video_url'],
			'author_name'   => $profile['display_name'] ?? '',
			'is_key_moment' => $row['is_key_moment'],
			'is_pinned'     => $row['is_pinned'],
			'published_at'  => $row['published_at'],
			'updated_at'    => $row['updated_at'],
		);
	}

	/**
	 * Fields that a person writes.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'headline'      => InputFields::text( 200 ),
			'body'          => InputFields::text( 20000 ),
			'image_id'      => InputFields::id( 0 ),
			'video_url'     => InputFields::text( 500 ),
			'is_key_moment' => InputFields::flag(),
		);
	}

	/**
	 * Checks what a person wrote.
	 *
	 * @param array<string, mixed> $input        Fields of get_input_fields().
	 * @param int                  $old_image_id The picture that is there already.
	 * @return array{headline: string, body: string, image_id: int, video_url: string, is_key_moment: bool}
	 * @throws ActionException When it is empty or the picture does not exist.
	 */
	public static function read( array $input, int $old_image_id = 0 ): array {
		// A picture that was deleted meanwhile does not hold up other changes.
		if ( $old_image_id && $old_image_id === $input['image_id'] && ! wp_attachment_is_image( $old_image_id ) ) {
			$input['image_id'] = 0;
		}
		$values = array(
			'headline'      => sanitize_text_field( $input['headline'] ),
			'body'          => trim( wp_kses( $input['body'], self::get_allowed_code() ) ),
			'image_id'      => $input['image_id'],
			'video_url'     => sanitize_url( $input['video_url'], array( 'http', 'https' ) ),
			'is_key_moment' => $input['is_key_moment'],
		);
		if ( '' === $values['video_url'] && '' !== trim( $input['video_url'] ) ) {
			throw ActionException::invalid_input( array( 'video_url' => esc_html__( 'This is not a web address.', 'pressylo' ) ) );
		}
		if ( '' === $values['headline'] && '' === $values['body'] && ! $values['image_id'] && '' === $values['video_url'] ) {
			throw ActionException::invalid_input( array( 'body' => esc_html__( 'Please write something.', 'pressylo' ) ) );
		}
		if ( $values['image_id'] && ! wp_attachment_is_image( $values['image_id'] ) ) {
			throw ActionException::invalid_input( array( 'image_id' => esc_html__( 'This picture does not exist.', 'pressylo' ) ) );
		}
		return $values;
	}
}
