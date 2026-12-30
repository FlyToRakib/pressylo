<?php
/**
 * Repairs old articles for search engines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In the background, the newest first.
 */
final class StartArchiveRepair extends Action {

	/**
	 * What is needed.
	 *
	 * @param ArchiveRepair $archive Counts.
	 * @param AiCalls       $calls   Tells what is on.
	 * @param JobRunner     $jobs    Works in the background.
	 */
	public function __construct(
		private readonly ArchiveRepair $archive,
		private readonly AiCalls $calls,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.start_archive_repair',
			__( 'Repair old articles with AI', 'pressylo' ),
			__( 'Fills in missing descriptions and links of public articles. Each change can be undone.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ai',
			InputFields::describe(
				array(
					'most_articles' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100_000,
					),
				)
			),
			InputFields::describe( ArchiveRepair::get_fields() ),
			AuditGroup::Editorial,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it runs already or AI is off.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( $this->archive->get_left() > 0 ) {
			throw new ActionException( 'already_running', esc_html__( 'It runs already.', 'pressylo' ), 409 );
		}
		if ( ! $this->calls->is_on( AiTask::SeoRepair ) ) {
			throw new ActionException( 'ai_off', esc_html__( 'No AI service is connected, or the owner has switched this off.', 'pressylo' ), 409 );
		}
		$this->archive->set_left( $input['most_articles'] );
		$this->jobs->add( RepairArticlesJob::KEY, array( 'user_id' => $context->actor->user_id ), $context->actor->user_id );
		$context->record_change( RecordChange::create( 'setting', 0, __( 'Repair old articles with AI', 'pressylo' ), array( 'is_running' => false ), array( 'is_running' => true ) ) );
		return $this->archive->describe();
	}
}
