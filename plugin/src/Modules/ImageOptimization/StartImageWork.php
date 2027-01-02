<?php
/**
 * Starts the work on older images.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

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
 * In the background, also when the page is closed.
 */
final class StartImageWork extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImageWork $work Does it.
	 */
	public function __construct( private readonly ImageWork $work ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'image_optimization.start_image_work',
			__( 'Optimize existing images', 'pressylo' ),
			__( 'Makes light files for images that were uploaded earlier, in the background. After a pause it goes on where it stopped. The uploaded images and their old files stay.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe( ImageWork::get_fields() ),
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
	 * @throws ActionException When the server cannot write light files.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( ! ImageConverter::can_write() ) {
			throw new ActionException( 'not_possible', esc_html__( 'This server cannot make WebP files. Please ask your hosting company to switch on WebP in PHP (GD or Imagick).', 'pressylo' ), 409 );
		}
		$before = $this->work->describe()['state'];
		$this->work->start( $context->actor->user_id );
		$work = $this->work->describe();
		$context->record_change( RecordChange::create( 'setting', 0, __( 'Optimize existing images', 'pressylo' ), array( 'state' => $before ), array( 'state' => $work['state'] ) ) );
		return $work;
	}
}
