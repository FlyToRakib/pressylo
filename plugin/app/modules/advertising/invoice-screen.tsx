/**
 * One invoice, as it is printed, with its payments.
 */
import {
	Form,
	type FormField,
	Loaded,
	Question,
	RecordHistory,
} from '@pressylo/app';
import {
	can,
	formatDate,
	formatNumber,
	getStart,
	getToday,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	Dialog,
	IconButton,
	Menu,
	Notice,
	PageHeader,
	Row,
	showMessage,
} from '@pressylo/ui';
import { Link, useNavigate, useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Ellipsis, Printer } from 'lucide-react';
import { useState } from 'react';
import {
	cancelInvoice,
	creditInvoice,
	getInvoice,
	type Invoice,
	recordAdPayment,
	sendInvoice,
} from './ad-actions';
import { getInvoiceStates, getLabel, getPaymentMethods } from './ad-names';
import { formatMoney, MoneyField, StateBadge } from './ad-parts';

type Step = 'pay' | 'send' | 'cancel' | 'credit';

/**
 * E.g. "VAT 7.5%".
 *
 * @param invoice The invoice.
 */
const getTaxLabel = ( invoice: Invoice ) =>
	sprintf(
		/* translators: 1: name of the tax, 2: number. */
		__( '%1$s %2$s%%', 'pressylo' ),
		invoice.tax_name || __( 'Tax', 'pressylo' ),
		formatNumber( invoice.tax_rate / 100, invoice.tax_rate % 100 ? 2 : 0 )
	);

/** The paper itself. Black on white, also when it is printed at night. */
function Paper( { invoice }: { invoice: Invoice } ) {
	const money = ( amount: number ) => formatMoney( amount, invoice.currency );
	const sums: Array< [ string, string ] > = [
		[ __( 'Sum', 'pressylo' ), money( invoice.net_amount ) ],
		...( invoice.discount_amount
			? [
					[
						__( 'Discount', 'pressylo' ),
						money( -invoice.discount_amount ),
					] as [ string, string ],
				]
			: [] ),
		...( invoice.tax_amount
			? [
					[ getTaxLabel( invoice ), money( invoice.tax_amount ) ] as [
						string,
						string,
					],
				]
			: [] ),
	];
	const { from, to } = invoice;
	const { logo_url: logo } = getStart();
	return (
		<article className="rounded-lg border border-line bg-white p-6 text-black sm:p-10 print:border-0 print:p-0">
			<header className="flex flex-wrap justify-between gap-6">
				<div>
					{ logo && (
						<img
							src={ logo }
							alt=""
							className="mb-3 h-12 max-w-60 object-contain object-left rtl:object-right"
						/>
					) }
					<strong className="text-lg">{ from.name }</strong>
					<p className="whitespace-pre-line">{ from.address }</p>
				</div>
				<div className="sm:text-end">
					<h2 className="text-lg font-semibold">
						{ invoice.credits_invoice_id
							? __( 'Credit note', 'pressylo' )
							: __( 'Invoice', 'pressylo' ) }
					</h2>
					<p>{ invoice.invoice_number }</p>
					<p>{ formatDate( invoice.issued_on ) }</p>
				</div>
			</header>
			<address className="mt-8 not-italic">
				<strong>{ to.name }</strong>
				{ to.contact_name && <p>{ to.contact_name }</p> }
				<p className="whitespace-pre-line">{ to.address }</p>
				{ to.tax_number && (
					<p>
						{ sprintf(
							/* translators: %s: number. */
							__( 'Tax number: %s', 'pressylo' ),
							to.tax_number
						) }
					</p>
				) }
			</address>
			<div className="mt-8 overflow-x-auto">
				<table className="w-full border-collapse">
					<thead>
						<tr className="border-b-2 border-black text-start">
							<th className="py-2 pe-3 text-start">
								{ __( 'What', 'pressylo' ) }
							</th>
							<th className="px-3 py-2 text-end">
								{ __( 'How many', 'pressylo' ) }
							</th>
							<th className="px-3 py-2 text-end">
								{ __( 'Price', 'pressylo' ) }
							</th>
							<th className="py-2 ps-3 text-end">
								{ __( 'Amount', 'pressylo' ) }
							</th>
						</tr>
					</thead>
					<tbody>
						{ invoice.invoice_lines.map( ( line, index ) => (
							<tr
								key={ index }
								className="border-b border-black/20 align-top"
							>
								<td className="py-2 pe-3 break-words">
									{ line.label }
								</td>
								<td className="px-3 py-2 text-end whitespace-nowrap">
									{ formatNumber( line.quantity ) }
								</td>
								<td className="px-3 py-2 text-end whitespace-nowrap">
									{ money( line.unit_amount ) }
									{ line.price_model === 'cpm' && (
										<small className="block">
											{ __(
												'per 1,000 views',
												'pressylo'
											) }
										</small>
									) }
								</td>
								<td className="py-2 ps-3 text-end whitespace-nowrap">
									{ money( line.amount ) }
								</td>
							</tr>
						) ) }
					</tbody>
					<tfoot>
						{ sums.map( ( [ name, amount ] ) => (
							<tr key={ name }>
								<th
									colSpan={ 3 }
									className="px-3 pt-2 text-end font-normal"
								>
									{ name }
								</th>
								<td className="ps-3 pt-2 text-end whitespace-nowrap">
									{ amount }
								</td>
							</tr>
						) ) }
						<tr className="font-semibold">
							<th colSpan={ 3 } className="px-3 pt-3 text-end">
								{ __( 'Total', 'pressylo' ) }
							</th>
							<td className="ps-3 pt-3 text-end whitespace-nowrap">
								{ money( invoice.total_amount ) }
							</td>
						</tr>
					</tfoot>
				</table>
			</div>
			{ ! invoice.credits_invoice_id && (
				<p className="mt-8 font-semibold">
					{ sprintf(
						/* translators: %s: date. */
						__( 'Please pay until %s.', 'pressylo' ),
						formatDate( invoice.due_on )
					) }
				</p>
			) }
			{ invoice.note && (
				<p className="mt-3 whitespace-pre-line">{ invoice.note }</p>
			) }
		</article>
	);
}

/** Forms for a payment and for a credit note. */
function MoneyDialog( {
	invoice,
	step,
	onClose,
}: {
	invoice: Invoice;
	step: 'pay' | 'credit';
	onClose: () => void;
} ) {
	const fixedInput = { invoice_id: invoice.id, version: invoice.version };
	const isPayment = step === 'pay';
	const amount: FormField = {
		name: 'amount',
		label: __( 'Amount', 'pressylo' ),
		kind: 'custom',
		isRequired: true,
		isHalf: true,
		render: ( { value, error, onChange } ) => (
			<MoneyField
				label={ __( 'Amount', 'pressylo' ) }
				help={
					isPayment
						? __( 'Below zero takes a mistake back.', 'pressylo' )
						: __(
								'Without tax. 0 for the whole invoice.',
								'pressylo'
							)
				}
				unit={ invoice.currency }
				amount={ Number( value ) }
				error={ error }
				{ ...( isPayment && {
					minValue: Number.NEGATIVE_INFINITY,
				} ) }
				onChange={ ( sum ) => onChange( String( sum ) ) }
			/>
		),
	};
	const shared = {
		fixedInput,
		hasOtherParts: true,
		prepare: ( values: Record< string, unknown > ) => ( {
			...values,
			amount: Number( values.amount ),
		} ),
		submitLabel: __( 'Save', 'pressylo' ),
		onCancel: onClose,
		onFinished: () => {
			showMessage( __( 'It was saved.', 'pressylo' ) );
			onClose();
		},
	};
	return (
		<Dialog
			title={
				isPayment
					? __( 'Write down a payment', 'pressylo' )
					: __( 'Write a credit note', 'pressylo' )
			}
			isOpen
			onClose={ onClose }
		>
			{ isPayment ? (
				<Form
					{ ...shared }
					action={ recordAdPayment }
					values={ {
						amount: String( invoice.open_amount ),
						paid_on: getToday(),
						method: 'bank',
						reference: '',
					} }
					fields={ [
						amount,
						{
							name: 'paid_on',
							label: __( 'Paid on', 'pressylo' ),
							kind: 'date',
							isRequired: true,
							isHalf: true,
						},
						{
							name: 'method',
							label: __( 'How', 'pressylo' ),
							kind: 'choice',
							choices: getPaymentMethods(),
							isHalf: true,
						},
						{
							name: 'reference',
							label: __( 'Number or note', 'pressylo' ),
							kind: 'text',
							isHalf: true,
						},
					] }
				/>
			) : (
				<Form
					{ ...shared }
					action={ creditInvoice }
					values={ { amount: '0', reason: '' } }
					fields={ [
						amount,
						{
							name: 'reason',
							label: __( 'Reason', 'pressylo' ),
							kind: 'text',
							isRequired: true,
						},
					] }
				/>
			) }
		</Dialog>
	);
}

function InvoiceSteps( { invoice }: { invoice: Invoice } ) {
	const [ step, setStep ] = useState< Step | null >( null );
	const navigate = useNavigate();
	const close = () => setStep( null );
	const send = useChange( sendInvoice, {
		onFinished: () => {
			showMessage( __( 'The invoice was sent.', 'pressylo' ) );
			close();
		},
	} );
	const cancel = useChange( cancelInvoice, { onFinished: close } );
	const target = { invoice_id: invoice.id, version: invoice.version };
	const isValid = invoice.status !== 'cancelled';
	const isCredit = invoice.credits_invoice_id > 0;
	return (
		<div className="flex flex-wrap items-center gap-2 print:hidden">
			{ invoice.is_overdue ? (
				<Badge tone="danger">{ __( 'Overdue', 'pressylo' ) }</Badge>
			) : (
				<StateBadge
					states={ getInvoiceStates() }
					value={ invoice.status }
				/>
			) }
			<span className="text-muted">
				{ sprintf(
					/* translators: %s: amount. */
					__( 'Still open: %s', 'pressylo' ),
					formatMoney( invoice.open_amount, invoice.currency )
				) }
			</span>
			<span className="ms-auto flex flex-wrap gap-2">
				<Button icon={ Printer } onPress={ () => window.print() }>
					{ __( 'Print or save as PDF', 'pressylo' ) }
				</Button>
				{ can( 'manage_ad_money' ) && isValid && (
					<>
						<Button onPress={ () => setStep( 'send' ) }>
							{ __( 'Send', 'pressylo' ) }
						</Button>
						{ ! isCredit && (
							<Button
								kind="main"
								onPress={ () => setStep( 'pay' ) }
							>
								{ __( 'Payment', 'pressylo' ) }
							</Button>
						) }
						<Menu
							label={ __( 'More', 'pressylo' ) }
							trigger={
								<IconButton
									icon={ Ellipsis }
									label={ __( 'More', 'pressylo' ) }
								/>
							}
							items={ [
								{
									key: 'order',
									label: __( 'Open the order', 'pressylo' ),
									onSelect: () =>
										void navigate( {
											to: `/ads/orders/${ invoice.order_id }`,
										} ),
								},
								...( isCredit
									? []
									: [
											{
												key: 'credit',
												label: __(
													'Write a credit note',
													'pressylo'
												),
												onSelect: () =>
													setStep( 'credit' ),
											},
											{
												key: 'cancel',
												label: __(
													'Cancel the invoice',
													'pressylo'
												),
												isDanger: true,
												onSelect: () =>
													setStep( 'cancel' ),
											},
										] ),
							] }
						/>
					</>
				) }
			</span>
			{ ( step === 'pay' || step === 'credit' ) && (
				<MoneyDialog
					invoice={ invoice }
					step={ step }
					onClose={ close }
				/>
			) }
			{ step === 'send' && (
				<Question
					title={ __( 'Send the invoice?', 'pressylo' ) }
					confirmLabel={ __( 'Send', 'pressylo' ) }
					isPending={ send.isPending }
					error={ send.error }
					isDanger={ false }
					onClose={ close }
					onConfirm={ () => send.mutate( target ) }
				>
					{ sprintf(
						/* translators: %s: email address. */
						__( 'It goes to %s.', 'pressylo' ),
						invoice.to.email || '–'
					) }
				</Question>
			) }
			{ step === 'cancel' && (
				<Question
					title={ __( 'Cancel the invoice?', 'pressylo' ) }
					confirmLabel={ __( 'Cancel the invoice', 'pressylo' ) }
					isPending={ cancel.isPending }
					error={ cancel.error }
					onClose={ close }
					onConfirm={ () => cancel.mutate( target ) }
				>
					{ __(
						'Its number stays used. The order can be billed again.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}

export default function InvoiceScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const invoice = useAction( getInvoice, { invoice_id: id } );
	return (
		<Loaded questions={ [ invoice ] }>
			{ () => (
				<>
					<div className="print:hidden">
						<PageHeader
							title={ invoice.data!.invoice_number }
							history={
								<RecordHistory
									type="ad_invoice"
									id={ invoice.data!.id! }
									permission="view_own_campaigns"
								/>
							}
							description={ invoice.data!.advertiser_name }
						/>
					</div>
					<div className="grid gap-4">
						<InvoiceSteps invoice={ invoice.data! } />
						{ invoice.data!.credits_invoice_id > 0 && (
							<Notice tone="info">
								<Link
									to={ `/ads/invoices/${ invoice.data!.credits_invoice_id }` }
									className="font-semibold underline"
								>
									{ __(
										'It credits this invoice.',
										'pressylo'
									) }
								</Link>
							</Notice>
						) }
						<Paper invoice={ invoice.data! } />
						{ invoice.data!.payments.length > 0 && (
							<div className="print:hidden">
								<Card title={ __( 'Payments', 'pressylo' ) }>
									{ invoice.data!.payments.map(
										( payment ) => (
											<Row
												key={ payment.id }
												title={ formatMoney(
													payment.amount,
													invoice.data!.currency
												) }
											>
												{ [
													formatDate(
														payment.paid_on
													),
													getLabel(
														getPaymentMethods(),
														payment.method
													),
													payment.reference,
												]
													.filter( Boolean )
													.join( ' · ' ) }
											</Row>
										)
									) }
								</Card>
							</div>
						) }
					</div>
				</>
			) }
		</Loaded>
	);
}
