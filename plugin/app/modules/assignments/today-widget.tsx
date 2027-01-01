import { getLinkTo } from '@pressylo/app';
import { formatTime, getToday, joinMoment, useAction } from '@pressylo/data';
import { Card, getButtonClasses, LoadingCard, Row } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { nameArticle } from '../articles/article-names';
import { getCalendar } from './assignment-actions';
import { addDays } from './calendar-days';

const MOST = 8;

/** On a full day, the last ones that are over and then what still comes. */
const chooseShown = < Item extends { moment: string } >( items: Item[] ) => {
	const now = Date.now();
	const over = items.filter(
		( { moment } ) => Date.parse( moment ) < now
	).length;
	const start = Math.max( 0, Math.min( over - 3, items.length - MOST ) );
	return items.slice( start, start + MOST );
};

const getKinds = (): Record< string, string > => ( {
	publication: __( 'On the website', 'pressylo' ),
	deadline: __( 'Article is due', 'pressylo' ),
	assignment: __( 'Assignment is due', 'pressylo' ),
} );

/** What today brings, in the order of the day. */
export default function TodayWidget() {
	const today = getToday();
	const { data, isPending } = useAction( getCalendar, {
		from: joinMoment( today, '00:00' ),
		until: joinMoment( addDays( today, 1 ), '00:00' ),
	} );
	if ( isPending ) {
		return <LoadingCard />;
	}
	const items = [ ...( data?.items ?? [] ) ].sort( ( a, b ) =>
		a.moment.localeCompare( b.moment )
	);
	return items.length ? (
		<Card
			title={ __( 'Today', 'pressylo' ) }
			action={
				<Link
					{ ...getLinkTo( `calendar?view=day&day=${ today }` ) }
					className={ getButtonClasses() }
				>
					{ __( 'Calendar', 'pressylo' ) }
				</Link>
			}
		>
			{ chooseShown( items ).map( ( item ) => (
				<Row
					key={ `${ item.kind }-${ item.record_id }` }
					title={
						<Link
							{ ...getLinkTo( item.path ) }
							className="break-words hover:underline"
						>
							{ nameArticle( item.title ) }
						</Link>
					}
					end={
						<span className="tabular-nums">
							{ formatTime( item.moment ) }
						</span>
					}
				>
					{ [
						getKinds()[ item.kind ],
						item.section_name,
						item.person_name,
					]
						.filter( Boolean )
						.join( ' · ' ) }
				</Row>
			) ) }
		</Card>
	) : null;
}
