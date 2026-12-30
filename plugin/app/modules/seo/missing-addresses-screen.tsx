/**
 * Addresses that readers asked for in vain.
 */
import { ListPage } from '@pressylo/app';
import { formatDate, formatNumber } from '@pressylo/data';
import { Button } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { SearchX } from 'lucide-react';
import { useState } from 'react';
import { RedirectDialog } from './redirect-dialog';
import { listMissingAddresses } from './seo-actions';

export default function MissingAddressesScreen() {
	const [ path, setPath ] = useState( '' );
	return (
		<ListPage
			screen="missing-addresses"
			title={ __( 'Addresses not found', 'pressylo' ) }
			description={ __(
				'The most wanted first. Lead them to a page that helps.',
				'pressylo'
			) }
			action={ listMissingAddresses }
			searchLabel={ __( 'Search addresses', 'pressylo' ) }
			columns={ [
				{
					key: 'path',
					label: __( 'Address', 'pressylo' ),
					isTitle: true,
					render: ( row ) => (
						<span className="break-all">{ row.path }</span>
					),
				},
				{
					key: 'hit_count',
					label: __( 'Asked for', 'pressylo' ),
					isNumber: true,
					sort: 'hit_count',
					render: ( { hit_count: count } ) => formatNumber( count ),
				},
				{
					key: 'last_hit_at',
					label: __( 'Last time', 'pressylo' ),
					render: ( { last_hit_at: moment } ) =>
						moment ? formatDate( moment ) : '–',
				},
				{
					key: 'actions',
					label: __( 'Actions', 'pressylo' ),
					isNumber: true,
					render: ( row ) => (
						<Button onPress={ () => setPath( row.path ) }>
							{ __( 'Lead on…', 'pressylo' ) }
						</Button>
					),
				},
			] }
			empty={ {
				icon: SearchX,
				title: __( 'Everything was found', 'pressylo' ),
				text: __(
					'Addresses that readers look for in vain appear here.',
					'pressylo'
				),
			} }
		>
			{ path && (
				<RedirectDialog path={ path } onClose={ () => setPath( '' ) } />
			) }
		</ListPage>
	);
}
