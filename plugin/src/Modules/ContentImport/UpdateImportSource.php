<?php
/**
 * Changes a source.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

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
 * A new address or new rights end the permission to publish.
 */
final class UpdateImportSource extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportSources $sources Their rules.
	 */
	public function __construct( private readonly ImportSources $sources ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.update_import_source',
			__( 'Change a source of articles', 'pressylo' ),
			__( 'Changes address, rules, limits and what happens with its articles.', 'pressylo' ),
			ActionEffect::Write,
			'manage_imports',
			InputFields::describe(
				array(
					'source_id' => InputFields::id(),
					'version'   => InputFields::id(),
				) + ImportSources::get_input_fields(),
				array( 'source_id', 'version' )
			),
			InputFields::describe( ImportSources::get_fields() ),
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
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old    = $this->sources->find( $input['source_id'] );
		$source = $this->sources->update( $old, $input, $input['version'], $context->actor );
		$shown  = array_flip( array( 'name', 'url', 'rights', 'result_mode', 'is_indexed_before_review', 'is_trusted', 'hourly_limit', 'daily_limit', 'status' ) );
		$context->record_change( RecordChange::create( 'import_source', $source['id'], $source['name'], array_intersect_key( $old, $shown ), array_intersect_key( $source, $shown ) ) );
		return ImportSources::describe( $source );
	}
}
