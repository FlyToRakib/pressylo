/**
 * What came in, and what waits.
 */
import { ListPage } from '@pressylo/app';
import { can, formatDateTime, useAction, useChange } from '@pressylo/data';
import { Badge, Button, showError } from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { FileInput, Sparkles } from 'lucide-react';
import { useState } from 'react';
import {
	acceptItem,
	type Item,
	listItems,
	listSources,
	skipItem,
} from './import-actions';
import { WriteDialog } from '../ai/write-dialog';
import { useAi } from '../ai/use-ai';
import { getStates } from './import-names';

function ItemActions( { item }: { item: Item } ) {
	const navigate = useNavigate();
	const accept = useChange( acceptItem, {
		onFinished: ( { article_id: id } ) =>
			void navigate( { to: `/articles/${ id }` } ),
	} );
	const skip = useChange( skipItem );
	const ai = useAi();
	const [ isWriting, setWriting ] = useState( false );
	if ( ! [ 'idea', 'waiting', 'draft' ].includes( item.status ) ) {
		return null;
	}
	return (
		<span className="flex flex-wrap gap-2">
			{ item.status !== 'draft' && (
				<Button
					isPending={ accept.isPending }
					onPress={ () =>
						accept.mutate(
							{ item_id: item.id },
							{ onError: showError }
						)
					}
				>
					{ __( 'Use it', 'pressylo' ) }
				</Button>
			) }
			<Button
				isPending={ skip.isPending }
				onPress={ () =>
					skip.mutate( { item_id: item.id }, { onError: showError } )
				}
			>
				{ __( 'Do not use', 'pressylo' ) }
			</Button>
			{ item.status === 'idea' && ai.canDo( 'whole_article' ) && (
				<Button icon={ Sparkles } onPress={ () => setWriting( true ) }>
					{ __( 'Write with AI', 'pressylo' ) }
				</Button>
			) }
			{ isWriting && (
				<WriteDialog
					topic={ item.title }
					source={ item.original_url }
					onClose={ () => setWriting( false ) }
				/>
			) }
		</span>
	);
}

export default function ItemsScreen() {
	const { data } = useAction(
		listSources,
		{},
		{ isEnabled: can( 'manage_imports' ) }
	);
	const names = Object.fromEntries(
		( data?.sources ?? [] ).map( ( { id, name } ) => [ id, name ] )
	);
	return (
		<ListPage
			screen="imported_items"
			title={ __( 'What came in', 'pressylo' ) }
			action={ listItems }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: Object.entries( getStates() )
						.filter( ( [ value ] ) => value !== 'working' )
						.map( ( [ value, [ label ] ] ) => ( {
							value,
							label,
						} ) ),
				},
				...( data
					? [
							{
								name: 'source_id',
								label: __( 'Source', 'pressylo' ),
								choices: data.sources.map( ( one ) => ( {
									value: String( one.id ),
									label: one.name,
								} ) ),
							},
						]
					: [] ),
			] }
			columns={ [
				{
					key: 'title',
					label: __( 'Article', 'pressylo' ),
					isTitle: true,
					render: ( item ) => (
						<span className="grid">
							{ item.article_id ? (
								<Link
									to={ `/articles/${ item.article_id }` }
									className="inline-flex min-h-11 items-center font-semibold wrap-anywhere hover:underline"
								>
									{ item.title ||
										__( 'Without a headline', 'pressylo' ) }
								</Link>
							) : (
								<span className="font-semibold wrap-anywhere">
									{ item.title ||
										__( 'Without a headline', 'pressylo' ) }
								</span>
							) }
							<span className="text-[13px] text-muted">
								{ [
									names[ item.source_id ],
									formatDateTime( item.created_at ),
								]
									.filter( Boolean )
									.join( ' · ' ) }
							</span>
							{ item.original_url && (
								<a
									href={ item.original_url }
									target="_blank"
									rel="noopener noreferrer"
									className="inline-flex min-h-11 items-center text-[13px] wrap-anywhere text-accent-text underline"
								>
									{ __( 'Original', 'pressylo' ) }
									<span className="sr-only">
										{ `: ${ item.title }` }
									</span>
								</a>
							) }
						</span>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status, wait_reason: reason } ) => (
						<span className="grid justify-items-start gap-1">
							<Badge tone={ getStates()[ status ][ 1 ] }>
								{ getStates()[ status ][ 0 ] }
							</Badge>
							{ reason && (
								<span className="text-[13px] wrap-anywhere text-muted">
									{ reason }
								</span>
							) }
						</span>
					),
				},
				{
					key: 'actions',
					label: __( 'Actions', 'pressylo' ),
					render: ( item ) => <ItemActions item={ item } />,
				},
			] }
			empty={ {
				icon: FileInput,
				title: __( 'Nothing came in', 'pressylo' ),
				text: __(
					'As soon as a source brings an article, you see it here.',
					'pressylo'
				),
			} }
		/>
	);
}
