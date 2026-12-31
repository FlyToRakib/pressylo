import { ChangeList, ListPage, useListState } from '@pressylo/app';
import {
	type ActionInput,
	can,
	defineAction,
	formatDateTime,
	formatNumber,
	getToday,
	type ListItem,
	runAction,
	saveTable,
	useAction,
} from '@pressylo/data';
import { Badge, Button, Dialog, Facts, showError } from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Download, History } from 'lucide-react';
import { useState } from 'react';

const listEntries = defineAction( 'platform.list_audit_log_entries', 'GET' );
const listActions = defineAction( 'platform.list_audited_actions', 'GET' );
const exportLog = defineAction( 'platform.export_audit_log', 'POST' );
type Filter = NonNullable<
	ActionInput< 'platform.export_audit_log' >[ 'filter' ]
>;
type Entry = ListItem< 'platform.list_audit_log_entries' >;

const FILTERS = [
	'entry_group',
	'surface',
	'actor_id',
	'action',
	'from',
	'to',
	'record_type',
	'record_id',
	'request_id',
] as const;

const getGroups = (): Record< string, string > => ( {
	editorial: __( 'Editorial', 'pressylo' ),
	administration: __( 'Administration', 'pressylo' ),
	money: __( 'Money', 'pressylo' ),
	security: __( 'Security', 'pressylo' ),
} );
const getSurfaces = (): Record< string, string > => ( {
	newsroom: __( 'Newsroom', 'pressylo' ),
	wp_admin: __( 'WordPress admin', 'pressylo' ),
	api: __( 'API', 'pressylo' ),
	mcp: __( 'AI app (MCP)', 'pressylo' ),
	ai: __( 'AI', 'pressylo' ),
	automation: __( 'Automation', 'pressylo' ),
	import: __( 'Content import', 'pressylo' ),
	system: __( 'By itself', 'pressylo' ),
} );
const toChoices = ( labels: Record< string, string > ) =>
	Object.entries( labels ).map( ( [ value, label ] ) => ( {
		value,
		label,
	} ) );

/** Through which door, with the name of the key, app or automation. */
const nameSurface = ( entry: Entry ) =>
	[
		getSurfaces()[ entry.surface ?? '' ] ?? entry.surface,
		entry.surface_name,
	]
		.filter( Boolean )
		.join( ': ' );

const describeMore = ( count: number ) =>
	sprintf(
		/* translators: %s: number of records. */
		_n( 'and %s more', 'and %s more', count, 'pressylo' ),
		formatNumber( count )
	);

/** Everything that the filters show now, as a table. */
function SaveButton() {
	const { state } = useListState();
	const [ isPending, setPending ] = useState( false );
	const save = async () => {
		setPending( true );
		try {
			const rows: Array< Array< string | number > > = [
				[
					__( 'When', 'pressylo' ),
					__( 'Who', 'pressylo' ),
					__( 'What happened', 'pressylo' ),
					__( 'Record', 'pressylo' ),
					__( 'Kind', 'pressylo' ),
					__( 'Through', 'pressylo' ),
					__( 'Reason', 'pressylo' ),
					__( 'Internet address', 'pressylo' ),
					__( 'Changes', 'pressylo' ),
				],
			];
			const filter = Object.fromEntries(
				FILTERS.filter( ( name ) => state[ name ] ).map( ( name ) => [
					name,
					state[ name ],
				] )
			) as Filter;
			let before = 0;
			do {
				const page: Awaited<
					ReturnType<
						typeof runAction< 'platform.export_audit_log' >
					>
				> = await runAction( exportLog, { filter, before_id: before } );
				for ( const entry of page.items ) {
					rows.push( [
						entry.created_at ?? '',
						entry.actor_name ?? '',
						entry.action_label ?? '',
						entry.record_label ?? '',
						getGroups()[ entry.entry_group ?? '' ] ?? '',
						nameSurface( entry ),
						entry.reason ?? '',
						entry.address ?? '',
						JSON.stringify( entry.changes ?? {} ),
					] );
				}
				before = page.next_before_id;
			} while ( before );
			saveTable( `audit-log-${ getToday() }`, rows );
		} catch ( error ) {
			showError( error );
		}
		setPending( false );
	};
	return (
		<Button
			icon={ Download }
			isPending={ isPending }
			onPress={ () => void save() }
		>
			{ __( 'Save as a file', 'pressylo' ) }
		</Button>
	);
}

function EntryDialog( {
	entry,
	onClose,
}: {
	entry: Entry;
	onClose: () => void;
} ) {
	const { change } = useListState();
	const show = ( filter: Record< string, string > ) => {
		change( {
			...Object.fromEntries( FILTERS.map( ( name ) => [ name, '' ] ) ),
			...filter,
		} );
		onClose();
	};
	const changes = Object.keys( entry.changes ?? {} );
	return (
		<Dialog
			title={ entry.action_label ?? '' }
			kind="drawer"
			isOpen
			onClose={ onClose }
		>
			<Facts
				facts={ [
					[
						__( 'When', 'pressylo' ),
						formatDateTime( entry.created_at ?? '' ),
					],
					[ __( 'Who', 'pressylo' ), entry.actor_name ],
					[ __( 'What', 'pressylo' ), entry.record_label ],
					[ __( 'Through', 'pressylo' ), nameSurface( entry ) ],
					[ __( 'Reason', 'pressylo' ), entry.reason ],
					[ __( 'Internet address', 'pressylo' ), entry.address ],
					[
						__( 'Number of the request', 'pressylo' ),
						<span
							key="request"
							className="font-mono text-[13px] break-all"
						>
							{ entry.request_id }
						</span>,
					],
				] }
			/>
			<div className="flex flex-wrap gap-2">
				{ Number( entry.line_count ) > 1 && (
					<Button
						onPress={ () =>
							show( { request_id: entry.request_id ?? '' } )
						}
					>
						{ sprintf(
							/* translators: %s: number of records. */
							__( 'Show all %s records', 'pressylo' ),
							formatNumber( entry.line_count ?? 0 )
						) }
					</Button>
				) }
				{ Number( entry.record_id ) > 0 && (
					<Button
						onPress={ () =>
							show( {
								record_type: entry.record_type ?? '',
								record_id: String( entry.record_id ),
							} )
						}
					>
						{ __( 'Everything about this record', 'pressylo' ) }
					</Button>
				) }
			</div>
			{ changes.length > 0 && (
				<section>
					<h3 className="mb-2 font-semibold">
						{ __( 'Changes', 'pressylo' ) }
					</h3>
					<ChangeList changes={ entry.changes } />
				</section>
			) }
		</Dialog>
	);
}

export default function AuditLogScreen() {
	const [ opened, setOpened ] = useState< Entry | null >( null );
	const actions = useAction( listActions, {} );
	return (
		<>
			<ListPage
				screen="audit-log"
				title={ __( 'Audit log', 'pressylo' ) }
				description={ __(
					'Who has done what, when and through which door. Nobody can change it.',
					'pressylo'
				) }
				action={ listEntries }
				actions={ can( 'export_data' ) && <SaveButton /> }
				filters={ [
					{
						name: 'actor_id',
						label: __( 'Who', 'pressylo' ),
						isPerson: true,
					},
					{
						name: 'action',
						label: __( 'What happened', 'pressylo' ),
						choices: ( actions.data?.actions ?? [] ).map(
							( { key: value, label } ) => ( { value, label } )
						),
					},
					{
						name: 'entry_group',
						label: __( 'Kind', 'pressylo' ),
						choices: toChoices( getGroups() ),
					},
					{
						name: 'surface',
						label: __( 'Through', 'pressylo' ),
						choices: toChoices( getSurfaces() ),
					},
					{ name: 'from', label: __( 'From', 'pressylo' ) },
					{ name: 'to', label: __( 'Until', 'pressylo' ) },
				] }
				hiddenFilters={ [ 'record_type', 'record_id', 'request_id' ] }
				getKey={ ( entry ) => entry.id ?? 0 }
				columns={ [
					{
						key: 'action',
						label: __( 'What happened', 'pressylo' ),
						isTitle: true,
						render: ( entry ) => (
							<Button
								kind="quiet"
								className="-ms-3.5 text-start text-ink"
								onPress={ () => setOpened( entry ) }
							>
								{ entry.action_label }
							</Button>
						),
					},
					{
						key: 'record',
						label: __( 'Record', 'pressylo' ),
						render: ( entry ) => (
							<>
								{ entry.record_label }
								{ Number( entry.line_count ) > 1 && (
									<span className="block text-[13px] text-muted">
										{ describeMore(
											Number( entry.line_count ) - 1
										) }
									</span>
								) }
							</>
						),
					},
					{
						key: 'actor',
						label: __( 'Who', 'pressylo' ),
						render: ( entry ) => entry.actor_name,
					},
					{
						key: 'group',
						label: __( 'Kind', 'pressylo' ),
						isExtra: true,
						render: ( entry ) => (
							<Badge>
								{ getGroups()[ entry.entry_group ?? '' ] ??
									entry.entry_group }
							</Badge>
						),
					},
					{
						key: 'created_at',
						label: __( 'When', 'pressylo' ),
						render: ( entry ) =>
							formatDateTime( entry.created_at ?? '' ),
					},
				] }
				empty={ {
					icon: History,
					title: __( 'Nothing has happened yet', 'pressylo' ),
					text: __( 'Every change appears here.', 'pressylo' ),
				} }
			/>
			{ opened && (
				<EntryDialog
					entry={ opened }
					onClose={ () => setOpened( null ) }
				/>
			) }
		</>
	);
}
