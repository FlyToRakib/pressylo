/**
 * People who get newsletters. They are private: no program ever gets this list.
 */
import { ListPage, Question, useListState } from '@pressylo/app';
import {
	can,
	formatDate,
	getToday,
	type ListItem,
	runAction,
	saveTable,
	useAction,
	useChange,
} from '@pressylo/data';
import { Badge, Button, Notice, showError, showMessage } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Users } from 'lucide-react';
import { useState } from 'react';
import { ImportDialog } from './import-dialog';
import {
	deleteSubscriber,
	exportSubscribers,
	listNewsletters,
	listSubscribers,
} from './newsletter-actions';

type Subscriber = ListItem< 'newsletters.list_subscribers' >;

const getStates = () => [
	{
		value: 'active' as const,
		label: __( 'Gets emails', 'pressylo' ),
		tone: 'success' as const,
	},
	{
		value: 'unconfirmed' as const,
		label: __( 'Not confirmed', 'pressylo' ),
		tone: 'neutral' as const,
	},
	{
		value: 'left' as const,
		label: __( 'Has left', 'pressylo' ),
		tone: 'neutral' as const,
	},
	{
		value: 'stopped' as const,
		label: __( 'Emails do not arrive', 'pressylo' ),
		tone: 'danger' as const,
	},
];

const nameState = ( status: Subscriber[ 'status' ] ) =>
	getStates().find( ( { value } ) => value === status )!;

function DeleteButton( { person }: { person: Subscriber } ) {
	const [ isAsking, setAsking ] = useState( false );
	const remove = useChange( deleteSubscriber, {
		onFinished: () => showMessage( __( 'Deleted.', 'pressylo' ) ),
	} );
	return (
		<>
			<Button kind="danger" onPress={ () => setAsking( true ) }>
				{ __( 'Delete', 'pressylo' ) }
			</Button>
			{ isAsking && (
				<Question
					title={ sprintf(
						/* translators: %s: an email address. */
						__( 'Delete %s?', 'pressylo' ),
						person.email
					) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ () => setAsking( false ) }
					onConfirm={ () =>
						remove.mutate( { subscriber_id: person.id } )
					}
				>
					{ __(
						'The person gets no newsletter any more. This cannot be undone.',
						'pressylo'
					) }
				</Question>
			) }
		</>
	);
}

/** Saves all people who fit the filters. */
function ExportButton( { names }: { names: Map< number, string > } ) {
	const { state } = useListState();
	const [ isPending, setPending ] = useState( false );
	const save = async () => {
		setPending( true );
		try {
			const rows: Array< Array< string | number > > = [
				[
					__( 'Email address', 'pressylo' ),
					__( 'Name', 'pressylo' ),
					__( 'State', 'pressylo' ),
					__( 'Newsletters', 'pressylo' ),
					__( 'Since', 'pressylo' ),
					__( 'Confirmed', 'pressylo' ),
					__( 'Agreed to', 'pressylo' ),
				],
			];
			let cursor: string | null = '';
			const { newsletter_id: newsletter, status, search } = state;
			do {
				const page: Awaited<
					ReturnType<
						typeof runAction< 'newsletters.export_subscribers' >
					>
				> = await runAction( exportSubscribers, {
					filter: {
						...( search && { search } ),
						...( status && {
							status: status as Subscriber[ 'status' ],
						} ),
						...( newsletter && {
							newsletter_id: Number( newsletter ),
						} ),
					},
					cursor,
				} );
				for ( const person of page.items ) {
					rows.push( [
						person.email,
						person.name,
						nameState( person.status ).label,
						person.newsletter_ids
							.map( ( id ) => names.get( id ) ?? '' )
							.join( ', ' ),
						person.created_at,
						person.confirmed_at,
						person.consent_text,
					] );
				}
				cursor = page.next_cursor;
			} while ( cursor );
			saveTable( `subscribers-${ getToday() }`, rows );
		} catch ( error ) {
			showError( error );
		}
		setPending( false );
	};
	return (
		<Button isPending={ isPending } onPress={ () => void save() }>
			{ __( 'Save as a file', 'pressylo' ) }
		</Button>
	);
}

export default function SubscribersScreen() {
	const mayChange = can( 'manage_newsletters' );
	const { data } = useAction( listNewsletters, {}, { isEnabled: mayChange } );
	const [ isImporting, setImporting ] = useState( false );
	const newsletters = data?.newsletters ?? [];
	const names = new Map(
		newsletters.map( ( { id, name } ) => [ id, name ] )
	);
	return (
		<ListPage
			screen="subscribers"
			title={ __( 'Subscribers', 'pressylo' ) }
			description={ __( 'People who get newsletters.', 'pressylo' ) }
			action={ listSubscribers }
			searchLabel={ __( 'Search by email or name', 'pressylo' ) }
			filters={ [
				{
					name: 'newsletter_id',
					label: __( 'Newsletter', 'pressylo' ),
					choices: newsletters.map( ( { id, name } ) => ( {
						value: String( id ),
						label: name,
					} ) ),
				},
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getStates().map( ( { value, label } ) => ( {
						value,
						label,
					} ) ),
				},
			] }
			actions={
				<>
					<ExportButton names={ names } />
					{ mayChange && newsletters.length > 0 && (
						<Button onPress={ () => setImporting( true ) }>
							{ __( 'Add from a file', 'pressylo' ) }
						</Button>
					) }
				</>
			}
			columns={ [
				{
					key: 'email',
					label: __( 'Email address', 'pressylo' ),
					isTitle: true,
					render: ( person ) => (
						<span className="grid">
							<span className="font-semibold wrap-anywhere">
								{ person.email }
							</span>
							<span className="text-[13px] wrap-anywhere text-muted">
								{ person.name }
							</span>
						</span>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => {
						const { label, tone } = nameState( status );
						return <Badge tone={ tone }>{ label }</Badge>;
					},
				},
				{
					key: 'newsletters',
					label: __( 'Newsletters', 'pressylo' ),
					render: ( { newsletter_ids: ids } ) =>
						ids
							.map( ( id ) => names.get( id ) )
							.filter( Boolean )
							.join( ', ' ) || '–',
				},
				{
					key: 'created_at',
					label: __( 'Since', 'pressylo' ),
					render: ( person ) => formatDate( person.created_at ),
				},
				...( mayChange
					? [
							{
								key: 'actions',
								label: __( 'Actions', 'pressylo' ),
								render: ( person: Subscriber ) => (
									<DeleteButton person={ person } />
								),
							},
						]
					: [] ),
			] }
			empty={ {
				icon: Users,
				title: __( 'No subscribers yet', 'pressylo' ),
				text: __(
					'As soon as somebody signs up on the website, you see it here.',
					'pressylo'
				),
			} }
		>
			{ data && ! newsletters.length && (
				<div className="mb-4">
					<Notice tone="info">
						{ __(
							'Make a newsletter first. Then readers can sign up for it.',
							'pressylo'
						) }
					</Notice>
				</div>
			) }
			{ isImporting && (
				<ImportDialog
					newsletters={ newsletters }
					onClose={ () => setImporting( false ) }
				/>
			) }
		</ListPage>
	);
}
