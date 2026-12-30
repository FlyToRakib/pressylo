/**
 * Push messages that readers got, and how many came to the website.
 */
import { ListPage, useListState } from '@pressylo/app';
import { formatDateTime, formatNumber, useAction } from '@pressylo/data';
import { Badge, Button } from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { BellRing, Send } from 'lucide-react';
import { useState } from 'react';
import { MessageDialog } from './message-dialog';
import { getPushAudience, listPushMessages } from './push-actions';

const getAudiences = () => [
	{ value: 'breaking', label: __( 'Breaking news', 'pressylo' ) },
	{ value: 'followers', label: __( 'Followers', 'pressylo' ) },
	{ value: 'everyone', label: __( 'Everybody', 'pressylo' ) },
];

const getStates = () => ( {
	sending: {
		label: __( 'Going out', 'pressylo' ),
		tone: 'warning' as const,
	},
	sent: { label: __( 'Sent', 'pressylo' ), tone: 'success' as const },
	stopped: { label: __( 'Not sent', 'pressylo' ), tone: 'neutral' as const },
} );

export default function PushScreen() {
	const { state } = useListState();
	const [ isWriting, setWriting ] = useState( Boolean( state.new ) );
	const { data } = useAction( getPushAudience, {} );
	return (
		<ListPage
			screen="push_messages"
			title={ __( 'Push messages', 'pressylo' ) }
			description={ __(
				'News on the phone, for readers who want it.',
				'pressylo'
			) }
			action={ listPushMessages }
			filters={ [
				{
					name: 'audience',
					label: __( 'For', 'pressylo' ),
					choices: getAudiences(),
				},
			] }
			actions={
				<Button
					kind="main"
					icon={ Send }
					onPress={ () => setWriting( true ) }
				>
					{ __( 'New message', 'pressylo' ) }
				</Button>
			}
			columns={ [
				{
					key: 'text',
					label: __( 'Message', 'pressylo' ),
					isTitle: true,
					render: ( message ) => (
						<span className="grid">
							<a
								href={ message.url }
								target="_blank"
								rel="noreferrer"
								className="font-semibold wrap-anywhere hover:underline"
							>
								{ message.text }
							</a>
							{ message.problem && (
								<span className="text-[13px] text-muted">
									{ message.problem }
								</span>
							) }
						</span>
					),
				},
				{
					key: 'audience',
					label: __( 'For', 'pressylo' ),
					render: ( { audience } ) =>
						getAudiences().find(
							( { value } ) => value === audience
						)?.label,
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => {
						const { label, tone } = getStates()[ status ];
						return <Badge tone={ tone }>{ label }</Badge>;
					},
				},
				{
					key: 'created_at',
					label: __( 'When', 'pressylo' ),
					render: ( message ) => formatDateTime( message.created_at ),
				},
				{
					key: 'sent_count',
					label: __( 'Devices', 'pressylo' ),
					render: ( message ) => formatNumber( message.sent_count ),
				},
				{
					key: 'click_count',
					label: __( 'Visits', 'pressylo' ),
					render: ( message ) => formatNumber( message.click_count ),
				},
			] }
			empty={ {
				icon: BellRing,
				title: __( 'No messages yet', 'pressylo' ),
				text: __(
					'New articles are sent by themselves to everybody who follows their section, topics or author.',
					'pressylo'
				),
			} }
		>
			{ data && (
				<p className="mb-4 text-muted">
					{ sprintf(
						/* translators: 1: number of devices, 2: number of devices that want breaking news. */
						_n(
							'%1$s device gets messages, %2$s of them breaking news.',
							'%1$s devices get messages, %2$s of them breaking news.',
							data.everyone,
							'pressylo'
						),
						formatNumber( data.everyone ),
						formatNumber( data.breaking )
					) }
				</p>
			) }
			{ isWriting && (
				<MessageDialog onClose={ () => setWriting( false ) } />
			) }
		</ListPage>
	);
}
