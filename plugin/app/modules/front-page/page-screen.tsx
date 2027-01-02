/**
 * Writes one page. The same editor as for articles, without the steps of the
 * newsroom.
 */
import { Loaded, Question, useLeaveWarning, WebsiteLink } from '@pressylo/app';
import { ActionError, getStart, useAction, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	Dialog,
	IconButton,
	Notice,
	reloadPage,
	SelectField,
	showError,
	showMessage,
	Skeleton,
	TextField,
	useScreenWidth,
} from '@pressylo/ui';
import { Link, useNavigate, useParams } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { ArrowLeft, PanelRight, Trash2 } from 'lucide-react';
import { type ReactNode, useEffect, useState } from 'react';
import { hasBlockEditor } from '../articles/block-editor';
import { WritingArea } from '../articles/writing-area';
import {
	getSitePage,
	listPages,
	type PageChanges,
	publishSitePage,
	type SitePage,
	trashPage,
	updatePage,
} from './page-actions';

/** The text is written as code only when it is sent. */
type Waiting = Omit< PageChanges, 'content' > & { content?: () => string };

function PageEditor( { page: first }: { page: SitePage } ) {
	const [ page, setPage ] = useState( first );
	const [ waiting, setWaiting ] = useState< Waiting >( {} );
	const [ opened, setOpened ] = useState< 'panel' | 'trash' | '' >( '' );
	const isWide = useScreenWidth( 1100 );
	const navigate = useNavigate();
	const pages = useAction( listPages, {} );
	const save = useChange( updatePage );
	const publish = useChange( publishSitePage );
	const trash = useChange( trashPage );
	const isPublic = page.status === 'publish';
	const isChanged = Object.keys( waiting ).length > 0;
	const isPending = save.isPending || publish.isPending;
	useLeaveWarning( isChanged && ! trash.isSuccess );
	const change = ( changes: Waiting ) =>
		setWaiting( ( old ) => ( { ...old, ...changes } ) );
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const send = async () => {
		if ( ! isChanged ) {
			return page;
		}
		const { content, ...others } = waiting;
		const saved = await save.mutateAsync( {
			page_id: page.id,
			version: page.version,
			...others,
			...( content && { content: content() } ),
		} );
		// What was typed meanwhile waits for the next time.
		setWaiting( ( now ) =>
			Object.fromEntries(
				Object.entries( now ).filter(
					( [ name, value ] ) =>
						value !== waiting[ name as keyof Waiting ]
				)
			)
		);
		setPage( saved );
		return saved;
	};
	const saveOnly = () =>
		send().then(
			() =>
				showMessage(
					isPublic
						? __( 'The website shows the new text.', 'pressylo' )
						: __( 'Saved.', 'pressylo' )
				),
			showError
		);
	const publishNow = () =>
		send()
			.then( ( { id, version } ) =>
				publish.mutateAsync( { page_id: id, version } )
			)
			.then( ( published ) => {
				setPage( published );
				showMessage( __( 'The page is on the website.', 'pressylo' ) );
			} )
			.catch( showError );
	const settings = (
		<div className="grid gap-4 p-4">
			<TextField
				label={ __( 'Address', 'pressylo' ) }
				help={ page.url }
				value={ waiting.slug ?? page.slug }
				maxLength={ 190 }
				error={ errors.slug }
				onChange={ ( slug ) => change( { slug } ) }
			/>
			<SelectField
				label={ __( 'Belongs to', 'pressylo' ) }
				value={ String( waiting.parent_id ?? page.parent_id ) }
				error={ errors.parent_id }
				choices={ [
					{ value: '0', label: __( 'No other page', 'pressylo' ) },
					...( pages.data?.items ?? [] )
						.filter( ( { id } ) => id !== page.id )
						.map( ( { id, title } ) => ( {
							value: String( id ),
							label: title || __( 'Without a title', 'pressylo' ),
						} ) ),
				] }
				onChange={ ( id ) => change( { parent_id: Number( id ) } ) }
			/>
			<Button
				kind="danger"
				icon={ Trash2 }
				onPress={ () => setOpened( 'trash' ) }
			>
				{ __( 'Move to the trash', 'pressylo' ) }
			</Button>
		</div>
	);
	const panelName = __( 'Settings of the page', 'pressylo' );
	const showPanel = ( block: ReactNode ) =>
		isWide ? (
			<aside
				aria-label={ panelName }
				className="w-80 shrink-0 overflow-y-auto border-s border-line bg-card"
			>
				{ settings }
				<div className="border-t border-line">{ block }</div>
			</aside>
		) : (
			<Dialog
				kind="drawer"
				title={ panelName }
				isOpen={ opened === 'panel' }
				onClose={ () => setOpened( '' ) }
			>
				<div className="-mx-5 -my-4">
					{ settings }
					<div className="border-t border-line">{ block }</div>
				</div>
			</Dialog>
		);
	return (
		<div className="-m-4 flex h-[calc(100dvh-3.5rem)] flex-col max-md:h-[calc(100dvh-7rem)] md:-m-6">
			<header className="flex min-h-14 flex-wrap items-center gap-2 border-b border-line bg-card px-3 py-2">
				<Link
					to="/pages"
					aria-label={ __( 'To all pages', 'pressylo' ) }
					className="grid size-11 place-items-center rounded-md text-muted hover:bg-sunken md:size-9"
				>
					<ArrowLeft
						size={ 18 }
						aria-hidden
						className="rtl:rotate-180"
					/>
				</Link>
				<h1 className="sr-only">
					{ page.title || __( 'Without a title', 'pressylo' ) }
				</h1>
				<Badge tone={ isPublic ? 'success' : 'neutral' }>
					{ isPublic
						? __( 'On the website', 'pressylo' )
						: __( 'Draft', 'pressylo' ) }
				</Badge>
				<span role="status" className="text-[13px] text-muted">
					{ isChanged && __( 'Not saved yet', 'pressylo' ) }
				</span>
				<div className="ms-auto flex items-center gap-1.5">
					<WebsiteLink
						url={ isPublic ? page.url : page.preview_url }
					/>
					{ ! isWide && (
						<IconButton
							icon={ PanelRight }
							label={ panelName }
							onPress={ () => setOpened( 'panel' ) }
						/>
					) }
					<Button
						kind={ isPublic ? 'main' : 'normal' }
						isDisabled={ ! isChanged }
						isPending={ save.isPending }
						onPress={ () => void saveOnly() }
					>
						{ isPublic
							? __( 'Update', 'pressylo' )
							: __( 'Save', 'pressylo' ) }
					</Button>
					{ ! isPublic && (
						<Button
							kind="main"
							isPending={ isPending }
							onPress={ () => void publishNow() }
						>
							{ __( 'Publish', 'pressylo' ) }
						</Button>
					) }
				</div>
			</header>
			{ save.error && (
				<div className="p-3">
					<Notice tone="danger">{ save.error.message }</Notice>
				</div>
			) }
			<div className="flex min-h-0 flex-1">
				<WritingArea
					article={ {
						headline: first.title,
						content: first.content,
					} }
					isDisabled={ false }
					onChange={ ( { headline, content } ) =>
						change( {
							...( headline !== undefined && {
								title: headline,
							} ),
							...( content && { content } ),
						} )
					}
				>
					{ showPanel }
				</WritingArea>
			</div>
			{ opened === 'trash' && (
				<Question
					title={ __( 'Move this page to the trash?', 'pressylo' ) }
					confirmLabel={ __( 'Move to the trash', 'pressylo' ) }
					isPending={ trash.isPending }
					error={ trash.error }
					onClose={ () => setOpened( '' ) }
					onConfirm={ () =>
						trash.mutate(
							{ page_id: page.id, version: page.version },
							{
								onSuccess: () =>
									void navigate( {
										to: '/pages',
										ignoreBlocker: true,
									} ),
							}
						)
					}
				>
					{ __(
						'Readers do not see it any more. WordPress keeps it for 30 days.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}

export default function PageScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const isReady = hasBlockEditor();
	const isOwnPage = getStart().page_path === `pages/${ id }`;
	const page = useAction(
		getSitePage,
		{ page_id: id },
		{ isEnabled: isReady || isOwnPage }
	);
	useEffect( () => {
		// The editor of WordPress comes with the page of the article.
		if ( ! isReady && ! isOwnPage ) {
			reloadPage();
		}
	}, [ isReady, isOwnPage ] );
	if ( ! isReady && ! isOwnPage ) {
		return <Skeleton lines={ 8 } />;
	}
	return (
		<Loaded questions={ [ page ] }>
			{ () =>
				// The editor begins with the newest text, not with the one from the last visit.
				page.isFetchedAfterMount ? (
					<PageEditor key={ id } page={ page.data! } />
				) : (
					<Skeleton lines={ 8 } />
				)
			}
		</Loaded>
	);
}
