/**
 * One zone of a page: its articles and its place.
 */
import { ArticleChoice, MomentField } from '@pressylo/app';
import { formatDateTime } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Card,
	Dialog,
	IconButton,
	joinClasses,
	Menu,
	SelectField,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import {
	ArrowDown,
	ArrowUp,
	Ellipsis,
	Pin,
	Plus,
	Settings2,
} from 'lucide-react';
import { useState } from 'react';
import { fitToArticles, hasRoom, moveEntry } from './move-entry';
import type { Placed, Zone } from './planner-actions';
import { nameFillMode } from './zone-names';
import { ZoneSettings } from './zone-settings';

const nameZone = ( zone: Zone ) =>
	zone.name || zone.shown_section || zone.label;

type Article = Zone[ 'automatic' ][ number ];

const place = ( article: Article ): Placed => ( {
	...article,
	own_headline: '',
	pinned_until: null,
} );

function PlacedSettings( {
	article,
	isPending,
	onSave,
	onClose,
}: {
	article: Placed;
	isPending: boolean;
	onSave: ( article: Placed ) => void;
	onClose: () => void;
} ) {
	const [ values, setValues ] = useState( article );
	return (
		<Dialog
			title={ __( 'Article on this page', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<TextField
				label={ __( 'Headline only for this page', 'pressylo' ) }
				help={ article.headline }
				value={ values.own_headline }
				maxLength={ 200 }
				onChange={ ( headline ) =>
					setValues( { ...values, own_headline: headline } )
				}
			/>
			<MomentField
				label={ __( 'Stays here until', 'pressylo' ) }
				help={ __(
					'Without a day it stays until somebody takes it away.',
					'pressylo'
				) }
				value={ values.pinned_until }
				onChange={ ( moment ) =>
					setValues( { ...values, pinned_until: moment } )
				}
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ isPending }
					onPress={ () => onSave( values ) }
				>
					{ __( 'Save', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

/** The same as dragging, for the keyboard and for phones. */
function MoveToBlock( {
	article,
	blocks,
	isPending,
	onMove,
	onClose,
}: {
	article: Placed;
	blocks: Zone[];
	isPending: boolean;
	onMove: ( key: string ) => void;
	onClose: () => void;
} ) {
	const [ key, setKey ] = useState( '' );
	return (
		<Dialog
			title={ __( 'Move to another block', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<p className="font-semibold">{ article.headline }</p>
			<SelectField
				label={ __( 'Block', 'pressylo' ) }
				value={ key }
				choices={ blocks.map( ( block ) => ( {
					value: block.key,
					label: nameZone( block ),
				} ) ) }
				onChange={ setKey }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isDisabled={ ! key }
					isPending={ isPending }
					onPress={ () => onMove( key ) }
				>
					{ __( 'Move', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

/** What moves an article with the mouse. */
interface Drag {
	canDrag: boolean;
	onDragStart: () => void;
	onDragEnd: () => void;
	/** Left out where nothing can be dropped. */
	onDrop?: ( () => void ) | undefined;
}

const ArticleLine = ( {
	article,
	children,
	note,
	drag,
}: {
	drag: Drag;
	article: Article & { own_headline?: string };
	children: React.ReactNode;
	note?: string;
} ) => (
	<li
		aria-label={ article.headline }
		draggable={ drag.canDrag }
		onDragStart={ ( event ) => {
			event.dataTransfer.setData( 'text/plain', article.headline );
			event.dataTransfer.effectAllowed = 'move';
			drag.onDragStart();
		} }
		onDragEnd={ drag.onDragEnd }
		onDragOver={ ( event ) => drag.onDrop && event.preventDefault() }
		onDrop={ ( event ) => {
			if ( drag.onDrop ) {
				event.preventDefault();
				event.stopPropagation();
				drag.onDrop();
			}
		} }
		className={ joinClasses(
			'flex flex-wrap items-center gap-3 border-t border-line py-2 first:border-t-0',
			drag.canDrag && 'md:cursor-grab',
			drag.onDrop && 'hover:border-t-accent'
		) }
	>
		{ article.image_url ? (
			<img
				src={ article.image_url }
				alt=""
				loading="lazy"
				className="size-11 shrink-0 rounded-sm object-cover"
			/>
		) : (
			<span className="size-11 shrink-0 rounded-sm bg-sunken" />
		) }
		<div className="min-w-0 flex-[1_1_10rem]">
			<div className="font-semibold break-words">
				{ article.own_headline || article.headline }
			</div>
			<div className="text-[13px] text-muted">
				{ [ article.section_name, note ]
					.filter( Boolean )
					.join( ' · ' ) }
			</div>
		</div>
		{ children }
	</li>
);

export function PlannerZone( {
	zone,
	blocks,
	dragged,
	isPending,
	canGoUp,
	canGoDown,
	onChange,
	onMove,
	onDrag,
	onPlace,
}: {
	/** Other blocks with room for one more. */
	blocks: Zone[];
	/** What somebody holds with the mouse. */
	dragged: Placed | null;
	onDrag: ( article: Placed | null ) => void;
	/** Puts an article into a block at a place. */
	onPlace: (
		article: Placed,
		key: string,
		index: number,
		onSaved?: () => void
	) => void;
	zone: Zone;
	isPending: boolean;
	canGoUp: boolean;
	canGoDown: boolean;
	/** Calls back when it is saved. */
	onChange: ( zone: Zone, onSaved?: () => void ) => void;
	onMove: ( step: number ) => void;
} ) {
	const [ opened, setOpened ] = useState<
		'settings' | 'add' | Placed | null
	>( null );
	const [ moved, setMoved ] = useState< Placed | null >( null );
	const close = () => setOpened( null );
	const name = nameZone( zone );
	const canDrop = Boolean( dragged && hasRoom( zone, dragged ) );
	const makeDrag = ( article: Placed, index: number ): Drag => ( {
		canDrag: ! isPending,
		onDragStart: () => onDrag( article ),
		onDragEnd: () => onDrag( null ),
		onDrop:
			dragged && canDrop
				? () => onPlace( dragged, zone.key, index )
				: undefined,
	} );
	const setPlaced = ( placed: Placed[], onSaved?: () => void ) =>
		onChange( fitToArticles( { ...zone, placed } ), onSaved );
	const isFull = zone.placed.length >= zone.max;
	return (
		<Card
			title={ name }
			action={
				<div
					role="group"
					aria-label={ name }
					className="flex items-center gap-1"
				>
					{ zone.is_hidden && (
						<Badge>{ __( 'Hidden', 'pressylo' ) }</Badge>
					) }
					{ zone.is_movable && (
						<>
							<IconButton
								icon={ ArrowUp }
								label={ __( 'Up', 'pressylo' ) }
								isDisabled={ isPending || ! canGoUp }
								onPress={ () => onMove( -1 ) }
							/>
							<IconButton
								icon={ ArrowDown }
								label={ __( 'Down', 'pressylo' ) }
								isDisabled={ isPending || ! canGoDown }
								onPress={ () => onMove( 1 ) }
							/>
						</>
					) }
					<IconButton
						icon={ Settings2 }
						label={ __( 'Settings of this block', 'pressylo' ) }
						onPress={ () => setOpened( 'settings' ) }
					/>
				</div>
			}
		>
			{ ! zone.is_hidden && (
				<>
					<p className="text-[13px] text-muted">
						{ nameFillMode( zone.fill_mode ) }
					</p>
					<ul
						aria-label={ name }
						// Below the last one, or into an empty block.
						onDragOver={ ( event ) =>
							canDrop && event.preventDefault()
						}
						onDrop={ ( event ) => {
							if ( dragged && canDrop ) {
								event.preventDefault();
								onPlace(
									dragged,
									zone.key,
									zone.placed.length
								);
							}
						} }
						className={ joinClasses(
							'rounded-md',
							canDrop &&
								'min-h-11 outline-2 outline-offset-2 outline-accent outline-dashed'
						) }
					>
						{ zone.placed.map( ( article, index ) => (
							<ArticleLine
								key={ article.id }
								article={ article }
								drag={ makeDrag( article, index ) }
								note={
									article.pinned_until
										? sprintf(
												/* translators: %s: day and time. */
												__( 'until %s', 'pressylo' ),
												formatDateTime(
													article.pinned_until
												)
											)
										: ''
								}
							>
								{ ! article.is_visible && (
									<Badge tone="warning">
										{ __( 'Not public yet', 'pressylo' ) }
									</Badge>
								) }
								<Pin
									size={ 16 }
									aria-label={ __(
										'Chosen by hand',
										'pressylo'
									) }
									className="text-accent-text"
								/>
								<Menu
									label={ sprintf(
										/* translators: %s: headline. */
										__( 'Actions for %s', 'pressylo' ),
										article.headline
									) }
									trigger={
										<IconButton
											icon={ Ellipsis }
											label={ sprintf(
												/* translators: %s: headline. */
												__(
													'Actions for %s',
													'pressylo'
												),
												article.headline
											) }
											isDisabled={ isPending }
										/>
									}
									items={ [
										{
											key: 'change',
											label: __(
												'Headline and end',
												'pressylo'
											),
											onSelect: () =>
												setOpened( article ),
										},
										...( index > 0
											? [
													{
														key: 'up',
														label: __(
															'Up',
															'pressylo'
														),
														onSelect: () =>
															setPlaced(
																moveEntry(
																	zone.placed,
																	index,
																	-1
																)
															),
													},
												]
											: [] ),
										...( index < zone.placed.length - 1
											? [
													{
														key: 'down',
														label: __(
															'Down',
															'pressylo'
														),
														onSelect: () =>
															setPlaced(
																moveEntry(
																	zone.placed,
																	index,
																	1
																)
															),
													},
												]
											: [] ),
										...( blocks.length
											? [
													{
														key: 'move',
														label: __(
															'Move to another block',
															'pressylo'
														),
														onSelect: () =>
															setMoved( article ),
													},
												]
											: [] ),
										{
											key: 'remove',
											label: __(
												'Take away',
												'pressylo'
											),
											isDanger: true,
											startsGroup: true,
											onSelect: () =>
												setPlaced(
													zone.placed.filter(
														( { id } ) =>
															id !== article.id
													)
												),
										},
									] }
								/>
							</ArticleLine>
						) ) }
						{ zone.automatic.map( ( article ) => (
							<ArticleLine
								key={ article.id }
								article={ article }
								drag={ makeDrag(
									place( article ),
									zone.placed.length
								) }
							>
								{ zone.takes_articles && ! isFull && (
									<Button
										kind="quiet"
										icon={ Pin }
										isDisabled={ isPending }
										onPress={ () =>
											setPlaced( [
												...zone.placed,
												place( article ),
											] )
										}
									>
										{ __( 'Keep here', 'pressylo' ) }
									</Button>
								) }
							</ArticleLine>
						) ) }
					</ul>
					{ zone.takes_articles && ! isFull && (
						<Button
							icon={ Plus }
							className="mt-3"
							onPress={ () => setOpened( 'add' ) }
						>
							{ __( 'Choose an article', 'pressylo' ) }
						</Button>
					) }
				</>
			) }
			{ zone.is_hideable && (
				<Button
					kind="quiet"
					className={
						zone.takes_articles && ! isFull ? 'mt-1' : '-ms-3 mt-1'
					}
					isDisabled={ isPending }
					onPress={ () =>
						onChange( { ...zone, is_hidden: ! zone.is_hidden } )
					}
				>
					{ zone.is_hidden
						? __( 'Show this block', 'pressylo' )
						: __( 'Hide this block', 'pressylo' ) }
				</Button>
			) }
			{ opened === 'settings' && (
				<ZoneSettings
					zone={ zone }
					isPending={ isPending }
					onSave={ ( changed ) => onChange( changed, close ) }
					onClose={ close }
				/>
			) }
			{ opened === 'add' && (
				<Dialog
					title={ __( 'Choose an article', 'pressylo' ) }
					isOpen
					onClose={ close }
				>
					<ArticleChoice
						label={ __( 'Headline', 'pressylo' ) }
						help={ __(
							'An article that is not public yet appears here as soon as it is published.',
							'pressylo'
						) }
						chosen={ [] }
						onChange={ ( [ found ] ) =>
							found &&
							setPlaced(
								[
									place( {
										id: found.id,
										headline: found.name,
										section_name: '',
										image_url: '',
										published_at: null,
										is_visible: true,
									} ),
									...zone.placed.filter(
										( { id } ) => id !== found.id
									),
								],
								close
							)
						}
					/>
				</Dialog>
			) }
			{ moved && (
				<MoveToBlock
					article={ moved }
					blocks={ blocks }
					isPending={ isPending }
					onMove={ ( key ) =>
						onPlace( moved, key, 0, () => setMoved( null ) )
					}
					onClose={ () => setMoved( null ) }
				/>
			) }
			{ opened && typeof opened === 'object' && (
				<PlacedSettings
					article={ opened }
					isPending={ isPending }
					onSave={ ( changed ) =>
						setPlaced(
							zone.placed.map( ( one ) =>
								one.id === changed.id ? changed : one
							),
							close
						)
					}
					onClose={ close }
				/>
			) }
		</Card>
	);
}
