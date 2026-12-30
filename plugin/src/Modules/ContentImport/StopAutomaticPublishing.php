<?php
/**
 * The stop button.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It works at once, also for a job that is running.
 */
final class StopAutomaticPublishing extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportSourceRepository $table All sources.
	 */
	public function __construct( private readonly ImportSourceRepository $table ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.stop_automatic_publishing',
			__( 'Stop publishing without a person', 'pressylo' ),
			__( 'Articles of one source, or of all, only become drafts from now on.', 'pressylo' ),
			ActionEffect::Write,
			'publish_articles',
			InputFields::describe( array( 'source_id' => array( 'default' => 0 ) + InputFields::id( 0 ) ), array() ),
			InputFields::describe( array( 'stopped_count' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Security
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$count = $this->table->stop( $input['source_id'] );
		$name  = $input['source_id'] ? (string) ( $this->table->find( $input['source_id'], AccessScope::everything() )['name'] ?? '' ) : __( 'All sources', 'pressylo' );
		$context->record_change( RecordChange::create( 'import_source', $input['source_id'], $name, array( 'is_trusted' => true ), array( 'is_trusted' => false ) ) );
		return array( 'stopped_count' => $count );
	}
}
