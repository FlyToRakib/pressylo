import { Loaded } from '@pressylo/app';
import {
	type ActionInput,
	type ActionOutput,
	defineAction,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Card,
	Dialog,
	PageHeader,
	RadioField,
	showError,
	showMessage,
	UnsavedChanges,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { PageAddresses } from './page-addresses';

export const getAddresses = defineAction(
	'articles.get_address_settings',
	'GET'
);
export const updateAddresses = defineAction(
	'articles.update_address_settings',
	'POST'
);

type Addresses = ActionOutput< 'articles.get_address_settings' >;
type Style = ActionInput< 'articles.update_address_settings' >[ 'style' ];

export const getLabels = (): Record< string, string > => ( {
	section_number_words: __(
		'Section, number and words (recommended)',
		'pressylo'
	),
	section_number: __( 'Section and number', 'pressylo' ),
	own_script: __(
		'Section, number and words in your own script',
		'pressylo'
	),
	wordpress: __( 'As WordPress is set', 'pressylo' ),
} );

function AddressForm( { addresses }: { addresses: Addresses } ) {
	const [ style, setStyle ] = useState( addresses.style );
	const [ isAsking, setAsking ] = useState( false );
	const update = useChange( updateAddresses, {
		refreshes: [ 'taxonomy' ],
		onFinished: () => {
			setAsking( false );
			showMessage(
				__( 'All articles have their new addresses.', 'pressylo' )
			);
		},
	} );
	const labels = getLabels();
	const find = ( key: string ) =>
		addresses.styles.find( ( one ) => one.key === key )?.example ?? '';
	return (
		<>
			<Card>
				<RadioField
					label={ __( 'How an address looks', 'pressylo' ) }
					value={ style }
					onChange={ setStyle }
					choices={ Object.entries( labels ).map(
						( [ value, label ] ) => ( {
							value,
							label,
							help: value === 'wordpress' ? '' : find( value ),
						} )
					) }
				/>
				<p className="mt-4 text-muted">
					{ __(
						'The number finds the article. So an address stays right when a headline or a section changes.',
						'pressylo'
					) }
				</p>
			</Card>
			<UnsavedChanges
				isVisible={ style !== addresses.style }
				isPending={ update.isPending }
				onReset={ () => setStyle( addresses.style ) }
				onSave={ () => setAsking( true ) }
			/>
			<Dialog
				title={ __( 'Change all addresses?', 'pressylo' ) }
				isOpen={ isAsking }
				onClose={ () => setAsking( false ) }
			>
				<p>
					{ sprintf(
						/* translators: %s: number of articles. */
						_n(
							'%s article gets a new address. The old one leads to it.',
							'%s articles get a new address. The old ones lead to them.',
							addresses.article_count,
							'pressylo'
						),
						formatNumber( addresses.article_count )
					) }
				</p>
				<ActionRow>
					<Button onPress={ () => setAsking( false ) }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						kind="main"
						isPending={ update.isPending }
						onPress={ () =>
							update.mutate(
								{ style: style as Style },
								{ onError: showError }
							)
						}
					>
						{ __( 'Change the addresses', 'pressylo' ) }
					</Button>
				</ActionRow>
			</Dialog>
		</>
	);
}

export default function AddressesPage() {
	const addresses = useAction( getAddresses, {} );
	return (
		<>
			<PageHeader
				title={ __( 'Addresses', 'pressylo' ) }
				description={ __(
					'The form of the links to your articles.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ addresses ] }>
				{ () => (
					<div className="grid gap-6">
						<AddressForm
							key={ addresses.data!.style }
							addresses={ addresses.data! }
						/>
						<PageAddresses pages={ addresses.data!.pages } />
					</div>
				) }
			</Loaded>
		</>
	);
}
