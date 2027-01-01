<?php
/**
 * A live blog as readers see it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

use Pressylo\Modules\Articles\MediaPlayer;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Platform\Brand\DateLine;
use Pressylo\Platform\Data\Moment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes the same code for the page and for entries that arrive later, so both
 * look alike in every theme.
 */
final class LiveBlogView {

	/**
	 * What is needed.
	 *
	 * @param LiveBlogRepository   $live_blogs Live blogs.
	 * @param LiveUpdateRepository $updates    Their entries.
	 * @param PublicArticles       $articles   What readers may see.
	 * @param PublicAuthors        $authors    Who wrote an entry.
	 * @param LiveFile             $file       Where browsers look for new entries.
	 */
	public function __construct(
		private readonly LiveBlogRepository $live_blogs,
		private readonly LiveUpdateRepository $updates,
		private readonly PublicArticles $articles,
		private readonly PublicAuthors $authors,
		private readonly LiveFile $file,
	) {
	}

	/**
	 * Part of the address that names a page with older entries.
	 */
	public const PARAMETER = 'entries';

	private const PER_PAGE     = 100;
	private const MOST_MOMENTS = 50;

	/**
	 * State and entries of a public live blog.
	 *
	 * @param int $article_id The article.
	 * @param int $limit      Most entries.
	 * @param int $offset     How many are left out.
	 * @return array{status: string, label: string, updates: list<array<string, mixed>>}
	 */
	public function get( int $article_id, int $limit = 50, int $offset = 0 ): array {
		$article = post_password_required( $article_id ) ? null : $this->articles->describe( $article_id );
		$row     = $article && ! $article['is_retracted'] ? $this->live_blogs->find_for_article( $article_id ) : null;
		if ( ! $row ) {
			return array(
				'status'  => '',
				'label'   => '',
				'updates' => array(),
			);
		}
		$rows = $this->updates->find_newest( $article_id, min( 200, max( 1, $limit ) ), $offset );
		$this->authors->prime( array_values( array_filter( array_column( $rows, 'author_profile_id' ) ) ) );
		$this->articles->prime_pictures( array_values( array_filter( array_column( $rows, 'image_id' ) ) ) );
		return array(
			'status'  => $row['status'],
			'label'   => LiveBlogStatus::from( $row['status'] )->get_label(),
			'updates' => array_map( $this->describe( ... ), $rows ),
		);
	}

	/**
	 * One entry.
	 *
	 * @param array<string, mixed> $row The entry.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$author = $row['author_profile_id'] ? $this->authors->find( $row['author_profile_id'] ) : null;
		return array(
			'id'            => $row['id'],
			'headline'      => $row['headline'],
			'body_html'     => LiveBlogs::write_body( $row['body'] ),
			'image_id'      => $row['image_id'],
			'player_html'   => MediaPlayer::render( $row['article_id'], $row['video_url'] ),
			'author_name'   => $author['name'] ?? '',
			'author_url'    => $author['url'] ?? '',
			'is_key_moment' => $row['is_key_moment'],
			'is_pinned'     => $row['is_pinned'],
			'published_at'  => Moment::format( $row['published_at'] ),
		);
	}

	/**
	 * Tells search engines about the entries.
	 *
	 * @param array<string, mixed> $data    Data about the article for machines.
	 * @param array<string, mixed> $article The article.
	 * @return array<string, mixed>
	 */
	public function add_data( array $data, array $article ): array {
		$view = StoryFormat::LiveBlog->value === $article['format'] && ! $article['is_retracted'] ? $this->get( $article['id'] ) : null;
		if ( ! $view || ! $view['updates'] ) {
			return $data;
		}
		$newest = (string) $view['updates'][0]['published_at'];
		foreach ( $view['updates'] as $update ) {
			$newest = max( $newest, (string) $update['published_at'] );
		}
		$data['@type']             = 'LiveBlogPosting';
		$data['coverageStartTime'] = $article['published_at'];
		$data['dateModified']      = max( (string) $data['dateModified'], $newest );
		if ( LiveBlogStatus::Ended->value === $view['status'] ) {
			$data['coverageEndTime'] = $newest;
		}
		$data['liveBlogUpdate'] = array_map(
			static fn( array $update ): array => array_filter(
				array(
					'@type'         => 'BlogPosting',
					'headline'      => self::get_title( $update ),
					'articleBody'   => trim( wp_strip_all_tags( $update['body_html'] ) ),
					'datePublished' => $update['published_at'],
					'url'           => "{$article['url']}#update-{$update['id']}",
					'author'        => '' === $update['author_name'] ? array() : array(
						'@type' => 'Person',
						'name'  => $update['author_name'],
					),
				)
			),
			$view['updates']
		);
		return $data;
	}

	/**
	 * Where browsers look for new entries. Empty when none will come.
	 *
	 * @param int $article_id The article.
	 */
	public function get_address( int $article_id ): string {
		$row = $this->live_blogs->find_for_article( $article_id );
		return $row && LiveBlogStatus::Ended->value !== $row['status'] ? $this->file->get_url( $row['public_key'] ) : '';
	}

	/**
	 * A page of the live blog, the newest entries first.
	 *
	 * @param int $article_id The article.
	 * @param int $page       Number of the page.
	 */
	public function render( int $article_id, int $page = 1 ): string {
		$row = $this->live_blogs->find_for_article( $article_id );
		if ( ! $row ) {
			return '';
		}
		$count   = $this->updates->count_for_article( $article_id );
		$last    = max( 1, (int) ceil( $count / self::PER_PAGE ) );
		$page    = min( $last, max( 1, $page ) );
		$live    = $this->get( $article_id, self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE );
		$is_live = LiveBlogStatus::Live->value === $row['status'];
		$html    = '<section class="pressylo-live" aria-labelledby="pressylo-live-heading"';
		$html   .= $page > 1 || LiveBlogStatus::Ended->value === $row['status'] ? '>' : sprintf(
			' data-revision="%1$d" data-one="%2$s" data-several="%3$s">',
			$row['revision'],
			esc_attr__( 'Show 1 new entry', 'pressylo' ),
			/* translators: %s: number of new entries. */
			esc_attr__( 'Show %s new entries', 'pressylo' )
		);
		$html .= '<h2 class="pressylo-live__status' . ( $is_live ? ' is-live' : '' ) . '" id="pressylo-live-heading">' . esc_html( $live['label'] ) . '</h2>';
		$html .= $this->render_moments( $article_id, $page, $last );
		$html .= '<div class="pressylo-live__new" aria-live="polite"></div><div class="pressylo-live__entries">';
		$html .= $live['updates'] ? implode( '', array_map( $this->render_update( ... ), $live['updates'] ) ) : '<p class="pressylo-live__empty">' . esc_html__( 'The first entry appears here.', 'pressylo' ) . '</p>';
		return $html . '</div>' . self::render_pages( $article_id, $page, $last ) . '</section>';
	}

	/**
	 * The most important entries of all pages.
	 *
	 * @param int $article_id The article.
	 * @param int $page       Page that is shown.
	 * @param int $last       Number of pages.
	 */
	private function render_moments( int $article_id, int $page, int $last ): string {
		$moments = $this->updates->find_key_moments( $article_id, self::MOST_MOMENTS );
		if ( ! $moments ) {
			return '';
		}
		$places = $last > 1 ? array_flip( $this->updates->find_order( $article_id ) ) : array();
		$html   = '<details class="pressylo-live__moments" open><summary>' . esc_html__( 'Key moments', 'pressylo' ) . '</summary><ul>';
		foreach ( array_map( $this->describe( ... ), $moments ) as $moment ) {
			$there = 1 + intdiv( $places[ $moment['id'] ] ?? 0, self::PER_PAGE );
			$url   = ( $there === $page ? '' : self::get_page_address( $article_id, $there ) ) . '#update-' . (int) $moment['id'];
			$html .= '<li><time datetime="' . esc_attr( $moment['published_at'] ) . '">' . esc_html( self::write_time( $moment['published_at'] ) ) . '</time> <a href="' . esc_url( $url ) . '">' . esc_html( self::get_title( $moment ) ) . '</a></li>';
		}
		return $html . '</ul></details>';
	}

	/**
	 * Links to newer and older entries.
	 *
	 * @param int $article_id The article.
	 * @param int $page       Page that is shown.
	 * @param int $last       Number of pages.
	 */
	private static function render_pages( int $article_id, int $page, int $last ): string {
		if ( 1 === $last ) {
			return '';
		}
		$html  = '<nav class="pressylo-live__pages" aria-label="' . esc_attr__( 'Entries', 'pressylo' ) . '">';
		$html .= $page > 1 ? '<a href="' . esc_url( self::get_page_address( $article_id, $page - 1 ) . '#pressylo-live-heading' ) . '">' . esc_html__( 'Newer entries', 'pressylo' ) . '</a>' : '';
		$html .= $page < $last ? '<a href="' . esc_url( self::get_page_address( $article_id, $page + 1 ) . '#pressylo-live-heading' ) . '">' . esc_html__( 'Older entries', 'pressylo' ) . '</a>' : '';
		return $html . '</nav>';
	}

	/**
	 * Address of a page of the live blog.
	 *
	 * @param int $article_id The article.
	 * @param int $page       Number of the page.
	 */
	private static function get_page_address( int $article_id, int $page ): string {
		$url = (string) get_permalink( $article_id );
		return $page > 1 ? add_query_arg( self::PARAMETER, $page, $url ) : $url;
	}

	/**
	 * One entry.
	 *
	 * @param array<string, mixed> $update From describe().
	 */
	public function render_update( array $update ): string {
		$classes = 'pressylo-live__entry' . ( $update['is_key_moment'] ? ' is-key-moment' : '' ) . ( $update['is_pinned'] ? ' is-pinned' : '' );
		$html    = '<article class="' . $classes . '" id="update-' . (int) $update['id'] . '" data-id="' . (int) $update['id'] . '">';
		$html   .= '<p class="pressylo-live__meta"><time datetime="' . esc_attr( $update['published_at'] ) . '">' . esc_html( self::write_time( $update['published_at'] ) ) . '</time>';
		$html   .= $update['is_pinned'] ? ' <span>' . esc_html__( 'Pinned', 'pressylo' ) . '</span>' : '';
		$html   .= $update['is_key_moment'] ? ' <span>' . esc_html__( 'Key moment', 'pressylo' ) . '</span>' : '';
		$html   .= '</p>';
		$html   .= '' === $update['headline'] ? '' : '<h3>' . esc_html( $update['headline'] ) . '</h3>';
		$html   .= $update['body_html'];
		if ( $update['image_id'] ) {
			$credit = $this->articles->get_image_credit( $update['image_id'] );
			$words  = implode( ' ', array_filter( array( $credit['caption'], $credit['credit'] ) ) );
			$html  .= '<figure>' . wp_get_attachment_image( $update['image_id'], 'large', false, array( 'loading' => 'lazy' ) ) . ( '' === $words ? '' : '<figcaption>' . esc_html( $words ) . '</figcaption>' ) . '</figure>';
		}
		$html .= '' === $update['player_html'] ? '' : '<div class="pressylo-live__video">' . $update['player_html'] . '</div>';
		if ( '' !== $update['author_name'] ) {
			$html .= '<p class="pressylo-live__author">' . ( '' === $update['author_url'] ? esc_html( $update['author_name'] ) : '<a href="' . esc_url( $update['author_url'] ) . '">' . esc_html( $update['author_name'] ) . '</a>' ) . '</p>';
		}
		return $html . '</article>';
	}

	/**
	 * What an entry is about in one line.
	 *
	 * @param array<string, mixed> $update From describe().
	 */
	private static function get_title( array $update ): string {
		return '' === $update['headline'] ? wp_trim_words( $update['body_html'], 12 ) : $update['headline'];
	}

	/**
	 * Time on the clock of the publication. The day is added when it was not today.
	 *
	 * @param string $moment From describe().
	 */
	private static function write_time( string $moment ): string {
		$time   = (int) strtotime( $moment );
		$format = (string) get_option( 'time_format' );
		if ( wp_date( 'Y-m-d', $time ) !== wp_date( 'Y-m-d' ) ) {
			$format = get_option( 'date_format' ) . ', ' . $format;
		}
		return DateLine::write_digits( (string) wp_date( $format, $time ) );
	}
}
