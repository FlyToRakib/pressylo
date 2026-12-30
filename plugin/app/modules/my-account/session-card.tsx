import { Question } from '@pressylo/app';
import {
	defineAction,
	formatTimeAgo,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	ErrorState,
	Row,
	showError,
	showMessage,
	Skeleton,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';

const listSessions = defineAction( 'accounts.list_own_sessions', 'GET' );
const endSession = defineAction( 'accounts.end_own_session', 'POST' );
const endOtherSessions = defineAction( 'accounts.end_other_sessions', 'POST' );

/** "Chrome on Windows", as far as the browser tells it. */
function describeDevice( agent: string ) {
	const find = ( names: Array< [ RegExp, string ] > ) =>
		names.find( ( [ pattern ] ) => pattern.test( agent ) )?.[ 1 ];
	const browser = find( [
		[ /Edg/, 'Edge' ],
		[ /OPR/, 'Opera' ],
		[ /Firefox|FxiOS/, 'Firefox' ],
		[ /Chrome|CriOS/, 'Chrome' ],
		[ /Safari/, 'Safari' ],
	] );
	const system = find( [
		[ /iPhone/, 'iPhone' ],
		[ /iPad/, 'iPad' ],
		[ /Android/, 'Android' ],
		[ /Windows/, 'Windows' ],
		[ /Mac OS/, 'Mac' ],
		[ /Linux/, 'Linux' ],
	] );
	if ( ! browser || ! system ) {
		return browser ?? system ?? __( 'Unknown device', 'pressylo' );
	}
	return sprintf(
		/* translators: 1: browser, 2: device. */
		__( '%1$s on %2$s', 'pressylo' ),
		browser,
		system
	);
}

export function SessionCard() {
	const [ isAsking, setAsking ] = useState( false );
	const { data, error, refetch } = useAction( listSessions, {} );
	const end = useChange( endSession, {
		onFinished: () => showMessage( __( 'Signed out there.', 'pressylo' ) ),
	} );
	const endOthers = useChange( endOtherSessions, {
		onFinished: () => {
			setAsking( false );
			showMessage(
				__( 'All other devices were signed out.', 'pressylo' )
			);
		},
	} );
	return (
		<Card
			title={ __( 'Your devices', 'pressylo' ) }
			action={
				<Button onPress={ () => setAsking( true ) }>
					{ __( 'Sign out all others', 'pressylo' ) }
				</Button>
			}
		>
			{ error && (
				<ErrorState error={ error } onRetry={ () => void refetch() } />
			) }
			{ ! data && ! error && <Skeleton lines={ 3 } /> }
			{ data?.items.map( ( session ) => (
				<Row
					key={ session.id }
					title={ describeDevice( session.user_agent ) }
					end={
						session.is_current ? (
							<Badge tone="success">
								{ __( 'This device', 'pressylo' ) }
							</Badge>
						) : (
							<Button
								onPress={ () =>
									end.mutate(
										{ session: session.id },
										{ onError: showError }
									)
								}
							>
								{ __( 'Sign out', 'pressylo' ) }
							</Button>
						)
					}
				>
					{ formatTimeAgo( session.last_active_at ) }
					{ session.ip_address && ` · ${ session.ip_address }` }
				</Row>
			) ) }
			{ isAsking && (
				<Question
					title={ __( 'Sign out all other devices?', 'pressylo' ) }
					confirmLabel={ __( 'Sign out all others', 'pressylo' ) }
					isPending={ endOthers.isPending }
					error={ endOthers.error }
					onClose={ () => setAsking( false ) }
					onConfirm={ () => endOthers.mutate( {} ) }
				>
					{ __( 'You stay signed in on this device.', 'pressylo' ) }
				</Question>
			) }
		</Card>
	);
}
