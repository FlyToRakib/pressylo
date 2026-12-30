/**
 * An AI app asks to work in the name of this person. It comes from the app and
 * goes back there.
 */
import { Loaded } from '@pressylo/app';
import { useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Card,
	Facts,
	Notice,
	PageHeader,
	Switch,
} from '@pressylo/ui';
import { useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { allowApp, type AppRequest, getAppRequest } from './ai-app-actions';

function Decision( { id, app }: { id: string; app: AppRequest } ) {
	const [ maySaveDrafts, setSaveDrafts ] = useState( false );
	const [ mayPublish, setPublish ] = useState( false );
	const allow = useChange( allowApp, {
		onFinished: ( { return_url: url } ) => window.location.assign( url ),
	} );
	return (
		<div className="mx-auto max-w-140">
			<PageHeader
				title={ sprintf(
					/* translators: %s: name of an app. */
					__( 'Connect "%s"?', 'pressylo' ),
					app.name
				) }
			/>
			<Card>
				<div className="grid gap-4">
					{ allow.error && (
						<Notice tone="danger">{ allow.error.message }</Notice>
					) }
					{ ! app.is_known_website && (
						<Notice tone="warning">
							{ __(
								'The app has chosen this name itself. Go on only if you have just started this in your own app.',
								'pressylo'
							) }
						</Notice>
					) }
					<Facts
						facts={ [
							...( app.host
								? [
										[
											__( 'Website', 'pressylo' ),
											app.host,
										] as [ string, string ],
									]
								: [] ),
							[
								__( 'Afterwards you go to', 'pressylo' ),
								app.return_host,
							],
						] }
					/>
					<div>
						<p className="font-semibold">
							{ __( 'The app may:', 'pressylo' ) }
						</p>
						<ul className="grid list-disc gap-1 ps-5">
							<li>
								{ __(
									'read in the Newsroom what you may read',
									'pressylo'
								) }
							</li>
							<li>
								{ __(
									'prepare changes. Nothing happens before you say yes in the Newsroom.',
									'pressylo'
								) }
							</li>
						</ul>
					</div>
					<Switch
						isSelected={ maySaveDrafts }
						onChange={ setSaveDrafts }
					>
						{ __(
							'Also save drafts of articles without asking',
							'pressylo'
						) }
					</Switch>
					{ app.can_allow_publishing && (
						<Switch
							isSelected={ mayPublish }
							onChange={ setPublish }
						>
							{ __(
								'Also prepare publishing. You still say yes each time.',
								'pressylo'
							) }
						</Switch>
					) }
					<p className="text-muted">
						{ __(
							'It never sees passwords, news tips, subscribers or payments. You can end it at any time in "My account".',
							'pressylo'
						) }
					</p>
					<ActionRow>
						<Button
							isDisabled={ allow.isPending }
							onPress={ () =>
								window.location.assign( app.refuse_url )
							}
						>
							{ __( 'No', 'pressylo' ) }
						</Button>
						<Button
							kind="main"
							isPending={ allow.isPending }
							onPress={ () =>
								allow.mutate( {
									request_id: id,
									may_save_drafts: maySaveDrafts,
									may_publish: mayPublish,
								} )
							}
						>
							{ __( 'Connect', 'pressylo' ) }
						</Button>
					</ActionRow>
				</div>
			</Card>
		</div>
	);
}

export default function ConnectAppScreen() {
	const id = String( useParams( { strict: false } ).id );
	const request = useAction( getAppRequest, { request_id: id } );
	return (
		<Loaded questions={ [ request ] }>
			{ () => <Decision id={ id } app={ request.data! } /> }
		</Loaded>
	);
}
