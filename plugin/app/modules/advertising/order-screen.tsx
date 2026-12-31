/**
 * One order with its lines.
 */
import {
	DateField,
	Loaded,
	Question,
	useLeaveWarning,
	useOpened,
	RecordHistory,
} from '@pressylo/app';
import {
	ActionError,
	can,
	formatDate,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Button,
	Card,
	Facts,
	getButtonClasses,
	IconButton,
	Notice,
	NumberField,
	PageHeader,
	Row,
	SelectField,
	showError,
	TextField,
	UnsavedChanges,
} from '@pressylo/ui';
import { Link, useNavigate, useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
	type AdOrder,
	cancelAdOrder,
	getAdOrder,
	getRateCard,
	issueInvoice,
	listCampaigns,
	type RateCard,
	updateAdOrder,
} from './ad-actions';
import {
	getLabel,
	getLineTypes,
	getOrderStates,
	getPriceModels,
} from './ad-names';
import { formatMoney, MoneyField, StateBadge } from './ad-parts';

/** A line with a name of its own while it is not saved. */
type Line = AdOrder[ 'lines' ][ number ] & { key: string };

/** A thousand views have one price. */
const VIEWS_PER_PRICE = 1000;

/** A discount counts hundredths of a percent. */
const RATE_PARTS = 10_000;

const getAmount = ( {
	price_model: model,
	quantity,
	unit_amount: price,
}: Pick< Line, 'price_model' | 'quantity' | 'unit_amount' > ) =>
	Math.round(
		( quantity * price ) / ( model === 'cpm' ? VIEWS_PER_PRICE : 1 )
	);

/** What the server keeps of a line. It calculates the rest. */
const pickSaved = ( line: Line ) => ( {
	id: line.id,
	line_type: line.line_type,
	label: line.label,
	campaign_id: line.campaign_id,
	price_model: line.price_model,
	quantity: line.quantity,
	unit_amount: line.unit_amount,
} );

const QUANTITY_LABELS = (): Record< string, string > => ( {
	fixed: __( 'How many', 'pressylo' ),
	cpm: __( 'Views', 'pressylo' ),
	cpc: __( 'Clicks', 'pressylo' ),
} );

function LineFields( {
	line,
	campaigns,
	currency,
	errors,
	onChange,
	onRemove,
}: {
	line: Line;
	campaigns: Array< { value: string; label: string } >;
	currency: string;
	errors: ( field: string ) => string | undefined;
	onChange: ( changes: Partial< Line > ) => void;
	onRemove: () => void;
} ) {
	return (
		<div
			role="group"
			aria-label={ line.label || __( 'New line', 'pressylo' ) }
			className="grid gap-3 border-t border-line py-4 first:border-t-0 first:pt-0 sm:grid-cols-2 lg:grid-cols-4"
		>
			<SelectField
				label={ __( 'What', 'pressylo' ) }
				choices={ getLineTypes() }
				value={ line.line_type }
				error={ errors( 'line_type' ) }
				onChange={ ( type ) =>
					onChange( {
						line_type: type as 'campaign',
						...( type !== 'campaign' && { campaign_id: 0 } ),
						...( ! line.label && {
							label: getLabel( getLineTypes(), type ),
						} ),
					} )
				}
			/>
			<div className="lg:col-span-2">
				<TextField
					label={ __( 'Text on the invoice', 'pressylo' ) }
					value={ line.label }
					maxLength={ 190 }
					error={ errors( 'label' ) }
					isRequired
					onChange={ ( label ) => onChange( { label } ) }
				/>
			</div>
			{ line.line_type === 'campaign' && (
				<SelectField
					label={ __( 'Campaign', 'pressylo' ) }
					choices={ [
						{ value: '0', label: __( 'None yet', 'pressylo' ) },
						...campaigns,
					] }
					value={ String( line.campaign_id ) }
					error={ errors( 'campaign_id' ) }
					onChange={ ( id ) =>
						onChange( { campaign_id: Number( id ) } )
					}
				/>
			) }
			<SelectField
				label={ __( 'How it is paid', 'pressylo' ) }
				choices={ getPriceModels() }
				value={ line.price_model }
				onChange={ ( model ) =>
					onChange( { price_model: model as 'fixed' } )
				}
			/>
			<NumberField
				label={ QUANTITY_LABELS()[ line.price_model ]! }
				value={ line.quantity }
				minValue={ 1 }
				maxValue={ 10_000_000 }
				error={ errors( 'quantity' ) }
				onChange={ ( quantity ) => onChange( { quantity } ) }
			/>
			<MoneyField
				label={ __( 'Price', 'pressylo' ) }
				unit={ currency }
				amount={ line.unit_amount }
				error={ errors( 'unit_amount' ) }
				onChange={ ( amount ) => onChange( { unit_amount: amount } ) }
			/>
			<div className="flex items-end justify-between gap-2">
				<span className="pb-2 font-semibold">
					{ formatMoney( getAmount( line ), currency ) }
				</span>
				<IconButton
					icon={ Trash2 }
					label={ __( 'Remove this line', 'pressylo' ) }
					isDisabled={ line.billed_amount > 0 }
					onPress={ onRemove }
				/>
			</div>
		</div>
	);
}

/** Prices of the list that become lines with one click. */
function PriceChoice( {
	card,
	onChoose,
}: {
	card: RateCard;
	onChoose: ( price: RateCard[ 'prices' ][ number ] ) => void;
} ) {
	return (
		<div className="max-w-md">
			<SelectField
				label={ __( 'Add from the price list', 'pressylo' ) }
				choices={ [
					{ value: '', label: __( 'Please choose', 'pressylo' ) },
					...card.prices.map( ( price, place ) => ( {
						value: String( place ),
						label: `${ price.label } · ${ formatMoney( price.unit_amount, card.currency ) } · ${ getLabel( getPriceModels(), price.price_model ) }`,
					} ) ),
				] }
				value=""
				onChange={ ( place ) => {
					const price = card.prices[ Number( place ) ];
					if ( place && price ) {
						onChoose( price );
					}
				} }
			/>
		</div>
	);
}

/**
 * Discount of the price list for a sum.
 *
 * @param card The price list.
 * @param sum  In hundredths.
 */
const getDiscount = ( card: RateCard | undefined, sum: number ) => {
	const rate = Math.max(
		0,
		...( card?.discounts ?? [] )
			.filter( ( { from_amount: from } ) => sum > 0 && sum >= from )
			.map( ( one ) => one.rate )
	);
	return Math.round( ( sum * rate ) / RATE_PARTS );
};

/** Sums as the server has calculated them. */
const Sums = ( { order }: { order: AdOrder } ) => {
	const money = ( amount: number ) => formatMoney( amount, order.currency );
	return (
		<Facts
			facts={ [
				[ __( 'Sum', 'pressylo' ), money( order.net_amount ) ],
				[
					__( 'Discount', 'pressylo' ),
					order.discount_amount
						? money( -order.discount_amount )
						: '',
				],
				[ __( 'Tax', 'pressylo' ), money( order.tax_amount ) ],
				[
					__( 'Total', 'pressylo' ),
					<strong key="total">
						{ money( order.total_amount ) }
					</strong>,
				],
				[
					__( 'Not billed yet', 'pressylo' ),
					money( order.open_amount ),
				],
			] }
		/>
	);
};

function OrderSteps( {
	order,
	isChanged,
}: {
	order: AdOrder;
	isChanged: boolean;
} ) {
	const [ asked, setAsked ] = useState< 'cancel' | 'bill' | null >( null );
	const navigate = useNavigate();
	const update = useChange( updateAdOrder );
	const cancel = useChange( cancelAdOrder, {
		onFinished: () => setAsked( null ),
	} );
	const issue = useChange( issueInvoice, {
		onFinished: ( { id } ) =>
			void navigate( { to: `/ads/invoices/${ id }` } ),
	} );
	const target = { order_id: order.id, version: order.version };
	return (
		<div className="flex flex-wrap items-center gap-2">
			<StateBadge states={ getOrderStates() } value={ order.status } />
			<span className="ms-auto flex flex-wrap gap-2">
				<Link
					to="/ads/invoices"
					search={ { order_id: order.id } as never }
					className={ getButtonClasses() }
				>
					{ __( 'Invoices', 'pressylo' ) }
				</Link>
				{ can( 'manage_campaigns' ) && order.status !== 'cancelled' && (
					<Button onPress={ () => setAsked( 'cancel' ) }>
						{ __( 'Cancel the order', 'pressylo' ) }
					</Button>
				) }
				{ can( 'manage_own_orders' ) && order.status === 'draft' && (
					<Button
						kind="main"
						isDisabled={ isChanged || ! order.lines.length }
						isPending={ update.isPending }
						onPress={ () =>
							update.mutate(
								{ ...target, is_confirmed: true },
								{ onError: showError }
							)
						}
					>
						{ __( 'Confirm', 'pressylo' ) }
					</Button>
				) }
				{ can( 'manage_ad_money' ) &&
					order.status !== 'draft' &&
					order.open_amount > 0 && (
						<Button
							kind="main"
							isDisabled={ isChanged }
							onPress={ () => setAsked( 'bill' ) }
						>
							{ __( 'Write an invoice', 'pressylo' ) }
						</Button>
					) }
			</span>
			{ asked === 'cancel' && (
				<Question
					title={ __( 'Cancel the order?', 'pressylo' ) }
					confirmLabel={ __( 'Cancel the order', 'pressylo' ) }
					isPending={ cancel.isPending }
					error={ cancel.error }
					onClose={ () => setAsked( null ) }
					onConfirm={ () => cancel.mutate( target ) }
				>
					{ __(
						'Its campaigns end now. What was delivered can still be billed.',
						'pressylo'
					) }
				</Question>
			) }
			{ asked === 'bill' && (
				<Question
					title={ __( 'Write an invoice?', 'pressylo' ) }
					confirmLabel={ __( 'Write the invoice', 'pressylo' ) }
					isPending={ issue.isPending }
					error={ issue.error }
					isDanger={ false }
					onClose={ () => setAsked( null ) }
					onConfirm={ () => issue.mutate( { order_id: order.id } ) }
				>
					{ __(
						'It bills everything that is not billed yet. It gets the next number and cannot be changed later.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}

function OrderForm( { order }: { order: AdOrder } ) {
	const first = useOpened( order );
	const [ start ] = useState( () => ( {
		starts_on: first.starts_on ?? '',
		ends_on: first.ends_on ?? '',
		discount_amount: first.discount_amount,
		note: first.note,
		lines: first.lines.map( ( line ): Line => ( {
			...line,
			key: `saved-${ line.id }`,
		} ) ),
	} ) );
	const [ values, setValues ] = useState( start );
	const [ added, setAdded ] = useState( 0 );
	const save = useChange( updateAdOrder );
	const campaigns = useAction( listCampaigns, {
		filter: { advertiser_id: first.advertiser_id },
	} );
	const change = ( changes: Partial< typeof values > ) =>
		setValues( { ...values, ...changes } );
	const isChanged = JSON.stringify( values ) !== JSON.stringify( start );
	useLeaveWarning( isChanged && ! save.isSuccess );
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const { lines } = values;
	const card = useAction( getRateCard, {} ).data;
	const usual = getDiscount(
		card,
		lines.reduce( ( sum, line ) => sum + getAmount( line ), 0 )
	);
	const addLine = ( line: Partial< Line > ) => {
		setAdded( added + 1 );
		change( {
			lines: [
				...lines,
				{
					key: `new-${ added }`,
					id: 0,
					line_type: 'campaign',
					label: '',
					campaign_id: 0,
					campaign_name: '',
					price_model: 'fixed',
					quantity: 1,
					unit_amount: 0,
					amount: 0,
					billed_amount: 0,
					...line,
				},
			],
		} );
	};
	return (
		<div className="grid gap-4">
			<OrderSteps order={ order } isChanged={ isChanged } />
			{ save.error && (
				<Notice tone="danger">
					<p>{ save.error.message }</p>
					{ errors.lines && <p>{ errors.lines }</p> }
				</Notice>
			) }
			<Card title={ __( 'What is sold', 'pressylo' ) }>
				{ lines.map( ( line, index ) => (
					<LineFields
						key={ line.key }
						line={ line }
						currency={ first.currency }
						campaigns={ ( campaigns.data?.items ?? [] ).map(
							( { id, name } ) => ( {
								value: String( id ),
								label: name ?? '',
							} )
						) }
						errors={ ( field ) =>
							errors[ `lines.${ index }.${ field }` ]
						}
						onChange={ ( changes ) =>
							change( {
								lines: lines.map( ( one ) =>
									one === line ? { ...one, ...changes } : one
								),
							} )
						}
						onRemove={ () =>
							change( {
								lines: lines.filter( ( one ) => one !== line ),
							} )
						}
					/>
				) ) }
				<div className="grid gap-4">
					<div>
						<Button icon={ Plus } onPress={ () => addLine( {} ) }>
							{ __( 'Add a line', 'pressylo' ) }
						</Button>
					</div>
					{ card && card.prices.length > 0 && (
						<PriceChoice
							card={ card }
							onChoose={ ( price ) =>
								addLine( {
									...price,
									quantity:
										price.price_model === 'cpm'
											? VIEWS_PER_PRICE
											: 1,
								} )
							}
						/>
					) }
				</div>
			</Card>
			<Card title={ __( 'About', 'pressylo' ) }>
				<div className="grid gap-4 sm:grid-cols-2">
					<DateField
						label={ __( 'Begins', 'pressylo' ) }
						value={ values.starts_on }
						error={ errors.starts_on }
						onChange={ ( day ) => change( { starts_on: day } ) }
					/>
					<DateField
						label={ __( 'Ends', 'pressylo' ) }
						value={ values.ends_on }
						error={ errors.ends_on }
						onChange={ ( day ) => change( { ends_on: day } ) }
					/>
					<div className="grid content-start gap-2">
						<MoneyField
							label={ __( 'Discount', 'pressylo' ) }
							unit={ first.currency }
							amount={ values.discount_amount }
							error={ errors.discount_amount }
							onChange={ ( amount ) =>
								change( { discount_amount: amount } )
							}
						/>
						{ usual > 0 && usual !== values.discount_amount && (
							<div>
								<Button
									onPress={ () =>
										change( { discount_amount: usual } )
									}
								>
									{ sprintf(
										/* translators: %s: amount of money. */
										__( 'Price list: %s', 'pressylo' ),
										formatMoney( usual, first.currency )
									) }
								</Button>
							</div>
						) }
					</div>
					<div className="sm:col-span-2">
						<TextField
							label={ __( 'Note for us', 'pressylo' ) }
							value={ values.note }
							rows={ 3 }
							maxLength={ 1000 }
							onChange={ ( note ) => change( { note } ) }
						/>
					</div>
				</div>
			</Card>
			<Card title={ __( 'Amounts', 'pressylo' ) }>
				{ isChanged ? (
					<p className="text-muted">
						{ __(
							'They are calculated when you save.',
							'pressylo'
						) }
					</p>
				) : (
					<Sums order={ order } />
				) }
			</Card>
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ save.isPending }
				onReset={ () => setValues( start ) }
				onSave={ () =>
					save.mutate( {
						order_id: first.id,
						version: first.version,
						...values,
						lines: lines.map( pickSaved ),
					} )
				}
			/>
		</div>
	);
}

/** For somebody who may only look, and for a cancelled order. */
const OrderFacts = ( { order }: { order: AdOrder } ) => (
	<div className="grid gap-4">
		<OrderSteps order={ order } isChanged={ false } />
		<Card title={ __( 'What is sold', 'pressylo' ) }>
			{ order.lines.map( ( line ) => (
				<Row
					key={ line.id }
					title={ line.label }
					end={ formatMoney( line.amount, order.currency ) }
				>
					{ `${ getLabel( getPriceModels(), line.price_model ) } · ${ formatNumber( line.quantity ) } × ${ formatMoney( line.unit_amount, order.currency ) }` }
				</Row>
			) ) }
		</Card>
		<Card title={ __( 'Amounts', 'pressylo' ) }>
			<Sums order={ order } />
		</Card>
	</div>
);

export default function OrderScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const order = useAction( getAdOrder, { order_id: id } );
	return (
		<Loaded questions={ [ order ] }>
			{ () => (
				<>
					<PageHeader
						title={ order.data!.order_number }
						history={
							<RecordHistory
								type="ad_order"
								id={ order.data!.id! }
								permission="view_own_campaigns"
							/>
						}
						description={ `${ order.data!.advertiser_name } · ${ formatDate( order.data!.created_at ) }` }
					/>
					{ can( 'manage_own_orders' ) &&
					order.data!.status !== 'cancelled' ? (
						<OrderForm
							key={ order.data!.version }
							order={ order.data! }
						/>
					) : (
						<OrderFacts order={ order.data! } />
					) }
				</>
			) }
		</Loaded>
	);
}
