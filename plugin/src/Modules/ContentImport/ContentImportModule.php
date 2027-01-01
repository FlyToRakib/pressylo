<?php
/**
 * Import of articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\EncryptedTable;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Articles from apps, feeds, outside APIs and tables.
 */
final class ContentImportModule extends Module {

	private const ITEM_DAYS = 90;

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'content_import';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Content import', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Take articles from your own apps, agencies, feeds and tables. As drafts, for approval, or online after strict checks.', 'pressylo' );
	}

	/**
	 * Off at first.
	 */
	public function is_enabled_at_first(): bool {
		return false;
	}

	/**
	 * Apps need keys, and pictures the media library.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'articles', 'media_library', 'workflow', 'api' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'content_import_0001',
				array(
					'import_sources' => ImportSourceRepository::get_table_definition(),
					'imported_items' => ImportedItemRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Marks what went online without a person.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter( 'pressylo_needs_review_after_publishing', static fn( bool $needs_review, array $row, Actor $actor ): bool => $needs_review || Surface::Import === $actor->surface, 10, 3 );
		add_filter(
			'pressylo_review_limits',
			static function ( string $limits, array $row, Actor $actor ) use ( $container ): string {
				if ( Surface::Import !== $actor->surface ) {
					return $limits;
				}
				$source = $container->get( ImportSourceRepository::class )->find( $actor->surface_id, AccessScope::everything() );
				return empty( $source['is_indexed_before_review'] ) ? 'all' : 'ads';
			},
			10,
			3
		);
		add_action(
			'pressylo_article_published',
			static function ( array $payload ) use ( $container ): void {
				$items = $container->get( ImportedItemRepository::class );
				$item  = $items->find_by_article( (int) $payload['article_id'] );
				if ( $item ) {
					$items->mark_published( $item['article_id'] );
					Events::send( 'import_item_published', ImportedItems::describe_event( $item ), Actor::for_system() );
				}
			}
		);
		add_action( 'pressylo_ai_draft_finished', static fn( array $payload ) => $container->get( ItemProcessor::class )->continue_after_ai( (int) $payload['article_id'], ! empty( $payload['has_failed'] ), (int) ( $payload['article_version'] ?? 0 ) ) );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'manage_imports', __( 'Look after sources of articles', 'pressylo' ), 'content_import' ),
			new Permission( 'trust_import_sources', __( 'Let sources publish without a person', 'pressylo' ), 'content_import' ),
			new Permission( 'submit_items', __( 'Send articles from another program', 'pressylo' ), 'content_import' )
		);
		$registries->record_types->add( new RecordType( 'import_source', __( 'Sources of articles', 'pressylo' ), 'content_import', 'manage_imports' ) );
		$registries->background_jobs->add( $container->get( ProcessItemsJob::class ), $container->get( VisitSourceJob::class ) );
		$registries->recurring_tasks->add(
			new RecurringTask(
				'content_import.run_minute',
				__( 'Look for new articles in time', 'pressylo' ),
				'content_import',
				'minute',
				static function () use ( $container ): void {
					$jobs  = $container->get( JobRunner::class );
					$items = $container->get( ImportedItemRepository::class );
					if ( $container->get( ImportSourceRepository::class )->find_due() ) {
						$jobs->add_once( VisitSourceJob::KEY );
					}
					$items->free_lost();
					if ( $items->has_received() ) {
						$jobs->add_once( ProcessItemsJob::KEY );
					}
				}
			)
		);
		$registries->encrypted_tables->add( new EncryptedTable( 'import_sources', __( 'Sources of articles', 'pressylo' ), 'content_import', array( 'secret_encrypted' => ImportSources::PURPOSE ) ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'content_import.items',
				__( 'List of imported articles', 'pressylo' ),
				'content_import',
				self::ITEM_DAYS,
				static fn( string $before ): int => $container->get( ImportedItemRepository::class )->count_old( $before ),
				static fn( string $before, int $most ): int => $container->get( ImportedItemRepository::class )->delete_old( $before, $most )
			)
		);
		$registries->public_events->add(
			new PublicEvent( 'import_item_received', __( 'An article came from another program', 'pressylo' ), 'content_import' ),
			new PublicEvent( 'import_item_waiting', __( 'An imported article waits for a person', 'pressylo' ), 'content_import' ),
			new PublicEvent( 'import_item_published', __( 'An imported article was published', 'pressylo' ), 'content_import' ),
			new PublicEvent( 'import_item_skipped', __( 'An imported article was refused', 'pressylo' ), 'content_import' )
		);
		$registries->notification_types->add( $container->get( SourceFailed::class ), $container->get( PublishingStopped::class ), $container->get( ItemWaits::class ) );
		$registries->inbox_sources->add( $container->get( ImportInbox::class ) );
		$registries->actions->add_classes(
			$container,
			ListImportSources::class,
			CreateImportSource::class,
			UpdateImportSource::class,
			DeleteImportSource::class,
			TrustImportSource::class,
			StopAutomaticPublishing::class,
			RunImportSource::class,
			SubmitItem::class,
			GetSubmittedItem::class,
			ListImportedItems::class,
			AcceptImportedItem::class,
			SkipImportedItem::class
		);
	}
}
