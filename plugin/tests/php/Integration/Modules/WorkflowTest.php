<?php
/**
 * Tests of stages, approvals and the Inbox.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Workflow\WorkflowClock;
use Pressylo\Platform\Data\Database;
use WP_User;

/**
 * A reporter writes, an editor decides.
 */
final class WorkflowTest extends NewsroomTestCase {

	private function choose( string $workflow, array $more = array() ): void {
		$before = wp_get_current_user();
		$this->sign_in_again();
		$this->run_action(
			'workflow.update_workflow',
			$more + array(
				'workflow' => $workflow,
				'is_start' => true,
			)
		);
		$this->open_session( $before );
	}

	/**
	 * An administrator, without emptying the tables.
	 */
	private function sign_in_again(): void {
		$admin = get_userdata( 1 );
		self::assertInstanceOf( WP_User::class, $admin );
		$this->open_session( $admin );
	}

	public function test_without_a_workflow_an_editor_publishes_at_once(): void {
		$this->open_session( $this->reporter );
		$id       = $this->write()['id'];
		$progress = $this->run_action( 'workflow.get_article_progress', array( 'article_id' => $id ) );
		self::assertSame( array( array(), 'ready', true ), array( $progress['stages'], $progress['next_stage'], $progress['may_send'] ) );
		$this->act( 'workflow.send_to_stage', $id );
		self::assertSame( array( 'pending', 'ready' ), array( get_post_status( $id ), $this->read( $id )['stage'] ) );

		$this->open_session( $this->editor );
		self::assertSame( array( 'workflow.approval_needed' ), self::list_messages( $this->editor ) );
		self::assertSame( array( 'workflow.approvals' => array( $id ) ), $this->read_inbox() );
		$this->act( 'articles.publish_article', $id );
		self::assertSame( array(), $this->read_inbox() );
		self::assertSame( array(), self::list_messages( $this->editor ) );
		self::assertSame( array( 'workflow.article_published' ), self::list_messages( $this->reporter ) );
		self::assertSame( array( 'ready', 'published' ), array_column( self::read_rows( 'stage_changes' ), 'to_stage' ) );
	}

	public function test_an_article_goes_back_with_a_reason(): void {
		$this->open_session( $this->reporter );
		$this->choose( 'simple' );
		$id       = $this->write()['id'];
		$progress = $this->act( 'workflow.send_to_stage', $id );
		self::assertSame( array( 'section_edit', false ), array( $progress['stage'], $progress['may_send'] ) );
		self::assertSame( array( 'writing' ), $progress['return_stages'], 'The writer can take it back.' );
		self::assertSame( 'permission_denied', $this->run_refused( 'workflow.send_to_stage', $this->refer( $id ) )->error_code );

		$this->open_session( $this->editor );
		self::assertSame( 'invalid_input', $this->run_refused( 'workflow.return_article', $this->refer( $id ) )->error_code );
		$this->act( 'workflow.return_article', $id, array( 'reason' => 'Who says so?' ) );
		self::assertSame( array( 'draft', 'returned' ), array( get_post_status( $id ), $this->read( $id )['stage'] ) );

		$this->open_session( $this->reporter );
		self::assertSame( array( 'workflow.article_decided' ), self::list_messages( $this->reporter ) );
		self::assertSame( array( 'workflow.returned' => array( $id ) ), $this->read_inbox() );
		$progress = $this->act( 'workflow.send_to_stage', $id );
		self::assertSame( 'Who says so?', $progress['changes'][1]['reason'] );
		self::assertSame( array(), self::list_messages( $this->reporter ) );
	}

	public function test_the_strict_way_needs_everybody_and_the_checklist(): void {
		$this->open_session( $this->editor );
		$this->choose( 'strict' );
		$id    = $this->write()['id'];
		$error = $this->run_refused( 'articles.publish_article', $this->refer( $id ) );
		self::assertSame( 'not_approved', $error->error_code );
		self::assertStringContainsString( 'not the writer', $error->getMessage() );
		// No other door is open.
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'publish',
			)
		);
		self::assertSame( 'pending', get_post_status( $id ) );

		$this->open_session( $this->reporter );
		$id = $this->write()['id'];
		$this->act( 'workflow.send_to_stage', $id );
		$this->open_session( $this->editor );
		self::assertSame( 'fact_check', $this->act( 'workflow.send_to_stage', $id, array( 'to_stage' => 'fact_check' ) )['stage'], 'Two approvals at once.' );
		self::assertStringContainsString( 'Two sources', $this->run_refused( 'workflow.send_to_stage', $this->refer( $id ) )->getMessage() );
		foreach ( array( 'two_sources', 'names_checked' ) as $key ) {
			$this->run_action(
				'workflow.check_checklist_item',
				array(
					'article_id' => $id,
					'item_key'   => $key,
					'is_checked' => true,
				)
			);
		}
		self::assertSame( 'legal_review', $this->act( 'workflow.send_to_stage', $id )['stage'] );
		// Without a picture nothing is missing at the picture.
		$this->act( 'articles.publish_article', $id );
		self::assertSame( 'publish', get_post_status( $id ) );
	}

	public function test_a_change_after_an_approval_needs_it_again(): void {
		$this->open_session( $this->reporter );
		$this->choose( 'standard' );
		$id = $this->write()['id'];
		$this->act( 'workflow.send_to_stage', $id );
		$this->act( 'articles.update_article', $id, array( 'headline' => 'Better words' ) );
		self::assertSame( 'section_edit', $this->read( $id )['stage'], 'Nobody has approved it yet.' );
		$this->open_session( $this->editor );
		$this->act( 'workflow.send_to_stage', $id, array( 'to_stage' => 'ready' ) );
		$this->act( 'articles.update_article', $id, array( 'headline' => 'Words of an editor' ) );
		self::assertSame( 'ready', $this->read( $id )['stage'], 'An editor may improve it.' );

		$this->open_session( $this->reporter );
		$this->act( 'articles.update_article', $id, array( 'kicker' => 'City' ) );
		self::assertSame( 'ready', $this->read( $id )['stage'], 'Other words are the same.' );
		$this->act( 'articles.update_article', $id, array( 'content' => '<!-- wp:paragraph --><p>Something else.</p><!-- /wp:paragraph -->' ) );
		self::assertSame( array( 'section_edit', 'pending' ), array( $this->read( $id )['stage'], get_post_status( $id ) ) );
		self::assertContains( 'workflow.approval_needed', self::list_messages( $this->editor ) );

		// The same through wp-admin.
		$this->open_session( $this->editor );
		$this->act( 'workflow.send_to_stage', $id, array( 'to_stage' => 'ready' ) );
		$this->open_session( $this->reporter );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => 'Something else again.',
			)
		);
		self::assertSame( 'section_edit', $this->read( $id )['stage'] );
	}

	public function test_no_way_leads_around_the_approvals_of_a_section(): void {
		$this->open_session( $this->reporter );
		$this->choose( 'free' );
		$this->choose(
			'strict',
			array(
				'is_start'    => false,
				'section_ids' => array( $this->section_id ),
			)
		);
		$free = (int) wp_insert_term( 'Free ' . bin2hex( random_bytes( 3 ) ), 'category' )['term_id'];
		$id   = $this->write()['id'];
		$this->act(
			'articles.update_article',
			$id,
			array(
				'main_section_id' => $free,
				'section_ids'     => array( $free ),
			)
		);
		$this->act( 'workflow.send_to_stage', $id );
		self::assertSame( 'ready', $this->read( $id )['stage'] );
		$this->act( 'articles.update_article', $id, array( 'main_section_id' => $this->section_id ) );
		self::assertSame( array( 'writing', 'draft' ), array( $this->read( $id )['stage'], get_post_status( $id ) ) );
	}

	public function test_another_name_above_it_does_not_help(): void {
		$this->open_session( $this->editor );
		$this->choose( 'strict' );
		$id     = $this->write()['id'];
		$author = $this->run_action( 'authors.list_author_profiles', array( 'filter' => array( 'user_id' => $this->reporter->ID ) ) )['items'][0]['id'] ?? 0;
		if ( ! $author ) {
			$author = $this->run_action(
				'authors.create_author_profile',
				array(
					'display_name' => 'Rana Das',
					'user_id'      => $this->reporter->ID,
				)
			)['id'];
		}
		$this->act(
			'articles.update_article',
			$id,
			array(
				'bylines' => array(
					array(
						'author_profile_id' => $author,
						'credit_role'       => 'reporter',
					),
				),
			)
		);
		self::assertSame( $this->reporter->ID, (int) get_post( $id )?->post_author );
		self::assertStringContainsString( 'not the writer', $this->run_refused( 'articles.publish_article', $this->refer( $id ) )->getMessage() );
	}

	public function test_breaking_news_does_not_wait(): void {
		$this->open_session( $this->editor );
		$this->choose( 'strict' );
		$id      = $this->write( array( 'is_breaking' => true ) )['id'];
		$article = $this->act( 'articles.publish_article', $id );
		self::assertSame( array( 'publish', true ), array( $article['status'], $article['needs_review'] ) );
		self::assertSame( array( 'workflow.reviews' => array( $id ) ), $this->read_inbox() );
	}

	public function test_a_section_has_its_own_way(): void {
		$this->open_session( $this->reporter );
		$this->choose( 'free' );
		$this->choose(
			'standard',
			array(
				'is_start'    => false,
				'section_ids' => array( $this->section_id ),
			)
		);
		$below   = (int) wp_insert_term( 'Streets', 'category', array( 'parent' => $this->section_id ) )['term_id'];
		$inside  = $this->run_action( 'workflow.get_article_progress', array( 'article_id' => $this->write( array( 'main_section_id' => $below ) )['id'] ) );
		$outside = $this->run_action( 'workflow.get_article_progress', array( 'article_id' => $this->write( array( 'main_section_id' => (int) get_option( 'default_category' ) ) )['id'] ) );
		self::assertSame( array( 'section_edit', 'copy_edit', 'ready' ), $inside['stages'] );
		self::assertSame( array(), $outside['stages'] );
	}

	public function test_something_is_asked_only_of_some_kinds_of_stories(): void {
		$this->sign_in_again();
		$this->run_action(
			'workflow.update_workflow',
			array(
				'workflow' => 'simple',
				'is_start' => true,
				'stages'   => array(
					array(
						'key'                => 'ready',
						'checklist'          => array(
							array(
								'key'           => 'own_law',
								'label'         => 'A lawyer has read it',
								'is_required'   => true,
								'story_formats' => array( 'opinion' ),
							),
						),
						'time_limit_hours'   => 0,
						'needs_other_person' => false,
					),
				),
			)
		);
		$list = fn( string $format ): array => array_column( $this->run_action( 'workflow.get_article_progress', array( 'article_id' => $this->write( array( 'story_format' => $format ) )['id'] ) )['checklist'], 'key' );
		self::assertSame( array( 'own_law' ), $list( 'opinion' ) );
		self::assertSame( array(), $list( 'standard' ) );
	}

	public function test_nothing_is_asked_about_a_missing_picture(): void {
		$this->open_session( $this->editor );
		$this->choose( 'simple' );
		$article = $this->write();
		$list    = fn(): array => array_column( $this->run_action( 'workflow.get_article_progress', array( 'article_id' => $article['id'] ) )['checklist'], 'is_done', 'key' );
		self::assertFalse( $list()['main_image'] );
		self::assertArrayNotHasKey( 'image_credit', $list() );
		set_post_thumbnail( $article['id'], self::create_picture( 'The river' ) );
		self::assertTrue( $list()['main_image'] );
	}

	public function test_the_last_stage_cannot_be_taken_away(): void {
		$this->sign_in_again();
		$error = $this->run_refused(
			'workflow.update_workflow',
			array(
				'workflow' => 'simple',
				'stages'   => array(
					array(
						'key'                => 'section_edit',
						'checklist'          => array(),
						'time_limit_hours'   => 0,
						'needs_other_person' => false,
					),
				),
			)
		);
		self::assertSame( 'invalid_input', $error->error_code );
	}

	public function test_colleagues_talk_about_an_article(): void {
		$this->open_session( $this->reporter );
		$id   = $this->write()['id'];
		$talk = $this->run_action(
			'workflow.create_editorial_comment',
			array(
				'article_id'         => $id,
				'body'               => 'Is this picture ours?',
				'mentioned_user_ids' => array( $this->editor->ID ),
			)
		)['items'][0];
		self::assertSame( array( 'workflow.mentioned_in_comment' ), self::list_messages( $this->editor ) );

		$this->open_session( $this->editor );
		$this->run_action(
			'workflow.create_editorial_comment',
			array(
				'article_id' => $id,
				'body'       => 'Yes.',
				'parent_id'  => $talk['id'],
			)
		);
		self::assertSame( array( 'workflow.mentioned_in_comment' ), self::list_messages( $this->reporter ), 'An answer.' );
		$list = $this->run_action(
			'workflow.resolve_editorial_comment',
			array(
				'comment_id'  => $talk['id'],
				'version'     => $talk['version'],
				'is_resolved' => true,
			)
		)['items'];
		self::assertSame( array( true, false ), array_column( $list, 'is_resolved' ) );

		$this->open_session( $this->create_person( 'reporter' ) );
		self::assertSame( 'not_found', $this->run_refused( 'workflow.list_editorial_comments', array( 'article_id' => $id ) )->error_code );
	}

	public function test_a_reporter_suggests_a_change_of_a_published_article(): void {
		$this->open_session( $this->reporter );
		$id = $this->write()['id'];
		$this->act( 'workflow.send_to_stage', $id );
		$this->open_session( $this->editor );
		$this->act( 'articles.publish_article', $id );

		$this->open_session( $this->reporter );
		self::assertSame( 'permission_denied', $this->run_refused( 'articles.update_article', $this->refer( $id ) + array( 'headline' => 'Bridge is open' ) )->error_code );
		$edit = $this->act(
			'workflow.submit_pending_edit',
			$id,
			array(
				'headline' => 'Bridge is open',
				'content'  => '<p>It is ready.</p><script>alert( 1 )</script>',
			)
		);
		self::assertSame( 'New bridge opens', get_the_title( $id ) );
		self::assertStringNotContainsString( '<script', $edit['suggested']['content'], 'Somebody with more rights will save it.' );
		$decision = array(
			'pending_edit_id' => $edit['id'],
			'version'         => $edit['version'],
			'article_version' => $edit['article_version'],
		);
		self::assertSame( 'permission_denied', $this->run_refused( 'workflow.approve_pending_edit', $decision )->error_code );

		$this->open_session( $this->editor );
		self::assertSame( array( 'workflow.pending_edits' => array( $edit['id'] ) ), $this->read_inbox() );
		$this->run_action( 'workflow.approve_pending_edit', $decision );
		self::assertSame( 'Bridge is open', get_the_title( $id ) );
		self::assertSame( array(), $this->read_inbox() );
		self::assertContains( 'workflow.pending_edit_decided', self::list_messages( $this->reporter ) );
		self::assertSame( 'wrong_state', $this->run_refused( 'workflow.approve_pending_edit', $decision )->error_code );
	}

	public function test_some_people_change_only_a_part_of_an_article(): void {
		$pictures = array( self::create_picture( 'Bridge' ), self::create_picture( 'River' ) );
		$id       = $this->publish(
			array(
				'lead_media' => array(
					'kind'           => 'gallery',
					'attachment_ids' => $pictures,
				),
			)
		);
		// An administrator has written it. Whoever changes less may not remove it.
		$map  = '<iframe src="https://maps.example.com/bridge"></iframe>';
		$text = get_post( $id )->post_content . $map;
		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'post_content' => $text ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- As if it was there before.
		clean_post_cache( $id );
		$this->open_session( $this->create_person( 'audience_editor' ) );
		kses_init_filters();
		self::assertContains( 'edit_seo', $this->read( $id )['allowed_actions'] );
		self::assertNotContains( 'edit', $this->read( $id )['allowed_actions'] );
		$article = $this->act( 'articles.update_article', $id, array( 'search_settings' => array( 'title' => 'Bridge opens after ten years' ) ) );
		self::assertSame( 'Bridge opens after ten years', ( (array) $article['search_settings'] )['title'] );
		self::assertSame( $text, get_post( $id )->post_content );
		self::assertNotFalse( has_filter( 'content_save_pre', 'wp_filter_post_kses' ) );
		kses_remove_filters();
		foreach ( array(
			array( 'headline' => 'Mine' ),
			array(
				'social_headline' => 'Fine',
				'content'         => 'Not fine',
			),
			array(),
		) as $input ) {
			self::assertSame( 'permission_denied', $this->run_refused( 'articles.update_article', $input + $this->refer( $id ) )->error_code );
		}

		$this->open_session( $this->create_person( 'photo_editor' ) );
		$gallery = array(
			'kind'           => 'gallery',
			'attachment_ids' => array_reverse( $pictures ),
		);
		$article = $this->act( 'articles.update_article', $id, array( 'lead_media' => $gallery ) );
		self::assertSame( array_reverse( $pictures ), ( (array) $article['lead_media'] )['attachment_ids'] );
		$video = array(
			'lead_media' => array(
				'kind' => 'video',
				'url'  => 'https://example.com/a.mp4',
			),
		);
		self::assertSame( 'permission_denied', $this->run_refused( 'articles.update_article', $video + $this->refer( $id ) )->error_code );
		self::assertSame( 'permission_denied', $this->run_refused( 'articles.update_article', array( 'social_headline' => 'Mine' ) + $this->refer( $id ) )->error_code );
	}

	public function test_the_writer_and_the_editors_hear_what_happens_after_publishing(): void {
		$chief = $this->create_person( 'editor_in_chief' );
		$this->open_session( $this->reporter );
		$id = $this->write()['id'];
		$this->open_session( $this->editor );
		$this->act( 'articles.publish_article', $id );
		$this->act( 'articles.update_article', $id, array( 'is_breaking' => true ) );
		$this->act( 'articles.update_article', $id, array( 'kicker' => 'Traffic' ) );
		self::assertSame( array( 'workflow.breaking_news_published' ), self::list_messages( $chief ) );
		$this->act( 'articles.retract_article', $id, array( 'body' => 'It was not true.' ) );
		self::assertContains( 'workflow.article_retracted', self::list_messages( $this->reporter ) );
	}

	public function test_deadlines_and_long_waits_are_told_once(): void {
		$this->open_session( $this->reporter );
		$this->choose( 'simple' );
		$late = $this->write( array( 'due_at' => gmdate( 'c', time() - 20 ) ) )['id'];
		$near = $this->write( array( 'due_at' => gmdate( 'c', time() + 2 * HOUR_IN_SECONDS - 20 ) ) )['id'];
		$this->act( 'workflow.send_to_stage', $near );
		$database = self::get( Database::class );
		$database->execute( 'UPDATE %i SET created_at = %s', array( $database->get_table( 'stage_changes' ), gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS - 20 ) ) );
		self::get( WorkflowClock::class )->run();
		self::get( WorkflowClock::class )->run();
		self::assertEqualsCanonicalizing( array( 'workflow.deadline_missed', 'workflow.deadline_near' ), self::list_messages( $this->reporter ) );
		self::assertEqualsCanonicalizing( array( 'workflow.approval_needed', 'workflow.approval_late' ), self::list_messages( $this->editor ) );
		self::assertGreaterThan( 0, $late );
	}

	public function test_the_board_shows_every_stage(): void {
		$this->open_session( $this->reporter );
		$this->choose( 'simple' );
		$one = $this->write()['id'];
		$two = $this->write()['id'];
		$this->act( 'workflow.send_to_stage', $two );
		$board = array_column( $this->run_action( 'workflow.get_workflow_board' )['columns'], 'items', 'stage' );
		self::assertSame( array( 'writing', 'section_edit', 'ready', 'scheduled' ), array_keys( $board ) );
		self::assertSame( array( array( $one ), array( $two ) ), array( array_column( $board['writing'], 'id' ), array_column( $board['section_edit'], 'id' ) ) );
		$this->open_session( $this->editor );
		$this->act( 'workflow.spike_article', $two, array( 'reason' => 'Old news' ) );
		$board = array_column( $this->run_action( 'workflow.get_workflow_board' )['columns'], 'items', 'stage' );
		self::assertSame( array( $two ), array_column( $board['spiked'], 'id' ) );
		self::assertSame( 'writing', $this->act( 'workflow.send_to_stage', $two )['stage'] );
	}
}
