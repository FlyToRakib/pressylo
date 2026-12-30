/**
 * What needs attention in advertising today.
 */
import { Loaded } from '@pressylo/app';
import { formatDate, useAction } from '@pressylo/data';
import { Card, PageHeader, Row } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { listCampaigns, listCreatives, listInvoices } from './ad-actions';
import { formatMoney, Progress } from './ad-parts';

const MOST = 6;

/** A few lines with a way to all of them. */
const ShortList = ( {
	title,
	to,
	search,
	empty,
	children,
}: {
	title: string;
	to: string;
	search?: Record< string, string >;
	empty: string;
	children: ReactNode[];
} ) => (
	<Card
		title={ title }
		action={
			<Link
				to={ to }
				search={ ( search ?? {} ) as never }
				aria-label={ sprintf(
					/* translators: %s: name of the list. */
					__( 'Show all: %s', 'pressylo' ),
					title
				) }
				className="inline-flex min-h-11 items-center font-semibold text-accent-text hover:underline md:min-h-6"
			>
				{ __( 'Show all', 'pressylo' ) }
			</Link>
		}
	>
		{ children.length ? children : <p className="text-muted">{ empty }</p> }
	</Card>
);

const RowLink = ( { to, children }: { to: string; children: ReactNode } ) => (
	<Link to={ to } className="break-words hover:underline">
		{ children }
	</Link>
);

export default function OverviewScreen() {
	const running = useAction( listCampaigns, {
		filter: { status: 'running' },
		limit: MOST,
	} );
	const waiting = useAction( listCreatives, {
		filter: { review_status: 'waiting' },
		limit: MOST,
	} );
	const open = useAction( listInvoices, {
		filter: { status: 'issued' },
		limit: MOST,
	} );
	return (
		<>
			<PageHeader title={ __( 'Advertising', 'pressylo' ) } />
			<div className="grid items-start gap-4 lg:grid-cols-2">
				<Loaded questions={ [ running ] }>
					{ () => (
						<ShortList
							title={ __( 'Running campaigns', 'pressylo' ) }
							to="/ads/campaigns"
							search={ { status: 'running' } }
							empty={ __(
								'No campaign is running.',
								'pressylo'
							) }
						>
							{ running.data!.items.map( ( campaign ) => (
								<Row
									key={ campaign.id }
									title={
										<RowLink
											to={ `/ads/campaigns/${ campaign.id }` }
										>
											{ campaign.name }
										</RowLink>
									}
									end={
										<Progress
											percent={ campaign.percent }
										/>
									}
								>
									{ [
										campaign.advertiser_name,
										campaign.ends_at &&
											formatDate( campaign.ends_at ),
									]
										.filter( Boolean )
										.join( ' · ' ) }
								</Row>
							) ) }
						</ShortList>
					) }
				</Loaded>
				<Loaded questions={ [ waiting ] }>
					{ () => (
						<ShortList
							title={ __(
								'Ads that wait for approval',
								'pressylo'
							) }
							to="/ads/creatives"
							search={ { review_status: 'waiting' } }
							empty={ __( 'No ad is waiting.', 'pressylo' ) }
						>
							{ waiting.data!.items.map( ( ad ) => (
								<Row
									key={ ad.id }
									title={
										<RowLink
											to={ `/ads/campaigns/${ ad.campaign_id }` }
										>
											{ ad.campaign_name }
										</RowLink>
									}
								>
									{ [
										ad.advertiser_name,
										ad.headline || ad.size,
									]
										.filter( Boolean )
										.join( ' · ' ) }
								</Row>
							) ) }
						</ShortList>
					) }
				</Loaded>
				{
					<Loaded questions={ [ open ] }>
						{ () => (
							<ShortList
								title={ __( 'Open invoices', 'pressylo' ) }
								to="/ads/invoices"
								search={ { status: 'issued' } }
								empty={ __(
									'Everything is paid.',
									'pressylo'
								) }
							>
								{ open.data!.items.map( ( invoice ) => (
									<Row
										key={ invoice.id }
										title={
											<RowLink
												to={ `/ads/invoices/${ invoice.id }` }
											>
												{ invoice.invoice_number }
											</RowLink>
										}
										end={ formatMoney(
											invoice.open_amount,
											invoice.currency
										) }
									>
										<span
											className={
												invoice.is_overdue
													? 'font-medium text-danger'
													: ''
											}
										>
											{ `${ invoice.advertiser_name } · ${ formatDate( invoice.due_on ) }` }
										</span>
									</Row>
								) ) }
							</ShortList>
						) }
					</Loaded>
				}
			</div>
		</>
	);
}
