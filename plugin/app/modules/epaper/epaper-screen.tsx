/**
 * All editions of the e-paper.
 */
import { DateField, ListPage, MediaField, useListState } from '@pressylo/app';
import { ActionError, getToday, useChange } from '@pressylo/data';
import { ActionRow, Button, Dialog, Notice, TextField } from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { BookOpen, Plus } from 'lucide-react';
import { useState } from 'react';
import { EditionState } from './edition-state';
import { createEdition, listEditions } from './epaper-actions';

function NewEdition( { onClose }: { onClose: () => void } ) {
	const [ day, setDay ] = useState( getToday() );
	const [ name, setName ] = useState( '' );
	const [ file, setFile ] = useState( { id: 0, name: '' } );
	const navigate = useNavigate();
	const create = useChange( createEdition, {
		onFinished: ( { id } ) => void navigate( { to: `/epaper/${ id }` } ),
	} );
	const fields =
		create.error instanceof ActionError ? create.error.fields : {};
	return (
		<Dialog
			title={ __( 'New edition', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					create.mutate( {
						edition_on: day,
						edition_name: name,
						file_id: file.id,
					} );
				} }
			>
				{ create.error && ! Object.keys( fields ).length && (
					<Notice tone="danger">{ create.error.message }</Notice>
				) }
				<DateField
					label={ __( 'Day', 'pressylo' ) }
					value={ day }
					error={ fields.edition_on }
					isRequired
					onChange={ setDay }
				/>
				<TextField
					label={ __( 'Name', 'pressylo' ) }
					help={ __(
						'Only when a day has several editions, for example “City”.',
						'pressylo'
					) }
					value={ name }
					maxLength={ 80 }
					error={ fields.edition_name }
					onChange={ setName }
				/>
				<MediaField
					label={ __( 'PDF of the newspaper', 'pressylo' ) }
					type="document"
					url=""
					name={ file.name }
					error={ fields.file_id }
					onChange={ ( item ) =>
						setFile( {
							id: item?.id ?? 0,
							name: item?.title ?? '',
						} )
					}
				/>
				<p className="text-muted">
					{ __(
						'Without a PDF you add the pages as pictures in the next step.',
						'pressylo'
					) }
				</p>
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

export default function EpaperScreen() {
	const { state, change } = useListState();
	const add = (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New edition', 'pressylo' ) }
		</Button>
	);
	return (
		<ListPage
			screen="epaper"
			title={ __( 'E-paper', 'pressylo' ) }
			description={ __(
				'The printed newspaper, page by page for readers.',
				'pressylo'
			) }
			action={ listEditions }
			actions={ add }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: [
						{ value: 'draft', label: __( 'Draft', 'pressylo' ) },
						{
							value: 'published',
							label: __( 'On the website', 'pressylo' ),
						},
					],
				},
			] }
			columns={ [
				{
					key: 'title',
					label: __( 'Edition', 'pressylo' ),
					isTitle: true,
					render: ( { id, title, cover_url: cover } ) => (
						<Link
							to={ `/epaper/${ id }` }
							className="inline-flex min-h-11 items-center gap-3 font-semibold break-words hover:underline"
						>
							{ cover && (
								<img
									src={ cover }
									alt=""
									loading="lazy"
									className="h-14 w-10 rounded-sm bg-sunken object-cover object-top"
								/>
							) }
							{ title }
						</Link>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => (
						<EditionState status={ status } />
					),
				},
				{
					key: 'page_count',
					label: __( 'Pages', 'pressylo' ),
					isNumber: true,
					render: ( { page_count: count } ) => count,
				},
			] }
			empty={ {
				icon: BookOpen,
				title: __( 'No edition yet', 'pressylo' ),
				text: __(
					'Upload the PDF of the printed newspaper. Its pages are made for you.',
					'pressylo'
				),
				action: add,
			} }
		>
			{ state.new && (
				<NewEdition onClose={ () => change( { new: '' } ) } />
			) }
		</ListPage>
	);
}
