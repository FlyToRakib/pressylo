import { ListPage } from '@pressylo/app';
import { defineAction, formatDateTime, type ListItem } from '@pressylo/data';
import { Badge, Button, Dialog, Facts } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { History } from 'lucide-react';
import { useState } from 'react';

const listEntries = defineAction( 'platform.list_audit_log_entries', 'GET' );
type Entry = ListItem< 'platform.list_audit_log_entries' >;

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

/** A saved value as people read it. */
function writeValue( value: unknown ) {
	if ( value === null || value === undefined || value === '' ) {
		return '–';
	}
	if ( typeof value === 'boolean' ) {
		return value ? __( 'Yes', 'pressylo' ) : __( 'No', 'pressylo' );
	}
	return typeof value === 'object'
		? JSON.stringify( value )
		: String( value );
}

function EntryDialog( {
	entry,
	onClose,
}: {
	entry: Entry;
	onClose: () => void;
} ) {
	const changes = Object.entries( entry.changes ?? {} );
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
					[
						__( 'Through', 'pressylo' ),
						getSurfaces()[ entry.surface ?? '' ] ?? entry.surface,
					],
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
			{ changes.length > 0 && (
				<section>
					<h3 className="mb-2 font-semibold">
						{ __( 'Changes', 'pressylo' ) }
					</h3>
					<dl className="grid gap-3">
						{ changes.map( ( [ name, [ before, after ] ] ) => (
							<div key={ name }>
								<dt className="text-muted">
									{ name.replaceAll( '_', ' ' ) }
								</dt>
								<dd className="grid gap-1 break-words">
									<del className="text-danger">
										{ writeValue( before ) }
									</del>
									<ins className="text-success no-underline">
										{ writeValue( after ) }
									</ins>
								</dd>
							</div>
						) ) }
					</dl>
				</section>
			) }
		</Dialog>
	);
}

export default function AuditLogScreen() {
	const [ opened, setOpened ] = useState< Entry | null >( null );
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
				filters={ [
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
				hiddenFilters={ [
					'actor_id',
					'action',
					'record_type',
					'record_id',
					'request_id',
				] }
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
						render: ( entry ) => entry.record_label,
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
