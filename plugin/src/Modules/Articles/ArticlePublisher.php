<?php
/**
 * Makes articles public.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Audit\RecordChange;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What must be right before readers see it. Buttons, API, AI and automations
 * all come here.
 */
final class ArticlePublisher {

	/**
	 * What is needed.
	 *
	 * @param ArticleWriter $writer Saves articles.
	 */
	public function __construct( private readonly ArticleWriter $writer ) {
	}

	/**
	 * Publishes an article now, or plans it.
	 *
	 * @param WP_Post              $post    The article.
	 * @param array<string, mixed> $row     Its row.
	 * @param int                  $version Version that the person has seen.
	 * @param Actor                $actor   Who does it.
	 * @param int                  $time    When, as Unix time. 0 for now.
	 * @throws ActionException When something is missing.
	 */
	public function publish( WP_Post $post, array $row, int $version, Actor $actor, int $time = 0 ): RecordChange {
		$errors = array();
		if ( '' === trim( $post->post_title ) ) {
			$errors['headline'] = esc_html__( 'The headline is missing.', 'pressylo' );
		}
		if ( '' === ArticleText::strip( $post->post_content ) && ! $row['lead_media'] && ! ArticleText::find_files( $post->post_content ) ) {
			$errors['content'] = esc_html__( 'The article is empty.', 'pressylo' );
		}
		if ( $errors ) {
			throw ActionException::invalid_input( $errors ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above, one by one.
		}
		if ( ArticleVisibility::is_under_embargo( $row, $time ? gmdate( 'Y-m-d H:i:s', $time ) : '' ) ) {
			throw new ActionException( 'under_embargo', esc_html__( 'This article is under embargo and cannot be published yet.', 'pressylo' ), 409 );
		}
		if ( null !== $row['expires_at'] && $row['expires_at'] <= gmdate( 'Y-m-d H:i:s', $time ? $time : time() ) ) {
			throw new ActionException( 'is_over', esc_html__( 'This article ends before it would be published. Please change its end first.', 'pressylo' ), 409 );
		}
		$problems = PublishingRules::find_problems( $row, $actor );
		if ( $problems ) {
			throw new ActionException( 'not_approved', esc_html( implode( ' ', $problems ) ), 409 );
		}
		// Something that was public before keeps its day.
		$keeps_date = ! $time && 'future' !== $post->post_status && '0000-00-00 00:00:00' !== $post->post_date_gmt && $post->post_date_gmt <= gmdate( 'Y-m-d H:i:s' );
		$date       = gmdate( 'Y-m-d H:i:s', $time ? $time : time() );
		$core       = array( 'post_status' => $time ? 'future' : 'publish' ) + ( $keeps_date ? array() : array(
			'edit_date'     => true,
			'post_date'     => get_date_from_gmt( $date ),
			'post_date_gmt' => $date,
		) );
		$state      = array( 'retracted_at' => null ) + ( PublishingRules::needs_review( $row, $actor ) ? array(
			'needs_review'  => true,
			'review_limits' => PublishingRules::get_review_limits( $row, $actor ),
		) : array() );
		return $this->writer->save( $post, $row, $version, array(), $actor, state: $state, core: $core );
	}
}
