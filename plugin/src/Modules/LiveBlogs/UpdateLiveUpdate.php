<?php
/**
 * Changes an entry of a live blog.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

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
 * Its time stays.
 */
final class UpdateLiveUpdate extends Action {

	/**
	 * What is needed.
	 *
	 * @param LiveBlogs            $live    The work.
	 * @param LiveUpdateRepository $updates Their entries.
	 */
	public function __construct(
		private readonly LiveBlogs $live,
		private readonly LiveUpdateRepository $updates,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'live_blogs.update_live_update',
			__( 'Change a live entry', 'pressylo' ),
			__( 'Changes text or picture of an entry in a live blog. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'manage_live_blogs',
			InputFields::describe(
				array(
					'live_update_id' => InputFields::id(),
					'version'        => InputFields::id(),
				) + InputFields::make_optional( LiveBlogs::get_input_fields() ),
				array( 'live_update_id', 'version' )
			),
			InputFields::describe( LiveBlogs::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist or is empty.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row     = $this->live->find_update( $input['live_update_id'], $context->actor );
		$changes = LiveBlogs::read( $input + $row, $row['image_id'] );
		$this->updates->update( $row['id'], $changes, $input['version'] );
		$this->live->change( $row['article_id'] );
		$context->record_change( RecordChange::create( 'live_update', $row['id'], get_the_title( $row['article_id'] ), array_intersect_key( $row, $changes ), $changes ) );
		$context->raise_event(
			'live_update_changed',
			array(
				'article_id'     => $row['article_id'],
				'live_update_id' => $row['id'],
			)
		);
		return $this->live->describe( array( 'lock_version' => $row['lock_version'] + 1 ) + $changes + $row );
	}
}
