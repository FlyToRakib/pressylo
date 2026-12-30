<?php
/**
 * Lets a source publish by itself.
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
 * The person who allows it answers for it: articles go online with the rights of this person.
 */
final class TrustImportSource extends Action {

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
			'content_import.trust_import_source',
			__( 'Let a source publish by itself', 'pressylo' ),
			__( 'Articles of this source go online without a person when all checks are passed.', 'pressylo' ),
			ActionEffect::Write,
			'trust_import_sources',
			InputFields::describe(
				array(
					'source_id'  => InputFields::id(),
					'version'    => InputFields::id(),
					'is_trusted' => InputFields::flag(),
				)
			),
			InputFields::describe( ImportSources::get_fields() ),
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
	 * @throws ActionException When its texts may not be printed.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old    = $this->sources->find( $input['source_id'] );
		$source = $this->sources->trust( $old, $input['is_trusted'], $input['version'], $context->actor );
		$context->record_change( RecordChange::create( 'import_source', $source['id'], $source['name'], array( 'is_trusted' => $old['is_trusted'] ), array( 'is_trusted' => $source['is_trusted'] ) ) );
		return ImportSources::describe( $source );
	}
}
