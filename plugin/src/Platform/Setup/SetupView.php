<?php
/**
 * Describes the setup for the app.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

use Pressylo\Extension\ModuleRegistry;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same answer for each action of the setup.
 */
final class SetupView {

	/**
	 * What is needed.
	 *
	 * @param SetupProgress  $progress   How far it is.
	 * @param NextSteps      $next_steps What comes afterwards.
	 * @param ModuleRegistry $modules    Which modules are on.
	 */
	public function __construct(
		private readonly SetupProgress $progress,
		private readonly NextSteps $next_steps,
		private readonly ModuleRegistry $modules,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text  = array( 'type' => 'string' );
		$texts = array(
			'type'  => 'array',
			'items' => $text,
		);
		$flag  = array( 'type' => 'boolean' );
		return InputFields::describe(
			array(
				'steps'                 => InputFields::describe_list(
					array(
						'key'   => $text,
						'state' => array(
							'type' => 'string',
							'enum' => array( 'open', 'done', 'skipped' ),
						),
					)
				),
				'is_finished'           => $flag,
				// Such a website keeps all it has. The app proposes less.
				'has_articles'          => $flag,
				'kind'                  => $text,
				'kinds'                 => InputFields::describe_list(
					array(
						'key'      => $text,
						'formats'  => $texts,
						'sections' => $texts,
						'look'     => array(
							'type'                 => 'object',
							'additionalProperties' => $text,
						),
					)
				),
				'country'               => $text,
				'time_zone'             => $text,
				'countries'             => InputFields::describe_list(
					array(
						'code'       => $text,
						'currency'   => $text,
						'time_zones' => $texts,
					)
				),
				'language'              => $text,
				'languages'             => $texts,
				'is_our_theme'          => $flag,
				'themes_url'            => $text,
				'next_steps'            => InputFields::describe_list(
					array(
						'key'     => $text,
						'label'   => $text,
						'path'    => $text,
						'is_done' => $flag,
					)
				),
				'are_next_steps_closed' => $flag,
			)
		);
	}

	/**
	 * State of the setup.
	 *
	 * @param Actor $actor Who is asking.
	 * @return array<string, mixed>
	 */
	public function describe( Actor $actor ): array {
		$progress = $this->progress->read();
		$modules  = $this->modules->get_enabled();
		$steps    = array();
		foreach ( SetupStep::cases() as $step ) {
			if ( '' === $step->get_module() || isset( $modules[ $step->get_module() ] ) ) {
				$steps[] = array(
					'key'   => $step->value,
					'state' => $progress['steps'][ $step->value ] ?? 'open',
				);
			}
		}
		$theme = get_template();
		return array(
			'steps'                 => $steps,
			'is_finished'           => $progress['is_finished'],
			'has_articles'          => NextSteps::has_own_article(),
			'kind'                  => $progress['kind'],
			'kinds'                 => array_map( static fn( array $kind ): array => array( 'look' => (object) $kind['look'] ) + $kind, SetupSuggestions::get_kinds() ),
			'country'               => $progress['country'],
			'time_zone'             => (string) get_option( 'timezone_string' ),
			'countries'             => Countries::get_all(),
			'language'              => get_locale(),
			'languages'             => array_values( array_unique( array( 'en_US', get_locale(), ...get_available_languages() ) ) ),
			'is_our_theme'          => 'pressylo-daily' === $theme,
			'themes_url'            => admin_url( 'theme-install.php?search=pressylo-daily' ),
			'next_steps'            => $this->next_steps->get_all( $actor ),
			'are_next_steps_closed' => $progress['are_next_steps_closed'],
		);
	}
}
