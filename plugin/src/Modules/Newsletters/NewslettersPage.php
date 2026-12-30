<?php
/**
 * Page for readers: sign up, confirm, leave, and read an issue.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Forms\PublicForms;
use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPages;
use WP_User;
use Pressylo\Theme\PublicPageView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its address is /newsletters/. Search engines get only the page to sign up.
 */
final class NewslettersPage implements PublicPage {

	public const KEY = 'newsletters';

	/**
	 * What is needed.
	 *
	 * @param NewsletterRepository      $newsletters What there is.
	 * @param NewsletterIssueRepository $issues      Issues that were sent.
	 * @param PublicPages               $pages       Addresses.
	 * @param Subscribers               $subscribers Who gets what.
	 */
	public function __construct(
		private readonly NewsletterRepository $newsletters,
		private readonly NewsletterIssueRepository $issues,
		private readonly PublicPages $pages,
		private readonly Subscribers $subscribers,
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
	 * @param int    $page Number of the page. There is only one.
	 */
	public function open( string $path, int $page ): ?PublicPageView {
		if ( $page > 1 ) {
			return null;
		}
		if ( '' === $path ) {
			return new PublicPageView( __( 'Newsletters', 'pressylo' ), array( 'part' => 'sign-up' ), is_indexed: array() !== $this->newsletters->find_all( true ) );
		}
		if ( 'confirm' === $path ) {
			return new PublicPageView( __( 'Confirm your newsletters', 'pressylo' ), array( 'part' => 'confirm' ) );
		}
		if ( 'leave' === $path ) {
			return new PublicPageView( __( 'Leave a newsletter', 'pressylo' ), array( 'part' => 'leave' ) );
		}
		if ( 1 !== preg_match( '#^([^/]+)/([0-9]{1,18})$#', $path, $parts ) ) {
			return null;
		}
		$newsletter = $this->newsletters->find_by_slug( $parts[1] );
		$issue      = $newsletter ? $this->issues->find( (int) $parts[2], AccessScope::everything() ) : null;
		if ( ! $issue || $issue['newsletter_id'] !== $newsletter['id'] || '' === $issue['html'] ) {
			return null;
		}
		return new PublicPageView(
			$issue['subject'],
			array(
				'part'     => 'issue',
				'issue_id' => $issue['id'],
			)
		);
	}

	/**
	 * An issue is a page of its own, with the design of the email.
	 */
	public function show_issue(): void {
		$view = $this->pages->get_current_view();
		if ( self::KEY !== $this->pages->get_current_key() || ! $view || 'issue' !== $view->data['part'] ) {
			return;
		}
		$issue = $this->issues->find( (int) $view->data['issue_id'], AccessScope::everything() );
		if ( $issue ) {
			header( 'Content-Type: text/html; charset=utf-8' );
			header( 'X-Robots-Tag: noindex' );
			echo str_replace( NewsletterWriter::LEAVE_MARK, esc_url( $this->pages->get_url( self::KEY ) ), $issue['html'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every value was escaped in the template of the email.
			exit;
		}
	}

	/**
	 * Prints what the plugin itself shows on this page.
	 */
	public function print_panel(): void {
		$view = $this->pages->get_current_view();
		if ( self::KEY !== $this->pages->get_current_key() || ! $view ) {
			return;
		}
		$token = array(
			'token' => array(
				'label' => '',
				'kind'  => 'hidden',
			),
		);
		echo '<div class="pressylo-panel">';
		if ( 'confirm' === $view->data['part'] ) {
			PublicForms::print( 'newsletters.confirm_subscription', $token, __( 'Yes, send them to me', 'pressylo' ), __( 'Thank you. The next issue comes to you.', 'pressylo' ) );
		} elseif ( 'leave' === $view->data['part'] ) {
			$fields = $token + array(
				'is_everything' => array(
					'label' => __( 'Leave all newsletters, not only this one', 'pressylo' ),
					'kind'  => 'checkbox',
				),
			);
			PublicForms::print( 'newsletters.end_subscription', $fields, __( 'Leave', 'pressylo' ), __( 'Done. You get no more of these emails.', 'pressylo' ) );
		} else {
			$this->print_form();
		}
		echo '</div>';
	}

	/**
	 * Prints the choice of a reader with an account.
	 *
	 * @param WP_User $user The reader.
	 */
	public function print_choice( WP_User $user ): void {
		$found = $this->newsletters->find_all( true );
		if ( ! $found ) {
			return;
		}
		$chosen = $this->subscribers->get_choice( $user );
		echo '<section><h2>' . esc_html__( 'Newsletters', 'pressylo' ) . '</h2>';
		PublicForms::print(
			'newsletters.update_own_subscriptions',
			array(
				'newsletter_ids' => array(
					'label'   => __( 'Which ones do you want by email?', 'pressylo' ),
					'kind'    => 'checkboxes',
					'choices' => array_map(
						static fn( array $newsletter ): array => array(
							'value'     => $newsletter['id'],
							'label'     => $newsletter['name'],
							'is_chosen' => in_array( $newsletter['id'], $chosen, true ),
						),
						$found
					),
				),
			),
			__( 'Save', 'pressylo' ),
			__( 'Saved.', 'pressylo' )
		);
		echo '</section>';
	}

	/**
	 * Prints the form to sign up. Nothing without a newsletter.
	 *
	 * @param int $newsletter_id Only for this one. 0 for all.
	 */
	public function print_form( int $newsletter_id = 0 ): void {
		$found = array_values( array_filter( $this->newsletters->find_all( true ), static fn( array $newsletter ): bool => 0 === $newsletter_id || $newsletter['id'] === $newsletter_id ) );
		if ( ! $found ) {
			if ( self::KEY === $this->pages->get_current_key() ) {
				echo '<p>' . esc_html__( 'There is no newsletter at the moment.', 'pressylo' ) . '</p>';
			}
			return;
		}
		$fields = array(
			'newsletter_ids' => count( $found ) > 1 ? array(
				'label'   => __( 'Which ones?', 'pressylo' ),
				'kind'    => 'checkboxes',
				'choices' => array_map(
					static fn( array $newsletter ): array => array(
						'value'     => $newsletter['id'],
						'label'     => '' === $newsletter['description'] ? $newsletter['name'] : "{$newsletter['name']} – {$newsletter['description']}",
						'is_chosen' => false,
					),
					$found
				),
			) : array(
				'label' => '',
				'kind'  => 'hidden',
				'value' => $found[0]['id'],
			),
			'email'          => array(
				'label'        => __( 'Email address', 'pressylo' ),
				'kind'         => 'email',
				'is_required'  => true,
				'most'         => 190,
				'autocomplete' => 'email',
			),
			'has_agreed'     => array(
				'label'       => Subscribers::get_consent_text(),
				'kind'        => 'checkbox',
				'is_required' => true,
			),
		);
		if ( 1 === count( $found ) ) {
			echo '<p><strong>' . esc_html( $found[0]['name'] ) . '</strong>' . ( '' === $found[0]['description'] ? '' : '<br>' . esc_html( $found[0]['description'] ) ) . '</p>';
		}
		PublicForms::print( 'newsletters.subscribe_to_newsletter', $fields, __( 'Sign up', 'pressylo' ), __( 'Please look into your emails. Press the button in the one we have just sent you.', 'pressylo' ), 'newsletter' );
	}
}
