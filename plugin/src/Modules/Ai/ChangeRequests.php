<?php
/**
 * Prepares changes and carries them out when a person says yes.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What was prepared is stored exactly. Rights and version are checked again
 * when it is confirmed.
 */
final class ChangeRequests {

	private const HOURS       = 24;
	private const MOST        = 50;
	private const MOST_LETTER = 20_000;

	/**
	 * What is needed.
	 *
	 * @param ChangeRequestRepository $requests   What waits.
	 * @param ExtensionRegistries     $registries All actions.
	 * @param ActionRunner            $actions    Carries them out.
	 * @param Articles                $articles   For their headlines.
	 */
	public function __construct(
		private readonly ChangeRequestRepository $requests,
		private readonly ExtensionRegistries $registries,
		private readonly ActionRunner $actions,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Stores a change.
	 *
	 * @param ActionDefinition     $definition What is to be done.
	 * @param array<string, mixed> $input      Checked input.
	 * @param string               $reason     Why, in the words of AI.
	 * @param Actor                $actor      For whom.
	 * @param string               $origin     "assistant" or "app".
	 * @param string               $name       Name of the app.
	 * @return int Its number.
	 * @throws ActionException When too many wait already.
	 */
	public function add( ActionDefinition $definition, array $input, string $reason, Actor $actor, string $origin, string $name ): int {
		if ( $this->requests->count_waiting( $actor->user_id ) >= self::MOST ) {
			throw new ActionException( 'too_many_changes', esc_html__( 'Too many changes wait already. Please decide about them first.', 'pressylo' ), 409 );
		}
		$id = $this->requests->insert(
			array(
				'user_id'     => $actor->user_id,
				'origin'      => $origin,
				'origin_name' => mb_substr( $name, 0, 120 ),
				'action'      => $definition->name,
				'input'       => $input,
				'preview'     => $this->write_preview( $input, $actor ),
				'reason'      => AiText::shorten( $reason, 500 ),
				'status'      => 'waiting',
				'result'      => '',
				'expires_at'  => gmdate( 'Y-m-d H:i:s', time() + self::HOURS * HOUR_IN_SECONDS ),
			),
			$actor->user_id
		);
		if ( 'app' === $origin ) {
			// Who talks to the assistant sees it there.
			Events::send(
				'change_request_created',
				array(
					'request_id' => $id,
					'user_id'    => $actor->user_id,
				),
				$actor
			);
		}
		return $id;
	}

	/**
	 * Does what was prepared.
	 *
	 * @param array<string, mixed> $request Row of a change.
	 * @param Actor                $actor   The person who says yes.
	 * @return string One sentence.
	 * @throws ActionException When it is over, or cannot be done any more.
	 */
	public function carry_out( array $request, Actor $actor ): string {
		if ( ! $this->requests->take( $request['id'], 'working' ) ) {
			throw new ActionException( 'change_is_over', esc_html__( 'This change does not wait any more.', 'pressylo' ), 409 );
		}
		try {
			$this->actions->run( $request['action'], $request['input'], $actor );
		} catch ( ActionException $error ) {
			$fields = is_array( $error->details['field_errors'] ?? null ) ? implode( ' ', array_filter( $error->details['field_errors'], is_string( ... ) ) ) : '';
			$this->requests->finish( $request['id'], 'failed', '' === $fields ? $error->getMessage() : $fields );
			throw $error;
		}
		$text = __( 'Done.', 'pressylo' );
		$this->requests->finish( $request['id'], 'done', $text );
		return $text;
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'id'          => array( 'type' => 'integer' ),
			'origin'      => $text,
			'origin_name' => $text,
			'action'      => $text,
			'label'       => $text,
			'is_serious'  => InputFields::flag(),
			'preview'     => InputFields::describe_list(
				array(
					'name'  => $text,
					'value' => $text,
				)
			),
			'reason'      => $text,
			'status'      => InputFields::choice( array( 'waiting', 'working', 'done', 'failed', 'rejected', 'expired' ) ),
			'result'      => $text,
			'created_at'  => $text,
			'expires_at'  => $text,
		);
	}

	/**
	 * A change for people.
	 *
	 * @param array<string, mixed> $row The change.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$definition = $this->registries->actions->find( $row['action'] )?->get_definition();
		return array(
			'id'          => $row['id'],
			'origin'      => $row['origin'],
			'origin_name' => $row['origin_name'],
			'action'      => $row['action'],
			'label'       => $definition->label ?? $row['action'],
			'is_serious'  => $definition->needs_confirmation ?? true,
			'preview'     => $row['preview'],
			'reason'      => $row['reason'],
			'status'      => 'waiting' === $row['status'] && $row['expires_at'] <= gmdate( 'Y-m-d H:i:s' ) ? 'expired' : $row['status'],
			'result'      => $row['result'],
			'created_at'  => Moment::format( $row['created_at'] ),
			'expires_at'  => Moment::format( $row['expires_at'] ),
		);
	}

	/**
	 * What will change, for people.
	 *
	 * @param array<string, mixed> $input The input.
	 * @param Actor                $actor For whom.
	 * @return list<array{name: string, value: string}>
	 */
	private function write_preview( array $input, Actor $actor ): array {
		// Only this person reads it, also when an app has asked.
		$is_switched = switch_to_user_locale( $actor->user_id );
		try {
			return $this->write_lines( $input, $actor );
		} finally {
			if ( $is_switched ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * The lines of the preview.
	 *
	 * @param array<string, mixed> $input The input.
	 * @param Actor                $actor For whom.
	 * @return list<array{name: string, value: string}>
	 */
	private function write_lines( array $input, Actor $actor ): array {
		$lines = array();
		foreach ( $input as $name => $value ) {
			if ( 'version' === $name || '' === $value || array() === $value || null === $value ) {
				continue;
			}
			$text = match ( true ) {
				'article_id' === $name => $this->articles->find( (int) $value, $actor )[0]->post_title . " ({$value})",
				'content' === $name && is_string( $value ) => ArticleMaterial::write_plain( $value ),
				is_bool( $value ) => $value ? __( 'Yes', 'pressylo' ) : __( 'No', 'pressylo' ),
				is_scalar( $value ) => (string) $value,
				default => (string) wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
			};
			$lines[] = array(
				'name'  => ucfirst( str_replace( '_', ' ', (string) preg_replace( '/_id(s?)$/', '$1', (string) $name ) ) ),
				'value' => mb_strlen( $text ) > self::MOST_LETTER ? mb_substr( $text, 0, self::MOST_LETTER ) . '… ' . __( '(The rest is not shown here.)', 'pressylo' ) : $text,
			);
		}
		return $lines;
	}
}
