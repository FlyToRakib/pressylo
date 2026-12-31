/**
 * One file: words, credit, licence, focal point and where it is used.
 */
import {
	type CustomFieldProps,
	Form,
	type MediaType,
	Question,
	UploadButton,
} from '@pressylo/app';
import {
	formatDate,
	formatNumber,
	useChange,
	useListAction,
} from '@pressylo/data';
import {
	Button,
	Dialog,
	Facts,
	getButtonClasses,
	showError,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Crop, Download, Trash2 } from 'lucide-react';
import { type MouseEvent, useState } from 'react';
import { DescribeImage, Transcribe } from '../ai/media-help';
import { CropDialog } from './crop-dialog';
import {
	deleteMedia,
	getLicences,
	getMediaUses,
	type MediaFile,
	replaceMedia,
	updateMedia,
} from './media-actions';

const getSize = ( bytes: number ) =>
	bytes >= 1_000_000
		? `${ formatNumber( bytes / 1_000_000, 1 ) } MB`
		: `${ formatNumber( Math.ceil( bytes / 1000 ) ) } kB`;

/** A click on the most important spot. The numbers can also be typed. */
function FocalPoint( {
	file,
	x,
	y,
	onChange,
}: {
	file: MediaFile;
	x: number;
	y: number;
	onChange: ( x: number, y: number ) => void;
} ) {
	const choose = ( event: MouseEvent< HTMLButtonElement > ) => {
		const box = event.currentTarget.getBoundingClientRect();
		if ( event.detail ) {
			onChange(
				Math.round(
					( ( event.clientX - box.left ) / box.width ) * 100
				),
				Math.round( ( ( event.clientY - box.top ) / box.height ) * 100 )
			);
		}
	};
	const move = ( key: string ) => {
		const [ right = 0, down = 0 ] =
			{
				ArrowLeft: [ -5, 0 ],
				ArrowRight: [ 5, 0 ],
				ArrowUp: [ 0, -5 ],
				ArrowDown: [ 0, 5 ],
			}[ key ] ?? [];
		const limit = ( value: number ) =>
			Math.min( Math.max( value, 0 ), 100 );
		if ( right || down ) {
			onChange( limit( x + right ), limit( y + down ) );
			return true;
		}
		return false;
	};
	return (
		<div className="grid gap-1.5">
			<button
				type="button"
				onClick={ choose }
				onKeyDown={ ( event ) =>
					move( event.key ) && event.preventDefault()
				}
				aria-label={ sprintf(
					/* translators: 1: percent from the left, 2: percent from the top. */
					__(
						'Focal point: %1$d%% from the left, %2$d%% from the top. Move it with the arrow keys.',
						'pressylo'
					),
					x,
					y
				) }
				className="relative mx-auto block w-fit cursor-crosshair overflow-hidden rounded-md bg-sunken"
			>
				<img
					src={ file.url }
					alt=""
					className="max-h-[40dvh] w-auto max-w-full"
				/>
				<span
					className="absolute size-7 -translate-1/2 rounded-full border-3 border-white bg-accent/50 shadow-md"
					style={ { left: `${ x }%`, top: `${ y }%` } }
				/>
			</button>
			<p className="text-[13px] text-muted">
				{ __(
					'Press on the most important spot. It stays visible when the picture is cut.',
					'pressylo'
				) }
			</p>
		</div>
	);
}

function Uses( { id }: { id: number } ) {
	const list = useListAction( getMediaUses, { attachment_id: id } );
	const items = list.data?.pages.flatMap( ( page ) => page.items ) ?? [];
	return (
		<section className="border-t border-line pt-3">
			<h3 className="font-semibold">{ __( 'Used in', 'pressylo' ) }</h3>
			{ list.isSuccess && ! items.length && (
				<p className="text-muted">
					{ __( 'No article uses it.', 'pressylo' ) }
				</p>
			) }
			<ul>
				{ items.map( ( article ) => (
					<li key={ article.id }>
						<Link
							to={ `/articles/${ article.id }` }
							className="flex min-h-11 items-center underline md:min-h-8"
						>
							{ article.title ||
								__( 'Without a headline', 'pressylo' ) }
						</Link>
					</li>
				) ) }
			</ul>
			{ list.hasNextPage && (
				<Button onPress={ () => void list.fetchNextPage() }>
					{ __( 'Show more', 'pressylo' ) }
				</Button>
			) }
		</section>
	);
}

export function MediaDetails( {
	file,
	onClose,
}: {
	file: MediaFile;
	onClose: () => void;
} ) {
	const [ step, setStep ] = useState< 'crop' | 'delete' | null >( null );
	const [ focal, setFocal ] = useState( [ file.focal_x, file.focal_y ] );
	const [ x = 50, y = 50 ] = focal;
	const remove = useChange( deleteMedia, { onFinished: onClose } );
	const replace = useChange( replaceMedia, {
		onFinished: () => {
			showMessage(
				__( 'All articles show the new file soon.', 'pressylo' )
			);
			onClose();
		},
	} );
	const isPicture = file.media_type === 'image' && file.width > 0;
	if ( step === 'crop' ) {
		return <CropDialog file={ file } onClose={ onClose } />;
	}
	if ( step === 'delete' ) {
		return (
			<Question
				title={ __( 'Delete this file forever?', 'pressylo' ) }
				confirmLabel={ __( 'Delete', 'pressylo' ) }
				isPending={ remove.isPending }
				error={ remove.error }
				onConfirm={ () =>
					remove.mutate( { attachment_ids: [ file.id ] } )
				}
				onClose={ () => setStep( null ) }
			>
				{ file.title || file.file_name }
			</Question>
		);
	}
	return (
		<Dialog
			title={ file.title || file.file_name }
			isOpen
			isWide
			onClose={ onClose }
		>
			{ isPicture && (
				<FocalPoint
					file={ file }
					x={ x }
					y={ y }
					onChange={ ( newX, newY ) => setFocal( [ newX, newY ] ) }
				/>
			) }
			{ file.media_type === 'video' && (
				<video
					src={ file.url }
					controls
					className="max-h-[40dvh] w-full rounded-md bg-black"
				/>
			) }
			{ file.media_type === 'audio' && (
				<audio src={ file.url } controls className="w-full" />
			) }
			<Form
				action={ updateMedia }
				fixedInput={ { attachment_ids: [ file.id ] } }
				values={ {
					title: file.title,
					alt_text: file.alt_text,
					caption: file.caption,
					credit: file.credit,
					source_name: file.source_name,
					licence: file.licence,
					licence_ends_on: file.licence_ends_on ?? '',
					collections: file.collections
						.map( ( { name } ) => name )
						.join( ', ' ),
				} }
				fields={ [
					...( isPicture
						? [
								{
									name: 'alt_text',
									label: __( 'What can be seen', 'pressylo' ),
									kind: 'custom' as const,
									render: ( {
										value,
										error,
										values,
										onChange,
										onOther,
									}: CustomFieldProps ) => (
										<div className="grid gap-2">
											<TextField
												label={ __(
													'What can be seen',
													'pressylo'
												) }
												help={ __(
													'For people who cannot see the picture.',
													'pressylo'
												) }
												maxLength={ 500 }
												value={ value }
												error={ error }
												onChange={ onChange }
											/>
											<DescribeImage
												attachmentId={ file.id }
												onText={ ( words ) => {
													onChange( words.alt_text );
													if ( ! values.caption ) {
														onOther(
															'caption',
															words.caption
														);
													}
												} }
											/>
										</div>
									),
								},
							]
						: [] ),
					{
						name: 'caption',
						label: __( 'Caption', 'pressylo' ),
						kind: 'long_text',
						maxLength: 2000,
					},
					{
						name: 'credit',
						label: __( 'Credit', 'pressylo' ),
						kind: 'text',
						maxLength: 200,
						isHalf: true,
					},
					{
						name: 'source_name',
						label: __( 'Source', 'pressylo' ),
						kind: 'text',
						maxLength: 200,
						isHalf: true,
					},
					{
						name: 'licence',
						label: __( 'Licence', 'pressylo' ),
						kind: 'choice',
						choices: [
							{
								value: '',
								label: __( 'Not known', 'pressylo' ),
							},
							...getLicences(),
						],
						isHalf: true,
					},
					{
						name: 'licence_ends_on',
						label: __( 'Last day of use', 'pressylo' ),
						kind: 'date',
						isHalf: true,
					},
					{
						name: 'title',
						label: __( 'Name in the library', 'pressylo' ),
						kind: 'text',
						maxLength: 200,
						isExtra: true,
					},
					{
						name: 'collections',
						label: __( 'Collections', 'pressylo' ),
						kind: 'text',
						help: __( 'Put a comma between them.', 'pressylo' ),
						maxLength: 1000,
						isExtra: true,
					},
				] }
				prepare={ ( values ) => ( {
					...values,
					licence_ends_on: values.licence_ends_on || null,
					collections: String( values.collections )
						.split( ',' )
						.map( ( name ) => name.trim() )
						.filter( Boolean ),
					...( isPicture && { focal_x: x, focal_y: y } ),
				} ) }
				submitLabel={ __( 'Save', 'pressylo' ) }
				onCancel={ onClose }
				onFinished={ () => {
					showMessage( __( 'Saved.', 'pressylo' ) );
					onClose();
				} }
			/>
			<div className="flex flex-wrap gap-2 border-t border-line pt-3">
				{ isPicture && (
					<Button icon={ Crop } onPress={ () => setStep( 'crop' ) }>
						{ __( 'Cut a part out', 'pressylo' ) }
					</Button>
				) }
				{ [ 'audio', 'video' ].includes( file.media_type ) && (
					<Transcribe attachmentId={ file.id } />
				) }
				<a
					href={ file.url }
					download={ file.file_name }
					className={ getButtonClasses() }
				>
					<Download size={ 16 } aria-hidden />
					{ __( 'Download', 'pressylo' ) }
				</a>
				<UploadButton
					type={ file.media_type as MediaType }
					label={ __( 'Replace the file', 'pressylo' ) }
					onUploaded={ ( [ added ] ) =>
						added &&
						replace.mutate(
							{
								attachment_id: file.id,
								replacement_id: added.id,
							},
							{ onError: showError }
						)
					}
				/>
				<Button
					kind="danger"
					icon={ Trash2 }
					onPress={ () => setStep( 'delete' ) }
				>
					{ __( 'Delete', 'pressylo' ) }
				</Button>
			</div>
			<Uses id={ file.id } />
			<Facts
				facts={ [
					[ __( 'File', 'pressylo' ), file.file_name ],
					[
						__( 'Size', 'pressylo' ),
						[
							file.width && `${ file.width } × ${ file.height }`,
							getSize( file.byte_size ),
						]
							.filter( Boolean )
							.join( ' · ' ),
					],
					[
						__( 'Added', 'pressylo' ),
						[
							file.uploaded_by_name,
							formatDate( file.uploaded_at ),
						]
							.filter( Boolean )
							.join( ' · ' ),
					],
				] }
			/>
		</Dialog>
	);
}
