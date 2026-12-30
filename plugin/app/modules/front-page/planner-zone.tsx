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
	Menu,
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
import type { Placed, Zone } from './planner-actions';
import { nameFillMode } from './zone-names';
import { ZoneSettings } from './zone-settings';

type Article = Zone[ 'automatic' ][ number ];

/**
 * Moves one entry of a list.
 *
 * @param list List.
 * @param from Its place.
 * @param step 1 for later, -1 for earlier.
 */
export function moveEntry< Type >( list: Type[], from: number, step: number ) {
	const moved = [ ...list ];
	moved.splice( from + step, 0, ...moved.splice( from, 1 ) );
	return moved;
}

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

const ArticleLine = ( {
	article,
	children,
	note,
}: {
	article: Article & { own_headline?: string };
	children: React.ReactNode;
	note?: string;
} ) => (
	<li
		aria-label={ article.headline }
		className="flex flex-wrap items-center gap-3 border-t border-line py-2 first:border-t-0"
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
	isPending,
	canGoUp,
	canGoDown,
	onChange,
	onMove,
}: {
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
	const close = () => setOpened( null );
	const name = zone.name || zone.shown_section || zone.label;
	const setPlaced = ( placed: Placed[], onSaved?: () => void ) =>
		onChange(
			{
				...zone,
				placed,
				fill_mode:
					placed.length && zone.fill_mode === 'newest'
						? 'mixed'
						: zone.fill_mode,
				count: Math.min(
					zone.max,
					Math.max( zone.count, placed.length )
				),
			},
			onSaved
		);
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
					<ul aria-label={ name }>
						{ zone.placed.map( ( article, index ) => (
							<ArticleLine
								key={ article.id }
								article={ article }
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
							<ArticleLine key={ article.id } article={ article }>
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
					className="mt-1"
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
