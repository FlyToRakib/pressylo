/**
 * Writes one entry. Made for one hand on a phone.
 */
import { MediaField } from '@pressylo/app';
import { Button, Checkbox, Notice, TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';

const EMPTY = {
	headline: '',
	body: '',
	image_id: 0,
	image_url: '',
	video_url: '',
	is_key_moment: false,
};

type Values = typeof EMPTY;

export function UpdateForm( {
	first = EMPTY,
	label,
	isPending,
	error,
	onSend,
}: {
	first?: Values;
	/** What the button says. */
	label: string;
	isPending: boolean;
	error: Error | null;
	onSend: ( values: Omit< Values, 'image_url' >, onSent: () => void ) => void;
} ) {
	const [ values, setValues ] = useState< Values >( {
		headline: first.headline,
		body: first.body,
		image_id: first.image_id,
		image_url: first.image_url,
		video_url: first.video_url,
		is_key_moment: first.is_key_moment,
	} );
	const change = ( changes: Partial< Values > ) =>
		setValues( { ...values, ...changes } );
	const { image_url: imageUrl, ...sent } = values;
	const isEmpty =
		! values.headline.trim() &&
		! values.body.trim() &&
		! values.image_id &&
		! values.video_url.trim();
	return (
		<form
			className="grid gap-4"
			onSubmit={ ( event ) => {
				event.preventDefault();
				if ( ! isEmpty ) {
					onSend( sent, () => setValues( EMPTY ) );
				}
			} }
		>
			{ error && <Notice tone="danger">{ error.message }</Notice> }
			<TextField
				label={ __( 'Heading, if it needs one', 'pressylo' ) }
				value={ values.headline }
				maxLength={ 200 }
				onChange={ ( headline ) => change( { headline } ) }
			/>
			<TextField
				label={ __( 'What is happening?', 'pressylo' ) }
				value={ values.body }
				rows={ 4 }
				maxLength={ 20_000 }
				onChange={ ( body ) => change( { body } ) }
			/>
			<MediaField
				label={ __( 'Picture', 'pressylo' ) }
				url={ imageUrl }
				onChange={ ( item ) =>
					change( {
						image_id: item?.id ?? 0,
						image_url: item?.preview_url ?? '',
					} )
				}
			/>
			<TextField
				label={ __( 'Address of a video or post', 'pressylo' ) }
				type="url"
				help={ __( 'E.g. a video on YouTube.', 'pressylo' ) }
				value={ values.video_url }
				maxLength={ 500 }
				onChange={ ( url ) => change( { video_url: url } ) }
			/>
			<div className="flex flex-wrap items-center justify-between gap-3">
				<Checkbox
					isSelected={ values.is_key_moment }
					onChange={ ( isKey ) => change( { is_key_moment: isKey } ) }
				>
					{ __( 'Key moment', 'pressylo' ) }
				</Checkbox>
				<Button
					type="submit"
					kind="main"
					isDisabled={ isEmpty }
					isPending={ isPending }
				>
					{ label }
				</Button>
			</div>
		</form>
	);
}
