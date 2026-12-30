<?php
/**
 * Shows how fast pages reach readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads only.
 */
final class GetCacheStatus extends Action {

	/**
	 * What is needed.
	 *
	 * @param PageCacheStatus $status Knows it.
	 */
	public function __construct( private readonly PageCacheStatus $status ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.get_cache_status',
			__( 'Show speed', 'pressylo' ),
			__( 'Tells which caches are in use, whether they work, and which pages were cleared last.', 'pressylo' ),
			ActionEffect::Read,
			'manage_cache',
			InputFields::describe( array() ),
			InputFields::describe( PageCacheStatus::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Nothing is asked.
		return $this->status->describe();
	}
}
