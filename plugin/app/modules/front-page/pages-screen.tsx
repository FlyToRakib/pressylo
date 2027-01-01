/**
 * Pages such as "About us".
 */
import { ListPage, useListState } from '@pressylo/app';
import { ActionError, formatDateTime, useChange } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Dialog,
	Notice,
	showError,
	showMessage,
	TextField,
	type Tone,
} from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { FileText, Plus } from 'lucide-react';
import { useState } from 'react';
import { createPage, listPages, restorePage } from './page-actions';

const getStates = (): Record< string, [ label: string, tone: Tone ] > => ( {
	publish: [ __( 'On the website', 'pressylo' ), 'success' ],
	draft: [ __( 'Draft', 'pressylo' ), 'neutral' ],
	private: [ __( 'Private', 'pressylo' ), 'warning' ],
	future: [ __( 'Scheduled', 'pressylo' ), 'info' ],
	pending: [ __( 'Waits', 'pressylo' ), 'info' ],
	trash: [ __( 'In the trash', 'pressylo' ), 'neutral' ],
} );

const getRoles = (): Record< string, string > => ( {
	front: __( 'Front page of WordPress', 'pressylo' ),
	posts: __( 'List of articles', 'pressylo' ),
	privacy: __( 'Privacy policy', 'pressylo' ),
} );

function NewPage( { onClose }: { onClose: () => void } ) {
	const [ title, setTitle ] = useState( '' );
	const navigate = useNavigate();
	const create = useChange( createPage, {
		onFinished: ( { id } ) => void navigate( { to: `/pages/${ id }` } ),
	} );
	const fields =
		create.error instanceof ActionError ? create.error.fields : {};
	return (
		<Dialog
			title={ __( 'New page', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					create.mutate( { title } );
				} }
			>
				{ create.error && ! fields.title && (
					<Notice tone="danger">{ create.error.message }</Notice>
				) }
				<TextField
					label={ __( 'Title', 'pressylo' ) }
					value={ title }
					maxLength={ 300 }
					error={ fields.title }
					isRequired
					autoFocus
					onChange={ setTitle }
				/>
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						type="submit"
						kind="main"
						isPending={ create.isPending }
					>
						{ __( 'Create', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Dialog>
	);
}

export default function PagesScreen() {
	const { state, change } = useListState();
	const restore = useChange( restorePage, {
		onFinished: () =>
			showMessage( __( 'The page is a draft again.', 'pressylo' ) ),
	} );
	const add = (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New page', 'pressylo' ) }
		</Button>
	);
	return (
		<ListPage
			screen="pages"
			title={ __( 'Pages', 'pressylo' ) }
			description={ __(
				'What stays for a long time: about us, contact, advertising, privacy.',
				'pressylo'
			) }
			action={ listPages }
			actions={ add }
			searchLabel={ __( 'Search pages', 'pressylo' ) }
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
					key: 'title',
					label: __( 'Title', 'pressylo' ),
					isTitle: true,
					render: ( { id, title, role, status } ) => (
						<>
							{ status === 'trash' ? (
								<span className="inline-flex min-h-11 flex-wrap items-center gap-3 font-semibold break-words">
									{ title ||
										__( 'Without a title', 'pressylo' ) }
									<Button
										isPending={
											restore.isPending &&
											restore.variables.page_id === id
										}
										onPress={ () =>
											restore.mutate(
												{ page_id: id },
												{ onError: showError }
											)
										}
									>
										{ __( 'Restore', 'pressylo' ) }
									</Button>
								</span>
							) : (
								<Link
									to={ `/pages/${ id }` }
									className="inline-flex min-h-11 items-center font-semibold break-words hover:underline"
								>
									{ title ||
										__( 'Without a title', 'pressylo' ) }
								</Link>
							) }
							{ getRoles()[ role ] && (
								<div className="text-muted">
									{ getRoles()[ role ] }
								</div>
							) }
						</>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => {
						const [ label, tone ] = getStates()[ status ] ?? [
							status,
							'neutral' as const,
						];
						return <Badge tone={ tone }>{ label }</Badge>;
					},
				},
				{
					key: 'updated_at',
					label: __( 'Changed', 'pressylo' ),
					render: ( { updated_at: moment } ) =>
						formatDateTime( moment ),
				},
			] }
			empty={ {
				icon: FileText,
				title: __( 'No pages', 'pressylo' ),
				text: __(
					'Readers trust a newspaper more when they can see who makes it.',
					'pressylo'
				),
				action: add,
			} }
		>
			{ state.new && <NewPage onClose={ () => change( { new: '' } ) } /> }
		</ListPage>
	);
}
