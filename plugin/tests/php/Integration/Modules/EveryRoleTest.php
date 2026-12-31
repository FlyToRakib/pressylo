<?php
/**
 * Every role with every action, and articles of other sections.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\DefaultRoles;
use Pressylo\Platform\Access\Role;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The list of actions is read from the product, so a new one is never left out.
 */
final class EveryRoleTest extends NewsroomTestCase {

	public static function roles(): array {
		return array_map( static fn( Role $role ): array => array( $role ), DefaultRoles::get_all() );
	}

	#[DataProvider( 'roles' )]
	public function test_a_role_can_do_only_what_belongs_to_it( Role $role ): void {
		$person = $this->create_person( $role->key );
		$this->open_session( $person );
		$actor  = Actor::from_request( Surface::Newsroom );
		$runner = self::get( ActionRunner::class );
		$wrong  = array();
		$count  = 0;
		foreach ( self::get( ExtensionRegistries::class )->actions->get_all() as $action ) {
			$definition = $action->get_definition();
			if ( $definition->is_public || '' === $definition->permission ) {
				continue;
			}
			++$count;
			$may = in_array( $definition->permission, $role->permissions, true );
			if ( $runner->is_available( $action, $actor ) !== $may ) {
				$wrong[] = "{$definition->name} is shown wrongly";
			}
			if ( $may ) {
				continue;
			}
			// Nothing may happen, not even an answer about the fields.
			try {
				$runner->run( $definition->name, array(), $actor );
				$wrong[] = "{$definition->name} was done";
			} catch ( ActionException $error ) {
				if ( ! in_array( $error->error_code, array( 'permission_denied', 'interactive_only' ), true ) ) {
					$wrong[] = "{$definition->name}: {$error->error_code}";
				}
			}
		}
		self::assertGreaterThan( 200, $count );
		self::assertSame( array(), $wrong );
	}

	public function test_a_stranger_gets_nothing_that_is_not_public(): void {
		$this->sign_out();
		$runner = self::get( ActionRunner::class );
		$wrong  = array();
		foreach ( self::get( ExtensionRegistries::class )->actions->get_all() as $action ) {
			$definition = $action->get_definition();
			if ( $definition->is_public ) {
				continue;
			}
			try {
				$runner->run( $definition->name, array(), Actor::for_user( 0, Surface::Newsroom ) );
				$wrong[] = "{$definition->name} was done";
			} catch ( ActionException $error ) {
				if ( 'sign_in_required' !== $error->error_code ) {
					$wrong[] = "{$definition->name}: {$error->error_code}";
				}
			}
		}
		self::assertSame( array(), $wrong );
	}

	/**
	 * Somebody who may do everything, but only in one section, never reaches an
	 * article of another one, whatever the action is.
	 */
	public function test_no_action_reaches_an_article_of_another_section(): void {
		$article_id = $this->publish();
		$version    = $this->read( $article_id )['version'];
		$before     = self::read_rows( 'article_details' );
		$this->open_limited_session( $this->create_other_section() );
		$permissions = self::get( ExtensionRegistries::class )->permissions->get_all();
		$wrong       = array();
		$count       = 0;
		foreach ( self::get( ExtensionRegistries::class )->actions->get_all() as $action ) {
			$definition = $action->get_definition();
			// Readers keep public articles, and special coverage collects them, whatever their section.
			if ( $definition->is_public || ( 'access_newsroom' !== $definition->permission && ( $permissions[ $definition->permission ]->ignores_scope ?? false ) ) || $definition->is_about_own_account || ! in_array( 'article_id', $definition->input_schema['required'] ?? array(), true ) ) {
				continue;
			}
			++$count;
			$input = array( 'article_id' => $article_id ) + self::fill( $definition );
			$input = isset( $input['version'] ) ? array( 'version' => $version ) + $input : $input;
			try {
				$this->run_action( $definition->name, $input );
				$wrong[] = "{$definition->name} was done";
			} catch ( ActionException $error ) {
				if ( ! in_array( $error->error_code, array( 'not_found', 'permission_denied', 'step_up_required' ), true ) ) {
					$wrong[] = "{$definition->name}: {$error->error_code} " . wp_json_encode( $error->details );
				}
			}
		}
		self::assertGreaterThan( 30, $count );
		self::assertSame( array(), $wrong );
		self::assertSame( $before, self::read_rows( 'article_details' ) );
	}

	/**
	 * The smallest input that the schema accepts.
	 *
	 * @param ActionDefinition $definition The action.
	 * @return array<string, mixed>
	 */
	private static function fill( ActionDefinition $definition ): array {
		$input = array();
		foreach ( $definition->input_schema['required'] ?? array() as $name ) {
			$input[ $name ] = self::make_value( $definition->input_schema['properties'][ $name ] );
		}
		return $input;
	}

	/**
	 * A value for one field.
	 *
	 * @param array<string, mixed> $schema Its rules.
	 */
	private static function make_value( array $schema ): mixed {
		if ( isset( $schema['enum'] ) ) {
			return $schema['enum'][0];
		}
		$type = is_array( $schema['type'] ?? '' ) ? $schema['type'][0] : ( $schema['type'] ?? 'string' );
		if ( 'object' === $type ) {
			$value = array();
			foreach ( $schema['required'] ?? array() as $name ) {
				$value[ $name ] = self::make_value( $schema['properties'][ $name ] );
			}
			return $value;
		}
		return match ( $type ) {
			'integer', 'number' => max( 1, $schema['minimum'] ?? 1 ),
			'boolean'           => true,
			'array'             => array_fill( 0, $schema['minItems'] ?? 0, self::make_value( $schema['items'] ?? array() ) ),
			default             => match ( $schema['format'] ?? '' ) {
				'date-time' => gmdate( 'Y-m-d\TH:i:s\Z', time() + DAY_IN_SECONDS ),
				'date'      => gmdate( 'Y-m-d', time() + DAY_IN_SECONDS ),
				'uri'       => 'https://example.com/',
				'email'     => 'reader@example.com',
				default     => str_repeat( 'a', max( 8, $schema['minLength'] ?? 1 ) ),
			},
		};
	}
}
