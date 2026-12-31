import {
	ColleagueChoice,
	type Found,
	Form,
	Loaded,
	Question,
	RecordHistory,
} from '@pressylo/app';
import {
	ActionError,
	can,
	formatDate,
	formatNumber,
	getStart,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Avatar,
	Badge,
	Button,
	Card,
	Dialog,
	Facts,
	Menu,
	Notice,
	PageHeader,
	Row,
	ActionRow,
	showError,
	showMessage,
} from '@pressylo/ui';
import { Link, useParams } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	ArrowRightLeft,
	ChevronDown,
	History,
	LockKeyhole,
	LockKeyholeOpen,
	Mail,
	ShieldOff,
} from 'lucide-react';
import { useState } from 'react';
import {
	assignRoles,
	getPerson,
	handOverWork,
	invitePerson,
	type Person,
	reactivatePerson,
	resetSecondStep,
	suspendPerson,
	updatePerson,
} from './people-actions';
import { nameRoles } from './people-screen';
import { EMPTY_ROLE, readRoles, RoleFields, writeRoles } from './role-fields';

function RolesDialog( {
	person,
	onClose,
}: {
	person: Person;
	onClose: () => void;
} ) {
	const [ roles, setRoles ] = useState( () =>
		person.roles.length ? readRoles( person.roles ) : [ EMPTY_ROLE ]
	);
	const assign = useChange( assignRoles, {
		refreshes: [ 'accounts' ],
		onFinished: () => {
			showMessage( __( 'The roles were saved.', 'pressylo' ) );
			onClose();
		},
	} );
	return (
		<Dialog
			title={ __( 'Change the roles', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			<RoleFields
				value={ roles }
				errors={
					assign.error instanceof ActionError
						? assign.error.fields
						: {}
				}
				onChange={ setRoles }
			/>
			{ assign.error && (
				<Notice tone="danger">{ assign.error.message }</Notice>
			) }
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ assign.isPending }
					onPress={ () =>
						assign.mutate( {
							user_id: person.id,
							roles: writeRoles( roles ),
						} )
					}
				>
					{ __( 'Save', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

/** Also comes after blocking, because somebody has to go on with the work. */
function HandOverDialog( {
	person,
	onClose,
}: {
	person: Person;
	onClose: () => void;
} ) {
	const [ chosen, setChosen ] = useState< Found[] >( [] );
	const handOver = useChange( handOverWork, {
		refreshes: [ 'articles', 'assignments', 'news_tips', 'platform' ],
		onFinished: ( { count } ) => {
			showMessage(
				count
					? sprintf(
							/* translators: 1: number of things, 2: name of a person. */
							_n(
								'%1$s thing belongs to %2$s now.',
								'%1$s things belong to %2$s now.',
								count,
								'pressylo'
							),
							formatNumber( count ),
							chosen[ 0 ]?.name ?? ''
						)
					: __( 'There was no open work.', 'pressylo' )
			);
			onClose();
		},
	} );
	return (
		<Dialog
			title={ __( 'Who goes on with the open work?', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<p>
				{ sprintf(
					/* translators: %s: name of a person. */
					__(
						'Articles that are not published, open assignments and news tips of %s go to another person. Names above articles stay.',
						'pressylo'
					),
					person.display_name
				) }
			</p>
			<ColleagueChoice
				label={ __( 'New person', 'pressylo' ) }
				chosen={ chosen }
				onChange={ setChosen }
				error={
					handOver.error instanceof ActionError
						? handOver.error.fields.new_user_id
						: undefined
				}
			/>
			{ handOver.error && (
				<Notice tone="danger">{ handOver.error.message }</Notice>
			) }
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Not now', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isDisabled={ ! chosen.length }
					isPending={ handOver.isPending }
					onPress={ () =>
						handOver.mutate( {
							user_id: person.id,
							new_user_id: chosen[ 0 ]!.id,
						} )
					}
				>
					{ __( 'Hand over', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

type Step = 'roles' | 'block' | 'hand-over' | 'second-step' | null;

function PersonPage( { person }: { person: Person } ) {
	const [ step, setStep ] = useState< Step >( null );
	const close = () => setStep( null );
	const invite = useChange( invitePerson, {
		onFinished: () =>
			showMessage( __( 'The invitation is on its way.', 'pressylo' ) ),
	} );
	const suspend = useChange( suspendPerson, {
		onFinished: () => setStep( 'hand-over' ),
	} );
	const reactivate = useChange( reactivatePerson );
	const reset = useChange( resetSecondStep, {
		onFinished: () => {
			close();
			showMessage( __( 'The second step was removed.', 'pressylo' ) );
		},
	} );
	const isOwn = person.id === getStart().account.id;
	const isActive = person.status === 'active';
	const labels = getStart().role_labels;
	const input = { user_id: person.id };
	return (
		<div className="mx-auto max-w-180">
			<PageHeader
				title={ person.display_name }
				history={
					<RecordHistory
						type="user"
						id={ person.id }
						permission="manage_people"
					/>
				}
				description={
					<span className="flex flex-wrap items-center gap-2">
						{ nameRoles( person ) }
						{ ! isActive && (
							<Badge tone="danger">
								{ __( 'Blocked', 'pressylo' ) }
							</Badge>
						) }
					</span>
				}
				start={ <Avatar name={ person.display_name } isLarge /> }
				actions={
					! isOwn &&
					person.can_be_changed && (
						<Menu
							label={ __( 'Actions', 'pressylo' ) }
							trigger={
								<Button>
									{ __( 'Actions', 'pressylo' ) }
									<ChevronDown size={ 16 } aria-hidden />
								</Button>
							}
							items={ [
								{
									key: 'invite',
									label: __(
										'Send an invitation',
										'pressylo'
									),
									icon: Mail,
									onSelect: () =>
										invite.mutate( input, {
											onError: showError,
										} ),
								},
								{
									key: 'second-step',
									label: __(
										'Remove the second step',
										'pressylo'
									),
									icon: ShieldOff,
									onSelect: () => setStep( 'second-step' ),
								},
								{
									key: 'hand-over',
									label: __(
										'Hand over open work',
										'pressylo'
									),
									icon: ArrowRightLeft,
									onSelect: () => setStep( 'hand-over' ),
								},
								isActive
									? {
											key: 'block',
											label: __(
												'Block the account',
												'pressylo'
											),
											icon: LockKeyhole,
											isDanger: true,
											startsGroup: true,
											onSelect: () => setStep( 'block' ),
										}
									: {
											key: 'unblock',
											label: __(
												'Open the account again',
												'pressylo'
											),
											icon: LockKeyholeOpen,
											startsGroup: true,
											onSelect: () =>
												reactivate.mutate( input, {
													onError: showError,
												} ),
										},
							] }
						/>
					)
				}
			/>
			<div className="grid gap-4">
				{ ! person.can_be_changed && (
					<Notice>
						{ __(
							'This account has more rights than yours, so you can only look at it.',
							'pressylo'
						) }
					</Notice>
				) }
				<Card
					title={ __( 'Roles', 'pressylo' ) }
					action={
						person.can_be_changed &&
						( ! isOwn || person.is_administrator ) && (
							<Button onPress={ () => setStep( 'roles' ) }>
								{ __( 'Change the roles', 'pressylo' ) }
							</Button>
						)
					}
				>
					{ person.is_administrator && (
						<Row title={ __( 'Administrator', 'pressylo' ) }>
							{ __(
								'Comes from WordPress and allows everything.',
								'pressylo'
							) }
						</Row>
					) }
					{ person.roles.map(
						( { role, scope_type: scope, ends_at: end } ) => (
							<Row key={ role } title={ labels[ role ] ?? role }>
								{ [
									{
										all: __(
											'The whole publication',
											'pressylo'
										),
										own: __( 'Only own work', 'pressylo' ),
									}[ scope ] ??
										__( 'Only for some parts', 'pressylo' ),
									end &&
										sprintf(
											/* translators: %s: date. */
											__( 'until %s', 'pressylo' ),
											formatDate( end )
										),
								]
									.filter( Boolean )
									.join( ' · ' ) }
							</Row>
						)
					) }
					{ ! person.is_administrator && ! person.roles.length && (
						<p className="text-muted">
							{ __(
								'Without a role this person cannot open the Newsroom.',
								'pressylo'
							) }
						</p>
					) }
				</Card>
				<Card title={ __( 'Account', 'pressylo' ) }>
					<div className="grid gap-4">
						<Facts
							facts={ [
								[
									__( 'Username', 'pressylo' ),
									person.username,
								],
								[
									__( 'Added', 'pressylo' ),
									formatDate( person.created_at ),
								],
								...( person.can_be_changed
									? []
									: ( [
											[
												__( 'Email', 'pressylo' ),
												person.email,
											],
										] as [ string, string ][] ) ),
							] }
						/>
						{ person.can_be_changed && (
							<Form
								key={ person.id }
								action={ updatePerson }
								fixedInput={ input }
								values={ {
									display_name: person.display_name,
									email: person.email,
								} }
								fields={ [
									{
										name: 'display_name',
										label: __( 'Name', 'pressylo' ),
										kind: 'text',
										maxLength: 100,
										isRequired: true,
										isHalf: true,
									},
									{
										name: 'email',
										label: __( 'Email', 'pressylo' ),
										kind: 'email',
										maxLength: 100,
										isRequired: true,
										isHalf: true,
									},
								] }
								submitLabel={ __( 'Save', 'pressylo' ) }
								onFinished={ () =>
									showMessage(
										__(
											'The account was saved.',
											'pressylo'
										)
									)
								}
							/>
						) }
					</div>
				</Card>
				{ can( 'view_audit_log' ) && (
					<Link
						to="/audit-log"
						search={ { actor_id: String( person.id ) } as never }
						className="inline-flex min-h-11 items-center gap-2 font-semibold text-accent-text hover:underline"
					>
						<History size={ 16 } aria-hidden />
						{ __( 'What this person has done', 'pressylo' ) }
					</Link>
				) }
			</div>
			{ step === 'roles' && (
				<RolesDialog person={ person } onClose={ close } />
			) }
			{ step === 'hand-over' && (
				<HandOverDialog person={ person } onClose={ close } />
			) }
			{ step === 'block' && (
				<Question
					title={ __( 'Block this account?', 'pressylo' ) }
					confirmLabel={ __( 'Block', 'pressylo' ) }
					reasonLabel={ __(
						'Reason, for the audit log',
						'pressylo'
					) }
					isPending={ suspend.isPending }
					error={ suspend.error }
					onClose={ close }
					onConfirm={ ( reason ) =>
						suspend.mutate( { ...input, reason } )
					}
				>
					{ __(
						'The person is signed out everywhere and cannot sign in. Articles and bylines stay. You can open the account again.',
						'pressylo'
					) }
				</Question>
			) }
			{ step === 'second-step' && (
				<Question
					title={ __( 'Remove the second step?', 'pressylo' ) }
					confirmLabel={ __( 'Remove', 'pressylo' ) }
					isPending={ reset.isPending }
					error={ reset.error }
					onClose={ close }
					onConfirm={ () => reset.mutate( input ) }
				>
					{ __(
						'Only do this when you are sure who is asking. Then the password is enough to sign in.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}

export default function PersonScreen() {
	const { id } = useParams( { strict: false } ) as { id: string };
	const person = useAction( getPerson, { user_id: Number( id ) } );
	return (
		<Loaded questions={ [ person ] }>
			{ () => <PersonPage person={ person.data! } /> }
		</Loaded>
	);
}
