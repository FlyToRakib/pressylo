<?php
/**
 * The module for polls.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Polls;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Data\Migration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Off until the owner wants it.
 */
final class PollsModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'polls';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Polls', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Ask readers one question and show what they think.', 'pressylo' );
	}

	/**
	 * Off at first.
	 */
	public function is_enabled_at_first(): bool {
		return false;
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array( new Migration( 'polls_0001', array( 'polls' => PollRepository::get_table_definition() ) + PollRepository::get_more_tables() ) );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( 'pressylo_poll', static fn( mixed $id = 0 ) => $container->get( Polls::class )->print( is_numeric( $id ) ? (int) $id : 0 ) );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_polls', __( 'Manage polls', 'pressylo' ), 'polls' ) );
		$registries->record_types->add( new RecordType( 'poll', __( 'Polls', 'pressylo' ), 'polls', 'manage_polls' ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'polls.votes',
				__( 'Marks that stop a second vote on the same day', 'pressylo' ),
				'polls',
				2,
				static fn( string $before ): int => $container->get( PollRepository::class )->count_old_marks( $before ),
				static fn( string $before, int $most ): int => $container->get( PollRepository::class )->delete_old_marks( $before, $most )
			)
		);
		$registries->actions->add_classes(
			$container,
			ListPolls::class,
			GetPoll::class,
			CreatePoll::class,
			UpdatePoll::class,
			PublishPoll::class,
			ArchivePoll::class,
			GetPollResult::class,
			VoteInPoll::class
		);
	}
}
