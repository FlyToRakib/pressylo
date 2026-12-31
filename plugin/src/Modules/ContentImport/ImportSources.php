<?php
/**
 * Rules of sources.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\MediaLibrary\MediaLicence;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Moment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where articles come from, and what may happen with them.
 */
final class ImportSources {

	public const TYPES   = array( 'app', 'feed', 'api', 'file' );
	public const RIGHTS  = array( 'own', 'licensed', 'facts_only' );
	public const RESULTS = array( 'draft', 'approval', 'publish' );

	/**
	 * What AI does first. "summary" and "article" are new texts from the facts of the old one.
	 */
	public const AI_STEPS = array( 'none', 'topics', 'translation', 'summary', 'article' );

	private const MOST    = 100;
	private const PURPOSE = 'import_source';

	/**
	 * A change of these ends the trust: it was given to something else.
	 */
	private const TRUSTED_FIELDS = array( 'url', 'secret', 'rights' );

	/**
	 * So do these rules, which decide what stands in the articles, unless the person could give the trust.
	 */
	private const TRUSTED_RULES = array( 'label', 'ai_step', 'ai_instruction', 'text_length' );

	/**
	 * What is needed.
	 *
	 * @param ImportSourceRepository $sources   All sources.
	 * @param Policy                 $policy    Who may do what.
	 * @param Encryptor              $encryptor Keeps passwords.
	 */
	public function __construct(
		private readonly ImportSourceRepository $sources,
		private readonly Policy $policy,
		private readonly Encryptor $encryptor,
	) {
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		$words  = array(
			'type'     => 'array',
			'maxItems' => 50,
			'items'    => InputFields::text( 100, 1 ),
		);
		$number = static fn( int $least, int $most ): array => array(
			'type'    => 'integer',
			'minimum' => $least,
			'maximum' => $most,
		);
		return array(
			'name'                     => InputFields::text( 120, 1 ),
			'url'                      => InputFields::text( 1000 ),
			// Sent as "Authorization". Empty: stays as it is.
			'secret'                   => InputFields::text( 1000 ),
			'rules'                    => InputFields::describe(
				array(
					'section_id'        => array(
						'type'    => 'integer',
						'minimum' => 0,
					),
					'author_profile_id' => array(
						'type'    => 'integer',
						'minimum' => 0,
					),
					'needed_words'      => $words,
					'refused_words'     => $words,
					'accepts_updates'   => InputFields::flag(),
					// Licence of its pictures. Empty: no pictures.
					'image_licence'     => InputFields::choice( array_column( MediaLicence::cases(), 'value' ) ),
					// Small words above the headline, e.g. "Agency".
					'label'             => InputFields::text( 20 ),
					// The whole text, or its beginning with a link to the original.
					'text_length'       => InputFields::choice( array( 'full', 'short' ) ),
					'ai_step'           => InputFields::choice( self::AI_STEPS ),
					'ai_instruction'    => InputFields::text( 2000 ),
					// Where the list and the fields lie in the answer of an API, e.g. "data.items".
					'list_path'         => InputFields::text( 200 ),
					'paths'             => InputFields::describe( array_fill_keys( ImportFields::MAPPED, InputFields::text( 200 ) ), array() ),
				),
				array()
			),
			'rights'                   => InputFields::choice( self::RIGHTS ),
			'result_mode'              => InputFields::choice( self::RESULTS ),
			'is_indexed_before_review' => InputFields::flag(),
			'hourly_limit'             => $number( 1, 100 ),
			'daily_limit'              => $number( 1, 1000 ),
			'minutes_between'          => $number( 15, 1440 ),
			'status'                   => InputFields::choice( array( 'active', 'paused' ) ),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$number = array( 'type' => 'integer' );
		$text   = array( 'type' => 'string' );
		$fields = self::get_input_fields();
		unset( $fields['secret'] );
		return array(
			'id'          => $number,
			'version'     => $number,
			'source_type' => InputFields::choice( self::TYPES ),
		) + $fields + array(
			'has_secret'      => InputFields::flag(),
			'is_trusted'      => InputFields::flag(),
			'trusted_by_name' => $text,
			'last_run_at'     => $text,
			'next_run_at'     => $text,
			'last_problem'    => $text,
			'waiting_count'   => $number,
		);
	}

	/**
	 * One source.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->sources->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Makes a source.
	 *
	 * @param string               $type       Its kind.
	 * @param array<string, mixed> $input      Fields of get_input_fields().
	 * @param int                  $api_key_id Key of an app.
	 * @param Actor                $actor      Who makes it. Articles are written with the rights of this person.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function create( string $type, array $input, int $api_key_id, Actor $actor ): array {
		if ( count( $this->sources->find_all() ) >= self::MOST ) {
			/* translators: %d: a number. */
			throw ActionException::invalid_input( array( 'name' => esc_html( sprintf( __( 'There can be %d sources at most.', 'pressylo' ), self::MOST ) ) ) );
		}
		$changes = $this->check( $type, $input + array( 'url' => '' ) );
		$id      = $this->sources->insert(
			$changes + array(
				'source_type'              => $type,
				'secret_encrypted'         => '',
				'api_key_id'               => $api_key_id,
				'rules'                    => array(),
				'rights'                   => 'facts_only',
				'result_mode'              => 'draft',
				'is_indexed_before_review' => false,
				'hourly_limit'             => 5,
				'daily_limit'              => 30,
				'minutes_between'          => 60,
				'next_run_at'              => self::is_fetched( $type ) ? gmdate( 'Y-m-d H:i:s' ) : null,
				'status'                   => 'active',
			),
			$actor->user_id
		);
		return $this->find( $id );
	}

	/**
	 * Changes a source.
	 *
	 * @param array<string, mixed> $row     The source.
	 * @param array<string, mixed> $input   Fields of get_input_fields().
	 * @param int                  $version Version that was read.
	 * @param Actor                $actor   Who changes it.
	 * @return array<string, mixed>
	 */
	public function update( array $row, array $input, int $version, Actor $actor ): array {
		$changes = $this->check( $row['source_type'], $input );
		if ( isset( $changes['url'] ) && '' !== $row['url'] && wp_parse_url( $changes['url'], PHP_URL_HOST ) !== wp_parse_url( $row['url'], PHP_URL_HOST ) ) {
			// The password was meant for the old server.
			$changes += array( 'secret_encrypted' => '' );
		}
		$ends_trust = false;
		foreach ( self::TRUSTED_FIELDS as $field ) {
			$ends_trust = $ends_trust || ( isset( $input[ $field ] ) && ( 'secret' === $field ? '' !== $input[ $field ] : ( $changes[ $field ] ?? '' ) !== $row[ $field ] ) );
		}
		if ( isset( $changes['rules'] ) && ! $this->policy->can( $actor, 'trust_import_sources' ) ) {
			foreach ( self::TRUSTED_RULES as $rule ) {
				$ends_trust = $ends_trust || ( $changes['rules'][ $rule ] ?? '' ) !== ( $row['rules'][ $rule ] ?? '' );
			}
		}
		if ( $ends_trust ) {
			$changes += array(
				'is_trusted' => false,
				'trusted_by' => 0,
			);
		}
		if ( self::is_fetched( $row['source_type'] ) && array_intersect_key( $changes, array_flip( array( 'url', 'minutes_between', 'status', 'rules' ) ) ) ) {
			$changes['next_run_at'] = gmdate( 'Y-m-d H:i:s' );
		}
		$this->sources->update( $row['id'], $changes, $version );
		return $this->find( $row['id'] );
	}

	/**
	 * Lets a source publish by itself, or not any more.
	 *
	 * @param array<string, mixed> $row        The source.
	 * @param bool                 $is_trusted Whether it may.
	 * @param int                  $version    Version that was read.
	 * @param Actor                $actor      Who answers for it.
	 * @return array<string, mixed>
	 * @throws ActionException When its texts may not be printed.
	 */
	public function trust( array $row, bool $is_trusted, int $version, Actor $actor ): array {
		if ( $is_trusted && 'facts_only' === $row['rights'] ) {
			throw new ActionException( 'no_rights', esc_html__( 'You have no right to print texts of this source, so it cannot publish by itself.', 'pressylo' ), 409 );
		}
		if ( $is_trusted && ! $this->policy->can( $actor, 'publish_articles' ) ) {
			throw ActionException::permission_denied();
		}
		$this->sources->update(
			$row['id'],
			array(
				'is_trusted' => $is_trusted,
				'trusted_by' => $is_trusted ? $actor->user_id : 0,
			) + ( $is_trusted ? array( 'result_mode' => 'publish' ) : array() ),
			$version
		);
		return $this->find( $row['id'] );
	}

	/**
	 * Whether we fetch from it ourselves.
	 *
	 * @param string $type Its kind.
	 */
	public static function is_fetched( string $type ): bool {
		return in_array( $type, array( 'feed', 'api' ), true );
	}

	/**
	 * Password of an outside service.
	 *
	 * @param array<string, mixed> $row The source.
	 */
	public function get_secret( array $row ): string {
		return '' === $row['secret_encrypted'] ? '' : $this->encryptor->decrypt( $row['secret_encrypted'], self::PURPOSE );
	}

	/**
	 * With whose rights articles are written.
	 *
	 * @param array<string, mixed> $row The source.
	 */
	public static function get_actor( array $row ): Actor {
		return Actor::for_user( $row['is_trusted'] ? $row['trusted_by'] : $row['created_by'], Surface::Import, $row['id'] );
	}

	/**
	 * Checks what was entered.
	 *
	 * @param string               $type  Kind of the source.
	 * @param array<string, mixed> $input Fields of get_input_fields().
	 * @return array<string, mixed> Columns.
	 * @throws ActionException When something is wrong.
	 */
	private function check( string $type, array $input ): array {
		$changes = array_intersect_key( $input, self::get_input_fields() );
		if ( isset( $changes['name'] ) ) {
			$changes['name'] = sanitize_text_field( $changes['name'] );
		}
		if ( isset( $changes['url'] ) ) {
			$changes['url'] = sanitize_url( $changes['url'], array( 'https' ) );
			if ( self::is_fetched( $type ) && ! str_starts_with( $changes['url'], 'https://' ) ) {
				throw ActionException::invalid_input( array( 'url' => esc_html__( 'Please enter a complete address with https://.', 'pressylo' ) ) );
			}
		}
		$secret = (string) ( $changes['secret'] ?? '' );
		unset( $changes['secret'] );
		if ( '' !== $secret ) {
			if ( 1 === preg_match( '/[^\x20-\x7E]/', $secret ) ) {
				throw ActionException::invalid_input( array( 'secret' => esc_html__( 'This password has signs that cannot be sent.', 'pressylo' ) ) );
			}
			$changes['secret_encrypted'] = $this->encryptor->encrypt( $secret, self::PURPOSE );
		}
		return $changes;
	}

	/**
	 * A source for people. Never its password.
	 *
	 * @param array<string, mixed> $row     The source.
	 * @param int                  $waiting How many items wait.
	 * @return array<string, mixed>
	 */
	public static function describe( array $row, int $waiting = 0 ): array {
		return array(
			'id'                       => $row['id'],
			'version'                  => $row['lock_version'],
			'source_type'              => $row['source_type'],
			'name'                     => $row['name'],
			'url'                      => $row['url'],
			'rules'                    => (object) $row['rules'],
			'rights'                   => $row['rights'],
			'result_mode'              => $row['result_mode'],
			'is_indexed_before_review' => $row['is_indexed_before_review'],
			'hourly_limit'             => $row['hourly_limit'],
			'daily_limit'              => $row['daily_limit'],
			'minutes_between'          => $row['minutes_between'],
			'status'                   => $row['status'],
			'has_secret'               => '' !== $row['secret_encrypted'],
			'is_trusted'               => $row['is_trusted'],
			'trusted_by_name'          => $row['trusted_by'] ? StaffAccounts::get_name( $row['trusted_by'] ) : '',
			'last_run_at'              => Moment::format( $row['last_run_at'] ),
			'next_run_at'              => Moment::format( $row['next_run_at'] ),
			'last_problem'             => $row['last_problem'],
			'waiting_count'            => $waiting,
		);
	}
}
