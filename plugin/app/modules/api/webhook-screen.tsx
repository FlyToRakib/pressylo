/**
 * One webhook with everything that was sent.
 */
import { ListPage, Loaded, NotFound, Question } from '@pressylo/app';
import { formatDateTime, useAction, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	Dialog,
	Notice,
	showError,
	showMessage,
	type Tone,
} from '@pressylo/ui';
import { useNavigate, useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Send } from 'lucide-react';
import { useState } from 'react';
import {
	deleteWebhook,
	type Delivery,
	type KnownWebhooks,
	listDeliveries,
	listWebhooks,
	renewWebhookSecret,
	resendDelivery,
	testWebhook,
	type Webhook,
} from './api-actions';
import { ShownOnce } from './shown-once';
import { WebhookDialog } from './webhook-dialog';

const getStates = (): Record< Delivery[ 'status' ], [ string, Tone ] > => ( {
	waiting: [ __( 'On its way', 'pressylo' ), 'info' ],
	done: [ __( 'Arrived', 'pressylo' ), 'success' ],
	failed: [ __( 'Did not arrive', 'pressylo' ), 'danger' ],
} );

function DeliveryActions( { delivery }: { delivery: Delivery } ) {
	const [ isOpen, setOpen ] = useState( false );
	const resend = useChange( resendDelivery );
	return (
		<span className="flex flex-wrap gap-2">
			<Button onPress={ () => setOpen( true ) }>
				{ __( 'Show', 'pressylo' ) }
			</Button>
			<Button
				isPending={ resend.isPending }
				onPress={ () =>
					resend.mutate(
						{ delivery_id: delivery.id },
						{ onError: showError }
					)
				}
			>
				{ __( 'Send again', 'pressylo' ) }
			</Button>
			{ isOpen && (
				<Dialog
					title={ delivery.event }
					isOpen
					onClose={ () => setOpen( false ) }
				>
					{ /* The keyboard must be able to scroll it. */ }
					<pre
						tabIndex={ 0 }
						className="overflow-x-auto rounded-md bg-subtle p-3 text-[13px]"
						dir="ltr"
					>
						{ delivery.message }
					</pre>
				</Dialog>
			) }
		</span>
	);
}

function OneWebhook( {
	webhook,
	known,
}: {
	webhook: Webhook;
	known: KnownWebhooks;
} ) {
	const navigate = useNavigate();
	const [ open, setOpen ] = useState< '' | 'edit' | 'delete' >( '' );
	const test = useChange( testWebhook, {
		onFinished: ( { is_ok: isOk, problem } ) =>
			isOk
				? showMessage( __( 'It works.', 'pressylo' ) )
				: showError( new Error( problem ) ),
	} );
	const renew = useChange( renewWebhookSecret );
	const remove = useChange( deleteWebhook, {
		onFinished: () => void navigate( { to: '/api' } ),
	} );
	return (
		<ListPage
			screen="webhook_deliveries"
			title={ webhook.name }
			description={ webhook.url }
			action={ listDeliveries }
			fixedInput={ { filter: { webhook_id: webhook.id } } }
			actions={
				<>
					<Button
						icon={ Send }
						isPending={ test.isPending }
						onPress={ () =>
							test.mutate(
								{ webhook_id: webhook.id },
								{ onError: showError }
							)
						}
					>
						{ __( 'Send test', 'pressylo' ) }
					</Button>
					<Button
						isPending={ renew.isPending }
						onPress={ () =>
							renew.mutate(
								{ webhook_id: webhook.id },
								{ onError: showError }
							)
						}
					>
						{ __( 'New secret', 'pressylo' ) }
					</Button>
					<Button onPress={ () => setOpen( 'delete' ) }>
						{ __( 'Delete', 'pressylo' ) }
					</Button>
					<Button kind="main" onPress={ () => setOpen( 'edit' ) }>
						{ __( 'Change', 'pressylo' ) }
					</Button>
				</>
			}
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: Object.entries( getStates() ).map(
						( [ value, [ label ] ] ) => ( { value, label } )
					),
				},
			] }
			columns={ [
				{
					key: 'event',
					label: __( 'Event', 'pressylo' ),
					isTitle: true,
					render: ( { event, created_at: moment } ) => (
						<span className="grid">
							<span className="font-semibold wrap-anywhere">
								{ known.events.find(
									( { key } ) => key === event
								)?.label ?? event }
							</span>
							<span className="text-[13px] text-muted">
								{ formatDateTime( moment ) }
							</span>
						</span>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status, problem } ) => (
						<span className="grid justify-items-start gap-1">
							<Badge tone={ getStates()[ status ][ 1 ] }>
								{ getStates()[ status ][ 0 ] }
							</Badge>
							{ problem && (
								<span className="text-[13px] text-muted">
									{ problem }
								</span>
							) }
						</span>
					),
				},
				{
					key: 'actions',
					label: __( 'Actions', 'pressylo' ),
					render: ( delivery ) => (
						<DeliveryActions delivery={ delivery } />
					),
				},
			] }
			empty={ {
				icon: Send,
				title: __( 'Nothing was sent yet', 'pressylo' ),
				text: __(
					'Press "Send test" to see whether the other side answers.',
					'pressylo'
				),
			} }
		>
			{ webhook.status === 'paused' && (
				<Notice tone="warning">
					{ __(
						'This webhook is off. Nothing is sent.',
						'pressylo'
					) }
				</Notice>
			) }
			{ open === 'edit' && (
				<WebhookDialog
					webhook={ webhook }
					known={ known }
					onClose={ () => setOpen( '' ) }
				/>
			) }
			{ renew.data && (
				<Dialog
					title={ __( 'New secret', 'pressylo' ) }
					isOpen
					onClose={ renew.reset }
				>
					<p>
						{ __(
							'The old one is valid for 24 more hours.',
							'pressylo'
						) }
					</p>
					<ShownOnce
						label={ __( 'Secret for the signature', 'pressylo' ) }
						value={ renew.data.secret }
						onClose={ renew.reset }
					/>
				</Dialog>
			) }
			{ open === 'delete' && (
				<Question
					title={ sprintf(
						/* translators: %s: name of a webhook. */
						__( 'Delete "%s"?', 'pressylo' ),
						webhook.name
					) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onConfirm={ () =>
						remove.mutate( { webhook_id: webhook.id } )
					}
					onClose={ () => setOpen( '' ) }
				>
					{ __(
						'The other program is not told anything any more.',
						'pressylo'
					) }
				</Question>
			) }
		</ListPage>
	);
}

export default function WebhookScreen() {
	const { id } = useParams( { strict: false } );
	const known = useAction( listWebhooks, {} );
	const webhook = known.data?.webhooks.find(
		( one ) => String( one.id ) === id
	);
	return (
		<Loaded questions={ [ known ] }>
			{ () =>
				webhook ? (
					<OneWebhook webhook={ webhook } known={ known.data! } />
				) : (
					<NotFound />
				)
			}
		</Loaded>
	);
}
