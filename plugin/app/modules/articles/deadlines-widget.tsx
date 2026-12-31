import { formatDateTime, readMoment, useAction } from '@pressylo/data';
import { Badge, Card, getButtonClasses, LoadingCard, Row } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { listArticles } from './article-actions';
import { nameArticle } from './article-names';

const MOST = 5;

/** Articles with a deadline, the most urgent first. */
function DueArticles( {
	title,
	filter,
	showsPeople = false,
}: {
	title: string;
	filter: { is_own?: boolean; has_deadline?: boolean; is_late?: boolean };
	/** Whether to say whose article it is. */
	showsPeople?: boolean;
} ) {
	const { data, isPending } = useAction( listArticles, {
		filter,
		sort: 'due',
		limit: MOST,
	} );
	if ( isPending ) {
		return <LoadingCard />;
	}
	return data?.items.length ? (
		<Card
			title={ title }
			action={
				<Link
					to={ '/articles' as never }
					search={
						Object.fromEntries(
							Object.keys( filter )
								.filter( ( name ) => name !== 'has_deadline' )
								.map( ( name ) => [ name, 'true' ] )
						) as never
					}
					className={ getButtonClasses() }
				>
					{ __( 'Show all', 'pressylo' ) }
				</Link>
			}
		>
			{ data.items.map( ( article ) => (
				<Row
					key={ article.id }
					title={
						<Link
							to={ `/articles/${ article.id }` as never }
							className="break-words hover:underline"
						>
							{ nameArticle( article.headline ) }
						</Link>
					}
					end={
						article.due_at &&
						readMoment( article.due_at ).getTime() < Date.now() && (
							<Badge tone="danger">
								{ __( 'Late', 'pressylo' ) }
							</Badge>
						)
					}
				>
					{ [
						formatDateTime( article.due_at ),
						article.section_name,
						showsPeople && article.author_names.join( ', ' ),
					]
						.filter( Boolean )
						.join( ' · ' ) }
				</Row>
			) ) }
		</Card>
	) : null;
}

/** For whoever writes. */
export const OwnDeadlines = () => (
	<DueArticles
		title={ __( 'My deadlines', 'pressylo' ) }
		filter={ { is_own: true, has_deadline: true } }
	/>
);

/** For whoever publishes. */
export const LateStories = () => (
	<DueArticles
		title={ __( 'Late stories', 'pressylo' ) }
		filter={ { is_late: true } }
		showsPeople
	/>
);
