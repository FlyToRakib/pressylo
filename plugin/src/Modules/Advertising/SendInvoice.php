<?php
/**
 * Send an invoice.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class SendInvoice extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdInvoices   $invoices Finds it.
	 * @param InvoiceEmail $email    Writes and sends it.
	 */
	public function __construct(
		private readonly AdInvoices $invoices,
		private readonly InvoiceEmail $email,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.send_invoice',
			__( 'Send an invoice', 'pressylo' ),
			__( 'Sends an invoice to the advertiser by email.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ad_money',
			InputFields::describe(
				array(
					'invoice_id' => InputFields::id(),
					'version'    => InputFields::id(),
				)
			),
			InputFields::describe( AdInvoices::get_all_fields() ),
			AuditGroup::Money,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		return $this->email->send( $this->invoices->find( $input['invoice_id'], $context->scope ), $input['version'], $context );
	}
}
