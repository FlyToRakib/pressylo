/**
 * Services that send emails, and what each one is for.
 */
import { KeyFields, Loaded, Question, useSignInReturn } from '@pressylo/app';
import {
	ActionError,
	type ActionOutput,
	defineAction,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Card,
	Dialog,
	Menu,
	Notice,
	Row,
	SelectField,
	showError,
	showMessage,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { sendTest } from './email-actions';

const listProviders = defineAction( 'platform.list_email_providers', 'GET' );
const connectProvider = defineAction(
	'platform.connect_email_provider',
	'POST'
);
const finishSignIn = defineAction( 'platform.finish_email_sign_in', 'POST' );
const activateProvider = defineAction(
	'platform.activate_email_provider',
	'POST'
);
const disconnectProvider = defineAction(
	'platform.disconnect_email_provider',
	'POST'
);

type Known = ActionOutput< 'platform.list_email_providers' >;
type Provider = Known[ 'providers' ][ number ];
type Role = 'main' | 'reserve' | 'newsletter';

function CopyText( { children }: { children: string } ) {
	return <p className="font-semibold break-all select-all">{ children }</p>;
}

function ConnectDialog( {
	provider,
	returnUrl,
	onClose,
}: {
	provider: Provider;
	returnUrl: string;
	onClose: () => void;
} ) {
	const [ values, setValues ] = useState< Record< string, string > >( () =>
		Object.fromEntries(
			provider.fields.map( ( { name, value } ) => [ name, value ] )
		)
	);
	const connect = useChange( connectProvider, {
		onFinished: ( { sign_in_url: url } ) => {
			if ( url ) {
				window.location.assign( url );
				return;
			}
			showMessage(
				__( 'Connected. Now send yourself a test.', 'pressylo' )
			);
			onClose();
		},
	} );
	const errors =
		connect.error instanceof ActionError ? connect.error.fields : {};
	return (
		<Dialog title={ provider.label } isOpen onClose={ onClose }>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					connect.mutate( {
						provider: provider.key,
						keys: provider.fields.map( ( { name } ) => ( {
							name,
							value: values[ name ] ?? '',
						} ) ),
					} );
				} }
			>
				{ connect.error && (
					<Notice tone="danger">
						{ errors.keys ?? connect.error.message }
					</Notice>
				) }
				{ provider.is_sign_in && (
					<Notice>
						<p>
							{ __(
								'Enter this return address in your app there, exactly as it is:',
								'pressylo'
							) }
						</p>
						<CopyText>{ returnUrl }</CopyText>
					</Notice>
				) }
				<KeyFields
					fields={ provider.fields }
					values={ values }
					errors={ errors }
					onChange={ setValues }
				/>
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						type="submit"
						kind="main"
						isPending={ connect.isPending }
					>
						{ provider.is_sign_in
							? __( 'Sign in there', 'pressylo' )
							: __( 'Connect', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Dialog>
	);
}

/** How returned emails are reported to this website. */
function EventDialog( {
	provider,
	onClose,
}: {
	provider: Provider;
	onClose: () => void;
} ) {
	return (
		<Dialog
			title={ __( 'Returned emails', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<div className="grid gap-4">
				<p>{ provider.event_help }</p>
				<CopyText>{ provider.event_url }</CopyText>
				<p className="text-muted">
					{ __(
						'Addresses that do not exist and people who complain then get no more emails.',
						'pressylo'
					) }
				</p>
			</div>
		</Dialog>
	);
}

function ProviderRow( {
	provider,
	onConnect,
	onEvents,
	onLeave,
}: {
	provider: Provider;
	onConnect: () => void;
	onEvents: () => void;
	onLeave: () => void;
} ) {
	const test = useChange( sendTest, {
		onFinished: ( { recipient } ) =>
			showMessage(
				sprintf(
					/* translators: %s: email address. */
					__( 'A test is on its way to %s.', 'pressylo' ),
					recipient
				)
			),
	} );
	if ( ! provider.is_connected ) {
		return (
			<Row
				title={ provider.label }
				name={ provider.label }
				end={
					<Button onPress={ onConnect }>
						{ __( 'Connect', 'pressylo' ) }
					</Button>
				}
			/>
		);
	}
	const isReady = provider.is_working && provider.is_tested;
	const state = isReady
		? __( 'Works', 'pressylo' )
		: __( 'Needs a test', 'pressylo' );
	return (
		<Row
			title={ provider.label }
			name={ provider.label }
			end={
				<>
					{ provider.is_working ? (
						<Badge tone={ isReady ? 'success' : 'warning' }>
							{ state }
						</Badge>
					) : (
						<Badge tone="danger">
							{ __( 'Does not work', 'pressylo' ) }
						</Badge>
					) }
					<Button
						isPending={ test.isPending }
						onPress={ () =>
							test.mutate(
								{ provider: provider.key },
								{ onError: showError }
							)
						}
					>
						{ __( 'Send me a test', 'pressylo' ) }
					</Button>
					<Menu
						label={ __( 'More', 'pressylo' ) }
						trigger={
							<Button>{ __( 'More', 'pressylo' ) }</Button>
						}
						items={ [
							{
								key: 'keys',
								label: __( 'New keys', 'pressylo' ),
								onSelect: onConnect,
							},
							...( provider.event_url
								? [
										{
											key: 'events',
											label: __(
												'Returned emails',
												'pressylo'
											),
											onSelect: onEvents,
										},
									]
								: [] ),
							{
								key: 'leave',
								label: __( 'Disconnect', 'pressylo' ),
								isDanger: true,
								startsGroup: true,
								onSelect: onLeave,
							},
						] }
					/>
				</>
			}
		/>
	);
}

/** What sends which emails. */
function WayFields( { known }: { known: Known } ) {
	const activate = useChange( activateProvider, {
		onFinished: () => showMessage( __( 'Saved.', 'pressylo' ) ),
	} );
	const ready = known.providers
		.filter(
			( { is_connected: isConnected, is_tested: isTested } ) =>
				isConnected && isTested
		)
		.map( ( { key, label } ) => ( { value: key, label } ) );
	const website = __( 'This website or its mail server', 'pressylo' );
	const change = ( role: Role ) => ( provider: string ) =>
		activate.mutate( { role, provider }, { onError: showError } );
	const choose = ( choices: typeof ready, own: string ) =>
		// Otherwise a choice that is in use would be missing.
		choices.some( ( { value } ) => value === own )
			? choices
			: [ ...choices, { value: own, label: own } ];
	return (
		<div className="grid gap-4 border-b border-line pb-4 sm:grid-cols-2 lg:grid-cols-3">
			<SelectField
				label={ __( 'Emails go through', 'pressylo' ) }
				choices={ choose(
					[ { value: '', label: website }, ...ready ],
					known.main
				) }
				value={ known.main }
				onChange={ change( 'main' ) }
			/>
			<SelectField
				label={ __( 'If that fails', 'pressylo' ) }
				choices={ choose(
					[
						{ value: '', label: __( 'Wait', 'pressylo' ) },
						...( known.main
							? [ { value: 'website', label: website } ]
							: [] ),
						...ready.filter(
							( { value } ) => value !== known.main
						),
					],
					known.reserve
				) }
				value={ known.reserve }
				onChange={ change( 'reserve' ) }
			/>
			<SelectField
				label={ __( 'Newsletters go through', 'pressylo' ) }
				choices={ choose(
					[
						{
							value: '',
							label: __( 'The same way', 'pressylo' ),
						},
						...( known.main
							? [ { value: 'website', label: website } ]
							: [] ),
						...ready,
					],
					known.newsletter
				) }
				value={ known.newsletter }
				onChange={ change( 'newsletter' ) }
			/>
		</div>
	);
}

export function EmailServicesCard() {
	const list = useAction( listProviders, {} );
	const problem = useSignInReturn( finishSignIn, '/settings/email', () =>
		showMessage( __( 'Connected. Now send yourself a test.', 'pressylo' ) )
	);
	const [ open, setOpen ] = useState< {
		kind: 'connect' | 'events' | 'leave';
		key: string;
	} | null >( null );
	const close = () => setOpen( null );
	const leave = useChange( disconnectProvider, { onFinished: close } );
	const known = list.data;
	const chosen = known?.providers.find( ( { key } ) => key === open?.key );
	return (
		<Card title={ __( 'Email services', 'pressylo' ) }>
			<p className="mb-4 text-muted">
				{ __(
					'With a service more emails arrive, and they are sent faster. You need one for a large newsletter.',
					'pressylo'
				) }
			</p>
			{ problem && <Notice tone="danger">{ problem }</Notice> }
			{ known?.needs_server_test && (
				<Notice tone="warning">
					{ __(
						'Your mail server is not used yet. Press "Send me a test" at the top. When the test has left, all emails go through it.',
						'pressylo'
					) }
				</Notice>
			) }
			<Loaded questions={ [ list ] }>
				{ () => (
					<>
						{ known!.providers.some(
							( { is_connected: isConnected } ) => isConnected
						) && <WayFields known={ known! } /> }
						{ known!.providers.map( ( provider ) => (
							<ProviderRow
								key={ provider.key }
								provider={ provider }
								onConnect={ () =>
									setOpen( {
										kind: 'connect',
										key: provider.key,
									} )
								}
								onEvents={ () =>
									setOpen( {
										kind: 'events',
										key: provider.key,
									} )
								}
								onLeave={ () =>
									setOpen( {
										kind: 'leave',
										key: provider.key,
									} )
								}
							/>
						) ) }
					</>
				) }
			</Loaded>
			{ chosen && open?.kind === 'connect' && (
				<ConnectDialog
					provider={ chosen }
					returnUrl={ known!.return_url }
					onClose={ close }
				/>
			) }
			{ chosen && open?.kind === 'events' && (
				<EventDialog provider={ chosen } onClose={ close } />
			) }
			{ chosen && open?.kind === 'leave' && (
				<Question
					title={ sprintf(
						/* translators: %s: name of a service. */
						__( 'Disconnect %s?', 'pressylo' ),
						chosen.label
					) }
					confirmLabel={ __( 'Disconnect', 'pressylo' ) }
					isPending={ leave.isPending }
					error={ leave.error }
					onClose={ close }
					onConfirm={ () => leave.mutate( { provider: chosen.key } ) }
				>
					{ __(
						'What it was for goes back to the website itself.',
						'pressylo'
					) }
				</Question>
			) }
		</Card>
	);
}
