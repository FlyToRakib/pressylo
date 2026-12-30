/**
 * What AI has done and cost in a month.
 */
import { Loaded } from '@pressylo/app';
import { formatNumber, getToday, useAction } from '@pressylo/data';
import { Card, Notice, SelectField, Table } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { getAiUsage } from './ai-actions';
import { formatMoney } from './ai-names';

/** This month and the eleven before it, as "2026-12". */
function getMonths() {
	const [ year = 0, month = 1 ] = getToday().split( '-' ).map( Number );
	return Array.from( { length: 12 }, ( _, back ) => {
		const day = new Date( Date.UTC( year, month - 1 - back, 1 ) );
		const value = day.toISOString().slice( 0, 7 );
		return { value, label: value };
	} );
}

export function UsageCard() {
	const [ month, setMonth ] = useState( getToday().slice( 0, 7 ) );
	const usage = useAction(
		getAiUsage,
		{ month: `${ month }-01` },
		{ keepsOld: true }
	);
	return (
		<Card
			title={ __( 'What it costs', 'pressylo' ) }
			action={
				<SelectField
					label={ __( 'Month', 'pressylo' ) }
					isLabelHidden
					choices={ getMonths() }
					value={ month }
					onChange={ setMonth }
				/>
			}
		>
			<Loaded questions={ [ usage ] }>
				{ () => {
					const data = usage.data!;
					return (
						<div className="grid gap-4">
							<p className="text-xl font-semibold">
								{ data.limit
									? sprintf(
											/* translators: 1: money that was spent, 2: most money. */
											__( '%1$s of %2$s', 'pressylo' ),
											formatMoney( data.spent ),
											formatMoney( data.limit )
										)
									: formatMoney( data.spent ) }
							</p>
							{ data.has_unknown_price && (
								<Notice>
									{ __(
										'For some models no price is known. Look at your account at the service.',
										'pressylo'
									) }
								</Notice>
							) }
							{ [
								{
									label: __( 'Task', 'pressylo' ),
									rows: data.tasks,
								},
								{
									label: __( 'Person', 'pressylo' ),
									rows: data.people,
								},
								{
									label: __( 'Model', 'pressylo' ),
									rows: data.models,
								},
							]
								.filter( ( { rows } ) => rows.length )
								.map( ( { label, rows } ) => (
									<Table
										key={ label }
										label={ label }
										getKey={ ( { name } ) => name }
										items={ rows }
										columns={ [
											{
												key: 'name',
												label,
												isTitle: true,
												render: ( { name } ) => name,
											},
											{
												key: 'count',
												label: __(
													'Requests',
													'pressylo'
												),
												render: ( {
													request_count: count,
												} ) => formatNumber( count ),
											},
											{
												key: 'cost',
												label: __( 'Cost', 'pressylo' ),
												render: ( { cost } ) =>
													formatMoney( cost ),
											},
										] }
									/>
								) ) }
							<p className="text-[13px] text-muted">
								{ __(
									'Counted here with the public prices in US dollars. The bill of the service counts.',
									'pressylo'
								) }
							</p>
						</div>
					);
				} }
			</Loaded>
		</Card>
	);
}
