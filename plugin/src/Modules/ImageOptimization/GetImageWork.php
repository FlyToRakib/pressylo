<?php
/**
 * Tells how far the work on older images is.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the progress bar.
 */
final class GetImageWork extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImageWork $work Knows it.
	 */
	public function __construct( private readonly ImageWork $work ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'image_optimization.get_image_work',
			__( 'See how many existing images are optimized', 'pressylo' ),
			__( 'Tells whether existing images are being optimized, how many were checked and how many were left as they are.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe( ImageWork::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody.
		return $this->work->describe();
	}
}
