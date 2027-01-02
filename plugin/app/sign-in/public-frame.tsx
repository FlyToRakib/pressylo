import { PublicationLogo } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { getSignInStart } from './sign-in-data';

function LanguageChoice() {
	const { languages, locale } = getSignInStart();
	if ( languages.length < 2 ) {
		return null;
	}
	return (
		<select
			aria-label={ __( 'Language', 'pressylo' ) }
			value={ locale }
			onChange={ ( event ) => {
				const url = new URL( window.location.href );
				url.searchParams.set( 'language', event.target.value );
				window.location.assign( url );
			} }
			className="min-h-11 max-w-full rounded-md bg-transparent px-2 text-muted"
		>
			{ languages.map( ( [ value, label ] ) => (
				<option
					key={ value }
					value={ value }
					className="bg-card text-ink"
				>
					{ label }
				</option>
			) ) }
		</select>
	);
}

export function PublicFrame( { children }: { children: ReactNode } ) {
	const {
		publication_name: name,
		logo_url: logoUrl,
		logo_dark_url: darkLogoUrl,
		website_url: url,
	} = getSignInStart();
	return (
		<div className="relative flex min-h-dvh w-full flex-col items-center px-4 py-8 sm:justify-center">
			<header className="mb-6 flex max-w-105 flex-col items-center gap-3 text-center">
				<PublicationLogo
					name={ name }
					url={ logoUrl }
					darkUrl={ darkLogoUrl }
					isLarge
				/>
				{ /* A logo already shows the name. */ }
				<p
					className={
						logoUrl ? 'sr-only' : 'text-base font-semibold'
					}
				>
					{ name }
				</p>
			</header>
			<main className="grid w-full max-w-105 gap-5 rounded-lg border border-line bg-card p-5 sm:p-7">
				{ children }
			</main>
			<footer className="mt-4 flex flex-wrap items-center justify-center gap-x-4 text-[13px]">
				<a
					href={ url }
					className="flex min-h-11 items-center text-muted hover:underline"
				>
					{ __( 'To the website', 'pressylo' ) }
				</a>
				<LanguageChoice />
			</footer>
		</div>
	);
}
