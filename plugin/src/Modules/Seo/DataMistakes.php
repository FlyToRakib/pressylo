<?php
/**
 * Mistakes in the data for machines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Our own data is complete by itself. This finds what a plugin has changed, or
 * what an old article does not have.
 */
final class DataMistakes {

	/**
	 * What is missing in the data of an article.
	 *
	 * @param array<string, mixed> $data From ArticleData::describe().
	 * @return string Empty when all is well.
	 */
	public static function find( array $data ): string {
		$video = is_array( $data['video'] ?? null ) ? $data['video'] : null;
		return match ( true ) {
			empty( $data['@type'] ) || ! is_string( $data['@type'] ) || '' === trim( (string) ( $data['headline'] ?? '' ) ) => __( 'The data for search engines has no type or no headline.', 'pressylo' ),
			! self::is_date( $data['datePublished'] ?? '' ) || ! self::is_date( $data['dateModified'] ?? '' ) => __( 'The data for search engines has a wrong date.', 'pressylo' ),
			! self::has_names( $data['author'] ?? null ) => __( 'The data for search engines has an author without a name.', 'pressylo' ),
			null !== $video && ( empty( $video['thumbnailUrl'] ) || ! self::is_date( $video['uploadDate'] ?? '' ) || ( empty( $video['contentUrl'] ) && empty( $video['embedUrl'] ) ) ) => __( 'The video has no preview picture or no address for search engines.', 'pressylo' ),
			default => '',
		};
	}

	/**
	 * Whether it is a day with a time zone.
	 *
	 * @param mixed $value A date.
	 */
	private static function is_date( mixed $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d(?::\d\d)?(?:Z|[+-]\d\d:\d\d)$/D', $value );
	}

	/**
	 * Whether each author has a name.
	 *
	 * @param mixed $authors One or several.
	 */
	private static function has_names( mixed $authors ): bool {
		if ( ! is_array( $authors ) || ! $authors ) {
			return false;
		}
		foreach ( array_is_list( $authors ) ? $authors : array( $authors ) as $author ) {
			if ( ! is_array( $author ) || '' === trim( (string) ( $author['name'] ?? '' ) ) ) {
				return false;
			}
		}
		return true;
	}
}
