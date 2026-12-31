<?php
/**
 * A planned page for the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything that the planner shows.
 */
final class PagePlanDescription {

	/**
	 * More articles than these are too many for one page.
	 */
	private const MOST_ARTICLES = 70;

	/**
	 * What is needed.
	 *
	 * @param PagePlans                  $plans    What the editors want.
	 * @param PageFiller                 $filler   Chooses the articles.
	 * @param PublicArticles             $articles Loads articles.
	 * @param FrontPageVersionRepository $versions Versions of pages.
	 * @param Articles                   $all      Who may know an article.
	 */
	public function __construct(
		private readonly PagePlans $plans,
		private readonly PageFiller $filler,
		private readonly PublicArticles $articles,
		private readonly FrontPageVersionRepository $versions,
		private readonly Articles $all,
	) {
	}

	/**
	 * Key of the page.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_key_field(): array {
		return array(
			'type'      => 'string',
			'pattern'   => '^(front|section_[1-9][0-9]*)$',
			'maxLength' => 40,
			'default'   => PlannedPage::FRONT,
		);
	}

	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text    = array( 'type' => 'string' );
		$number  = array( 'type' => 'integer' );
		$flag    = array( 'type' => 'boolean' );
		$moment  = array( 'type' => array( 'string', 'null' ) );
		$words   = array(
			'type'  => 'array',
			'items' => $text,
		);
		$article = array(
			'id'           => $number,
			'headline'     => $text,
			'section_name' => $text,
			'image_url'    => $text,
			'published_at' => $moment,
			'is_visible'   => $flag,
		);
		return InputFields::describe(
			array(
				'page_key'     => $text,
				'label'        => $text,
				'url'          => $text,
				'preview_url'  => $text,
				'version'      => $number,
				'is_draft'     => $flag,
				'goes_live_at' => $moment,
				'published_at' => $moment,
				'published_by' => $text,
				'layout'       => $text,
				'layouts'      => InputFields::describe_list(
					array(
						'key'   => $text,
						'label' => $text,
					)
				),
				'warnings'     => $words,
				'zones'        => InputFields::describe_list(
					array(
						'key'            => $text,
						'label'          => $text,
						'name'           => $text,
						'is_hidden'      => $flag,
						'is_movable'     => $flag,
						'is_hideable'    => $flag,
						'fill_mode'      => $text,
						'fill_modes'     => $words,
						'look'           => $text,
						'looks'          => $words,
						'count'          => $number,
						'min'            => $number,
						'max'            => $number,
						'takes_section'  => $flag,
						'takes_articles' => $flag,
						'section_id'     => $number,
						'coverage_id'    => $number,
						'allows_repeats' => $flag,
						'shown_section'  => $text,
						'placed'         => InputFields::describe_list(
							$article + array(
								'own_headline' => $text,
								'pinned_until' => $moment,
							)
						),
						'automatic'      => InputFields::describe_list( $article ),
					)
				),
			)
		);
	}

	/**
	 * The answer.
	 *
	 * @param PlannedPage $page  The page.
	 * @param Actor       $actor Who is asking.
	 * @return array<string, mixed>
	 */
	public function describe( PlannedPage $page, Actor $actor ): array {
		$prepared = $this->versions->find_prepared( $page->key );
		$live     = $this->versions->find_live( $page->key );
		$plan     = $this->plans->get_prepared( $page );
		$filled   = $this->filler->fill( $page, $plan );
		$ids      = array_merge( array(), ...array_values( array_column( $filled, 'articles' ) ), ...array_map( static fn( array $placed ): array => array_column( $placed, 'article_id' ), array_values( $plan->placements ) ) );
		$this->articles->prime( array_values( array_unique( $ids ) ) );
		$editor = $live ? get_user_by( 'id', $live['published_by'] ) : false;
		return array(
			'page_key'     => $page->key,
			'label'        => $page->get_label(),
			'url'          => $page->get_url(),
			'preview_url'  => FrontPage::get_preview_url( $page ),
			'version'      => $prepared['lock_version'] ?? 0,
			'is_draft'     => (bool) $prepared,
			'goes_live_at' => $prepared['goes_live_at'] ?? null,
			'published_at' => $live['published_at'] ?? null,
			'published_by' => $editor ? $editor->display_name : '',
			'layout'       => $plan->layout,
			'layouts'      => array_map(
				static fn( string $key, array $layout ): array => array(
					'key'   => $key,
					'label' => (string) ( $layout['label'] ?? $key ),
				),
				array_keys( $page->get_layouts() ),
				array_values( $page->get_layouts() )
			),
			'warnings'     => self::find_warnings( $plan, $filled ),
			'zones'        => array_map( fn( ZonePlan $zone ): array => $this->describe_zone( $zone, $plan->placements[ $zone->key ] ?? array(), $filled[ $zone->key ] ?? array(), $actor ), array_values( $plan->zones ) ),
		);
	}

	/**
	 * One zone.
	 *
	 * @param ZonePlan                                                                  $zone   The zone.
	 * @param list<array{article_id: int, headline: string, pinned_until: string|null}> $placed What editors put there.
	 * @param array<string, mixed>                                                      $filled What readers would see.
	 * @param Actor                                                                     $actor  Who is asking.
	 * @return array<string, mixed>
	 */
	private function describe_zone( ZonePlan $zone, array $placed, array $filled, Actor $actor ): array {
		$own       = array_column( $placed, 'article_id' );
		$automatic = array_values( array_diff( $filled['articles'] ?? array(), $own ) );
		return array(
			'label'          => $zone->label,
			'is_movable'     => $zone->is_movable,
			'is_hideable'    => $zone->is_hideable,
			'fill_modes'     => $zone->fill_modes,
			'looks'          => $zone->looks,
			'min'            => $zone->min,
			'max'            => $zone->max,
			'takes_section'  => $zone->takes_section(),
			'takes_articles' => $zone->takes_articles(),
			'shown_section'  => PublicArticles::describe_section( $filled['section_id'] ?? 0 )['name'],
			'placed'         => array_map(
				fn( array $article ): array => array(
					'own_headline' => $article['headline'],
					'pinned_until' => $article['pinned_until'],
				) + $this->describe_article( $article['article_id'], $actor ),
				$placed
			),
			'automatic'      => array_map( fn( int $id ): array => $this->describe_article( $id, $actor ), $automatic ),
		) + $zone->to_saved();
	}

	/**
	 * One article.
	 *
	 * @param int   $id    The article.
	 * @param Actor $actor Who is asking.
	 * @return array<string, mixed>
	 */
	private function describe_article( int $id, Actor $actor ): array {
		$article = $this->articles->describe( $id );
		$post    = get_post( $id );
		$picture = $article || $this->all->may_know( $id, $actor ) ? get_the_post_thumbnail_url( $id, 'thumbnail' ) : '';
		return array(
			'id'           => $id,
			'headline'     => $article['front_headline'] ?? ( $post ? $this->all->read_headline( $id, $actor ) : __( 'Deleted article', 'pressylo' ) ),
			'section_name' => $article['section']['name'] ?? '',
			'image_url'    => $picture ? $picture : '',
			'published_at' => $article && $post ? $post->post_date_gmt : null,
			'is_visible'   => array( $id ) === $this->articles->keep_listed( array( $id ) ),
		);
	}

	/**
	 * What makes a page tiring for readers.
	 *
	 * @param PagePlan                            $plan   The plan.
	 * @param array<string, array<string, mixed>> $filled What readers would see.
	 * @return list<string>
	 */
	private static function find_warnings( PagePlan $plan, array $filled ): array {
		$warnings = array();
		$count    = array_sum( array_map( static fn( array $zone ): int => count( $zone['articles'] ), $filled ) );
		if ( $count > self::MOST_ARTICLES ) {
			/* translators: 1: number of stories, 2: the most that are good. */
			$warnings[] = sprintf( __( 'This page has %1$d stories. More than %2$d are hard to read and load slowly.', 'pressylo' ), $count, self::MOST_ARTICLES );
		}
		$looks = array_values( array_map( static fn( string $key ): string => $plan->zones[ $key ]->look, array_keys( $filled ) ) );
		if ( count( array_keys( $looks, 'swipe_row', true ) ) > 2 ) {
			$warnings[] = __( 'More than two rows to swipe are easily overlooked. Please choose another look for one of them.', 'pressylo' );
		}
		foreach ( $looks as $place => $look ) {
			if ( 'wide_feature' === $look && 'wide_feature' === ( $looks[ $place + 1 ] ?? '' ) ) {
				$warnings[] = __( 'Two very large pictures follow each other. A block with cards between them reads better.', 'pressylo' );
				break;
			}
		}
		return $warnings;
	}
}
