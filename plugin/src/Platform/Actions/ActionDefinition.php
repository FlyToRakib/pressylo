<?php
/**
 * Everything about an action except its work.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use LogicException;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From this come the REST route, the ability for AI, the checks of the input,
 * and the types of the app.
 */
final readonly class ActionDefinition {

	/**
	 * An action.
	 *
	 * @param string               $name                 {module}.{verb}_{noun}, e.g. "articles.publish_article".
	 * @param string               $label                Short name that people see.
	 * @param string               $description          One or two sentences, also for AI.
	 * @param ActionEffect         $effect               What it does to data.
	 * @param string               $permission           Needed permission. Empty when it depends on the input: see Action::get_permission().
	 * @param array<string, mixed> $input_schema         JSON Schema of an object.
	 * @param array<string, mixed> $output_schema        JSON Schema of the result.
	 * @param AuditGroup|null      $audit_group          Group in the audit log. Needed for everything that changes data.
	 * @param bool                 $is_audited           False only for what nobody wants to find later, such as saving while typing.
	 * @param bool                 $needs_confirmation   AI only prepares it, a person confirms.
	 * @param bool                 $needs_step_up        The person must confirm who they are.
	 * @param bool                 $is_interactive_only  Only for a person in the Newsroom.
	 * @param bool                 $is_public            Everybody may do it, also without signing in.
	 * @param bool                 $is_about_own_account Everybody who is signed in may do it, for the own account only.
	 * @param int                  $calls_per_minute     Limit for one person or address. 0 for none.
	 * @param bool                 $saves_itself         Runs outside of a transaction, because it waits for another server or runs another action.
	 * @param bool                 $works_without_second_step Also for somebody who still has to set up the second step.
	 * @param int                  $most_bytes           Size of a request.
	 * @param bool                 $is_for_colleagues    Not for guests such as advertisers.
	 * @throws LogicException When a change would not be written into the audit log.
	 */
	public function __construct(
		public string $name,
		public string $label,
		public string $description,
		public ActionEffect $effect,
		public string $permission,
		public array $input_schema,
		public array $output_schema,
		public ?AuditGroup $audit_group = null,
		public bool $is_audited = true,
		public bool $needs_confirmation = false,
		public bool $needs_step_up = false,
		public bool $is_interactive_only = false,
		public bool $is_public = false,
		public bool $is_about_own_account = false,
		public int $calls_per_minute = 0,
		public bool $saves_itself = false,
		public bool $works_without_second_step = false,
		public int $most_bytes = MB_IN_BYTES,
		public bool $is_for_colleagues = false,
	) {
		if ( ActionEffect::Read !== $effect && $is_audited && ! $audit_group ) {
			throw new LogicException( esc_html( "{$name} changes data and needs a group in the audit log." ) );
		}
		if ( $is_public && $calls_per_minute < 1 ) {
			throw new LogicException( esc_html( "{$name} is open to everybody and needs a limit." ) );
		}
	}

	/**
	 * GET for reading, POST for everything else.
	 */
	public function get_http_method(): string {
		return ActionEffect::Read === $this->effect ? 'GET' : 'POST';
	}

	/**
	 * Route in pressylo/v1, e.g. "/articles/publish-article".
	 *
	 * @return non-falsy-string
	 */
	public function get_route(): string {
		return '/' . strtr( $this->name, '._', '/-' );
	}

	/**
	 * Name of the ability, e.g. "pressylo/publish-article".
	 *
	 * @return lowercase-string&non-falsy-string
	 */
	public function get_ability_name(): string {
		return strtolower( 'pressylo/' . strtr( explode( '.', $this->name )[1] ?? $this->name, '_', '-' ) );
	}
}
