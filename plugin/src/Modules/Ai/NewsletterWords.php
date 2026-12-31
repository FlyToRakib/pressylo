<?php
/**
 * Subject and first words of a newsletter.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only from articles that every reader can see.
 */
final class NewsletterWords {

	private const MOST_ARTICLES = 12;

	/**
	 * What is needed.
	 *
	 * @param AiCalls        $calls        Asks the service.
	 * @param AiInstructions $instructions Rules of the house.
	 * @param PublicArticles $articles     Articles as readers see them.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly AiInstructions $instructions,
		private readonly PublicArticles $articles,
	) {
	}

	/**
	 * Writes them.
	 *
	 * @param list<int> $article_ids  Articles of the issue.
	 * @param int       $user_id      Who asks. 0 when it is automatic.
	 * @param bool      $is_automatic Whether no person has asked for it.
	 * @return array{subject: string, introduction: string}
	 * @throws ActionException When there are no articles, or no answer.
	 */
	public function write( array $article_ids, int $user_id, bool $is_automatic = false ): array {
		$stories = array();
		foreach ( array_slice( $article_ids, 0, self::MOST_ARTICLES ) as $id ) {
			$article = 'publish' === get_post_status( $id ) ? $this->articles->describe( $id ) : null;
			if ( $article && ! $article['is_retracted'] ) {
				$stories[] = '- ' . wp_strip_all_tags( "{$article['headline']}: {$article['standfirst']}" );
			}
		}
		if ( ! $stories ) {
			throw new ActionException( 'ai_no_text', esc_html__( 'Choose some articles first.', 'pressylo' ), 409 );
		}
		$text = array( 'type' => 'string' );
		$data = $this->calls->ask(
			AiTask::ChannelTexts,
			new AiRequest(
				$this->instructions->write( 'You write the newsletter of this newspaper.' ),
				AiInstructions::mark( 'articles of this issue', implode( "\n", $stories ) ) . "\n\nWrite the subject of the email, at most 60 letters, about the most important story. Then an introduction of two or three sentences that makes readers curious about the first stories. No greeting with a name, no exclamation marks, and nothing that does not stand here.",
				InputFields::describe(
					array(
						'subject'      => $text,
						'introduction' => $text,
					)
				)
			),
			$user_id,
			$is_automatic
		)->data ?? array();
		return array(
			'subject'      => AiText::shorten( $data['subject'] ?? '', 150 ),
			'introduction' => AiText::shorten( $data['introduction'] ?? '', 1000 ),
		);
	}

	/**
	 * Fills in what is missing in an issue that was made by itself.
	 *
	 * @param array<string, string> $words       "subject" and "introduction".
	 * @param list<int>             $article_ids Articles of the issue.
	 * @return array<string, string>
	 */
	public function fill( array $words, array $article_ids ): array {
		if ( ! $this->calls->is_on( AiTask::ChannelTexts, true ) ) {
			return $words;
		}
		try {
			return array_filter( $words ) + array_filter( $this->write( $article_ids, 0, true ) ) + $words;
		} catch ( ActionException ) {
			// The newsletter goes out in time, with the first headline as its subject.
			return $words;
		}
	}
}
