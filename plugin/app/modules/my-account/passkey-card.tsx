import { Form, Question } from '@pressylo/app';
import {
	type Account,
	createPasskey,
	defineAction,
	formatDate,
	formatTimeAgo,
	hasPasskeys,
	isCanceled,
	useChange,
} from '@pressylo/data';
import {
	Button,
	Card,
	Dialog,
	Row,
	showError,
	showMessage,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Plus } from 'lucide-react';
import { useState } from 'react';

const startPasskey = defineAction( 'accounts.start_passkey', 'POST' );
const addPasskey = defineAction( 'accounts.add_passkey', 'POST' );
const renamePasskey = defineAction( 'accounts.rename_passkey', 'POST' );
const removePasskey = defineAction( 'accounts.remove_passkey', 'POST' );

type Passkey = Account[ 'passkeys' ][ number ];

/** A first name for it. The person can change it. */
function guessDevice() {
	const agent = navigator.userAgent;
	const names: Array< [ RegExp, string ] > = [
		[ /iPhone/, 'iPhone' ],
		[ /iPad/, 'iPad' ],
		[ /Android/, 'Android' ],
		[ /Mac OS/, 'Mac' ],
		[ /Windows/, 'Windows' ],
	];
	return (
		names.find( ( [ pattern ] ) => pattern.test( agent ) )?.[ 1 ] ??
		__( 'My device', 'pressylo' )
	);
}

function useNewPasskey() {
	const [ isPending, setPending ] = useState( false );
	const start = useChange( startPasskey );
	const add = useChange( addPasskey );
	const create = async () => {
		setPending( true );
		try {
			const { options } = await start.mutateAsync( {} );
			await add.mutateAsync( {
				name: guessDevice(),
				...( await createPasskey( options ) ),
			} );
			showMessage( __( 'The passkey was added.', 'pressylo' ) );
		} catch ( error ) {
			if (
				error instanceof DOMException &&
				error.name === 'InvalidStateError'
			) {
				showError(
					__( 'This device has a passkey already.', 'pressylo' )
				);
			} else if ( ! isCanceled( error ) ) {
				showError( error );
			}
		}
		setPending( false );
	};
	return { isPending, create };
}

export function PasskeyCard( { passkeys }: { passkeys: Passkey[] } ) {
	const [ renaming, setRenaming ] = useState< Passkey | null >( null );
	const [ removing, setRemoving ] = useState< Passkey | null >( null );
	const newPasskey = useNewPasskey();
	const remove = useChange( removePasskey, {
		onFinished: () => {
			setRemoving( null );
			showMessage( __( 'The passkey was removed.', 'pressylo' ) );
		},
	} );
	return (
		<Card
			title={ __( 'Passkeys', 'pressylo' ) }
			action={
				hasPasskeys() && (
					<Button
						icon={ Plus }
						isPending={ newPasskey.isPending }
						onPress={ () => void newPasskey.create() }
					>
						{ __( 'Add a passkey', 'pressylo' ) }
					</Button>
				)
			}
		>
			<p className="mb-3 text-muted last:mb-0">
				{ hasPasskeys()
					? __(
							'Sign in with your fingerprint, your face or the PIN of your device, without a password.',
							'pressylo'
						)
					: __( 'This browser does not know passkeys.', 'pressylo' ) }
			</p>
			{ passkeys.map( ( passkey ) => (
				<Row
					key={ passkey.id }
					title={ passkey.name }
					end={
						<>
							<Button
								kind="quiet"
								onPress={ () => setRenaming( passkey ) }
							>
								{ __( 'Rename', 'pressylo' ) }
							</Button>
							<Button
								onPress={ () => {
									remove.reset();
									setRemoving( passkey );
								} }
							>
								{ __( 'Remove', 'pressylo' ) }
							</Button>
						</>
					}
				>
					{ passkey.last_used_at
						? sprintf(
								/* translators: %s: time, e.g. "5 minutes ago". */
								__( 'Last used: %s', 'pressylo' ),
								formatTimeAgo( passkey.last_used_at )
							)
						: sprintf(
								/* translators: %s: date. */
								__( 'Added on %s', 'pressylo' ),
								formatDate( passkey.created_at )
							) }
				</Row>
			) ) }
			{ renaming && (
				<Dialog
					title={ __( 'Rename the passkey', 'pressylo' ) }
					isOpen
					onClose={ () => setRenaming( null ) }
				>
					<Form
						action={ renamePasskey }
						fixedInput={ { id: renaming.id } }
						values={ { name: renaming.name } }
						submitLabel={ __( 'Save', 'pressylo' ) }
						onCancel={ () => setRenaming( null ) }
						onFinished={ () => setRenaming( null ) }
						fields={ [
							{
								name: 'name',
								label: __( 'Name', 'pressylo' ),
								kind: 'text',
								isRequired: true,
								maxLength: 60,
							},
						] }
					/>
				</Dialog>
			) }
			{ removing && (
				<Question
					title={ __( 'Remove this passkey?', 'pressylo' ) }
					confirmLabel={ __( 'Remove', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ () => setRemoving( null ) }
					onConfirm={ () => remove.mutate( { id: removing.id } ) }
				>
					<b>{ removing.name }</b>
					<br />
					{ __(
						'You cannot sign in with it any more. Your password still works.',
						'pressylo'
					) }
				</Question>
			) }
		</Card>
	);
}
