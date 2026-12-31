/**
 * One issue: its words and articles, how it looks, and what became of it.
 */
import {
	ArticleChoice,
	Loaded,
	MomentField,
	Question,
	useLeaveWarning,
} from '@pressylo/app';
import {
	ActionError,
	can,
	formatDateTime,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Card,
	Dialog,
	getButtonClasses,
	Notice,
	PageHeader,
	RadioField,
	showError,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { useNavigate, useParams } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Send, Square, Trash2, WandSparkles } from 'lucide-react';
import { useState } from 'react';
import { writeNewsletterText } from '../ai/ai-actions';
import { useAi } from '../ai/use-ai';
import { IssueState } from './issue-state';
import {
	deleteIssue,
	getIssue,
	type Issue,
	sendIssue,
	sendTest,
	stopIssue,
	updateIssue,
} from './newsletter-actions';

const MOST_ARTICLES = 30;

function SendDialog( {
	issue,
	onClose,
}: {
	issue: Issue;
	onClose: () => void;
} ) {
	const [ when, setWhen ] = useState( 'now' );
	const [ moment, setMoment ] = useState< string | null >( null );
	const send = useChange( sendIssue, {
		onFinished: () => {
			showMessage(
				when === 'now'
					? __( 'The issue is going out.', 'pressylo' )
					: __( 'The issue goes out at the chosen time.', 'pressylo' )
			);
			onClose();
		},
	} );
	const errors = send.error instanceof ActionError ? send.error.fields : {};
	const { subscriber_count: count } = issue;
	return (
		<Dialog title={ __( 'Send', 'pressylo' ) } isOpen onClose={ onClose }>
			<p className="text-base font-semibold">{ issue.subject }</p>
			<p>
				{ sprintf(
					/* translators: %s: number of people. */
					_n(
						'%s person gets it. It cannot be called back.',
						'%s people get it. It cannot be called back.',
						count,
						'pressylo'
					),
					formatNumber( count )
				) }
			</p>
			{ issue.needs_service && (
				<Notice tone="warning">
					{ __(
						'The website itself sends these emails. Many can land in spam, and your hosting company may allow only a few an hour. Before the first newsletter, connect an email service or a mail server in the settings, under “Email”.',
						'pressylo'
					) }
				</Notice>
			) }
			{ send.error && (
				<Notice tone="danger">
					{ Object.values( errors ).join( ' ' ) ||
						send.error.message }
				</Notice>
			) }
			<RadioField
				label={ __( 'When?', 'pressylo' ) }
				value={ when }
				onChange={ setWhen }
				choices={ [
					{ value: 'now', label: __( 'Now', 'pressylo' ) },
					{ value: 'later', label: __( 'Later', 'pressylo' ) },
				] }
			/>
			{ when === 'later' && (
				<MomentField
					label={ __( 'Day', 'pressylo' ) }
					value={ moment }
					onChange={ setMoment }
				/>
			) }
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ send.isPending }
					isDisabled={ when === 'later' && ! moment }
					onPress={ () =>
						send.mutate( {
							issue_id: issue.id,
							version: issue.version,
							...( when === 'later' &&
								moment && { send_at: moment } ),
						} )
					}
				>
					{ when === 'later'
						? __( 'Send later', 'pressylo' )
						: __( 'Send now', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

function Results( { issue }: { issue: Issue } ) {
	const numbers = [
		{ label: __( 'Got it', 'pressylo' ), count: issue.sent_count },
		{
			label: __( 'Did not get it', 'pressylo' ),
			count: issue.failed_count,
		},
		...( issue.counts_opens
			? [
					{
						label: __( 'Opened', 'pressylo' ),
						count: issue.open_count,
					},
				]
			: [] ),
		{
			label: __( 'Visits of the website', 'pressylo' ),
			count: issue.click_count,
		},
	];
	return (
		<Card title={ __( 'Results', 'pressylo' ) }>
			<dl className="grid grid-cols-2 gap-4 sm:grid-cols-4">
				{ numbers.map( ( { label, count } ) => (
					<div key={ label } className="flex flex-col-reverse">
						<dt className="text-muted">{ label }</dt>
						<dd className="text-2xl font-semibold tabular-nums">
							{ formatNumber( count ) }
						</dd>
					</div>
				) ) }
			</dl>
		</Card>
	);
}

function IssueEditor( { issue }: { issue: Issue } ) {
	const navigate = useNavigate();
	const isDraft = issue.status === 'draft';
	const [ values, setValues ] = useState( {
		subject: issue.subject,
		introduction: issue.introduction,
		articles: issue.articles.map( ( { id, headline } ) => ( {
			id,
			name: headline,
		} ) ),
	} );
	const [ first ] = useState( values );
	const [ open, setOpen ] = useState< 'send' | 'delete' | null >( null );
	const isChanged = JSON.stringify( values ) !== JSON.stringify( first );
	useLeaveWarning( isChanged );
	const save = useChange( updateIssue, {
		onFinished: () => showMessage( __( 'Saved.', 'pressylo' ) ),
	} );
	const canWrite = useAi().canDo( 'channel_texts' );
	const write = useChange( writeNewsletterText, {
		onFinished: ( text ) => setValues( ( old ) => ( { ...old, ...text } ) ),
	} );
	const test = useChange( sendTest, {
		onFinished: ( { recipient } ) =>
			showMessage(
				sprintf(
					/* translators: %s: an email address. */
					__( 'The test went to %s.', 'pressylo' ),
					recipient
				)
			),
	} );
	const stop = useChange( stopIssue );
	const remove = useChange( deleteIssue, {
		onFinished: () =>
			void navigate( { to: '/newsletters', ignoreBlocker: true } ),
	} );
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const isRunning =
		issue.status === 'scheduled' || issue.status === 'sending';
	return (
		<div className="grid gap-4">
			<PageHeader
				title={ issue.subject || __( 'Without a subject', 'pressylo' ) }
				description={ issue.newsletter_name }
				actions={
					<>
						{ isDraft && (
							<>
								<Button
									icon={ Trash2 }
									onPress={ () => setOpen( 'delete' ) }
								>
									{ __( 'Delete', 'pressylo' ) }
								</Button>
								<Button
									isPending={ test.isPending }
									isDisabled={ isChanged }
									onPress={ () =>
										test.mutate(
											{ issue_id: issue.id },
											{ onError: showError }
										)
									}
								>
									{ __( 'Send me a test', 'pressylo' ) }
								</Button>
								{ can( 'send_newsletters' ) && (
									<Button
										kind="main"
										icon={ Send }
										isDisabled={ isChanged }
										onPress={ () => setOpen( 'send' ) }
									>
										{ __( 'Send', 'pressylo' ) }
									</Button>
								) }
							</>
						) }
						{ isRunning && can( 'send_newsletters' ) && (
							<Button
								kind="danger"
								icon={ Square }
								isPending={ stop.isPending }
								onPress={ () =>
									stop.mutate(
										{ issue_id: issue.id },
										{ onError: showError }
									)
								}
							>
								{ __( 'Stop', 'pressylo' ) }
							</Button>
						) }
						{ issue.url && (
							<a
								href={ issue.url }
								target="_blank"
								rel="noreferrer"
								className={ getButtonClasses() }
							>
								{ __( 'Open in the browser', 'pressylo' ) }
							</a>
						) }
					</>
				}
			/>
			<div className="flex flex-wrap items-center gap-2 text-muted">
				<IssueState status={ issue.status } />
				{ issue.send_at && formatDateTime( issue.send_at ) }
			</div>
			{ issue.problem && (
				<Notice tone="warning">{ issue.problem }</Notice>
			) }
			{ issue.total_count > 0 && <Results issue={ issue } /> }
			<div className="grid items-start gap-4 xl:grid-cols-2">
				{ isDraft && (
					<Card title={ __( 'Content', 'pressylo' ) }>
						<form
							className="grid gap-4"
							onSubmit={ ( submitted ) => {
								submitted.preventDefault();
								save.mutate( {
									issue_id: issue.id,
									version: issue.version,
									subject: values.subject,
									introduction: values.introduction,
									article_ids: values.articles.map(
										( { id } ) => id
									),
								} );
							} }
						>
							{ save.error && (
								<Notice tone="danger">
									{ save.error.message }
								</Notice>
							) }
							<TextField
								label={ __( 'Subject', 'pressylo' ) }
								value={ values.subject }
								maxLength={ 200 }
								error={ errors.subject }
								isRequired
								onChange={ ( subject ) =>
									setValues( { ...values, subject } )
								}
							/>
							<TextField
								label={ __( 'A few words first', 'pressylo' ) }
								value={ values.introduction }
								maxLength={ 3000 }
								rows={ 4 }
								error={ errors.introduction }
								onChange={ ( introduction ) =>
									setValues( { ...values, introduction } )
								}
							/>
							{ canWrite && (
								<Button
									icon={ WandSparkles }
									className="justify-self-start"
									isPending={ write.isPending }
									isDisabled={ values.articles.length === 0 }
									onPress={ () =>
										write.mutate(
											{
												article_ids:
													values.articles.map(
														( { id } ) => id
													),
											},
											{ onError: showError }
										)
									}
								>
									{ __( 'Let AI write both', 'pressylo' ) }
								</Button>
							) }
							<ArticleChoice
								label={ __(
									'Articles, in this order',
									'pressylo'
								) }
								chosen={ values.articles }
								most={ MOST_ARTICLES }
								isPublic
								onChange={ ( articles ) =>
									setValues( { ...values, articles } )
								}
							/>
							<ActionRow>
								<Button
									type="submit"
									kind="main"
									isPending={ save.isPending }
									isDisabled={ ! isChanged }
								>
									{ __( 'Save', 'pressylo' ) }
								</Button>
							</ActionRow>
						</form>
					</Card>
				) }
				<Card title={ __( 'Preview', 'pressylo' ) }>
					<div className="grid gap-3">
						{ isChanged && (
							<p className="text-muted">
								{ __(
									'Save to see your changes here.',
									'pressylo'
								) }
							</p>
						) }
						<iframe
							title={ __( 'Preview', 'pressylo' ) }
							sandbox=""
							srcDoc={ issue.html }
							className="h-160 w-full rounded-md border border-line bg-white"
						/>
					</div>
				</Card>
			</div>
			{ open === 'send' && (
				<SendDialog issue={ issue } onClose={ () => setOpen( null ) } />
			) }
			{ open === 'delete' && (
				<Question
					title={ __( 'Delete this draft?', 'pressylo' ) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ () => setOpen( null ) }
					onConfirm={ () => remove.mutate( { issue_id: issue.id } ) }
				>
					{ __( 'It was never sent.', 'pressylo' ) }
				</Question>
			) }
		</div>
	);
}

export default function IssueScreen() {
	const { id } = useParams( { strict: false } ) as { id: string };
	const issue = useAction( getIssue, { issue_id: Number( id ) } );
	return (
		<Loaded questions={ [ issue ] }>
			{ () => (
				<IssueEditor
					key={ `${ issue.data!.version } ${ issue.data!.status }` }
					issue={ issue.data! }
				/>
			) }
		</Loaded>
	);
}
