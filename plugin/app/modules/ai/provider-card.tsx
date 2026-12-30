/**
 * The service that does the work of AI, with the keys of the owner.
 */
import { KeyFields, Loaded, Question } from '@pressylo/app';
import { ActionError, useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Card,
	Dialog,
	Notice,
	Row,
	showError,
	showMessage,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import {
	type AiServices,
	connectAiProvider,
	disconnectAiProvider,
	listAiProviders,
	testAiProvider,
} from './ai-actions';

type Provider = AiServices[ 'providers' ][ number ];

function ConnectDialog( {
	provider,
	onConnected,
	onClose,
}: {
	provider: Provider;
	onConnected: () => void;
	onClose: () => void;
} ) {
	const [ values, setValues ] = useState< Record< string, string > >( () =>
		Object.fromEntries(
			provider.fields.map( ( { name, value } ) => [ name, value ] )
		)
	);
	const connect = useChange( connectAiProvider, {
		onFinished: () => {
			onClose();
			onConnected();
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
						{ __( 'Connect and test', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Dialog>
	);
}

/** What the connected service can do. */
function describe( provider: Provider ) {
	const models = [
		...new Set( [ provider.quick_model, provider.strong_model ] ),
	].filter( Boolean );
	return [
		models.length &&
			sprintf(
				/* translators: %s: names of AI models. */
				__( 'Models: %s', 'pressylo' ),
				models.join( ', ' )
			),
		! provider.has_known_price &&
			__(
				'Its prices are not known, so costs are not counted.',
				'pressylo'
			),
		! provider.can_use_tools && __( 'Without the assistant.', 'pressylo' ),
		! provider.can_transcribe &&
			__( 'Cannot write down speech.', 'pressylo' ),
	]
		.filter( Boolean )
		.join( ' ' );
}

export function ProviderCard() {
	const list = useAction( listAiProviders, {} );
	const [ open, setOpen ] = useState< {
		kind: 'connect' | 'leave';
		key: string;
	} | null >( null );
	const close = () => setOpen( null );
	const test = useChange( testAiProvider, {
		onFinished: () => showMessage( __( 'It works.', 'pressylo' ) ),
	} );
	const runTest = () => test.mutate( {}, { onError: showError } );
	const leave = useChange( disconnectAiProvider, { onFinished: close } );
	const providers = list.data?.providers ?? [];
	const chosen = providers.find( ( { key } ) => key === open?.key );
	const hasOne = providers.some(
		( { is_connected: isConnected } ) => isConnected
	);
	return (
		<Card title={ __( 'AI service', 'pressylo' ) }>
			<p className="mb-4 text-muted">
				{ __(
					'You use your own account at one of these services and pay there. The key stays on your website and is never shown again.',
					'pressylo'
				) }
			</p>
			<Loaded questions={ [ list ] }>
				{ () =>
					providers.map( ( provider ) => (
						<Row
							key={ provider.key }
							title={ provider.label }
							name={ provider.label }
							end={
								provider.is_connected ? (
									<>
										<Badge
											tone={
												provider.is_working
													? 'success'
													: 'danger'
											}
										>
											{ provider.is_working
												? __( 'Connected', 'pressylo' )
												: __(
														'Does not work',
														'pressylo'
													) }
										</Badge>
										<Button
											isPending={ test.isPending }
											onPress={ runTest }
										>
											{ __( 'Test', 'pressylo' ) }
										</Button>
										<Button
											onPress={ () =>
												setOpen( {
													kind: 'connect',
													key: provider.key,
												} )
											}
										>
											{ __( 'Change', 'pressylo' ) }
										</Button>
										<Button
											onPress={ () =>
												setOpen( {
													kind: 'leave',
													key: provider.key,
												} )
											}
										>
											{ __( 'Disconnect', 'pressylo' ) }
										</Button>
									</>
								) : (
									<Button
										onPress={ () =>
											setOpen( {
												kind: 'connect',
												key: provider.key,
											} )
										}
									>
										{ hasOne
											? __(
													'Use this instead',
													'pressylo'
												)
											: __( 'Connect', 'pressylo' ) }
									</Button>
								)
							}
						>
							{ provider.is_connected
								? describe( provider )
								: null }
						</Row>
					) )
				}
			</Loaded>
			{ chosen && open?.kind === 'connect' && (
				<ConnectDialog
					provider={ chosen }
					onConnected={ runTest }
					onClose={ close }
				/>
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
					onConfirm={ () => leave.mutate( {} ) }
				>
					{ __(
						'Everything works on without AI. The key is deleted here.',
						'pressylo'
					) }
				</Question>
			) }
		</Card>
	);
}
