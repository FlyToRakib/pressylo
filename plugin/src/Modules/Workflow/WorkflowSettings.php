<?php
/**
 * What can be chosen about workflows.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Extension\SettingsSection;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Four are ready. Each can be changed, and each section can use its own.
 */
final class WorkflowSettings {

	public const SECTION = 'workflow';

	/**
	 * Their description for the settings.
	 */
	public static function describe(): SettingsSection {
		$properties = array( 'start_workflow' => array( 'default' => Workflows::FREE ) + InputFields::choice( Workflows::KEYS ) );
		foreach ( self::get_start_stages() as $key => $stages ) {
			$properties[ $key ] = array( 'default' => $stages ) + self::get_stages_schema();
		}
		return new SettingsSection( self::SECTION, __( 'Workflow', 'pressylo' ), 'workflow', 'manage_workflows', InputFields::describe( $properties, array() ), self::check( ... ) );
	}

	/**
	 * Schema of the stages of one workflow.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_stages_schema(): array {
		return array(
			'type'     => 'array',
			'items'    => InputFields::describe(
				array(
					'key'                => InputFields::choice( array_column( array( ArticleStage::SectionEdit, ArticleStage::CopyEdit, ArticleStage::FactCheck, ArticleStage::LegalReview, ArticleStage::Ready ), 'value' ) ),
					'checklist'          => array(
						'type'     => 'array',
						'items'    => InputFields::describe(
							array(
								'key'           => array( 'pattern' => '^[a-z0-9_]+$' ) + InputFields::text( 40, 1 ),
								'label'         => InputFields::text( 200 ),
								'is_required'   => array( 'type' => 'boolean' ),
								// Empty means: for every kind of story.
								'story_formats' => array(
									'type'        => 'array',
									'items'       => InputFields::choice( StoryFormat::list_keys() ),
									'uniqueItems' => true,
								),
							),
							array( 'key', 'label', 'is_required' )
						),
						'maxItems' => 20,
					),
					'time_limit_hours'   => array(
						'type'    => 'integer',
						'minimum' => 0,
						'maximum' => 720,
					),
					'needs_other_person' => array( 'type' => 'boolean' ),
				)
			),
			'minItems' => 1,
			'maxItems' => 5,
		);
	}

	/**
	 * Stages before anybody has changed them.
	 *
	 * @return array<string, list<array<string, mixed>>>
	 */
	private static function get_start_stages(): array {
		$list    = static fn( array $keys, bool $is_required ): array => array_map(
			static fn( string $key ): array => array(
				'key'         => $key,
				'label'       => '',
				'is_required' => $is_required,
			),
			$keys
		);
		$stage   = static fn( ArticleStage $stage, array $checklist = array(), int $hours = 0, bool $needs_other = false ): array => array(
			'key'                => $stage->value,
			'checklist'          => $checklist,
			'time_limit_hours'   => $hours,
			'needs_other_person' => $needs_other,
		);
		$section = $list( array( 'main_image', 'standfirst', 'topic' ), false );
		$ready   = $list( array( 'image_credit', 'alt_text' ), false );
		return array(
			'simple'   => array( $stage( ArticleStage::SectionEdit, $section, 24 ), $stage( ArticleStage::Ready, $ready ) ),
			'standard' => array( $stage( ArticleStage::SectionEdit, $section, 24 ), $stage( ArticleStage::CopyEdit, array(), 12 ), $stage( ArticleStage::Ready, $ready ) ),
			'strict'   => array(
				$stage( ArticleStage::SectionEdit, $section, 24, true ),
				$stage( ArticleStage::CopyEdit, array(), 12 ),
				$stage( ArticleStage::FactCheck, $list( array( 'two_sources', 'names_checked' ), true ), 24, true ),
				$stage( ArticleStage::LegalReview, array(), 24, true ),
				$stage( ArticleStage::Ready, $list( array( 'image_credit', 'alt_text' ), true ) ),
			),
		);
	}

	/**
	 * Looks at new settings before they are saved.
	 *
	 * @param array<string, mixed> $values What was sent.
	 */
	public static function check( array $values ): void {
		foreach ( array_diff_key( $values, array( 'start_workflow' => '' ) ) as $stages ) {
			self::read_stages( $stages );
		}
	}

	/**
	 * Brings the stages into their order.
	 *
	 * @param list<array<string, mixed>> $stages What was sent.
	 * @return list<array<string, mixed>>
	 * @throws ActionException When one is there twice or the last one is missing.
	 */
	public static function read_stages( array $stages ): array {
		$by_key = array_column( $stages, null, 'key' );
		if ( count( $by_key ) !== count( $stages ) || ! isset( $by_key[ ArticleStage::Ready->value ] ) ) {
			throw ActionException::invalid_input( array( 'stages' => esc_html__( 'Each stage can be there once, and the last one is always "Ready".', 'pressylo' ) ) );
		}
		$result = array();
		foreach ( ArticleStage::cases() as $stage ) {
			if ( ! isset( $by_key[ $stage->value ] ) ) {
				continue;
			}
			$found = $by_key[ $stage->value ];
			foreach ( $found['checklist'] as $index => $item ) {
				$found['checklist'][ $index ]['label'] = sanitize_text_field( $item['label'] );
				if ( '' === $found['checklist'][ $index ]['label'] && ! ChecklistRule::tryFrom( $item['key'] ) ) {
					throw ActionException::invalid_input( array( 'stages' => esc_html__( 'Something on a checklist has no words.', 'pressylo' ) ) );
				}
			}
			$result[] = $found;
		}
		return $result;
	}
}
