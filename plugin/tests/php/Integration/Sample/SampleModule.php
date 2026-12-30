<?php
/**
 * A module as an add-on would bring it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Sample;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\ModuleRegistry;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Data\Migration;
use RuntimeException;

/**
 * With a table, actions, a job, a setting and a secret.
 */
final class SampleModule extends Module {

	/**
	 * This one, one that stands on it, one that is broken, and one that was
	 * made for another version.
	 */
	public static function add_all( ModuleRegistry $modules ): void {
		$modules->add( new self() );
		$modules->add(
			new class() extends Module {
				public function get_key(): string {
					return 'sample_upper';
				}
				public function get_label(): string {
					return 'Upper sample';
				}
				public function get_required_modules(): array {
					return array( 'sample' );
				}
				public function is_enabled_at_first(): bool {
					return false;
				}
				public function get_migrations(): array {
					return array( new Migration( 'sample_upper_0001', array( 'sample_upper' => "\nid bigint(20) unsigned NOT NULL AUTO_INCREMENT,\nPRIMARY KEY  (id)" ) ) );
				}
				public function register( ExtensionRegistries $registries, Container $container ): void {}
			}
		);
		$modules->add(
			new class() extends Module {
				public function get_key(): string {
					return 'sample_broken';
				}
				public function get_label(): string {
					return 'Broken sample';
				}
				public function start( Container $container ): void {
					throw new RuntimeException( 'I do not work.' );
				}
				public function register( ExtensionRegistries $registries, Container $container ): void {}
			}
		);
		$modules->add(
			new class() extends Module {
				public function get_key(): string {
					return 'sample_old';
				}
				public function get_label(): string {
					return 'Old sample';
				}
				public function get_extension_api(): int {
					return 0;
				}
				public function register( ExtensionRegistries $registries, Container $container ): void {}
			}
		);
	}

	public function get_key(): string {
		return 'sample';
	}

	public function get_label(): string {
		return 'Sample';
	}

	public function get_migrations(): array {
		return array(
			new Migration(
				'sample_0001',
				array(
					'sample_notes' => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				section_id bigint(20) unsigned NOT NULL,
				title varchar(100) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY section_id (section_id),
				KEY title (title)',
				)
			),
		);
	}

	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_notes', 'Notes', 'sample' ) );
		$registries->actions->add_classes( $container, CreateNote::class, UpdateNote::class, ListNotes::class, DeleteNotes::class, SayHello::class, BrokenAction::class );
		$registries->background_jobs->add( $container->get( SampleJob::class ) );
		$notes = $container->get( NoteRepository::class );
		$registries->record_types->add(
			new RecordType(
				'note',
				'Note',
				'sample',
				'manage_notes',
				static function ( int $id ) use ( $notes ): ?array {
					$note = $notes->find( $id, \Pressylo\Platform\Access\AccessScope::everything() );
					return $note ? array( 'section' => $note['section_id'] ) : null;
				}
			)
		);
		$registries->settings_sections->add(
			new SettingsSection(
				'sample',
				'Sample settings',
				'sample',
				'manage_settings',
				array(
					'type'       => 'object',
					'properties' => array(
						'greeting' => array(
							'type'      => 'string',
							'maxLength' => 20,
							'default'   => 'Hello',
						),
						'is_loud'  => array(
							'type'    => 'boolean',
							'default' => false,
						),
						'api_key'  => array(
							'type'      => 'string',
							'maxLength' => 100,
							'writeOnly' => true,
						),
					),
				)
			)
		);
	}
}
