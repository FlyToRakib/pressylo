import { useAction } from '@pressylo/data';
import { Card, getButtonClasses, LoadingCard } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { InboxRow } from './inbox-parts';
import { listInboxItems } from './workflow-actions';

const MOST = 5;

/** The first lines of the Inbox. Appears on Home only when something waits. */
export default function InboxWidget() {
	const { data, isPending } = useAction( listInboxItems, {} );
	if ( isPending ) {
		return <LoadingCard />;
	}
	const items = ( data?.groups ?? [] )
		.flatMap( ( { key, items: found } ) =>
			found.map( ( item ) => ( { key, item } ) )
		)
		.slice( 0, MOST );
	return items.length ? (
		<Card
			title={ __( 'Waits for you', 'pressylo' ) }
			action={
				<Link to="/inbox" className={ getButtonClasses() }>
					{ __( 'Show all', 'pressylo' ) }
				</Link>
			}
		>
			{ items.map( ( { key, item } ) => (
				<InboxRow
					key={ `${ key }-${ item.record_id }` }
					item={ item }
					group={ key }
				/>
			) ) }
		</Card>
	) : null;
}
