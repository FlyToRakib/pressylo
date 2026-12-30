<?php
/**
 * The only way to ask an AI service.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Closure;
use Pressylo\Extension\AiProvider;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It looks at the decisions of the owner and at the limits first, checks the
 * form of the answer, and counts what it has cost.
 */
final class AiCalls {

	private const TRIES = 2;

	/**
	 * What is needed.
	 *
	 * @param AiAccount         $account   The service.
	 * @param AiSettings        $settings  Decisions of the owner.
	 * @param AiUsageRepository $usage     What was used.
	 * @param InputValidator    $validator Checks answers.
	 */
	public function __construct(
		private readonly AiAccount $account,
		private readonly AiSettings $settings,
		private readonly AiUsageRepository $usage,
		private readonly InputValidator $validator,
	) {
	}

	/**
	 * Asks.
	 *
	 * @param AiTask    $task         What for.
	 * @param AiRequest $request      The question.
	 * @param int       $user_id      For whom. 0 for the system.
	 * @param bool      $is_automatic Whether no person has asked for it.
	 * @throws ActionException When it is not allowed or there is no useful answer.
	 */
	public function ask( AiTask $task, AiRequest $request, int $user_id, bool $is_automatic = false ): AiAnswer {
		list( $provider, $keys ) = $this->prepare( $task, $user_id, $is_automatic );
		$model                   = $provider->get_model( $this->settings->is_strong( $task ), $keys );
		for ( $try = 1; ; $try++ ) {
			$answer = $this->count( $task, $user_id, $provider, $keys, static fn(): AiAnswer => $provider->ask( $request, $model, $keys ) );
			$data   = $request->schema && '' === $answer->problem && ! $answer->calls ? $this->check( $answer->data ?? array(), $request->schema ) : null;
			if ( '' === $answer->problem && ( ! $request->schema || $answer->calls || null !== $data ) ) {
				return new AiAnswer( $answer->model, $answer->text, $answer->input_tokens, $answer->output_tokens, '', $data, $answer->calls, $answer->raw, $answer->search_count );
			}
			if ( AiAnswer::REFUSED === $answer->problem ) {
				throw new ActionException( 'ai_refused', esc_html__( 'The AI service does not want to work on this text. Please do it by hand.', 'pressylo' ), 409 );
			}
			if ( AiAnswer::CUT === $answer->problem || $try >= self::TRIES ) {
				throw new ActionException( 'ai_unusable', AiAnswer::CUT === $answer->problem ? esc_html__( 'The answer became too long. Please try it with a shorter text.', 'pressylo' ) : esc_html__( 'The answer of the AI service was of no use. Please try again.', 'pressylo' ), 409 );
			}
		}
	}

	/**
	 * Has a recording written down.
	 *
	 * @param array{name: string, mime_type: string, data: string, seconds: int} $file    The recording.
	 * @param int                                                                $user_id For whom.
	 * @throws ActionException When it is not possible.
	 */
	public function transcribe( array $file, int $user_id ): string {
		list( $provider, $keys ) = $this->prepare( AiTask::Media, $user_id, false );
		if ( ! $provider->can_transcribe() ) {
			throw new ActionException( 'ai_not_possible', esc_html__( 'Your AI service cannot write down speech. OpenAI and Google can.', 'pressylo' ), 409 );
		}
		$answer = $this->count( AiTask::Media, $user_id, $provider, $keys, static fn(): AiAnswer => $provider->transcribe( $file, $provider->get_model( true, $keys ), $keys ) );
		if ( '' === $answer->text ) {
			throw new ActionException( 'ai_unusable', esc_html__( 'No words were found in this recording.', 'pressylo' ), 409 );
		}
		return $answer->text;
	}

	/**
	 * Whether a task may be done now. For buttons and for work without a person.
	 *
	 * @param AiTask $task         The task.
	 * @param bool   $is_automatic Whether no person has asked for it.
	 */
	public function is_on( AiTask $task, bool $is_automatic = false ): bool {
		$level = $this->settings->get_level( $task );
		return ( $is_automatic ? AiLevel::Automatic === $level : AiLevel::Off !== $level ) && $this->account->is_connected();
	}

	/**
	 * What a text of this length costs about.
	 *
	 * @param AiTask $task       The task.
	 * @param int    $input_size Letters that are sent.
	 * @param int    $output_size Letters of the answer.
	 * @return int|null In millionths of a US dollar. Null when nobody knows.
	 */
	public function estimate( AiTask $task, int $input_size, int $output_size ): ?int {
		$account = $this->account->get();
		if ( ! $account ) {
			return null;
		}
		list( $provider, $keys ) = $account;
		$price                   = $provider->find_price( $provider->get_model( $this->settings->is_strong( $task ), $keys ), $keys );
		// Three letters for a token is a careful guess for all scripts. Thinking counts as part of the answer.
		return $price ? (int) ceil( $input_size / 3 * $price[0] + $output_size / 3 * 2 * $price[1] ) : null;
	}

	/**
	 * Everything that is looked at before a question.
	 *
	 * @param AiTask $task         What for.
	 * @param int    $user_id      For whom.
	 * @param bool   $is_automatic Whether no person has asked for it.
	 * @return array{AiProvider, array<string, string>}
	 * @throws ActionException When it is not allowed.
	 */
	private function prepare( AiTask $task, int $user_id, bool $is_automatic ): array {
		$account = $this->account->get() ?? throw new ActionException( 'ai_not_connected', esc_html__( 'No AI service is connected yet. Settings, AI.', 'pressylo' ), 409 );
		if ( ! $this->is_on( $task, $is_automatic ) ) {
			throw new ActionException( 'ai_off', esc_html__( 'The owner has switched this off.', 'pressylo' ), 409 );
		}
		foreach ( array( array( 'monthly_limit', 0 ), array( 'person_limit', $user_id ) ) as list( $name, $person ) ) {
			$limit = (float) $this->settings->read( $name );
			if ( $limit > 0 && ( 'monthly_limit' === $name || $person > 0 ) && $this->usage->get_spent( $person ) >= $limit * 1_000_000 ) {
				throw new ActionException( 'ai_limit', 'monthly_limit' === $name ? esc_html__( 'The money for AI is used up for this month. Everything else works as usual.', 'pressylo' ) : esc_html__( 'You have used up your share of AI for this month.', 'pressylo' ), 409 );
			}
		}
		return $account;
	}

	/**
	 * Asks and counts.
	 *
	 * @param AiTask                $task     What for.
	 * @param int                   $user_id  For whom.
	 * @param AiProvider            $provider The service.
	 * @param array<string, string> $keys     Its keys.
	 * @param Closure(): AiAnswer   $work     Asks.
	 * @throws ActionException When there is no answer.
	 */
	private function count( AiTask $task, int $user_id, AiProvider $provider, array $keys, Closure $work ): AiAnswer {
		try {
			$answer = $work();
		} catch ( AiFailure $error ) {
			if ( $error->is_key_wrong ) {
				$this->account->mark( false );
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped where it was made.
			throw new ActionException( $error->is_temporary ? 'ai_busy' : 'ai_failed', $error->getMessage(), 409 );
		}
		$this->account->mark( true );
		$this->usage->add( $user_id, $task, $provider->get_key(), $answer, $provider->get_cost( $answer, $keys ) );
		return $answer;
	}

	/**
	 * Whether an answer has the right form.
	 *
	 * @param array<string, mixed> $data   The answer.
	 * @param array<string, mixed> $schema The form.
	 * @return array<string, mixed>|null
	 */
	private function check( array $data, array $schema ): ?array {
		try {
			$schema = AiProvider::simplify_schema( $schema );
			// Some services add fields that nobody has asked for.
			return $this->validator->validate( array_intersect_key( $data, $schema['properties'] ), $schema );
		} catch ( ActionException ) {
			return null;
		}
	}
}
