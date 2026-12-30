<?php
/**
 * Deletes a source.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Api\ApiKeys;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its key ends. Its articles stay.
 */
final class DeleteImportSource extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportSources          $sources Their rules.
	 * @param ImportSourceRepository $table   All sources.
	 * @param ApiKeys                $keys    Ends the key of an app.
	 */
	public function __construct(
		private readonly ImportSources $sources,
		private readonly ImportSourceRepository $table,
		private readonly ApiKeys $keys,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.delete_import_source',
			__( 'Delete a source of articles', 'pressylo' ),
			__( 'Nothing comes from it any more. Articles that it brought stay.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_imports',
			InputFields::describe( array( 'source_id' => InputFields::id() ) ),
			InputFields::describe( array( 'source_id' => InputFields::id() ) ),
			AuditGroup::Security,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such source.
	 */
	public function run( array $input, ActionContext $context ): array {
		$source = $this->sources->find( $input['source_id'] );
		if ( $source['api_key_id'] ) {
			$this->keys->revoke( $this->keys->find( $source['api_key_id'] ) );
		}
		$this->table->delete( $source['id'] );
		$context->record_change( RecordChange::create( 'import_source', $source['id'], $source['name'], array( 'url' => $source['url'] ), array() ) );
		return array( 'source_id' => $source['id'] );
	}
}
