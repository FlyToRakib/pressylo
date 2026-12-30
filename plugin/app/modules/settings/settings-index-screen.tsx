import { EmptyState, PageHeader, SearchField } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { ChevronRight, Lock, SearchX } from 'lucide-react';
import { useState } from 'react';
import { getAllowedPages, groupPages } from './settings-pages';

export default function SettingsIndexScreen() {
	const [ text, setText ] = useState( '' );
	const pages = getAllowedPages();
	const wanted = text.trim().toLocaleLowerCase();
	const found = pages.filter( ( { label, keywords = '' } ) =>
		`${ label } ${ keywords }`.toLocaleLowerCase().includes( wanted )
	);
	if ( ! pages.length ) {
		return (
			<EmptyState
				icon={ Lock }
				title={ __( 'You have no access to the settings', 'pressylo' ) }
			/>
		);
	}
	return (
		<div className="mx-auto max-w-288">
			<PageHeader title={ __( 'Settings', 'pressylo' ) } />
			<SearchField
				label={ __( 'Search the settings', 'pressylo' ) }
				value={ text }
				onChange={ setText }
				className="mb-4 max-w-95"
			/>
			{ ! found.length && (
				<EmptyState
					icon={ SearchX }
					title={ __( 'Nothing found', 'pressylo' ) }
				/>
			) }
			<div className="grid gap-6">
				{ groupPages( found ).map( ( group ) => (
					<section key={ group.key }>
						<h2
							id={ `settings-${ group.key }` }
							className="mb-2 text-xs font-semibold text-muted"
						>
							{ group.label }
						</h2>
						<ul
							aria-labelledby={ `settings-${ group.key }` }
							className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
						>
							{ group.pages.map(
								( { key, label, icon: Icon } ) => (
									<li key={ key }>
										<Link
											to={ `/settings/${ key }` }
											className="flex min-h-14 items-center gap-3 rounded-lg border border-line bg-card px-4 font-semibold hover:border-line-strong"
										>
											<Icon
												size={ 20 }
												aria-hidden
												className="shrink-0 text-accent-text"
											/>
											<span className="min-w-0 flex-1">
												{ label }
											</span>
											<ChevronRight
												size={ 16 }
												aria-hidden
												className="shrink-0 text-subtle rtl:rotate-180"
											/>
										</Link>
									</li>
								)
							) }
						</ul>
					</section>
				) ) }
			</div>
		</div>
	);
}
