/**
 * Keys for programs, webhooks and the open data.
 */
import { Loaded, Question, SettingsForm, useListState } from '@pressylo/app';
import { can, formatTimeAgo, useAction, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	EmptyState,
	getButtonClasses,
	PageHeader,
	Row,
	Switch,
	TextField,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { KeyRound, Plus, Webhook as WebhookIcon } from 'lucide-react';
import { useState } from 'react';
import {
	type ApiKey,
	listApiKeys,
	listWebhooks,
	revokeApiKey,
	type Webhook,
} from './api-actions';
import { KeyDialog } from './key-dialog';
import { WebhookDialog } from './webhook-dialog';

const describeUse = ( moment: string ) =>
	moment
		? sprintf(
				/* translators: %s: how long ago. */
				__( 'Last used %s', 'pressylo' ),
				formatTimeAgo( moment )
			)
		: __( 'Not used yet', 'pressylo' );

function KeyRow( { apiKey, onEnd }: { apiKey: ApiKey; onEnd: () => void } ) {
	const { name, state } = apiKey;
	return (
		<Row
			title={ name }
			name={ name }
			end={
				state === 'active' ? (
					<Button onPress={ onEnd }>
						{ __( 'End it', 'pressylo' ) }
						<span className="sr-only">{ `: ${ name }` }</span>
					</Button>
				) : (
					<Badge tone="neutral">
						{ state === 'expired'
							? __( 'Over', 'pressylo' )
							: __( 'Ended', 'pressylo' ) }
					</Badge>
				)
			}
		>
			{ [
				`${ apiKey.key_hint }…`,
				apiKey.owner_name,
				describeUse( apiKey.last_used_at ),
			].join( ' · ' ) }
		</Row>
	);
}

function WebhookRow( { webhook }: { webhook: Webhook } ) {
	const { id, name, status, url } = webhook;
	return (
		<Row
			name={ name }
			title={
				<Link
					to={ `/api/webhooks/${ id }` }
					className="inline-flex min-h-11 items-center font-semibold wrap-anywhere hover:underline"
				>
					{ name }
				</Link>
			}
			end={
				<Badge tone={ status === 'active' ? 'success' : 'warning' }>
					{ status === 'active'
						? __( 'On', 'pressylo' )
						: __( 'Off', 'pressylo' ) }
				</Badge>
			}
		>
			<span className="wrap-anywhere">{ url }</span>
		</Row>
	);
}

export default function ApiScreen() {
	const { state, change } = useListState();
	const keys = useAction( listApiKeys, {} );
	const webhooks = useAction( listWebhooks, {} );
	const [ ending, setEnding ] = useState< ApiKey | null >( null );
	const revoke = useChange( revokeApiKey, {
		onFinished: () => setEnding( null ),
	} );
	const close = () => change( { new: '' } );
	return (
		<>
			<PageHeader
				title={ __( 'API and webhooks', 'pressylo' ) }
				description={ __(
					'Connect apps, Zapier, Make, n8n or a print system.',
					'pressylo'
				) }
				actions={
					<Link
						to="/api/documentation"
						className={ getButtonClasses( 'normal' ) }
					>
						{ __( 'What programs can do', 'pressylo' ) }
					</Link>
				}
			/>
			<Loaded questions={ [ keys, webhooks ] }>
				{ () => (
					<div className="grid gap-4">
						<Card
							title={ __( 'Keys', 'pressylo' ) }
							action={
								<Button
									icon={ Plus }
									onPress={ () => change( { new: 'key' } ) }
								>
									{ __( 'New key', 'pressylo' ) }
								</Button>
							}
						>
							{ keys.data!.keys.map( ( one ) => (
								<KeyRow
									key={ one.id }
									apiKey={ one }
									onEnd={ () => setEnding( one ) }
								/>
							) ) }
							{ keys.data!.keys.length === 0 && (
								<EmptyState
									icon={ KeyRound }
									title={ __( 'No keys', 'pressylo' ) }
								>
									{ __(
										'A key lets another program work with your articles. It never has more rights than you.',
										'pressylo'
									) }
								</EmptyState>
							) }
							<div className="mt-4">
								<TextField
									label={ __(
										'Address of the API',
										'pressylo'
									) }
									value={ keys.data!.address }
									onChange={ () => {} }
								/>
							</div>
						</Card>
						<Card
							title={ __( 'Webhooks', 'pressylo' ) }
							action={
								<Button
									icon={ Plus }
									onPress={ () =>
										change( { new: 'webhook' } )
									}
								>
									{ __( 'New webhook', 'pressylo' ) }
								</Button>
							}
						>
							{ webhooks.data!.webhooks.map( ( one ) => (
								<WebhookRow key={ one.id } webhook={ one } />
							) ) }
							{ webhooks.data!.webhooks.length === 0 && (
								<EmptyState
									icon={ WebhookIcon }
									title={ __( 'No webhooks', 'pressylo' ) }
								>
									{ __(
										'A webhook tells another program at once when something happens, e.g. when an article is published.',
										'pressylo'
									) }
								</EmptyState>
							) }
						</Card>
						{ can( 'manage_settings' ) && (
							<SettingsForm< {
								has_public_api: boolean;
							} > section="api">
								{ ( { values, change: set } ) => (
									<Card
										title={ __( 'Open data', 'pressylo' ) }
									>
										<Switch
											isSelected={ values.has_public_api }
											onChange={ ( isOn ) =>
												set( { has_public_api: isOn } )
											}
										>
											{ __(
												'Apps may read published articles without a key',
												'pressylo'
											) }
										</Switch>
									</Card>
								) }
							</SettingsForm>
						) }
						{ state.new === 'key' && (
							<KeyDialog known={ keys.data! } onClose={ close } />
						) }
						{ state.new === 'webhook' && (
							<WebhookDialog
								known={ webhooks.data! }
								onClose={ close }
							/>
						) }
					</div>
				) }
			</Loaded>
			{ ending && (
				<Question
					title={ sprintf(
						/* translators: %s: name of a key. */
						__( 'End the key "%s"?', 'pressylo' ),
						ending.name
					) }
					confirmLabel={ __( 'End it', 'pressylo' ) }
					isPending={ revoke.isPending }
					error={ revoke.error }
					onConfirm={ () => revoke.mutate( { key_id: ending.id } ) }
					onClose={ () => setEnding( null ) }
				>
					{ __(
						'The program can do nothing any more, at once and for ever.',
						'pressylo'
					) }
				</Question>
			) }
		</>
	);
}
