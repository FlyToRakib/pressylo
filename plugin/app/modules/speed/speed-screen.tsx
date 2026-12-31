/**
 * Whether finished pages are kept, and how to clear them.
 */
import { Loaded, Question } from '@pressylo/app';
import { formatDateTime, useAction, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	Notice,
	PageHeader,
	PasswordField,
	Row,
	TextField,
	showMessage,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ExternalLink } from 'lucide-react';
import { useState } from 'react';
import {
	type Result,
	type Status,
	clearCache,
	connectCdn,
	disconnectCdn,
	getStatus,
	testCache,
} from './speed-actions';

const KEYS_PAGE = 'https://dash.cloudflare.com/profile/api-tokens';

export default function SpeedScreen() {
	const status = useAction( getStatus, {} );
	return (
		<div className="mx-auto max-w-200">
			<PageHeader
				title={ __( 'Speed', 'pressylo' ) }
				description={ __(
					'A cache keeps finished pages, so readers get them at once. After publishing, Pressylo clears exactly the pages that have changed.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ status ] }>
				{ () => (
					<div className="grid gap-4">
						{ status.data!.problems.map( ( problem ) => (
							<Notice key={ problem } tone="warning">
								{ problem }
							</Notice>
						) ) }
						<InUse status={ status.data! } />
						<Card title={ __( 'Pictures', 'pressylo' ) }>
							{ status.data!.pictures.map( ( { work, by } ) => (
								<Row
									key={ work }
									title={
										work === 'late'
											? __(
													'Loads pictures only when readers come near',
													'pressylo'
												)
											: __(
													'Makes pictures smaller',
													'pressylo'
												)
									}
									end={ <Badge>{ by.join( ', ' ) }</Badge> }
								/>
							) ) }
						</Card>
						<CloudflareCard status={ status.data! } />
						<ClearCard />
						<Cleared status={ status.data! } />
					</div>
				) }
			</Loaded>
		</div>
	);
}

/** Also for the setup. */
export function InUse( { status }: { status: Status } ) {
	const [ isAsked, setAsked ] = useState( false );
	const test = useAction( testCache, {}, { isEnabled: isAsked } );
	const caches = [ ...status.plugins, ...status.networks ];
	return (
		<Card
			title={ __( 'Caches in use', 'pressylo' ) }
			action={
				<Button
					isPending={ test.isFetching }
					onPress={ () =>
						isAsked ? void test.refetch() : setAsked( true )
					}
				>
					{ __( 'Test', 'pressylo' ) }
				</Button>
			}
		>
			{ caches.map( ( { key, label } ) => (
				<Row
					key={ key }
					title={ label }
					end={
						<Badge tone="success">
							{ __( 'In use', 'pressylo' ) }
						</Badge>
					}
				/>
			) ) }
			{ ! caches.length && (
				<p className="text-muted">
					{ status.is_litespeed_server
						? __(
								'None. Your server is a LiteSpeed server: the free plugin LiteSpeed Cache works best here. Pressylo needs no settings for it.',
								'pressylo'
							)
						: __(
								'None. The website works, but it is slower when many readers come at once. Connect Cloudflare on the page “Speed”, or install one of these free plugins: WP Super Cache, WP Fastest Cache, WP-Optimize or W3 Total Cache.',
								'pressylo'
							) }
				</p>
			) }
			{ test.error && (
				<Notice tone="danger">{ test.error.message }</Notice>
			) }
			{ test.data && <TestResult result={ test.data } /> }
		</Card>
	);
}

function TestResult( { result }: { result: Result } ) {
	const isKept = result.network === 'kept' || result.server === 'kept';
	return (
		<div className="mt-3 grid gap-2">
			<Notice tone={ isKept ? 'success' : 'warning' }>
				{ isKept
					? sprintf(
							/* translators: %d: number of milliseconds. */
							__(
								'It works. The front page came out of the cache in %d ms.',
								'pressylo'
							),
							result.milliseconds
						)
					: sprintf(
							/* translators: %d: number of milliseconds. */
							__(
								'The front page was made anew, in %d ms. No cache has kept it.',
								'pressylo'
							),
							result.milliseconds
						) }
			</Notice>
			{ ! result.is_newsroom_private && (
				<Notice tone="danger">
					{ __(
						'A cache keeps pages of the Newsroom. Switch this cache off now and ask your hosting company.',
						'pressylo'
					) }
				</Notice>
			) }
		</div>
	);
}

function CloudflareCard( { status }: { status: Status } ) {
	const { cloudflare } = status;
	const [ key, setKey ] = useState( '' );
	const [ isAsking, setAsking ] = useState( false );
	const connect = useChange( connectCdn, {
		onFinished: () => {
			setKey( '' );
			showMessage( __( 'Cloudflare is connected.', 'pressylo' ) );
		},
	} );
	const disconnect = useChange( disconnectCdn, {
		onFinished: () => setAsking( false ),
	} );
	if ( cloudflare ) {
		return (
			<Card
				title="Cloudflare"
				action={
					<Button onPress={ () => setAsking( true ) }>
						{ __( 'Disconnect', 'pressylo' ) }
					</Button>
				}
			>
				<Row
					title={ cloudflare.domain }
					end={
						<Badge tone="success">
							{ __( 'Connected', 'pressylo' ) }
						</Badge>
					}
				>
					{ sprintf(
						/* translators: %s: last four signs of a key. */
						__( 'Key ends in %s', 'pressylo' ),
						cloudflare.key_end
					) }
				</Row>
				{ ! cloudflare.has_rules && (
					<div className="mt-3 grid gap-3">
						<Notice tone="warning">
							{ __(
								'The key may not set rules. Set these two at Cloudflare under "Caching", "Cache Rules", in this order. The first: eligible for cache, use the cache-control header if present, bypass if not. The second: bypass cache.',
								'pressylo'
							) }
						</Notice>
						<Rules status={ status } />
					</div>
				) }
				{ isAsking && (
					<Question
						title={ __( 'Disconnect Cloudflare?', 'pressylo' ) }
						confirmLabel={ __( 'Disconnect', 'pressylo' ) }
						isPending={ disconnect.isPending }
						error={ disconnect.error }
						onClose={ () => setAsking( false ) }
						onConfirm={ () => disconnect.mutate( {} ) }
					>
						{ __(
							'Our two rules are removed and the key is forgotten. The website goes on, but slower.',
							'pressylo'
						) }
					</Question>
				) }
			</Card>
		);
	}
	return (
		<Card title="Cloudflare">
			<div className="grid gap-4">
				<p>
					{ status.is_behind_cloudflare
						? __(
								'Your website already runs through Cloudflare. Connect it, and it also keeps your pages in many cities. The free plan is enough.',
								'pressylo'
							)
						: __(
								'Cloudflare keeps your pages in many cities of the world. The free plan is enough. Your domain must run through Cloudflare first; your hosting company can help.',
								'pressylo'
							) }
				</p>
				<p>
					{ __(
						'Make a key with these rights for your domain only: Zone, Read. Cache Purge, Purge. Cache Rules, Edit.',
						'pressylo'
					) }
				</p>
				<KeyPicture />
				<a
					href={ KEYS_PAGE }
					target="_blank"
					rel="noreferrer"
					className="inline-flex items-center gap-1.5 justify-self-start font-semibold text-brand underline-offset-4 hover:underline"
				>
					{ __( 'Make a key (new tab)', 'pressylo' ) }
					<ExternalLink aria-hidden size={ 16 } />
				</a>
				<PasswordField
					label={ __( 'Key', 'pressylo' ) }
					value={ key }
					maxLength={ 200 }
					autoComplete="off"
					error={ connect.error?.message }
					onChange={ setKey }
				/>
				<details>
					<summary className="cursor-pointer font-semibold">
						{ __( 'What is set at Cloudflare', 'pressylo' ) }
					</summary>
					<div className="mt-3">
						<Rules status={ status } />
					</div>
				</details>
				<Button
					kind="main"
					className="justify-self-start"
					isDisabled={ ! key.trim() }
					isPending={ connect.isPending }
					onPress={ () => connect.mutate( { api_token: key } ) }
				>
					{ __( 'Connect', 'pressylo' ) }
				</Button>
			</div>
		</Card>
	);
}

/** The form at Cloudflare as it must look, so nobody has to guess. */
function KeyPicture() {
	const rights = [
		[ 'Zone', 'Zone', 'Read' ],
		[ 'Zone', 'Cache Purge', 'Purge' ],
		[ 'Zone', 'Cache Rules', 'Edit' ],
	];
	const field = 'rounded-sm border border-line bg-card px-2 py-1 text-[13px]';
	const line = ( words: string[] ) => (
		<div key={ words.join() } className="grid grid-cols-3 gap-2">
			{ words.map( ( word, index ) => (
				<span key={ index } className={ field }>
					{ word }
				</span>
			) ) }
		</div>
	);
	return (
		<figure
			lang="en"
			dir="ltr"
			className="grid max-w-120 gap-2 rounded-md border border-line bg-sunken p-4"
		>
			<strong>Create Custom Token</strong>
			<span className="text-[13px]">Permissions</span>
			{ rights.map( line ) }
			<span className="text-[13px]">Zone Resources</span>
			{ line( [ 'Include', 'Specific zone', window.location.hostname ] ) }
			<span className="justify-self-end rounded-sm bg-card px-3 py-1 text-[13px] font-semibold">
				Continue to summary
			</span>
		</figure>
	);
}

function Rules( { status }: { status: Status } ) {
	return (
		<ol className="grid gap-3">
			{ status.rules.map( ( { description, expression } ) => (
				<li key={ description }>
					<p>{ description }</p>
					<code className="block text-[13px] break-all text-muted">
						{ expression }
					</code>
				</li>
			) ) }
		</ol>
	);
}

function ClearCard() {
	const [ url, setUrl ] = useState( '' );
	const clear = useChange( clearCache, {
		onFinished: () => {
			setUrl( '' );
			showMessage(
				__( 'Cleared. Readers get new pages now.', 'pressylo' )
			);
		},
	} );
	return (
		<Card title={ __( 'Clear by hand', 'pressylo' ) }>
			<div className="grid gap-4">
				<TextField
					label={ __( 'Address of a page', 'pressylo' ) }
					help={ __(
						'Empty: every page. This is rarely needed.',
						'pressylo'
					) }
					type="url"
					value={ url }
					maxLength={ 500 }
					error={ clear.error?.message }
					onChange={ setUrl }
				/>
				<Button
					className="justify-self-start"
					isPending={ clear.isPending }
					onPress={ () => clear.mutate( url ? { url } : {} ) }
				>
					{ url
						? __( 'Clear', 'pressylo' )
						: __( 'Clear every page', 'pressylo' ) }
				</Button>
			</div>
		</Card>
	);
}

function Cleared( { status }: { status: Status } ) {
	if ( ! status.cleared.length ) {
		return null;
	}
	return (
		<Card title={ __( 'Cleared last', 'pressylo' ) }>
			{ status.cleared.map( ( entry, index ) => (
				<Row
					key={ index }
					title={
						entry.is_all
							? __( 'Every page', 'pressylo' )
							: sprintf(
									/* translators: %d: number of pages. */
									_n(
										'%d page',
										'%d pages',
										entry.page_count,
										'pressylo'
									),
									entry.page_count
								)
					}
					end={
						<>
							{ entry.network === 'waiting' && (
								<Badge>{ __( 'Waiting', 'pressylo' ) }</Badge>
							) }
							{ entry.network === 'failed' && (
								<Badge tone="danger">
									{ __( 'Failed', 'pressylo' ) }
								</Badge>
							) }
						</>
					}
				>
					<p>{ formatDateTime( entry.cleared_at ) }</p>
					{ entry.address && (
						<p className="break-all">{ entry.address }</p>
					) }
				</Row>
			) ) }
		</Card>
	);
}
