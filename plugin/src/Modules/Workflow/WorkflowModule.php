<?php
/**
 * The way from an idea to the website.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecurringTask;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Notifications\NotificationRepository;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stages, approvals, comments of colleagues and the Inbox. Always on. Without
 * a chosen workflow everybody who may publish can do so at once.
 */
final class WorkflowModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'workflow';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Workflow', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * It stands on the articles.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'articles' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'workflow_0001',
				array(
					'stage_changes'      => StageChangeRepository::get_table_definition(),
					'checklist_items'    => ChecklistRepository::get_table_definition(),
					'editorial_comments' => EditorialCommentRepository::get_table_definition(),
					'pending_edits'      => PendingEditRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Has a say when articles are published, and follows what happens.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter( 'pressylo_publishing_problems', static fn( array $problems, array $row, Actor $actor ): array => array( ...$problems, ...$container->get( ArticleProgress::class )->find_problems( $row, $actor ) ), 10, 3 );
		add_filter( 'pressylo_needs_review_after_publishing', static fn( bool $needs_review, array $row, Actor $actor ): bool => $needs_review || ( ! empty( $row['is_breaking'] ) && array() !== $container->get( ArticleProgress::class )->find_problems( $row, $actor, null, true ) ), 10, 3 );
		add_filter( 'pressylo_stage_after_change', static fn( string $stage, array $row, int $main_section_id, bool $is_text_changed, Actor $actor ): string => $container->get( ArticleProgress::class )->find_stage_after_change( $row, $main_section_id, $is_text_changed, $actor )->value, 10, 5 );
		add_action( 'pressylo_article_lost_approval', static fn( int $id, array $row, ArticleStage $to, Actor $actor ) => self::tell_about_lost_approval( $container, $id, $row, $to, $actor ), 10, 4 );
		add_filter( 'pressylo_newsroom_counters', static fn( array $counters, Actor $actor ): array => $counters + array( 'inbox' => self::count_inbox( $container, $actor ) ), 10, 2 );
		add_action( 'pressylo_article_stage_changed', static fn( array $payload ) => self::close_messages( $container, 'post', $payload['article_id'], array( 'workflow.approval_needed', 'workflow.approval_late', 'workflow.article_decided' ) ) );
		foreach ( array(
			'article_published'   => ArticleStage::Published,
			'article_unpublished' => ArticleStage::Writing,
			'article_scheduled'   => ArticleStage::Scheduled,
		) as $event => $stage ) {
			add_action(
				"pressylo_{$event}",
				static function ( array $payload, Actor $actor ) use ( $container, $stage ): void {
					$changes = $container->get( StageChangeRepository::class );
					$before  = ArticleStage::from( $changes->get_for( $payload['article_id'], 1 )[0]['to_stage'] ?? ArticleStage::Writing->value );
					if ( $before !== $stage ) {
						$changes->add( $payload['article_id'], $before, $stage, $actor->user_id );
					}
					self::close_messages( $container, 'post', $payload['article_id'], array( 'workflow.approval_needed', 'workflow.approval_late', 'workflow.deadline_near', 'workflow.deadline_missed', 'workflow.publishing_failed' ) );
				},
				10,
				2
			);
		}
		add_action( 'pressylo_pending_edit_decided', static fn( array $payload ) => self::close_messages( $container, 'post', $payload['article_id'], array( 'workflow.pending_edit_waits' ) ) );
		add_action(
			'deleted_post',
			static function ( int $id, WP_Post $post ) use ( $container ): void {
				if ( 'post' === $post->post_type ) {
					$container->get( StageChangeRepository::class )->forget( $id );
					$container->get( ChecklistRepository::class )->forget( $id );
					$container->get( EditorialCommentRepository::class )->forget( $id );
					$container->get( PendingEditRepository::class )->forget( $id );
				}
			},
			10,
			2
		);
	}

	/**
	 * Whoever approves hears that it is needed again.
	 *
	 * @param Container            $container Services.
	 * @param int                  $id        The article.
	 * @param array<string, mixed> $row       It before the change.
	 * @param ArticleStage         $to        New stage.
	 * @param Actor                $actor     Who has changed it.
	 */
	private static function tell_about_lost_approval( Container $container, int $id, array $row, ArticleStage $to, Actor $actor ): void {
		$reason    = __( 'The article was changed after its approval.', 'pressylo' );
		$change_id = $container->get( StageChangeRepository::class )->add( $id, ArticleStage::from( $row['stage'] ), $to, $actor->user_id, $reason );
		$container->get( Database::class )->after_commit(
			static fn() => Events::send(
				'article_stage_changed',
				array(
					'article_id' => $id,
					'section_id' => $row['main_section_id'],
					'from_stage' => $row['stage'],
					'to_stage'   => $to->value,
					'change_id'  => $change_id,
				),
				$actor
			)
		);
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'approve_section_edit', __( 'Approve the section edit', 'pressylo' ), 'workflow' ),
			new Permission( 'approve_copy_edit', __( 'Approve the copy edit', 'pressylo' ), 'workflow' ),
			new Permission( 'approve_fact_check', __( 'Approve the fact-check', 'pressylo' ), 'workflow' ),
			new Permission( 'approve_legal_review', __( 'Approve the legal review', 'pressylo' ), 'workflow' ),
			new Permission( 'spike_articles', __( 'Put articles aside', 'pressylo' ), 'workflow' ),
			new Permission( 'manage_workflows', __( 'Change workflows', 'pressylo' ), 'workflow' ),
		);
		$registries->settings_sections->add( WorkflowSettings::describe() );
		$registries->recurring_tasks->add( new RecurringTask( 'workflow.watch_times', __( 'Watch deadlines and approvals', 'pressylo' ), 'workflow', 'minute', static fn() => $container->get( WorkflowClock::class )->run() ) );
		$registries->inbox_sources->add(
			$container->get( ApprovalInbox::class ),
			$container->get( ReturnedInbox::class ),
			$container->get( PendingEditInbox::class ),
			$container->get( ReviewInbox::class ),
		);
		$registries->notification_types->add(
			$container->get( ApprovalNeeded::class ),
			$container->get( ApprovalLate::class ),
			$container->get( ArticleDecided::class ),
			$container->get( ArticleWentOnline::class ),
			$container->get( ArticleWasPlanned::class ),
			$container->get( ArticleWentOffline::class ),
			$container->get( ArticleWasRetracted::class ),
			$container->get( PendingEditWaits::class ),
			$container->get( PendingEditDecided::class ),
			$container->get( MentionedInComment::class ),
			$container->get( DeadlineNear::class ),
			$container->get( DeadlineMissed::class ),
			$container->get( BreakingNewsPublished::class ),
			$container->get( PublishingFailed::class ),
		);
		$registries->public_events->add(
			new PublicEvent( 'article_stage_changed', __( 'An article moved to another stage', 'pressylo' ), 'workflow', has_article: true ),
			new PublicEvent( 'deadline_missed', __( 'A deadline was missed', 'pressylo' ), 'workflow', has_article: true )
		);
		$registries->actions->add_classes(
			$container,
			ListInboxItems::class,
			GetWorkflowBoard::class,
			ListWorkflows::class,
			UpdateWorkflow::class,
			GetArticleProgress::class,
			SendToStage::class,
			ReturnArticle::class,
			SpikeArticle::class,
			CheckChecklistItem::class,
			ListEditorialComments::class,
			CreateEditorialComment::class,
			ResolveEditorialComment::class,
			GetPendingEdit::class,
			SubmitPendingEdit::class,
			ApprovePendingEdit::class,
			RejectPendingEdit::class
		);
	}

	/**
	 * How much waits for a person.
	 *
	 * @param Container $container Services.
	 * @param Actor     $actor     Who is asking.
	 */
	private static function count_inbox( Container $container, Actor $actor ): int {
		$count = 0;
		foreach ( $container->get( ExtensionRegistries::class )->inbox_sources->get_all() as $source ) {
			$count += $source->count( $actor );
		}
		return $count;
	}

	/**
	 * What one person has done disappears for all others.
	 *
	 * @param Container    $container   Services.
	 * @param string       $record_type Kind of record.
	 * @param int          $record_id   Its id.
	 * @param list<string> $types       Types of messages.
	 */
	private static function close_messages( Container $container, string $record_type, int $record_id, array $types ): void {
		foreach ( $types as $type ) {
			$container->get( NotificationRepository::class )->close( $record_type, $record_id, $type );
		}
	}
}
