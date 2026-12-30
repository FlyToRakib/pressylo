<?php
/**
 * What happens by itself.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use DateTimeImmutable;
use DateTimeZone;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One event or time, up to three conditions, up to five steps.
 */
final class Automations {

	public const MOST_ACTIVE = 50;
	public const MOST_STEPS  = 5;
	public const DAYS        = array( 'every_day', 'weekdays', 'once_a_week' );

	private const EVENTS_OPTION = 'pressylo_automation_events';

	/**
	 * What is needed.
	 *
	 * @param AutomationRepository $automations All automations.
	 * @param ExtensionRegistries  $registries  Events and steps.
	 * @param Policy               $policy      Who may do what.
	 */
	public function __construct(
		private readonly AutomationRepository $automations,
		private readonly ExtensionRegistries $registries,
		private readonly Policy $policy,
	) {
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'name'       => InputFields::text( 120, 1 ),
			// Empty for a time.
			'event'      => InputFields::text( 60 ),
			'schedule'   => InputFields::describe(
				array(
					'days'    => array( 'default' => 'every_day' ) + InputFields::choice( self::DAYS ),
					'weekday' => array(
						'type'    => 'integer',
						'minimum' => 0,
						'maximum' => 6,
						'default' => 1,
					),
					'time'    => array(
						'type'    => 'string',
						'pattern' => '^([01][0-9]|2[0-3]):[0-5][0-9]$',
						'default' => '07:00',
					),
				),
				array()
			),
			'conditions' => AutomationConditions::get_schema(),
			'steps'      => array(
				'type'     => 'array',
				'minItems' => 1,
				'maxItems' => self::MOST_STEPS,
				'items'    => InputFields::describe(
					array(
						'step'     => InputFields::text( 60, 1 ),
						// Texts by name of the field. Several people are numbers with commas.
						'settings' => array(
							'type'     => 'array',
							'maxItems' => 10,
							'items'    => InputFields::describe(
								array(
									'name'  => InputFields::text( 60, 1 ),
									'value' => InputFields::text( 2000 ),
								)
							),
						),
					)
				),
			),
			'is_active'  => array( 'default' => true ) + InputFields::flag(),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'id'      => array( 'type' => 'integer' ),
			'version' => array( 'type' => 'integer' ),
		) + self::get_input_fields() + array(
			'owner_name'   => array( 'type' => 'string' ),
			'next_run_at'  => array( 'type' => 'string' ),
			'pause_reason' => array( 'type' => 'string' ),
		);
	}

	/**
	 * One automation.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->automations->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Saves an automation. It gets the rights of the person who saves it.
	 *
	 * @param array<string, mixed>|null $old     What it was.
	 * @param array<string, mixed>      $input   See get_input_fields().
	 * @param int                       $version Version that was read.
	 * @param Actor                     $actor   Who saves it.
	 * @return array<string, mixed>
	 * @throws ActionException When something is missing or not allowed.
	 */
	public function save( ?array $old, array $input, int $version, Actor $actor ): array {
		$event = $input['event'] ?? '';
		$known = $this->registries->public_events->get_all();
		if ( '' !== $event && ! isset( $known[ $event ] ) ) {
			throw ActionException::invalid_input( array( 'event' => esc_html__( 'Please choose what must happen.', 'pressylo' ) ) );
		}
		$has_article = '' !== $event && $known[ $event ]->has_article;
		if ( $input['conditions'] && ! $has_article ) {
			throw ActionException::invalid_input( array( 'conditions' => esc_html__( 'Conditions are possible only when it is about an article.', 'pressylo' ) ) );
		}
		$steps = array();
		foreach ( $input['steps'] as $place => $wanted ) {
			$steps[] = $this->check_step( $wanted, "steps.{$place}", $has_article, $actor );
		}
		$is_new_active = $input['is_active'] && ! ( $old['is_active'] ?? false );
		if ( $is_new_active && $this->automations->count_active() >= self::MOST_ACTIVE ) {
			/* translators: %d: a number. */
			throw ActionException::invalid_input( array( 'is_active' => esc_html( sprintf( __( 'At most %d automations can be on.', 'pressylo' ), self::MOST_ACTIVE ) ) ) );
		}
		$schedule = $input['schedule'] ?? array();
		$row      = array(
			'name'          => sanitize_text_field( $input['name'] ),
			'trigger_event' => $event,
			'schedule'      => '' === $event ? $schedule : array(),
			'conditions'    => $input['conditions'],
			'steps'         => $steps,
			'is_active'     => $input['is_active'],
			'user_id'       => $actor->user_id,
			'next_run_at'   => '' === $event && $input['is_active'] ? self::find_next( $schedule, new DateTimeImmutable( 'now', wp_timezone() ) ) : null,
			'pause_reason'  => '',
		);
		if ( $old ) {
			$this->automations->update( $old['id'], $row, $version );
		}
		$id = $old['id'] ?? $this->automations->insert( $row, $actor->user_id );
		$this->remember_events();
		return $this->find( $id );
	}

	/**
	 * Checks one step.
	 *
	 * @param array<string, mixed> $wanted      What was sent.
	 * @param string               $path        Where it stands in the input.
	 * @param bool                 $has_article Whether there will be an article.
	 * @param Actor                $actor       Who wants it.
	 * @return array{step: string, settings: list<array{name: string, value: string}>}
	 * @throws ActionException When it is not possible.
	 */
	private function check_step( array $wanted, string $path, bool $has_article, Actor $actor ): array {
		$step = $this->registries->automation_steps->get_all()[ $wanted['step'] ] ?? null;
		if ( ! $step ) {
			throw ActionException::invalid_input( array( $path => esc_html__( 'Please choose what is done.', 'pressylo' ) ) );
		}
		if ( ! $this->policy->can( $actor, $step->get_permission() ) ) {
			throw ActionException::permission_denied();
		}
		if ( $step->needs_article() && ! $has_article ) {
			throw ActionException::invalid_input( array( $path => esc_html__( 'This needs an article. Choose an event with an article.', 'pressylo' ) ) );
		}
		$given    = array_column( $wanted['settings'], 'value', 'name' );
		$settings = array();
		foreach ( $step->get_fields() as $name => $field ) {
			$value = trim( sanitize_textarea_field( $given[ $name ] ?? '' ) );
			if ( '' === $value && ( $field['is_required'] ?? false ) ) {
				throw ActionException::invalid_input( array( "{$path}.{$name}" => esc_html__( 'Please fill this in.', 'pressylo' ) ) );
			}
			if ( '' !== $value && isset( $field['choices'] ) && ! in_array( $value, array_column( $field['choices'], 'value' ), true ) ) {
				throw ActionException::invalid_input( array( "{$path}.{$name}" => esc_html__( 'Please choose one of the list.', 'pressylo' ) ) );
			}
			$settings[] = array(
				'name'  => $name,
				'value' => $value,
			);
		}
		return array(
			'step'     => $step->get_key(),
			'settings' => $settings,
		);
	}

	/**
	 * When it runs next.
	 *
	 * @param array<string, mixed> $schedule "days", "weekday" and "time".
	 * @param DateTimeImmutable    $after    Later than this, in the time of the newspaper.
	 * @return string In UTC.
	 */
	public static function find_next( array $schedule, DateTimeImmutable $after ): string {
		list( $hour, $minute ) = array_map( intval( ... ), explode( ':', $schedule['time'] ?? '07:00' ) );
		$days                  = $schedule['days'] ?? 'every_day';
		$moment                = $after->setTime( $hour, $minute );
		for ( $day = 0; $day < 8; $day++ ) {
			$weekday  = (int) $moment->format( 'w' );
			$is_right = match ( $days ) {
				'weekdays'    => ! in_array( $weekday, self::get_weekend(), true ),
				'once_a_week' => (int) ( $schedule['weekday'] ?? 1 ) === $weekday,
				default       => true,
			};
			if ( $is_right && $moment > $after ) {
				break;
			}
			$moment = $moment->modify( '+1 day' )->setTime( $hour, $minute );
		}
		return $moment->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Days without work. In Bangladesh the week begins on Sunday, and Friday is free.
	 *
	 * @return list<int>
	 */
	private static function get_weekend(): array {
		return in_array( (int) get_option( 'start_of_week' ), array( 0, 6 ), true ) && ! str_starts_with( get_locale(), 'en_' ) ? array( 5, 6 ) : array( 6, 0 );
	}

	/**
	 * Switches one off, and says why.
	 *
	 * @param array<string, mixed> $automation The automation.
	 * @param string               $reason     One sentence.
	 */
	public function pause( array $automation, string $reason ): void {
		$fresh = $this->find( $automation['id'] );
		if ( ! $fresh['is_active'] ) {
			return;
		}
		$this->automations->update(
			$fresh['id'],
			array(
				'is_active'    => false,
				'next_run_at'  => null,
				'pause_reason' => $reason,
			),
			$fresh['lock_version']
		);
		$this->remember_events();
		Events::send(
			'automation_paused',
			array(
				'automation_id' => $fresh['id'],
				'name'          => $fresh['name'],
				'reason'        => $reason,
			),
			Actor::for_system()
		);
	}

	/**
	 * Keeps the list of events that somebody waits for. All others cost nothing.
	 */
	public function remember_events(): void {
		update_option( self::EVENTS_OPTION, $this->automations->find_used_events(), true );
	}

	/**
	 * Whether somebody waits for an event.
	 *
	 * @param string $event Its name.
	 */
	public static function is_used( string $event ): bool {
		return in_array( $event, (array) get_option( self::EVENTS_OPTION, array() ), true );
	}

	/**
	 * An automation for people and programs.
	 *
	 * @param array<string, mixed> $row The automation.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$owner = get_userdata( $row['user_id'] );
		return array(
			'id'           => $row['id'],
			'version'      => $row['lock_version'],
			'name'         => $row['name'],
			'event'        => $row['trigger_event'],
			'schedule'     => $row['schedule'] + array(
				'days'    => 'every_day',
				'weekday' => 1,
				'time'    => '07:00',
			),
			'conditions'   => $row['conditions'],
			'steps'        => $row['steps'],
			'is_active'    => $row['is_active'],
			'owner_name'   => $owner ? (string) $owner->display_name : '',
			'next_run_at'  => $row['next_run_at'] ? (string) mysql2date( DATE_ATOM, $row['next_run_at'], false ) : '',
			'pause_reason' => $row['pause_reason'],
		);
	}
}
