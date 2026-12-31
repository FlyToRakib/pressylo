/**
 * The brand in all its places, light and dark beside each other, before it is saved.
 */
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

export interface BrandLook {
	name: string;
	accent: string;
	/** The same color for words on dark. */
	accentText: string;
	logo: string;
	logoDark: string;
	mark: string;
	icon: string;
	iconDark: string;
}

const LIGHT = {
	page: '#ffffff',
	ground: '#f7f8fa',
	ink: '#0f172a',
	quiet: '#475569',
	line: '#e2e8f0',
};
const DARK = {
	page: '#1e2128',
	ground: '#15171c',
	ink: '#f1f5f9',
	quiet: '#a8b3c4',
	line: '#343a46',
};

function Place( { label, children }: { label: string; children: ReactNode } ) {
	return (
		<figure className="grid content-start gap-1">
			{ children }
			<figcaption className="text-[13px]">{ label }</figcaption>
		</figure>
	);
}

function OneMode( { look, isDark }: { look: BrandLook; isDark: boolean } ) {
	const colors = isDark ? DARK : LIGHT;
	const link = isDark ? look.accentText : look.accent;
	const letter = [ ...look.name ][ 0 ]?.toLocaleUpperCase();
	const box = {
		background: colors.page,
		color: colors.ink,
		borderColor: colors.line,
	};
	const logoUrl = isDark ? look.logoDark || look.logo : look.logo;
	const logo = logoUrl ? (
		<img
			src={ logoUrl }
			alt=""
			className="h-7 max-w-36 object-contain object-left rtl:object-right"
			// Without a logo for dark a light area keeps it readable.
			style={
				isDark && ! look.logoDark
					? { background: '#ffffff', padding: 3, borderRadius: 4 }
					: {}
			}
		/>
	) : (
		<strong className="text-lg leading-7">{ look.name }</strong>
	);
	const sign = ( url: string ) =>
		url ? (
			<img src={ url } alt="" className="size-5 object-contain" />
		) : (
			<span
				className="grid size-5 place-items-center rounded-sm text-[11px] font-bold text-white"
				style={ { background: look.accent } }
			>
				{ letter }
			</span>
		);
	const button = ( text: string ) => (
		<span
			className="justify-self-start rounded-md px-2.5 py-1 text-xs font-semibold text-white"
			style={ { background: look.accent } }
		>
			{ text }
		</span>
	);
	return (
		<div
			className="grid content-start gap-4 rounded-md border border-line p-4"
			style={ { background: colors.ground, color: colors.quiet } }
		>
			<strong style={ { color: colors.ink } }>
				{ isDark
					? __( 'Dark', 'pressylo' )
					: __( 'Light', 'pressylo' ) }
			</strong>
			<Place label={ __( 'Browser tab', 'pressylo' ) }>
				<div
					className="flex max-w-52 items-center gap-2 rounded-t-md border px-2.5 py-1.5 text-xs"
					style={ box }
				>
					{ sign( ( isDark && look.iconDark ) || look.icon ) }
					<span className="truncate">{ look.name }</span>
				</div>
			</Place>
			<Place label={ __( 'Website', 'pressylo' ) }>
				<div className="grid gap-2 rounded-md border p-3" style={ box }>
					<div
						className="border-b pb-2"
						style={ { borderColor: colors.line } }
					>
						{ logo }
					</div>
					<span
						className="text-xs font-bold"
						style={ { color: link } }
					>
						{ __( 'Politics', 'pressylo' ) }
					</span>
					<span className="font-semibold">
						{ __( 'A headline of your newspaper', 'pressylo' ) }
					</span>
					{ button( __( 'Subscribe', 'pressylo' ) ) }
				</div>
			</Place>
			<Place label={ __( 'Newsroom', 'pressylo' ) }>
				<div
					className="grid grid-cols-[2.25rem_1fr] rounded-md border"
					style={ box }
				>
					<div
						className="grid content-start justify-items-center border-e p-2"
						style={ { borderColor: colors.line } }
					>
						{ sign( look.mark || look.icon ) }
					</div>
					<div className="grid gap-2 p-3">
						<span
							className="text-xs font-semibold"
							style={ { color: link } }
						>
							{ __( 'Articles', 'pressylo' ) }
						</span>
						{ button( __( 'Publish', 'pressylo' ) ) }
					</div>
				</div>
			</Place>
			<Place label={ __( 'Email', 'pressylo' ) }>
				<div
					className="grid gap-2 rounded-md border border-t-4 p-3"
					style={ { ...box, borderTopColor: look.accent } }
				>
					{ logo }
					<span className="font-semibold">
						{ __( 'News of the day', 'pressylo' ) }
					</span>
					{ button( __( 'Open the website', 'pressylo' ) ) }
				</div>
			</Place>
			<Place label={ __( 'Photocard', 'pressylo' ) }>
				<div
					className="grid max-w-52 gap-2 rounded-md border bg-white p-3 text-[#0f172a]"
					style={ { borderColor: colors.line } }
				>
					<span
						className="h-14 rounded-sm opacity-25"
						style={ { background: look.accent } }
					/>
					<span className="text-xs font-semibold">
						{ __( 'A headline of your newspaper', 'pressylo' ) }
					</span>
					<span className="flex items-center gap-1.5 text-xs">
						{ sign( look.mark || look.icon ) }
						{ look.name }
					</span>
				</div>
			</Place>
		</div>
	);
}

export function BrandPreview( { look }: { look: BrandLook } ) {
	return (
		<div
			aria-label={ __( 'Preview', 'pressylo' ) }
			role="group"
			className="grid gap-3 sm:grid-cols-2"
		>
			<OneMode look={ look } isDark={ false } />
			<OneMode look={ look } isDark />
		</div>
	);
}
