import { getLinkTo } from '@pressylo/app';
import { getToday, useAction } from '@pressylo/data';
import { Card, getButtonClasses, LoadingCard, Row } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { getAdIncome } from './ad-actions';
import { formatMoney } from './ad-parts';

/** Invoices of this month. Appears only when there are any. */
export default function IncomeWidget() {
	const today = getToday();
	const { data, isPending } = useAction( getAdIncome, {
		from: `${ today.slice( 0, 8 ) }01`,
		until: today,
	} );
	if ( isPending ) {
		return <LoadingCard />;
	}
	if ( ! data?.net_amount && ! data?.open_amount ) {
		return null;
	}
	return (
		<Card
			title={ __( 'Ad income this month', 'pressylo' ) }
			action={
				<Link
					{ ...getLinkTo( 'ads/reports' ) }
					className={ getButtonClasses() }
				>
					{ __( 'All numbers', 'pressylo' ) }
				</Link>
			}
		>
			<Row
				title={ __( 'Invoices, without tax', 'pressylo' ) }
				end={ formatMoney( data.net_amount, data.currency ) }
			/>
			<Row
				title={ __( 'Not paid yet', 'pressylo' ) }
				end={ formatMoney( data.open_amount, data.currency ) }
			/>
		</Card>
	);
}
