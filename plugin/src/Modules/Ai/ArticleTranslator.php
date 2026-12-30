<?php
/**
 * Translates an article and keeps its form.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only words go to the service. Pictures, boxes and their order stay here.
 */
final class ArticleTranslator {

	private const PORTION = 9000;

	/**
	 * What is needed.
	 *
	 * @param AiCalls         $calls        Asks the service.
	 * @param AiInstructions  $instructions Rules of the house.
	 * @param ArticleMaterial $material     What may be sent.
	 * @param ArticleRecords  $records      Rows of articles.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly AiInstructions $instructions,
		private readonly ArticleMaterial $material,
		private readonly ArticleRecords $records,
	) {
	}

	/**
	 * Translates the next part.
	 *
	 * @param WP_Post              $source   The article.
	 * @param string               $language Into which language.
	 * @param array<string, mixed> $work     What is done so far.
	 * @param int                  $user_id  For whom.
	 * @return array{texts: list<string>, is_done: bool}
	 * @throws ActionException When it is not possible.
	 */
	public function translate_part( WP_Post $source, string $language, array $work, int $user_id ): array {
		$this->material->check( $this->records->get( $source ) );
		$texts = array( $source->post_title, $source->post_excerpt, ...self::list_texts( parse_blocks( $source->post_content ) ) );
		$done  = $work['texts'] ?? array();
		$part  = array();
		$size  = 0;
		foreach ( array_slice( $texts, count( $done ) ) as $text ) {
			if ( $part && $size + strlen( $text ) > self::PORTION ) {
				break;
			}
			$part[] = $text;
			$size  += strlen( $text );
		}
		if ( $part ) {
			$lines  = array_map( static fn( int $number, string $text ): string => "[{$number}] {$text}", array_keys( $part ), $part );
			$answer = $this->calls->ask(
				AiTask::Translation,
				new AiRequest(
					$this->instructions->write( "You translate news into {$language}. It must read as if it was written in this language. Names, numbers and quotes keep their meaning exactly." ),
					AiInstructions::mark( 'texts of one article, each with its number', implode( "\n\n", $lines ) ) . "\n\nTranslate every text into {$language}. Keep all HTML tags with their attributes where they are. An empty text stays empty.",
					InputFields::describe(
						array(
							'texts' => InputFields::describe_list(
								array(
									'number' => array( 'type' => 'integer' ),
									'text'   => array( 'type' => 'string' ),
								)
							),
						)
					),
					most_tokens: 16000,
					is_difficult: true,
					most_seconds: 120
				),
				$user_id
			);
			$found  = array_column( $answer->data['texts'] ?? array(), 'text', 'number' );
			foreach ( $part as $number => $text ) {
				if ( '' !== trim( wp_strip_all_tags( $text ) ) && '' === trim( wp_strip_all_tags( $found[ $number ] ?? '' ) ) ) {
					throw new ActionException( 'ai_unusable', esc_html__( 'A part of the translation is missing. Please try again.', 'pressylo' ), 409 );
				}
				$done[] = '' === trim( wp_strip_all_tags( $text ) ) ? $text : wp_kses_post( $found[ $number ] );
			}
		}
		return array(
			'texts'   => $done,
			'is_done' => count( $done ) >= count( $texts ),
		);
	}

	/**
	 * Puts the translated words into the form of the article.
	 *
	 * @param WP_Post      $source The article.
	 * @param list<string> $texts  All translated texts.
	 * @return array{headline: string, standfirst: string, content: string}
	 */
	public function build( WP_Post $source, array $texts ): array {
		$headline   = AiText::shorten( (string) array_shift( $texts ), 300 );
		$standfirst = AiText::shorten( (string) array_shift( $texts ), 1000 );
		$blocks     = parse_blocks( $source->post_content );
		self::replace_texts( $blocks, $texts );
		return array(
			'headline'   => $headline,
			'standfirst' => $standfirst,
			'content'    => serialize_blocks( $blocks ), // @phpstan-ignore argument.type (The blocks come from parse_blocks() and keep their form.)
		);
	}

	/**
	 * Texts of blocks that have no others inside.
	 *
	 * @param array<int|string, array<string, mixed>> $blocks From WordPress.
	 * @return list<string>
	 */
	private static function list_texts( array $blocks ): array {
		$texts = array();
		foreach ( $blocks as $block ) {
			if ( $block['innerBlocks'] ) {
				array_push( $texts, ...self::list_texts( $block['innerBlocks'] ) );
			} elseif ( '' !== trim( wp_strip_all_tags( $block['innerHTML'] ) ) ) {
				$texts[] = $block['innerHTML'];
			}
		}
		return $texts;
	}

	/**
	 * The same walk again, with the new words.
	 *
	 * @param array<int|string, array<string, mixed>> $blocks From WordPress.
	 * @param list<string>                            $texts  Words that are left.
	 */
	private static function replace_texts( array &$blocks, array &$texts ): void {
		foreach ( $blocks as &$block ) {
			if ( $block['innerBlocks'] ) {
				self::replace_texts( $block['innerBlocks'], $texts );
			} elseif ( '' !== trim( wp_strip_all_tags( $block['innerHTML'] ) ) ) {
				$block['innerHTML']    = (string) array_shift( $texts );
				$block['innerContent'] = array( $block['innerHTML'] );
			}
		}
	}
}
