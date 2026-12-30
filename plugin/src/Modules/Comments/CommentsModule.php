<?php
/**
 * Module: comments of readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A fast screen for the comments of WordPress.
 */
final class CommentsModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'comments';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Comments', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Approve, answer and highlight comments of readers, and block words.', 'pressylo' );
	}

	/**
	 * Modules it cannot work without.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'articles' );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		$container->get( Comments::class )->start();
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'moderate_comments', __( 'Look after comments of readers', 'pressylo' ), 'comments' ) );
		$registries->public_events->add( new PublicEvent( 'comment_approved', __( 'A comment of a reader is public', 'pressylo' ), 'comments', has_article: true, is_once: true ) );
		$registries->inbox_sources->add( $container->get( CommentInbox::class ) );
		$registries->notification_types->add( $container->get( CommentsWait::class ), new CommentPublished(), new CommentAnswered() );
		$registries->actions->add_classes(
			$container,
			ListComments::class,
			ApproveComment::class,
			ReplyToComment::class,
			EditComment::class,
			MarkCommentAsSpam::class,
			TrashComment::class,
			HighlightComment::class,
			GetCommentRules::class,
			UpdateCommentRules::class
		);
	}
}
