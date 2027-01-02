<?php
/**
 * Pauses the work on older images.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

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
 * What is done stays.
 */
final class PauseImageWork extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImageWork $work Stops it.
	 */
	public function __construct( private readonly ImageWork $work ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'image_optimization.pause_image_work',
			__( 'Pause the optimization of existing images', 'pressylo' ),
			__( 'Stops after the present image. What is optimized stays optimized.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe( ImageWork::get_fields() ),
			AuditGroup::Administration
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
		$before = $this->work->describe()['state'];
		$this->work->pause();
		$work = $this->work->describe();
		$context->record_change( RecordChange::create( 'setting', 0, __( 'Optimize existing images', 'pressylo' ), array( 'state' => $before ), array( 'state' => $work['state'] ) ) );
		return $work;
	}
}
