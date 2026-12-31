<?php
/**
 * Every Monday: how the last week was.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For people who see the numbers of the whole newspaper.
 */
final class WeeklyReport extends NotificationType {

	private const LAST_WEEK = 'pressylo_weekly_report';

	/**
	 * What is needed.
	 *
	 * @param AudienceReports   $reports    Numbers of readers.
	 * @param ProductionReports $production Numbers of the newsroom.
	 * @param Recipients        $recipients Finds people by their rights.
	 */
	public function __construct(
		private readonly AudienceReports $reports,
		private readonly ProductionReports $production,
		private readonly Recipients $recipients,
	) {
	}

	/**
	 * Sends the event once a week. Runs every day.
	 */
	public static function start(): void {
		$week = (string) wp_date( 'o-W' );
		$last = get_option( self::LAST_WEEK, '' );
		if ( $last === $week ) {
			return;
		}
		update_option( self::LAST_WEEK, $week, false );
		if ( '' !== $last ) {
			$monday = strtotime( (string) wp_date( 'Y-m-d', time() - ( (int) wp_date( 'N' ) - 1 ) * DAY_IN_SECONDS ) . ' UTC' );
			Events::send(
				'week_ended',
				array(
					'from'  => gmdate( 'Y-m-d', $monday - WEEK_IN_SECONDS ),
					'until' => gmdate( 'Y-m-d', $monday - DAY_IN_SECONDS ),
				),
				Actor::for_system()
			);
		}
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'weekly_report';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Weekly report', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'week_ended';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "from" and "until".
	 */
	public function describe( array $payload ): NewNotification {
		$readers = $this->reports->make_overview( $payload['from'], $payload['until'], AccessScope::everything(), false );
		$work    = $this->production->make( $payload['from'], $payload['until'], AccessScope::everything(), false );
		return new NewNotification(
			"weekly_report:{$payload['from']}",
			"analytics?from={$payload['from']}&until={$payload['until']}",
			array(
				'articles'  => number_format_i18n( $work['articles'] ),
				'views'     => $readers['is_counting'] ? number_format_i18n( $readers['total']['views'] ) : '–',
				'before'    => $readers['is_counting'] ? number_format_i18n( $readers['before']['views'] ) : '–',
				'most_read' => $readers['articles'][0]['label'] ?? '–',
			)
		);
	}

	/**
	 * Who sees everything.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The same people every week.
		return $this->recipients->find_with_permission( 'view_analytics', array() );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Your newspaper last week', 'pressylo' ),
			'text'  => __( 'Published articles: {articles}. Views: {views} (week before: {before}). Most read: {most_read}', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'articles'  => __( 'Number of published articles', 'pressylo' ),
			'views'     => __( 'Views of the week', 'pressylo' ),
			'before'    => __( 'Views of the week before', 'pressylo' ),
			'most_read' => __( 'Headline of the most read article', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'email' );
	}

	/**
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'view_analytics';
	}
}
