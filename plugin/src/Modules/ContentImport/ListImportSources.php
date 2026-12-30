<?php
/**
 * Lists sources.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the number of items that wait.
 */
final class ListImportSources extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportSourceRepository $table All sources.
	 * @param ImportedItemRepository $items What waits.
	 */
	public function __construct(
		private readonly ImportSourceRepository $table,
		private readonly ImportedItemRepository $items,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.list_import_sources',
			__( 'List sources of articles', 'pressylo' ),
			__( 'Lists apps, feeds, outside APIs and tables that bring articles.', 'pressylo' ),
			ActionEffect::Read,
			'manage_imports',
			InputFields::describe( array() ),
			InputFields::describe( array( 'sources' => InputFields::describe_list( ImportSources::get_fields() ) ) )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		$waiting = $this->items->count_waiting();
		return array( 'sources' => array_map( static fn( array $row ): array => ImportSources::describe( $row, $waiting[ $row['id'] ] ?? 0 ), $this->table->find_all() ) );
	}
}
