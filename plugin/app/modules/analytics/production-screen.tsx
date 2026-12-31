/**
 * What the newsroom has made.
 */
import { Loaded, saveReport } from '@pressylo/app';
import { formatDayPart, formatNumber, useAction } from '@pressylo/data';
import { Button, Card, DayChart, Facts, PageHeader, Table } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Download } from 'lucide-react';
import { getProductionReport, type Production } from './analytics-actions';
import { fillDays, usePeriod } from './report-parts';

const DAYS_SHOWN = 30;
const HOUR = 60;
const DAY = 24 * HOUR;

const formatDuration = ( minutes: number ) =>
	minutes >= 2 * DAY
		? sprintf(
				/* translators: %s: number of days. */
				__( '%s days', 'pressylo' ),
				formatNumber( minutes / DAY, 1 )
			)
		: sprintf(
				/* translators: %s: number of hours. */
				__( '%s hours', 'pressylo' ),
				formatNumber( minutes / HOUR, 1 )
			);

const PartTable = ( {
	title,
	lines,
}: {
	title: string;
	lines: Production[ 'desks' ];
} ) =>
	lines.length > 0 && (
		<Card title={ title } isFlush>
			<Table
				label={ title }
				items={ lines }
				getKey={ ( { key } ) => key }
				columns={ [
					{
						key: 'label',
						label: title,
						isTitle: true,
						render: ( { label } ) => label,
					},
					{
						key: 'articles',
						label: __( 'Articles', 'pressylo' ),
						isNumber: true,
						render: ( { articles } ) => formatNumber( articles ),
					},
					{
						key: 'words',
						label: __( 'Words', 'pressylo' ),
						isNumber: true,
						render: ( { words } ) => formatNumber( words ),
					},
				] }
			/>
		</Card>
	);

function Report( { from, until }: { from: string; until: string } ) {
	const report = useAction(
		getProductionReport,
		{ from, until },
		{ keepsOld: true }
	);
	return (
		<Loaded questions={ [ report ] }>
			{ () => {
				const data = report.data!;
				const days = fillDays( from, until, data.days, {
					label: '',
					articles: 0,
					words: 0,
				} );
				return (
					<div className="grid gap-4">
						<Card
							title={ __( 'Published', 'pressylo' ) }
							action={
								<Button
									icon={ Download }
									onPress={ () =>
										void saveReport(
											`newsroom ${ from } ${ until }`,
											[
												[
													__( 'Day', 'pressylo' ),
													__(
														'Articles',
														'pressylo'
													),
													__( 'Words', 'pressylo' ),
												],
												...days.map( ( day ) => [
													day.key,
													day.articles,
													day.words,
												] ),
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
											__( 'Articles', 'pressylo' ),
											<strong key="articles">
												{ formatNumber(
													data.articles
												) }
											</strong>,
										],
										[
											__( 'Articles a day', 'pressylo' ),
											formatNumber(
												data.articles / days.length,
												1
											),
										],
										...( data.has_assignments
											? ( [
													[
														__(
															'From assignment to publishing',
															'pressylo'
														),
														data.assigned
															? formatDuration(
																	data.average_minutes
																)
															: '–',
													],
													[
														__(
															'Late',
															'pressylo'
														),
														sprintf(
															/* translators: 1: late articles, 2: all with a deadline. */
															__(
																'%1$s of %2$s',
																'pressylo'
															),
															formatNumber(
																data.late
															),
															formatNumber(
																data.with_deadline
															)
														),
													],
												] as [ string, string ][] )
											: [] ),
										[
											__( 'Corrections', 'pressylo' ),
											formatNumber( data.corrections ),
										],
										[
											__(
												'Articles taken back',
												'pressylo'
											),
											formatNumber( data.retractions ),
										],
									] }
								/>
								{ from !== until && (
									<DayChart
										days={ days.map(
											( { key, articles } ) => ( {
												label: formatDayPart(
													key,
													'full'
												),
												value: articles,
												text: formatNumber( articles ),
											} )
										) }
									/>
								) }
							</div>
						</Card>
						<div className="grid items-start gap-4 xl:grid-cols-2">
							<PartTable
								title={ __( 'Sections', 'pressylo' ) }
								lines={ data.sections }
							/>
							<PartTable
								title={ __( 'Desks', 'pressylo' ) }
								lines={ data.desks }
							/>
							<PartTable
								title={ __( 'People', 'pressylo' ) }
								lines={ data.people }
							/>
						</div>
					</div>
				);
			} }
		</Loaded>
	);
}

export default function ProductionScreen() {
	const { from, until, isRight, fields, warning } = usePeriod( DAYS_SHOWN );
	return (
		<>
			<PageHeader
				title={ __( 'Work of the newsroom', 'pressylo' ) }
				description={ __(
					'For planning. Good journalism cannot be read from numbers.',
					'pressylo'
				) }
			/>
			{ fields }
			{ isRight ? <Report from={ from } until={ until } /> : warning }
		</>
	);
}
