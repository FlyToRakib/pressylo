/**
 * Makes or changes a webhook.
 */
import { SeveralChoices } from '@pressylo/app';
import { ActionError, useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	Notice,
	Switch,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import {
	createWebhook,
	type KnownWebhooks,
	updateWebhook,
	type Webhook,
} from './api-actions';
import { ShownOnce } from './shown-once';

export function WebhookDialog( {
	webhook,
	known,
	onClose,
}: {
	webhook?: Webhook | undefined;
	known: KnownWebhooks;
	onClose: () => void;
} ) {
	const [ name, setName ] = useState( webhook?.name ?? '' );
	const [ url, setUrl ] = useState( webhook?.url ?? '' );
	const [ events, setEvents ] = useState( webhook?.events ?? [] );
	const [ isActive, setActive ] = useState( webhook?.status !== 'paused' );
	const create = useChange( createWebhook );
	const update = useChange( updateWebhook, { onFinished: onClose } );
	const save = webhook ? update : create;
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	return (
		<Dialog
			title={ webhook?.name ?? __( 'New webhook', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ create.data ? (
				<ShownOnce
					label={ __( 'Secret for the signature', 'pressylo' ) }
					value={ create.data.secret }
					onClose={ onClose }
				/>
			) : (
				<form
					className="grid gap-4"
					onSubmit={ ( event ) => {
						event.preventDefault();
						const input = {
							name,
							url,
							events,
							status: isActive
								? ( 'active' as const )
								: ( 'paused' as const ),
						};
						if ( webhook ) {
							update.mutate( {
								...input,
								webhook_id: webhook.id,
								version: webhook.version,
							} );
						} else {
							create.mutate( input );
						}
					} }
				>
					{ save.error && (
						<Notice tone="danger">{ save.error.message }</Notice>
					) }
					<TextField
						label={ __( 'Name', 'pressylo' ) }
						value={ name }
						maxLength={ 120 }
						error={ errors.name }
						isRequired
						onChange={ setName }
					/>
					<TextField
						label={ __(
							'Address of the other program',
							'pressylo'
						) }
						help={ __(
							'Zapier, Make and n8n show it when you begin with "Webhook".',
							'pressylo'
						) }
						type="url"
						value={ url }
						error={ errors.url }
						isRequired
						onChange={ setUrl }
					/>
					<SeveralChoices
						label={ __( 'Tell it when', 'pressylo' ) }
						choices={ known.events.map( ( { key, label } ) => ( {
							value: key,
							label,
						} ) ) }
						value={ events }
						error={ errors.events }
						onChange={ setEvents }
					/>
					<Switch isSelected={ isActive } onChange={ setActive }>
						{ __( 'Switched on', 'pressylo' ) }
					</Switch>
					<ActionRow>
						<Button onPress={ onClose }>
							{ __( 'Cancel', 'pressylo' ) }
						</Button>
						<Button
							type="submit"
							kind="main"
							isPending={ save.isPending }
							isDisabled={ events.length === 0 }
						>
							{ __( 'Save', 'pressylo' ) }
						</Button>
					</ActionRow>
				</form>
			) }
		</Dialog>
	);
}
