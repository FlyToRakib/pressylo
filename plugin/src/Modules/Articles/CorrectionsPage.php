<?php
/**
 * All corrections for readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPageView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "/corrections/": what was wrong, the newest first. It shows that a newspaper
 * is honest about its mistakes.
 */
final class CorrectionsPage implements PublicPage {

	private const PER_PAGE = 30;

	/**
	 * What is needed.
	 *
	 * @param CorrectionRepository $corrections What was wrong.
	 * @param PublicArticles       $articles    What readers may see.
	 */
	public function __construct(
		private readonly CorrectionRepository $corrections,
		private readonly PublicArticles $articles,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'corrections';
	}

	/**
	 * First part of its address.
	 */
	public function get_base(): string {
		return 'corrections';
	}

	/**
	 * What it shows.
	 *
	 * @param string $path Always empty.
	 * @param int    $page Number of the page.
	 */
	public function open( string $path, int $page ): ?PublicPageView {
		if ( '' !== $path ) {
			return null;
		}
		$rows = $this->corrections->find_newest_public( self::PER_PAGE + 1, ( $page - 1 ) * self::PER_PAGE );
		if ( ! $rows && $page > 1 ) {
			return null;
		}
		$this->articles->prime( array_values( array_unique( array_column( $rows, 'article_id' ) ) ) );
		$items = array();
		foreach ( array_slice( $rows, 0, self::PER_PAGE ) as $row ) {
			$article = $this->articles->describe( $row['article_id'] );
			if ( $article ) {
				$items[] = Corrections::describe_for_readers( $row ) + array(
					'headline' => $article['headline'],
					'url'      => $article['url'],
				);
			}
		}
		return new PublicPageView(
			__( 'Corrections', 'pressylo' ),
			array(
				'corrections' => $items,
				'has_more'    => count( $rows ) > self::PER_PAGE,
				'number'      => $page,
			),
			is_indexed: true
		);
	}
}
