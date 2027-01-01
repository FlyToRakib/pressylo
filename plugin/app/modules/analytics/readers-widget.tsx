import { formatNumber, useAction } from '@pressylo/data';
import {
	Card,
	getButtonClasses,
	LoadingCard,
	Row,
	SelectField,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { listMostRead } from './analytics-actions';

const INTERVAL = 300_000;

type Period = 'hour' | 'day' | 'week';

/** What is read now, today or this week. Appears on Home only when visits are counted. */
export default function ReadersWidget() {
	const [ period, setPeriod ] = useState< Period >( 'day' );
	const { data, isPending } = useAction(
		listMostRead,
		{ limit: 5, period },
		{ interval: INTERVAL, keepsOld: true }
	);
	if ( isPending ) {
		return <LoadingCard />;
	}
	// A quiet hour is worth showing, a newspaper without readers is not.
	return data?.articles.length || period !== 'day' ? (
		<Card
			title={ __( 'Most read', 'pressylo' ) }
			action={
				<Link
					to={ '/analytics' as never }
					className={ getButtonClasses() }
				>
					{ __( 'All numbers', 'pressylo' ) }
				</Link>
			}
		>
			<SelectField
				label={ __( 'Time', 'pressylo' ) }
				choices={ [
					{ value: 'hour', label: __( 'Last hour', 'pressylo' ) },
					{ value: 'day', label: __( 'Last 24 hours', 'pressylo' ) },
					{ value: 'week', label: __( 'Last 7 days', 'pressylo' ) },
				] }
				value={ period }
				onChange={ ( value ) => setPeriod( value as Period ) }
			/>
			{ ! data?.articles.length && (
				<p className="text-muted">
					{ __( 'Nobody has read anything yet.', 'pressylo' ) }
				</p>
			) }
			{ data?.articles.map( ( { id, headline, url, views } ) => (
				<Row
					key={ id }
					title={
						<a
							href={ url }
							target="_blank"
							rel="noreferrer"
							className="hover:underline"
						>
							{ headline }
						</a>
					}
				>
					{ sprintf(
						/* translators: %s: number of views. */
						_n( '%s view', '%s views', views, 'pressylo' ),
						formatNumber( views )
					) }
				</Row>
			) ) }
		</Card>
	) : null;
}
