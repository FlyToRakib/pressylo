<?php
/**
 * What AI may do in the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Actions\InputValidator;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Four tools instead of hundreds. The assistant and the apps of people use the
 * same ones: look at everything the person may see, and prepare changes.
 */
final class ActionTools {

	/**
	 * Data about people that no service gets.
	 */
	private const PRIVATE_PERMISSIONS = array( 'view_subscribers', 'manage_readers', 'manage_people', 'manage_roles', 'view_news_tips', 'manage_advertisers', 'manage_own_orders', 'manage_ad_money', 'view_audit_log', 'export_data', 'manage_settings', 'manage_api', 'manage_ai', 'connect_ai_apps' );

	/**
	 * These show nobody's data, although others with the same permission do.
	 */
	private const HARMLESS_ACTIONS = array( 'advertising.create_campaign', 'advertising.get_ad_availability', 'advertising.get_rate_card' );

	private const PRIVATE_FIELDS = '/(^|_)(email|emails|phone|address|ip|secret|token)$/';
	private const MOST_FOUND     = 8;
	private const MOST_LETTERS   = 60_000;

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries     $registries All actions.
	 * @param ActionRunner            $actions    Runs them with the rights of the person.
	 * @param InputValidator          $validator  Checks prepared changes.
	 * @param Policy                  $policy     Who may do what.
	 * @param ChangeRequests          $changes    Keeps prepared changes.
	 * @param ChangeRequestRepository $requests   Finds them.
	 * @param ArticleRecords          $records    Rows of articles.
	 * @param ArticleMaterial         $material   Knows what may not leave the house.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly ActionRunner $actions,
		private readonly InputValidator $validator,
		private readonly Policy $policy,
		private readonly ChangeRequests $changes,
		private readonly ChangeRequestRepository $requests,
		private readonly ArticleRecords $records,
		private readonly ArticleMaterial $material,
	) {
	}

	/**
	 * The tools.
	 *
	 * @return list<AiTool>
	 */
	public static function get_all(): array {
		$text  = static fn( string $description ): array => array(
			'type'        => 'string',
			'description' => $description,
		);
		$input = $text( 'Its input as JSON, exactly as input_schema says. For example {"article_id": 12}.' );
		return array(
			new AiTool(
				'find_actions',
				'Finds actions of the newsroom by words, with the input that each one needs. Use it first, before read_data and prepare_change. Search with one or two English words, for example "articles", "assignments", "newsletter", "most read", "schedule".',
				InputFields::describe( array( 'words' => $text( 'What it is about.' ) ) )
			),
			new AiTool(
				'read_data',
				'Runs an action that only reads, and gives back its data.',
				InputFields::describe(
					array(
						'action' => $text( 'Name from find_actions.' ),
						'input'  => $input,
					)
				)
			),
			new AiTool(
				'prepare_change',
				'Prepares an action that changes something. Nothing happens until the person has confirmed it in the Newsroom. Tell the person that it waits.',
				InputFields::describe(
					array(
						'action' => $text( 'Name from find_actions.' ),
						'input'  => $input,
						'reason' => $text( 'One sentence for the person: what will happen and why.' ),
					)
				)
			),
			new AiTool(
				'check_change',
				'Tells whether a prepared change was confirmed.',
				InputFields::describe( array( 'change_id' => array( 'type' => 'integer' ) ) )
			),
		);
	}

	/**
	 * Uses a tool.
	 *
	 * @param string               $name            Its name.
	 * @param array<string, mixed> $input           What AI has sent.
	 * @param Actor                $actor           With whose rights.
	 * @param string               $origin          "assistant" or "app".
	 * @param string               $app_name        Name of the app.
	 * @param bool                 $may_save_drafts Whether the person lets it change own drafts at once.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not possible.
	 */
	public function use( string $name, array $input, Actor $actor, string $origin, string $app_name = '', bool $may_save_drafts = false ): array {
		return match ( $name ) {
			'find_actions'   => array( 'actions' => $this->find( self::read_text( $input, 'words' ), $actor ) ),
			'read_data'      => $this->read( self::read_text( $input, 'action' ), self::read_input( $input ), $actor ),
			'prepare_change' => $this->prepare( self::read_text( $input, 'action' ), self::read_input( $input ), self::read_text( $input, 'reason' ), $actor, $origin, $app_name, $may_save_drafts ),
			'check_change'   => $this->check( (int) ( $input['change_id'] ?? 0 ), $actor ),
			default          => throw ActionException::not_found(),
		};
	}

	/**
	 * Whether AI may see or prepare an action.
	 *
	 * @param Action $action The action.
	 * @param Actor  $actor  With whose rights.
	 */
	private function is_open( Action $action, Actor $actor ): bool {
		$definition = $action->get_definition();
		return ! $definition->is_public && ! $definition->is_interactive_only && ! $definition->needs_step_up && ! $definition->is_about_own_account
			&& ActionEffect::Destructive !== $definition->effect
			&& ! str_starts_with( $definition->name, 'ai.' )
			&& ( ! in_array( $definition->permission, self::PRIVATE_PERMISSIONS, true ) || in_array( $definition->name, self::HARMLESS_ACTIONS, true ) )
			&& ( ! $definition->needs_confirmation || Surface::Mcp !== $actor->surface || $this->policy->can( $actor, 'publish_through_ai_apps' ) )
			&& $this->actions->is_available( $action, $actor );
	}

	/**
	 * Finds actions by words.
	 *
	 * @param string $words Some words.
	 * @param Actor  $actor With whose rights.
	 * @return list<array<string, mixed>>
	 */
	private function find( string $words, Actor $actor ): array {
		// AI searches with English words, whatever language the website has.
		$is_switched = switch_to_locale( 'en_US' );
		try {
			return $this->find_in_english( $words, $actor );
		} finally {
			if ( $is_switched ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * The search itself.
	 *
	 * @param string $words Some words.
	 * @param Actor  $actor With whose rights.
	 * @return list<array<string, mixed>>
	 */
	private function find_in_english( string $words, Actor $actor ): array {
		$words  = array_filter( preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $words ) ) ?: array() ); // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- False only for a wrong pattern.
		$points = array();
		$found  = array();
		foreach ( $this->registries->actions->get_all() as $name => $action ) {
			if ( ! $this->is_open( $action, $actor ) ) {
				continue;
			}
			$definition = $action->describe_again();
			$title      = mb_strtolower( str_replace( array( '_', '.' ), ' ', "{$name} {$definition->label}" ) );
			$text       = mb_strtolower( $definition->description );
			$point      = 0;
			foreach ( $words as $word ) {
				// "articles" also finds "article".
				$stem   = mb_strlen( $word ) > 4 ? rtrim( $word, 's' ) : $word;
				$point += str_contains( $title, $stem ) ? 3 : ( str_contains( $text, $stem ) ? 1 : 0 );
			}
			if ( $point > 0 ) {
				$points[ $name ] = $point;
				$found[ $name ]  = $definition;
			}
		}
		arsort( $points );
		return array_map(
			static fn( string $name ): array => array(
				'name'         => $name,
				'title'        => $found[ $name ]->label,
				'description'  => $found[ $name ]->description,
				'kind'         => ActionEffect::Read === $found[ $name ]->effect ? 'read' : 'change',
				'input_schema' => $found[ $name ]->input_schema,
			),
			array_slice( array_keys( $points ), 0, self::MOST_FOUND )
		);
	}

	/**
	 * Reads something.
	 *
	 * @param string               $name  Name of the action.
	 * @param array<string, mixed> $input Its input.
	 * @param Actor                $actor With whose rights.
	 * @return array<string, mixed>
	 * @throws ActionException When it changes something.
	 */
	private function read( string $name, array $input, Actor $actor ): array {
		$definition = $this->find_open( $name, $actor );
		if ( ActionEffect::Read !== $definition->effect ) {
			throw new ActionException( 'not_a_reading_action', 'This action changes something. Use prepare_change.', 409 );
		}
		// An open action can find more for people with such a permission, as the search does.
		$reader = in_array( $name, self::HARMLESS_ACTIONS, true ) ? $actor : $actor->without( self::PRIVATE_PERMISSIONS );
		/** @var array<string, mixed> $data */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- For the analysis.
		$data = $this->hide( $this->actions->run( $name, $input, $reader ) );
		$text = (string) wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		return mb_strlen( $text ) > self::MOST_LETTERS ? array(
			'cut_data' => mb_substr( $text, 0, self::MOST_LETTERS ),
			'note'     => 'This was too long. Ask for less, for example with "limit" or a filter.',
		) : $data;
	}

	/**
	 * Prepares a change.
	 *
	 * @param string               $name            Name of the action.
	 * @param array<string, mixed> $input           Its input.
	 * @param string               $reason          Why.
	 * @param Actor                $actor           With whose rights.
	 * @param string               $origin          "assistant" or "app".
	 * @param string               $app_name        Name of the app.
	 * @param bool                 $may_save_drafts Whether own drafts are changed at once.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not possible.
	 */
	private function prepare( string $name, array $input, string $reason, Actor $actor, string $origin, string $app_name, bool $may_save_drafts ): array {
		$definition = $this->find_open( $name, $actor );
		if ( ActionEffect::Read === $definition->effect ) {
			throw new ActionException( 'a_reading_action', 'This action only reads. Use read_data.', 409 );
		}
		$checked = $this->validator->validate( $input, $definition->input_schema );
		if ( $may_save_drafts && $this->is_own_draft( $name, $checked, $actor ) ) {
			return array(
				'status' => 'done',
				'data'   => $this->hide( $this->actions->run( $name, $checked, $actor ) ),
			);
		}
		return array(
			'status'    => 'waiting',
			'change_id' => $this->changes->add( $definition, $checked, $reason, $actor, $origin, $app_name ),
			'note'      => 'Nothing has happened yet. The person must confirm it in the Newsroom within 24 hours.',
		);
	}

	/**
	 * Whether it only touches a draft that belongs to the person.
	 *
	 * @param string               $name  Name of the action.
	 * @param array<string, mixed> $input Its input.
	 * @param Actor                $actor The person.
	 */
	private function is_own_draft( string $name, array $input, Actor $actor ): bool {
		if ( 'articles.create_article' === $name ) {
			return true;
		}
		$post = 'articles.update_article' === $name ? get_post( $input['article_id'] ) : null;
		return $post instanceof WP_Post && 'draft' === $post->post_status && $actor->user_id === (int) $post->post_author;
	}

	/**
	 * Tells how a change stands.
	 *
	 * @param int   $id    Its number.
	 * @param Actor $actor The person.
	 * @return array<string, mixed>
	 * @throws ActionException When there is none.
	 */
	private function check( int $id, Actor $actor ): array {
		$row = $this->requests->find_own( $id, $actor->user_id ) ?? throw ActionException::not_found();
		return array_intersect_key( $this->changes->describe( $row ), array_flip( array( 'id', 'label', 'status', 'result' ) ) );
	}

	/**
	 * An action that AI may use.
	 *
	 * @param string $name  Its name.
	 * @param Actor  $actor With whose rights.
	 * @throws ActionException When there is none.
	 */
	private function find_open( string $name, Actor $actor ): ActionDefinition {
		$action = $this->registries->actions->find( $name );
		if ( ! $action || ! $this->is_open( $action, $actor ) ) {
			throw new ActionException( 'no_such_action', 'There is no such action for this person. Use find_actions.', 404 );
		}
		return $action->get_definition();
	}

	/**
	 * Leaves out contacts of people, and articles that may not leave the house.
	 *
	 * @param array<int|string, mixed> $data What was read.
	 * @return array<int|string, mixed>
	 */
	private function hide( array $data ): array {
		if ( isset( $data['id'], $data['headline'], $data['stage'] ) ) {
			$post = get_post( (int) $data['id'] );
			try {
				if ( $post instanceof WP_Post ) {
					$this->material->check( $this->records->get( $post ) );
				}
			} catch ( ActionException $error ) {
				return array(
					'id'   => $data['id'],
					'note' => $error->getMessage(),
				);
			}
		}
		$result = array();
		foreach ( $data as $name => $value ) {
			if ( is_string( $name ) && 1 === preg_match( self::PRIVATE_FIELDS, $name ) ) {
				continue;
			}
			$value           = is_object( $value ) ? (array) $value : $value;
			$result[ $name ] = is_array( $value ) ? $this->hide( $value ) : $value;
		}
		return $result;
	}

	/**
	 * A text of the input.
	 *
	 * @param array<string, mixed> $input What was sent.
	 * @param string               $name  Its name.
	 */
	private static function read_text( array $input, string $name ): string {
		return is_string( $input[ $name ] ?? null ) ? $input[ $name ] : '';
	}

	/**
	 * Input of an action. Some apps send it as an object.
	 *
	 * @param array<string, mixed> $input What was sent.
	 * @return array<string, mixed>
	 * @throws ActionException When it is no JSON.
	 */
	private static function read_input( array $input ): array {
		$value = $input['input'] ?? array();
		if ( is_string( $value ) ) {
			$value = '' === trim( $value ) ? array() : json_decode( $value, true );
		}
		return is_array( $value ) ? $value : throw new ActionException( 'invalid_json', 'The input is not valid JSON.', 400 );
	}
}
