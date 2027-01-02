/**
 * Menus of the website, by their place in the theme.
 */
import {
	Loaded,
	SearchChoice,
	FormOfVersion,
	useLeaveWarning,
	useOpened,
	useSectionChoices,
} from '@pressylo/app';
import {
	ActionError,
	defineAction,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Card,
	Dialog,
	EmptyState,
	IconButton,
	Menu,
	Notice,
	PageHeader,
	SelectField,
	showMessage,
	TextField,
	UnsavedChanges,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowDown, ArrowUp, Ellipsis, MenuIcon, Plus } from 'lucide-react';
import { useState } from 'react';
import {
	listMenus,
	listPages,
	type MenuEntry,
	type SiteMenu,
	updateMenu,
} from './page-actions';
import { moveEntry } from './move-entry';

const listTopics = defineAction( 'taxonomy.list_topics', 'GET' );

const DEEPEST = 2;
const MOST = 100;

const nameKind = ( kind: string ) =>
	( {
		section: __( 'Section', 'pressylo' ),
		topic: __( 'Topic', 'pressylo' ),
		page: __( 'Page', 'pressylo' ),
		article: __( 'Article', 'pressylo' ),
		link: __( 'Link', 'pressylo' ),
	} )[ kind ] ?? __( 'From another plugin', 'pressylo' );

function EntryDialog( {
	entry,
	onSave,
	onClose,
}: {
	entry: MenuEntry;
	onSave: ( entry: MenuEntry ) => void;
	onClose: () => void;
} ) {
	const [ values, setValues ] = useState( entry );
	const [ text, setText ] = useState( '' );
	const isNew = entry.id === 0 && ! entry.title;
	const sections = useSectionChoices();
	const pages = useAction( listPages, {} );
	const topics = useAction(
		listTopics,
		{ filter: { search: text } },
		{
			isEnabled: values.kind === 'topic' && text.length > 1,
			keepsOld: true,
		}
	);
	const change = ( changes: Partial< MenuEntry > ) =>
		setValues( { ...values, ...changes } );
	const choices =
		values.kind === 'section'
			? sections
			: ( pages.data?.items ?? [] ).map( ( { id, title } ) => ( {
					value: String( id ),
					label: title,
				} ) );
	const isComplete =
		values.kind === 'link'
			? Boolean( values.url.trim() && values.title.trim() )
			: values.kind === 'other' || values.object_id > 0;
	return (
		<Dialog
			title={
				isNew
					? __( 'New entry', 'pressylo' )
					: __( 'Change the entry', 'pressylo' )
			}
			isOpen
			onClose={ onClose }
		>
			{ isNew && (
				<SelectField
					label={ __( 'Leads to', 'pressylo' ) }
					value={ values.kind }
					choices={ [ 'section', 'page', 'topic', 'link' ].map(
						( kind ) => ( {
							value: kind,
							label: nameKind( kind ),
						} )
					) }
					onChange={ ( kind ) =>
						setValues( {
							...values,
							kind: kind as MenuEntry[ 'kind' ],
							object_id: 0,
							title: '',
						} )
					}
				/>
			) }
			{ isNew && [ 'section', 'page' ].includes( values.kind ) && (
				<SelectField
					label={ nameKind( values.kind ) }
					value={ values.object_id ? String( values.object_id ) : '' }
					choices={ choices }
					onChange={ ( id ) =>
						change( {
							object_id: Number( id ),
							title:
								choices
									.find( ( { value } ) => value === id )
									?.label.trim() ?? '',
						} )
					}
				/>
			) }
			{ isNew && values.kind === 'topic' && (
				<SearchChoice
					label={ nameKind( 'topic' ) }
					onSearch={ setText }
					found={ topics.data?.items ?? [] }
					isSearching={ topics.isFetching }
					error={ topics.error }
					chosen={
						values.object_id
							? [ { id: values.object_id, name: values.title } ]
							: []
					}
					onChange={ ( [ found ] ) =>
						change( {
							object_id: found?.id ?? 0,
							title: found?.name ?? '',
						} )
					}
				/>
			) }
			{ values.kind === 'link' && (
				<TextField
					label={ __( 'Link', 'pressylo' ) }
					value={ values.url }
					maxLength={ 1000 }
					inputMode="url"
					onChange={ ( url ) => change( { url } ) }
				/>
			) }
			<TextField
				label={ __( 'Name in the menu', 'pressylo' ) }
				value={ values.title }
				maxLength={ 200 }
				onChange={ ( title ) => change( { title } ) }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isDisabled={ ! isComplete }
					onPress={ () => onSave( values ) }
				>
					{ isNew
						? __( 'Add', 'pressylo' )
						: __( 'Take over', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

/** No entry stands more than one step below the one above it. */
const straighten = ( entries: MenuEntry[] ) => {
	let above = -1;
	return entries.map( ( entry ) => {
		above = Math.min( entry.level, above + 1 );
		return { ...entry, level: above };
	} );
};

function MenuForm( { menu }: { menu: SiteMenu } ) {
	const first = useOpened( menu );
	const [ name, setName ] = useState( first.name );
	const [ entries, setEntries ] = useState( first.items );
	const [ opened, setOpened ] = useState< {
		entry: MenuEntry;
		/** -1 for a new one. */
		place: number;
	} | null >( null );
	const save = useChange( updateMenu, {
		onFinished: () =>
			showMessage( __( 'Readers see the new menu.', 'pressylo' ) ),
	} );
	const isChanged =
		name !== first.name ||
		JSON.stringify( entries ) !== JSON.stringify( first.items );
	useLeaveWarning( isChanged && ! save.isSuccess );
	const put = ( changed: MenuEntry[] ) => setEntries( straighten( changed ) );
	const setLevel = ( place: number, level: number ) =>
		put(
			entries.map( ( entry, index ) =>
				index === place ? { ...entry, level } : entry
			)
		);
	const errors =
		save.error instanceof ActionError
			? Object.values( save.error.fields )
			: [];
	return (
		<div className="grid gap-4">
			{ save.error && (
				<Notice tone="danger">
					{ errors[ 0 ] ?? save.error.message }
				</Notice>
			) }
			<Card>
				{ entries.length > 0 && (
					<TextField
						label={ __( 'Name of the menu', 'pressylo' ) }
						help={ __(
							'In the footer it stands above the column.',
							'pressylo'
						) }
						value={ name }
						maxLength={ 80 }
						className="mb-3"
						onChange={ setName }
					/>
				) }
				{ ! entries.length && (
					<EmptyState
						icon={ MenuIcon }
						title={ __( 'This menu fills itself', 'pressylo' ) }
					>
						{ __(
							'The theme decides what stands here. Add an entry to decide yourself.',
							'pressylo'
						) }
					</EmptyState>
				) }
				<ol aria-label={ first.label }>
					{ entries.map( ( entry, place ) => {
						const label = sprintf(
							/* translators: %s: name of a menu entry. */
							__( 'Actions for %s', 'pressylo' ),
							entry.title
						);
						return (
							<li
								key={ `${ entry.id }-${ entry.kind }-${ entry.object_id }-${ entry.url }-${ entry.title }` }
								aria-label={ entry.title }
								style={ {
									marginInlineStart: `${ entry.level * 1.75 }rem`,
								} }
								className="flex items-center gap-2 border-t border-line py-2 first:border-t-0"
							>
								<div className="min-w-0 flex-1">
									<div className="font-semibold break-words">
										{ entry.title }
									</div>
									<div className="text-[13px] break-all text-muted">
										{ entry.kind === 'link'
											? entry.url
											: nameKind( entry.kind ) }
									</div>
								</div>
								<IconButton
									icon={ ArrowUp }
									label={ sprintf(
										/* translators: %s: name of a menu entry. */
										__( 'Up: %s', 'pressylo' ),
										entry.title
									) }
									isDisabled={ place === 0 }
									onPress={ () =>
										put( moveEntry( entries, place, -1 ) )
									}
								/>
								<IconButton
									icon={ ArrowDown }
									label={ sprintf(
										/* translators: %s: name of a menu entry. */
										__( 'Down: %s', 'pressylo' ),
										entry.title
									) }
									isDisabled={ place === entries.length - 1 }
									onPress={ () =>
										put( moveEntry( entries, place, 1 ) )
									}
								/>
								<Menu
									label={ label }
									trigger={
										<IconButton
											icon={ Ellipsis }
											label={ label }
										/>
									}
									items={ [
										{
											key: 'change',
											label: __( 'Change', 'pressylo' ),
											onSelect: () =>
												setOpened( { entry, place } ),
										},
										...( place > 0 &&
										entry.level < DEEPEST &&
										entry.level <=
											entries[ place - 1 ]!.level
											? [
													{
														key: 'below',
														label: __(
															'Put below the entry above',
															'pressylo'
														),
														onSelect: () =>
															setLevel(
																place,
																entry.level + 1
															),
													},
												]
											: [] ),
										...( entry.level > 0
											? [
													{
														key: 'out',
														label: __(
															'Move one step out',
															'pressylo'
														),
														onSelect: () =>
															setLevel(
																place,
																entry.level - 1
															),
													},
												]
											: [] ),
										{
											key: 'remove',
											label: __( 'Remove', 'pressylo' ),
											isDanger: true,
											startsGroup: true,
											onSelect: () =>
												put(
													entries.filter(
														( _one, index ) =>
															index !== place
													)
												),
										},
									] }
								/>
							</li>
						);
					} ) }
				</ol>
				{ entries.length < MOST && (
					<Button
						icon={ Plus }
						className="mt-3"
						onPress={ () =>
							setOpened( {
								place: -1,
								entry: {
									id: 0,
									title: '',
									kind: 'section',
									object_id: 0,
									url: '',
									level: 0,
								},
							} )
						}
					>
						{ __( 'Add an entry', 'pressylo' ) }
					</Button>
				) }
			</Card>
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ save.isPending }
				onReset={ () => {
					setEntries( first.items );
					setName( first.name );
				} }
				onSave={ () =>
					save.mutate( {
						place: first.place,
						version: first.version,
						name,
						items: entries,
					} )
				}
			/>
			{ opened && (
				<EntryDialog
					entry={ opened.entry }
					onClose={ () => setOpened( null ) }
					onSave={ ( entry ) => {
						put(
							opened.place < 0
								? [ ...entries, entry ]
								: entries.map( ( one, index ) =>
										index === opened.place ? entry : one
									)
						);
						setOpened( null );
					} }
				/>
			) }
		</div>
	);
}

export default function MenusScreen() {
	const menus = useAction( listMenus, {} );
	const [ place, setPlace ] = useState( '' );
	return (
		<>
			<PageHeader
				title={ __( 'Menus', 'pressylo' ) }
				description={ __(
					'Where readers go from every page.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ menus ] }>
				{ () => {
					const all = menus.data!.menus;
					const chosen =
						all.find( ( menu ) => menu.place === place ) ??
						all[ 0 ];
					return chosen ? (
						<div className="grid gap-4">
							<SelectField
								label={ __( 'Place', 'pressylo' ) }
								className="max-w-96"
								value={ chosen.place }
								choices={ all.map( ( menu ) => ( {
									value: menu.place,
									label: menu.label,
								} ) ) }
								onChange={ setPlace }
							/>
							<FormOfVersion
								key={ chosen.place }
								record={ chosen }
							>
								{ ( menu ) => <MenuForm menu={ menu } /> }
							</FormOfVersion>
						</div>
					) : (
						<EmptyState
							icon={ MenuIcon }
							title={ __(
								'This theme has no menus',
								'pressylo'
							) }
						/>
					);
				} }
			</Loaded>
		</>
	);
}
