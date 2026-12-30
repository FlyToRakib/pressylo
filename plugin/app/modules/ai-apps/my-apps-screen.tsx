/**
 * AI apps that work in the name of this person.
 */
import { Loaded, Question } from '@pressylo/app';
import { formatTimeAgo, useAction, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	Notice,
	PageHeader,
	Row,
	showMessage,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Copy } from 'lucide-react';
import { useState } from 'react';
import {
	type Connection,
	endConnection,
	listConnections,
} from './ai-app-actions';

const describeRights = ( connection: Connection ) =>
	[
		__( 'Reads and prepares changes', 'pressylo' ),
		connection.may_save_drafts && __( 'saves drafts', 'pressylo' ),
		connection.may_publish && __( 'prepares publishing', 'pressylo' ),
	]
		.filter( Boolean )
		.join( ', ' );

function HowTo( { address }: { address: string } ) {
	return (
		<Card title={ __( 'Connect an app', 'pressylo' ) }>
			<div className="grid gap-4">
				<p>
					{ __(
						'Apps such as Claude, ChatGPT or Cursor can work with your newspaper. They see and do only what you may do.',
						'pressylo'
					) }
				</p>
				<ol className="grid list-decimal gap-1.5 ps-5">
					<li>
						{ __(
							'Open the settings of the app and look for "Connectors" or "MCP server".',
							'pressylo'
						) }
					</li>
					<li>
						{ __( 'Add a new one with this address:', 'pressylo' ) }
						<p className="my-1 rounded-md bg-sunken px-3 py-2 font-semibold break-all select-all">
							{ address }
						</p>
						<Button
							icon={ Copy }
							onPress={ () =>
								void navigator.clipboard
									.writeText( address )
									.then( () =>
										showMessage(
											__( 'Copied.', 'pressylo' )
										)
									)
							}
						>
							{ __( 'Copy', 'pressylo' ) }
						</Button>
					</li>
					<li>
						{ __(
							'The app brings you here. Say what it may do.',
							'pressylo'
						) }
					</li>
				</ol>
			</div>
		</Card>
	);
}

export default function MyAppsScreen() {
	const list = useAction( listConnections, {} );
	const [ ending, setEnding ] = useState< Connection | null >( null );
	const end = useChange( endConnection, {
		onFinished: () => {
			setEnding( null );
			showMessage( __( 'The app has no access any more.', 'pressylo' ) );
		},
	} );
	return (
		<div className="mx-auto max-w-160">
			<PageHeader title={ __( 'My AI apps', 'pressylo' ) } />
			<Loaded questions={ [ list ] }>
				{ () => (
					<div className="grid gap-4">
						{ list.data!.connections.length > 0 && (
							<Card title={ __( 'Connected', 'pressylo' ) }>
								{ list.data!.connections.map(
									( connection ) => (
										<Row
											key={ connection.id }
											title={ connection.name }
											name={ connection.name }
											end={
												<Button
													onPress={ () =>
														setEnding( connection )
													}
												>
													{ __(
														'Disconnect',
														'pressylo'
													) }
												</Button>
											}
										>
											{ describeRights( connection ) }
											{ connection.last_used_at && (
												<span className="block">
													{ sprintf(
														/* translators: %s: a time, e.g. "2 hours ago". */
														__(
															'Last used %s',
															'pressylo'
														),
														formatTimeAgo(
															connection.last_used_at
														)
													) }
												</span>
											) }
										</Row>
									)
								) }
							</Card>
						) }
						{ list.data!.can_connect ? (
							<HowTo address={ list.data!.address } />
						) : (
							<Notice tone="warning">
								{ __(
									'Apps can connect only when the website has an address with https.',
									'pressylo'
								) }
							</Notice>
						) }
					</div>
				) }
			</Loaded>
			{ ending && (
				<Question
					title={ sprintf(
						/* translators: %s: name of an app. */
						__( 'Disconnect %s?', 'pressylo' ),
						ending.name
					) }
					confirmLabel={ __( 'Disconnect', 'pressylo' ) }
					isPending={ end.isPending }
					error={ end.error }
					onClose={ () => setEnding( null ) }
					onConfirm={ () =>
						end.mutate( { connection_id: ending.id } )
					}
				>
					{ __(
						'It stops at once. What it has prepared still waits for your decision.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}
