/**
 * What happened to a record, who did it and when.
 */
import {
	can,
	defineAction,
	formatDateTime,
	useListAction,
} from '@pressylo/data';
import { Button, Dialog, EmptyState, Notice, Skeleton } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { History } from 'lucide-react';
import { useState } from 'react';

const listHistory = defineAction( 'platform.list_record_history', 'GET' );

/** A saved value as people read it. */
export function writeValue( value: unknown ) {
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

/** What was there before, and what came. */
export const ChangeList = ( {
	changes = {},
}: {
	changes: Record< string, unknown[] > | undefined;
} ) => (
	<dl className="grid gap-3">
		{ Object.entries( changes ).map( ( [ name, [ before, after ] ] ) => (
			<div key={ name }>
				<dt className="text-muted">{ name.replaceAll( '_', ' ' ) }</dt>
				<dd className="grid gap-1 break-words">
					<del className="line-clamp-6 text-danger">
						{ writeValue( before ) }
					</del>
					<ins className="line-clamp-6 text-success no-underline">
						{ writeValue( after ) }
					</ins>
				</dd>
			</div>
		) ) }
	</dl>
);

function Entries( { type, id }: { type: string; id: number } ) {
	const list = useListAction( listHistory, {
		record_type: type,
		record_id: id,
	} );
	const { error, isPending } = list;
	const items = list.data?.pages.flatMap( ( page ) => page.items ) ?? [];
	if ( error ) {
		return <Notice tone="danger">{ error.message }</Notice>;
	}
	if ( isPending ) {
		return <Skeleton lines={ 6 } />;
	}
	if ( ! items.length ) {
		return (
			<EmptyState
				icon={ History }
				title={ __( 'Nothing has happened yet.', 'pressylo' ) }
			/>
		);
	}
	return (
		<>
			<ol className="grid gap-4">
				{ items.map( ( entry ) => (
					<li
						key={ entry.id }
						className="border-b border-line pb-4 last:border-b-0"
					>
						<p className="font-semibold">{ entry.action_label }</p>
						<p className="text-[13px] text-muted">
							{ [
								entry.actor_name,
								formatDateTime( entry.created_at ?? '' ),
								entry.reason,
							]
								.filter( Boolean )
								.join( ' · ' ) }
						</p>
						{ Object.keys( entry.changes ?? {} ).length > 0 && (
							<details className="mt-1">
								<summary className="cursor-pointer py-1 text-accent-text">
									{ __( 'Changes', 'pressylo' ) }
								</summary>
								<ChangeList changes={ entry.changes } />
							</details>
						) }
					</li>
				) ) }
			</ol>
			{ list.hasNextPage && (
				<Button
					isPending={ list.isFetchingNextPage }
					onPress={ () => void list.fetchNextPage() }
				>
					{ __( 'Show more', 'pressylo' ) }
				</Button>
			) }
		</>
	);
}

export function RecordHistory( {
	type,
	id,
	permission,
}: {
	/** E.g. "poll". */
	type: string;
	id: number;
	/** Needed to look at it. */
	permission: string;
} ) {
	const [ isOpen, setOpen ] = useState( false );
	return (
		can( permission ) && (
			<>
				<Button
					kind="quiet"
					icon={ History }
					onPress={ () => setOpen( true ) }
				>
					{ __( 'What happened', 'pressylo' ) }
				</Button>
				<Dialog
					kind="drawer"
					title={ __( 'What happened', 'pressylo' ) }
					isOpen={ isOpen }
					onClose={ () => setOpen( false ) }
				>
					<Entries type={ type } id={ id } />
				</Dialog>
			</>
		)
	);
}
