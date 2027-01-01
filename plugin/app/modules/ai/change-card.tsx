/**
 * One change that the assistant or an AI app has prepared. Nothing has
 * happened yet: a person says yes or no.
 */
import { formatDateTime, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	Facts,
	Notice,
	showError,
	type Tone,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Check, X } from 'lucide-react';
import { useState } from 'react';
import {
	type ChangeRequest,
	confirmChangeRequest,
	rejectChangeRequest,
} from './ai-actions';

const getStates = (): Record<
	ChangeRequest[ 'status' ],
	[ string, Tone ]
> => ( {
	waiting: [ __( 'Waits for you', 'pressylo' ), 'warning' ],
	working: [ __( 'Works', 'pressylo' ), 'info' ],
	done: [ __( 'Done', 'pressylo' ), 'success' ],
	failed: [ __( 'Did not work', 'pressylo' ), 'danger' ],
	rejected: [ __( 'Refused', 'pressylo' ), 'neutral' ],
	expired: [ __( 'Too late', 'pressylo' ), 'neutral' ],
} );

export function ChangeCard( { change: first }: { change: ChangeRequest } ) {
	/** The answer of the server, until the list is read again. */
	const [ decided, setDecided ] = useState< ChangeRequest | null >( null );
	// Its words stay as they were, in the language of the person.
	const change = decided
		? { ...first, status: decided.status, result: decided.result }
		: first;
	const confirm = useChange( confirmChangeRequest, {
		onFinished: setDecided,
		// It can be about anything.
		refreshes: [ 'articles', 'workflow', 'taxonomy', 'comments' ],
	} );
	const reject = useChange( rejectChangeRequest, { onFinished: setDecided } );
	const [ word, tone ] = getStates()[ change.status ];
	const input = { change_id: change.id };
	const isWaiting = change.status === 'waiting';
	return (
		<Card
			title={ change.label }
			action={ <Badge tone={ tone }>{ word }</Badge> }
		>
			<div className="grid gap-3">
				<p className="text-muted">
					{ change.origin_name
						? sprintf(
								/* translators: 1: name of an app, 2: date and time. */
								__( '%1$s, %2$s', 'pressylo' ),
								change.origin_name,
								formatDateTime( change.created_at )
							)
						: formatDateTime( change.created_at ) }
				</p>
				{ change.reason && <p>{ change.reason }</p> }
				{ change.preview.length > 0 && (
					<Facts
						facts={ change.preview.map( ( { name, value } ) => [
							name,
							<span
								key={ name }
								className="whitespace-pre-line wrap-anywhere"
							>
								{ value }
							</span>,
						] ) }
					/>
				) }
				{ isWaiting && change.is_serious && (
					<Notice tone="warning">
						{ __(
							'This cannot be undone easily, or readers see it at once.',
							'pressylo'
						) }
					</Notice>
				) }
				{ change.status === 'failed' && (
					<Notice tone="danger">{ change.result }</Notice>
				) }
				{ isWaiting && (
					<div className="flex flex-wrap gap-2">
						<Button
							kind="main"
							icon={ Check }
							isPending={ confirm.isPending }
							isDisabled={ reject.isPending }
							onPress={ () =>
								confirm.mutate( input, { onError: showError } )
							}
						>
							{ __( 'Yes, do it', 'pressylo' ) }
						</Button>
						<Button
							icon={ X }
							isPending={ reject.isPending }
							isDisabled={ confirm.isPending }
							onPress={ () =>
								reject.mutate( input, { onError: showError } )
							}
						>
							{ __( 'No', 'pressylo' ) }
						</Button>
					</div>
				) }
			</div>
		</Card>
	);
}
