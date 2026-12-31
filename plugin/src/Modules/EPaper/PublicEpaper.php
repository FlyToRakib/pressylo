<?php
/**
 * The e-paper for readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Platform\Brand\DateLine;
use Pressylo\Platform\Data\PublicFiles;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only published editions.
 */
final class PublicEpaper {

	private const MOST_ADDRESSES = 2000;
	private const MOST_IN_MONTH  = 500;

	/**
	 * What is needed.
	 *
	 * @param EpaperEditionRepository $editions The editions.
	 * @param EpaperPageRepository    $pages    Their pages.
	 * @param PublicPages             $places   Addresses.
	 * @param PublicFiles             $files    Pictures that were made from a PDF.
	 */
	public function __construct(
		private readonly EpaperEditionRepository $editions,
		private readonly EpaperPageRepository $pages,
		private readonly PublicPages $places,
		private readonly PublicFiles $files,
	) {
	}

	/**
	 * Last part of the address, e.g. "2026-12-30" or "2026-12-30-city".
	 *
	 * @param array<string, mixed> $row The edition.
	 */
	public static function write_path( array $row ): string {
		return $row['edition_on'] . rtrim( '-' . sanitize_title( $row['edition_name'] ), '-' );
	}

	/**
	 * Address of an edition.
	 *
	 * @param array<string, mixed> $row The edition.
	 */
	public function get_url( array $row ): string {
		return $this->places->get_url( 'epaper', self::write_path( $row ) );
	}

	/**
	 * The day in words, with the name of the edition.
	 *
	 * @param array<string, mixed> $row The edition.
	 */
	public function write_title( array $row ): string {
		$day = DateLine::write_digits( (string) mysql2date( (string) get_option( 'date_format' ), "{$row['edition_on']} 12:00:00" ) );
		return '' === $row['edition_name'] ? $day : "{$day} – {$row['edition_name']}";
	}

	/**
	 * One edition with its pages.
	 *
	 * @param string $path Last part of its address.
	 * @return array<string, mixed>|null
	 */
	public function find( string $path ): ?array {
		foreach ( $this->editions->find_by_day( substr( $path, 0, 10 ) ) as $row ) {
			if ( EpaperEditionRepository::PUBLISHED === $row['status'] && self::write_path( $row ) === self::clean_path( $path ) ) {
				$pages = $this->pages->find_for( $row['id'] );
				return array( 'pages' => array_map( $this->describe_page( ... ), $pages ) ) + $this->describe( $row, $pages[0] ?? null, count( $pages ) );
			}
		}
		return null;
	}

	/**
	 * Editions for a list, the newest first.
	 *
	 * @param int    $limit  Most of them.
	 * @param int    $offset How many are left out.
	 * @param string $month  Only of this month, e.g. "2026-12".
	 * @return list<array<string, mixed>>
	 */
	public function find_all( int $limit, int $offset = 0, string $month = '' ): array {
		$rows  = $this->editions->find_public( $limit, $offset, $month );
		$pages = $this->pages->find_first( array_column( $rows, 'id' ) );
		return array_map( fn( array $row ): array => $this->describe( $row, $pages[ $row['id'] ]['first'] ?? null, $pages[ $row['id'] ]['count'] ?? 0 ), $rows );
	}

	/**
	 * Months of the archive, the newest first.
	 *
	 * @return list<array{key: string, label: string, year: string, url: string}>
	 */
	public function list_months(): array {
		return array_map(
			fn( string $month ): array => array(
				'key'   => $month,
				'label' => (string) mysql2date( 'F', "{$month}-01 12:00:00" ),
				'year'  => DateLine::write_digits( substr( $month, 0, 4 ) ),
				'url'   => $this->places->get_url( 'epaper', $month ),
			),
			$this->editions->list_months()
		);
	}

	/**
	 * Editions of one month by day, for a calendar. Of several on one day, the
	 * first is meant; the others stand beside it on the page of the month.
	 *
	 * @param string $month E.g. "2026-12".
	 * @return array<int, string> Address by day.
	 */
	public function list_days( string $month ): array {
		$days = array();
		foreach ( $this->editions->find_public( self::MOST_IN_MONTH, 0, $month ) as $row ) {
			$days[ (int) substr( $row['edition_on'], 8 ) ] ??= $this->get_url( $row );
		}
		return $days;
	}

	/**
	 * Addresses for search engines.
	 *
	 * @return list<string>
	 */
	public function list_addresses(): array {
		return array_map( $this->get_url( ... ), $this->editions->find_public( self::MOST_ADDRESSES ) );
	}

	/**
	 * One page. A large picture serves the zoom, a small one the overview.
	 *
	 * @param array<string, mixed> $page The page.
	 * @return array{number: int, title: string, url: string, small_url: string, width: int, height: int}
	 */
	public function describe_page( array $page ): array {
		$is_made = '' !== $page['file_name'];
		return array(
			'number'    => $page['page_number'],
			'title'     => $page['title'],
			'url'       => $is_made ? $this->files->get_picture_url( $page['file_name'] ) : (string) wp_get_attachment_image_url( $page['image_id'], 'full' ),
			'small_url' => $is_made ? $this->files->get_picture_url( PdfPages::get_small( $page['file_name'] ) ) : (string) wp_get_attachment_image_url( $page['image_id'], 'medium_large' ),
			'width'     => $page['width'],
			'height'    => $page['height'],
		);
	}

	/**
	 * What readers may know.
	 *
	 * @param array<string, mixed>      $row   The edition.
	 * @param array<string, mixed>|null $first Its first page.
	 * @param int                       $count How many pages it has.
	 * @return array<string, mixed>
	 */
	private function describe( array $row, ?array $first, int $count ): array {
		return array(
			'id'         => $row['id'],
			'title'      => $this->write_title( $row ),
			'name'       => $row['edition_name'],
			'date'       => $row['edition_on'],
			'url'        => $this->get_url( $row ),
			'cover'      => $first ? $this->describe_page( $first ) : array(),
			'pdf_url'    => $row['file_id'] ? (string) wp_get_attachment_url( $row['file_id'] ) : '',
			'page_count' => $count,
		);
	}

	/**
	 * An address as WordPress writes it, also with letters of other scripts.
	 *
	 * @param string $path Last part of the address.
	 */
	private static function clean_path( string $path ): string {
		return substr( $path, 0, 10 ) . rtrim( '-' . sanitize_title( rawurldecode( ltrim( substr( $path, 10 ), '-' ) ) ), '-' );
	}
}
