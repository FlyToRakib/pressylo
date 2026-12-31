/**
 * Plans the front page or the top of a section page. Each step is kept as a
 * draft; readers see it after "Publish".
 */
import {
	Loaded,
	MomentField,
	Question,
	useSectionChoices,
	WebsiteLink,
} from '@pressylo/app';
import { formatDateTime, useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Card,
	Dialog,
	EmptyState,
	Menu,
	Notice,
	PageHeader,
	Row,
	SelectField,
	showError,
	showMessage,
	Skeleton,
} from '@pressylo/ui';
import { useNavigate, useParams } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ChevronDown, History } from 'lucide-react';
import { useState } from 'react';
import { hasRoom, moveEntry, placeArticle } from './move-entry';
import { PagePreview } from './page-preview';
import {
	discardDraft,
	getPage,
	listVersions,
	type Page,
	type Placed,
	publishPage,
	restoreVersion,
	saveDraft,
	toInput,
	type Zone,
} from './planner-actions';
import { PlannerZone } from './planner-zone';

function Versions( {
	pageKey,
	onClose,
}: {
	pageKey: string;
	onClose: () => void;
} ) {
	const versions = useAction( listVersions, { page_key: pageKey } );
	const restore = useChange( restoreVersion, {
		onFinished: () => {
			onClose();
			showMessage( __( 'The old page is back.', 'pressylo' ) );
		},
	} );
	return (
		<Dialog
			title={ __( 'Older versions', 'pressylo' ) }
			kind="drawer"
			isOpen
			onClose={ onClose }
		>
			{ versions.isPending && <Skeleton /> }
			{ versions.data?.versions.length === 0 && (
				<EmptyState
					icon={ History }
					title={ __( 'No versions yet', 'pressylo' ) }
				>
					{ __(
						'After you publish this page, you can come back to it here.',
						'pressylo'
					) }
				</EmptyState>
			) }
			<div>
				{ versions.data?.versions.map( ( version ) => (
					<Row
						key={ version.id }
						title={ formatDateTime( version.published_at ) }
						name={ formatDateTime( version.published_at ) }
						end={
							version.is_live ? (
								__( 'Now on the website', 'pressylo' )
							) : (
								<Button
									isPending={
										restore.isPending &&
										restore.variables.version_id ===
											version.id
									}
									onPress={ () =>
										restore.mutate(
											{ version_id: version.id },
											{ onError: showError }
										)
									}
								>
									{ __( 'Show again', 'pressylo' ) }
								</Button>
							)
						}
					>
						{ [
							version.published_by,
							version.lead_headline,
							sprintf(
								/* translators: %d: number of articles. */
								_n(
									'%d chosen article',
									'%d chosen articles',
									version.article_count,
									'pressylo'
								),
								version.article_count
							),
						]
							.filter( Boolean )
							.join( ' · ' ) }
					</Row>
				) ) }
			</div>
		</Dialog>
	);
}

function Schedule( { page, onClose }: { page: Page; onClose: () => void } ) {
	const [ moment, setMoment ] = useState( page.goes_live_at );
	const publish = useChange( publishPage, { onFinished: onClose } );
	return (
		<Dialog
			title={ __( 'Publish later', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ publish.error && (
				<Notice tone="danger">{ publish.error.message }</Notice>
			) }
			<MomentField
				label={ __( 'Day', 'pressylo' ) }
				value={ moment }
				onChange={ setMoment }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isDisabled={ ! moment }
					isPending={ publish.isPending }
					onPress={ () =>
						publish.mutate( {
							page_key: page.page_key,
							version: page.version,
							goes_live_at: moment,
						} )
					}
				>
					{ __( 'Publish later', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

function Planner( { page }: { page: Page } ) {
	const [ opened, setOpened ] = useState<
		'versions' | 'schedule' | 'discard' | null
	>( null );
	const [ dragged, setDragged ] = useState< Placed | null >( null );
	const close = () => setOpened( null );
	const save = useChange( saveDraft );
	const publish = useChange( publishPage, {
		onFinished: () =>
			showMessage( __( 'The page is on the website.', 'pressylo' ) ),
	} );
	const discard = useChange( discardDraft, { onFinished: close } );
	const { zones } = page;
	const isPending = save.isPending || publish.isPending;
	const send = (
		changed: Zone[],
		layout = page.layout,
		onSaved?: () => void
	) =>
		save.mutate(
			{
				page_key: page.page_key,
				version: page.version,
				layout,
				zones: changed.map( toInput ),
			},
			{ onError: showError, onSuccess: onSaved }
		);
	return (
		<>
			<div className="flex flex-wrap items-center gap-2">
				<WebsiteLink
					url={ page.is_draft ? page.preview_url : page.url }
				/>
				<Button
					kind="main"
					isDisabled={ ! page.is_draft || save.isPending }
					isPending={ publish.isPending }
					onPress={ () =>
						publish.mutate(
							{
								page_key: page.page_key,
								version: page.version,
							},
							{ onError: showError }
						)
					}
				>
					{ __( 'Publish', 'pressylo' ) }
				</Button>
				<Menu
					label={ __( 'More', 'pressylo' ) }
					trigger={
						<Button icon={ ChevronDown }>
							{ __( 'More', 'pressylo' ) }
						</Button>
					}
					items={ [
						...( page.is_draft
							? [
									{
										key: 'schedule',
										label: __(
											'Publish later',
											'pressylo'
										),
										onSelect: () => setOpened( 'schedule' ),
									},
								]
							: [] ),
						{
							key: 'versions',
							label: __( 'Older versions', 'pressylo' ),
							onSelect: () => setOpened( 'versions' ),
						},
						...( page.is_draft
							? [
									{
										key: 'discard',
										label: __(
											'Throw the draft away',
											'pressylo'
										),
										isDanger: true,
										startsGroup: true,
										onSelect: () => setOpened( 'discard' ),
									},
								]
							: [] ),
					] }
				/>
				<span role="status" className="text-[13px] text-muted">
					{ isPending
						? __( 'Saving…', 'pressylo' )
						: page.is_draft &&
							__(
								'Draft. Readers do not see it yet.',
								'pressylo'
							) }
					{ ! isPending &&
						! page.is_draft &&
						page.published_at &&
						sprintf(
							/* translators: 1: day and time, 2: name. */
							__( 'Published %1$s, %2$s', 'pressylo' ),
							formatDateTime( page.published_at ),
							page.published_by
						) }
				</span>
			</div>
			{ page.goes_live_at && (
				<Notice>
					{ sprintf(
						/* translators: %s: day and time. */
						__(
							'This draft is published by itself: %s. A change stops that.',
							'pressylo'
						),
						formatDateTime( page.goes_live_at )
					) }
				</Notice>
			) }
			{ page.warnings.map( ( warning ) => (
				<Notice key={ warning } tone="warning">
					{ warning }
				</Notice>
			) ) }
			{ page.layouts.length > 1 && (
				<Card>
					<SelectField
						label={ __( 'Layout', 'pressylo' ) }
						help={ __(
							'Your articles stay in their blocks.',
							'pressylo'
						) }
						value={ page.layout }
						isDisabled={ isPending }
						choices={ page.layouts.map( ( { key, label } ) => ( {
							value: key,
							label,
						} ) ) }
						onChange={ ( layout ) =>
							layout !== page.layout && send( [], layout )
						}
					/>
				</Card>
			) }
			<div className="grid items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
				<div className="grid min-w-0 gap-4 max-xl:order-last">
					{ zones.map( ( zone, index ) => (
						<PlannerZone
							key={ zone.key }
							zone={ zone }
							blocks={ zones.filter(
								( other ) =>
									other.key !== zone.key && hasRoom( other )
							) }
							dragged={ dragged }
							onDrag={ setDragged }
							onPlace={ ( article, key, place, onSaved ) => {
								setDragged( null );
								send(
									placeArticle( zones, article, key, place ),
									page.layout,
									onSaved
								);
							} }
							isPending={ isPending }
							canGoUp={ Boolean(
								zones[ index - 1 ]?.is_movable
							) }
							canGoDown={ Boolean(
								zones[ index + 1 ]?.is_movable
							) }
							onChange={ ( changed, onSaved ) =>
								send(
									zones.map( ( one ) =>
										one.key === changed.key ? changed : one
									),
									page.layout,
									onSaved
								)
							}
							onMove={ ( step ) =>
								send( moveEntry( zones, index, step ) )
							}
						/>
					) ) }
				</div>
				<PagePreview
					title={ __( 'Preview of this page', 'pressylo' ) }
					// Each saved step is another picture.
					url={ `${ page.preview_url }&v=${ page.version }` }
					className="xl:sticky xl:top-18"
				/>
			</div>
			{ opened === 'versions' && (
				<Versions pageKey={ page.page_key } onClose={ close } />
			) }
			{ opened === 'schedule' && (
				<Schedule page={ page } onClose={ close } />
			) }
			{ opened === 'discard' && (
				<Question
					title={ __( 'Throw the draft away?', 'pressylo' ) }
					confirmLabel={ __( 'Throw away', 'pressylo' ) }
					isPending={ discard.isPending }
					error={ discard.error }
					onClose={ close }
					onConfirm={ () =>
						discard.mutate( {
							page_key: page.page_key,
							version: page.version,
						} )
					}
				>
					{ __(
						'The website stays as it is. What you prepared is gone.',
						'pressylo'
					) }
				</Question>
			) }
		</>
	);
}

export default function PlannerScreen() {
	const sectionId = Number( useParams( { strict: false } ).id ?? 0 );
	const pageKey = sectionId ? `section_${ sectionId }` : 'front';
	const page = useAction( getPage, { page_key: pageKey } );
	const sections = useSectionChoices();
	const navigate = useNavigate();
	return (
		<>
			<PageHeader
				title={ __( 'Front page', 'pressylo' ) }
				description={ __(
					'Everything fills itself with the newest articles. You choose only what matters to you.',
					'pressylo'
				) }
				actions={
					<SelectField
						label={ __( 'Page', 'pressylo' ) }
						isLabelHidden
						className="min-w-56"
						value={ String( sectionId ) }
						choices={ [
							{
								value: '0',
								label: __( 'Front page', 'pressylo' ),
							},
							...sections,
						] }
						onChange={ ( id ) =>
							void navigate( {
								to:
									id === '0'
										? '/front-page'
										: `/front-page/sections/${ id }`,
							} )
						}
					/>
				}
			/>
			<Loaded questions={ [ page ] }>
				{ () => (
					<div className="grid gap-4">
						<Planner key={ pageKey } page={ page.data! } />
					</div>
				) }
			</Loaded>
		</>
	);
}
