/**
 * Writes a live blog: the form at the top, all entries below it.
 */
import {
	Loaded,
	Question,
	RecordHistory,
	useOpened,
	WebsiteLink,
} from '@pressylo/app';
import {
	formatDateTime,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	Dialog,
	EmptyState,
	getButtonClasses,
	IconButton,
	Menu,
	Notice,
	PageHeader,
	showError,
	showMessage,
} from '@pressylo/ui';
import { Link, useParams } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Ellipsis, Radio } from 'lucide-react';
import { useState } from 'react';
import {
	endLiveBlog,
	listUpdates,
	type LiveBlog,
	type LiveUpdate,
	pinUpdate,
	publishUpdate,
	removeUpdate,
	startLiveBlog,
	updateUpdate,
} from './live-blog-actions';
import { UpdateForm } from './update-form';

/** Colleagues write in the same live blog. */
const INTERVAL = 15_000;

const readText = ( html: string ) =>
	new window.DOMParser().parseFromString( html, 'text/html' ).body
		.textContent ?? '';

/** The entry as it was opened: meanwhile a colleague can change it. */
function ChangeDialog( {
	update,
	onClose,
}: {
	update: LiveUpdate;
	onClose: () => void;
} ) {
	const first = useOpened( update );
	const change = useChange( updateUpdate, { onFinished: onClose } );
	return (
		<Dialog
			title={ __( 'Change the entry', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<UpdateForm
				first={ first }
				label={ __( 'Save', 'pressylo' ) }
				isPending={ change.isPending }
				error={ change.error }
				onSend={ ( values ) =>
					change.mutate( {
						live_update_id: first.id,
						version: first.version,
						...values,
					} )
				}
			/>
		</Dialog>
	);
}

function Entry( { update }: { update: LiveUpdate } ) {
	const [ opened, setOpened ] = useState< 'change' | 'remove' | null >(
		null
	);
	const close = () => setOpened( null );
	const pin = useChange( pinUpdate );
	const remove = useChange( removeUpdate, { onFinished: close } );
	const target = { live_update_id: update.id, version: update.version };
	const name = update.headline || readText( update.body ).slice( 0, 80 );
	const menuLabel = sprintf(
		/* translators: %s: beginning of an entry. */
		__( 'Actions for %s', 'pressylo' ),
		name || formatDateTime( update.published_at )
	);
	return (
		<Card>
			<article aria-label={ name } className="flex items-start gap-3">
				<div className="grid min-w-0 flex-1 gap-1.5">
					<div className="flex flex-wrap items-center gap-2 text-[13px] text-muted">
						{ formatDateTime( update.published_at ) }
						{ update.author_name && (
							<span>{ update.author_name }</span>
						) }
						{ update.is_pinned && (
							<Badge tone="info">
								{ __( 'Pinned', 'pressylo' ) }
							</Badge>
						) }
						{ update.is_key_moment && (
							<Badge tone="success">
								{ __( 'Key moment', 'pressylo' ) }
							</Badge>
						) }
					</div>
					{ update.headline && (
						<h3 className="font-semibold break-words">
							{ update.headline }
						</h3>
					) }
					<p className="break-words whitespace-pre-line">
						{ readText( update.body ) }
					</p>
					{ update.image_url && (
						<img
							src={ update.image_url }
							alt=""
							loading="lazy"
							className="max-h-40 rounded-md"
						/>
					) }
					{ update.video_url && (
						<a
							href={ update.video_url }
							target="_blank"
							rel="noreferrer"
							className="break-all text-accent-text underline"
						>
							{ update.video_url }
						</a>
					) }
				</div>
				<Menu
					label={ menuLabel }
					trigger={
						<IconButton icon={ Ellipsis } label={ menuLabel } />
					}
					items={ [
						{
							key: 'pin',
							label: update.is_pinned
								? __( 'Do not keep at the top', 'pressylo' )
								: __( 'Keep at the top', 'pressylo' ),
							onSelect: () =>
								pin.mutate(
									{
										...target,
										is_pinned: ! update.is_pinned,
									},
									{ onError: showError }
								),
						},
						{
							key: 'change',
							label: __( 'Change', 'pressylo' ),
							onSelect: () => setOpened( 'change' ),
						},
						{
							key: 'remove',
							label: __( 'Remove', 'pressylo' ),
							isDanger: true,
							startsGroup: true,
							onSelect: () => setOpened( 'remove' ),
						},
					] }
				/>
			</article>
			{ opened === 'change' && (
				<ChangeDialog update={ update } onClose={ close } />
			) }
			{ opened === 'remove' && (
				<Question
					title={ __( 'Remove this entry?', 'pressylo' ) }
					confirmLabel={ __( 'Remove', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ close }
					onConfirm={ () => remove.mutate( target ) }
				>
					{ __(
						'It disappears for readers within seconds.',
						'pressylo'
					) }
				</Question>
			) }
		</Card>
	);
}

function StateCard( { blog }: { blog: LiveBlog } ) {
	const [ isEnding, setEnding ] = useState( false );
	const start = useChange( startLiveBlog );
	const end = useChange( endLiveBlog, {
		onFinished: () => setEnding( false ),
	} );
	const input = { article_id: blog.article_id };
	return (
		<div className="flex flex-wrap items-center gap-2">
			{ blog.status === 'live' && (
				<Badge tone="danger">{ __( 'Live', 'pressylo' ) }</Badge>
			) }
			{ blog.status === 'ended' && (
				<Badge>{ __( 'Ended', 'pressylo' ) }</Badge>
			) }
			{ blog.status === 'upcoming' && (
				<Badge tone="info">
					{ __( 'Begins with the first entry', 'pressylo' ) }
				</Badge>
			) }
			<span className="text-muted">
				{ sprintf(
					/* translators: %s: number of entries. */
					_n( '%s entry', '%s entries', blog.count, 'pressylo' ),
					formatNumber( blog.count )
				) }
			</span>
			<span className="ms-auto flex flex-wrap gap-2">
				{ blog.is_public && <WebsiteLink url={ blog.url } /> }
				<Link
					to={ `/articles/${ blog.article_id }` }
					className={ getButtonClasses() }
				>
					{ __( 'Open the article', 'pressylo' ) }
				</Link>
				{ blog.status === 'live' ? (
					<Button kind="danger" onPress={ () => setEnding( true ) }>
						{ __( 'End', 'pressylo' ) }
					</Button>
				) : (
					<Button
						isPending={ start.isPending }
						onPress={ () =>
							start.mutate( input, { onError: showError } )
						}
					>
						{ blog.status === 'ended'
							? __( 'Start again', 'pressylo' )
							: __( 'Start now', 'pressylo' ) }
					</Button>
				) }
			</span>
			{ isEnding && (
				<Question
					title={ __( 'End the live blog?', 'pressylo' ) }
					confirmLabel={ __( 'End', 'pressylo' ) }
					isPending={ end.isPending }
					error={ end.error }
					onClose={ () => setEnding( false ) }
					onConfirm={ () => end.mutate( input ) }
				>
					{ __(
						'It stays as a normal article with all entries. You can start it again.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}

export default function LiveBlogScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const [ offset, setOffset ] = useState( 0 );
	const blog = useAction(
		listUpdates,
		{ article_id: id, offset },
		{ interval: INTERVAL, keepsOld: true }
	);
	const publish = useChange( publishUpdate, {
		onFinished: () =>
			showMessage(
				blog.data?.is_public
					? __( 'Readers have the new entry.', 'pressylo' )
					: __( 'The entry is saved.', 'pressylo' )
			),
	} );
	return (
		<Loaded questions={ [ blog ] }>
			{ () => {
				const { headline, status, updates, count } = blog.data!;
				const isPublic = blog.data!.is_public;
				return (
					<>
						<PageHeader
							title={ headline || __( 'Live blog', 'pressylo' ) }
							history={
								<RecordHistory
									type="live_blog"
									id={ id }
									permission="manage_live_blogs"
								/>
							}
						/>
						<div className="grid gap-4">
							<StateCard blog={ blog.data! } />
							{ ! isPublic && (
								<Notice>
									{ __(
										'The article is not published yet. You can already write, readers see it later.',
										'pressylo'
									) }
								</Notice>
							) }
							{ status !== 'ended' && (
								<Card title={ __( 'New entry', 'pressylo' ) }>
									<UpdateForm
										label={ __( 'Publish', 'pressylo' ) }
										isPending={ publish.isPending }
										error={ publish.error }
										onSend={ ( values, onSent ) =>
											publish.mutate(
												{ article_id: id, ...values },
												{
													onSuccess: () => {
														setOffset( 0 );
														onSent();
													},
												}
											)
										}
									/>
								</Card>
							) }
							{ ! updates.length && (
								<EmptyState
									icon={ Radio }
									title={ __( 'No entries yet', 'pressylo' ) }
								>
									{ __(
										'The first one starts the live blog.',
										'pressylo'
									) }
								</EmptyState>
							) }
							{ updates.map( ( update ) => (
								<Entry key={ update.id } update={ update } />
							) ) }
							<div className="flex gap-2">
								{ offset > 0 && (
									<Button
										onPress={ () =>
											setOffset( offset - 50 )
										}
									>
										{ __( 'Newer', 'pressylo' ) }
									</Button>
								) }
								{ count > offset + updates.length && (
									<Button
										onPress={ () =>
											setOffset( offset + 50 )
										}
									>
										{ __( 'Older', 'pressylo' ) }
									</Button>
								) }
							</div>
						</div>
					</>
				);
			} }
		</Loaded>
	);
}
