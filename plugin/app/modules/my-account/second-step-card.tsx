import { Question } from '@pressylo/app';
import {
	type Account,
	type ActionInput,
	defineAction,
	getStart,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	Notice,
	reloadPage,
	Row,
	showError,
	showMessage,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { RecoveryCodes } from './recovery-codes';
import { SecondStepSetup } from './second-step-setup';

export type Method = ActionInput< 'accounts.add_second_step' >[ 'method' ];

const removeMethod = defineAction( 'accounts.remove_second_step', 'POST' );
const createCodes = defineAction( 'accounts.create_recovery_codes', 'POST' );

const getMethods = (): Array< {
	method: Method;
	label: string;
	help: string;
} > => [
	{
		method: 'authenticator_app',
		label: __( 'Authenticator app', 'pressylo' ),
		help: __(
			'An app on your phone shows a new code every 30 seconds. It also works without internet.',
			'pressylo'
		),
	},
	{
		method: 'email_code',
		label: __( 'Code by email', 'pressylo' ),
		help: __( 'We send you a code each time.', 'pressylo' ),
	},
];

export function SecondStepCard( { account }: { account: Account } ) {
	const [ adding, setAdding ] = useState< Method | null >( null );
	const [ removing, setRemoving ] = useState< Method | null >( null );
	const [ codes, setCodes ] = useState< string[] >( [] );
	const remove = useChange( removeMethod, {
		onFinished: () => {
			setRemoving( null );
			showMessage( __( 'It was switched off.', 'pressylo' ) );
		},
	} );
	const create = useChange( createCodes, {
		onFinished: ( { recovery_codes: created } ) => setCodes( created ),
	} );
	const active = account.second_steps;
	return (
		<Card title={ __( 'Second step', 'pressylo' ) }>
			<p className="mb-3 text-muted">
				{ __(
					'After the password we ask for a code. Then nobody can sign in who only knows your password.',
					'pressylo'
				) }
			</p>
			{ account.must_set_up_second_step && (
				<Notice tone="warning">
					{ __(
						'Your role needs a second step. Please add one now.',
						'pressylo'
					) }
				</Notice>
			) }
			<div className="mt-3">
				{ getMethods().map( ( { method, label, help } ) => {
					const isActive = active.includes( method );
					return (
						<Row
							key={ method }
							title={ label }
							end={
								isActive ? (
									<>
										<Badge tone="success">
											{ __( 'On', 'pressylo' ) }
										</Badge>
										<Button
											onPress={ () => {
												remove.reset();
												setRemoving( method );
											} }
										>
											{ __( 'Switch off', 'pressylo' ) }
										</Button>
									</>
								) : (
									<Button
										kind={
											! active.length &&
											method === 'authenticator_app'
												? 'main'
												: 'normal'
										}
										onPress={ () => setAdding( method ) }
									>
										{ __( 'Set up', 'pressylo' ) }
									</Button>
								)
							}
						>
							{ help }
						</Row>
					);
				} ) }
				{ active.length > 0 && (
					<Row
						title={ __( 'Recovery codes', 'pressylo' ) }
						end={
							<Button
								isPending={ create.isPending }
								onPress={ () =>
									create.mutate( {}, { onError: showError } )
								}
							>
								{ __( 'Make new codes', 'pressylo' ) }
							</Button>
						}
					>
						{ sprintf(
							/* translators: %d: number of codes. */
							_n(
								'%d code left.',
								'%d codes left.',
								account.recovery_code_count,
								'pressylo'
							),
							account.recovery_code_count
						) }{ ' ' }
						{ __( 'New codes replace the old ones.', 'pressylo' ) }
					</Row>
				) }
			</div>
			{ adding && (
				<SecondStepSetup
					method={ adding }
					onClose={ () => setAdding( null ) }
					onFinished={ ( created ) => {
						setAdding( null );
						setCodes( created );
						showMessage(
							__( 'The second step is on.', 'pressylo' )
						);
					} }
				/>
			) }
			{ removing && (
				<Question
					title={ __( 'Switch it off?', 'pressylo' ) }
					confirmLabel={ __( 'Switch off', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ () => setRemoving( null ) }
					onConfirm={ () => remove.mutate( { method: removing } ) }
				>
					{ __(
						'Your account is less safe without it.',
						'pressylo'
					) }
				</Question>
			) }
			{ codes.length > 0 && (
				<RecoveryCodes
					codes={ codes }
					onClose={ () => {
						setCodes( [] );
						// The server opens the Newsroom now. Notices, menu and Home follow.
						if ( getStart().account.must_set_up_second_step ) {
							reloadPage();
						}
					} }
				/>
			) }
		</Card>
	);
}
