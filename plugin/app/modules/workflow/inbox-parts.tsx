/**
 * One line of the Inbox, with what can be done at once.
 */
import { getLinkTo } from '@pressylo/app';
import { formatDateTime, formatTimeAgo, useChange } from '@pressylo/data';
import { Badge, Button, Row, showError, showMessage } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Check, CornerUpLeft } from 'lucide-react';
import { nameArticle } from '../articles/article-names';
import { StageBadge } from '../articles/stage-badge';
import { acceptAssignment } from '../assignments/assignment-actions';
import type { useStageSteps } from './use-stage-steps';
import type { InboxGroup } from './workflow-actions';

type InboxItem = InboxGroup[ 'items' ][ number ];

const isLate = ( moment: string ) =>
	Date.parse( `${ moment.replace( ' ', 'T' ) }Z` ) < Date.now();

/** Somebody offers work: yes at once, no with a reason on its own page. */
function OfferButton( { item }: { item: InboxItem } ) {
	const accept = useChange( acceptAssignment, {
		refreshes: [ 'workflow', 'articles' ],
		onFinished: () =>
			showMessage( __( 'It is yours. A draft is ready.', 'pressylo' ) ),
	} );
	return (
		<Button
			icon={ Check }
			isPending={ accept.isPending }
			onPress={ () =>
				accept.mutate(
					{ assignment_id: item.record_id, version: item.version },
					{ onError: showError }
				)
			}
		>
			{ __( 'Take it on', 'pressylo' ) }
		</Button>
	);
}

/** Yes or no to an article. The last stage is published from its own page. */
function ApprovalButtons( {
	item,
	steps,
}: {
	item: InboxItem;
	steps: ReturnType< typeof useStageSteps >;
} ) {
	const article = {
		id: item.record_id,
		version: item.version,
		headline: item.title,
		stage: item.stage,
		next_stage: '',
		may_send: true,
		return_stages: [ 'returned' ],
		may_spike: false,
	};
	return (
		<>
			<Button
				icon={ CornerUpLeft }
				onPress={ () => steps.goBack( article, 'returned' ) }
			>
				{ __( 'Send back', 'pressylo' ) }
			</Button>
			{ item.stage !== 'ready' && (
				<Button
					icon={ Check }
					isDisabled={ steps.isPending }
					onPress={ () => steps.send( article ) }
				>
					{ __( 'Approve', 'pressylo' ) }
				</Button>
			) }
		</>
	);
}

export function InboxRow( {
	item,
	group,
	steps,
}: {
	item: InboxItem;
	/** Key of the group. */
	group: string;
	/** Without them the line only leads to the page. */
	steps?: ReturnType< typeof useStageSteps >;
} ) {
	const name = nameArticle( item.title );
	return (
		<Row
			name={ name }
			title={
				<Link
					{ ...getLinkTo( item.path ) }
					className="inline-flex min-h-11 items-center hover:underline md:min-h-0"
				>
					{ name }
				</Link>
			}
			end={
				steps && (
					<span className="flex flex-wrap gap-2">
						{ group === 'workflow.approvals' && (
							<ApprovalButtons item={ item } steps={ steps } />
						) }
						{ group === 'assignments.offers' && (
							<OfferButton item={ item } />
						) }
					</span>
				)
			}
		>
			<span className="flex flex-wrap items-center gap-x-2 gap-y-1">
				{ item.stage && <StageBadge stage={ item.stage } /> }
				{ item.due_at && (
					<Badge
						tone={ isLate( item.due_at ) ? 'danger' : 'neutral' }
					>
						{ sprintf(
							/* translators: %s: day and time. */
							__( 'Due %s', 'pressylo' ),
							formatDateTime( item.due_at )
						) }
					</Badge>
				) }
				<span>
					{ [
						item.person_name,
						item.note,
						formatTimeAgo( item.waits_since ),
					]
						.filter( Boolean )
						.join( ' · ' ) }
				</span>
			</span>
		</Row>
	);
}
