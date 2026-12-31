<?php
/**
 * Job: photocards of an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\FrontPage\SampleNewspaper;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws what is wanted for a new article, and renews what is old.
 */
final class DrawPhotocardsJob extends BackgroundJob {

	public const KEY = 'photocards.draw_photocards';

	/**
	 * What is needed.
	 *
	 * @param Photocards          $photocards Draws them.
	 * @param PhotocardRepository $cards      The cards.
	 * @param PhotocardSettings   $settings   What is wanted.
	 * @param PhotocardTemplates  $templates  Their templates.
	 * @param CardContents        $contents   Knows which design suits.
	 * @param ArticleRecords      $records    Formats of articles.
	 */
	public function __construct(
		private readonly Photocards $photocards,
		private readonly PhotocardRepository $cards,
		private readonly PhotocardSettings $settings,
		private readonly PhotocardTemplates $templates,
		private readonly CardContents $contents,
		private readonly ArticleRecords $records,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Draw photocards', 'pressylo' );
	}

	/**
	 * Draws them.
	 *
	 * @param array<string, mixed> $arguments "article_id" and "is_new".
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$id = (int) $arguments['article_id'];
		$this->photocards->renew( $id );
		if ( $arguments['is_new'] && $this->is_wanted( $id ) ) {
			$key   = $this->templates->choose( ...$this->contents->suggest_designs( $id ) );
			$sizes = array_diff( $this->settings->read()['sizes'], array_column( array_filter( $this->cards->find_for_article( $id ), static fn( array $card ): bool => $card['is_automatic'] ), 'size' ) );
			foreach ( '' === $key ? array() : $sizes as $size ) {
				$card = $this->photocards->add( $id, $key, CardSize::from( $size ), array(), 0 );
				Events::send(
					'photocard_created',
					array(
						'photocard_id' => $card['id'],
						'article_id'   => $id,
						'size'         => $size,
					),
					Actor::for_system()
				);
			}
		}
		$progress->finish();
	}

	/**
	 * Whether an article will get its first card in a moment.
	 *
	 * @param int $article_id The article.
	 */
	public function will_draw( int $article_id ): bool {
		return $this->is_wanted( $article_id ) && ! $this->cards->find_for_article( $article_id );
	}

	/**
	 * Whether it is new, or will be public soon.
	 *
	 * @param WP_Post $post     The article.
	 * @param bool    $is_early Whether an approved or planned article gets its card already.
	 */
	private static function is_in_time( WP_Post $post, bool $is_early ): bool {
		return 'publish' === $post->post_status ? (int) get_post_time( 'U', true, $post ) >= time() - DAY_IN_SECONDS : $is_early && 'trash' !== $post->post_status;
	}

	/**
	 * Whether this article gets cards by itself.
	 *
	 * @param int $article_id The article.
	 */
	private function is_wanted( int $article_id ): bool {
		$settings = $this->settings->read();
		$post     = get_post( $article_id );
		// An old article that comes back or was imported needs none.
		if ( ! $settings['is_automatic'] || ! $post instanceof WP_Post || get_post_meta( $article_id, SampleNewspaper::MARK, true ) || ! self::is_in_time( $post, $settings['is_early'] ) ) {
			return false;
		}
		if ( $settings['story_formats'] && ! in_array( $this->records->get( $post )['story_format'], $settings['story_formats'], true ) ) {
			return false;
		}
		return ! $settings['section_ids'] || array_intersect( $settings['section_ids'], (array) wp_get_post_categories( $article_id ) );
	}
}
