<?php
/**
 * Runs automations in the background.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use DateTimeImmutable;
use Pressylo\Extension\AutomationStep;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleVisibility;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Errors\ErrorReporter;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Jobs\WeekPlan;
use Pressylo\Platform\Limits\RateLimiter;
use Throwable;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing is done twice, and what an automation does starts no other one.
 */
final class AutomationRunner {

	private const PUBLIC_AN_HOUR = 30;
	private const STUCK_SECONDS  = 15 * MINUTE_IN_SECONDS;

	/**
	 * Whether a step is running now.
	 *
	 * @var bool
	 */
	private static bool $is_running = false;

	/**
	 * What is needed.
	 *
	 * @param Automations             $automations Their rules.
	 * @param AutomationRepository    $table       All automations.
	 * @param AutomationRunRepository $runs        What was done.
	 * @param AutomationConditions    $conditions  When they hold.
	 * @param ExtensionRegistries     $registries  Events and steps.
	 * @param ActionRunner            $actions     Does things with the rights of a person.
	 * @param ArticleRecords          $records     Fields of articles.
	 * @param Articles                $articles    Who may know an article.
	 * @param Policy                  $policy      Who may do what.
	 * @param RateLimiter             $limiter     Counts public messages.
	 * @param JobRunner               $jobs        The background.
	 * @param ErrorReporter           $errors      Writes errors down.
	 */
	public function __construct(
		private readonly Automations $automations,
		private readonly AutomationRepository $table,
		private readonly AutomationRunRepository $runs,
		private readonly AutomationConditions $conditions,
		private readonly ExtensionRegistries $registries,
		private readonly ActionRunner $actions,
		private readonly ArticleRecords $records,
		private readonly Articles $articles,
		private readonly Policy $policy,
		private readonly RateLimiter $limiter,
		private readonly JobRunner $jobs,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Something happened.
	 *
	 * @param string               $event   Its name.
	 * @param array<string, mixed> $payload What happened.
	 */
	public function on_event( string $event, array $payload ): void {
		$known = $this->registries->public_events->get_all()[ $event ] ?? null;
		if ( self::$is_running || ! $known ) {
			return;
		}
		$article_id = (int) ( $payload['article_id'] ?? 0 );
		$event_key  = $known->is_once ? "{$event}:{$article_id}" : $event . ':' . wp_generate_uuid4();
		$is_new     = false;
		foreach ( $this->table->find_active( $event ) as $automation ) {
			if ( $this->conditions->are_met( $automation['conditions'], $article_id ) ) {
				$is_new = $this->runs->add( $automation['id'], $event_key, $event, $article_id ) || $is_new;
			}
		}
		if ( $is_new ) {
			$this->jobs->add_once( RunAutomationsJob::KEY );
		}
	}

	/**
	 * Every minute: begins what is due.
	 */
	public function run_minute(): void {
		$this->runs->end_stuck( gmdate( 'Y-m-d H:i:s', time() - self::STUCK_SECONDS ) );
		foreach ( $this->table->find_due() as $automation ) {
			$next = WeekPlan::find_next( $automation['schedule'], new DateTimeImmutable( 'now', wp_timezone() ) );
			if ( $this->table->move_time( $automation['id'], $automation['next_run_at'], $next ) ) {
				$this->runs->add( $automation['id'], "time:{$automation['next_run_at']}", '', 0 );
			}
		}
		if ( $this->runs->has_waiting() ) {
			$this->jobs->add_once( RunAutomationsJob::KEY );
		}
	}

	/**
	 * Works off what waits.
	 *
	 * @param callable(): bool $must_pause Whether the time is over.
	 * @return bool Whether nothing is left.
	 */
	public function run_waiting( callable $must_pause ): bool {
		while ( ! $must_pause() ) {
			$run = $this->runs->take_next();
			if ( ! $run ) {
				return true;
			}
			$this->run( $run );
		}
		return false;
	}

	/**
	 * Runs one automation for one event.
	 *
	 * @param array<string, mixed> $run The run, taken by this process.
	 */
	private function run( array $run ): void {
		$automation = $this->table->find( $run['automation_id'], AccessScope::everything() );
		$results    = $run['results'];
		if ( ! $automation ) {
			return;
		}
		$actor = Actor::for_user( $automation['user_id'], Surface::Automation, $automation['id'] );
		if ( ! $actor->user_id || ! $this->policy->can( $actor, 'manage_automations' ) ) {
			$this->automations->pause( $automation, __( 'The person who made it has no right to it any more. Save it again with another account.', 'pressylo' ) );
			$this->finish( $run, 'skipped', $results );
			return;
		}
		foreach ( $automation['steps'] as $place => $step ) {
			if ( 'done' === ( $results[ $place ]['status'] ?? '' ) ) {
				continue;
			}
			$results[ $place ] = array( 'step' => $step['step'] ) + $this->run_step( $automation, $step, $run, $actor );
		}
		$states = array_column( $results, 'status' );
		$this->finish( $run, in_array( 'failed', $states, true ) ? 'failed' : ( in_array( 'done', $states, true ) ? 'done' : 'skipped' ), array_values( $results ) );
	}

	/**
	 * Saves how it ended.
	 *
	 * @param array<string, mixed>       $run     The run.
	 * @param string                     $status  How it ended.
	 * @param list<array<string, mixed>> $results Of each step.
	 */
	private function finish( array $run, string $status, array $results ): void {
		$this->runs->update(
			$run['id'],
			array(
				'status'  => $status,
				'results' => $results,
			),
			$run['lock_version']
		);
	}

	/**
	 * Runs one step.
	 *
	 * @param array<string, mixed> $automation The automation.
	 * @param array<string, mixed> $wanted     The step and its settings.
	 * @param array<string, mixed> $run        The run.
	 * @param Actor                $actor      Who has made it.
	 * @return array{status: string, message: string}
	 * @throws StepSkipped It is caught here, too.
	 */
	private function run_step( array $automation, array $wanted, array $run, Actor $actor ): array {
		$step = $this->registries->automation_steps->get_all()[ $wanted['step'] ] ?? null;
		try {
			if ( ! $step ) {
				throw new StepSkipped( esc_html__( 'The module for it is off.', 'pressylo' ) );
			}
			$this->check_step( $step, $automation, $run, $actor );
			self::$is_running = true;
			$message          = $step->run( new StepContext( $run['event'], $run['article_id'], $actor, $this->actions, "{$run['id']}" ), $this->fill( $wanted, $run['article_id'] ) );
			return array(
				'status'  => 'done',
				'message' => $message,
			);
		} catch ( StepSkipped $reason ) {
			return array(
				'status'  => 'skipped',
				'message' => wp_specialchars_decode( $reason->getMessage(), ENT_QUOTES ),
			);
		} catch ( ActionException $error ) {
			return array(
				'status'  => 'failed',
				'message' => wp_specialchars_decode( implode( ' ', $error->details['field_errors'] ?? array( $error->getMessage() ) ), ENT_QUOTES ),
			);
		} catch ( Throwable $error ) {
			$this->errors->report( $error, "automation step {$wanted['step']}" );
			return array(
				'status'  => 'failed',
				'message' => __( 'Something went wrong. The error was written down.', 'pressylo' ),
			);
		} finally {
			self::$is_running = false;
		}
	}

	/**
	 * Whether a step may run now.
	 *
	 * @param AutomationStep       $step       The step.
	 * @param array<string, mixed> $automation The automation.
	 * @param array<string, mixed> $run        The run.
	 * @param Actor                $actor      Who has made it.
	 * @throws StepSkipped When it may not.
	 */
	private function check_step( AutomationStep $step, array $automation, array $run, Actor $actor ): void {
		if ( ! $this->policy->can( $actor, $step->get_permission() ) ) {
			throw new StepSkipped( esc_html__( 'The person who made the automation may not do this.', 'pressylo' ) );
		}
		if ( $run['article_id'] && ! $this->articles->may_know( $run['article_id'], $actor ) ) {
			throw new StepSkipped( esc_html__( 'The person who made the automation may not see this article.', 'pressylo' ) );
		}
		if ( ! $step->is_public() ) {
			return;
		}
		if ( $run['article_id'] ) {
			$post = get_post( $run['article_id'] );
			if ( ! $post instanceof WP_Post || ! ArticleVisibility::is_public( $post, $this->records->get( $post ) ) ) {
				throw new StepSkipped( esc_html__( 'The article is not public.', 'pressylo' ) );
			}
			if ( (int) get_post_time( 'U', true, $post ) < time() - DAY_IN_SECONDS ) {
				throw new StepSkipped( esc_html__( 'The article is older than a day.', 'pressylo' ) );
			}
		}
		if ( $this->limiter->count( "automation:{$automation['id']}", self::PUBLIC_AN_HOUR, HOUR_IN_SECONDS ) ) {
			/* translators: %d: a number. */
			$reason = sprintf( __( 'It wanted to send more than %d public messages in an hour.', 'pressylo' ), self::PUBLIC_AN_HOUR );
			$this->automations->pause( $automation, $reason );
			throw new StepSkipped( esc_html( $reason ) );
		}
	}

	/**
	 * Settings with the words of the article.
	 *
	 * @param array<string, mixed> $step       The step and its settings.
	 * @param int                  $article_id The article, or 0.
	 * @return array<string, string>
	 */
	private function fill( array $step, int $article_id ): array {
		$post   = $article_id ? get_post( $article_id ) : null;
		$places = array(
			'{headline}' => $post instanceof WP_Post ? wp_specialchars_decode( $post->post_title, ENT_QUOTES ) : '',
			'{url}'      => $post instanceof WP_Post ? (string) get_permalink( $post ) : '',
			'{date}'     => wp_date( (string) get_option( 'date_format' ) ),
		);
		return array_map( static fn( string $value ): string => strtr( $value, $places ), array_column( $step['settings'], 'value', 'name' ) );
	}

	/**
	 * What would happen, without doing it.
	 *
	 * @param array<string, mixed> $automation The automation.
	 * @param int                  $article_id An article to try it with, or 0.
	 * @return array{is_met: bool, steps: list<array{label: string, settings: list<array{label: string, value: string}>, problem: string}>}
	 */
	public function test( array $automation, int $article_id ): array {
		$actor = Actor::for_user( $automation['user_id'], Surface::Automation, $automation['id'] );
		$steps = array();
		foreach ( $automation['steps'] as $wanted ) {
			$step = $this->registries->automation_steps->get_all()[ $wanted['step'] ] ?? null;
			$list = array();
			foreach ( $step ? $this->fill( $wanted, $article_id ) : array() as $name => $value ) {
				$field  = $step?->get_fields()[ $name ] ?? null;
				$list[] = array(
					'label' => $field['label'] ?? $name,
					'value' => array_column( $field['choices'] ?? array(), 'label', 'value' )[ $value ] ?? $value,
				);
			}
			$problem = '';
			if ( ! $step ) {
				$problem = __( 'The module for it is off.', 'pressylo' );
			} elseif ( ! $this->policy->can( $actor, $step->get_permission() ) ) {
				$problem = __( 'The person who made the automation may not do this.', 'pressylo' );
			}
			$steps[] = array(
				'label'    => $step ? $step->get_label() : $wanted['step'],
				'settings' => $list,
				'problem'  => $problem,
			);
		}
		return array(
			'is_met' => $this->conditions->are_met( $automation['conditions'], $article_id ),
			'steps'  => $steps,
		);
	}

	/**
	 * Does the failed steps of a run again.
	 *
	 * @param array<string, mixed> $run The run.
	 * @throws ActionException When nothing has failed.
	 */
	public function retry( array $run ): void {
		if ( 'failed' !== $run['status'] ) {
			throw ActionException::invalid_input( array( 'run_id' => esc_html__( 'Nothing has failed here.', 'pressylo' ) ) );
		}
		$this->finish( $run, 'waiting', $run['results'] );
		$this->jobs->add_once( RunAutomationsJob::KEY );
	}
}
