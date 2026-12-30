<?php
/**
 * Shows whether the sample newspaper is there.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Also how far it is while it is added.
 */
final class GetSampleNewspaper extends Action {

	/**
	 * What is needed.
	 *
	 * @param SampleNewspaper $sample The samples.
	 */
	public function __construct( private readonly SampleNewspaper $sample ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.get_sample_newspaper',
			__( 'Show the sample newspaper', 'pressylo' ),
			__( 'Tells whether the sample articles are on the website, and how far adding or removing is.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			self::get_output_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		return $this->sample->describe();
	}
	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_output_schema(): array {
		$number = array( 'type' => 'integer' );
		return InputFields::describe(
			array(
				'state'         => InputFields::choice( array( 'none', 'adding', 'ready', 'removing' ) ),
				'done'          => $number,
				'total'         => $number,
				'article_count' => $number,
			)
		);
	}
}
