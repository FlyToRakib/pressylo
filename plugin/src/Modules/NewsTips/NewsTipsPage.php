<?php
/**
 * Page: send a news tip.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use Pressylo\Platform\Forms\PublicForms;
use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPages;
use Pressylo\Theme\PublicPageView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Without ads, without counting and without anything from other servers.
 */
final class NewsTipsPage implements PublicPage {

	public const KEY  = 'tips';
	public const FORM = 'news_tip';

	/**
	 * What is needed.
	 *
	 * @param PublicPages $pages Tells which page is open.
	 */
	public function __construct( private readonly PublicPages $pages ) {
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
	 * @param string $path Rest of the address. There is none.
	 * @param int    $page Number of the page. There is only one.
	 */
	public function open( string $path, int $page ): ?PublicPageView {
		return '' === $path && $page < 2 ? new PublicPageView( __( 'Send us a tip', 'pressylo' ), is_indexed: true ) : null;
	}

	/**
	 * Whether it is open now.
	 */
	public function is_open(): bool {
		return self::KEY === $this->pages->get_current_key();
	}

	/**
	 * Prints the form.
	 */
	public function print_panel(): void {
		if ( ! $this->is_open() ) {
			return;
		}
		echo '<div class="pressylo-panel">';
		foreach (
			array(
				__( 'You know something that people should know? Tell us. You need not say who you are.', 'pressylo' ),
				__( 'Only a few people here can read it, and we store it encrypted. We do not store your address on the internet, and we delete tips after some months.', 'pressylo' ),
				__( 'Please be careful all the same: this form is not fully protected. The company that runs our server, or your internet provider, may see that you were here. Never use a computer or network of your employer.', 'pressylo' ),
			) as $words
		) {
			echo '<p>' . esc_html( $words ) . '</p>';
		}
		PublicForms::print(
			'news_tips.submit_news_tip',
			array(
				'subject' => array(
					'label'       => __( 'What is it about?', 'pressylo' ),
					'is_required' => true,
				),
				'text'    => array(
					'label'       => __( 'What do you know, and how do you know it?', 'pressylo' ),
					'kind'        => 'long_text',
					'is_required' => true,
					'most'        => 20000,
				),
				'files'   => array(
					'label'   => __( 'Pictures or documents', 'pressylo' ),
					'kind'    => 'files',
					'help'    => sprintf(
						/* translators: %s: a size, e.g. "8 MB". */
						__( 'At most three files, together %s. A picture can hold hidden details, such as the place where it was taken.', 'pressylo' ),
						(string) size_format( TipFiles::get_most_bytes() )
					),
					'most'    => TipFiles::get_most_bytes(),
					'endings' => TipFiles::ENDINGS,
				),
				'contact' => array(
					'label' => __( 'How can we reach you?', 'pressylo' ),
					'help'  => __( 'Only if you like. Without it we cannot ask you anything.', 'pressylo' ),
					'most'  => 300,
				),
			),
			__( 'Send', 'pressylo' ),
			__( 'Thank you. We have got your tip.', 'pressylo' ),
			self::FORM
		);
		echo '</div>';
	}
}
