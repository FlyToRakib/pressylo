/**
 * All invoices and what is still open.
 */
import { ListPage } from '@pressylo/app';
import { formatDate } from '@pressylo/data';
import { Badge } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { ReceiptText } from 'lucide-react';
import { listInvoices } from './ad-actions';
import { getInvoiceStates } from './ad-names';
import { formatMoney, StateBadge } from './ad-parts';

export default function InvoicesScreen() {
	return (
		<ListPage
			screen="invoices"
			title={ __( 'Invoices', 'pressylo' ) }
			action={ listInvoices }
			searchLabel={ __( 'Search by number', 'pressylo' ) }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getInvoiceStates(),
				},
			] }
			hiddenFilters={ [ 'advertiser_id', 'order_id' ] }
			columns={ [
				{
					key: 'invoice_number',
					label: __( 'Number', 'pressylo' ),
					isTitle: true,
					render: ( { id, invoice_number: number } ) => (
						<Link
							to={ `/ads/invoices/${ id }` }
							className="inline-flex min-h-11 items-center font-semibold hover:underline"
						>
							{ number }
						</Link>
					),
				},
				{
					key: 'advertiser_name',
					label: __( 'Advertiser', 'pressylo' ),
					render: ( { advertiser_name: name } ) => name,
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status, is_overdue: isOverdue } ) =>
						isOverdue ? (
							<Badge tone="danger">
								{ __( 'Overdue', 'pressylo' ) }
							</Badge>
						) : (
							<StateBadge
								states={ getInvoiceStates() }
								value={ status }
							/>
						),
				},
				{
					key: 'issued_on',
					label: __( 'Date', 'pressylo' ),
					render: ( { issued_on: day } ) => formatDate( day ),
				},
				{
					key: 'due_on',
					label: __( 'Pay until', 'pressylo' ),
					render: ( { due_on: day } ) => formatDate( day ),
				},
				{
					key: 'total_amount',
					label: __( 'Total', 'pressylo' ),
					isNumber: true,
					render: ( { total_amount: amount, currency } ) =>
						formatMoney( amount, currency ),
				},
				{
					key: 'open_amount',
					label: __( 'Still open', 'pressylo' ),
					isNumber: true,
					render: ( { open_amount: amount, currency } ) =>
						formatMoney( amount, currency ),
				},
			] }
			empty={ {
				icon: ReceiptText,
				title: __( 'No invoices yet', 'pressylo' ),
				text: __( 'An invoice is written from an order.', 'pressylo' ),
			} }
		/>
	);
}
