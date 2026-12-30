<?php
/**
 * Lead an old address to a new one.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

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
final class CreateRedirect extends Action {

	/**
	 * What is needed.
	 *
	 * @param Redirects $redirects The work.
	 */
	public function __construct( private readonly Redirects $redirects ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.create_redirect',
			__( 'Lead an old address to a new one', 'pressylo' ),
			__( 'Readers and search engines who ask for the old address come to the new one, or hear that the page is gone.', 'pressylo' ),
			ActionEffect::Write,
			'manage_redirects',
			InputFields::describe(
				array(
					'path'        => InputFields::text( 2000, 1 ),
					'target'      => array( 'default' => '' ) + InputFields::text( 2000 ),
					'status_code' => array(
						'type'    => 'integer',
						'enum'    => Redirects::CODES,
						'default' => 301,
					),
				),
				array( 'path' )
			),
			InputFields::describe( Redirects::get_fields() ),
			AuditGroup::Administration
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it cannot work.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->redirects->save( $input['path'], $input['target'], $input['status_code'], $context->actor->user_id );
		$context->record_change(
			RecordChange::create(
				'redirect',
				$row['id'],
				$row['path'],
				array(),
				array(
					'target'      => $row['target'],
					'status_code' => $row['status_code'],
				)
			)
		);
		return Redirects::describe( $row );
	}
}
