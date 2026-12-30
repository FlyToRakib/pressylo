<?php
/**
 * What the owner has decided about AI.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything works without AI, so nothing here is needed.
 */
final class AiSettings {

	public const SECTION = 'ai';

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings Saved values.
	 */
	public function __construct( private readonly SettingsRepository $settings ) {
	}

	/**
	 * Describes them.
	 */
	public static function describe_section(): SettingsSection {
		$levels    = array();
		$strengths = array();
		foreach ( AiTask::cases() as $task ) {
			$levels[ $task->value ]    = InputFields::choice( '' === $task->get_automatic_text() ? array( 'off', 'suggest' ) : array( 'off', 'suggest', 'automatic' ) );
			$strengths[ $task->value ] = InputFields::choice( array( 'own', 'quick', 'strong' ) );
		}
		$money = static fn( float $first ): array => array(
			'type'    => 'number',
			'minimum' => 0,
			'maximum' => 1_000_000,
			'default' => $first,
		);
		$flag  = InputFields::flag();
		return new SettingsSection(
			self::SECTION,
			__( 'AI', 'pressylo' ),
			'ai',
			'manage_ai',
			InputFields::describe(
				array(
					'levels'           => InputFields::describe( $levels, array() ) + array( 'default' => array() ),
					'strengths'        => InputFields::describe( $strengths, array() ) + array( 'default' => array() ),
					'house_style'      => InputFields::text( 6000 ),
					'word_rules'       => array(
						'type'     => 'array',
						'maxItems' => 300,
						'items'    => InputFields::describe(
							array(
								'use'   => InputFields::text( 100, 1 ),
								'avoid' => InputFields::text( 100, 1 ),
							)
						),
						'default'  => array(),
					),
					// US dollars in a month. 0 is no limit.
					'monthly_limit'    => $money( 20.0 ),
					'person_limit'     => $money( 0.0 ),
					'sends_embargoed'  => $flag,
					'searches_web'     => $flag,
					// Which articles tell readers that AI has helped.
					'reader_label'     => InputFields::choice( array( 'written', 'all', 'none' ) ) + array( 'default' => 'written' ),
					'repairs_in_a_day' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 5000,
						'default' => 100,
					),
				),
				array()
			)
		);
	}

	/**
	 * How much a task may do.
	 *
	 * @param AiTask $task The task.
	 */
	public function get_level( AiTask $task ): AiLevel {
		$levels = $this->read( 'levels' );
		return AiLevel::tryFrom( is_array( $levels ) ? (string) ( $levels[ $task->value ] ?? '' ) : '' ) ?? AiLevel::Suggest;
	}

	/**
	 * Whether a task needs the strong model.
	 *
	 * @param AiTask $task The task.
	 */
	public function is_strong( AiTask $task ): bool {
		$strengths = $this->read( 'strengths' );
		return match ( is_array( $strengths ) ? $strengths[ $task->value ] ?? '' : '' ) {
			'quick'  => false,
			'strong' => true,
			default  => $task->is_difficult(),
		};
	}

	/**
	 * One of them.
	 *
	 * @param string $name Its name.
	 */
	public function read( string $name ): mixed {
		return $this->settings->get( self::SECTION )[ $name ] ?? null;
	}
}
