/**
 * How the newspaper is read.
 */
import { Loaded, saveReport } from '@pressylo/app';
import { formatNumber, useAction } from '@pressylo/data';
import {
	Button,
	Card,
	Facts,
	getButtonClasses,
	PageHeader,
	Table,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Download } from 'lucide-react';
import { getNewsroomOverview } from './analytics-actions';
import {
	CountingNotice,
	formatPercent,
	formatSeconds,
	LineTable,
	SourceTable,
	usePeriod,
	ViewChart,
} from './report-parts';

const DAYS_SHOWN = 7;
/** Views of the last minutes are asked for again and again. */
const INTERVAL = 60_000;
const PERCENT = 100;

/** Compared with the same number of days before. */
const describeChange = ( now: number, before: number ) => {
	if ( ! before ) {
		return '–';
	}
	const change = Math.round( ( ( now - before ) / before ) * PERCENT );
	return `${ change > 0 ? '+' : '' }${ formatPercent( change ) }`;
};

function Overview( { from, until }: { from: string; until: string } ) {
	const report = useAction(
		getNewsroomOverview,
		{ from, until },
		{ keepsOld: true, interval: INTERVAL }
	);
	return (
		<Loaded questions={ [ report ] }>
			{ () => {
				const {
					is_counting: isCounting,
					is_estimate: isEstimate,
					total,
					before,
					...data
				} = report.data!;
				return (
					<div className="grid gap-4">
						<CountingNotice
							isCounting={ isCounting }
							isEstimate={ isEstimate }
						/>
						<Card
							title={ __( 'Views', 'pressylo' ) }
							action={
								<Button
									icon={ Download }
									onPress={ () =>
										void saveReport(
											`readers ${ from } ${ until }`,
											[
												[
													__( 'Article', 'pressylo' ),
													__( 'Views', 'pressylo' ),
													__( 'Visits', 'pressylo' ),
													__(
														'Seconds read',
														'pressylo'
													),
													__(
														'Percent of the text',
														'pressylo'
													),
												],
												...data.articles.map(
													( line ) => [
														line.label,
														line.views,
														line.visits,
														line.average_seconds,
														line.average_depth,
													]
												),
											]
										)
									}
								>
									{ __( 'Save as a table', 'pressylo' ) }
								</Button>
							}
						>
							<div className="grid gap-4">
								<Facts
									facts={ [
										[
											__(
												'In the last 30 minutes',
												'pressylo'
											),
											<strong key="now">
												{ formatNumber( data.now ) }
											</strong>,
										],
										[
											__( 'Views', 'pressylo' ),
											<strong key="views">
												{ formatNumber( total.views ) }
											</strong>,
										],
										[
											__(
												'Compared with before',
												'pressylo'
											),
											describeChange(
												total.views,
												before.views
											),
										],
										[
											__( 'Visits', 'pressylo' ),
											formatNumber( total.visits ),
										],
										[
											__(
												'Reading time of a page',
												'pressylo'
											),
											formatSeconds(
												total.average_seconds
											),
										],
										[
											__( 'On a phone', 'pressylo' ),
											formatPercent(
												total.phone_percent
											),
										],
									] }
								/>
								{ from !== until && (
									<ViewChart
										from={ from }
										until={ until }
										days={ data.days }
									/>
								) }
							</div>
						</Card>
						<LineTable
							title={ __( 'Most read', 'pressylo' ) }
							lines={ data.articles.slice( 0, 20 ) }
							hasDepth
							renderLabel={ ( { key, label } ) => (
								<Link
									to={
										`/analytics/articles/${ key }` as never
									}
									search={ { from, until } as never }
									className="hover:underline"
								>
									{ label }
								</Link>
							) }
						/>
						<div className="grid items-start gap-4 xl:grid-cols-2">
							<SourceTable sources={ data.sources } />
							<LineTable
								title={ __( 'Sections', 'pressylo' ) }
								lines={ data.sections }
							/>
							<LineTable
								title={ __( 'Kinds of articles', 'pressylo' ) }
								lines={ data.formats }
							/>
							<LineTable
								title={ __( 'People', 'pressylo' ) }
								lines={ data.authors }
							/>
							{ data.terms.length > 0 && (
								<Card
									title={ __(
										'Searched on the website',
										'pressylo'
									) }
									isFlush
								>
									<Table
										label={ __(
											'Searched on the website',
											'pressylo'
										) }
										items={ data.terms }
										getKey={ ( { term } ) => term }
										columns={ [
											{
												key: 'term',
												label: __(
													'Words',
													'pressylo'
												),
												isTitle: true,
												render: ( { term } ) => term,
											},
											{
												key: 'searches',
												label: __(
													'How often',
													'pressylo'
												),
												isNumber: true,
												render: ( { searches } ) =>
													formatNumber( searches ),
											},
										] }
									/>
								</Card>
							) }
						</div>
						<LineTable
							title={ sprintf(
								/* translators: %s: number of days. */
								__( 'Each of the %s days', 'pressylo' ),
								formatNumber( data.days.length )
							) }
							lines={ data.days.map( ( day ) => ( {
								...day,
								label: day.key,
							} ) ) }
						/>
					</div>
				);
			} }
		</Loaded>
	);
}

export default function OverviewScreen() {
	const { from, until, isRight, fields, warning } = usePeriod( DAYS_SHOWN );
	return (
		<>
			<PageHeader
				title={ __( 'Readers', 'pressylo' ) }
				description={ __(
					'Counted without cookies and without names.',
					'pressylo'
				) }
				actions={
					<Link
						to={ '/analytics/production' as never }
						className={ getButtonClasses() }
					>
						{ __( 'Work of the newsroom', 'pressylo' ) }
					</Link>
				}
			/>
			{ fields }
			{ isRight ? <Overview from={ from } until={ until } /> : warning }
		</>
	);
}
