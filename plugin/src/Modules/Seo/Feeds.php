<?php
/**
 * Improves the feeds of WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Core\Container;
use Pressylo\Modules\Articles\PublicArticles;
use WP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pictures with credit, the names of the byline, and a word before paid
 * articles. A partner gets an own address with a random key.
 */
final class Feeds {

	private const ADDRESS = '~^feed/partner/([a-f0-9]{64})$~D';

	/**
	 * The partner who asks. Empty for everybody else.
	 *
	 * @var array<string, mixed>
	 */
	private array $partner = array();

	/**
	 * What is needed.
	 *
	 * @param PartnerFeedRepository $partners Feeds of partners.
	 * @param PublicArticles        $articles What readers may know.
	 * @param SearchSettings        $settings Full or short text.
	 */
	public function __construct(
		private readonly PartnerFeedRepository $partners,
		private readonly PublicArticles $articles,
		private readonly SearchSettings $settings,
	) {
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		$feeds = static fn(): self => $container->get( self::class );
		add_action( 'parse_request', static fn( WP $request ) => $feeds()->open( $request ) );
		add_filter( 'redirect_canonical', static fn( mixed $url ): mixed => $feeds()->partner ? false : $url );
		$is_asking = false;
		add_filter(
			'pre_option_rss_use_excerpt',
			static function ( mixed $value ) use ( $feeds, &$is_asking ): mixed {
				// The default of our setting is the one of WordPress, so it asks here again.
				if ( $is_asking || ! is_feed() ) {
					return $value;
				}
				$is_asking = true;
				try {
					return $feeds()->has_full_text() ? '0' : '1';
				} finally {
					$is_asking = false;
				}
			}
		);
		add_action(
			'rss2_ns',
			static function (): void {
				echo 'xmlns:media="http://search.yahoo.com/mrss/" ';
			}
		);
		add_action( 'rss2_item', static fn() => $feeds()->print_picture() );
		add_filter( 'the_author', static fn( mixed $name ): mixed => is_feed() ? $feeds()->name_authors( (string) $name ) : $name );
		add_filter( 'the_title_rss', static fn( string $title ): string => $feeds()->add_label( $title ) );
	}

	/**
	 * Turns the address of a partner into a normal feed.
	 *
	 * @param WP $request The request.
	 */
	private function open( WP $request ): void {
		if ( 1 !== preg_match( self::ADDRESS, $request->request, $found ) ) {
			return;
		}
		$partner = $this->partners->find_by_key( $found[1] );
		if ( ! $partner ) {
			$request->query_vars = array( 'error' => '404' );
			return;
		}
		$this->partner       = $partner;
		$request->query_vars = array( 'feed' => 'rss2' ) + ( $partner['section_id'] ? array( 'cat' => $partner['section_id'] ) : array() );
		$this->partners->mark_used( $partner );
	}

	/**
	 * Whether the whole text is in the feed.
	 */
	private function has_full_text(): bool {
		return $this->partner ? $this->partner['has_full_text'] : 'full' === $this->settings->read()['feed_text'];
	}

	/**
	 * Main picture of the present article.
	 */
	private function print_picture(): void {
		$image_id = (int) get_post_thumbnail_id();
		$image    = ShareImages::get_card( $image_id );
		if ( ! $image ) {
			return;
		}
		$credit = $this->articles->get_image_credit( $image_id );
		echo '<media:content url="' . esc_url( $image['url'] ) . '" medium="image" width="' . esc_attr( (string) $image['width'] ) . '" height="' . esc_attr( (string) $image['height'] ) . '">';
		if ( '' !== $credit['caption'] ) {
			echo '<media:description>' . esc_xml( PageDescriber::read_text( $credit['caption'] ) ) . '</media:description>';
		}
		if ( '' !== $credit['credit'] ) {
			echo '<media:credit>' . esc_xml( $credit['credit'] ) . '</media:credit>';
		}
		echo '</media:content>' . "\n";
	}

	/**
	 * Names of the byline.
	 *
	 * @param string $name Name of the account.
	 */
	private function name_authors( string $name ): string {
		$names = array_column( $this->articles->get_byline( (int) get_the_ID() ), 'name' );
		return $names ? implode( ', ', $names ) : $name;
	}

	/**
	 * Says that an article is paid.
	 *
	 * @param string $title Its headline.
	 */
	private function add_label( string $title ): string {
		$article = $this->articles->describe( (int) get_the_ID() );
		return $article && $article['is_sponsored'] && '' !== $article['label'] ? esc_xml( $article['label'] ) . ': ' . $title : $title;
	}
}
