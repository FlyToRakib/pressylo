<?php
/**
 * AI that helps the newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\HealthCheck;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything works without it. The owner brings the service and its key.
 */
final class AiModule extends Module {

	private const USAGE_DAYS  = 800;
	private const CHANGE_DAYS = 365;

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'ai';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'AI', 'pressylo' );
	}

	/**
	 * What it does.
	 */
	public function get_description(): string {
		return __( 'Helps with writing, translations, search engines, photos and comments, with your own AI service.', 'pressylo' );
	}

	/**
	 * Modules that it needs.
	 *
	 * @return list<string>
	 */
	public function get_required_modules(): array {
		return array( 'articles', 'taxonomy', 'media_library', 'comments', 'seo' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'ai_0001',
				array(
					'ai_usage'        => AiUsageRepository::get_table_definition(),
					'ai_changes'      => AiChangeRepository::get_table_definition(),
					'ai_drafts'       => AiDraftRepository::get_table_definition(),
					'change_requests' => ChangeRequestRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Follows what happens to articles.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter( 'pressylo_ai_text_problem', static fn( mixed $problem, string $text ): mixed => $container->get( ImportedTextCheck::class )->check( $problem, $text ), 10, 2 );
		add_filter( 'pressylo_start_imported_article', static fn( bool $is_started, int $article_id, array $wish, int $user_id ): bool => $is_started || $container->get( ImportedArticleWork::class )->start( $article_id, $wish, $user_id ), 10, 4 );
		add_filter( 'pressylo_newsletter_words', static fn( array $words, array $article_ids ): array => $container->get( NewsletterWords::class )->fill( $words, array_values( array_map( intval( ... ), $article_ids ) ) ), 10, 2 );
		add_filter( 'pressylo_newsroom_counters', static fn( array $counters, Actor $actor ): array => $counters + array( 'changes' => $container->get( ChangeRequestRepository::class )->count_waiting( $actor->user_id ) ), 10, 2 );
		add_filter(
			'pressylo_publishing_problems',
			static function ( array $problems, array $row ) use ( $container ): array {
				$draft = 'written' === $row['ai_use'] ? $container->get( AiDraftRepository::class )->find_for( $row['id'] ) : null;
				if ( ! $draft ) {
					return $problems;
				}
				$open = count( DraftWriter::find_open_claims( $draft, (string) get_post( $row['id'] )?->post_content ) );
				if ( 'working' === $draft['status'] ) {
					$problems[] = __( 'AI is still writing this article.', 'pressylo' );
				} elseif ( $open ) {
					/* translators: %d: number of sentences. */
					$problems[] = sprintf( _n( '%d sentence of AI must be checked by a person first.', '%d sentences of AI must be checked by a person first.', $open, 'pressylo' ), $open );
				}
				return $problems;
			},
			10,
			2
		);
		add_filter(
			'pressylo_public_article',
			static function ( array $article, array $row ) use ( $container ): array {
				// What no person has read yet is named in any case.
				$is_unread                 = 'written' === $row['ai_use'] && $row['needs_review'];
				$article['is_ai_labelled'] = $is_unread || match ( $container->get( AiSettings::class )->read( 'reader_label' ) ) {
					'all'   => 'none' !== $row['ai_use'],
					'none'  => false,
					default => 'written' === $row['ai_use'],
				};
				return $article;
			},
			10,
			2
		);
		add_action(
			'pressylo_article_stage_changed',
			static function ( array $payload ) use ( $container ): void {
				if ( 'draft' === ArticleStage::from( $payload['from_stage'] )->get_post_status() && 'pending' === ArticleStage::from( $payload['to_stage'] )->get_post_status() && $container->get( AutomaticWork::class )->is_on() ) {
					$container->get( JobRunner::class )->add(
						PrepareArticleJob::KEY,
						array(
							'article_id' => $payload['article_id'],
							'tries'      => 0,
						)
					);
				}
			}
		);
		add_action(
			'deleted_post',
			static function ( int $id ) use ( $container ): void {
				$container->get( AiDraftRepository::class )->forget( $id );
				$container->get( AiChangeRepository::class )->forget( $id );
			}
		);
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'use_ai', __( 'Use AI', 'pressylo' ), 'ai' ) );
		$registries->permissions->add( new Permission( 'manage_ai', __( 'Connect AI and decide what it may do', 'pressylo' ), 'ai' ) );
		$registries->settings_sections->add( AiSettings::describe_section() );
		$registries->health_checks->add( new HealthCheck( 'ai.service', __( 'AI service', 'pressylo' ), 'ai', static fn(): array => $container->get( AiAccount::class )->find_problems() ) );
		$registries->background_jobs->add( $container->get( WriteDraftJob::class ) );
		$registries->background_jobs->add( $container->get( PrepareArticleJob::class ) );
		$registries->background_jobs->add( $container->get( RepairArticlesJob::class ) );
		$registries->recurring_tasks->add(
			new RecurringTask(
				'ai.repair_articles',
				__( 'Repair articles for search engines', 'pressylo' ),
				'ai',
				'hour',
				static function () use ( $container ): void {
					if ( $container->get( AiCalls::class )->is_on( AiTask::SeoRepair, true ) && $container->get( AiChangeRepository::class )->count_repairable() > 0 ) {
						$container->get( JobRunner::class )->add_once( RepairArticlesJob::KEY );
					}
				}
			)
		);
		$registries->notification_types->add( $container->get( AiDraftFinished::class ) );
		$registries->notification_types->add( $container->get( ChangeWaits::class ) );
		$registries->automation_steps->add( $container->get( RequestAiDraftStep::class ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'ai.usage',
				__( 'What AI has cost', 'pressylo' ),
				'ai',
				self::USAGE_DAYS,
				static fn( string $before ): int => $container->get( AiUsageRepository::class )->count_old( $before ),
				static fn( string $before, int $most ): int => $container->get( AiUsageRepository::class )->delete_old( $before, $most )
			)
		);
		$registries->retention_rules->add(
			new RetentionRule(
				'ai.changes',
				__( 'What AI has filled in', 'pressylo' ),
				'ai',
				self::CHANGE_DAYS,
				static fn( string $before ): int => $container->get( AiChangeRepository::class )->count_old( $before ),
				static fn( string $before, int $most ): int => $container->get( AiChangeRepository::class )->delete_old( $before, $most )
			)
		);
		$registries->retention_rules->add(
			new RetentionRule(
				'ai.change_requests',
				__( 'Changes that AI has prepared', 'pressylo' ),
				'ai',
				90,
				static fn( string $before ): int => $container->get( ChangeRequestRepository::class )->count_old( $before ),
				static fn( string $before, int $most ): int => $container->get( ChangeRequestRepository::class )->delete_old( $before, $most )
			)
		);
		$registries->actions->add_classes(
			$container,
			ListAiProviders::class,
			ConnectAiProvider::class,
			TestAiProvider::class,
			DisconnectAiProvider::class,
			GetAiUsage::class,
			GetAiState::class,
			SuggestHeadlines::class,
			SuggestQuotes::class,
			WriteStandfirst::class,
			SummarizeArticle::class,
			ImproveText::class,
			CheckClaims::class,
			WriteSocialTexts::class,
			WriteNewsletterText::class,
			DescribeImage::class,
			TranscribeMedia::class,
			CheckComments::class,
			PrepareArticle::class,
			AcceptSuggestions::class,
			UndoAiChange::class,
			GetAiWork::class,
			WriteArticle::class,
			TranslateArticle::class,
			ContinueAiDraft::class,
			ConfirmAiClaim::class,
			GetArchiveRepair::class,
			StartArchiveRepair::class,
			StopArchiveRepair::class,
			AskAssistant::class,
			ListChangeRequests::class,
			ConfirmChangeRequest::class,
			RejectChangeRequest::class
		);
	}
}
