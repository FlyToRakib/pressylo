<?php
/**
 * Remove an entry of an old address.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Access\AccessScope;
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
 * Part of the search module.
 */
final class DeleteRedirect extends Action {

	/**
	 * What is needed.
	 *
	 * @param RedirectRepository $rows The entries.
	 */
	public function __construct( private readonly RedirectRepository $rows ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.delete_redirect',
			__( 'Remove a redirect', 'pressylo' ),
			__( 'Removes an old or missing address from the list.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_redirects',
			InputFields::describe( array( 'redirect_id' => InputFields::id() ) ),
			InputFields::describe( array( 'id' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Administration,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is none.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->rows->find( $input['redirect_id'], AccessScope::everything() ) ?? throw ActionException::not_found();
		$this->rows->delete_forever( $row['id'] );
		$context->record_change( RecordChange::create( 'redirect', $row['id'], $row['path'], array( 'target' => $row['target'] ), array() ) );
		return array( 'id' => $row['id'] );
	}
}
