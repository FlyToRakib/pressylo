<?php
/**
 * How far an article is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress only knows draft, pending, scheduled and published. The status of
 * WordPress always wins, and the stage follows it.
 */
enum ArticleStage: string {
	case Writing     = 'writing';
	case Returned    = 'returned';
	case SectionEdit = 'section_edit';
	case CopyEdit    = 'copy_edit';
	case FactCheck   = 'fact_check';
	case LegalReview = 'legal_review';
	case Ready       = 'ready';
	case Scheduled   = 'scheduled';
	case Published   = 'published';
	case Spiked      = 'spiked';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Writing     => __( 'Writing', 'pressylo' ),
			self::Returned    => __( 'Returned', 'pressylo' ),
			self::SectionEdit => __( 'Section edit', 'pressylo' ),
			self::CopyEdit    => __( 'Copy edit', 'pressylo' ),
			self::FactCheck   => __( 'Fact-check', 'pressylo' ),
			self::LegalReview => __( 'Legal review', 'pressylo' ),
			self::Ready       => __( 'Ready', 'pressylo' ),
			self::Scheduled   => __( 'Scheduled', 'pressylo' ),
			self::Published   => __( 'Published', 'pressylo' ),
			self::Spiked      => __( 'Spiked', 'pressylo' ),
		};
	}

	/**
	 * The status that WordPress has in this stage.
	 */
	public function get_post_status(): string {
		return match ( $this ) {
			self::Writing, self::Returned, self::Spiked => 'draft',
			self::Scheduled                             => 'future',
			self::Published                             => 'publish',
			default                                     => 'pending',
		};
	}

	/**
	 * The stage after WordPress, wp-admin or another plugin has set a status.
	 *
	 * @param string $post_status Status of WordPress.
	 * @param self   $before      The stage until now.
	 */
	public static function follow( string $post_status, self $before ): self {
		if ( 'private' === $post_status ) {
			return self::Published;
		}
		if ( $before->get_post_status() === $post_status ) {
			return $before;
		}
		return match ( $post_status ) {
			'publish' => self::Published,
			'future'  => self::Scheduled,
			'pending' => self::SectionEdit,
			'draft'   => self::Writing,
			// Trash and what other plugins invent: it comes back where it was.
			default   => $before,
		};
	}
}
