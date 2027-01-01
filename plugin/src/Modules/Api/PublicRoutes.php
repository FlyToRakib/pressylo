<?php
/**
 * Addresses that everybody can read.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ModuleRegistry;
use Pressylo\Modules\Analytics\MostRead;
use Pressylo\Modules\Articles\ReaderLists;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\FrontPage\FrontPage;
use Pressylo\Modules\FrontPage\PlannedPage;
use Pressylo\Modules\LiveBlogs\LiveBlogView;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Limits\RateLimiter;
use Pressylo\Platform\Rest\ActionRoutes;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Below pressylo/v1/public. Only published articles, only reading. Each answer
 * may be kept for a minute, so many readers cost little.
 */
final class PublicRoutes {

	public const BASE = '/public';

	private const SECONDS      = MINUTE_IN_SECONDS;
	private const CALLS        = 120;
	private const MOST_IN_PAGE = 50;

	/**
	 * What is needed.
	 *
	 * @param ApiSettings    $settings  Whether it is on.
	 * @param PublicData     $data      Describes articles.
	 * @param ReaderLists    $lists     Finds articles.
	 * @param ModuleRegistry $modules   Which modules are on.
	 * @param Container      $container Parts of modules that may be off.
	 * @param RateLimiter    $limiter   Stops too many calls.
	 */
	public function __construct(
		private readonly ApiSettings $settings,
		private readonly PublicData $data,
		private readonly ReaderLists $lists,
		private readonly ModuleRegistry $modules,
		private readonly Container $container,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Adds the routes.
	 */
	public function register(): void {
		if ( ! $this->settings->has_public_api() ) {
			return;
		}
		$page = array(
			'page'     => self::number( 1, 1000, 1 ),
			'per_page' => self::number( 1, self::MOST_IN_PAGE, 10 ),
		);
		$id   = self::number( 0, PHP_INT_MAX, 0 );
		$this->add(
			'/articles',
			$page + array(
				'section' => $id,
				'topic'   => $id,
				'author'  => $id,
				'format'  => array(
					'type'    => 'string',
					'enum'    => array( '', ...StoryFormat::list_keys() ),
					'default' => '',
				),
			),
			$this->list_articles( ... )
		);
		$this->add( '/articles/(?P<id>\d+)', array(), fn( array $input ): ?array => $this->data->describe_whole_article( (int) $input['id'] ) );
		$this->add( '/sections', array(), static fn(): array => self::list_terms( Terms::SECTION ) );
		$this->add( '/topics', $page, static fn( array $input ): array => self::list_terms( Terms::TOPIC, $input['per_page'], $input['page'] ) );
		$this->add( '/authors', array(), fn(): array => array( 'items' => $this->data->list_authors( 200 ) ) );
		$this->add( '/front-page', array(), $this->describe_front_page( ... ) );
		$this->add( '/live/(?P<id>\d+)', array(), fn( array $input ): ?array => $this->describe_live_blog( (int) $input['id'] ) );
		$this->add(
			'/most-read',
			array(
				'period'  => array(
					'type'    => 'string',
					'enum'    => MostRead::PERIODS,
					'default' => 'day',
				),
				'section' => $id,
			),
			$this->list_most_read( ... )
		);
		$this->add(
			'/search',
			$page + array(
				'words'   => array(
					'type'      => 'string',
					'required'  => true,
					'minLength' => 2,
					'maxLength' => 100,
				),
				'section' => $id,
			),
			$this->search( ... )
		);
	}

	/**
	 * Adds one route.
	 *
	 * @param non-falsy-string                                            $route  Its path.
	 * @param array<string, array<string, mixed>>                         $fields What can be asked.
	 * @param callable(array<string, mixed>): (array<string, mixed>|null) $work Makes the answer. Null when there is nothing.
	 */
	private function add( string $route, array $fields, callable $work ): void {
		register_rest_route(
			ActionRoutes::REST_NAMESPACE,
			self::BASE . $route,
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true', // Public endpoint: only published articles.
				'args'                => $fields,
				'callback'            => function ( WP_REST_Request $request ) use ( $work ): WP_REST_Response {
					$wait = $this->limiter->count( 'public_api:' . RateLimiter::get_connection( Actor::for_visitor()->address ), self::CALLS, MINUTE_IN_SECONDS );
					if ( $wait > 0 ) {
						return ActionRoutes::create_error( ActionException::too_many_requests( $wait ) );
					}
					$answer = $work( $request->get_params() );
					if ( null === $answer ) {
						return ActionRoutes::create_error( ActionException::not_found() );
					}
					return new WP_REST_Response(
						$answer,
						200,
						array(
							'Cache-Control' => 'public, max-age=' . self::SECONDS,
							'X-Robots-Tag'  => 'noindex',
						)
					);
				},
			)
		);
	}

	/**
	 * A number that can be asked for.
	 *
	 * @param int $least Smallest.
	 * @param int $most  Largest.
	 * @param int $usual When nothing is said.
	 * @return array<string, mixed>
	 */
	private static function number( int $least, int $most, int $usual ): array {
		return array(
			'type'    => 'integer',
			'minimum' => $least,
			'maximum' => $most,
			'default' => $usual,
		);
	}

	/**
	 * Newest articles.
	 *
	 * @param array<string, mixed> $input What was asked.
	 * @return array<string, mixed>
	 */
	private function list_articles( array $input ): array {
		$term_id = $input['topic'] ? $input['topic'] : $input['section'];
		$found   = match ( true ) {
			$term_id > 0         => $this->lists->get_page_of( 'term', $term_id, $input['per_page'], $input['page'] ),
			$input['author'] > 0 => $this->lists->get_page_of( 'author', $input['author'], $input['per_page'], $input['page'] ),
			default              => $this->lists->get_latest_page( $input['format'], $input['per_page'], $input['page'] ),
		};
		return $this->describe_page( $found['ids'], $found['count'], $input );
	}

	/**
	 * One page of a list.
	 *
	 * @param list<int>            $ids   Articles on this page.
	 * @param int                  $count Articles in all.
	 * @param array<string, mixed> $input What was asked.
	 * @return array<string, mixed>
	 */
	private function describe_page( array $ids, int $count, array $input ): array {
		return array(
			'items'      => $this->data->describe_articles( $ids ),
			'count'      => $count,
			'page_count' => (int) ceil( $count / $input['per_page'] ),
		);
	}

	/**
	 * Articles with some words.
	 *
	 * @param array<string, mixed> $input What was asked.
	 * @return array<string, mixed>
	 */
	private function search( array $input ): array {
		$ids = $this->lists->find_by_words( $input['words'], $input['section'] );
		return $this->describe_page( array_slice( $ids, ( $input['page'] - 1 ) * $input['per_page'], $input['per_page'] ), count( $ids ), $input );
	}

	/**
	 * Sections or topics.
	 *
	 * @param string $taxonomy Which.
	 * @param int    $size     How many. 0 for all.
	 * @param int    $page     Number of the page.
	 * @return array{items: list<array<string, mixed>>}
	 */
	private static function list_terms( string $taxonomy, int $size = 0, int $page = 1 ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => $size > 0,
				'orderby'    => $size > 0 ? 'count' : 'name',
				'order'      => $size > 0 ? 'DESC' : 'ASC',
				'number'     => $size,
				'offset'     => ( $page - 1 ) * $size,
			)
		);
		$terms = array_values( array_filter( is_array( $terms ) ? $terms : array(), static fn( mixed $term ): bool => $term instanceof WP_Term ) );
		return array( 'items' => array_map( static fn( WP_Term $term ): array => PublicData::describe_term( $term ) + array( 'parent_id' => $term->parent ), $terms ) );
	}

	/**
	 * The front page as it is now.
	 *
	 * @return array{zones: list<array<string, mixed>>}
	 */
	private function describe_front_page(): array {
		$zones = array();
		foreach ( $this->container->get( FrontPage::class )->get( PlannedPage::front() )['zones'] as $key => $zone ) {
			$zones[] = array(
				'zone'     => $key,
				'label'    => $zone['label'],
				'url'      => $zone['url'],
				'articles' => $this->data->describe_articles( $zone['articles'] ),
			);
		}
		return array( 'zones' => $zones );
	}

	/**
	 * Entries of a live blog.
	 *
	 * @param int $id Its article.
	 * @return array<string, mixed>|null
	 */
	private function describe_live_blog( int $id ): ?array {
		if ( ! $this->is_on( 'live_blogs' ) || ! $this->data->describe_article( $id ) ) {
			return null;
		}
		$live = $this->container->get( LiveBlogView::class )->get( $id );
		return '' === $live['status'] ? null : array(
			'status'  => $live['status'],
			'updates' => array_map( fn( array $update ): array => array_diff_key( $update, array( 'image_id' => true ) ) + array( 'image' => $this->data->describe_image( $update['image_id'] ) ), $live['updates'] ),
		);
	}

	/**
	 * The most read articles, without their numbers.
	 *
	 * @param array<string, mixed> $input What was asked.
	 * @return array{items: list<array<string, mixed>>}
	 */
	private function list_most_read( array $input ): array {
		$ids = $this->is_on( 'analytics' ) ? array_keys( $this->container->get( MostRead::class )->find( $input['period'], $input['section'] ) ) : array();
		return array( 'items' => $this->data->describe_articles( array_slice( $ids, 0, 20 ) ) );
	}

	/**
	 * Whether a module is on.
	 *
	 * @param string $key Its name.
	 */
	private function is_on( string $key ): bool {
		return in_array( $key, array_map( static fn( Module $module ): string => $module->get_key(), array_values( $this->modules->get_enabled() ) ), true );
	}
}
