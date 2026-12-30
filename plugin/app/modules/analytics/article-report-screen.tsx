/**
 * How one article is read.
 */
import { Loaded, NotFound } from '@pressylo/app';
import { formatDate, formatNumber, useAction } from '@pressylo/data';
import { Card, Facts, getButtonClasses, PageHeader } from '@pressylo/ui';
import { Link, useParams } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { nameArticle } from '../articles/article-names';
import { getArticleReport } from './analytics-actions';
import {
	CountingNotice,
	formatPercent,
	formatSeconds,
	LineTable,
	SourceTable,
	usePeriod,
	ViewChart,
} from './report-parts';

const DAYS_SHOWN = 30;

function Report( {
	id,
	from,
	until,
}: {
	id: number;
	from: string;
	until: string;
} ) {
	const report = useAction(
		getArticleReport,
		{ article_id: id, from, until },
		{ keepsOld: true }
	);
	return (
		<Loaded questions={ [ report ] }>
			{ () => {
				const {
					headline,
					published_at: publishedAt,
					total,
					days,
					sources,
					is_counting: isCounting,
					is_estimate: isEstimate,
				} = report.data!;
				return (
					<div className="grid gap-4">
						<CountingNotice
							isCounting={ isCounting }
							isEstimate={ isEstimate }
						/>
						<Card
							title={ nameArticle( headline ) }
							action={
								<Link
									to="/articles/$id"
									params={ { id: String( id ) } as never }
									className={ getButtonClasses() }
								>
									{ __( 'Open the article', 'pressylo' ) }
								</Link>
							}
						>
							<div className="grid gap-4">
								<Facts
									facts={ [
										[
											__( 'Published', 'pressylo' ),
											publishedAt
												? formatDate( publishedAt )
												: '–',
										],
										[
											__( 'Views', 'pressylo' ),
											<strong key="views">
												{ formatNumber( total.views ) }
											</strong>,
										],
										[
											__( 'Reading time', 'pressylo' ),
											formatSeconds(
												total.average_seconds
											),
										],
										[
											__(
												'Read of the text',
												'pressylo'
											),
											formatPercent(
												total.average_depth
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
										days={ days }
									/>
								) }
							</div>
						</Card>
						<SourceTable sources={ sources } />
						<LineTable
							title={ __( 'Day', 'pressylo' ) }
							lines={ days.map( ( day ) => ( {
								...day,
								label: formatDate( day.key ),
							} ) ) }
							hasDepth
						/>
					</div>
				);
			} }
		</Loaded>
	);
}

export default function ArticleReportScreen() {
	const { id } = useParams( { strict: false } ) as { id?: string };
	const { from, until, isRight, fields, warning } = usePeriod( DAYS_SHOWN );
	const number = Number( id );
	if ( ! Number.isInteger( number ) || number < 1 ) {
		return <NotFound />;
	}
	return (
		<>
			<PageHeader title={ __( 'Readers of an article', 'pressylo' ) } />
			{ fields }
			{ isRight ? (
				<Report id={ number } from={ from } until={ until } />
			) : (
				warning
			) }
		</>
	);
}
