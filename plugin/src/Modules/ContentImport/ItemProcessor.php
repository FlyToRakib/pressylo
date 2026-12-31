<?php
/**
 * Makes articles from what came in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\ArticleLanguage;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\ArticleText;
use Pressylo\Modules\Articles\BlockText;
use Pressylo\Modules\MediaLibrary\RemotePicture;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Http\OutsideRequestException;
use Pressylo\Platform\Jobs\JobRunner;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * First a draft. Then it stays one, goes to those who approve, or online.
 */
final class ItemProcessor {

	/**
	 * Words of a short text, and of a whole article.
	 */
	private const SHORT = 100;
	private const USUAL = 500;

	/**
	 * What is needed.
	 *
	 * @param ImportedItemRepository $items    All items.
	 * @param ImportSourceRepository $sources  All sources.
	 * @param PublishingCheck        $check    Whether it may go online.
	 * @param RemotePicture          $pictures Fetches pictures.
	 * @param ActionRunner           $actions  Does everything with the rights of a person.
	 * @param Database               $database Transactions.
	 * @param ArticleRecords         $records  Version of an article.
	 * @param JobRunner              $jobs     The background.
	 */
	public function __construct(
		private readonly ImportedItemRepository $items,
		private readonly ImportSourceRepository $sources,
		private readonly PublishingCheck $check,
		private readonly RemotePicture $pictures,
		private readonly ActionRunner $actions,
		private readonly Database $database,
		private readonly ArticleRecords $records,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Works on one item.
	 *
	 * @param array<string, mixed> $item From ImportedItemRepository::take_next().
	 */
	public function process( array $item ): void {
		$source = $this->sources->find( $item['source_id'], AccessScope::everything() );
		if ( ! $source ) {
			return;
		}
		$step = self::find_ai_step( $source, $item );
		if ( 'facts_only' === $source['rights'] && ! self::is_new_text( $step ) ) {
			$this->save( $item, 'idea', __( 'We have no right to print this text. Use it as an idea.', 'pressylo' ) );
			return;
		}
		try {
			if ( isset( $item['payload']['ai_result'] ) ) {
				$item = $this->take_ai_text( $source, $item, self::is_new_text( $step ) );
			} else {
				$item = $this->write( $source, $item, ImportSources::get_actor( $source ), self::is_new_text( $step ) );
				if ( 'none' !== $step ) {
					// First the state, because AI can be very quick.
					$this->save( $item, 'writing' );
					++$item['lock_version'];
					if ( $this->start_ai( $source, $item, $step ) ) {
						return;
					}
				}
				if ( 'none' !== $step && 'topics' !== $step ) {
					$this->save( $item, 'waiting', __( 'AI is switched off, or the person who looks after this source may not use it.', 'pressylo' ) );
					return;
				}
			}
		} catch ( ActionException $error ) {
			$this->save( $item, 'waiting', self::explain( $error ) );
			return;
		}
		$this->finish( $source, $item );
	}

	/**
	 * Where the article goes.
	 *
	 * @param array<string, mixed> $source The source.
	 * @param array<string, mixed> $item   The item with its article.
	 */
	private function finish( array $source, array $item ): void {
		if ( 'facts_only' === $source['rights'] ) {
			$this->save( $item, 'draft' );
			return;
		}
		if ( 'publish' === $source['result_mode'] ) {
			$this->publish( $source, $item );
			return;
		}
		if ( 'approval' === $source['result_mode'] ) {
			$this->send_to_approval( $source, $item );
		}
		$this->save( $item, 'draft' );
	}

	/**
	 * Makes a draft for a person who has chosen this item.
	 *
	 * @param array<string, mixed> $item  The item.
	 * @param Actor                $actor The person.
	 * @return array<string, mixed> The item.
	 * @throws ActionException When it does not exist, or the person may not.
	 */
	public function accept( array $item, Actor $actor ): array {
		$source = $this->sources->find( $item['source_id'], AccessScope::everything() ) ?? throw ActionException::not_found();
		if ( ! $item['article_id'] ) {
			$item = $this->write( $source, $item, $actor );
		}
		$this->save( $item, 'draft' );
		return $this->items->find( $item['id'], AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * AI has done its part. The rest follows in the background.
	 *
	 * @param int  $article_id The article.
	 * @param bool $has_failed Whether it had to stop.
	 * @param int  $version    Version of the article that AI has left. 0 when a person has worked on it, too.
	 */
	public function continue_after_ai( int $article_id, bool $has_failed, int $version ): void {
		$item = $this->items->find_by_article( $article_id );
		if ( ! $item || 'writing' !== $item['status'] ) {
			return;
		}
		$this->items->update(
			$item['id'],
			array(
				'status'  => 'received',
				'payload' => array(
					'ai_result'  => $has_failed ? 'failed' : 'finished',
					'ai_version' => $version,
				) + $item['payload'],
			),
			$item['lock_version']
		);
		$this->jobs->add_once( ProcessItemsJob::KEY );
	}

	/**
	 * What AI does with an item.
	 *
	 * @param array<string, mixed> $source The source.
	 * @param array<string, mixed> $item   The item.
	 * @return string One of ImportSources::AI_STEPS.
	 */
	private static function find_ai_step( array $source, array $item ): string {
		$data = $item['payload'];
		if ( '' !== trim( $data['material'] ?? '' ) ) {
			return 'article';
		}
		$step = $source['rules']['ai_step'] ?? 'none';
		if ( 'translation' === $step && ! empty( $data['language'] ) && ArticleLanguage::is_own( $data['language'] ) ) {
			$step = 'none';
		}
		// Without an editor somebody must fill in topics and search data.
		return 'none' === $step && 'publish' === $source['result_mode'] ? 'topics' : $step;
	}

	/**
	 * Whether AI writes a text of its own.
	 *
	 * @param string $step One of ImportSources::AI_STEPS.
	 */
	private static function is_new_text( string $step ): bool {
		return in_array( $step, array( 'summary', 'article' ), true );
	}

	/**
	 * Hands the article to AI.
	 *
	 * @param array<string, mixed> $source The source.
	 * @param array<string, mixed> $item   The item with its article.
	 * @param string               $step   One of ImportSources::AI_STEPS.
	 * @return bool Whether it has begun.
	 */
	private function start_ai( array $source, array $item, string $step ): bool {
		$data = $item['payload'];
		$wish = match ( $step ) {
			'topics'      => array(
				'kind'         => 'preparation',
				'is_automatic' => 'topics' !== ( $source['rules']['ai_step'] ?? '' ),
			),
			'translation' => array(
				'kind'     => 'translation',
				'language' => ArticleLanguage::get_name( '' ),
			),
			default       => array(
				'kind'                  => 'article',
				'topic'                 => $item['title'],
				'instruction'           => trim( ( $source['rules']['ai_instruction'] ?? '' ) . "\n" . ( $data['instruction'] ?? '' ) ) . ( 'summary' === $step ? "\nOnly a short summary, without headings." : '' ),
				'material'              => '' === trim( $data['material'] ?? '' ) ? ArticleText::strip( ( $data['standfirst'] ?? '' ) . "\n" . ( $data['body'] ?? '' ) ) : $data['material'],
				'sources'               => '' === trim( $data['material'] ?? '' ) ? array() : array_slice( array_values( array_filter( $data['source_urls'] ?? array(), static fn( string $url ): bool => false !== wp_http_validate_url( $url ) ) ), 0, 10 ),
				'story_format'          => $data['story_format'] ?? 'standard',
				'length'                => 'summary' === $step ? self::SHORT : self::USUAL,
				'language'              => empty( $data['material'] ) || empty( $data['language'] ) ? '' : ArticleLanguage::get_name( $data['language'] ),
				'is_web_search_allowed' => false,
			),
		};
		/**
		 * Lets AI work on an article that came from outside.
		 *
		 * @since 1.0.0
		 *
		 * @param bool                 $is_started Whether somebody does it. The event "ai_draft_finished" must follow, with the "article_version" that AI has left.
		 * @param int                  $article_id The article.
		 * @param array<string, mixed> $wish       "kind" is "article", "translation" or "preparation", "article_version" the version now. The rest says how.
		 * @param int                  $user_id    With whose rights.
		 */
		return true === apply_filters( 'pressylo_start_imported_article', false, $item['article_id'], array( 'article_version' => $item['article_version'] ) + $wish, ImportSources::get_actor( $source )->user_id );
	}

	/**
	 * Reads what AI has made of the article.
	 *
	 * @param array<string, mixed> $source      The source.
	 * @param array<string, mixed> $item        The item.
	 * @param bool                 $is_new_text Whether AI has written the text itself.
	 * @return array<string, mixed> The item with its new title and version.
	 * @throws ActionException When a person must go on.
	 */
	private function take_ai_text( array $source, array $item, bool $is_new_text ): array {
		$post = get_post( $item['article_id'] ) ?? throw ActionException::not_found();
		if ( 'draft' !== $post->post_status ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Somebody has already worked on this article.', 'pressylo' ), 409 );
		}
		$is_written = $is_new_text || 'translation' === ( $source['rules']['ai_step'] ?? '' );
		if ( $is_written && 'failed' === $item['payload']['ai_result'] ) {
			throw new ActionException( 'ai_failed', esc_html__( 'AI could not finish this article. Open it to see why.', 'pressylo' ), 409 );
		}
		$version = (int) $this->records->get( $post )['lock_version'];
		if ( 'draft' !== $source['result_mode'] && $version !== ( $item['payload']['ai_version'] ?? 0 ) ) {
			// The trust is for texts of this source, not for words that somebody else has put there.
			throw new ActionException( 'wrong_state', esc_html__( 'Somebody has already worked on this article.', 'pressylo' ), 409 );
		}
		if ( $is_new_text && '' !== $item['original_url'] ) {
			$version = $this->actions->run(
				'articles.update_article',
				array(
					'article_id' => $post->ID,
					'version'    => $version,
					'content'    => $post->post_content . "\n\n" . self::write_link( $source, $item ),
				),
				ImportSources::get_actor( $source )
			)['version'];
		}
		$changes = array(
			'title'           => mb_substr( $post->post_title, 0, 300 ),
			'article_version' => $version,
			'payload'         => array( 'is_ai_written' => $is_written || ! empty( $item['payload']['is_ai_written'] ) ) + $item['payload'],
		);
		$this->items->update( $item['id'], $changes, $item['lock_version'] );
		return array( 'lock_version' => $item['lock_version'] + 1 ) + $changes + $item;
	}

	/**
	 * A line that leads to the original.
	 *
	 * @param array<string, mixed> $source The source.
	 * @param array<string, mixed> $item   The item.
	 */
	private static function write_link( array $source, array $item ): string {
		return '' === $item['original_url'] ? '' : BlockText::create( '<p>' . esc_html__( 'Source:', 'pressylo' ) . ' <a href="' . esc_url( $item['original_url'] ) . '">' . esc_html( $source['name'] ) . '</a></p>' );
	}

	/**
	 * Saves the article.
	 *
	 * @param array<string, mixed> $source      The source.
	 * @param array<string, mixed> $item        The item.
	 * @param Actor                $actor       With whose rights.
	 * @param bool                 $has_no_text Whether AI writes the text later.
	 * @return array<string, mixed> The item with its article.
	 */
	private function write( array $source, array $item, Actor $actor, bool $has_no_text = false ): array {
		$fields = $this->read_fields( $source, $item, $actor );
		if ( $has_no_text ) {
			$fields = array(
				'content'    => '',
				'standfirst' => '',
				'ai_use'     => 'written',
			) + $fields;
		}
		return $this->database->run_transaction(
			function () use ( $item, $actor, $fields ): array {
				$article = $item['article_id'] ? $this->actions->run(
					'articles.update_article',
					$fields + array(
						'article_id' => $item['article_id'],
						'version'    => $item['article_version'],
					),
					$actor
				) : $this->actions->run( 'articles.create_article', $fields, $actor );
				$changes = array(
					'article_id'      => $article['id'],
					'article_version' => $article['version'],
				);
				$this->items->update( $item['id'], $changes, $item['lock_version'] );
				return array( 'lock_version' => $item['lock_version'] + 1 ) + $changes + $item;
			}
		);
	}

	/**
	 * Fields of the article.
	 *
	 * @param array<string, mixed> $source The source.
	 * @param array<string, mixed> $item   The item.
	 * @param Actor                $actor  With whose rights.
	 * @return array<string, mixed>
	 */
	private function read_fields( array $source, array $item, Actor $actor ): array {
		$data   = $item['payload'];
		$rules  = $source['rules'];
		$fields = array(
			'headline'    => $item['title'],
			'source_name' => mb_substr( $source['name'], 0, 190 ),
		);
		if ( 'facts_only' === $source['rights'] ) {
			// Nothing of the text of others comes into our article, not even as a draft.
			return $fields + array( 'content' => self::write_link( $source, $item ) );
		}
		$section = self::find_section( $data['section'] ?? '', (int) ( $rules['section_id'] ?? 0 ) );
		$fields += array(
			'content'    => 'short' === ( $rules['text_length'] ?? '' ) ? BlockText::create( '<p>' . esc_html( wp_trim_words( ArticleText::strip( $data['body'] ?? '' ), self::SHORT ) ) . '</p>' ) . "\n\n" . self::write_link( $source, $item ) : BlockText::create( $data['body'] ?? '' ),
			'standfirst' => ArticleText::strip( $data['standfirst'] ?? '' ),
			'topic_ids'  => self::find_topics( $data['topics'] ?? array() ),
			'bylines'    => empty( $rules['author_profile_id'] ) ? array() : array(
				array(
					'author_profile_id' => $rules['author_profile_id'],
					'credit_role'       => 'reporter',
				),
			),
			'ai_use'     => empty( $data['is_ai_written'] ) ? 'none' : 'written',
		);
		if ( ! empty( $data['author_name'] ) ) {
			$fields['source_name'] = mb_substr( sanitize_text_field( "{$data['author_name']}, {$source['name']}" ), 0, 190 );
		}
		if ( $section ) {
			$fields['main_section_id'] = $section;
		}
		if ( isset( $data['story_format'] ) ) {
			$fields['story_format'] = $data['story_format'];
		}
		if ( ! empty( $data['language'] ) && ! ArticleLanguage::is_own( $data['language'] ) && 'translation' !== ( $rules['ai_step'] ?? '' ) ) {
			$fields['language'] = $data['language'];
		}
		if ( ! $item['article_id'] ) {
			if ( ! empty( $rules['label'] ) ) {
				$fields['label'] = $rules['label'];
			}
			// Only at first, so an editor can decide otherwise. Readers get no push message about texts that came by themselves.
			$fields['push_mode'] = 'off';
			if ( '' !== $item['original_url'] ) {
				$fields['search_settings'] = array( 'original_url' => $item['original_url'] );
			}
		}
		$picture = $item['article_id'] ? 0 : $this->fetch_picture( $data + array( 'image_licence' => $rules['image_licence'] ?? '' ), $actor );
		return $fields + ( $picture ? array( 'main_image_id' => $picture ) : array() );
	}

	/**
	 * The picture, when we may use it. Without a licence it is left out.
	 *
	 * @param array<string, mixed> $data  What was sent.
	 * @param Actor                $actor With whose rights.
	 */
	private function fetch_picture( array $data, Actor $actor ): int {
		if ( empty( $data['image_url'] ) || empty( $data['image_licence'] ) ) {
			return 0;
		}
		try {
			return $this->pictures->fetch(
				$data['image_url'],
				array(
					'credit'  => $data['image_credit'] ?? '',
					'licence' => $data['image_licence'],
				),
				$actor->user_id
			);
		} catch ( OutsideRequestException ) {
			return 0;
		}
	}

	/**
	 * Puts it online when all checks are passed.
	 *
	 * @param array<string, mixed> $source The source.
	 * @param array<string, mixed> $item   The item with its article.
	 */
	private function publish( array $source, array $item ): void {
		$post   = get_post( $item['article_id'] );
		$reason = $this->check->check_source( $source );
		if ( '' === $reason ) {
			$reason = $this->check->check_article( $source, $item, $post->post_content ?? '', self::find_section( $item['payload']['section'] ?? '', (int) ( $source['rules']['section_id'] ?? 0 ) ) );
		}
		if ( '' === $reason ) {
			try {
				$reason = $this->publish_now( $item );
			} catch ( ActionException $error ) {
				$reason = self::explain( $error );
			}
		}
		if ( '' !== $reason ) {
			$this->save( $item, 'waiting', $reason );
		}
	}

	/**
	 * The last step. The source is asked again, because somebody could have
	 * pressed the stop button.
	 *
	 * @param array<string, mixed> $item The item.
	 * @return string Why not, or empty.
	 */
	private function publish_now( array $item ): string {
		return $this->database->run_transaction(
			function () use ( $item ): string {
				$source = $this->sources->lock( $item['source_id'] );
				$reason = $source ? $this->check->check_source( $source ) : __( 'This source may not publish by itself.', 'pressylo' );
				if ( ! $source || '' !== $reason ) {
					return $reason;
				}
				$input = array(
					'article_id' => $item['article_id'],
					'version'    => $item['article_version'],
				);
				$when  = isset( $item['payload']['published_at'] ) ? (int) strtotime( $item['payload']['published_at'] ) : 0;
				$actor = ImportSources::get_actor( $source );
				if ( $when > time() + 2 * MINUTE_IN_SECONDS ) {
					$this->actions->run( 'articles.schedule_article', $input + array( 'publish_at' => gmdate( DATE_ATOM, $when ) ), $actor );
				} else {
					$this->actions->run( 'articles.publish_article', $input + ( $when > 0 && $when <= time() ? array( 'first_published_at' => gmdate( DATE_ATOM, $when ) ) : array() ), $actor );
				}
				$this->items->update(
					$item['id'],
					array(
						'status'       => 'published',
						'published_at' => gmdate( 'Y-m-d H:i:s' ),
					),
					$item['lock_version']
				);
				return '';
			}
		);
	}

	/**
	 * Hands it to those who approve articles. Without a workflow it stays a draft.
	 *
	 * @param array<string, mixed> $source The source.
	 * @param array<string, mixed> $item   The item with its article.
	 */
	private function send_to_approval( array $source, array $item ): void {
		try {
			$this->actions->run(
				'workflow.send_to_stage',
				array(
					'article_id' => $item['article_id'],
					'version'    => $item['article_version'],
				),
				ImportSources::get_actor( $source )
			);
		} catch ( ActionException ) {
			return;
		}
	}

	/**
	 * Saves the state of an item.
	 *
	 * @param array<string, mixed> $item   The item.
	 * @param string               $status New state.
	 * @param string               $reason Why it waits.
	 */
	private function save( array $item, string $status, string $reason = '' ): void {
		$this->items->update(
			$item['id'],
			array(
				'status'      => $status,
				'wait_reason' => mb_substr( $reason, 0, 500 ),
			),
			$item['lock_version']
		);
		if ( 'waiting' === $status ) {
			Events::send(
				'import_item_waiting',
				ImportedItems::describe_event( $item ),
				Actor::for_system()
			);
		}
	}

	/**
	 * A sentence about an error.
	 *
	 * @param ActionException $error From an action.
	 */
	private static function explain( ActionException $error ): string {
		$fields = $error->details['field_errors'] ?? array();
		$words  = is_array( $fields ) && $fields ? implode( ' ', array_filter( $fields, is_string( ... ) ) ) : $error->getMessage();
		return wp_specialchars_decode( $words, ENT_QUOTES );
	}

	/**
	 * A section by name, address word or number.
	 *
	 * @param string|int $wanted   What was sent.
	 * @param int        $fallback Section of the source.
	 */
	private static function find_section( string|int $wanted, int $fallback ): int {
		$wanted = is_string( $wanted ) ? trim( $wanted ) : $wanted;
		foreach ( '' === $wanted ? array() : array( 'id', 'slug', 'name' ) as $field ) {
			$term = 'id' !== $field || is_numeric( $wanted ) ? get_term_by( $field, $wanted, Terms::SECTION ) : false;
			if ( $term instanceof WP_Term ) {
				return $term->term_id;
			}
		}
		return $fallback && term_exists( $fallback, Terms::SECTION ) ? $fallback : 0;
	}

	/**
	 * Topics that exist. New ones are made only by people.
	 *
	 * @param list<string> $names Names.
	 * @return list<int>
	 */
	private static function find_topics( array $names ): array {
		$ids = array();
		foreach ( $names as $name ) {
			$term = get_term_by( 'name', $name, Terms::TOPIC );
			if ( $term instanceof WP_Term ) {
				$ids[] = $term->term_id;
			}
		}
		return array_values( array_unique( $ids ) );
	}
}
