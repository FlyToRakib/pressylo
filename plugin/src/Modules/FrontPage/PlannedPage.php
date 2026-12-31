<?php
/**
 * A page that editors arrange.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Theme\ThemeSupport;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The front page, or the page of a section. Its key is "front" or "section_12".
 */
final readonly class PlannedPage {

	public const FRONT = 'front';

	private const SECTION = 'section_';

	/**
	 * One page.
	 *
	 * @param string $key        "front" or "section_12".
	 * @param int    $section_id 0 for the front page.
	 */
	private function __construct(
		public string $key,
		public int $section_id,
	) {
	}

	/**
	 * The front page.
	 */
	public static function front(): self {
		return new self( self::FRONT, 0 );
	}

	/**
	 * Page of a section.
	 *
	 * @param int $id The section.
	 */
	public static function section( int $id ): self {
		return new self( self::SECTION . $id, $id );
	}

	/**
	 * The page with this key.
	 *
	 * @param string $key From the browser.
	 * @throws ActionException When there is no such page.
	 */
	public static function from_key( string $key ): self {
		if ( self::FRONT === $key ) {
			return self::front();
		}
		$id = str_starts_with( $key, self::SECTION ) ? (int) substr( $key, strlen( self::SECTION ) ) : 0;
		if ( $id < 1 || ! get_term( $id, Terms::SECTION ) instanceof WP_Term ) {
			throw ActionException::not_found();
		}
		return self::section( $id );
	}

	/**
	 * Whether it is the front page.
	 */
	public function is_front(): bool {
		return 0 === $this->section_id;
	}

	/**
	 * Refuses somebody who only works for other sections.
	 *
	 * @param AccessScope $scope What the person may arrange.
	 * @throws ActionException When it is not allowed.
	 */
	public function check_access( AccessScope $scope ): void {
		if ( ! $this->is_inside( $scope ) ) {
			throw ActionException::permission_denied();
		}
	}

	/**
	 * Whether somebody may arrange it.
	 *
	 * @param AccessScope $scope What the person may arrange.
	 */
	public function is_inside( AccessScope $scope ): bool {
		return $scope->is_everything || in_array( $this->section_id, $scope->get_ids( 'section' ), true );
	}

	/**
	 * What people call it.
	 */
	public function get_label(): string {
		return $this->is_front() ? __( 'Front page', 'pressylo' ) : PublicArticles::describe_section( $this->section_id )['name'];
	}

	/**
	 * Its address.
	 */
	public function get_url(): string {
		return $this->is_front() ? home_url( '/' ) : PublicArticles::describe_section( $this->section_id )['url'];
	}

	/**
	 * What the theme can show here.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function get_layouts(): array {
		return $this->is_front() ? ThemeSupport::get_layouts() : ThemeSupport::get_section_layouts();
	}
}
