import { ListPage } from '@pressylo/app';
import { defineAction, formatDateTime, useChange } from '@pressylo/data';
import { Badge, Button, showError, showMessage, type Tone } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { MailCheck } from 'lucide-react';

const listEmails = defineAction( 'platform.list_email_log_entries', 'GET' );
const resendEmail = defineAction( 'platform.resend_email', 'POST' );

const getStates = (): Record< string, [ string, Tone ] > => ( {
	queued: [ __( 'Waits', 'pressylo' ), 'info' ],
	sending: [ __( 'On its way', 'pressylo' ), 'info' ],
	sent: [ __( 'Sent', 'pressylo' ), 'success' ],
	failed: [ __( 'Not sent', 'pressylo' ), 'danger' ],
	held: [ __( 'Held back', 'pressylo' ), 'warning' ],
	suppressed: [ __( 'Not wanted', 'pressylo' ), 'warning' ],
	bounced: [ __( 'Came back', 'pressylo' ), 'danger' ],
} );

export default function EmailLogPage() {
	const states = getStates();
	const resend = useChange( resendEmail, {
		onFinished: () =>
			showMessage( __( 'The email is on its way again.', 'pressylo' ) ),
	} );
	return (
		<ListPage
			screen="email-log"
			title={ __( 'Sent emails', 'pressylo' ) }
			action={ listEmails }
			searchLabel={ __( 'Search for the exact address', 'pressylo' ) }
			searchName="recipient"
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: Object.entries( states ).map(
						( [ value, [ label ] ] ) => ( { value, label } )
					),
				},
			] }
			getKey={ ( email ) => email.id ?? 0 }
			columns={ [
				{
					key: 'subject',
					label: __( 'Subject', 'pressylo' ),
					isTitle: true,
					render: ( email ) => email.subject,
				},
				{
					key: 'recipient',
					label: __( 'To', 'pressylo' ),
					render: ( email ) => (
						<span className="break-all">{ email.recipient }</span>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status = '', error } ) => (
						<>
							<Badge
								tone={ states[ status ]?.[ 1 ] ?? 'neutral' }
							>
								{ states[ status ]?.[ 0 ] ?? status }
							</Badge>
							{ error && (
								<span className="mt-1 block text-[13px] text-muted">
									{ error }
								</span>
							) }
						</>
					),
				},
				{
					key: 'created_at',
					label: __( 'When', 'pressylo' ),
					render: ( email ) =>
						formatDateTime(
							email.sent_at ?? email.created_at ?? ''
						),
				},
				{
					key: 'actions',
					label: '',
					render: ( { id, can_be_resent: isPossible } ) =>
						isPossible &&
						id && (
							<Button
								className="whitespace-nowrap"
								isDisabled={ resend.isPending }
								onPress={ () =>
									resend.mutate(
										{ id },
										{ onError: showError }
									)
								}
							>
								{ __( 'Send again', 'pressylo' ) }
							</Button>
						),
				},
			] }
			empty={ {
				icon: MailCheck,
				title: __( 'No email was sent yet', 'pressylo' ),
				text: __( 'Every email appears here.', 'pressylo' ),
			} }
		/>
	);
}
