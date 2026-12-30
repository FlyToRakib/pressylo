<?php
/**
 * Changes the line with breaking news.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\ArticleFields;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\EditConflictException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It is live at once.
 */
final class UpdateBreakingBar extends Action {

	/**
	 * What is needed.
	 *
	 * @param BreakingBar $bar The line.
	 */
	public function __construct( private readonly BreakingBar $bar ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.update_breaking_bar',
			__( 'Change the breaking news bar', 'pressylo' ),
			__( 'Replaces the items of the breaking news bar. Each has an article or a text with a link, and an end.', 'pressylo' ),
			ActionEffect::Write,
			'manage_breaking_bar',
			InputFields::describe(
				array(
					'version'       => InputFields::id( 0 ),
					'adds_articles' => array( 'type' => 'boolean' ),
					'items'         => array(
						'type'     => 'array',
						'maxItems' => BreakingBar::MOST_ITEMS,
						'items'    => InputFields::describe(
							array(
								'text'       => InputFields::text( 200 ),
								'url'        => InputFields::text( 500 ),
								'article_id' => InputFields::id( 0 ),
								'ends_at'    => ArticleFields::moment(),
							),
							array()
						),
					),
				),
				array( 'version', 'items' )
			),
			self::get_output_schema(),
			AuditGroup::Editorial,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When an item has neither text nor article.
	 * @throws EditConflictException When somebody changed it in the meantime.
	 */
	public function run( array $input, ActionContext $context ): array {
		$before = $this->bar->get();
		if ( $before['version'] !== $input['version'] ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Values of the record, encoded by REST.
			throw new EditConflictException( $before );
		}
		$items = array();
		foreach ( $input['items'] as $place => $item ) {
			$items[] = ActionException::name_part( "items.{$place}", static fn(): array => self::read( $item ) );
		}
		$bar = array(
			'version'       => $before['version'],
			'adds_articles' => $input['adds_articles'] ?? $before['adds_articles'],
			'items'         => $items,
		);
		$this->bar->save( $bar );
		$context->record_change( RecordChange::create( 'breaking_bar', 0, __( 'Breaking news bar', 'pressylo' ), $before, $bar ) );
		$context->raise_event( 'breaking_bar_updated', array( 'item_count' => count( $items ) ) );
		return self::describe( $this->bar );
	}

	/**
	 * Checks an item.
	 *
	 * @param array<string, mixed> $item What was sent.
	 * @return array{text: string, url: string, article_id: int, ends_at: string|null}
	 * @throws ActionException When something is wrong.
	 */
	private static function read( array $item ): array {
		$text = sanitize_text_field( $item['text'] );
		$url  = esc_url_raw( $item['url'], array( 'http', 'https' ) );
		$post = $item['article_id'] ? get_post( $item['article_id'] ) : null;
		if ( $item['article_id'] && ( ! $post || 'post' !== $post->post_type ) ) {
			throw ActionException::invalid_input( array( 'article_id' => esc_html__( 'This article does not exist.', 'pressylo' ) ) );
		}
		if ( ! $post && '' === $text ) {
			throw ActionException::invalid_input( array( 'text' => esc_html__( 'Please write a text or choose an article.', 'pressylo' ) ) );
		}
		if ( '' !== $item['url'] && '' === $url ) {
			throw ActionException::invalid_input( array( 'url' => esc_html__( 'This is not a web address.', 'pressylo' ) ) );
		}
		return array(
			'text'       => $text,
			'url'        => $url,
			'article_id' => $post ? $post->ID : 0,
			'ends_at'    => empty( $item['ends_at'] ) ? null : gmdate( 'Y-m-d H:i:s', (int) strtotime( $item['ends_at'] ) ),
		);
	}

	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_output_schema(): array {
		$text = array( 'type' => 'string' );
		return InputFields::describe(
			array(
				'version'       => array( 'type' => 'integer' ),
				'adds_articles' => array( 'type' => 'boolean' ),
				'items'         => InputFields::describe_list(
					array(
						'text'       => $text,
						'url'        => $text,
						'article_id' => array( 'type' => 'integer' ),
						'headline'   => $text,
						'ends_at'    => array( 'type' => array( 'string', 'null' ) ),
					)
				),
			)
		);
	}

	/**
	 * The answer.
	 *
	 * @param BreakingBar $bar The line.
	 * @return array<string, mixed>
	 */
	public static function describe( BreakingBar $bar ): array {
		$saved = $bar->get();
		return array(
			'items' => array_map( static fn( array $item ): array => $item + array( 'headline' => $item['article_id'] ? get_the_title( $item['article_id'] ) : '' ), $saved['items'] ),
		) + $saved;
	}
}
