/**
 * One poll: question, answers and result.
 */
import {
	Loaded,
	MomentField,
	Question,
	FormOfVersion,
	useLeaveWarning,
	useOpened,
	RecordHistory,
} from '@pressylo/app';
import {
	ActionError,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	IconButton,
	Notice,
	PageHeader,
	showError,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { useNavigate, useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import {
	archivePoll,
	createPoll,
	describeState,
	getPoll,
	type Poll,
	publishPoll,
	updatePoll,
} from './poll-actions';

const MOST_ANSWERS = 10;

function Result( { poll }: { poll: Poll } ) {
	return (
		<Card title={ __( 'Result', 'pressylo' ) }>
			<ul className="grid gap-4">
				{ poll.options.map( ( { id, text, percent } ) => (
					<li key={ id } className="grid gap-1.5">
						<span className="flex justify-between gap-4">
							<span className="wrap-anywhere">{ text }</span>
							<strong>{ formatNumber( percent ) }%</strong>
						</span>
						<span
							aria-hidden
							className="h-2 overflow-hidden rounded-full bg-line"
						>
							<span
								className="block h-full rounded-full bg-accent"
								style={ { width: `${ percent }%` } }
							/>
						</span>
					</li>
				) ) }
			</ul>
			<p className="mt-4 text-muted">
				{ sprintf(
					/* translators: %s: number of votes. */
					__(
						'Votes: %s. Everybody could take part, so this is not representative.',
						'pressylo'
					),
					formatNumber( poll.vote_count )
				) }
			</p>
		</Card>
	);
}

function PollForm( { poll: current }: { poll?: Poll } ) {
	const poll = useOpened( current );
	const navigate = useNavigate();
	const [ first ] = useState( () => ( {
		question: poll?.question ?? '',
		answers: poll?.options.map( ( { text } ) => text ) ?? [ '', '' ],
		ends_at: poll?.ends_at ?? null,
	} ) );
	const [ values, setValues ] = useState( first );
	const [ asks, setAsks ] = useState< 'publish' | 'end' | null >( null );
	const isChanged = values !== first;
	const create = useChange( createPoll, {
		onFinished: ( { id } ) =>
			void navigate( { to: `/polls/${ id }`, ignoreBlocker: true } ),
	} );
	const saved = {
		onFinished: () => {
			setAsks( null );
			showMessage( __( 'Saved.', 'pressylo' ) );
		},
	};
	const update = useChange( updatePoll, saved );
	const publish = useChange( publishPoll, saved );
	const archive = useChange( archivePoll, saved );
	useLeaveWarning( isChanged && ! create.isSuccess && ! update.isSuccess );
	const save = poll ? update : create;
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const hasVotes = Boolean( poll?.vote_count );
	const { answers } = values;
	const setAnswers = ( changed: string[] ) =>
		setValues( { ...values, answers: changed } );
	const target = { poll_id: poll?.id ?? 0, version: poll?.version ?? 0 };
	const input = {
		...values,
		answers: answers.filter( ( answer ) => answer.trim() ),
	};
	const state = poll && describeState( poll );
	return (
		<>
			<PageHeader
				title={ poll?.question ?? __( 'New poll', 'pressylo' ) }
				history={
					poll && (
						<RecordHistory
							type="poll"
							id={ poll.id }
							permission="manage_polls"
						/>
					)
				}
				actions={
					<>
						{ poll?.status === 'published' && (
							<Button onPress={ () => setAsks( 'end' ) }>
								{ __( 'End', 'pressylo' ) }
							</Button>
						) }
						<Button
							kind={
								poll && poll.status !== 'published'
									? 'normal'
									: 'main'
							}
							isDisabled={ ! isChanged }
							isPending={ save.isPending }
							onPress={ () =>
								poll
									? update.mutate( { ...target, ...input } )
									: create.mutate( input )
							}
						>
							{ __( 'Save', 'pressylo' ) }
						</Button>
						{ poll && poll.status !== 'published' && (
							<Button
								kind="main"
								isDisabled={ isChanged }
								onPress={ () => setAsks( 'publish' ) }
							>
								{ __( 'Publish', 'pressylo' ) }
							</Button>
						) }
					</>
				}
			/>
			{ state && (
				<p className="mb-4">
					<Badge tone={ state.tone }>{ state.label }</Badge>
				</p>
			) }
			{ save.error && (
				<Notice tone="danger">
					{ errors.answers ?? save.error.message }
				</Notice>
			) }
			<div className="grid max-w-3xl gap-4">
				<Card title={ __( 'Question', 'pressylo' ) }>
					<div className="grid gap-4">
						{ hasVotes && (
							<p className="text-muted">
								{ __(
									'Readers have voted already. Now you can change only when it ends.',
									'pressylo'
								) }
							</p>
						) }
						<TextField
							label={ __( 'What do you ask?', 'pressylo' ) }
							value={ values.question }
							maxLength={ 300 }
							isRequired
							isDisabled={ hasVotes }
							error={ errors.question }
							onChange={ ( question ) =>
								setValues( { ...values, question } )
							}
						/>
						{ answers.map( ( answer, index ) => {
							const label = sprintf(
								/* translators: %d: number of the answer. */
								__( 'Answer %d', 'pressylo' ),
								index + 1
							);
							return (
								<div
									// An answer has nothing but its place.
									key={ index }
									className="flex items-end gap-2"
								>
									<div className="min-w-0 flex-1">
										<TextField
											label={ label }
											value={ answer }
											maxLength={ 200 }
											isDisabled={ hasVotes }
											onChange={ ( text ) =>
												setAnswers(
													answers.with( index, text )
												)
											}
										/>
									</div>
									{ answers.length > 2 && ! hasVotes && (
										<IconButton
											icon={ X }
											label={ sprintf(
												/* translators: %s: e.g. "Answer 3". */
												__(
													'Take away: %s',
													'pressylo'
												),
												label
											) }
											onPress={ () =>
												setAnswers(
													answers.toSpliced(
														index,
														1
													)
												)
											}
										/>
									) }
								</div>
							);
						} ) }
						{ answers.length < MOST_ANSWERS && ! hasVotes && (
							<div>
								<Button
									icon={ Plus }
									onPress={ () =>
										setAnswers( [ ...answers, '' ] )
									}
								>
									{ __( 'One more answer', 'pressylo' ) }
								</Button>
							</div>
						) }
						<MomentField
							label={ __( 'Ends', 'pressylo' ) }
							help={ __(
								'Empty: until you end it yourself.',
								'pressylo'
							) }
							value={ values.ends_at }
							onChange={ ( moment ) =>
								setValues( { ...values, ends_at: moment } )
							}
						/>
					</div>
				</Card>
				{ poll && poll.status !== 'draft' && <Result poll={ poll } /> }
			</div>
			{ asks === 'publish' && (
				<Question
					title={ __( 'Publish this poll?', 'pressylo' ) }
					confirmLabel={ __( 'Publish', 'pressylo' ) }
					isPending={ publish.isPending }
					error={ publish.error }
					isDanger={ false }
					onClose={ () => setAsks( null ) }
					onConfirm={ () => publish.mutate( target ) }
				>
					{ __(
						'After the first vote nobody can change question and answers.',
						'pressylo'
					) }
				</Question>
			) }
			{ asks === 'end' && (
				<Question
					title={ __( 'End this poll?', 'pressylo' ) }
					confirmLabel={ __( 'End', 'pressylo' ) }
					isPending={ archive.isPending }
					error={ archive.error }
					isDanger={ false }
					onClose={ () => setAsks( null ) }
					onConfirm={ () =>
						archive.mutate( target, { onError: showError } )
					}
				>
					{ __(
						'Nobody can vote any more. The result stays where the poll stands in an article.',
						'pressylo'
					) }
				</Question>
			) }
		</>
	);
}

export default function PollScreen() {
	const { id } = useParams( { strict: false } );
	const isNew = id === 'new';
	const poll = useAction(
		getPoll,
		{ poll_id: Number( id ) },
		{ isEnabled: ! isNew }
	);
	return isNew ? (
		<PollForm key="new" />
	) : (
		<Loaded questions={ [ poll ] }>
			{ () => (
				<FormOfVersion record={ poll.data! }>
					{ ( opened ) => <PollForm poll={ opened } /> }
				</FormOfVersion>
			) }
		</Loaded>
	);
}
