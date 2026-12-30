/**
 * Finds pages, commands and records from one field.
 */
import {
	canOpen,
	commands,
	getLinkTo,
	settingsPages,
	usePreferences,
} from '@pressylo/app';
import { can, defineAction, useAction } from '@pressylo/data';
import { joinClasses } from '@pressylo/ui';
import { useNavigate, useRouterState } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import {
	FileText,
	History,
	type LucideIcon,
	Search,
	Settings,
	SunMoon,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import {
	Autocomplete,
	Collection,
	Dialog,
	Header,
	Input,
	Menu,
	MenuItem,
	MenuSection,
	Modal,
	ModalOverlay,
	SearchField,
} from 'react-aria-components';
import { getAllowedItems } from './navigation';
import { getRecentPlaces } from './recent-places';

const search = defineAction( 'platform.search_records', 'GET' );

interface Result {
	key: string;
	label: string;
	note: string;
	icon: LucideIcon;
	to: string;
	words: string;
	/** Headline above it. Without one it stands below the one before. */
	group: string;
	/** Done in place of opening a page. */
	run?: () => void;
}

/** Everything that is known without asking the server. */
function getPlaces(): Result[] {
	return [
		...getAllowedItems().map( ( { key, label, icon, to } ) => ( {
			key: `page-${ key }`,
			label,
			note: '',
			group: __( 'Pages', 'pressylo' ),
			icon,
			to,
			words: label,
		} ) ),
		...commands
			.getAll()
			.filter( canOpen )
			.map( ( { key, label, icon, to } ) => ( {
				key: `command-${ key }`,
				label,
				note: '',
				group: __( 'Commands', 'pressylo' ),
				icon,
				to,
				words: label,
			} ) ),
		...settingsPages
			.getAll()
			.filter( ( { permission } ) => can( permission ) )
			.map( ( { key, label, keywords = '' } ) => ( {
				key: `settings-${ key }`,
				label,
				note: '',
				group: __( 'Settings', 'pressylo' ),
				icon: Settings,
				to: `/settings/${ key }`,
				words: `${ label } ${ keywords }`,
			} ) ),
	];
}

/** Things that are changed and not opened. */
function useSwitches(): Result[] {
	const { change } = usePreferences();
	return (
		[
			[ 'light', __( 'Light', 'pressylo' ) ],
			[ 'dark', __( 'Dark', 'pressylo' ) ],
			[ 'system', __( 'Like the device', 'pressylo' ) ],
		] as const
	 ).map( ( [ colorMode, name ] ) => {
		const label = sprintf(
			/* translators: %s: "Light", "Dark" or "Like the device". */
			__( 'Look: %s', 'pressylo' ),
			name
		);
		return {
			key: `look-${ colorMode }`,
			label,
			note: '',
			group: __( 'Switch', 'pressylo' ),
			icon: SunMoon,
			to: '',
			words: label,
			run: () => change( { color_mode: colorMode } ),
		};
	} );
}

/** Without a text: what was opened last, except the page itself. */
const getRecent = ( path: string ): Result[] =>
	getRecentPlaces()
		.filter( ( { to } ) => to !== path )
		.map( ( { to, label } ) => ( {
			key: `recent-${ to }`,
			label,
			note: '',
			group: __( 'Last opened', 'pressylo' ),
			icon: History,
			to,
			words: label,
		} ) );

/** Results below their headlines, each headline once. */
const groupResults = ( results: Result[] ) =>
	[ ...new Set( results.map( ( { group } ) => group ) ) ].map(
		( group ) => ( {
			group,
			items: results.filter( ( result ) => result.group === group ),
		} )
	);

const normalize = ( text: string ) =>
	text.normalize( 'NFKD' ).replace( /\p{M}/gu, '' ).toLocaleLowerCase();

export default function CommandPalette( { onClose }: { onClose: () => void } ) {
	const navigate = useNavigate();
	const [ text, setText ] = useState( '' );
	const [ asked, setAsked ] = useState( '' );
	useEffect( () => {
		const timer = setTimeout( () => setAsked( text.trim() ), 200 );
		return () => clearTimeout( timer );
	}, [ text ] );
	const isAsking = asked.length >= 2;
	const found = useAction( search, { text: asked }, { isEnabled: isAsking } );

	const wanted = normalize( text.trim() );
	const switches = useSwitches();
	const path = useRouterState( {
		select: ( { location } ) => location.pathname,
	} );
	const places = [ ...getPlaces(), ...switches ]
		.filter( ( { words } ) => normalize( words ).includes( wanted ) )
		.slice( 0, 12 );
	const records: Result[] = ( ( isAsking && found.data?.items ) || [] ).map(
		( { kind, group, record_id: id, title, subtitle, route } ) => ( {
			key: `${ kind }-${ id }-${ route }`,
			label: title,
			note: subtitle,
			group: group || __( 'Other', 'pressylo' ),
			icon: FileText,
			to: route,
			words: title,
		} )
	);
	const results = [ ...( wanted ? records : getRecent( path ) ), ...places ];
	return (
		<ModalOverlay
			isOpen
			isDismissable
			onOpenChange={ onClose }
			className="fixed inset-0 z-40 flex items-start justify-center bg-black/45 md:pt-[12vh]"
		>
			<Modal className="h-dvh w-full animate-appear overflow-hidden bg-card shadow-xl md:h-auto md:max-h-[70vh] md:max-w-150 md:rounded-lg">
				<Dialog
					aria-label={ __( 'Search', 'pressylo' ) }
					className="flex max-h-[inherit] h-full flex-col outline-none"
				>
					<Autocomplete inputValue={ text } onInputChange={ setText }>
						<SearchField
							autoFocus
							aria-label={ __(
								'Search or jump to…',
								'pressylo'
							) }
							className="flex items-center gap-3 border-b border-line px-4"
						>
							<Search
								size={ 18 }
								aria-hidden
								className="shrink-0 text-subtle"
							/>
							<Input
								placeholder={ __(
									'Search or jump to…',
									'pressylo'
								) }
								className="h-13 w-full min-w-0 border-0 bg-transparent text-base text-ink shadow-none outline-none [&::-webkit-search-cancel-button]:hidden"
							/>
							<button
								type="button"
								onClick={ onClose }
								className="min-h-11 shrink-0 text-muted md:hidden"
							>
								{ __( 'Close', 'pressylo' ) }
							</button>
						</SearchField>
						<Menu
							aria-label={ __( 'Results', 'pressylo' ) }
							items={ groupResults( results ) }
							onAction={ ( key ) => {
								const result = results.find(
									( item ) => item.key === key
								);
								onClose();
								if ( result?.run ) {
									result.run();
									return;
								}
								void navigate( getLinkTo( result?.to ?? '/' ) );
							} }
							className="relative min-h-0 flex-1 overflow-y-auto p-2 outline-none"
							renderEmptyState={ () => (
								<p className="p-6 text-center text-muted">
									{ found.isFetching
										? __( 'Searching…', 'pressylo' )
										: __( 'Nothing found.', 'pressylo' ) }
								</p>
							) }
						>
							{ ( { group, items } ) => (
								<MenuSection id={ group } className="mb-1">
									<Header className="px-3 pt-2 pb-1 text-xs font-semibold text-subtle">
										{ group }
									</Header>
									<Collection items={ items }>
										{ ( {
											key,
											label,
											note,
											icon: Icon,
										} ) => (
											<MenuItem
												id={ key }
												textValue={ label }
												className={ joinClasses(
													'flex min-h-11 cursor-pointer items-center gap-3 rounded-md px-3 outline-none',
													'data-[focused]:bg-accent-subtle'
												) }
											>
												<Icon
													size={ 18 }
													aria-hidden
													className="shrink-0 text-muted"
												/>
												<span className="min-w-0 flex-1 truncate">
													{ label }
												</span>
												<span className="shrink-0 text-[13px] text-muted">
													{ note }
												</span>
											</MenuItem>
										) }
									</Collection>
								</MenuSection>
							) }
						</Menu>
					</Autocomplete>
				</Dialog>
			</Modal>
		</ModalOverlay>
	);
}
