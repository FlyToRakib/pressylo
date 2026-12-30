/**
 * Cuts a part out of a picture. The original stays.
 */
import { useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	joinClasses,
	Notice,
	RadioField,
	showMessage,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useId, useState } from 'react';
import { cropMedia, type MediaFile } from './media-actions';

const SHAPES = { '16:9': 16 / 9, '3:2': 3 / 2, '1:1': 1, '4:5': 4 / 5 };
type Shape = keyof typeof SHAPES;

/** The largest part of this shape, and how far it can be moved. */
function measure( { width, height }: MediaFile, shape: number, zoom: number ) {
	const fullWidth = Math.min( width, height * shape );
	const partWidth = Math.max( Math.round( fullWidth / zoom ), 1 );
	const partHeight = Math.max(
		Math.min( Math.round( partWidth / shape ), height ),
		1
	);
	return {
		width: partWidth,
		height: partHeight,
		freeX: width - partWidth,
		freeY: height - partHeight,
	};
}

function Slider( {
	label,
	value,
	min = 0,
	max = 100,
	isDisabled = false,
	onChange,
}: {
	label: string;
	value: number;
	min?: number;
	max?: number;
	isDisabled?: boolean;
	onChange: ( value: number ) => void;
} ) {
	const id = useId();
	return (
		<div className="grid gap-1">
			<label htmlFor={ id } className="font-semibold">
				{ label }
			</label>
			<input
				id={ id }
				type="range"
				min={ min }
				max={ max }
				value={ value }
				disabled={ isDisabled }
				onChange={ ( event ) =>
					onChange( Number( event.target.value ) )
				}
				className="h-11 w-full accent-(--pressylo-accent) disabled:opacity-40 md:h-8"
			/>
		</div>
	);
}

export function CropDialog( {
	file,
	onClose,
}: {
	file: MediaFile;
	onClose: () => void;
} ) {
	const [ shape, setShape ] = useState< Shape >( '16:9' );
	const [ zoom, setZoom ] = useState( 100 );
	const [ x, setX ] = useState( file.focal_x );
	const [ y, setY ] = useState( file.focal_y );
	const crop = useChange( cropMedia, {
		onFinished: () => {
			showMessage(
				__( 'The new picture is in the library.', 'pressylo' )
			);
			onClose();
		},
	} );
	const part = measure( file, SHAPES[ shape ], zoom / 100 );
	const left = Math.round( ( part.freeX * x ) / 100 );
	const top = Math.round( ( part.freeY * y ) / 100 );
	const percent = ( value: number, whole: number ) =>
		`${ ( value / whole ) * 100 }%`;
	return (
		<Dialog
			title={ __( 'Cut a part out', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			{ crop.error && (
				<Notice tone="danger">{ crop.error.message }</Notice>
			) }
			<div className="relative mx-auto max-h-[45dvh] w-fit overflow-hidden rounded-md bg-sunken">
				<img
					src={ file.url }
					alt=""
					className="max-h-[45dvh] w-auto max-w-full"
				/>
				<div
					className={ joinClasses(
						'absolute border-2 border-white shadow-[0_0_0_100vmax_rgb(0_0_0/0.55)]'
					) }
					style={ {
						insetBlockStart: percent( top, file.height ),
						left: percent( left, file.width ),
						width: percent( part.width, file.width ),
						height: percent( part.height, file.height ),
					} }
				/>
			</div>
			<RadioField
				label={ __( 'Shape', 'pressylo' ) }
				value={ shape }
				onChange={ ( value ) => setShape( value as Shape ) }
				choices={ Object.keys( SHAPES ).map( ( value ) => ( {
					value,
					label: value,
				} ) ) }
			/>
			<div className="grid gap-4 sm:grid-cols-3">
				<Slider
					label={ __( 'Closer', 'pressylo' ) }
					min={ 100 }
					max={ 400 }
					value={ zoom }
					onChange={ setZoom }
				/>
				<Slider
					label={ __( 'Left and right', 'pressylo' ) }
					value={ x }
					isDisabled={ ! part.freeX }
					onChange={ setX }
				/>
				<Slider
					label={ __( 'Up and down', 'pressylo' ) }
					value={ y }
					isDisabled={ ! part.freeY }
					onChange={ setY }
				/>
			</div>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ crop.isPending }
					onPress={ () =>
						crop.mutate( {
							attachment_id: file.id,
							x: left,
							y: top,
							width: part.width,
							height: part.height,
						} )
					}
				>
					{ __( 'Save as a new picture', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
