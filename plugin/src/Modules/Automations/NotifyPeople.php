<?php
/**
 * Step: tell people in the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Extension\AutomationStep;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They get it the way they have chosen: bell, push or email.
 */
final class NotifyPeople extends AutomationStep {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'notify_people';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Tell people in the Newsroom', 'pressylo' );
	}

	/**
	 * What the maker must be allowed to do.
	 */
	public function get_permission(): string {
		return 'manage_automations';
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array{label: string, kind: string, help?: string, choices?: list<array{value: string, label: string}>, is_required?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'people' => array(
				'label'       => __( 'Who', 'pressylo' ),
				'kind'        => 'people',
				'is_required' => true,
			),
			'title'  => array(
				'label'       => __( 'Title', 'pressylo' ),
				'kind'        => 'text',
				'help'        => __( '{headline}, {url} and {date} are filled in.', 'pressylo' ),
				'is_required' => true,
			),
			'text'   => array(
				'label' => __( 'Text', 'pressylo' ),
				'kind'  => 'long_text',
			),
		);
	}

	/**
	 * Does it.
	 *
	 * @param StepContext          $context  What has happened.
	 * @param array<string, mixed> $settings By name of the field.
	 * @return string One sentence about the result.
	 * @throws StepSkipped When there is nothing to do.
	 */
	public function run( StepContext $context, array $settings ): string {
		$people = array_map( intval( ... ), array_filter( explode( ',', $settings['people'] ) ) );
		if ( ! $people ) {
			throw new StepSkipped( esc_html__( 'Nobody was chosen.', 'pressylo' ) );
		}
		Events::send(
			'automation_message',
			array(
				'people'     => $people,
				'title'      => $settings['title'],
				'text'       => $settings['text'],
				'article_id' => $context->article_id,
				'run_key'    => $context->run_key,
			),
			Actor::for_system()
		);
		return __( 'People were told.', 'pressylo' );
	}
}
