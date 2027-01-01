<?php
/**
 * Fills in everything around an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\AdMode;
use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One question for all fields together. That is cheaper than one for each.
 */
final class ArticlePreparer {

	/**
	 * What may be repaired in public articles.
	 */
	public const FOR_SEARCH = array( 'search_title', 'search_description', 'topic_ids', 'key_points', 'photo_descriptions', 'links' );

	private const MOST_TOPICS   = 300;
	private const MOST_SECTIONS = 150;
	private const OLD_STORIES   = 15;
	private const LONG_TEXT     = 250;
	private const LEAST_WORDS   = 40;
	private const MOST_PICTURES = 4;
	/**
	 * Letters of a title for search engines that says enough and is not cut.
	 */
	private const SHORT_TITLE = 20;
	private const LONG_TITLE  = 75;

	/**
	 * What is needed.
	 *
	 * @param AiCalls         $calls        Asks the service.
	 * @param AiInstructions  $instructions Rules of the house.
	 * @param ArticleMaterial $material     What may be sent.
	 * @param PictureReader   $pictures     Pictures for the service.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly AiInstructions $instructions,
		private readonly ArticleMaterial $material,
		private readonly PictureReader $pictures,
	) {
	}

	/**
	 * Fields that are empty and may be filled in.
	 *
	 * @param WP_Post              $post      The article.
	 * @param array<string, mixed> $row       Its row.
	 * @param bool                 $has_words Also texts for other channels.
	 * @return list<string> Names of SuggestionWriter::get_fields().
	 */
	public static function find_empty( WP_Post $post, array $row, bool $has_words = true ): array {
		$values  = SuggestionWriter::read_values( $post, $row );
		$is_open = in_array( $post->post_status, ArticleAccess::PUBLIC_STATES, true );
		$is_long = $row['word_count'] >= self::LONG_TEXT;
		$wanted  = array(
			// The address and the section of something public stay as they are.
			'main_section_id'    => ! $is_open && in_array( $values['main_section_id'], array( 0, (int) get_option( 'default_category' ) ), true ),
			'slug'               => ! $is_open && '' === $values['slug'],
			'topic_ids'          => array() === $values['topic_ids'],
			'search_title'       => '' === $values['search_title'],
			'search_description' => '' === $values['search_description'],
			'front_headline'     => ! $is_open && '' === $values['front_headline'],
			'social_headline'    => $has_words && ! $is_open && '' === $values['social_headline'],
			'push_text'          => $has_words && ! $is_open && '' === $values['push_text'],
			'photo_descriptions' => array() !== SuggestionWriter::find_pictures( $post ),
			'key_points'         => $is_long && ! ContentAdditions::has_key_points( $post->post_content ),
			'links'              => $is_long && ! str_contains( $post->post_content, 'href="' . home_url( '/' ) ),
			'ad_mode'            => AdMode::All->value === $values['ad_mode'],
			'main_image_id'      => ! $is_open && ! has_post_thumbnail( $post ),
		);
		return array_keys( array_filter( $wanted ) );
	}

	/**
	 * Whether somebody has written a title for search engines that says too
	 * little or is cut. Only a person changes what a person has written, so
	 * this is repaired only when somebody asks for it.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 */
	public static function has_weak_title( WP_Post $post, array $row ): bool {
		$length = mb_strlen( SuggestionWriter::read_values( $post, $row )['search_title'] );
		return $length > 0 && ( $length < self::SHORT_TITLE || $length > self::LONG_TITLE );
	}

	/**
	 * Asks for suggestions.
	 *
	 * @param WP_Post              $post         The article.
	 * @param array<string, mixed> $row          Its row.
	 * @param list<string>         $wanted       Names of fields.
	 * @param int                  $user_id      For whom.
	 * @param AiTask               $task         What for.
	 * @param bool                 $is_automatic Whether no person has asked for it.
	 * @return array{values: array<string, mixed>, new_topics: list<string>, photo_words: string, sensitive_reason: string}
	 * @throws ActionException When there is not enough text.
	 */
	public function suggest( WP_Post $post, array $row, array $wanted, int $user_id, AiTask $task, bool $is_automatic = false ): array {
		if ( $row['word_count'] < self::LEAST_WORDS ) {
			throw new ActionException( 'ai_no_text', esc_html__( 'The text is still too short for this.', 'pressylo' ), 409 );
		}
		$sections = in_array( 'main_section_id', $wanted, true ) ? self::list_terms( Terms::SECTION, self::MOST_SECTIONS ) : array();
		$topics   = in_array( 'topic_ids', $wanted, true ) ? self::list_terms( Terms::TOPIC, self::MOST_TOPICS ) : array();
		$stories  = in_array( 'links', $wanted, true ) ? self::list_older_stories( $post, $row ) : array();
		$pictures = array();
		foreach ( in_array( 'photo_descriptions', $wanted, true ) ? array_slice( SuggestionWriter::find_pictures( $post ), 0, self::MOST_PICTURES ) : array() as $id ) {
			$pictures[ $id ] = $this->pictures->read( $id );
		}
		$pictures = array_filter( $pictures );
		$schema   = array_intersect_key( self::get_answer_fields(), array_flip( $wanted ) );
		if ( ! $pictures ) {
			unset( $schema['photo_descriptions'] );
		}
		if ( ! $stories ) {
			unset( $schema['links'] );
		}
		if ( ! $schema && ! in_array( 'main_image_id', $wanted, true ) ) {
			return self::clean( array(), $post, $sections, $topics, $stories, array() );
		}
		$schema += array(
			'new_topics'       => self::get_texts( 'Up to three topics that are missing in the list and will be used again.' ),
			'photo_words'      => self::get_text( 'Two or three words to find a fitting photo in the archive.' ),
			'sensitive_reason' => self::get_text( 'If ads beside this story would hurt readers, because of death, crime, an accident, war, abuse or a disaster: a short reason. Else empty.' ),
		);
		$lists   = array_filter(
			array(
				'Sections (number: name)'          => $sections,
				'Topics (number: name)'            => $topics,
				'Older stories (number: headline)' => $stories,
			)
		);
		$text    = $this->material->read( $post, $row );
		foreach ( $lists as $name => $list ) {
			$text .= "\n\n" . AiInstructions::mark( $name, implode( "\n", array_map( static fn( int $id, string $label ): string => "{$id}: {$label}", array_keys( $list ), $list ) ) );
		}
		$answer = $this->calls->ask(
			$task,
			new AiRequest(
				$this->instructions->write( 'You prepare a finished article for publishing. You fill in the fields around it. The article itself stays as it is.' ),
				"{$text}\n\nFill in the fields for this article.",
				InputFields::describe( $schema ),
				array_values( $pictures )
			),
			$user_id,
			$is_automatic
		);
		return self::clean( $answer->data ?? array(), $post, $sections, $topics, $stories, array_keys( $pictures ) );
	}

	/**
	 * What the model is asked for.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function get_answer_fields(): array {
		$number = array( 'type' => 'integer' );
		return array(
			'main_section_id'    => $number + array( 'description' => 'Number of the section that fits best. 0 when none fits.' ),
			'topic_ids'          => array(
				'type'        => 'array',
				'items'       => $number,
				'description' => 'Numbers of two to five topics from the list that the article is really about.',
			),
			'slug'               => self::get_text( 'Three to six words for the address of the page, in small Latin letters with "-" between them. For other scripts: write the same words as they sound, in Latin letters. Do not translate them.' ),
			'search_title'       => self::get_text( 'Title for search engines, at most 65 letters, with the names people search for. Empty when the headline is already good.' ),
			'search_description' => self::get_text( 'One or two sentences that say what the reader learns, 110 to 155 letters.' ),
			'front_headline'     => self::get_text( 'Short headline for the front page and pictures, at most 60 letters.' ),
			'social_headline'    => self::get_text( 'Headline for social networks, at most 100 letters.' ),
			'push_text'          => self::get_text( 'Text of a push message, at most 120 letters. The headline stands above it already.' ),
			'photo_descriptions' => self::get_texts( 'For each attached photo, in the same order: what can be seen on it, for people who cannot see it, at most 140 letters. Name a person only when the article makes clear who it is.' ),
			'ad_mode'            => array(
				'type'        => 'string',
				'enum'        => array( AdMode::All->value, AdMode::OwnOnly->value ),
				'description' => '"own_only" when ads of companies beside this story would hurt readers. Else "all".',
			),
			'key_points'         => self::get_texts( 'Three to five short sentences with the most important facts.' ),
			'links'              => array(
				'type'        => 'array',
				'items'       => InputFields::describe(
					array(
						'article_id' => $number + array( 'description' => 'Number of the older story.' ),
						'words'      => self::get_text( 'Two to six words that stand exactly like this in one paragraph of the text, and fit as a link to this story.' ),
					)
				),
				'description' => 'At most three older stories that give readers the background. None when none fits.',
			),
		);
	}

	/**
	 * A text for the model.
	 *
	 * @param string $description What stands in it.
	 * @return array<string, mixed>
	 */
	private static function get_text( string $description ): array {
		return array(
			'type'        => 'string',
			'description' => $description,
		);
	}

	/**
	 * Several texts for the model.
	 *
	 * @param string $description What stands in them.
	 * @return array<string, mixed>
	 */
	private static function get_texts( string $description ): array {
		return array(
			'type'        => 'array',
			'items'       => array( 'type' => 'string' ),
			'description' => $description,
		);
	}

	/**
	 * Keeps only what is real: numbers from our lists, and words that stand in the text.
	 *
	 * @param array<string, mixed> $data     The answer.
	 * @param WP_Post              $post     The article.
	 * @param array<int, string>   $sections Sections that were offered.
	 * @param array<int, string>   $topics   Topics that were offered.
	 * @param array<int, string>   $stories  Stories that were offered.
	 * @param list<int>            $pictures Pictures that were sent.
	 * @return array{values: array<string, mixed>, new_topics: list<string>, photo_words: string, sensitive_reason: string}
	 */
	private static function clean( array $data, WP_Post $post, array $sections, array $topics, array $stories, array $pictures ): array {
		$values = array();
		foreach ( SuggestionWriter::get_fields() as $name => $field ) {
			$value = $data[ $name ] ?? null;
			if ( is_string( $value ) && 'ad_mode' !== $name ) {
				$value = AiText::shorten( $value, (int) $field['maxLength'] );
				if ( '' !== $value ) {
					$values[ $name ] = $value;
				}
			}
		}
		if ( isset( $values['slug'] ) ) {
			$values['slug'] = mb_substr( sanitize_title( $values['slug'] ), 0, 120 );
		}
		if ( ( $values['search_title'] ?? '' ) === $post->post_title ) {
			unset( $values['search_title'] );
		}
		if ( AdMode::OwnOnly->value === ( $data['ad_mode'] ?? '' ) ) {
			$values['ad_mode'] = AdMode::OwnOnly->value;
		}
		if ( isset( $sections[ $data['main_section_id'] ?? 0 ] ) ) {
			$values['main_section_id'] = $data['main_section_id'];
		}
		$values['photo_descriptions'] = array();
		foreach ( $pictures as $number => $id ) {
			$words = AiText::shorten( (string) ( $data['photo_descriptions'][ $number ] ?? '' ), 300 );
			if ( '' !== $words ) {
				$values['photo_descriptions'][] = array(
					'attachment_id' => $id,
					'text'          => $words,
				);
			}
		}
		$values['topic_ids']  = array_slice( array_values( array_unique( array_filter( $data['topic_ids'] ?? array(), static fn( int $id ): bool => isset( $topics[ $id ] ) ) ) ), 0, 6 );
		$values['key_points'] = array_slice( AiText::clean_list( $data['key_points'] ?? array(), 250 ), 0, 5 );
		$values['links']      = array_slice( array_values( array_filter( $data['links'] ?? array(), static fn( array $link ): bool => isset( $stories[ $link['article_id'] ] ) && mb_strlen( $link['words'] ) <= 150 && ContentAdditions::add_link( $post->post_content, $link['words'], 'https://example.com/' ) !== $post->post_content ) ), 0, 3 );
		$known                = array_map( mb_strtolower( ... ), $topics );
		return array(
			'values'           => array_filter( $values, static fn( mixed $value ): bool => array() !== $value && '' !== $value ),
			'new_topics'       => array_slice( array_values( array_filter( AiText::clean_list( $data['new_topics'] ?? array(), 100 ), static fn( string $name ): bool => ! in_array( mb_strtolower( $name ), $known, true ) ) ), 0, 3 ),
			'photo_words'      => AiText::shorten( (string) ( $data['photo_words'] ?? '' ), 60 ),
			'sensitive_reason' => AiText::shorten( (string) ( $data['sensitive_reason'] ?? '' ), 200 ),
		);
	}

	/**
	 * Names of sections or topics, those with most articles first.
	 *
	 * @param string $taxonomy Which kind.
	 * @param int    $limit    Most of them.
	 * @return array<int, string>
	 */
	private static function list_terms( string $taxonomy, int $limit ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => $limit,
				'exclude'    => Terms::SECTION === $taxonomy ? array( (int) get_option( 'default_category' ) ) : array(),
			)
		);
		$names = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$names[ $term->term_id ] = Terms::get_name( $term );
		}
		return $names;
	}

	/**
	 * Published stories about the same things.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 * @return array<int, string> Headlines by article.
	 */
	private static function list_older_stories( WP_Post $post, array $row ): array {
		$topics = get_the_terms( $post, Terms::TOPIC );
		$places = array_filter(
			array(
				'tag__in'      => is_array( $topics ) ? wp_list_pluck( $topics, 'term_id' ) : array(),
				'category__in' => $row['main_section_id'] ? array( $row['main_section_id'] ) : array(),
			)
		);
		$found  = array();
		foreach ( $places as $name => $ids ) {
			$posts = get_posts(
				array(
					$name                    => $ids,
					'numberposts'            => self::OLD_STORIES,
					'post_status'            => 'publish',
					'has_password'           => false,
					'suppress_filters'       => false,
					'update_post_meta_cache' => false,
					'date_query'             => array( array( 'after' => '2 years ago' ) ),
				)
			);
			foreach ( $posts as $story ) {
				if ( $story->ID !== $post->ID ) {
					$found[ $story->ID ] = $story->post_title;
				}
			}
		}
		return $found;
	}
}
