<?php
/**
 * Push messages for readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use DateTimeImmutable;
use DateTimeZone;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\FrontPage\SampleNewspaper;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Push\PushSender;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What goes out, and to whom.
 */
final class ReaderPush {

	public const CAMPAIGN = 'pressylo-push-';

	private const GROUP            = 500;
	private const KEEP_SECONDS     = 4 * HOUR_IN_SECONDS;
	private const KEEP_BREAKING    = HOUR_IN_SECONDS;
	private const MOST_BODY_LENGTH = 150;

	/**
	 * What is needed.
	 *
	 * @param PushMessageRepository  $messages All messages.
	 * @param ReaderDeviceRepository $devices  Devices of readers.
	 * @param PushSender             $sender   Sends.
	 * @param PublicArticles         $articles What readers may see.
	 * @param ArticleRecords         $records  Fields of articles.
	 * @param PublicAuthors          $authors  Who wrote it.
	 * @param ReaderPushSettings     $settings Limits.
	 * @param Brand                  $brand    Name and icon.
	 * @param JobRunner              $jobs     Sends in the background.
	 */
	public function __construct(
		private readonly PushMessageRepository $messages,
		private readonly ReaderDeviceRepository $devices,
		private readonly PushSender $sender,
		private readonly PublicArticles $articles,
		private readonly ArticleRecords $records,
		private readonly PublicAuthors $authors,
		private readonly ReaderPushSettings $settings,
		private readonly Brand $brand,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * An article is public for the first time.
	 *
	 * @param int $article_id The article.
	 */
	public function on_published( int $article_id ): void {
		$post = get_post( $article_id );
		if ( ! $post instanceof WP_Post || get_post_meta( $article_id, SampleNewspaper::MARK, true ) || (int) get_post_time( 'U', true, $post ) < time() - DAY_IN_SECONDS ) {
			return;
		}
		$row = $this->records->get( $post );
		if ( 'off' === $row['push_mode'] ) {
			return;
		}
		if ( $row['is_breaking'] ) {
			$this->add( $article_id, PushAudience::BREAKING, 0 );
		}
		if ( $this->settings->sends_articles() ) {
			$this->add( $article_id, PushAudience::FOLLOWERS, 0 );
		}
	}

	/**
	 * Sends an article once to a group. A second time does nothing.
	 *
	 * @param int    $article_id The article.
	 * @param string $kind       One of PushAudience::KINDS.
	 * @param int    $user_id    Who wants it. 0 for the system.
	 * @return array<string, mixed>|null The message, or null when there was one already.
	 */
	public function add( int $article_id, string $kind, int $user_id ): ?array {
		if ( $this->messages->find_for( $article_id, $kind ) ) {
			return null;
		}
		$post    = get_post( $article_id );
		$article = $this->articles->describe( $article_id );
		if ( ! $post || ! $article ) {
			return null;
		}
		$own = trim( (string) $this->records->get( $post )['push_text'] );
		return $this->save(
			array(
				'article_id' => $article_id,
				'title'      => PushAudience::BREAKING === $kind ? __( 'Breaking news', 'pressylo' ) : $this->brand->get_name(),
				'body'       => wp_html_excerpt( '' === $own ? self::clean( $article['front_headline'] ) : $own, self::MOST_BODY_LENGTH, '…' ),
				'target_url' => '',
				'audience'   => $kind,
			),
			$user_id
		);
	}

	/**
	 * Saves a message and begins.
	 *
	 * @param array<string, mixed> $values  "article_id", "title", "body", "target_url" and "audience".
	 * @param int                  $user_id Who wants it.
	 * @return array<string, mixed>
	 */
	public function save( array $values, int $user_id ): array {
		$is_night = PushAudience::BREAKING !== $values['audience'] && $this->settings->is_quiet();
		$id       = $this->messages->insert(
			$values + array(
				'status'  => $is_night ? PushMessageRepository::STOPPED : PushMessageRepository::SENDING,
				'problem' => $is_night ? __( 'It was the quiet time. Only breaking news is sent then.', 'pressylo' ) : '',
			),
			$user_id
		);
		if ( ! $is_night ) {
			$this->jobs->add_once( SendReaderPushJob::KEY, PushAudience::BREAKING === $values['audience'] ? JobRunner::PRIORITY_URGENT : JobRunner::PRIORITY_NORMAL );
		}
		return $this->messages->find( $id, AccessScope::everything() ) ?? array();
	}

	/**
	 * Words without code.
	 *
	 * @param string $words Of an article.
	 */
	private static function clean( string $words ): string {
		return wp_specialchars_decode( wp_strip_all_tags( $words ), ENT_QUOTES );
	}

	/**
	 * Who would get a message.
	 *
	 * @param string $kind       One of PushAudience::KINDS.
	 * @param int    $article_id The article. 0 without one.
	 */
	private function find_audience( string $kind, int $article_id ): PushAudience {
		if ( PushAudience::BREAKING === $kind ) {
			return new PushAudience( $kind );
		}
		$topics = array();
		if ( PushAudience::FOLLOWERS === $kind ) {
			$sections = wp_get_post_categories( $article_id );
			$sections = is_array( $sections ) ? array_map( intval( ... ), $sections ) : array();
			foreach ( $sections as $id ) {
				$sections = array_merge( $sections, get_ancestors( $id, Terms::SECTION, 'taxonomy' ) );
			}
			$words  = wp_get_post_terms( $article_id, Terms::TOPIC, array( 'fields' => 'ids' ) );
			$topics = array(
				'section' => array_values( array_unique( $sections ) ),
				'topic'   => is_array( $words ) ? array_map( intval( ... ), $words ) : array(),
				'author'  => array_values( array_unique( array_column( $this->authors->read_bylines( array( $article_id ) )[ $article_id ] ?? array(), 'author_profile_id' ) ) ),
			);
		}
		return new PushAudience( $kind, $this->settings->get_most_a_day(), $topics, $article_id > 0 && null !== $this->messages->find_for( $article_id, PushAudience::BREAKING ) );
	}

	/**
	 * How many devices would get it.
	 *
	 * @param string $kind       One of PushAudience::KINDS.
	 * @param int    $article_id The article. 0 without one.
	 */
	public function count_devices( string $kind, int $article_id = 0 ): int {
		return $this->devices->count( $this->find_audience( $kind, $article_id ) );
	}

	/**
	 * How many breaking news went out today.
	 */
	public function count_breaking_today(): int {
		return $this->messages->count_since( PushAudience::BREAKING, ( new DateTimeImmutable( 'today', wp_timezone() ) )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ) );
	}

	/**
	 * Sends what is open.
	 *
	 * @param callable(): bool $must_pause Tells when the time is over.
	 * @return bool Whether everything is done.
	 */
	public function send_open( callable $must_pause ): bool {
		foreach ( $this->messages->find_open() as $message ) {
			while ( $message ) {
				if ( $must_pause() ) {
					return false;
				}
				$message = $this->send_group( $message );
			}
		}
		return true;
	}

	/**
	 * Sends to the next devices.
	 *
	 * @param array<string, mixed> $message The message.
	 * @return array<string, mixed>|null The message again when there is more to do.
	 */
	private function send_group( array $message ): ?array {
		$is_breaking = PushAudience::BREAKING === $message['audience'];
		$keep        = $is_breaking ? self::KEEP_BREAKING : self::KEEP_SECONDS;
		$article     = $message['article_id'] ? $this->find_public( $message['article_id'] ) : null;
		if ( $message['article_id'] && ! $article ) {
			$this->messages->finish( $message['id'], PushMessageRepository::STOPPED, __( 'The article was taken off the website.', 'pressylo' ) );
			return null;
		}
		if ( (int) strtotime( "{$message['created_at']} UTC" ) < time() - $keep ) {
			$this->messages->finish( $message['id'], PushMessageRepository::STOPPED, __( 'It took too long. By now it is no news any more.', 'pressylo' ) );
			return null;
		}
		$group = $this->devices->find_group( $this->find_audience( $message['audience'], (int) $message['article_id'] ), $message['last_subscription_id'], self::GROUP );
		if ( ! $group ) {
			$this->messages->finish( $message['id'], PushMessageRepository::SENT );
			return null;
		}
		$last = end( $group )['id'];
		if ( ! $this->messages->take_group( $message['id'], $message['last_subscription_id'], $last ) ) {
			return null;
		}
		$result = $this->sender->send_many( $group, $this->write( $message, $article ), $is_breaking, $keep );
		$this->devices->delete( $result['gone'] );
		if ( ! $is_breaking ) {
			$this->devices->mark_sent( $result['sent'] );
		}
		$this->messages->add( $message['id'], 'sent_count', count( $result['sent'] ) );
		return array( 'last_subscription_id' => $last ) + $message;
	}

	/**
	 * The article as it is now.
	 *
	 * @param int $id The article.
	 * @return array<string, mixed>|null
	 */
	private function find_public( int $id ): ?array {
		clean_post_cache( $id );
		$post    = get_post( $id );
		$article = $post instanceof WP_Post ? $this->articles->describe( $id ) : null;
		return $article && ! $article['is_retracted'] && 'off' !== $this->records->get( $post )['push_mode'] ? $article : null;
	}

	/**
	 * What the browser gets.
	 *
	 * @param array<string, mixed>      $message The message.
	 * @param array<string, mixed>|null $article Its article.
	 * @return array<string, string>
	 */
	private function write( array $message, ?array $article ): array {
		$image = $article && $article['image_id'] ? wp_get_attachment_image_url( $article['image_id'], 'medium_large' ) : '';
		return array(
			'title'     => $message['title'],
			'text'      => $message['body'],
			'url'       => add_query_arg(
				array(
					'utm_source'   => 'push',
					'utm_medium'   => 'push',
					'utm_campaign' => self::CAMPAIGN . $message['id'],
				),
				$article ? $article['url'] : ( '' === $message['target_url'] ? home_url( '/' ) : $message['target_url'] )
			),
			// The second message about an article takes the place of the first.
			'tag'       => $article ? "article-{$article['id']}" : "message-{$message['id']}",
			'image'     => $image ? $image : '',
			'icon'      => $this->brand->get_picture_url( 'site_icon', 192 ),
			'language'  => str_replace( '_', '-', get_locale() ),
			'direction' => is_rtl() ? 'rtl' : 'ltr',
		);
	}
}
