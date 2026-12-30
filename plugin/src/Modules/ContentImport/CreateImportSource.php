<?php
/**
 * Adds a source.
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
 * An app gets its own key, which can only send. It is shown once.
 */
final class CreateImportSource extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportSources $sources Their rules.
	 * @param ApiKeys       $keys    Makes the key of an app.
	 */
	public function __construct(
		private readonly ImportSources $sources,
		private readonly ApiKeys $keys,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.create_import_source',
			__( 'Add a source of articles', 'pressylo' ),
			__( 'Adds an app, a feed, an outside API or a table. Articles from it become drafts at first.', 'pressylo' ),
			ActionEffect::Write,
			'manage_imports',
			InputFields::describe( array( 'source_type' => InputFields::choice( ImportSources::TYPES ) ) + ImportSources::get_input_fields(), array( 'source_type', 'name' ) ),
			InputFields::describe( ImportSources::get_fields() + array( 'key' => array( 'type' => 'string' ) ) ),
			AuditGroup::Security,
			is_interactive_only: true,
			needs_step_up: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$key    = '';
		$key_id = 0;
		if ( 'app' === $input['source_type'] ) {
			list( $row, $key ) = $this->keys->create(
				array(
					'name'        => $input['name'],
					'permissions' => array( 'submit_items' ),
				),
				$context->actor
			);
			$key_id            = $row['id'];
		}
		$source = $this->sources->create( $input['source_type'], $input, $key_id, $context->actor );
		$context->record_change( RecordChange::create( 'import_source', $source['id'], $source['name'], array(), array_intersect_key( $source, array_flip( array( 'name', 'url', 'rights', 'result_mode', 'is_indexed_before_review', 'is_trusted', 'hourly_limit', 'daily_limit', 'status' ) ) ) ) );
		return ImportSources::describe( $source ) + array( 'key' => $key );
	}
}
