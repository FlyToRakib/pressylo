<?php
/**
 * Rules of issues.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Jobs\JobRunner;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Making, filling and planning them. NewsletterSender sends them.
 */
final class NewsletterIssues {

	/**
	 * Name of a visit that comes from an issue, before its number.
	 */
	public const CAMPAIGN      = 'pressylo-issue-';
	public const MOST_ARTICLES = 30;

	/**
	 * After a long pause, only what is still news.
	 */
	private const MOST_DAYS = 8;

	/**
	 * What is needed.
	 *
	 * @param NewsletterIssueRepository $issues      All issues.
	 * @param NewsletterRepository      $newsletters All newsletters.
	 * @param NewsletterWriter          $writer      Makes the email.
	 * @param PublicArticles            $articles    Articles as readers see them.
	 * @param JobRunner                 $runner      Starts the sending.
	 */
	public function __construct(
		private readonly NewsletterIssueRepository $issues,
		private readonly NewsletterRepository $newsletters,
		private readonly NewsletterWriter $writer,
		private readonly PublicArticles $articles,
		private readonly JobRunner $runner,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$number = array( 'type' => 'integer' );
		$text   = array( 'type' => 'string' );
		return array(
			'id'              => $number,
			'version'         => $number,
			'newsletter_id'   => $number,
			'newsletter_name' => $text,
			'subject'         => $text,
			'introduction'    => $text,
			'articles'        => array(
				'type'  => 'array',
				'items' => InputFields::describe(
					array(
						'id'       => $number,
						'headline' => $text,
					)
				),
			),
			'status'          => InputFields::choice( NewsletterIssueRepository::STATES ),
			'send_at'         => $text,
			'finished_at'     => $text,
			'total_count'     => $number,
			'sent_count'      => $number,
			'failed_count'    => $number,
			'open_count'      => $number,
			'click_count'     => $number,
			'counts_opens'    => InputFields::flag(),
			'problem'         => $text,
			'url'             => $text,
		);
	}

	/**
	 * An issue for people and programs.
	 *
	 * @param array<string, mixed> $issue The issue.
	 * @return array<string, mixed>
	 */
	public function describe( array $issue ): array {
		$newsletter = $this->newsletters->find( $issue['newsletter_id'], AccessScope::everything() );
		$ids        = array_map( intval( ... ), $issue['article_ids'] );
		_prime_post_caches( $ids, false, false );
		return array(
			'id'              => $issue['id'],
			'version'         => $issue['lock_version'],
			'newsletter_id'   => $issue['newsletter_id'],
			'newsletter_name' => (string) ( $newsletter['name'] ?? '' ),
			'subject'         => $issue['subject'],
			'introduction'    => $issue['introduction'],
			'articles'        => array_map(
				static fn( int $id ): array => array(
					'id'       => $id,
					'headline' => wp_specialchars_decode( get_the_title( $id ), ENT_QUOTES ),
				),
				array_values( array_filter( $ids, static fn( int $id ): bool => 'publish' === get_post_status( $id ) ) )
			),
			'status'          => $issue['status'],
			'send_at'         => Moment::format( $issue['send_at'] ),
			'finished_at'     => Moment::format( $issue['finished_at'] ),
			'total_count'     => $issue['total_count'],
			'sent_count'      => $issue['sent_count'],
			'failed_count'    => $issue['failed_count'],
			'open_count'      => $issue['open_count'],
			'click_count'     => $issue['click_count'],
			'counts_opens'    => (bool) ( $newsletter['counts_opens'] ?? false ),
			'problem'         => $issue['problem'],
			'url'             => NewsletterIssueRepository::SENT === $issue['status'] && $newsletter ? $this->writer->get_browser_url( $newsletter, $issue['id'] ) : '',
		);
	}

	/**
	 * One issue.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->issues->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Its newsletter.
	 *
	 * @param int $id Id of the newsletter.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find_newsletter( int $id ): array {
		return $this->newsletters->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Refuses changes when it goes out or is out.
	 *
	 * @param array<string, mixed> $issue The issue.
	 * @throws ActionException When it is too late.
	 */
	public static function check_is_draft( array $issue ): void {
		if ( NewsletterIssueRepository::DRAFT !== $issue['status'] ) {
			throw new ActionException( 'issue_not_draft', esc_html__( 'This issue is planned or was sent already. Stop it first to change it.', 'pressylo' ), 409 );
		}
	}

	/**
	 * The email of an issue. What was sent stays as it was.
	 *
	 * @param array<string, mixed> $issue The issue.
	 * @return array{html: string, plain_text: string, article_ids: list<int>, ad_id: int}
	 */
	public function read_email( array $issue ): array {
		if ( '' !== $issue['html'] ) {
			return array(
				'html'        => $issue['html'],
				'plain_text'  => $issue['plain_text'],
				'article_ids' => $issue['article_ids'],
				'ad_id'       => $issue['ad_id'],
			);
		}
		return $this->writer->write( $this->find_newsletter( $issue['newsletter_id'] ), $issue );
	}

	/**
	 * Makes an issue.
	 *
	 * @param array<string, mixed> $newsletter   The newsletter.
	 * @param string               $subject      Empty takes the first headline.
	 * @param string               $introduction Words at the top.
	 * @param list<int>|null       $article_ids  Null takes what the newsletter says.
	 * @param int                  $user_id      Who makes it.
	 * @return array<string, mixed>
	 */
	public function create( array $newsletter, string $subject, string $introduction, ?array $article_ids, int $user_id ): array {
		$ids = null === $article_ids ? $this->choose_articles( $newsletter ) : $this->keep_public( $article_ids );
		$id  = $this->issues->insert(
			array(
				'newsletter_id'      => $newsletter['id'],
				'subject'            => '' === $subject ? $this->suggest_subject( $newsletter, $ids ) : $subject,
				'introduction'       => $introduction,
				'article_ids'        => $ids,
				'status'             => NewsletterIssueRepository::DRAFT,
				'html'               => '',
				'plain_text'         => '',
				'total_count'        => 0,
				'sent_count'         => 0,
				'failed_count'       => 0,
				'open_count'         => 0,
				'click_count'        => 0,
				'last_subscriber_id' => 0,
				'retry_count'        => 0,
				'ad_id'              => 0,
				'problem'            => '',
			),
			$user_id
		);
		return $this->find( $id );
	}

	/**
	 * Saves changes.
	 *
	 * @param array<string, mixed> $issue   The issue.
	 * @param array<string, mixed> $changes "subject", "introduction" and "article_ids", if they change.
	 * @param int                  $version Version that was read.
	 * @return array<string, mixed>
	 */
	public function update( array $issue, array $changes, int $version ): array {
		self::check_is_draft( $issue );
		if ( isset( $changes['article_ids'] ) ) {
			$changes['article_ids'] = $this->keep_public( $changes['article_ids'] );
		}
		$this->issues->update( $issue['id'], $changes + array( 'problem' => '' ), $version );
		return $this->find( $issue['id'] );
	}

	/**
	 * Plans the sending.
	 *
	 * @param array<string, mixed> $issue   The issue.
	 * @param string               $send_at In UTC. Empty for now.
	 * @return array<string, mixed>
	 * @throws ActionException When there is nothing in it.
	 */
	public function plan( array $issue, string $send_at = '' ): array {
		self::check_is_draft( $issue );
		if ( ! $issue['article_ids'] && '' === trim( $issue['introduction'] ) ) {
			throw ActionException::invalid_input( array( 'article_ids' => esc_html__( 'There is nothing in this issue yet.', 'pressylo' ) ) );
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		$this->issues->move_state(
			$issue['id'],
			NewsletterIssueRepository::DRAFT,
			array(
				'status'  => NewsletterIssueRepository::SCHEDULED,
				'send_at' => '' === $send_at ? $now : $send_at,
				'problem' => '',
			)
		);
		if ( '' === $send_at || $send_at <= $now ) {
			$this->runner->add_once( SendNewslettersJob::KEY, JobRunner::PRIORITY_BULK );
		}
		return $this->find( $issue['id'] );
	}

	/**
	 * Articles that the newsletter chooses by itself.
	 *
	 * @param array<string, mixed> $newsletter The newsletter.
	 * @return list<int>
	 */
	private function choose_articles( array $newsletter ): array {
		$rule   = $newsletter['fill_rule'] + array(
			'source'      => 'newest',
			'section_ids' => array(),
			'count'       => 8,
		);
		$last   = $this->issues->find_newest( $newsletter['id'] );
		$since  = max( $last['created_at'] ?? '', gmdate( 'Y-m-d H:i:s', time() - self::MOST_DAYS * DAY_IN_SECONDS ) );
		$search = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => 100,
				'fields'              => 'ids',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'date_query'          => array(
					array(
						'column' => 'post_date_gmt',
						'after'  => $since,
					),
				),
				'tax_query'           => $rule['section_ids'] ? array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- A few hundred articles of the last days, and no reader waits for it.
					array(
						'taxonomy' => Terms::SECTION,
						'terms'    => $rule['section_ids'],
					),
				) : array(),
			)
		);
		$newest = $this->keep_public( self::read_ids( $search ) );
		if ( 'most_read' === $rule['source'] ) {
			/** This filter is documented in src/Theme/functions.php */
			$read   = apply_filters(
				'pressylo_most_read',
				array(),
				array(
					'period' => 'week',
					'limit'  => 100,
				)
			);
			$newest = array_values( array_unique( array( ...array_intersect( is_array( $read ) ? $read : array(), $newest ), ...$newest ) ) );
		}
		return array_slice( $newest, 0, max( 1, min( self::MOST_ARTICLES, (int) $rule['count'] ) ) );
	}

	/**
	 * Ids of articles that were found.
	 *
	 * @param WP_Query $search A search with only "ids".
	 * @return list<int>
	 */
	private static function read_ids( WP_Query $search ): array {
		return array_values( array_filter( $search->posts ?? array(), is_int( ... ) ) );
	}

	/**
	 * Only what everybody may read.
	 *
	 * @param list<int> $ids Articles.
	 * @return list<int>
	 */
	private function keep_public( array $ids ): array {
		$ids = array_values( array_unique( $ids ) );
		$this->articles->prime( $ids );
		return $this->articles->keep_listed( $ids );
	}

	/**
	 * The first headline says most.
	 *
	 * @param array<string, mixed> $newsletter The newsletter.
	 * @param list<int>            $ids        Its articles.
	 */
	private function suggest_subject( array $newsletter, array $ids ): string {
		$headline = $ids ? wp_specialchars_decode( wp_strip_all_tags( get_the_title( $ids[0] ) ), ENT_QUOTES ) : '';
		return mb_substr( '' === $headline ? $newsletter['name'] : $headline, 0, 200 );
	}
}
