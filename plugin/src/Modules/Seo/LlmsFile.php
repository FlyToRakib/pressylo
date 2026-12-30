<?php
/**
 * The file llms.txt.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Brand\Publication;
use WP;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only a proposal, and Google ignores it. So it is off at first.
 */
final class LlmsFile {

	/**
	 * What is needed.
	 *
	 * @param SearchSettings $settings    Whether it is wanted.
	 * @param Publication    $publication Name and pages.
	 */
	public function __construct(
		private readonly SearchSettings $settings,
		private readonly Publication $publication,
	) {
	}

	/**
	 * Answers /llms.txt.
	 *
	 * @param WP $request The request.
	 */
	public function answer( WP $request ): void {
		if ( 'llms.txt' === $request->request && $this->settings->read()['has_llms_txt'] && get_option( 'blog_public' ) ) {
			TextAnswer::send( 'text/plain', $this->write(), HOUR_IN_SECONDS );
		}
	}

	/**
	 * Its text.
	 */
	public function write(): string {
		$facts    = $this->publication->get();
		$sections = get_terms(
			array(
				'taxonomy' => Terms::SECTION,
				'parent'   => 0,
				'number'   => 50,
			)
		);
		$lines    = array( '# ' . self::clean( $facts['name'] ), '' );
		if ( '' !== $facts['tagline'] ) {
			array_push( $lines, '> ' . self::clean( $facts['tagline'] ), '' );
		}
		array_push( $lines, '## ' . __( 'Sections', 'pressylo' ), '' );
		foreach ( is_array( $sections ) ? $sections : array() as $section ) {
			$url = $section instanceof WP_Term ? get_term_link( $section ) : '';
			if ( $section instanceof WP_Term && is_string( $url ) ) {
				$lines[] = '- [' . self::clean( Terms::get_name( $section ) ) . "]({$url})";
			}
		}
		if ( $facts['pages'] ) {
			array_push( $lines, '', '## ' . __( 'About us', 'pressylo' ), '' );
			foreach ( $facts['pages'] as $page ) {
				$lines[] = '- [' . self::clean( $page['label'] ) . "]({$page['url']})";
			}
		}
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * One line without signs that mean something.
	 *
	 * @param string $text Any text.
	 */
	private static function clean( string $text ): string {
		return str_replace( array( '[', ']' ), '', PageDescriber::read_text( $text ) );
	}
}
