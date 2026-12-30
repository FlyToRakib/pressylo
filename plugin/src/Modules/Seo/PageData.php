<?php
/**
 * Data about the page for machines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Brand\Publication;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One connected block for each page, with the types of schema.org. It never
 * says anything that is not on the page.
 */
final class PageData {

	/**
	 * What is needed.
	 *
	 * @param ArticleData $articles    Data of articles.
	 * @param Publication $publication The newspaper.
	 * @param Brand       $brand       Its logo.
	 */
	public function __construct(
		private readonly ArticleData $articles,
		private readonly Publication $publication,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Prints the block.
	 *
	 * @param PageDescription $page The page.
	 */
	public function print( PageDescription $page ): void {
		$json = wp_json_encode( $this->describe( $page ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
		if ( is_string( $json ) ) {
			wp_print_inline_script_tag( $json, array( 'type' => 'application/ld+json' ) );
		}
	}

	/**
	 * The block.
	 *
	 * @param PageDescription $page The page.
	 * @return array<string, mixed>
	 */
	public function describe( PageDescription $page ): array {
		$parts = array( $this->describe_publication() );
		$steps = self::describe_steps( $page );
		if ( 'front' === $page->kind ) {
			$parts[] = array_filter(
				array(
					'@type'       => 'WebSite',
					'@id'         => home_url( '/#website' ),
					'url'         => home_url( '/' ),
					'name'        => $this->publication->get()['name'],
					'description' => $page->description,
					'inLanguage'  => get_bloginfo( 'language' ),
					'publisher'   => array( '@id' => self::get_publication_id() ),
				)
			);
		} elseif ( $page->article ) {
			$parts[] = $this->articles->describe( $page );
		} elseif ( $page->author ) {
			$parts[] = array(
				'@type'      => 'ProfilePage',
				'@id'        => $page->url . '#page',
				'url'        => $page->url,
				'inLanguage' => get_bloginfo( 'language' ),
				'mainEntity' => self::describe_author( $page->author ),
			);
		} elseif ( in_array( $page->kind, array( 'section', 'topic', 'coverage', 'list' ), true ) ) {
			$parts[] = self::describe_list( $page );
		} elseif ( 'page' === $page->kind ) {
			$parts[] = array_filter(
				array(
					'@type'       => 'WebPage',
					'@id'         => $page->url . '#page',
					'url'         => $page->url,
					'name'        => $page->title,
					'description' => $page->description,
					'inLanguage'  => get_bloginfo( 'language' ),
				)
			);
		}
		if ( count( $steps ) > 1 ) {
			$parts[] = array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page->url . '#breadcrumbs',
				'itemListElement' => $steps,
			);
		}
		/**
		 * Data for machines on this page.
		 *
		 * @since 0.1.0
		 *
		 * @param list<array<string, mixed>> $parts Parts with the types of schema.org.
		 * @param string                     $kind  "front", "article", "section" and so on.
		 */
		$changed = apply_filters( 'pressylo_page_data', $parts, $page->kind );
		return array(
			'@context' => 'https://schema.org',
			'@graph'   => is_array( $changed ) ? array_values( $changed ) : $parts,
		);
	}

	/**
	 * Name of the newspaper inside of the data.
	 */
	public static function get_publication_id(): string {
		return home_url( '/#publisher' );
	}

	/**
	 * The newspaper.
	 *
	 * @return array<string, mixed>
	 */
	private function describe_publication(): array {
		$facts    = $this->publication->get();
		$pictures = $this->brand->get_picture_ids();
		$logo     = wp_get_attachment_image_src( $pictures['logo'] ? $pictures['logo'] : $pictures['site_icon'], 'full' );
		$contact  = array_filter(
			array(
				'telephone' => $facts['phone'],
				'email'     => $facts['email'],
				'url'       => $facts['pages']['contact']['url'] ?? '',
			)
		);
		return array_filter(
			array(
				'@type'                => 'NewsMediaOrganization',
				'@id'                  => self::get_publication_id(),
				'name'                 => $facts['name'],
				'legalName'            => $facts['publisher'],
				'url'                  => home_url( '/' ),
				'logo'                 => $logo ? array(
					'@type'  => 'ImageObject',
					'url'    => $logo[0],
					'width'  => (int) $logo[1],
					'height' => (int) $logo[2],
				) : array(),
				'address'              => $facts['address'],
				'contactPoint'         => $contact ? array( '@type' => 'ContactPoint' ) + $contact : array(),
				'sameAs'               => array_column( $facts['profiles'], 'url' ),
				'masthead'             => $facts['pages']['about']['url'] ?? '',
				'publishingPrinciples' => $facts['pages']['rules']['url'] ?? '',
				'correctionsPolicy'    => $facts['pages']['corrections']['url'] ?? '',
			)
		);
	}

	/**
	 * An author.
	 *
	 * @param array<string, mixed> $author From PublicAuthors.
	 * @return array<string, mixed>
	 */
	private static function describe_author( array $author ): array {
		$photo = ShareImages::get_card( $author['photo_id'] );
		return array_filter(
			array(
				'@type'       => 'Person',
				'@id'         => $author['url'] . '#person',
				'name'        => $author['name'],
				'url'         => $author['url'],
				'jobTitle'    => $author['job_title'],
				'description' => PageDescriber::read_text( $author['biography'] ),
				'knowsAbout'  => $author['expertise'],
				'image'       => $photo['url'] ?? '',
				'sameAs'      => array_values( array_filter( $author['links'] ) ),
				'worksFor'    => array( '@id' => self::get_publication_id() ),
			)
		);
	}

	/**
	 * A list of articles.
	 *
	 * @param PageDescription $page The page.
	 * @return array<string, mixed>
	 */
	private static function describe_list( PageDescription $page ): array {
		$items = array();
		foreach ( (array) ( $GLOBALS['wp_query']->posts ?? array() ) as $post ) {
			if ( $post instanceof WP_Post ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => count( $items ) + 1,
					'url'      => (string) get_permalink( $post ),
				);
			}
		}
		return array_filter(
			array(
				'@type'       => 'CollectionPage',
				'@id'         => $page->url . '#page',
				'url'         => $page->url,
				'name'        => $page->title,
				'description' => $page->description,
				'inLanguage'  => get_bloginfo( 'language' ),
				'mainEntity'  => $items ? array(
					'@type'           => 'ItemList',
					'itemListElement' => $items,
				) : array(),
			)
		);
	}

	/**
	 * The way to the page. The last step needs no address.
	 *
	 * @param PageDescription $page The page.
	 * @return list<array<string, mixed>>
	 */
	private static function describe_steps( PageDescription $page ): array {
		$steps = array();
		foreach ( $page->steps as $step ) {
			if ( '' !== $step['label'] ) {
				$steps[] = array_filter(
					array(
						'@type'    => 'ListItem',
						'position' => count( $steps ) + 1,
						'name'     => $step['label'],
						'item'     => $step['url'],
					)
				);
			}
		}
		return $steps;
	}
}
