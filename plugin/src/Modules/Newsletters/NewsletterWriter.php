<?php
/**
 * Makes the email of an issue.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\MediaLibrary\WebsitePictures;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Brand\Publication;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It is made once, when the sending begins. So all readers get the same, even
 * when an article changes meanwhile.
 */
final class NewsletterWriter {

	/**
	 * Stands where each person gets an own link.
	 */
	public const LEAVE_MARK = '%%PRESSYLO_LEAVE_URL%%';

	private const RIGHT_TO_LEFT = '/^(ar|he|fa|ur|ps|sd|ckb|ug|azb|haz)(_|$)/';

	/**
	 * What is needed.
	 *
	 * @param PublicArticles $articles    Articles as readers see them.
	 * @param Brand          $brand       Name, logo and color.
	 * @param Publication    $publication Address of the publisher.
	 * @param PublicPages    $pages       Addresses.
	 */
	public function __construct(
		private readonly PublicArticles $articles,
		private readonly Brand $brand,
		private readonly Publication $publication,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * The email.
	 *
	 * @param array<string, mixed> $newsletter The newsletter.
	 * @param array<string, mixed> $issue      The issue.
	 * @return array{html: string, plain_text: string, article_ids: list<int>, ad_id: int}
	 */
	public function write( array $newsletter, array $issue ): array {
		$ids = array_values( array_map( intval( ... ), $issue['article_ids'] ) );
		$this->articles->prime( $ids );
		$ids = $this->articles->keep_listed( $ids );
		$this->articles->prime_pictures( $ids );
		$stories = array();
		foreach ( $ids as $id ) {
			$article = $this->articles->describe( $id );
			if ( $article ) {
				$stories[] = $this->describe_story( $article, $issue['id'], array() === $stories );
			}
		}
		/**
		 * An ad for a newsletter. The part for ads answers.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, mixed> $ad       Empty without one.
		 * @param int                  $issue_id The issue.
		 */
		$found       = apply_filters( 'pressylo_newsletter_ad', array(), $issue['id'] );
		$ad          = is_array( $found ) && isset( $found['id'], $found['url'] ) ? $found : array();
		$logo        = $this->brand->get_picture_url( 'logo' );
		$publication = $this->publication->get();
		$newsletter  = array(
			'name'         => $newsletter['name'],
			'subject'      => $issue['subject'],
			'introduction' => $issue['introduction'],
			'design'       => $newsletter['design'],
			'stories'      => $stories,
			'ad'           => $ad,
			'date'         => (string) wp_date( (string) get_option( 'date_format' ) ),
			'publication'  => $this->brand->get_name(),
			// Many mail programs cannot show WebP.
			'logo_url'     => 1 === preg_match( '/\.(png|jpe?g)$/i', $logo ) ? $logo : '',
			'color'        => $this->brand->get_accent_color(),
			'direction'    => 1 === preg_match( self::RIGHT_TO_LEFT, get_locale() ) ? 'rtl' : 'ltr',
			'language'     => str_replace( '_', '-', get_locale() ),
			'address'      => implode( ', ', array_filter( array( $publication['publisher'], (string) preg_replace( '/\s*\n\s*/', ', ', trim( $publication['address'] ) ) ) ) ),
			'browser_url'  => $this->get_browser_url( $newsletter, $issue['id'] ),
			'leave_url'    => self::LEAVE_MARK,
			'count_url'    => $newsletter['counts_opens'] ? NewsletterRoutes::get_open_url( $issue['id'] ) : '',
		);
		$file        = locate_template( 'pressylo/newsletter.php' );
		ob_start();
		load_template( '' === $file ? dirname( PRESSYLO_FILE ) . '/templates/newsletter.php' : $file, false, $newsletter );
		return array(
			'html'        => (string) ob_get_clean(),
			'plain_text'  => self::write_text( $newsletter ),
			'article_ids' => array_column( $stories, 'id' ),
			'ad_id'       => (int) ( $ad['id'] ?? 0 ),
		);
	}

	/**
	 * Address of an issue on the website.
	 *
	 * @param array<string, mixed> $newsletter The newsletter.
	 * @param int                  $issue_id   The issue.
	 */
	public function get_browser_url( array $newsletter, int $issue_id ): string {
		return $this->pages->get_url( NewslettersPage::KEY, "{$newsletter['slug']}/{$issue_id}" );
	}

	/**
	 * One article in the email.
	 *
	 * @param array<string, mixed> $article  Of PublicArticles.
	 * @param int                  $issue_id The issue.
	 * @param bool                 $is_lead  Whether it stands at the top.
	 * @return array{id: int, headline: string, kicker: string, text: string, url: string, image_url: string, image_alt: string}
	 */
	private function describe_story( array $article, int $issue_id, bool $is_lead ): array {
		$image = $article['image_id'] ? wp_get_attachment_image_src( $article['image_id'], $is_lead ? WebsitePictures::find_post_size( $article['image_id'] ) : 'medium' ) : false;
		return array(
			'id'        => $article['id'],
			'headline'  => wp_specialchars_decode( wp_strip_all_tags( $article['front_headline'] ), ENT_QUOTES ),
			'kicker'    => (string) ( '' === $article['kicker'] ? ( $article['section']['name'] ?? '' ) : $article['kicker'] ),
			'text'      => wp_html_excerpt( wp_specialchars_decode( $article['standfirst'], ENT_QUOTES ), 240, '…' ),
			'url'       => add_query_arg(
				array(
					'utm_source'   => 'newsletter',
					'utm_medium'   => 'newsletter',
					'utm_campaign' => NewsletterIssues::CAMPAIGN . $issue_id,
				),
				$article['url']
			),
			'image_url' => $image ? (string) $image[0] : '',
			'image_alt' => $image ? (string) get_post_meta( $article['image_id'], '_wp_attachment_image_alt', true ) : '',
		);
	}

	/**
	 * The same as plain text.
	 *
	 * @param array<string, mixed> $newsletter As above.
	 */
	private static function write_text( array $newsletter ): string {
		$parts = array( "{$newsletter['publication']} · {$newsletter['name']}\n{$newsletter['date']}" );
		if ( '' !== $newsletter['introduction'] ) {
			$parts[] = $newsletter['introduction'];
		}
		foreach ( $newsletter['stories'] as $story ) {
			$parts[] = implode( "\n", array_filter( array( $story['headline'], $story['text'], $story['url'] ) ) );
		}
		if ( $newsletter['ad'] ) {
			$parts[] = implode( "\n", array_filter( array( $newsletter['ad']['label'], $newsletter['ad']['headline'], $newsletter['ad']['text'], $newsletter['ad']['url'] ) ) );
		}
		/* translators: %s: internet address. */
		$parts[] = "-- \n" . sprintf( __( 'Leave this newsletter: %s', 'pressylo' ), $newsletter['leave_url'] ) . "\n" . $newsletter['address'];
		return implode( "\n\n", $parts ) . "\n";
	}
}
