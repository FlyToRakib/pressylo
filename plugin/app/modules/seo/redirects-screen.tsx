/**
 * Old addresses and where they lead.
 */
import { ListPage, Question } from '@pressylo/app';
import { can, formatNumber, useChange } from '@pressylo/data';
import { Badge, Button, getButtonClasses, IconButton } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Plus, Signpost, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { RedirectDialog } from './redirect-dialog';
import { deleteRedirect, listRedirects, type Redirect } from './seo-actions';

const describeTarget = ( { target, status_code: code }: Redirect ) =>
	code === 410 ? (
		<Badge>{ __( 'The page is gone', 'pressylo' ) }</Badge>
	) : (
		target
	);

export default function RedirectsScreen() {
	const [ isAdding, setIsAdding ] = useState( false );
	const [ chosen, setChosen ] = useState< Redirect | null >( null );
	const remove = useChange( deleteRedirect, {
		onFinished: () => setChosen( null ),
	} );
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
								onPress={ () => setChosen( row ) }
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
			{ chosen && (
				<Question
					title={ __( 'Remove this entry?', 'pressylo' ) }
					confirmLabel={ __( 'Remove', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onConfirm={ () =>
						remove.mutate( { redirect_id: chosen.id } )
					}
					onClose={ () => setChosen( null ) }
				>
					{ __(
						'Readers who still use the old address will not find the page.',
						'pressylo'
					) }
				</Question>
			) }
		</ListPage>
	);
}
