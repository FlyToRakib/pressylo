<?php
/**
 * Tells that an article waits too long.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\ArticleNotification;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Modules\Taxonomy\DeskRepository;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The people who can approve it, and the head of the desk.
 */
final class ApprovalLate extends ArticleNotification {

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords $records    Rows of articles.
	 * @param ArticleAccess  $access     Who may do what.
	 * @param Recipients     $recipients Finds people by their rights.
	 * @param DeskRepository $desks      Heads of the desks.
	 */
	public function __construct( ArticleRecords $records, ArticleAccess $access, Recipients $recipients, private readonly DeskRepository $desks ) {
		parent::__construct( $records, $access, $recipients );
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.approval_late';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'An approval waits too long', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'approval_waited_too_long';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id", "stage" and "waits_since".
	 */
	public function describe( array $payload ): ?NewNotification {
		return $this->create( $payload['article_id'], "late:{$payload['article_id']}:{$payload['stage']}:{$payload['waits_since']}", array( 'stage' => $payload['stage'] ) );
	}

	/**
	 * Everybody who may send it on, and the head of the desk.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$people = $this->find_people( $payload['article_id'], WorkflowStage::get_permission_for( ArticleStage::from( $payload['stage'] ) ) );
		return array( ...$people, ...$this->desks->find_leads( $this->find_row( $payload['article_id'] )['desk_id'] ?? 0 ) );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			'title' => __( 'An article waits too long', 'pressylo' ),
			'text'  => __( '"{headline}" still waits at: {stage}.', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'push', 'email' );
	}

	/**
	 * The name of the stage instead of its key.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array<string, mixed>
	 */
	public function get_values( array $content ): array {
		return array( 'stage' => ArticleStage::tryFrom( $content['stage'] ?? '' )?->get_label() ?? '' ) + $content;
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return parent::get_placeholders() + array( 'stage' => __( 'Stage of the article', 'pressylo' ) );
	}
}
