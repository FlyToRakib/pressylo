/**
 * Old addresses and where they lead.
 */
import { ListPage } from '@pressylo/app';
import {
	can,
	formatNumber,
	queryClient,
	runAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	getButtonClasses,
	IconButton,
	showError,
	showMessage,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Plus, Signpost, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { RedirectDialog } from './redirect-dialog';
import {
	createRedirect,
	deleteRedirect,
	listRedirects,
	type Redirect,
} from './seo-actions';

const describeTarget = ( { target, status_code: code }: Redirect ) =>
	code === 410 ? (
		<Badge>{ __( 'The page is gone', 'pressylo' ) }</Badge>
	) : (
		target
	);

const addAgain = ( row: Redirect ) =>
	runAction( createRedirect, {
		path: row.path,
		target: row.target,
		status_code: String( row.status_code ) as '301' | '302' | '410',
	} );

export default function RedirectsScreen() {
	const [ isAdding, setIsAdding ] = useState( false );
	const remove = useChange( deleteRedirect );
	const removeRow = ( row: Redirect ) =>
		remove.mutate(
			{ redirect_id: row.id },
			{
				onError: showError,
				onSuccess: () =>
					showMessage( __( 'The entry was removed.', 'pressylo' ), {
						undo: () =>
							void addAgain( row ).then(
								() =>
									queryClient.invalidateQueries( {
										queryKey: [ 'seo' ],
									} ),
								showError
							),
					} ),
			}
		);
	const add = (
		<Button kind="main" icon={ Plus } onPress={ () => setIsAdding( true ) }>
			{ __( 'New entry', 'pressylo' ) }
		</Button>
	);
	return (
		<ListPage
			screen="redirects"
			title={ __( 'Old addresses', 'pressylo' ) }
			description={ __(
				'When an article or section moves, its old address leads to the new one by itself. Here you add others.',
				'pressylo'
			) }
			action={ listRedirects }
			searchLabel={ __( 'Search addresses', 'pressylo' ) }
			actions={
				<>
					<Link
						to={ '/redirects/missing' as never }
						className={ getButtonClasses() }
					>
						{ __( 'Not found', 'pressylo' ) }
					</Link>
					{ add }
				</>
			}
			bulk={
				can( 'manage_redirects' )
					? {
							getName: ( { path } ) => path,
							refreshes: [ 'seo' ],
							steps: [
								{
									key: 'remove',
									label: __( 'Remove', 'pressylo' ),
									icon: Trash2,
									isDanger: true,
									run: ( { id } ) =>
										runAction( deleteRedirect, {
											redirect_id: id,
										} ),
									undo: addAgain,
								},
							],
						}
					: undefined
			}
			columns={ [
				{
					key: 'path',
					label: __( 'Old address', 'pressylo' ),
					isTitle: true,
					render: ( { path } ) => (
						<span className="break-all">{ path }</span>
					),
				},
				{
					key: 'target',
					label: __( 'Leads to', 'pressylo' ),
					render: ( row ) => (
						<span className="break-all">
							{ describeTarget( row ) }
						</span>
					),
				},
				{
					key: 'hit_count',
					label: __( 'Used', 'pressylo' ),
					isNumber: true,
					sort: 'hit_count',
					render: ( { hit_count: count } ) => formatNumber( count ),
				},
				{
					key: 'actions',
					label: __( 'Actions', 'pressylo' ),
					isNumber: true,
					render: ( row ) =>
						can( 'manage_redirects' ) && (
							<IconButton
								icon={ Trash2 }
								label={ sprintf(
									/* translators: %s: an address. */
									__( 'Remove: %s', 'pressylo' ),
									row.path
								) }
								onPress={ () => removeRow( row ) }
							/>
						),
				},
			] }
			empty={ {
				icon: Signpost,
				title: __( 'No old addresses yet', 'pressylo' ),
				text: __(
					'Add one when a page of your former website should lead to a new one.',
					'pressylo'
				),
				action: add,
			} }
		>
			{ isAdding && (
				<RedirectDialog
					path=""
					onClose={ () => setIsAdding( false ) }
				/>
			) }
		</ListPage>
	);
}
