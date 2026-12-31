/**
 * Price list: what each kind of ad costs, and when it gets cheaper.
 */
import { SettingsForm } from '@pressylo/app';
import {
	Button,
	Card,
	IconButton,
	NumberField,
	PageHeader,
	Row,
	SelectField,
	TextField,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Plus, Trash2 } from 'lucide-react';
import type { RateCard } from './ad-actions';
import { getLabel, getLineTypes, getPriceModels } from './ad-names';
import { formatMoney, MoneyField, useAdSlots } from './ad-parts';

type Price = RateCard[ 'prices' ][ number ];
type Discount = RateCard[ 'discounts' ][ number ];

interface PriceSettings {
	currency: string;
	prices: Price[];
	discounts: Discount[];
}

/** The server counts hundredths of a percent. */
const HUNDREDTHS = 100;
const FIRST_DISCOUNT = 500;
const MOST_PRICES = 100;
const MOST_DISCOUNTS = 10;

/**
 * A list with one entry changed, or without it.
 *
 * @param list    The list.
 * @param place   Which entry.
 * @param changes New values. Null takes it away.
 */
const replaceAt = < Item, >(
	list: Item[],
	place: number,
	changes: Partial< Item > | null
) =>
	list.flatMap( ( item, other ) => {
		if ( other !== place ) {
			return [ item ];
		}
		return changes ? [ { ...item, ...changes } ] : [];
	} );

/** Prices that belong to a place are changed with the place. */
function PlacePrices() {
	const { places, slots, currency } = useAdSlots();
	const priced = slots.filter(
		( { is_active: isActive, rate_amount: price } ) => isActive && price > 0
	);
	return (
		<Card
			title={ __( 'Places', 'pressylo' ) }
			action={
				<Link
					to="/ads/slots"
					className="inline-flex min-h-11 items-center font-semibold text-accent-text hover:underline md:min-h-6"
				>
					{ __( 'Change', 'pressylo' ) }
				</Link>
			}
		>
			{ priced.map( ( slot ) => (
				<Row
					key={ slot.key }
					title={ slot.name }
					end={ formatMoney( slot.rate_amount, currency ) }
				>
					{ getLabel( getPriceModels(), slot.rate_model ) }
				</Row>
			) ) }
			{ places.isSuccess && ! priced.length && (
				<p className="text-muted">
					{ __( 'No place has a usual price yet.', 'pressylo' ) }
				</p>
			) }
		</Card>
	);
}

export default function PricesPage() {
	return (
		<>
			<PageHeader
				title={ __( 'Price list', 'pressylo' ) }
				description={ __(
					'Sellers take these prices into an order with one click, and can still change them there.',
					'pressylo'
				) }
			/>
			<SettingsForm< PriceSettings > section="advertising">
				{ ( { values, errors, change } ) => (
					<>
						<PlacePrices />
						<Card title={ __( 'Everything else', 'pressylo' ) }>
							{ values.prices.map( ( price, place ) => (
								<div
									key={ place }
									role="group"
									aria-label={
										price.label ||
										__( 'New price', 'pressylo' )
									}
									className="grid gap-3 border-t border-line py-4 first:border-t-0 first:pt-0 sm:grid-cols-2 lg:grid-cols-4"
								>
									<SelectField
										label={ __( 'What', 'pressylo' ) }
										choices={ getLineTypes() }
										value={ price.line_type }
										onChange={ ( type ) =>
											change( {
												prices: replaceAt(
													values.prices,
													place,
													{
														line_type:
															type as 'other',
														...( type !==
															'campaign' && {
															price_model:
																'fixed',
														} ),
													}
												),
											} )
										}
									/>
									<TextField
										label={ __( 'Name', 'pressylo' ) }
										value={ price.label }
										maxLength={ 190 }
										isRequired
										error={
											errors[ `prices.${ place }.label` ]
										}
										onChange={ ( label ) =>
											change( {
												prices: replaceAt(
													values.prices,
													place,
													{ label }
												),
											} )
										}
									/>
									<SelectField
										label={ __(
											'How it is paid',
											'pressylo'
										) }
										choices={ getPriceModels().filter(
											( { value } ) =>
												value === 'fixed' ||
												price.line_type === 'campaign'
										) }
										value={ price.price_model }
										onChange={ ( model ) =>
											change( {
												prices: replaceAt(
													values.prices,
													place,
													{
														price_model:
															model as 'fixed',
													}
												),
											} )
										}
									/>
									<div className="flex items-end gap-2">
										<MoneyField
											label={ __( 'Price', 'pressylo' ) }
											unit={ values.currency }
											amount={ price.unit_amount }
											error={
												errors[
													`prices.${ place }.unit_amount`
												]
											}
											onChange={ ( amount ) =>
												change( {
													prices: replaceAt(
														values.prices,
														place,
														{ unit_amount: amount }
													),
												} )
											}
										/>
										<IconButton
											icon={ Trash2 }
											label={ __(
												'Remove this price',
												'pressylo'
											) }
											onPress={ () =>
												change( {
													prices: replaceAt(
														values.prices,
														place,
														null
													),
												} )
											}
										/>
									</div>
								</div>
							) ) }
							{ values.prices.length < MOST_PRICES && (
								<Button
									icon={ Plus }
									onPress={ () =>
										change( {
											prices: [
												...values.prices,
												{
													line_type:
														'sponsored_article',
													label: '',
													price_model: 'fixed',
													unit_amount: 0,
												},
											],
										} )
									}
								>
									{ __( 'Add a price', 'pressylo' ) }
								</Button>
							) }
						</Card>
						<Card title={ __( 'Discounts', 'pressylo' ) }>
							{ values.discounts.map( ( discount, place ) => (
								<div
									key={ place }
									className="flex flex-wrap items-end gap-3 border-t border-line py-4 first:border-t-0 first:pt-0"
								>
									<MoneyField
										label={ __(
											'For orders from',
											'pressylo'
										) }
										unit={ values.currency }
										amount={ discount.from_amount }
										onChange={ ( amount ) =>
											change( {
												discounts: replaceAt(
													values.discounts,
													place,
													{ from_amount: amount }
												),
											} )
										}
									/>
									<NumberField
										label={ __( 'Discount', 'pressylo' ) }
										unit="%"
										value={ discount.rate / HUNDREDTHS }
										minValue={ 1 / HUNDREDTHS }
										maxValue={ 100 }
										onChange={ ( rate ) =>
											change( {
												discounts: replaceAt(
													values.discounts,
													place,
													{
														rate: Math.round(
															rate * HUNDREDTHS
														),
													}
												),
											} )
										}
									/>
									<IconButton
										icon={ Trash2 }
										label={ __(
											'Remove this discount',
											'pressylo'
										) }
										onPress={ () =>
											change( {
												discounts: replaceAt(
													values.discounts,
													place,
													null
												),
											} )
										}
									/>
								</div>
							) ) }
							{ values.discounts.length < MOST_DISCOUNTS && (
								<Button
									icon={ Plus }
									onPress={ () =>
										change( {
											discounts: [
												...values.discounts,
												{
													from_amount: 0,
													rate: FIRST_DISCOUNT,
												},
											],
										} )
									}
								>
									{ __( 'Add a discount', 'pressylo' ) }
								</Button>
							) }
						</Card>
					</>
				) }
			</SettingsForm>
		</>
	);
}
