<?php
/**
 * Pages of notices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Classifieds;

use Pressylo\Platform\Forms\PublicForms;
use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPages;
use Pressylo\Theme\PublicPageView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "/classifieds/", "/classifieds/jobs/", "/classifieds/12/" and the form
 * "/classifieds/new/".
 */
final class ClassifiedsPage implements PublicPage {

	public const KEY  = 'classifieds';
	public const FORM = 'classified';

	private const NEW      = 'new';
	private const PER_PAGE = 30;

	/**
	 * What is needed.
	 *
	 * @param Classifieds $classifieds The notices.
	 * @param PublicPages $pages       Tells which page is open.
	 */
	public function __construct(
		private readonly Classifieds $classifieds,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * First part of its address.
	 */
	public function get_base(): string {
		return self::KEY;
	}

	/**
	 * What it shows.
	 *
	 * @param string $path Rest of the address.
	 * @param int    $page Number of the page.
	 */
	public function open( string $path, int $page ): ?PublicPageView {
		$data = array(
			'notice'     => array(),
			'notices'    => array(),
			'categories' => $this->classifieds->list_categories(),
			'category'   => $path,
			'new_url'    => $this->pages->get_url( self::KEY, self::NEW ),
			'is_new'     => self::NEW === $path,
			'has_more'   => false,
		);
		if ( self::NEW === $path ) {
			return 1 === $page ? new PublicPageView( __( 'Place a notice', 'pressylo' ), $data ) : null;
		}
		if ( ctype_digit( $path ) ) {
			$notice = 1 === $page ? $this->classifieds->find_one_public( (int) $path ) : null;
			return $notice ? new PublicPageView( $notice['title'], array( 'notice' => $notice ) + $data, is_indexed: 'obituaries' !== $notice['category'] ) : null;
		}
		$category = ClassifiedCategory::tryFrom( $path );
		if ( ! $category && '' !== $path ) {
			return null;
		}
		$notices = $this->classifieds->find_public( self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE, $path );
		return ! $notices && $page > 1 ? null : new PublicPageView(
			$category?->get_label() ?? __( 'Classifieds', 'pressylo' ),
			array(
				'notices'  => $notices,
				'has_more' => self::PER_PAGE === count( $notices ),
			) + $data,
			is_indexed: array() !== $notices
		);
	}

	/**
	 * Prints the form for readers.
	 */
	public function print_form(): void {
		if ( self::KEY !== $this->pages->get_current_key() ) {
			return;
		}
		echo '<div class="pressylo-panel"><p>' . esc_html__( 'We look at every notice before it appears. What you write here, also how to reach you, is public until the notice ends.', 'pressylo' ) . '</p>';
		PublicForms::print(
			'classifieds.submit_classified',
			array(
				'category'   => array(
					'label'   => __( 'Kind', 'pressylo' ),
					'kind'    => 'choice',
					'choices' => array_map(
						static fn( ClassifiedCategory $category ): array => array(
							'value' => $category->value,
							'label' => $category->get_label(),
						),
						ClassifiedCategory::cases()
					),
				),
				'title'      => array(
					'label'       => __( 'Title', 'pressylo' ),
					'is_required' => true,
					'most'        => 160,
				),
				'body'       => array(
					'label'       => __( 'Text', 'pressylo' ),
					'kind'        => 'long_text',
					'is_required' => true,
					'most'        => 5000,
				),
				'price_text' => array(
					'label' => __( 'Price or salary', 'pressylo' ),
					'most'  => 80,
				),
				'contact'    => array(
					'label'       => __( 'How to reach you', 'pressylo' ),
					'help'        => __( 'Readers see this: a phone number, an email address or a place.', 'pressylo' ),
					'is_required' => true,
					'most'        => 500,
				),
			),
			__( 'Send', 'pressylo' ),
			__( 'Thank you. We look at your notice soon.', 'pressylo' ),
			self::FORM
		);
		echo '</div>';
	}
}
