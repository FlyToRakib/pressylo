/**
 * One edition of the e-paper: day, PDF and pages.
 */
import {
	DateField,
	Loaded,
	MediaDialog,
	MediaField,
	Question,
	FormOfVersion,
	useLeaveWarning,
	useOpened,
	WebsiteLink,
	RecordHistory,
} from '@pressylo/app';
import { ActionError, useAction, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	EmptyState,
	IconButton,
	Notice,
	PageHeader,
	showError,
	TextField,
	UnsavedChanges,
} from '@pressylo/ui';
import { useNavigate, useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowLeft, ArrowRight, BookOpen, ImagePlus, X } from 'lucide-react';
import { useState } from 'react';
import { EditionState } from './edition-state';
import {
	deleteEdition,
	type Edition,
	getEdition,
	publishEdition,
	unpublishEdition,
	updateEdition,
} from './epaper-actions';

const POLL_MILLISECONDS = 4000;

type Pages = Edition[ 'pages' ];

function PagesCard( {
	pages,
	error,
	onChange,
}: {
	pages: Pages;
	error: string | undefined;
	onChange: ( pages: Pages ) => void;
} ) {
	const [ isChoosing, setChoosing ] = useState( false );
	const move = ( from: number, step: number ) => {
		const moved = [ ...pages ];
		moved.splice( from + step, 0, ...moved.splice( from, 1 ) );
		onChange( moved );
	};
	return (
		<Card
			title={ __( 'Pages', 'pressylo' ) }
			action={
				<Button
					icon={ ImagePlus }
					onPress={ () => setChoosing( true ) }
				>
					{ __( 'Add pages', 'pressylo' ) }
				</Button>
			}
		>
			{ error && <Notice tone="danger">{ error }</Notice> }
			{ ! pages.length && (
				<EmptyState
					icon={ BookOpen }
					title={ __( 'No pages yet', 'pressylo' ) }
				>
					{ __(
						'Choose a PDF above, or add each page as a picture.',
						'pressylo'
					) }
				</EmptyState>
			) }
			<ol className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
				{ pages.map( ( page, index ) => {
					const number = index + 1;
					return (
						<li
							key={ `${ page.page_id }-${ page.image_id }-${ page.preview_url }` }
							className="grid content-start gap-2"
						>
							<img
								src={ page.preview_url }
								alt=""
								loading="lazy"
								className="aspect-[3/4] w-full rounded-md border border-line bg-sunken object-cover object-top"
							/>
							<TextField
								label={ sprintf(
									/* translators: %d: number of a page. */
									__( 'Page %d', 'pressylo' ),
									number
								) }
								value={ page.title }
								maxLength={ 120 }
								placeholder={ __(
									'For example: Sport',
									'pressylo'
								) }
								onChange={ ( title ) =>
									onChange(
										pages.map( ( one, other ) =>
											other === index
												? { ...one, title }
												: one
										)
									)
								}
							/>
							<div className="flex">
								<IconButton
									icon={ ArrowLeft }
									label={ sprintf(
										/* translators: %d: number of a page. */
										__(
											'Move page %d forward',
											'pressylo'
										),
										number
									) }
									isDisabled={ index === 0 }
									onPress={ () => move( index, -1 ) }
								/>
								<IconButton
									icon={ ArrowRight }
									label={ sprintf(
										/* translators: %d: number of a page. */
										__( 'Move page %d back', 'pressylo' ),
										number
									) }
									isDisabled={ number === pages.length }
									onPress={ () => move( index, 1 ) }
								/>
								<IconButton
									icon={ X }
									label={ sprintf(
										/* translators: %d: number of a page. */
										__( 'Take away page %d', 'pressylo' ),
										number
									) }
									onPress={ () =>
										onChange(
											pages.filter(
												( _, other ) => other !== index
											)
										)
									}
								/>
							</div>
						</li>
					);
				} ) }
			</ol>
			{ isChoosing && (
				<MediaDialog
					title={ __( 'Pages of the newspaper', 'pressylo' ) }
					type="image"
					isMultiple
					onClose={ () => setChoosing( false ) }
					onChoose={ ( items ) => {
						setChoosing( false );
						onChange( [
							...pages,
							...items.map( ( { id, preview_url: url } ) => ( {
								page_id: 0,
								image_id: id,
								title: '',
								preview_url: url,
							} ) ),
						] );
					} }
				/>
			) }
		</Card>
	);
}

function EditionForm( { edition }: { edition: Edition } ) {
	const first = useOpened( edition );
	const [ values, setValues ] = useState( first );
	const [ isDeleting, setDeleting ] = useState( false );
	const navigate = useNavigate();
	const change = ( changes: Partial< Edition > ) =>
		setValues( { ...values, ...changes } );
	const save = useChange( updateEdition );
	const publish = useChange( publishEdition );
	const unpublish = useChange( unpublishEdition );
	const remove = useChange( deleteEdition, {
		onFinished: () =>
			void navigate( { to: '/epaper', ignoreBlocker: true } ),
	} );
	const isChanged = JSON.stringify( values ) !== JSON.stringify( first );
	useLeaveWarning( isChanged && ! save.isSuccess );
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const target = { edition_id: first.id, version: first.version };
	const isPublic = first.status === 'published';
	const toggle = isPublic ? unpublish : publish;
	const isWaiting = first.pdf_state === 'waiting';
	const hasNewFile = values.file_id !== first.file_id;
	return (
		<div className="grid gap-4">
			<div className="flex flex-wrap items-center gap-2">
				<EditionState status={ first.status } />
				<span className="ms-auto flex flex-wrap gap-2">
					{ isPublic && <WebsiteLink url={ first.url } /> }
					<Button onPress={ () => setDeleting( true ) }>
						{ __( 'Delete', 'pressylo' ) }
					</Button>
					<Button
						kind={ isPublic ? 'normal' : 'main' }
						isDisabled={ isChanged || isWaiting }
						isPending={ toggle.isPending }
						onPress={ () =>
							toggle.mutate( target, { onError: showError } )
						}
					>
						{ isPublic
							? __( 'Take off the website', 'pressylo' )
							: __( 'Publish', 'pressylo' ) }
					</Button>
				</span>
			</div>
			{ save.error && (
				<Notice tone="danger">{ save.error.message }</Notice>
			) }
			{ isWaiting && (
				<Notice>
					{ __(
						'The pages are being made from the PDF. You can leave this page.',
						'pressylo'
					) }
				</Notice>
			) }
			{ first.problem && (
				<Notice tone="warning">{ first.problem }</Notice>
			) }
			<Card title={ __( 'Edition', 'pressylo' ) }>
				<div className="grid gap-4 sm:grid-cols-2">
					<DateField
						label={ __( 'Day', 'pressylo' ) }
						value={ values.edition_on }
						error={ errors.edition_on }
						isRequired
						onChange={ ( day ) => change( { edition_on: day } ) }
					/>
					<TextField
						label={ __( 'Name', 'pressylo' ) }
						value={ values.edition_name }
						maxLength={ 80 }
						error={ errors.edition_name }
						onChange={ ( name ) =>
							change( { edition_name: name } )
						}
					/>
					<MediaField
						label={ __( 'PDF of the newspaper', 'pressylo' ) }
						type="document"
						url=""
						name={ values.file_name }
						error={ errors.file_id }
						onChange={ ( item ) =>
							change( {
								file_id: item?.id ?? 0,
								file_name: item?.title ?? '',
							} )
						}
					/>
				</div>
				{ hasNewFile && values.file_id > 0 && (
					<p className="mt-3 text-muted">
						{ __(
							'After saving, the pages are made anew from this PDF.',
							'pressylo'
						) }
					</p>
				) }
			</Card>
			{ ! isWaiting && ! ( hasNewFile && values.file_id > 0 ) && (
				<PagesCard
					pages={ values.pages }
					error={
						Object.entries( errors ).find( ( [ name ] ) =>
							name.startsWith( 'pages' )
						)?.[ 1 ]
					}
					onChange={ ( pages ) => change( { pages } ) }
				/>
			) }
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ save.isPending }
				onReset={ () => setValues( first ) }
				onSave={ () =>
					save.mutate( {
						...target,
						edition_on: values.edition_on,
						edition_name: values.edition_name,
						file_id: values.file_id,
						...( ! isWaiting && {
							pages: values.pages.map(
								( {
									page_id: pageId,
									image_id: imageId,
									title,
								} ) => ( {
									page_id: pageId,
									image_id: imageId,
									title,
								} )
							),
						} ),
					} )
				}
			/>
			{ isDeleting && (
				<Question
					title={ __( 'Delete this edition?', 'pressylo' ) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ () => setDeleting( false ) }
					onConfirm={ () =>
						remove.mutate( { edition_id: first.id } )
					}
				>
					{ __(
						'Readers cannot open it any more. The PDF and pictures of the media library stay.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}

export default function EditionScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const [ isWaiting, setWaiting ] = useState( false );
	const edition = useAction(
		getEdition,
		{ edition_id: id },
		isWaiting ? { interval: POLL_MILLISECONDS } : {}
	);
	const isNowWaiting = edition.data?.pdf_state === 'waiting';
	if ( edition.data && isNowWaiting !== isWaiting ) {
		setWaiting( isNowWaiting );
	}
	return (
		<Loaded questions={ [ edition ] }>
			{ () => (
				<>
					<PageHeader
						title={ edition.data!.title }
						history={
							<RecordHistory
								type="epaper_edition"
								id={ edition.data!.id }
								permission="manage_epaper"
							/>
						}
					/>
					<FormOfVersion record={ edition.data! }>
						{ ( opened ) => <EditionForm edition={ opened } /> }
					</FormOfVersion>
				</>
			) }
		</Loaded>
	);
}
