/**
 * The same words for many files. Only what is filled in is changed.
 */
import { Form } from '@pressylo/app';
import { Dialog, showMessage } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { getLicences, type MediaFile, updateMedia } from './media-actions';

/** Most files in one request. */
const MOST = 100;

export function SeveralMedia( {
	files,
	onDone,
}: {
	files: MediaFile[];
	onDone: () => void;
} ) {
	return (
		<Dialog
			title={ __( 'Change several files', 'pressylo' ) }
			isOpen
			onClose={ onDone }
		>
			<p className="text-muted">
				{ __(
					'Only what you fill in is changed. Everything else stays as it is.',
					'pressylo'
				) }
			</p>
			<Form
				action={ updateMedia }
				fixedInput={ {
					attachment_ids: files
						.slice( 0, MOST )
						.map( ( { id } ) => id ),
				} }
				fields={ [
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
								label: __( 'Stays as it is', 'pressylo' ),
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
						name: 'caption',
						label: __( 'Caption', 'pressylo' ),
						kind: 'long_text',
						maxLength: 2000,
					},
					{
						name: 'collections',
						label: __( 'Collections', 'pressylo' ),
						kind: 'text',
						help: __(
							'Put a comma between them. They replace the ones that the files have now.',
							'pressylo'
						),
						maxLength: 1000,
					},
				] }
				prepare={ ( { collections, ...values } ) => ( {
					...Object.fromEntries(
						Object.entries( values ).filter(
							( [ , value ] ) => value !== ''
						)
					),
					...( collections && {
						collections: String( collections )
							.split( ',' )
							.map( ( name ) => name.trim() )
							.filter( Boolean ),
					} ),
				} ) }
				submitLabel={ __( 'Save', 'pressylo' ) }
				onCancel={ onDone }
				onFinished={ () => {
					showMessage( __( 'Saved.', 'pressylo' ) );
					onDone();
				} }
			/>
		</Dialog>
	);
}
