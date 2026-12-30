<?php
/**
 * Tells what a repair of the archive costs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Before anything starts.
 */
final class GetArchiveRepair extends Action {

	/**
	 * What is needed.
	 *
	 * @param ArchiveRepair $archive Counts.
	 */
	public function __construct( private readonly ArchiveRepair $archive ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.get_archive_repair',
			__( 'See what a repair of old articles costs', 'pressylo' ),
			__( 'How many public articles AI can repair for search engines, and what it costs about.', 'pressylo' ),
			ActionEffect::Read,
			'manage_ai',
			InputFields::describe( array() ),
			InputFields::describe( ArchiveRepair::get_fields() )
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
		return $this->archive->describe();
	}
}
