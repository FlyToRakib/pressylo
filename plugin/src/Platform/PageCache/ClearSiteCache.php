<?php
/**
 * Clears finished pages from all caches.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Cache\PreparedLists;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One page or everything.
 */
final class ClearSiteCache extends Action {

	/**
	 * What is needed.
	 *
	 * @param PageCacheCleaner $cleaner Clears.
	 * @param PreparedLists    $lists   Prepared lists.
	 * @param PageCacheStatus  $status  What people see afterwards.
	 */
	public function __construct(
		private readonly PageCacheCleaner $cleaner,
		private readonly PreparedLists $lists,
		private readonly PageCacheStatus $status,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.clear_site_cache',
			__( 'Clear the cache', 'pressylo' ),
			__( 'Makes all caches forget one page, or every page. They are made again when readers open them.', 'pressylo' ),
			ActionEffect::Write,
			'manage_cache',
			InputFields::describe( array(), array( 'url' => InputFields::text( 500 ) ) ),
			InputFields::describe( PageCacheStatus::get_fields() ),
			AuditGroup::Administration,
			calls_per_minute: 10
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the address belongs to another website.
	 */
	public function run( array $input, ActionContext $context ): array {
		$url = trim( $input['url'] ?? '' );
		if ( '' !== $url && ( ! str_starts_with( $url, home_url( '/' ) ) || ! wp_http_validate_url( $url ) && ! wp_parse_url( $url, PHP_URL_HOST ) ) ) {
			throw ActionException::invalid_input( array( 'url' => esc_html__( 'This is no address of this website.', 'pressylo' ) ) );
		}
		$this->lists->mark_as_old();
		$this->cleaner->clear( '' === $url ? new ChangedPages( is_all: true ) : new ChangedPages( addresses: array( esc_url_raw( $url ) ) ) );
		$context->record_change( RecordChange::create( 'page_cache', 0, '' === $url ? __( 'All pages', 'pressylo' ) : $url, array(), array( 'is_cleared' => true ) ) );
		return $this->status->describe();
	}
}
