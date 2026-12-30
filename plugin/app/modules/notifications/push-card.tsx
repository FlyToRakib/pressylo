/**
 * Switches push messages on this device on and off.
 */
import {
	getPushState,
	type PushState,
	switchOffPush,
	switchOnPush,
} from '@pressylo/data';
import { Badge, Button, Card, Row, showError, Skeleton } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from 'react';

const getExplanations = (): Record< PushState, string > => ( {
	unsupported: __(
		'This browser cannot show messages of the Newsroom. Please try another one, and open the Newsroom with "https".',
		'pressylo'
	),
	needs_app: __(
		'On an iPhone or iPad, first put the Newsroom on the home screen: press "Share", then "Add to Home Screen". Open it from there and come back to this page.',
		'pressylo'
	),
	blocked: __(
		'Messages of this website are blocked in your browser. Allow them in the settings of the browser, then open this page again.',
		'pressylo'
	),
	off: __(
		'Messages appear on the screen even when the Newsroom is closed.',
		'pressylo'
	),
	on: __( 'Messages appear on the screen of this device.', 'pressylo' ),
} );

export function PushCard( { publicKey }: { publicKey: string } ) {
	const [ state, setState ] = useState< PushState | null >( null );
	const [ isPending, setPending ] = useState( false );
	useEffect( () => {
		void getPushState()
			.catch( (): PushState => 'unsupported' )
			.then( setState );
	}, [] );
	const run = async ( work: () => Promise< PushState > ) => {
		setPending( true );
		try {
			setState( await work() );
		} catch ( error ) {
			showError( error );
		}
		setPending( false );
	};
	if ( ! state ) {
		return (
			<Card>
				<Skeleton lines={ 2 } />
			</Card>
		);
	}
	const shown = publicKey ? state : 'unsupported';
	return (
		<Card title={ __( 'This device', 'pressylo' ) }>
			<Row
				title={
					<span className="inline-flex flex-wrap items-center gap-2">
						{ __( 'Messages on the screen', 'pressylo' ) }
						{ shown === 'on' && (
							<Badge tone="success">
								{ __( 'Switched on', 'pressylo' ) }
							</Badge>
						) }
					</span>
				}
				end={
					( shown === 'on' || shown === 'off' ) && (
						<Button
							isPending={ isPending }
							onPress={ () =>
								void run( () =>
									shown === 'on'
										? switchOffPush()
										: switchOnPush( publicKey )
								)
							}
						>
							{ shown === 'on'
								? __( 'Switch off', 'pressylo' )
								: __( 'Switch on', 'pressylo' ) }
						</Button>
					)
				}
			>
				{ getExplanations()[ shown ] }
			</Row>
		</Card>
	);
}
