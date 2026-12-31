/**
 * One assignment or pitch, with everything this person may do with it.
 */
import { Loaded, Question } from '@pressylo/app';
import {
	formatDateTime,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	Dialog,
	Facts,
	getButtonClasses,
	Notice,
	showError,
	showMessage,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, _n, sprintf, _x } from '@wordpress/i18n';
import { useState } from 'react';
import {
	acceptAssignment,
	type Assignment,
	cancelAssignment,
	completeAssignment,
	declineAssignment,
	declinePitch,
	listAssignments,
} from './assignment-actions';
import { AssignmentForm, type FormPurpose } from './assignment-form';
import { getStatuses } from './assignment-names';

/** Beside a reporter the photographer answers alone. */
const describePhotographer = ( one: Assignment ) => {
	if ( ! one.assignee_id || one.assignee_id === one.photographer_id ) {
		return '';
	}
	if ( one.photographer_answer ) {
		return getStatuses()[ one.photographer_answer ]?.[ 0 ] ?? '';
	}
	return [ 'offered', 'accepted' ].includes( one.status )
		? __( 'Waits for an answer', 'pressylo' )
		: '';
};

const describe = ( one: Assignment ) =>
	(
		[
			[
				__( 'Due', 'pressylo' ),
				one.due_at && formatDateTime( one.due_at ),
			],
			[ __( 'Text', 'pressylo' ), one.assignee_name ],
			[
				__( 'Photos', 'pressylo' ),
				one.photographer_name &&
					[ one.photographer_name, describePhotographer( one ) ]
						.filter( Boolean )
						.join( ' – ' ),
			],
			[ __( 'Section', 'pressylo' ), one.section_name ],
			[ __( 'Place', 'pressylo' ), one.place_name ],
			[
				__( 'Length', 'pressylo' ),
				one.length_words > 0 &&
					sprintf(
						/* translators: %s: number of words. */
						_n(
							'%s word',
							'%s words',
							one.length_words,
							'pressylo'
						),
						formatNumber( one.length_words )
					),
			],
			[ _x( 'From', 'a person', 'pressylo' ), one.created_by_name ],
		] as Array< [ string, string | false | null ] >
	 ).filter( ( [ , value ] ) => value ) as Array< [ string, string ] >;

/** Saying no asks for a reason. */
const getRefusals = () => ( {
	decline: {
		action: declineAssignment,
		title: __( 'Decline this assignment?', 'pressylo' ),
		button: __( 'Decline', 'pressylo' ),
	},
	cancel: {
		action: cancelAssignment,
		title: __( 'Cancel this assignment?', 'pressylo' ),
		button: __( 'Cancel the assignment', 'pressylo' ),
	},
	refuse: {
		action: declinePitch,
		title: __( 'Say no to this pitch?', 'pressylo' ),
		button: __( 'Say no', 'pressylo' ),
	},
	withdraw: {
		action: declinePitch,
		title: __( 'Take your pitch back?', 'pressylo' ),
		button: __( 'Take back', 'pressylo' ),
	},
} );

type Refusal = keyof ReturnType< typeof getRefusals >;

function RefusalQuestion( {
	assignment,
	kind,
	onFinished,
	onClose,
}: {
	assignment: Assignment;
	kind: Refusal;
	onFinished: () => void;
	onClose: () => void;
} ) {
	const { action, title, button } = getRefusals()[ kind ];
	const change = useChange( action, {
		refreshes: [ 'workflow' ],
		onFinished,
	} );
	return (
		<Question
			title={ title }
			confirmLabel={ button }
			{ ...( kind !== 'withdraw' && {
				reasonLabel: __( 'Why? The person reads this.', 'pressylo' ),
			} ) }
			isPending={ change.isPending }
			error={ change.error }
			onConfirm={ ( reason ) =>
				change.mutate( {
					assignment_id: assignment.id,
					version: assignment.version,
					reason,
				} )
			}
			onClose={ onClose }
		>
			{ assignment.title }
		</Question>
	);
}

function Content( {
	assignment,
	onRefuse,
	onForm,
	onClose,
}: {
	assignment: Assignment;
	onRefuse: ( kind: Refusal ) => void;
	onForm: ( purpose: FormPurpose ) => void;
	onClose: () => void;
} ) {
	const [ label, tone ] = getStatuses()[ assignment.status ]!;
	const may = ( name: string ) => assignment.allowed_actions.includes( name );
	const reference = {
		assignment_id: assignment.id,
		version: assignment.version,
	};
	const accept = useChange( acceptAssignment, {
		refreshes: [ 'workflow', 'articles' ],
		onFinished: () => showMessage( __( 'It is yours.', 'pressylo' ) ),
	} );
	const complete = useChange( completeAssignment, {
		refreshes: [ 'workflow' ],
		onFinished: () => {
			showMessage( __( 'Done.', 'pressylo' ) );
			onClose();
		},
	} );
	return (
		<>
			<div>
				<Badge tone={ tone }>{ label }</Badge>
			</div>
			{ assignment.decision_reason && (
				<Notice>
					<span className="whitespace-pre-wrap">
						{ assignment.decision_reason }
					</span>
				</Notice>
			) }
			{ assignment.brief && (
				<p className="break-words whitespace-pre-wrap">
					{ assignment.brief }
				</p>
			) }
			<Facts facts={ describe( assignment ) } />
			{ assignment.attachments.length > 0 && (
				<ul className="grid gap-1">
					{ assignment.attachments.map( ( file ) => (
						<li key={ file.id }>
							<a
								href={ file.url }
								target="_blank"
								rel="noreferrer"
								className="inline-flex min-h-11 items-center text-accent-text underline md:min-h-8"
							>
								{ file.title }
							</a>
						</li>
					) ) }
				</ul>
			) }
			<div className="flex flex-wrap gap-2 border-t border-line pt-4 empty:hidden">
				{ may( 'answer' ) && (
					<>
						<Button
							kind="main"
							isPending={ accept.isPending }
							onPress={ () =>
								accept.mutate( reference, {
									onError: showError,
								} )
							}
						>
							{ __( 'Take it on', 'pressylo' ) }
						</Button>
						<Button onPress={ () => onRefuse( 'decline' ) }>
							{ __( 'Decline', 'pressylo' ) }
						</Button>
					</>
				) }
				{ may( 'decide' ) && (
					<>
						<Button
							kind="main"
							onPress={ () => onForm( 'accept' ) }
						>
							{ __( 'Accept…', 'pressylo' ) }
						</Button>
						<Button onPress={ () => onRefuse( 'refuse' ) }>
							{ __( 'Say no', 'pressylo' ) }
						</Button>
					</>
				) }
				{ may( 'withdraw' ) && ! may( 'decide' ) && (
					<Button onPress={ () => onRefuse( 'withdraw' ) }>
						{ __( 'Take back', 'pressylo' ) }
					</Button>
				) }
				{ assignment.article_id > 0 && (
					<Link
						to={ `/articles/${ assignment.article_id }` }
						className={ getButtonClasses(
							may( 'answer' ) ? 'normal' : 'main'
						) }
					>
						{ __( 'Open the article', 'pressylo' ) }
					</Link>
				) }
				{ may( 'complete' ) && (
					<Button
						isPending={ complete.isPending }
						onPress={ () =>
							complete.mutate( reference, {
								onError: showError,
							} )
						}
					>
						{ __( 'It is done', 'pressylo' ) }
					</Button>
				) }
				{ may( 'edit' ) && (
					<Button onPress={ () => onForm( 'edit' ) }>
						{ __( 'Change', 'pressylo' ) }
					</Button>
				) }
				{ may( 'cancel' ) && (
					<Button
						kind="danger"
						onPress={ () => onRefuse( 'cancel' ) }
					>
						{ __( 'Cancel the assignment', 'pressylo' ) }
					</Button>
				) }
			</div>
		</>
	);
}

export function AssignmentDialog( {
	id,
	isPitch,
	onClose,
}: {
	id: number;
	isPitch: boolean;
	onClose: () => void;
} ) {
	const list = useAction( listAssignments, {
		filter: { assignment_id: id },
	} );
	const [ refusal, setRefusal ] = useState< Refusal | null >( null );
	const [ purpose, setPurpose ] = useState< FormPurpose | null >( null );
	const assignment = list.data?.items[ 0 ];
	if ( assignment && refusal ) {
		return (
			<RefusalQuestion
				assignment={ assignment }
				kind={ refusal }
				onFinished={ onClose }
				onClose={ () => setRefusal( null ) }
			/>
		);
	}
	if ( assignment && purpose ) {
		return (
			<AssignmentForm
				purpose={ purpose }
				assignment={ assignment }
				onClose={ onClose }
			/>
		);
	}
	const missing = isPitch
		? __( 'Pitch', 'pressylo' )
		: __( 'Assignment', 'pressylo' );
	return (
		<Dialog
			title={ assignment?.title ?? missing }
			isOpen
			onClose={ onClose }
		>
			<Loaded questions={ [ list ] }>
				{ () =>
					assignment ? (
						<Content
							assignment={ assignment }
							onRefuse={ setRefusal }
							onForm={ setPurpose }
							onClose={ onClose }
						/>
					) : (
						<p>
							{ __( 'This is not here any more.', 'pressylo' ) }
						</p>
					)
				}
			</Loaded>
		</Dialog>
	);
}
