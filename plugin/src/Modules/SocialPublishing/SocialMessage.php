<?php
/**
 * What is posted.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same for every network. Each one takes what it can use.
 */
final readonly class SocialMessage {

	/**
	 * A message.
	 *
	 * @param string $text         Its text, with the address if wanted.
	 * @param string $url          Address of the article.
	 * @param string $title        Headline.
	 * @param string $summary      One or two sentences.
	 * @param string $image_url    A picture that everybody can load. Empty for none.
	 * @param string $image_path   The same picture on this server.
	 * @param bool   $shows_image  Whether the picture is the post. Otherwise the network shows the article with it.
	 * @param string $unique_key   The same for every attempt.
	 */
	public function __construct(
		public string $text,
		public string $url,
		public string $title,
		public string $summary,
		public string $image_url,
		public string $image_path,
		public bool $shows_image,
		public string $unique_key,
	) {
	}

	/**
	 * The picture as bytes.
	 *
	 * @param int $most_bytes Limit of the network.
	 * @return string Empty when there is none, or when it is too large or of another kind.
	 */
	public function read_image( int $most_bytes ): string {
		if ( ! is_file( $this->image_path ) || filesize( $this->image_path ) > $most_bytes || ! in_array( wp_get_image_mime( $this->image_path ), array( 'image/jpeg', 'image/png' ), true ) ) {
			return '';
		}
		return (string) file_get_contents( $this->image_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file on this server.
	}
}
