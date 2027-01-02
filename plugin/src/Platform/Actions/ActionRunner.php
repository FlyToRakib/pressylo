<?php
/**
 * The one way to run an action.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Audit\AuditLog;
use Pressylo\Platform\Auth\TwoFactorRequirement;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\EditConflictException;
use Pressylo\Platform\Errors\ErrorReporter;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Limits\RateLimiter;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Newsroom, API, AI, jobs and commands all go through here, so a rule that is
 * written once is true everywhere.
 *
 * Order: known caller, rate limit, permission, input, permission for the
 * record, step-up, transaction with audit entry, events, result. The first
 * check of the permission comes before the input, so a stranger learns nothing
 * from the messages about fields.
 */
final class ActionRunner {

	/**
	 * How many actions are running inside each other.
	 *
	 * @var int
	 */
	private int $depth = 0;

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries      $registries       All actions.
	 * @param Policy                   $policy           Decides who may do what.
	 * @param InputValidator           $validator        Checks the input.
	 * @param RateLimiter              $rate_limiter     Stops too many calls.
	 * @param Database                 $database         Transactions.
	 * @param AuditLog                 $audit_log        Log of all changes.
	 * @param IdempotencyKeyRepository $idempotency_keys Requests that were done already.
	 * @param ErrorReporter            $errors           Remembers unexpected errors.
	 * @param TwoFactorRequirement     $second_step      Asks for the second step.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly Policy $policy,
		private readonly InputValidator $validator,
		private readonly RateLimiter $rate_limiter,
		private readonly Database $database,
		private readonly AuditLog $audit_log,
		private readonly IdempotencyKeyRepository $idempotency_keys,
		private readonly ErrorReporter $errors,
		private readonly TwoFactorRequirement $second_step,
	) {
	}

	/**
	 * Runs an action.
	 *
	 * @param string               $name            Its name.
	 * @param array<string, mixed> $input           What was sent.
	 * @param Actor                $actor           Who is asking.
	 * @param string               $idempotency_key The same for a repeated request, or empty.
	 * @return array<string, mixed>
	 * @throws ActionException When it was refused or failed. Nothing is changed then.
	 */
	public function run( string $name, array $input, Actor $actor, string $idempotency_key = '' ): array {
		$action     = $this->registries->actions->find( $name ) ?? throw ActionException::not_found();
		$definition = $action->get_definition();
		++$this->depth;
		try {
			$this->check_caller( $definition, $actor );
			$checked_input = $this->validator->validate( $input, $definition->input_schema );
			$context       = $this->create_context( $action, $checked_input, $actor );
			$this->check_step_up( $definition, $actor );

			if ( ActionEffect::Read === $definition->effect || $definition->saves_itself ) {
				$result = $action->run( $checked_input, $context );
				$this->save_context( $definition, $context );
				return $result;
			}
			return $this->run_and_save( $action, $checked_input, $actor, $idempotency_key );
		} catch ( ActionException $error ) {
			throw $error;
		} catch ( EditConflictException $error ) {
			if ( ! $error->current_record ) {
				throw ActionException::not_found();
			}
			throw new ActionException( 'edit_conflict', esc_html__( 'Somebody else changed this in the meantime. Your change was not saved. Open it again to see the newest version.', 'pressylo' ), 409, self::describe_conflict( $error->current_record, $input, $actor ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Data for the app, not text of a page.
		} catch ( Throwable $error ) {
			$reference = $this->errors->report( $error, $name );
			/* translators: %s: reference number of the error. */
			throw new ActionException( 'unexpected_error', esc_html( sprintf( __( 'Something went wrong and nothing was changed. Reference: %s', 'pressylo' ), $reference ) ), 500, array( 'reference' => esc_html( $reference ) ) );
		} finally {
			--$this->depth;
		}
	}

	/**
	 * Whether an action is running now. What WordPress reports in the meantime
	 * is in the audit log already.
	 */
	public function is_running(): bool {
		return $this->depth > 0;
	}

	/**
	 * Whether somebody could use an action at all. For menus and lists of
	 * tools. The real check is in run().
	 *
	 * @param Action $action The action.
	 * @param Actor  $actor  Who is asking.
	 */
	public function is_available( Action $action, Actor $actor ): bool {
		$definition = $action->get_definition();
		if ( $actor->is_system || $definition->is_public ) {
			return true;
		}
		if ( ! self::is_open_for( $definition, $actor ) ) {
			return false;
		}
		return '' === $definition->permission ? $actor->user_id > 0 : $this->policy->can( $actor, $definition->permission );
	}

	/**
	 * Whether this kind of caller may do it at all. A program works for a
	 * person, but the account itself is none of its business.
	 *
	 * @param ActionDefinition $definition The action.
	 * @param Actor            $actor      Who is asking.
	 */
	private static function is_open_for( ActionDefinition $definition, Actor $actor ): bool {
		return $actor->is_interactive || ( ! $definition->is_interactive_only && ! ( $actor->limits && $definition->is_about_own_account ) );
	}

	/**
	 * What the app needs to show both versions side by side: only fields that
	 * the person has just sent, and nothing that is kept secret.
	 *
	 * @param array<string, mixed> $record Record as it is now.
	 * @param array<string, mixed> $input  What was sent.
	 * @param Actor                $actor  Who has sent it.
	 * @return array{current_version: int, current?: object}
	 */
	private static function describe_conflict( array $record, array $input, Actor $actor ): array {
		$details = array( 'current_version' => (int) ( $record['lock_version'] ?? 0 ) );
		$current = array_filter( array_intersect_key( $record, $input ), static fn( mixed $value ): bool => null === $value || ( is_scalar( $value ) && ! Encryptor::is_encrypted( (string) $value ) ) );
		return Surface::Newsroom === $actor->surface ? $details + array( 'current' => (object) $current ) : $details;
	}

	/**
	 * Checks that need no input.
	 *
	 * @param ActionDefinition $definition The action.
	 * @param Actor            $actor      Who is asking.
	 * @throws ActionException When the caller is refused.
	 */
	private function check_caller( ActionDefinition $definition, Actor $actor ): void {
		if ( $actor->is_system ) {
			return;
		}
		if ( 0 === $actor->user_id && ! $definition->is_public ) {
			throw new ActionException( 'sign_in_required', esc_html__( 'Please sign in.', 'pressylo' ), 401 );
		}
		$this->check_rate_limit( $definition, $actor );
		if ( ! self::is_open_for( $definition, $actor ) ) {
			throw new ActionException( 'interactive_only', esc_html__( 'This can only be done by a person who is signed in to the Newsroom.', 'pressylo' ), 403 );
		}
		if ( '' !== $definition->permission && ! $this->policy->can( $actor, $definition->permission ) ) {
			throw ActionException::permission_denied();
		}
		$this->second_step->check( $actor, $definition );
	}

	/**
	 * Asks for a second look at the person before something dangerous.
	 *
	 * @param ActionDefinition $definition The action.
	 * @param Actor            $actor      Who is asking.
	 * @throws ActionException When the person must confirm who they are.
	 */
	private function check_step_up( ActionDefinition $definition, Actor $actor ): void {
		if ( $definition->needs_step_up && ! $actor->has_recent_step_up && ! $actor->is_system ) {
			throw ActionException::step_up_required();
		}
	}

	/**
	 * Counts the call, when this action or this kind of caller has a limit.
	 *
	 * @param ActionDefinition $definition The action.
	 * @param Actor            $actor      Who is asking.
	 * @throws ActionException When there were too many calls.
	 */
	private function check_rate_limit( ActionDefinition $definition, Actor $actor ): void {
		$caller = match ( true ) {
			null !== $actor->limits => "{$actor->surface->value}:{$actor->surface_id}",
			$actor->user_id > 0     => "user:{$actor->user_id}",
			default                 => 'address:' . RateLimiter::get_connection( $actor->address ),
		};
		$wait_seconds = 0;
		if ( $definition->calls_per_minute > 0 ) {
			$wait_seconds = $this->rate_limiter->count( "action:{$definition->name}:{$caller}", $definition->calls_per_minute, MINUTE_IN_SECONDS );
		}
		if ( 0 === $wait_seconds && in_array( $actor->surface, array( Surface::Api, Surface::Mcp ), true ) ) {
			$wait_seconds = $this->rate_limiter->count( "api:{$caller}", RateLimiter::API_CALLS_PER_MINUTE, MINUTE_IN_SECONDS );
		}
		if ( $wait_seconds > 0 ) {
			throw ActionException::too_many_requests( (int) $wait_seconds );
		}
	}

	/**
	 * Checks the permission for this record.
	 *
	 * @param Action               $action The action.
	 * @param array<string, mixed> $input  Checked input.
	 * @param Actor                $actor  Who is asking.
	 * @throws ActionException When the person may not. A record outside of the scope answers "not found", so nobody can find out which ids exist.
	 */
	private function create_context( Action $action, array $input, Actor $actor ): ActionContext {
		$definition = $action->get_definition();
		if ( $definition->is_public || $definition->is_about_own_account ) {
			// The action takes the account from the actor, or shows only what is public.
			return new ActionContext( $actor, AccessScope::nothing() );
		}
		$permission = $action->get_permission( $input );
		if ( '' === $permission ) {
			throw ActionException::not_found();
		}
		$scope = $this->policy->get_scope( $actor, $permission );
		if ( $scope->is_empty() || ( $definition->is_for_colleagues && ! $this->policy->is_colleague( $actor ) ) ) {
			throw ActionException::permission_denied();
		}
		$record_scope = $action->get_record_scope( $input );
		if ( null !== $record_scope && ! $scope->contains( $record_scope ) ) {
			throw ActionException::not_found();
		}
		return new ActionContext( $actor, $scope );
	}

	/**
	 * Runs the action and saves its audit entries in one transaction.
	 *
	 * @param Action               $action          The action.
	 * @param array<string, mixed> $input           Checked input.
	 * @param Actor                $actor           Who is asking.
	 * @param string               $idempotency_key The same for a repeated request, or empty.
	 * @return array<string, mixed>
	 */
	private function run_and_save( Action $action, array $input, Actor $actor, string $idempotency_key ): array {
		$definition = $action->get_definition();
		$caller     = $actor->user_id > 0 ? (string) $actor->user_id : $actor->address;
		$caller    .= $actor->limits ? ":{$actor->surface->value}:{$actor->surface_id}" : '';
		$key        = '' === $idempotency_key ? '' : "{$caller}|{$definition->name}|{$idempotency_key}";
		return $this->database->run_transaction(
			function () use ( $action, $input, $actor, $definition, $key ): array {
				$action->lock();
				if ( '' !== $key ) {
					$first_result = $this->idempotency_keys->take( $key, hash( 'sha256', (string) wp_json_encode( $input ) ) );
					if ( null !== $first_result ) {
						return $first_result;
					}
				}
				// A new one for each try: a deadlock runs this again. Checking the record again inside the transaction also closes the gap since the first check.
				$context = $this->create_context( $action, $input, $actor );
				$result  = $action->run( $input, $context );
				$this->write_audit_entries( $definition, $context );
				if ( '' !== $key ) {
					$this->idempotency_keys->save_result( $key, $result );
				}
				$this->database->after_commit( fn() => $this->send_events( $context ) );
				return $result;
			}
		);
	}

	/**
	 * Saves the entries of an action that ran without a transaction: looking at
	 * protected data, or work that waits for another server.
	 *
	 * @param ActionDefinition $definition The action.
	 * @param ActionContext    $context    Has the changes and events.
	 */
	private function save_context( ActionDefinition $definition, ActionContext $context ): void {
		if ( $context->get_changes() ) {
			$this->database->run_transaction( fn() => $this->write_audit_entries( $definition, $context ) );
		}
		$this->send_events( $context );
	}

	/**
	 * Writes the changes into the audit log.
	 *
	 * @param ActionDefinition $definition The action.
	 * @param ActionContext    $context    Has the changes.
	 */
	private function write_audit_entries( ActionDefinition $definition, ActionContext $context ): void {
		if ( $definition->audit_group && $definition->is_audited ) {
			$this->audit_log->add_entries( $context->actor, $definition->audit_group, $definition->name, $context->get_changes() );
		}
	}

	/**
	 * Tells listeners what happened. Everything is saved already, so a
	 * listener that fails cannot undo it.
	 *
	 * @param ActionContext $context Has the events.
	 */
	private function send_events( ActionContext $context ): void {
		foreach ( $context->get_events() as list( $name, $payload ) ) {
			try {
				Events::send( $name, $payload, $context->actor );
			} catch ( Throwable $error ) {
				$this->errors->report( $error, "pressylo_{$name}" );
			}
		}
	}
}
