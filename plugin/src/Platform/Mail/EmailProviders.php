<?php
/**
 * All services that send emails.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Extension\EmailProvider;
use Pressylo\Extension\Registry;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Mail\Providers\AmazonSes;
use Pressylo\Platform\Mail\Providers\Brevo;
use Pressylo\Platform\Mail\Providers\GoogleWorkspace;
use Pressylo\Platform\Mail\Providers\Mailgun;
use Pressylo\Platform\Mail\Providers\Microsoft365;
use Pressylo\Platform\Mail\Providers\Postmark;
use Pressylo\Platform\Mail\Providers\Resend;
use Pressylo\Platform\Mail\Providers\SendGrid;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Made when first needed.
 */
final class EmailProviders {

	/**
	 * All of them.
	 *
	 * @var Registry<EmailProvider>|null
	 */
	private ?Registry $providers = null;

	/**
	 * What is needed.
	 *
	 * @param HttpClient $client Sends requests.
	 */
	public function __construct( private readonly HttpClient $client ) {
	}

	/**
	 * All of them.
	 *
	 * @return array<string, EmailProvider> By key.
	 */
	public function get_all(): array {
		if ( ! $this->providers ) {
			$this->providers = new Registry( EmailProvider::class );
			$this->providers->add(
				new AmazonSes( $this->client ),
				new Brevo( $this->client ),
				new Mailgun( $this->client ),
				new Postmark( $this->client ),
				new Resend( $this->client ),
				new SendGrid( $this->client ),
				new GoogleWorkspace( $this->client ),
				new Microsoft365( $this->client )
			);
			/**
			 * Adds another service that sends emails.
			 *
			 * @since 0.1.0
			 *
			 * @param Registry<EmailProvider> $registry All services.
			 * @param HttpClient              $client   For the constructor.
			 */
			do_action( 'pressylo_register_email_providers', $this->providers, $this->client );
		}
		return $this->providers->get_all();
	}

	/**
	 * One of them.
	 *
	 * @param string $key Its key.
	 * @throws ActionException When there is none.
	 */
	public function get( string $key ): EmailProvider {
		return $this->get_all()[ $key ] ?? throw ActionException::not_found();
	}
}
