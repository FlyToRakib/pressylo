<?php
/**
 * Action: quotes of an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nobody may be quoted with words that do not stand in the article.
 */
final class SuggestQuotes extends Action {

	private const MOST = 5;

	/**
	 * What is needed.
	 *
	 * @param WritingHelp $help     Asks.
	 * @param Articles    $articles Reads the text again.
	 */
	public function __construct( private readonly WritingHelp $help, private readonly Articles $articles ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.suggest_quotes',
			__( 'Find the best quotes', 'pressylo' ),
			__( 'Finds quotes in an article that fit on a photocard, with the person who said them. Every word stands in the article.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( array( 'quotes' => InputFields::describe_list( self::get_fields() ) ) ),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 20,
			saves_itself: true
		);
	}

	/**
	 * What is known about a quote.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'text' => $text,
			'name' => $text,
			'role' => $text,
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$data   = $this->help->ask( $input['article_id'], $context->actor, AiTask::WritingHelp, 'You choose quotes for pictures in social networks.', 'Find up to five direct quotes in this article that are short, strong and clear without the text around them. Copy each one word by word, without the quotation marks. Give the name of the person who said it, and their role, exactly as the article says. An empty list when nobody is quoted.', array( 'quotes' => InputFields::describe_list( self::get_fields() ) ), false );
		$text   = self::simplify( ArticleMaterial::write_plain( $this->articles->find_editable( $input['article_id'], $context->actor )[0]->post_content ) );
		$quotes = array();
		foreach ( $data['quotes'] ?? array() as $quote ) {
			$words = trim( (string) ( $quote['text'] ?? '' ), " \n\t\"“”„«»" );
			$name  = trim( (string) ( $quote['name'] ?? '' ) );
			if ( '' !== $words && '' !== $name && mb_strlen( $words ) <= 300 && str_contains( $text, self::simplify( $words ) ) && str_contains( $text, self::simplify( $name ) ) ) {
				$quotes[] = array(
					'text' => $words,
					'name' => AiText::shorten( $name, 120 ),
					'role' => AiText::shorten( (string) ( $quote['role'] ?? '' ), 120 ),
				);
			}
		}
		return array( 'quotes' => array_slice( $quotes, 0, self::MOST ) );
	}

	/**
	 * The same words, however spaces and quotation marks are written.
	 *
	 * @param string $text Any text.
	 */
	private static function simplify( string $text ): string {
		return mb_strtolower( trim( (string) preg_replace( array( '/[‘’]/u', '/[“”„«»]/u', '/\s+/u' ), array( "'", '"', ' ' ), $text ) ) );
	}
}
