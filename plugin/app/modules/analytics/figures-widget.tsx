import { getLinkTo } from '@pressylo/app';
import { formatNumber, getToday, useAction } from '@pressylo/data';
import { Card, LoadingCard } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { getNewsroomOverview, getProductionReport } from './analytics-actions';

const INTERVAL = 60_000;

function Figure( {
	label,
	value,
	path,
}: {
	label: string;
	value: number;
	path: string;
} ) {
	return (
		<Link
			{ ...getLinkTo( path ) }
			className="grid min-w-0 gap-1 rounded-md hover:underline"
		>
			<span className="text-[13px] text-muted">{ label }</span>
			<span className="text-2xl font-semibold tabular-nums">
				{ formatNumber( value ) }
			</span>
		</Link>
	);
}

/** How the day goes. Each figure leads to its list. */
export default function FiguresWidget() {
	const today = getToday();
	const period = { from: today, until: today };
	const views = useAction( getNewsroomOverview, period, {
		interval: INTERVAL,
	} ).data;
	const work = useAction( getProductionReport, period );
	if ( work.isPending ) {
		return <LoadingCard />;
	}
	return work.data ? (
		<Card title={ __( 'Today in numbers', 'pressylo' ) }>
			<div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
				<Figure
					label={ __( 'Published', 'pressylo' ) }
					value={ work.data.articles }
					path={ `articles?published_from=${ today }&post_status=publish` }
				/>
				{ views?.is_counting && (
					<>
						<Figure
							label={ __(
								'Views in the last 30 minutes',
								'pressylo'
							) }
							value={ views.now }
							path="analytics"
						/>
						<Figure
							label={ __( 'Views today', 'pressylo' ) }
							value={ views.total.views }
							path={ `analytics?from=${ today }&until=${ today }` }
						/>
					</>
				) }
			</div>
		</Card>
	) : null;
}
