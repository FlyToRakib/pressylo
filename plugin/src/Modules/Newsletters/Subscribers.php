<?php
/**
 * Signing up and leaving.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Extension\EmailText;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Limits\RateLimiter;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\EmailSuppressionRepository;
use Pressylo\Platform\Mail\EmailTexts;
use Pressylo\Platform\Mail\Mailer;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nobody gets a newsletter without having said yes in an email.
 */
final class Subscribers {

	public const UNCONFIRMED_DAYS = 7;

	/**
	 * Emails to one address in a day. Else somebody could annoy others with them.
	 */
	private const MOST_EMAILS = 3;

	/**
	 * What is needed.
	 *
	 * @param SubscriberRepository       $people       All of them.
	 * @param NewsletterRepository       $newsletters  What there is.
	 * @param SubscriberLinks            $links        Links in emails.
	 * @param Mailer                     $mailer       Sends the question.
	 * @param EmailSuppressionRepository $suppressions Addresses that get nothing.
	 * @param RateLimiter                $limiter      Counts.
	 * @param EmailTexts                 $texts        Words that the newspaper can change.
	 */
	public function __construct(
		private readonly SubscriberRepository $people,
		private readonly NewsletterRepository $newsletters,
		private readonly SubscriberLinks $links,
		private readonly Mailer $mailer,
		private readonly EmailSuppressionRepository $suppressions,
		private readonly RateLimiter $limiter,
		private readonly EmailTexts $texts,
	) {
	}

	/**
	 * What a person agrees to. The same words stand in the form.
	 */
	public static function get_consent_text(): string {
		return __( 'I want to get these newsletters by email. I can leave with one click at any time.', 'pressylo' );
	}

	/**
	 * Which of these newsletters can be chosen now.
	 *
	 * @param list<int> $ids What was sent.
	 * @return array<int, string> Names by id.
	 */
	public function get_open( array $ids ): array {
		return array_intersect_key( array_column( $this->newsletters->find_all( true ), 'name', 'id' ), array_flip( $ids ) );
	}

	/**
	 * Somebody wants newsletters. The answer never tells whether an address is
	 * known.
	 *
	 * @param string             $email       Email address.
	 * @param array<int, string> $newsletters Of get_open().
	 */
	public function sign_up( string $email, array $newsletters ): void {
		$person = $this->people->find_by_email( $email );
		if ( ! $person ) {
			$this->people->add( $email, '', SubscriberRepository::UNCONFIRMED, self::get_consent_text() );
			$person = $this->people->find_by_email( $email );
		}
		if ( ! $person ) {
			return;
		}
		$is_known = SubscriberRepository::ACTIVE === $person['status'] && ! array_diff( array_keys( $newsletters ), $this->people->find_newsletters( $person['id'], true ) );
		$this->people->subscribe( $person['id'], array_keys( $newsletters ), SubscriberRepository::UNCONFIRMED );
		if ( $this->limiter->count( 'newsletter_question:' . SubscriberRepository::get_hash( $email ), self::MOST_EMAILS, DAY_IN_SECONDS ) > 0 ) {
			return;
		}
		$list  = implode( ', ', $newsletters );
		$known = $this->texts->write( 'newsletters.already_subscribed', get_locale(), array( 'newsletters' => $list ) );
		$this->mailer->queue(
			$is_known ? new EmailMessage(
				$person['email'],
				'newsletters.already_subscribed',
				get_locale(),
				$known['subject'],
				$known['lines'],
				is_requested: true
			) : $this->write_question( $person['email'], $list, $this->links->get_confirm_url( $person['id'] ) )
		);
	}

	/**
	 * Words that the newspaper can change.
	 *
	 * @return list<EmailText>
	 */
	public static function get_texts(): array {
		$names = array( 'newsletters' => __( 'Names of the newsletters', 'pressylo' ) );
		return array(
			new EmailText(
				'newsletters.confirm_subscription',
				__( 'New subscriber of a newsletter', 'pressylo' ),
				'newsletters',
				static fn(): array => array(
					'title' => __( 'Please confirm: newsletters of {publication_name}', 'pressylo' ),
					'text'  => __( 'You want to get: {newsletters}.', 'pressylo' ) . "\n\n" . __( 'Please press the button, so that we know it was really you. If it was not you, do nothing. Then you get nothing.', 'pressylo' ),
				),
				$names,
				__( 'Yes, send them to me', 'pressylo' )
			),
			new EmailText(
				'newsletters.already_subscribed',
				__( 'Somebody subscribes a second time', 'pressylo' ),
				'newsletters',
				static fn(): array => array(
					'title' => __( 'You already get the newsletters of {publication_name}', 'pressylo' ),
					'text'  => __( 'Somebody has just entered your address for: {newsletters}. You get this already, so there is nothing to do.', 'pressylo' ),
				),
				$names
			),
		);
	}

	/**
	 * The email that asks whether the address is right.
	 *
	 * @param string $email Address.
	 * @param string $names  Names of newsletters.
	 * @param string $url   Address of the button.
	 */
	public function write_question( string $email, string $names, string $url ): EmailMessage {
		$words = $this->texts->write( 'newsletters.confirm_subscription', get_locale(), array( 'newsletters' => $names ) );
		return new EmailMessage(
			$email,
			'newsletters.confirm_subscription',
			get_locale(),
			$words['subject'],
			$words['lines'],
			__( 'Yes, send them to me', 'pressylo' ),
			$url,
			is_requested: true,
			priority: JobRunner::PRIORITY_URGENT
		);
	}

	/**
	 * Somebody pressed the button in the email.
	 *
	 * @param string $token From the link.
	 * @return array{id: int, newsletter_ids: list<int>}|null Null when the link is wrong or too old.
	 */
	public function confirm( string $token ): ?array {
		$id     = $this->links->read_confirm( $token );
		$person = $id ? $this->people->find( $id ) : null;
		if ( ! $person ) {
			return null;
		}
		if ( $this->people->confirm( $id ) > 0 ) {
			$this->people->set_status( $id, SubscriberRepository::ACTIVE, self::get_consent_text() );
			$this->suppressions->remove( $person['email'], EmailSuppressionRepository::COMPLAINT );
			$newsletter_ids = $this->people->find_newsletters( $id, true );
			Events::send(
				'subscriber_confirmed',
				array(
					'subscriber_id'  => $id,
					'newsletter_ids' => $newsletter_ids,
				),
				Actor::for_system()
			);
		}
		$newsletter_ids = $this->people->find_newsletters( $id, true );
		return $newsletter_ids ? array(
			'id'             => $id,
			'newsletter_ids' => $newsletter_ids,
		) : null;
	}

	/**
	 * What a person with an account chooses. Their address is confirmed already.
	 *
	 * @param WP_User   $user           The reader.
	 * @param list<int> $newsletter_ids Everything they want. All others end.
	 */
	public function choose( WP_User $user, array $newsletter_ids ): void {
		$wanted = array_keys( $this->get_open( $newsletter_ids ) );
		$person = $this->people->find_by_email( $user->user_email );
		if ( ! $person && ! $wanted ) {
			return;
		}
		if ( ! $person ) {
			$this->people->add( $user->user_email, $user->display_name, SubscriberRepository::ACTIVE, self::get_consent_text(), $user->ID );
			$person = $this->people->find_by_email( $user->user_email );
		}
		if ( ! $person ) {
			return;
		}
		foreach ( array_diff( $this->people->find_newsletters( $person['id'], true ), $wanted ) as $newsletter_id ) {
			$this->people->leave( $person['id'], $newsletter_id );
		}
		if ( $wanted ) {
			$this->people->subscribe( $person['id'], $wanted, SubscriberRepository::ACTIVE );
			$this->people->set_status( $person['id'], SubscriberRepository::ACTIVE, self::get_consent_text() );
		}
	}

	/**
	 * What a person with an account gets.
	 *
	 * @param WP_User $user The reader.
	 * @return list<int>
	 */
	public function get_choice( WP_User $user ): array {
		$person = $this->people->find_by_email( $user->user_email );
		return $person && SubscriberRepository::ACTIVE === $person['status'] ? $this->people->find_newsletters( $person['id'], true ) : array();
	}

	/**
	 * Somebody leaves with the link in an email.
	 *
	 * @param string $token         From the link.
	 * @param bool   $is_everything All newsletters, not only this one.
	 * @return int The subscriber. 0 when the link is wrong.
	 */
	public function leave( string $token, bool $is_everything ): int {
		$found = $this->links->read_leave( $token );
		if ( ! $found ) {
			return 0;
		}
		$this->people->leave( $found[0], $is_everything ? 0 : $found[1] );
		return $found[0];
	}

	/**
	 * Adds people who agreed somewhere else. Those who left stay away.
	 *
	 * @param list<array{email: string, name: string}> $people         Who.
	 * @param list<int>                                $newsletter_ids What they get.
	 * @param string                                   $consent        How they agreed.
	 * @return array{added_count: int, skipped_count: int, wrong: list<string>}
	 */
	public function import( array $people, array $newsletter_ids, string $consent ): array {
		$result = array(
			'added_count'   => 0,
			'skipped_count' => 0,
			'wrong'         => array(),
		);
		foreach ( $people as $wanted ) {
			$email = trim( $wanted['email'] );
			if ( ! is_email( $email ) || strlen( $email ) > 190 ) {
				$result['wrong'][] = $email;
				continue;
			}
			$person = $this->people->find_by_email( $email );
			if ( ! $person ) {
				$this->people->add( $email, mb_substr( sanitize_text_field( $wanted['name'] ), 0, 120 ), SubscriberRepository::ACTIVE, $consent );
				$person = $this->people->find_by_email( $email );
			}
			$has_left = $person && ( in_array( $person['status'], array( SubscriberRepository::LEFT, SubscriberRepository::STOPPED ), true ) || $this->suppressions->is_blocked( $email ) );
			if ( ! $person || $has_left ) {
				++$result['skipped_count'];
				continue;
			}
			$known = $this->people->find_newsletters( $person['id'], false );
			$new   = array_values( array_diff( $newsletter_ids, $known ) );
			if ( SubscriberRepository::UNCONFIRMED === $person['status'] ) {
				$this->people->set_status( $person['id'], SubscriberRepository::ACTIVE, $consent );
				$this->people->confirm( $person['id'] );
			}
			$this->people->subscribe( $person['id'], $new, SubscriberRepository::ACTIVE );
			++$result[ $new ? 'added_count' : 'skipped_count' ];
		}
		return $result;
	}
}
