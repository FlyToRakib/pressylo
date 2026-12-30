<?php
/**
 * Looks for new articles now.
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
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It waits for the answer, so a person sees at once whether the address is right.
 */
final class RunImportSource extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportSources $sources Their rules.
	 * @param SourceVisitor $visitor Fetches.
	 */
	public function __construct(
		private readonly ImportSources $sources,
		private readonly SourceVisitor $visitor,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.run_import_source',
			__( 'Look for new articles now', 'pressylo' ),
			__( 'Asks a feed or an outside API at once.', 'pressylo' ),
			ActionEffect::Write,
			'manage_imports',
			InputFields::describe( array( 'source_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'new_count' => array( 'type' => 'integer' ),
					'problem'   => array( 'type' => 'string' ),
				)
			),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 10,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When nothing is fetched from it.
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may do it.
		$source = $this->sources->find( $input['source_id'] );
		if ( ! ImportSources::is_fetched( $source['source_type'] ) ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This source sends its articles itself.', 'pressylo' ), 409 );
		}
		try {
			return array(
				'new_count' => $this->visitor->visit( $source ),
				'problem'   => '',
			);
		} catch ( OutsideRequestException $error ) {
			return array(
				'new_count' => 0,
				'problem'   => wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ),
			);
		}
	}
}
