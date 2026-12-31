/** Addresses of the Newsroom and of the area for readers. */
import {
	ActionError,
	type ActionOutput,
	defineAction,
	runAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Card,
	reloadPage,
	showError,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';

const updatePageAddress = defineAction(
	'articles.update_page_address',
	'POST'
);

export type PageAddress =
	ActionOutput< 'articles.get_address_settings' >[ 'pages' ][ number ];

const getLabel = ( key: string ) =>
	key === 'newsroom'
		? __( 'Address of the Newsroom', 'pressylo' )
		: __( 'Address of the area for readers', 'pressylo' );

export function PageAddressField( {
	page,
	value,
	onChange,
	error,
}: {
	page: PageAddress;
	value: string;
	onChange: ( value: string ) => void;
	error?: string | undefined;
} ) {
	return (
		<TextField
			label={ getLabel( page.key ) }
			help={
				page.conflict ||
				sprintf(
					/* translators: %s: address of a page. */
					__( 'Now it is %s', 'pressylo' ),
					page.url
				)
			}
			value={ value }
			onChange={ onChange }
			error={ error }
			maxLength={ 40 }
			isRequired
		/>
	);
}

/** Saves the addresses that were changed. True when the Newsroom has moved. */
export async function savePageAddresses(
	pages: PageAddress[],
	bases: Record< string, string >
) {
	let hasMoved = false;
	for ( const { key, base: before } of pages ) {
		const base = bases[ key ]?.trim() ?? before;
		if ( base !== before ) {
			await runAction( updatePageAddress, {
				page: key as 'newsroom' | 'account',
				base,
			} );
			hasMoved ||= key === 'newsroom';
		}
	}
	return hasMoved;
}

function OnePage( { page }: { page: PageAddress } ) {
	const [ base, setBase ] = useState( page.base );
	const update = useChange( updatePageAddress, {
		onFinished: () => {
			showMessage(
				__(
					'The address is changed. The old one leads to it.',
					'pressylo'
				)
			);
			if ( page.key === 'newsroom' ) {
				// The old address leads this window to the new one.
				window.setTimeout( reloadPage, 600 );
			}
		},
	} );
	return (
		<form
			onSubmit={ ( event ) => {
				event.preventDefault();
				update.mutate(
					{
						page: page.key as 'newsroom' | 'account',
						base: base.trim(),
					},
					{ onError: showError }
				);
			} }
		>
			<PageAddressField
				page={ page }
				value={ base }
				onChange={ setBase }
				error={
					update.error instanceof ActionError
						? update.error.fields.base
						: undefined
				}
			/>
			<ActionRow>
				<Button
					type="submit"
					isPending={ update.isPending }
					isDisabled={ base.trim() === page.base }
				>
					{ __( 'Change the address', 'pressylo' ) }
				</Button>
			</ActionRow>
		</form>
	);
}

export function PageAddresses( { pages }: { pages: PageAddress[] } ) {
	return (
		<Card title={ __( 'Addresses of our own pages', 'pressylo' ) }>
			<div className="grid gap-6 sm:grid-cols-2">
				{ pages.map( ( page ) => (
					<OnePage
						key={ `${ page.key }:${ page.base }` }
						page={ page }
					/>
				) ) }
			</div>
		</Card>
	);
}
