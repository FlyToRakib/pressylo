<?php
/**
 * Posts of articles in social networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\SocialNetwork;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\FrontPage\SampleNewspaper;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Http\OutsideRequestException;
use Pressylo\Platform\Jobs\JobRunner;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One article is posted once in each account. What is not certain is never repeated by itself.
 */
final class SocialPosts {

	/**
	 * Name in the address before the number of the post, so its visits can be counted.
	 */
	public const CAMPAIGN = 'post-';

	private const MOST_ATTEMPTS = 6;
	private const CARD_SECONDS  = 120;
	private const CARD_STEP     = 20;
	private const STUCK_SECONDS = 10 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param SocialPostRepository $posts    The posts.
	 * @param SocialAccounts       $accounts Our accounts.
	 * @param Articles             $articles Who sees an article.
	 * @param PublicArticles       $published   What readers may see.
	 * @param ArticleRecords       $records  Fields of articles.
	 * @param JobRunner            $jobs     Sends in the background.
	 */
	public function __construct(
		private readonly SocialPostRepository $posts,
		private readonly SocialAccounts $accounts,
		private readonly Articles $articles,
		private readonly PublicArticles $published,
		private readonly ArticleRecords $records,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * A post of an article that this person sees.
	 *
	 * @param int   $id    The post.
	 * @param Actor $actor Who wants it.
	 * @return array<string, mixed>
	 * @throws ActionException When there is none.
	 */
	public function find( int $id, Actor $actor ): array {
		$post = $this->posts->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
		$this->articles->find_with( $post['article_id'], 'publish_social', $actor );
		return $post;
	}

	/**
	 * Plans a post.
	 *
	 * @param int                                                   $article_id The article.
	 * @param array<string, mixed>                                  $account    The account.
	 * @param array{text: string, image: string, photocard_id: int} $values     What is posted. Empty values take those of the account.
	 * @param string|null                                           $send_at    When, or null for when the article is published.
	 * @param int                                                   $user_id    Who plans it. 0 for the system.
	 * @return array<string, mixed> The post.
	 * @throws ActionException When it was posted there already, or when the text is too long.
	 */
	public function plan( int $article_id, array $account, array $values, ?string $send_at, int $user_id ): array {
		$network = $this->accounts->get_network( $account );
		$text    = trim( sanitize_textarea_field( $values['text'] ) );
		if ( '' !== $text && $network->count_text( SocialText::fill( $text, self::choose_places( $this->get_words( $article_id ), $network ), $network ) ) > $network->get_text_limit() ) {
			/* translators: 1: name of a network, 2: number of characters. */
			throw ActionException::invalid_input( array( 'text' => esc_html( sprintf( __( '%1$s allows %2$s characters.', 'pressylo' ), $network->get_label(), number_format_i18n( $network->get_text_limit() ) ) ) ) );
		}
		$row = array(
			'text'          => $text,
			'image'         => $values['image'],
			'photocard_id'  => $values['photocard_id'],
			'status'        => SocialPostStatus::Waiting->value,
			'send_at'       => $send_at,
			'attempts'      => 0,
			'sent_at'       => null,
			'sent_headline' => '',
			'is_outdated'   => false,
			'remote_id'     => '',
			'remote_url'    => '',
			'problem'       => '',
			'visit_count'   => 0,
		);
		$old = array_column( $this->posts->find_for_article( $article_id ), null, 'account_id' )[ $account['id'] ] ?? null;
		if ( $old && ! SocialPostStatus::from( $old['status'] )->is_free() ) {
			throw ActionException::invalid_input( array( 'account_id' => esc_html__( 'This article is already posted there. Take the old post away first.', 'pressylo' ) ) );
		}
		if ( $old ) {
			$this->posts->update( $old['id'], $row + array( 'created_by' => $user_id ), $old['lock_version'] );
		}
		$id = $old['id'] ?? $this->posts->insert(
			$row + array(
				'article_id' => $article_id,
				'account_id' => $account['id'],
				'network'    => $network->get_key(),
			),
			$user_id
		);
		$this->start( $send_at );
		return $this->posts->find( $id, AccessScope::everything() ) ?? array();
	}

	/**
	 * How a post will look. The network decides about the rest.
	 *
	 * @param WP_Post              $article The article.
	 * @param array<string, mixed> $account The account.
	 * @param string               $text    Its text. Empty takes the one of the account.
	 * @param string               $image   Its picture. Empty takes the one of the account.
	 * @return array{text: string, title: string, website: string, image_url: string, is_link: bool, letters_count: int}
	 */
	public function preview( WP_Post $article, array $account, string $text, string $image ): array {
		$network = $this->accounts->get_network( $account );
		$options = $this->accounts->get_options( $account );
		$words   = $this->get_words( $article->ID );
		$image   = '' === $image ? $options['image'] : $image;
		$text    = trim( sanitize_textarea_field( $text ) );
		$text    = SocialText::fill( '' === $text ? $options['text'] : $text, self::choose_places( $words, $network ), $network );
		$card    = 'card' === $image ? $this->find_card(
			array(
				'article_id'   => $article->ID,
				'photocard_id' => 0,
			)
		) : null;
		return array(
			'text'          => $text,
			'title'         => $words['headline'],
			'website'       => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			'image_url'     => $card && 'ready' === $card['status'] ? $card['url'] : SocialPictures::find( (int) get_post_thumbnail_id( $article ) )['url'],
			'is_link'       => 'link' === $image,
			'letters_count' => $network->count_text( $text ),
		);
	}

	/**
	 * Begins at once when something is due.
	 *
	 * @param string|null $send_at When.
	 */
	private function start( ?string $send_at ): void {
		if ( null !== $send_at && $send_at <= gmdate( 'Y-m-d H:i:s' ) ) {
			$this->jobs->add_once( SendSocialPostsJob::KEY );
		}
	}

	/**
	 * An article is public. What waited for it goes out, and accounts that post everything get it.
	 *
	 * @param int $article_id The article.
	 */
	public function on_published( int $article_id ): void {
		$now   = gmdate( 'Y-m-d H:i:s' );
		$known = $this->posts->find_for_article( $article_id );
		foreach ( $known as $post ) {
			if ( SocialPostStatus::Waiting->value === $post['status'] && null === $post['send_at'] ) {
				$this->posts->update( $post['id'], array( 'send_at' => $now ), $post['lock_version'] );
				$this->start( $now );
			}
		}
		$post = get_post( $article_id );
		if ( ! $post instanceof WP_Post || get_post_meta( $article_id, SampleNewspaper::MARK, true ) || (int) get_post_time( 'U', true, $post ) < time() - DAY_IN_SECONDS ) {
			return;
		}
		$sections = (array) wp_get_post_categories( $article_id );
		foreach ( $this->accounts->get_all() as $id => $account ) {
			$options = $this->accounts->get_options( $account );
			if ( $options['is_automatic'] && ! in_array( $id, array_column( $known, 'account_id' ), true ) && ( ! $options['section_ids'] || array_intersect( $options['section_ids'], $sections ) ) ) {
				$this->plan(
					$article_id,
					$account,
					array(
						'text'         => '',
						'image'        => '',
						'photocard_id' => 0,
					),
					$now,
					0
				);
			}
		}
	}

	/**
	 * An article has changed. Posts cannot follow, so somebody is told.
	 *
	 * @param int    $article_id The article.
	 * @param string $reason     "headline", "correction" or "withdrawn".
	 */
	public function on_changed( int $article_id, string $reason ): void {
		$old = array();
		foreach ( $this->posts->find_for_article( $article_id ) as $post ) {
			if ( 'withdrawn' === $reason && SocialPostStatus::Waiting->value === $post['status'] && null !== $post['send_at'] ) {
				$this->posts->update(
					$post['id'],
					array(
						'status'  => SocialPostStatus::Canceled->value,
						'problem' => __( 'The article is not public.', 'pressylo' ),
					),
					$post['lock_version']
				);
			}
			$is_old = SocialPostStatus::Sent->value === $post['status'] && ! $post['is_outdated'] && ( 'headline' !== $reason || $post['sent_headline'] !== $this->get_words( $article_id )['headline'] );
			if ( $is_old ) {
				$this->posts->update( $post['id'], array( 'is_outdated' => true ), $post['lock_version'] );
				$old[] = $post['network'];
			}
		}
		if ( $old ) {
			Events::send(
				'social_post_became_outdated',
				array(
					'article_id' => $article_id,
					'reason'     => $reason,
					'networks'   => $old,
				),
				Actor::for_system()
			);
		}
	}

	/**
	 * Sends what is due.
	 *
	 * @param callable(): bool $must_pause Whether the time is over.
	 * @return bool Whether nothing is left.
	 */
	public function send_due( callable $must_pause ): bool {
		while ( ! $must_pause() ) {
			$post = $this->posts->take_next();
			if ( ! $post ) {
				return true;
			}
			$this->send( $post );
		}
		return false;
	}

	/**
	 * Every minute: begins what is due, and ends what was cut off.
	 */
	public function run_minute(): void {
		foreach ( $this->posts->find_stuck( gmdate( 'Y-m-d H:i:s', time() - self::STUCK_SECONDS ) ) as $post ) {
			$this->fail( $post, SocialException::unknown() );
		}
		if ( $this->posts->has_due() ) {
			$this->jobs->add_once( SendSocialPostsJob::KEY );
		}
	}

	/**
	 * Sends one post.
	 *
	 * @param array<string, mixed> $post The post, taken by this process.
	 */
	private function send( array $post ): void {
		$account = $this->accounts->get_all()[ $post['account_id'] ] ?? null;
		$article = $this->published->describe( $post['article_id'] );
		if ( ! $account || ! $article ) {
			$this->posts->update(
				$post['id'],
				array(
					'status'  => SocialPostStatus::Canceled->value,
					'problem' => $account ? __( 'The article is not public.', 'pressylo' ) : __( 'The account is not connected any more.', 'pressylo' ),
				),
				$post['lock_version']
			);
			return;
		}
		$network = $this->accounts->get_network( $account );
		$options = $this->accounts->get_options( $account );
		$image   = '' === $post['image'] ? $options['image'] : $post['image'];
		$card    = 'card' === $image ? $this->find_card( $post ) : null;
		if ( null !== $card && 'waiting' === $card['status'] && time() - (int) strtotime( "{$post['send_at']} UTC" ) < self::CARD_SECONDS ) {
			// It is being drawn. Without it the photo is taken in the end.
			$this->posts->update(
				$post['id'],
				array(
					'status'   => SocialPostStatus::Waiting->value,
					'attempts' => $post['attempts'] - 1,
				),
				$post['lock_version']
			);
			$this->jobs->add( SendSocialPostsJob::KEY, array(), 0, JobRunner::PRIORITY_NORMAL, time() + self::CARD_STEP );
			return;
		}
		$words   = $this->get_words( $post['article_id'] );
		$words   = array( 'url' => self::mark_link( $words['url'], $post ) ) + $words;
		$places  = self::choose_places( $words, $network );
		$picture = $card && 'ready' === $card['status'] ? $card : SocialPictures::find( $article['image_id'] );
		$message = new SocialMessage(
			SocialText::fill( '' === $post['text'] ? $options['text'] : $post['text'], $places, $network ),
			$words['url'],
			$words['headline'],
			$words['summary'],
			$picture['url'],
			$picture['path'],
			'link' !== $image,
			"pressylo-{$post['id']}-" . strtotime( "{$post['created_at']} UTC" ) . "-{$post['attempts']}"
		);
		try {
			$sent = $network->publish( $message, $this->accounts->get_keys( $account ) );
		} catch ( SocialException $error ) {
			$this->fail( $post, $error );
			return;
		} catch ( OutsideRequestException $error ) {
			$this->fail( $post, new SocialException( esc_html( $error->getMessage() ), MINUTE_IN_SECONDS ) );
			return;
		}
		$this->posts->update(
			$post['id'],
			array(
				'status'        => SocialPostStatus::Sent->value,
				'sent_at'       => gmdate( 'Y-m-d H:i:s' ),
				'sent_headline' => $words['headline'],
				'remote_id'     => $sent['id'],
				'remote_url'    => $sent['url'],
				'problem'       => '',
			),
			$post['lock_version']
		);
	}

	/**
	 * The card of an article, or the one that a person has chosen.
	 *
	 * @param array<string, mixed> $post The post.
	 * @return array{status: string, url: string, path: string}|null Null when there will be none.
	 */
	private function find_card( array $post ): ?array {
		/**
		 * Gives the photocard for a post in a social network.
		 *
		 * @since 1.0.0
		 *
		 * @param array{status: string, url: string, path: string}|null $card         "status" is "ready" or "waiting".
		 * @param int                                                   $article_id   The article.
		 * @param int                                                   $photocard_id Chosen card, or 0.
		 */
		$card = apply_filters( 'pressylo_social_card', null, $post['article_id'], $post['photocard_id'] );
		return is_array( $card ) ? $card : null;
	}

	/**
	 * It was not sent. Some problems go away by themselves.
	 *
	 * @param array<string, mixed> $post  The post.
	 * @param SocialException      $error The problem.
	 */
	private function fail( array $post, SocialException $error ): void {
		$is_over = 0 === $error->wait_seconds || $post['attempts'] >= self::MOST_ATTEMPTS;
		$this->posts->update(
			$post['id'],
			array(
				'status'  => $is_over ? SocialPostStatus::Failed->value : SocialPostStatus::Waiting->value,
				'send_at' => $is_over ? $post['send_at'] : gmdate( 'Y-m-d H:i:s', time() + $error->wait_seconds * $post['attempts'] ),
				'problem' => mb_substr( wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ), 0, 1000 ),
			),
			$post['lock_version']
		);
		if ( $error->needs_account ) {
			$this->accounts->mark_as_broken( $post['account_id'] );
		}
		if ( $is_over ) {
			Events::send(
				'social_post_failed',
				array(
					'social_post_id' => $post['id'],
					'article_id'     => $post['article_id'],
					'network'        => $post['network'],
					'problem'        => $error->getMessage(),
				),
				Actor::for_system()
			);
		}
	}

	/**
	 * A person wants to try it again.
	 *
	 * @param array<string, mixed> $post The post.
	 * @return array<string, mixed>
	 * @throws ActionException When it has not failed.
	 */
	public function retry( array $post ): array {
		if ( ! in_array( $post['status'], array( SocialPostStatus::Failed->value, SocialPostStatus::Canceled->value ), true ) ) {
			throw ActionException::invalid_input( array( 'social_post_id' => esc_html__( 'Only a post that was not sent can be tried again.', 'pressylo' ) ) );
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		$this->posts->update(
			$post['id'],
			array(
				'status'   => SocialPostStatus::Waiting->value,
				'attempts' => 0,
				'send_at'  => $now,
				'problem'  => '',
			),
			$post['lock_version']
		);
		$this->start( $now );
		return $this->posts->find( $post['id'], AccessScope::everything() ) ?? array();
	}

	/**
	 * Stops a post, or takes it away from the network.
	 *
	 * @param array<string, mixed> $post The post.
	 * @return array<string, mixed>
	 * @throws ActionException When it cannot be stopped now.
	 */
	public function cancel( array $post ): array {
		if ( SocialPostStatus::Sending->value === $post['status'] ) {
			throw ActionException::invalid_input( array( 'social_post_id' => esc_html__( 'It is being sent at this moment. Try again in a minute.', 'pressylo' ) ) );
		}
		$is_sent = SocialPostStatus::Sent->value === $post['status'];
		if ( $is_sent ) {
			$account = $this->accounts->find( $post['account_id'] );
			try {
				$this->accounts->get_network( $account )->delete( $post['remote_id'], $this->accounts->get_keys( $account ) );
			} catch ( SocialException | OutsideRequestException $error ) {
				throw ActionException::invalid_input( array( 'social_post_id' => esc_html( wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ) ) ) );
			}
		}
		$this->posts->update(
			$post['id'],
			array(
				'status'     => $is_sent ? SocialPostStatus::Removed->value : SocialPostStatus::Canceled->value,
				'remote_id'  => '',
				'remote_url' => '',
				'problem'    => '',
			),
			$post['lock_version']
		);
		return $this->posts->find( $post['id'], AccessScope::everything() ) ?? array();
	}

	/**
	 * X takes much more money for a post with a link, so our posts there have none.
	 *
	 * @param array{headline: string, summary: string, section: string, url: string} $words   From get_words().
	 * @param SocialNetwork                                                          $network Where it is posted.
	 * @return array<string, string>
	 */
	private static function choose_places( array $words, SocialNetwork $network ): array {
		return 'x_profile' === $network->get_key() ? array( 'url' => '' ) + $words : $words;
	}

	/**
	 * An address that says from which post a reader comes.
	 *
	 * @param string               $url  Address of the article.
	 * @param array<string, mixed> $post The post.
	 */
	private static function mark_link( string $url, array $post ): string {
		return add_query_arg(
			array(
				'utm_source'   => $post['network'],
				'utm_medium'   => 'social',
				'utm_campaign' => self::CAMPAIGN . $post['id'],
			),
			$url
		);
	}

	/**
	 * Words for the places of a text.
	 *
	 * @param int $article_id The article.
	 * @return array{headline: string, summary: string, section: string, url: string}
	 */
	private function get_words( int $article_id ): array {
		$post = get_post( $article_id );
		if ( ! $post instanceof WP_Post ) {
			return array(
				'headline' => '',
				'summary'  => '',
				'section'  => '',
				'url'      => '',
			);
		}
		$row   = $this->records->get( $post );
		$clean = static fn( string $text ): string => trim( wp_specialchars_decode( wp_strip_all_tags( $text ), ENT_QUOTES ) );
		return array(
			'headline' => $clean( '' === trim( (string) $row['social_headline'] ) ? $post->post_title : $row['social_headline'] ),
			'summary'  => $clean( $post->post_excerpt ),
			'section'  => $clean( PublicArticles::describe_section( $row['main_section_id'] )['name'] ),
			'url'      => (string) get_permalink( $post ),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'           => $number,
			'article_id'   => $number,
			'headline'     => $text,
			'account_id'   => $number,
			'network'      => $text,
			'label'        => $text,
			'account_name' => $text,
			'text'         => $text,
			'image'        => $text,
			'status'       => InputFields::choice( array_column( SocialPostStatus::cases(), 'value' ) ),
			'send_at'      => $text,
			'sent_at'      => $text,
			'is_outdated'  => InputFields::flag(),
			'url'          => $text,
			'visit_count'  => $number,
			'problem'      => $text,
		);
	}

	/**
	 * A post for people and programs.
	 *
	 * @param array<string, mixed> $post The post.
	 * @return array<string, mixed>
	 */
	public function describe( array $post ): array {
		$account = $this->accounts->get_all()[ $post['account_id'] ] ?? null;
		$moment  = Moment::format( ... );
		return array(
			'id'           => $post['id'],
			'article_id'   => $post['article_id'],
			'headline'     => wp_specialchars_decode( (string) get_post_field( 'post_title', $post['article_id'] ), ENT_QUOTES ),
			'account_id'   => $post['account_id'],
			'network'      => $post['network'],
			'label'        => $account ? $this->accounts->get_network( $account )->get_label() : $post['network'],
			'account_name' => $account['name'] ?? '',
			'text'         => $post['text'],
			'image'        => $post['image'],
			'status'       => $post['status'],
			'send_at'      => $moment( $post['send_at'] ),
			'sent_at'      => $moment( $post['sent_at'] ),
			'is_outdated'  => $post['is_outdated'],
			'url'          => $post['remote_url'],
			'visit_count'  => $post['visit_count'],
			'problem'      => $post['problem'],
		);
	}
}
