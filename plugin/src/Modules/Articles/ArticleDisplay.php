<?php
/**
 * The text of an article on the website.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Core\Container;
use Pressylo\Theme\ThemeSupport;
use WP_HTML_Tag_Processor;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything here works with every theme. A theme that was made for Pressylo
 * prints labels and corrections itself.
 */
final class ArticleDisplay {

	/**
	 * Class of a link that somebody pays for. The editor sets it.
	 */
	public const PAID_LINK = 'pressylo-paid-link';

	private const HEADING = '~<h([23])((?:\s[^>]*)?)>(.*?)</h\1>~is';

	/**
	 * Services where an article can be shared. "%1$s" is the address, "%2$s" the headline.
	 */
	private const SHARE_ADDRESSES = array(
		'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=%1$s' ),
		'x'        => array( 'X', 'https://x.com/intent/post?url=%1$s&text=%2$s' ),
		'whatsapp' => array( 'WhatsApp', 'https://wa.me/?text=%2$s%%20%1$s' ),
		'telegram' => array( 'Telegram', 'https://t.me/share/url?url=%1$s&text=%2$s' ),
		'linkedin' => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=%1$s' ),
	);

	/**
	 * What is needed.
	 *
	 * @param PublicArticles $articles    What readers may know.
	 * @param Corrections    $corrections What was wrong.
	 */
	public function __construct(
		private readonly PublicArticles $articles,
		private readonly Corrections $corrections,
	) {
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_filter( 'the_content', static fn( mixed $content ): string => self::is_article() ? self::add_heading_ids( (string) $content ) : (string) $content, 12 );
		add_filter( 'the_content', static fn( mixed $content ): string => $container->get( self::class )->mark_paid_links( (string) $content, (int) get_the_ID() ), 13 );
		add_filter( 'the_content', static fn( mixed $content ): string => self::is_article() && ! ThemeSupport::is_declared() ? $container->get( self::class )->add_notices( (string) $content ) : (string) $content, 110 );
	}

	/**
	 * Main headings of an article.
	 *
	 * @param WP_Post $post The article.
	 * @return list<array{id: string, label: string}>
	 */
	public static function get_outline( WP_Post $post ): array {
		preg_match_all( self::HEADING, $post->post_content, $found, PREG_SET_ORDER );
		$outline = array();
		$used    = array();
		foreach ( $found as $heading ) {
			$id = self::choose_id( $heading[2], $heading[3], $used );
			if ( '2' === $heading[1] && '' !== $id ) {
				$outline[] = array(
					'id'    => $id,
					'label' => self::read_text( $heading[3] ),
				);
			}
		}
		return $outline;
	}

	/**
	 * Gives each heading a place to jump to.
	 *
	 * @param string $content Text as readers get it.
	 */
	public static function add_heading_ids( string $content ): string {
		$used = array();
		return (string) preg_replace_callback(
			self::HEADING,
			static function ( array $heading ) use ( &$used ): string {
				$id = self::choose_id( $heading[2], $heading[3], $used );
				return '' === $id || 1 === preg_match( '/\sid\s*=/i', $heading[2] ) ? $heading[0] : "<h{$heading[1]} id=\"" . esc_attr( $id ) . "\"{$heading[2]}>{$heading[3]}</h{$heading[1]}>";
			},
			$content
		);
	}

	/**
	 * Tells search engines which links are paid for. In a paid article these are all links to other websites.
	 *
	 * @param string $content Text as readers get it.
	 * @param int    $id      The article.
	 */
	public function mark_paid_links( string $content, int $id ): string {
		if ( ! str_contains( $content, '<a ' ) || 'post' !== get_post_type( $id ) ) {
			return $content;
		}
		$is_sponsored = $this->articles->describe( $id )['is_sponsored'] ?? false;
		if ( ! $is_sponsored && ! str_contains( $content, self::PAID_LINK ) ) {
			return $content;
		}
		$own_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$links    = new WP_HTML_Tag_Processor( $content );
		while ( $links->next_tag( 'A' ) ) {
			$host = wp_parse_url( (string) $links->get_attribute( 'href' ), PHP_URL_HOST );
			if ( $links->has_class( self::PAID_LINK ) || ( $is_sponsored && $host && $host !== $own_host ) ) {
				$words = wp_parse_list( strtolower( (string) $links->get_attribute( 'rel' ) ) );
				$links->set_attribute( 'rel', implode( ' ', array_unique( array( ...$words, 'sponsored' ) ) ) );
			}
		}
		return $links->get_updated_html();
	}

	/**
	 * Links for sharing. They load nothing from the services.
	 *
	 * @param int $id The article.
	 * @return list<array{network: string, label: string, url: string}>
	 */
	public function get_share_links( int $id ): array {
		$article = $this->articles->describe( $id );
		if ( ! $article ) {
			return array();
		}
		/**
		 * Services where readers can share an article.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, array{0: string, 1: string}> $services Name and address by key. "%1$s" is the address of the article, "%2$s" its headline.
		 */
		$services = apply_filters( 'pressylo_share_services', self::SHARE_ADDRESSES );
		$links    = array();
		foreach ( is_array( $services ) ? $services : array() as $network => $service ) {
			$links[] = array(
				'network' => (string) $network,
				'label'   => (string) ( $service[0] ?? '' ),
				'url'     => sprintf( (string) ( $service[1] ?? '' ), rawurlencode( $article['url'] ), rawurlencode( html_entity_decode( $article['headline'], ENT_QUOTES, 'UTF-8' ) ) ),
			);
		}
		return $links;
	}

	/**
	 * The main video, sound or gallery.
	 *
	 * @param int $id The article.
	 * @return array{kind: string, player_html: string, image_ids: list<int>}
	 */
	public function get_lead_media( int $id ): array {
		$media  = $this->articles->describe( $id )['lead_media'] ?? array();
		$kind   = (string) ( $media['kind'] ?? '' );
		$file   = (string) ( ! empty( $media['attachment_id'] ) ? wp_get_attachment_url( (int) $media['attachment_id'] ) : '' );
		$url    = (string) ( $media['url'] ?? '' );
		$images = array_values( array_map( intval( ... ), 'gallery' === $kind ? $media['attachment_ids'] ?? array() : array() ) );
		$html   = '';
		if ( 'gallery' !== $kind && ( '' !== $file || '' !== $url ) ) {
			$source = '' !== $file ? $file : $url;
			if ( 'audio' === $kind && 1 === preg_match( '~\.(mp3|m4a|ogg|wav|flac)(\?|$)~i', $source ) ) {
				$html = '<audio controls preload="none" src="' . esc_url( $source ) . '"></audio>';
			} elseif ( 1 === preg_match( '~\.(mp4|m4v|webm|ogv|mov)(\?|$)~i', $source ) ) {
				$poster = (string) get_the_post_thumbnail_url( $id, 'large' );
				$html   = '<video controls playsinline preload="metadata" src="' . esc_url( $source ) . '"' . ( '' === $poster ? '' : ' poster="' . esc_url( $poster ) . '"' ) . '></video>';
			} else {
				// WordPress knows the big services and keeps their answer with the article.
				$embed          = $GLOBALS['wp_embed'];
				$before         = $embed->post_ID;
				$embed->post_ID = $id;
				$html           = (string) $embed->shortcode( array(), $url );
				$embed->post_ID = $before;
			}
		}
		$this->articles->prime_pictures( $images );
		return array(
			'kind'        => $kind,
			'player_html' => $html,
			'image_ids'   => $images,
		);
	}

	/**
	 * Adds what readers must know, for themes that do not know Pressylo.
	 *
	 * @param string $content The text.
	 */
	private function add_notices( string $content ): string {
		$article = $this->articles->describe( (int) get_the_ID() );
		if ( ! $article || $article['is_retracted'] ) {
			return $content;
		}
		$notices = '';
		if ( '' !== $article['label'] ) {
			$notices .= '<p class="pressylo-label"><strong>' . esc_html( $article['label'] ) . '</strong></p>';
		}
		foreach ( self::describe_format( $article ) as $label => $value ) {
			$notices .= '<p class="pressylo-note"><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . '</p>';
		}
		if ( $article['has_paid_links'] ) {
			$notices .= '<p class="pressylo-note">' . esc_html__( 'We earn money when you buy through some links in this article.', 'pressylo' ) . '</p>';
		}
		foreach ( $this->corrections->get_public( $article['id'] ) as $correction ) {
			$notices .= '<div class="pressylo-correction" role="note"><p><strong>' . esc_html( $correction['label'] ) . '</strong> <time datetime="' . esc_attr( $correction['published_at'] ) . '">' . esc_html( (string) wp_date( (string) get_option( 'date_format' ), (int) strtotime( $correction['published_at'] ) ) ) . '</time></p>' . $correction['body_html'] . '</div>';
		}
		return $notices . $content;
	}

	/**
	 * What only reviews, fact checks and interviews have, in words.
	 *
	 * @param array<string, mixed> $article What themes know about it.
	 * @return array<string, string> Value by label.
	 */
	private static function describe_format( array $article ): array {
		$fields = $article['format_fields'];
		$join   = static fn( string $first, string $second ): string => implode( ', ', array_filter( array( (string) ( $fields[ $first ] ?? '' ), (string) ( $fields[ $second ] ?? '' ) ) ) );
		return array_filter(
			match ( $article['format'] ) {
				StoryFormat::Review->value    => array(
					__( 'Reviewed', 'pressylo' ) => (string) ( $fields['reviewed_item'] ?? '' ),
					/* translators: %s: number of stars. */
					__( 'Rating', 'pressylo' )   => empty( $fields['rating'] ) ? '' : sprintf( __( '%s of 5', 'pressylo' ), number_format_i18n( (float) $fields['rating'], fmod( (float) $fields['rating'], 1.0 ) > 0 ? 1 : 0 ) ),
				),
				StoryFormat::FactCheck->value => array(
					__( 'Claim', 'pressylo' )  => $join( 'claim', 'claimed_by' ),
					__( 'Result', 'pressylo' ) => $article['verdict'],
				),
				StoryFormat::Interview->value => array( __( 'Interview with', 'pressylo' ) => $join( 'person_name', 'person_role' ) ),
				default                       => array(),
			}
		);
	}

	/**
	 * Whether the text of the article of this page is printed.
	 */
	private static function is_article(): bool {
		return is_singular( 'post' ) && in_the_loop() && is_main_query();
	}

	/**
	 * Name of a heading in addresses. Each one is different.
	 *
	 * @param string              $attributes Of the heading.
	 * @param string              $html       What is in it.
	 * @param array<string, true> $used       Names that are taken.
	 */
	private static function choose_id( string $attributes, string $html, array &$used ): string {
		$text = self::read_text( $html );
		if ( '' === $text ) {
			return '';
		}
		$id = 1 === preg_match( '/\sid\s*=\s*["\']([^"\']+)["\']/i', $attributes, $found ) ? $found[1] : AddressWords::create( $text );
		$id = '' === $id ? 'part-' . substr( md5( $text ), 0, 8 ) : $id;
		while ( isset( $used[ $id ] ) ) {
			$id .= '-2';
		}
		$used[ $id ] = true;
		return $id;
	}

	/**
	 * Words of a heading.
	 *
	 * @param string $html Its content.
	 */
	private static function read_text( string $html ): string {
		return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
	}
}
