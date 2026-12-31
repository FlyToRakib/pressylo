<?php
/**
 * Writes a whole article, step by step.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleLanguage;
use Pressylo\Modules\Articles\ArticleText;
use Pressylo\Modules\Articles\BlockText;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything is saved with the rights of the person who has asked for it.
 */
final class DraftWriter {

	private const MOST_SECONDS = 120;
	private const QUOTE_SIZE   = 60;

	/**
	 * What is needed.
	 *
	 * @param AiDraftRepository $drafts       Saves the steps.
	 * @param AiCalls           $calls        Asks the service.
	 * @param AiInstructions    $instructions Rules of the house.
	 * @param AiAccount         $account      Tells what the service can.
	 * @param SourceReader      $sources      Reads pages.
	 * @param FileReader        $files        Reads files.
	 * @param ArticlePreparer   $preparer     Fills in what stands around the text.
	 * @param Articles          $articles     Finds articles.
	 * @param ArticleTranslator $translator   Translates texts.
	 * @param ActionRunner      $actions      Saves with the rights of the person.
	 */
	public function __construct(
		private readonly AiDraftRepository $drafts,
		private readonly AiCalls $calls,
		private readonly AiInstructions $instructions,
		private readonly AiAccount $account,
		private readonly SourceReader $sources,
		private readonly FileReader $files,
		private readonly ArticlePreparer $preparer,
		private readonly Articles $articles,
		private readonly ArticleTranslator $translator,
		private readonly ActionRunner $actions,
	) {
	}

	/**
	 * Remembers what is to be written.
	 *
	 * @param int                  $article_id The new article.
	 * @param string               $kind       "article" or "translation".
	 * @param array<string, mixed> $input      What the person wants.
	 * @param int                  $user_id    The person.
	 * @return int Number of the draft.
	 */
	public function start( int $article_id, string $kind, array $input, int $user_id ): int {
		return $this->drafts->insert(
			array(
				'article_id' => $article_id,
				'kind'       => $kind,
				'input'      => $input,
				'work'       => array(),
				'claims'     => array(),
				'open_count' => 0,
				'step'       => AiDraftStep::get_all_for( $kind )[0]->value,
				'status'     => 'working',
				'problem'    => '',
			),
			$user_id
		);
	}

	/**
	 * Does the next step.
	 *
	 * @param array<string, mixed> $draft Row of AiDraftRepository.
	 * @return bool Whether there is more to do.
	 */
	public function do_step( array $draft ): bool {
		$step  = AiDraftStep::from( $draft['step'] );
		$actor = Actor::for_user( $draft['created_by'], Surface::Ai );
		$work  = $draft['work'];
		$saved = array();
		$saves = array();
		switch ( $step ) {
			case AiDraftStep::Sources:
				$work['sources'] = $this->read_sources( $draft['input'] );
				break;
			case AiDraftStep::Facts:
				$work = $this->collect_facts( $draft['input'], $work, $draft['created_by'] ) + $work;
				break;
			case AiDraftStep::Text:
				$saves = $this->write_text( $draft, $actor );
				break;
			case AiDraftStep::Check:
				$saved           = $this->check_text( $draft, $actor );
				$work['sources'] = array_map( static fn( array $source ): array => array( 'text' => '' ) + $source, $work['sources'] ?? array() );
				break;
			case AiDraftStep::Translation:
				$work = $this->translate( $draft, $actor );
				if ( empty( $work['is_done'] ) ) {
					$this->drafts->update( $draft['id'], array( 'work' => $work ), $draft['lock_version'] );
					return true;
				}
				$saves = $work['versions'];
				$work  = array();
				break;
			case AiDraftStep::Preparation:
				$saves = $this->prepare( $draft, $actor );
		}
		if ( $saves ) {
			// 0 when a person has changed the article since our last step.
			$saved['input'] = array( 'article_version' => ( $draft['input']['article_version'] ?? 0 ) === $saves[0] ? $saves[1] : 0 ) + $draft['input'];
		}
		$next = $step->get_next( $draft['kind'] );
		$this->drafts->update(
			$draft['id'],
			$saved + array(
				'work'   => $work,
				'step'   => $next->value ?? $step->value,
				'status' => $next ? 'working' : 'finished',
			),
			$draft['lock_version']
		);
		return null !== $next;
	}

	/**
	 * Reads pages and own notes. Each gets a number.
	 *
	 * @param array<string, mixed> $input What the person wants.
	 * @return list<array{number: int, url: string, title: string, text: string, file_id?: int}>
	 */
	private function read_sources( array $input ): array {
		$sources = array();
		if ( '' !== trim( $input['material'] ) ) {
			$sources[] = array(
				'number' => 1,
				'url'    => '',
				'title'  => __( 'Your notes', 'pressylo' ),
				'text'   => trim( $input['material'] ),
			);
		}
		foreach ( $input['file_ids'] ?? array() as $id ) {
			$sources[] = array(
				'number'  => count( $sources ) + 1,
				'url'     => '',
				'title'   => get_the_title( $id ),
				'text'    => $this->files->read_text( $id ),
				'file_id' => $id,
			);
		}
		foreach ( $input['sources'] as $url ) {
			$sources[] = array(
				'number' => count( $sources ) + 1,
				'url'    => $url,
			) + $this->sources->read( $url );
		}
		return $sources;
	}

	/**
	 * Takes the facts out of the sources, and nothing else.
	 *
	 * @param array<string, mixed> $input   What the person wants.
	 * @param array<string, mixed> $work    What is there already.
	 * @param int                  $user_id The person.
	 * @return array<string, mixed>
	 */
	private function collect_facts( array $input, array $work, int $user_id ): array {
		$sources    = $work['sources'];
		$readable   = array_filter( $sources, static fn( array $source ): bool => '' !== $source['text'] );
		$may_search = $input['is_web_search_allowed'] && ( $this->account->get()[0] ?? null )?->can_search_web();
		$documents  = array();
		$text       = array();
		foreach ( $sources as $source ) {
			$document = '' === $source['text'] && isset( $source['file_id'] ) ? $this->files->read_document( $source['file_id'] ) : null;
			if ( $document ) {
				$documents[] = $document;
				$text[]      = 'Attached file ' . count( $documents ) . " is source {$source['number']}.";
			}
		}
		if ( ! $readable && ! $documents && ! $may_search ) {
			return array( 'facts' => array() );
		}
		foreach ( $readable as $source ) {
			$text[] = AiInstructions::mark( "source {$source['number']}", $source['text'] );
		}
		$first  = count( $sources ) + 1;
		$answer = $this->calls->ask(
			AiTask::WholeArticle,
			new AiRequest(
				$this->instructions->write( 'You collect facts for a reporter. You do not write the article.', false ),
				implode( "\n\n", $text ) . "\n\nTopic: {$input['topic']}\nWhat the reporter wants: {$input['instruction']}\n\nList every fact from the sources that belongs to the topic, in your own words, each with the number of its source. Copy only quotes word by word, with the name of the speaker. Note when sources contradict each other."
					. ( $may_search ? " Also search the web for what is missing. Use only serious sources. Give them numbers from {$first} on and list them." : ' Use nothing but these sources.' ),
				InputFields::describe(
					array(
						'facts'         => InputFields::describe_list(
							array(
								'text'   => array( 'type' => 'string' ),
								'source' => array( 'type' => 'integer' ),
							)
						),
						'found_sources' => InputFields::describe_list(
							array(
								'number' => array( 'type' => 'integer' ),
								'url'    => array( 'type' => 'string' ),
								'title'  => array( 'type' => 'string' ),
							)
						),
					)
				),
				$documents,
				most_tokens: 12000,
				is_difficult: true,
				most_seconds: self::MOST_SECONDS,
				may_search_web: $may_search
			),
			$user_id
		);
		foreach ( $may_search ? $answer->data['found_sources'] ?? array() : array() as $found ) {
			$url = sanitize_url( $found['url'], array( 'http', 'https' ) );
			if ( '' !== $url && $found['number'] >= $first ) {
				$sources[] = array(
					'number' => $found['number'],
					'url'    => $url,
					'title'  => AiText::shorten( $found['title'], 200 ),
					'text'   => '',
				);
			}
		}
		$numbers = array_column( $sources, 'number' );
		return array(
			'sources' => $sources,
			'facts'   => array_slice( array_values( array_filter( $answer->data['facts'] ?? array(), static fn( array $fact ): bool => in_array( $fact['source'], $numbers, true ) ) ), 0, 200 ),
		);
	}

	/**
	 * Writes the article from the facts and saves it.
	 *
	 * @param array<string, mixed> $draft The draft.
	 * @param Actor                $actor The person.
	 * @return array{int, int} Version of the article before and after.
	 * @throws ActionException When somebody has written there in the meantime.
	 */
	private function write_text( array $draft, Actor $actor ): array {
		$input              = $draft['input'];
		list( $post, $row ) = $this->articles->find( $draft['article_id'], $actor );
		if ( '' !== trim( $post->post_content ) ) {
			throw new ActionException( 'ai_not_empty', esc_html__( 'Somebody has already written here. Nothing was replaced.', 'pressylo' ), 409 );
		}
		$facts   = self::write_facts( $draft['work']['facts'] );
		$answer  = $this->calls->ask(
			AiTask::WholeArticle,
			new AiRequest(
				$this->instructions->write( 'You are a reporter and write a complete article.' ),
				( '' === $facts ? 'There are no sources. Write only what is generally known and certain, and stay careful.' : AiInstructions::mark( 'facts (number of the source in brackets)', $facts ) . "\n\nUse only these facts. Name the source in the text where readers want to know it." )
					. "\n\nTopic: {$input['topic']}\nWhat the editor wants: {$input['instruction']}\nLength: about {$input['length']} words.\nKind of article: {$input['story_format']}."
					. ( '' === $input['language'] ? ' Language: ' . ArticleLanguage::get_name( '' ) . '.' : " Language: {$input['language']}." )
					. "\n\nThe standfirst is one or two sentences. The parts are paragraphs of two to four sentences, with a heading after every three or four paragraphs of a long text.",
				InputFields::describe(
					array(
						'headline'   => array( 'type' => 'string' ),
						'standfirst' => array( 'type' => 'string' ),
						'parts'      => InputFields::describe_list(
							array(
								'kind' => array(
									'type' => 'string',
									'enum' => array( 'paragraph', 'heading', 'list', 'quote' ),
								),
								'text' => array(
									'type'        => 'string',
									'description' => 'Plain text. Points of a list stand on their own lines.',
								),
							)
						),
					)
				),
				most_tokens: 16000,
				is_difficult: true,
				most_seconds: self::MOST_SECONDS
			),
			$draft['created_by']
		);
		$article = $this->actions->run(
			'articles.update_article',
			array(
				'article_id' => $post->ID,
				'version'    => $row['lock_version'],
				'headline'   => AiText::shorten( $answer->data['headline'] ?? $input['topic'], 200 ),
				'standfirst' => AiText::shorten( $answer->data['standfirst'] ?? '', 500 ),
				'content'    => self::write_content( $answer->data['parts'] ?? array() ),
				'ai_use'     => 'written',
			),
			$actor
		);
		return array( $row['lock_version'], $article['version'] );
	}

	/**
	 * Parts as the content of an article.
	 *
	 * @param array<int, array{kind: string, text: string}> $parts The parts.
	 */
	private static function write_content( array $parts ): string {
		$html = array();
		foreach ( $parts as $part ) {
			$text = esc_html( AiText::clean_paragraphs( $part['text'] ) );
			if ( '' === $text ) {
				continue;
			}
			$html[] = match ( $part['kind'] ) {
				'heading' => "<h2>{$text}</h2>",
				'list'    => '<ul>' . implode( '', array_map( static fn( string $line ): string => '<li>' . ltrim( $line, '-*• ' ) . '</li>', array_filter( array_map( trim( ... ), explode( "\n", $text ) ) ) ) ) . '</ul>',
				'quote'   => "<blockquote><p>{$text}</p></blockquote>",
				default   => "<p>{$text}</p>",
			};
		}
		return BlockText::create( implode( "\n", $html ) );
	}

	/**
	 * Looks for sentences that no fact supports.
	 *
	 * @param array<string, mixed> $draft The draft.
	 * @param Actor                $actor The person.
	 * @return array{claims: list<array<string, mixed>>, open_count: int}
	 */
	private function check_text( array $draft, Actor $actor ): array {
		$facts  = self::write_facts( $draft['work']['facts'] );
		$claims = array();
		if ( '' === $facts ) {
			$claims[] = array(
				'text'   => '',
				'reason' => __( 'Written without sources. Check every fact.', 'pressylo' ),
			);
		} else {
			$post   = $this->articles->find( $draft['article_id'], $actor )[0];
			$text   = ArticleMaterial::write_plain( $post->post_content );
			$answer = $this->calls->ask(
				AiTask::WholeArticle,
				new AiRequest(
					$this->instructions->write( 'You check facts before an article is published. You are strict and fair.', false ),
					AiInstructions::mark( 'facts', $facts ) . "\n\n" . AiInstructions::mark( 'article', "{$post->post_title}\n{$post->post_excerpt}\n{$text}" )
						. "\n\nList every sentence of the article with a statement that the facts do not support, with a number or name that differs, or with a quote that is not word by word the same. Copy the sentence exactly. Give the reason in the language of the article. An empty list when everything is supported.",
					self::get_claim_schema(),
					is_difficult: true,
					most_seconds: self::MOST_SECONDS
				),
				$draft['created_by']
			);
			foreach ( $answer->data['claims'] ?? array() as $claim ) {
				$claims[] = array(
					'text'   => AiText::shorten( $claim['text'], 500 ),
					'reason' => AiText::shorten( $claim['reason'], 300 ),
				);
			}
		}
		$claims = array_slice( $claims, 0, 40 );
		return array(
			'claims'     => array_map( static fn( array $claim ): array => $claim + array( 'is_confirmed' => false ), $claims ),
			'open_count' => count( $claims ),
		);
	}

	/**
	 * Form of a list of sentences with a reason.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_claim_schema(): array {
		return InputFields::describe(
			array(
				'claims' => InputFields::describe_list(
					array(
						'text'   => array( 'type' => 'string' ),
						'reason' => array( 'type' => 'string' ),
					)
				),
			)
		);
	}

	/**
	 * Translates a part. The last one makes the article.
	 *
	 * @param array<string, mixed> $draft The draft.
	 * @param Actor                $actor The person.
	 * @return array<string, mixed> What is done so far.
	 */
	private function translate( array $draft, Actor $actor ): array {
		$input  = $draft['input'];
		$source = $this->articles->find( $input['source_article_id'], $actor )[0];
		$work   = $this->translator->translate_part( $source, $input['language'], $draft['work'], $draft['created_by'] );
		if ( ! empty( $work['is_done'] ) ) {
			$row     = $this->articles->find( $draft['article_id'], $actor )[1];
			$article = $this->actions->run(
				'articles.update_article',
				array(
					'article_id' => $draft['article_id'],
					'version'    => $row['lock_version'],
					'ai_use'     => 'written',
				) + $this->translator->build( $source, $work['texts'] ),
				$actor
			);

			$work['versions'] = array( $row['lock_version'], $article['version'] );
		}
		return $work;
	}

	/**
	 * Fills in what stands around the text. A draft without it is still a good draft.
	 *
	 * @param array<string, mixed> $draft The draft.
	 * @param Actor                $actor The person.
	 * @return array{int, int}|array{} Version of the article before and after. Empty when nothing was saved.
	 * @throws ActionException When the service cannot answer.
	 */
	private function prepare( array $draft, Actor $actor ): array {
		if ( ! $this->calls->is_on( AiTask::Preparation ) ) {
			return array();
		}
		list( $post, $row ) = $this->articles->find( $draft['article_id'], $actor );
		try {
			$values = $this->preparer->suggest( $post, $row, ArticlePreparer::find_empty( $post, $row ), $draft['created_by'], AiTask::Preparation )['values'];
		} catch ( ActionException $error ) {
			if ( 'ai_no_text' === $error->error_code ) {
				return array();
			}
			throw $error;
		}
		if ( ! $values ) {
			return array();
		}
		$article = $this->actions->run(
			'ai.accept_suggestions',
			array(
				'article_id' => $post->ID,
				'version'    => $row['lock_version'],
				'task'       => AiTask::Preparation->value,
				'values'     => $values,
			),
			$actor
		);
		return array( $row['lock_version'], $article['version'] );
	}

	/**
	 * Facts as lines.
	 *
	 * @param array<int, array{text: string, source: int}> $facts The facts.
	 */
	private static function write_facts( array $facts ): string {
		return implode( "\n", array_map( static fn( array $fact ): string => "- {$fact['text']} [{$fact['source']}]", $facts ) );
	}

	/**
	 * What must be looked at before an article may go online.
	 *
	 * @param array<string, mixed> $draft   The draft.
	 * @param string               $content Content of the article now.
	 * @return list<int> Numbers of claims that nobody has confirmed and that still stand in the text.
	 */
	public static function find_open_claims( array $draft, string $content ): array {
		$text = ArticleText::strip( $content );
		$open = array();
		foreach ( $draft['claims'] as $number => $claim ) {
			if ( ! $claim['is_confirmed'] && ( '' === $claim['text'] || str_contains( $text, mb_substr( $claim['text'], 0, self::QUOTE_SIZE ) ) ) ) {
				$open[] = $number;
			}
		}
		return $open;
	}
}
