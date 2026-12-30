<?php
/**
 * The page with the newest articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\ReaderLists;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPages;
use Pressylo\Theme\PublicPageView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "/latest/" for all articles, "/latest/video/" and so on for one format.
 */
final class LatestPage implements PublicPage {

	private const FORMATS = array( 'video', 'audio', 'gallery', 'opinion' );

	/**
	 * What is needed.
	 *
	 * @param ReaderLists    $lists    The articles.
	 * @param PublicArticles $articles Checks them.
	 * @param PublicPages    $pages    Addresses.
	 */
	public function __construct(
		private readonly ReaderLists $lists,
		private readonly PublicArticles $articles,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'latest';
	}

	/**
	 * First part of its address.
	 */
	public function get_base(): string {
		return 'latest';
	}

	/**
	 * What it shows.
	 *
	 * @param string $path Format, or empty for all.
	 * @param int    $page Number of the page.
	 */
	public function open( string $path, int $page ): ?PublicPageView {
		if ( '' !== $path && ! in_array( $path, self::FORMATS, true ) ) {
			return null;
		}
		list( 'ids' => $ids, 'count' => $count ) = $this->lists->get_latest_page( $path, max( 1, (int) get_option( 'posts_per_page' ) ), $page );
		if ( ! $ids && $page > 1 ) {
			return null;
		}
		$formats = array(
			array(
				'key'   => '',
				'label' => __( 'All', 'pressylo' ),
				'url'   => $this->pages->get_url( 'latest' ),
			),
		);
		foreach ( self::FORMATS as $format ) {
			$formats[] = array(
				'key'   => $format,
				'label' => self::get_label( $format ),
				'url'   => $this->pages->get_url( 'latest', $format ),
			);
		}
		return new PublicPageView(
			'' === $path ? __( 'Latest', 'pressylo' ) : self::get_label( $path ),
			array(
				'format'  => $path,
				'formats' => $formats,
			),
			$this->articles->keep_listed( $ids ),
			$count
		);
	}

	/**
	 * Name of a format as a heading.
	 *
	 * @param string $format The format.
	 */
	private static function get_label( string $format ): string {
		return match ( $format ) {
			'gallery' => __( 'Pictures', 'pressylo' ),
			default   => StoryFormat::from( $format )->get_label(),
		};
	}
}
