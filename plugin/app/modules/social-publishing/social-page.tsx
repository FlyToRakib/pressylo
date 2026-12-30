/**
 * Connects accounts in social networks.
 */
import {
	Loaded,
	Question,
	SeveralChoices,
	useSectionChoices,
} from '@pressylo/app';
import { ActionError, formatDate, useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Card,
	Dialog,
	Notice,
	PageHeader,
	PasswordField,
	Row,
	SelectField,
	showMessage,
	Switch,
	TextField,
} from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useRef, useState } from 'react';
import {
	type Account,
	connectAccount,
	disconnectAccount,
	finishSignIn,
	listAccounts,
	type Network,
	updateAccount,
} from './social-actions';
import { getImages } from './social-names';

function ConnectDialog( {
	network,
	accountId,
	returnAddress,
	onClose,
}: {
	network: Network;
	accountId: number;
	returnAddress: string;
	onClose: () => void;
} ) {
	const [ values, setValues ] = useState< Record< string, string > >( {} );
	const connect = useChange( connectAccount, {
		onFinished: ( { sign_in_url: url } ) => {
			if ( url ) {
				window.location.assign( url );
				return;
			}
			showMessage( __( 'The account is connected.', 'pressylo' ) );
			onClose();
		},
	} );
	const errors =
		connect.error instanceof ActionError ? connect.error.fields : {};
	return (
		<Dialog title={ network.label } isOpen onClose={ onClose }>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					connect.mutate( {
						network: network.key,
						account_id: accountId,
						keys: network.fields.map( ( { name } ) => ( {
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
				{ network.has_sign_in && (
					<Notice>
						<p>
							{ __(
								'Enter this return address in your app at the network, exactly as it is:',
								'pressylo'
							) }
						</p>
						<p className="font-semibold break-all">
							{ returnAddress }
						</p>
					</Notice>
				) }
				{ network.fields.map(
					( { name, label, help, is_secret: isSecret } ) =>
						isSecret ? (
							<PasswordField
								key={ name }
								autoComplete="off"
								label={ label }
								help={ help }
								value={ values[ name ] ?? '' }
								error={ errors[ name ] }
								isRequired
								onChange={ ( value ) =>
									setValues( { ...values, [ name ]: value } )
								}
							/>
						) : (
							<TextField
								key={ name }
								label={ label }
								help={ help }
								value={ values[ name ] ?? '' }
								maxLength={ 2000 }
								error={ errors[ name ] }
								isRequired
								onChange={ ( value ) =>
									setValues( { ...values, [ name ]: value } )
								}
							/>
						)
				) }
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						type="submit"
						kind="main"
						isPending={ connect.isPending }
					>
						{ network.has_sign_in
							? __( 'Sign in there', 'pressylo' )
							: __( 'Connect', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Dialog>
	);
}

function AccountDialog( {
	account,
	onClose,
}: {
	account: Account;
	onClose: () => void;
} ) {
	const sections = useSectionChoices();
	const [ options, setOptions ] = useState( account.options );
	const save = useChange( updateAccount, {
		onFinished: () => {
			showMessage( __( 'The settings were saved.', 'pressylo' ) );
			onClose();
		},
	} );
	const set = ( changes: Partial< typeof options > ) =>
		setOptions( { ...options, ...changes } );
	return (
		<Dialog
			title={ `${ account.label }, ${ account.name }` }
			isOpen
			onClose={ onClose }
		>
			<div className="grid gap-4">
				{ save.error && (
					<Notice tone="danger">{ save.error.message }</Notice>
				) }
				<Switch
					isSelected={ options.is_automatic }
					onChange={ ( isOn ) => set( { is_automatic: isOn } ) }
				>
					{ __( 'Post every new article by itself', 'pressylo' ) }
				</Switch>
				{ options.is_automatic && (
					<SeveralChoices
						label={ __(
							'Only these sections (none means all)',
							'pressylo'
						) }
						choices={ sections }
						value={ options.section_ids.map( String ) }
						onChange={ ( ids ) =>
							set( { section_ids: ids.map( Number ) } )
						}
					/>
				) }
				<TextField
					label={ __( 'Text', 'pressylo' ) }
					help={ sprintf(
						/* translators: %s: words in braces. */
						__( '%s are filled from the article.', 'pressylo' ),
						'{headline} {summary} {section} {url}'
					) }
					value={ options.text }
					rows={ 4 }
					maxLength={ 1000 }
					onChange={ ( text ) => set( { text } ) }
				/>
				<SelectField
					label={ __( 'Picture', 'pressylo' ) }
					choices={ getImages() }
					value={ options.image }
					onChange={ ( image ) =>
						set( { image: image as typeof options.image } )
					}
				/>
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						kind="main"
						isPending={ save.isPending }
						onPress={ () =>
							save.mutate( { account_id: account.id, options } )
						}
					>
						{ __( 'Save', 'pressylo' ) }
					</Button>
				</ActionRow>
			</div>
		</Dialog>
	);
}

/** The network has sent the person back here. */
function useReturn() {
	const navigate = useNavigate();
	const isStarted = useRef( false );
	const leave = () =>
		void navigate( { to: '/settings/social', replace: true } );
	const finish = useChange( finishSignIn, {
		onFinished: () => {
			showMessage( __( 'The account is connected.', 'pressylo' ) );
			leave();
		},
	} );
	useEffect( () => {
		const values = new URLSearchParams( window.location.search );
		const code = values.get( 'code' );
		const state = values.get( 'state' );
		if ( code && state && ! isStarted.current ) {
			isStarted.current = true;
			finish.mutate( { code, state }, { onError: leave } );
		}
	} );
	return finish;
}

export default function SocialPage() {
	const accounts = useAction( listAccounts, {} );
	const finish = useReturn();
	const [ connecting, setConnecting ] = useState< {
		network: Network;
		accountId: number;
	} | null >( null );
	const [ changing, setChanging ] = useState< Account | null >( null );
	const [ leaving, setLeaving ] = useState< Account | null >( null );
	const remove = useChange( disconnectAccount, {
		onFinished: () => setLeaving( null ),
	} );
	const data = accounts.data;
	return (
		<>
			<PageHeader
				title={ __( 'Social networks', 'pressylo' ) }
				description={ __(
					'Connect your own page, profile or channel. The keys stay on your website and are never shown again.',
					'pressylo'
				) }
			/>
			{ finish.error && (
				<Notice tone="danger">
					{ ( finish.error instanceof ActionError &&
						finish.error.fields.code ) ||
						finish.error.message }
				</Notice>
			) }
			<Loaded questions={ [ accounts ] }>
				{ () => (
					<div className="grid gap-4">
						{ data!.accounts.length > 0 && (
							<Card title={ __( 'Connected', 'pressylo' ) }>
								{ data!.accounts.map( ( account ) => (
									<Row
										key={ account.id }
										title={ `${ account.label }, ${ account.name }` }
										name={ `${ account.label }, ${ account.name }` }
										end={
											<>
												{ ! account.is_working && (
													<Badge tone="danger">
														{ __(
															'Does not work',
															'pressylo'
														) }
													</Badge>
												) }
												<Button
													onPress={ () =>
														setChanging( account )
													}
												>
													{ __(
														'Change',
														'pressylo'
													) }
												</Button>
												<Button
													onPress={ () =>
														setConnecting( {
															network:
																data!.networks.find(
																	( {
																		key,
																	} ) =>
																		key ===
																		account.network
																)!,
															accountId:
																account.id,
														} )
													}
												>
													{ __(
														'New keys',
														'pressylo'
													) }
												</Button>
												<Button
													onPress={ () =>
														setLeaving( account )
													}
												>
													{ __(
														'Disconnect',
														'pressylo'
													) }
												</Button>
											</>
										}
									>
										{ account.expires_at
											? sprintf(
													/* translators: %s: a day. */
													__(
														'Its key works until %s.',
														'pressylo'
													),
													formatDate(
														account.expires_at
													)
												)
											: null }
									</Row>
								) ) }
							</Card>
						) }
						<Card title={ __( 'Connect an account', 'pressylo' ) }>
							{ data!.networks.map( ( network ) => (
								<Row
									key={ network.key }
									title={ network.label }
									name={ network.label }
									end={
										<Button
											onPress={ () =>
												setConnecting( {
													network,
													accountId: 0,
												} )
											}
										>
											{ __( 'Connect', 'pressylo' ) }
										</Button>
									}
								/>
							) ) }
						</Card>
					</div>
				) }
			</Loaded>
			{ connecting && (
				<ConnectDialog
					{ ...connecting }
					returnAddress={ data!.return_address }
					onClose={ () => setConnecting( null ) }
				/>
			) }
			{ changing && (
				<AccountDialog
					account={ changing }
					onClose={ () => setChanging( null ) }
				/>
			) }
			{ leaving && (
				<Question
					title={ sprintf(
						/* translators: %s: name of an account. */
						__( 'Disconnect %s?', 'pressylo' ),
						leaving.name
					) }
					confirmLabel={ __( 'Disconnect', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ () => setLeaving( null ) }
					onConfirm={ () =>
						remove.mutate( { account_id: leaving.id } )
					}
				>
					{ __(
						'Planned posts are not sent. Posts that are already in the network stay there.',
						'pressylo'
					) }
				</Question>
			) }
		</>
	);
}
