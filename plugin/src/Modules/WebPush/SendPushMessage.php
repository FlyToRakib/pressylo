<?php
/**
 * Action: send a push message to readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Readers\Readers;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * About an article, or with own words. It cannot be called back.
 */
final class SendPushMessage extends Action {

	/**
	 * What is needed.
	 *
	 * @param ReaderPush         $push      Sends.
	 * @param ReaderPushSettings $settings  Limits.
	 * @param Articles           $articles  Who sees an article.
	 * @param PublicArticles     $published What readers may see.
	 */
	public function __construct(
		private readonly ReaderPush $push,
		private readonly ReaderPushSettings $settings,
		private readonly Articles $articles,
		private readonly PublicArticles $published,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'web_push.send_push_message',
			__( 'Send a push message', 'pressylo' ),
			__( 'Sends a push message to devices of readers, about a published article or with your own words.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_push',
			InputFields::describe(
				array(
					'audience'   => InputFields::choice( PushAudience::KINDS ),
					'article_id' => array( 'default' => 0 ) + InputFields::id( 0 ),
					'title'      => array( 'default' => '' ) + InputFields::text( 60 ),
					'text'       => array( 'default' => '' ) + InputFields::text( 150 ),
					'url'        => array( 'default' => '' ) + InputFields::text( 500 ),
				),
				array( 'audience' )
			),
			InputFields::describe( ListPushMessages::get_fields() ),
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
	 * @throws ActionException When it cannot be sent.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( PushAudience::BREAKING !== $input['audience'] && $this->settings->is_quiet() ) {
			throw new ActionException( 'quiet_time', esc_html__( 'It is the quiet time of your readers. Only breaking news can be sent now.', 'pressylo' ), 409 );
		}
		$message = $input['article_id'] ? $this->send_article( $input, $context ) : $this->send_words( $input, $context );
		$context->record_change( RecordChange::create( 'push_message', $message['id'], $message['body'], array(), array( 'audience' => $message['audience'] ) ) );
		return ListPushMessages::describe( $message );
	}

	/**
	 * About an article.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not public, or was sent already.
	 */
	private function send_article( array $input, ActionContext $context ): array {
		$this->articles->find( $input['article_id'], $context->actor );
		if ( ! $this->published->describe( $input['article_id'] ) ) {
			throw new ActionException( 'article_not_public', esc_html__( 'This article is not on the website yet.', 'pressylo' ), 409 );
		}
		return $this->push->add( $input['article_id'], $input['audience'], $context->actor->user_id ) ?? throw new ActionException( 'already_sent', esc_html__( 'These readers have got this article already.', 'pressylo' ), 409 );
	}

	/**
	 * With own words.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is missing.
	 */
	private function send_words( array $input, ActionContext $context ): array {
		$title  = sanitize_text_field( $input['title'] );
		$text   = sanitize_text_field( $input['text'] );
		$errors = array();
		if ( '' === $title ) {
			$errors['title'] = esc_html__( 'Please enter a title.', 'pressylo' );
		}
		if ( '' === $text ) {
			$errors['text'] = esc_html__( 'Please enter a text.', 'pressylo' );
		}
		// Readers trust these messages, so they lead only to this website.
		$url = '' === $input['url'] ? home_url( '/' ) : esc_url_raw( $input['url'], array( 'https', 'http' ) );
		if ( wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			$errors['url'] = esc_html__( 'Please enter an address of this website.', 'pressylo' );
		}
		if ( PushAudience::FOLLOWERS === $input['audience'] ) {
			$errors['audience'] = esc_html__( 'Followers get only messages about an article.', 'pressylo' );
		}
		if ( $errors ) {
			throw ActionException::invalid_input( $errors ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above.
		}
		return $this->push->save(
			array(
				'article_id' => null,
				'title'      => $title,
				'body'       => $text,
				'target_url' => $url,
				'audience'   => $input['audience'],
			),
			$context->actor->user_id
		);
	}
}
