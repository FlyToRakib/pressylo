/**
 * Every address of the API, made from the actions themselves, so it is never
 * out of date.
 */
import { Loaded } from '@pressylo/app';
import { useAction } from '@pressylo/data';
import { Badge, Card, EmptyState, PageHeader, SearchField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { SearchX } from 'lucide-react';
import { useState } from 'react';
import { listApiActions, listApiKeys } from './api-actions';

function Schema( { title, text }: { title: string; text: string } ) {
	return (
		<div className="grid min-w-0 gap-1">
			<strong>{ title }</strong>
			<pre
				// The keyboard must be able to scroll it.

				tabIndex={ 0 }
				className="max-h-80 overflow-auto rounded-md bg-sunken p-3 text-[13px]"
				dir="ltr"
			>
				{ JSON.stringify( JSON.parse( text ), null, 2 ) }
			</pre>
		</div>
	);
}

export default function DocumentationScreen() {
	const actions = useAction( listApiActions, {} );
	const keys = useAction( listApiKeys, {} );
	const [ words, setWords ] = useState( '' );
	const [ open, setOpen ] = useState( '' );
	const wanted = words.trim().toLowerCase();
	const found = ( actions.data?.items ?? [] ).filter( ( one ) =>
		[ one.name, one.label, one.description, one.module ]
			.join( ' ' )
			.toLowerCase()
			.includes( wanted )
	);
	return (
		<>
			<PageHeader
				title={ __( 'What programs can do', 'pressylo' ) }
				description={ __(
					'Each program sends its key in the header "Authorization: Bearer …".',
					'pressylo'
				) }
			/>
			<div className="mb-4 max-w-lg">
				<SearchField
					label={ __( 'Search', 'pressylo' ) }
					value={ words }
					onChange={ setWords }
				/>
			</div>
			<Loaded questions={ [ actions, keys ] }>
				{ () => (
					<div className="grid gap-3">
						{ found.map( ( one ) => (
							<Card key={ one.name }>
								<details
									onToggle={ ( event ) => {
										const isOpen = event.currentTarget.open;
										setOpen( ( before ) => {
											if ( isOpen ) {
												return one.name;
											}
											return before === one.name
												? ''
												: before;
										} );
									} }
									open={ open === one.name }
								>
									<summary className="min-h-11 cursor-pointer content-center">
										<strong>{ one.label }</strong>
										<span className="block text-[13px] text-muted">
											{ one.description }
										</span>
									</summary>
									{ open === one.name && (
										<div className="mt-3 grid gap-3">
											<p
												className="flex flex-wrap items-center gap-2 wrap-anywhere"
												dir="ltr"
											>
												<Badge tone="info">
													{ one.method }
												</Badge>
												<code>
													{ `${ keys.data!.address.replace(
														/\/$/,
														''
													) }/${ one.path.replace(
														/^\//,
														''
													) }` }
												</code>
											</p>
											<Schema
												title={ __(
													'What is sent',
													'pressylo'
												) }
												text={ one.input }
											/>
											<Schema
												title={ __(
													'What comes back',
													'pressylo'
												) }
												text={ one.output }
											/>
										</div>
									) }
								</details>
							</Card>
						) ) }
						{ found.length === 0 && (
							<EmptyState
								icon={ SearchX }
								title={ __( 'Nothing found', 'pressylo' ) }
							>
								{ __( 'Please try another word.', 'pressylo' ) }
							</EmptyState>
						) }
					</div>
				) }
			</Loaded>
		</>
	);
}
