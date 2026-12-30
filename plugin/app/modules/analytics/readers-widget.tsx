import { formatNumber, useAction } from '@pressylo/data';
import { Card, getButtonClasses, LoadingCard, Row } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { listMostRead } from './analytics-actions';

const INTERVAL = 300_000;

/** What is read today. Appears on Home only when visits are counted. */
export default function ReadersWidget() {
	const { data, isPending } = useAction(
		listMostRead,
		{ limit: 5 },
		{ interval: INTERVAL }
	);
	if ( isPending ) {
		return <LoadingCard />;
	}
	return data?.articles.length ? (
		<Card
			title={ __( 'Most read in the last 24 hours', 'pressylo' ) }
			action={
				<Link
					to={ '/analytics' as never }
					className={ getButtonClasses() }
				>
					{ __( 'All numbers', 'pressylo' ) }
				</Link>
			}
		>
			{ data.articles.map( ( { id, headline, url, views } ) => (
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
