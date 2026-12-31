<?php
/**
 * Tags for search engines and social networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Core\Container;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Brand\Publication;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints what PageDescription says into the head of the page.
 */
final class HeadTags {

	private const SHORT_EXCERPT = 60;

	/**
	 * What is needed.
	 *
	 * @param PageDescriber  $pages       What the page is about.
	 * @param PageData       $data        The same for machines.
	 * @param SearchSettings $settings    Codes of the search engines.
	 * @param Publication    $publication Name of the newspaper.
	 * @param Brand          $brand       Its picture for sharing.
	 */
	public function __construct(
		private readonly PageDescriber $pages,
		private readonly PageData $data,
		private readonly SearchSettings $settings,
		private readonly Publication $publication,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		$tags = static fn(): self => $container->get( self::class );
		add_filter( 'wp_robots', static fn( array $robots ): array => $tags()->set_robots( $robots ), 20 );
		if ( '' !== OtherSeoPlugins::find() ) {
			return;
		}
		remove_action( 'wp_head', 'rel_canonical' );
		add_filter( 'document_title_parts', static fn( array $parts ): array => $tags()->set_title( $parts ), 20 );
		add_action( 'wp_head', static fn() => $tags()->print_tags(), 1 );
		// The themes Hello Elementor and Hello Biz write a second description.
		add_filter( 'hello_elementor_description_meta_tag', '__return_false' );
		add_filter( 'hello-plus-theme/settings/description_meta_tag', '__return_true' );
	}

	/**
	 * Own title of an article for search engines.
	 *
	 * @param array<string, string> $parts Of the title.
	 * @return array<string, string>
	 */
	private function set_title( array $parts ): array {
		$page = $this->pages->get();
		return 'article' === $page->kind && '' !== $page->title ? array( 'title' => $page->title ) + $parts : $parts;
	}

	/**
	 * Whether the page may be found, and how much of it may be shown.
	 *
	 * @param array<string, bool|int|string> $robots Rules so far.
	 * @return array<string, bool|int|string>
	 */
	private function set_robots( array $robots ): array {
		$page = $this->pages->get();
		if ( ! $page->is_indexed ) {
			unset( $robots['max-image-preview'] );
			return array( 'noindex' => true ) + $robots + array( 'follow' => empty( $robots['nofollow'] ) );
		}
		if ( 'none' === $page->excerpt_rule ) {
			unset( $robots['max-image-preview'] );
			$robots['nosnippet'] = true;
		} elseif ( 'short' === $page->excerpt_rule ) {
			$robots['max-snippet'] = self::SHORT_EXCERPT;
		}
		return $robots;
	}

	/**
	 * Prints all tags.
	 */
	private function print_tags(): void {
		$page     = $this->pages->get();
		$settings = $this->settings->read();
		if ( 'front' === $page->kind ) {
			self::print_meta( 'name', 'google-site-verification', $settings['google_code'] );
			self::print_meta( 'name', 'msvalidate.01', $settings['bing_code'] );
		}
		self::print_meta( 'name', 'description', $page->description );
		if ( '' !== $page->url ) {
			echo '<link rel="canonical" href="' . esc_url( $page->url ) . '">' . "\n";
		}
		if ( ! in_array( $page->kind, array( 'other', 'list' ), true ) || $page->is_indexed ) {
			$this->print_card( $page );
			$this->data->print( $page );
		}
	}

	/**
	 * The card that social networks show.
	 *
	 * @param PageDescription $page The page.
	 */
	private function print_card( PageDescription $page ): void {
		$pictures = $this->brand->get_picture_ids();
		$image    = null;
		foreach ( array( $page->image_id, $pictures['share_image'] ) as $id ) {
			$image ??= ShareImages::get_card( $id );
		}
		/**
		 * Gives a picture for pages without a photo, made from the brand.
		 *
		 * @param array{url: string, width: int, height: int, alt: string}|null $image The picture.
		 */
		$image ??= apply_filters( 'pressylo_brand_share_image', null ) ?? ShareImages::get_card( $pictures['logo'] );
		self::print_meta( 'property', 'og:type', 'article' === $page->kind ? 'article' : ( 'author' === $page->kind ? 'profile' : 'website' ) );
		self::print_meta( 'property', 'og:site_name', $this->publication->get()['name'] );
		self::print_meta( 'property', 'og:locale', str_replace( '-', '_', get_bloginfo( 'language' ) ) );
		self::print_meta( 'property', 'og:title', $page->social_title );
		self::print_meta( 'property', 'og:description', $page->description );
		self::print_meta( 'property', 'og:url', $page->url );
		if ( isset( $page->article['id'] ) ) {
			/**
			 * Changes the picture of an article for shared links.
			 *
			 * @param array{url: string, width: int, height: int, alt: string}|null $image      The picture.
			 * @param int                                                           $article_id The article.
			 */
			$image = apply_filters( 'pressylo_share_image', $image, $page->article['id'] );
		}
		if ( $image ) {
			self::print_meta( 'property', 'og:image', $image['url'] );
			self::print_meta( 'property', 'og:image:width', (string) $image['width'] );
			self::print_meta( 'property', 'og:image:height', (string) $image['height'] );
			self::print_meta( 'property', 'og:image:alt', $image['alt'] );
		}
		if ( $page->article ) {
			self::print_meta( 'property', 'article:published_time', $page->article['published_at'] );
			self::print_meta( 'property', 'article:modified_time', $page->article['updated_at'] );
			self::print_meta( 'property', 'article:section', $page->article['section']['name'] );
		}
		self::print_meta( 'name', 'twitter:card', $image && $image['width'] >= 600 ? 'summary_large_image' : 'summary' );
	}

	/**
	 * Prints one tag. An empty one says nothing.
	 *
	 * @param string $kind  "name" or "property".
	 * @param string $name  Its name.
	 * @param string $value Its value.
	 */
	private static function print_meta( string $kind, string $name, string $value ): void {
		if ( '' !== $value ) {
			echo '<meta ' . esc_attr( $kind ) . '="' . esc_attr( $name ) . '" content="' . esc_attr( $value ) . '">' . "\n";
		}
	}
}
