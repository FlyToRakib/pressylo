import { canOpen, commands, navItems, usePreferences } from '@pressylo/app';
import {
	defineAction,
	getStart,
	leaveNewsroom,
	queryClient,
	useChange,
} from '@pressylo/data';
import {
	Avatar,
	getInitials,
	Button,
	getButtonClasses,
	IconButton,
	Menu,
	showError,
} from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import {
	Bell,
	CircleQuestionMark,
	ExternalLink,
	Keyboard,
	LogOut,
	Moon,
	Plus,
	Search,
	Settings2,
	Sun,
	SunMoon,
	UserRound,
} from 'lucide-react';
import { lazy, Suspense, useState } from 'react';
import { Button as AriaButton } from 'react-aria-components';
import type { Layer } from './frame';
import { getNewCommands } from './shortcuts';

const endSession = defineAction( 'accounts.end_own_session', 'POST' );
const NotificationPanel = lazy(
	() =>
		import( /* webpackChunkName: "notifications" */ './notification-panel' )
);

function useSignOut() {
	const end = useChange( endSession, { onFinished: leaveNewsroom } );
	return () => end.mutate( { session: 'current' }, { onError: showError } );
}

function ProfileMenu( { onOpen }: { onOpen: ( layer: Layer ) => void } ) {
	const {
		account,
		role_labels: labels,
		admin_url: adminUrl,
		website_url: websiteUrl,
	} = getStart();
	const navigate = useNavigate();
	const signOut = useSignOut();
	// Only there for people who may open a page of the settings.
	const settings = navItems
		.getAll()
		.find( ( { key } ) => key === 'settings' );
	return (
		<Menu
			label={ __( 'Your menu', 'pressylo' ) }
			trigger={
				<AriaButton
					// With the letters that are seen, for control by voice.
					aria-label={ sprintf(
						/* translators: %s: first letters of the name. */
						__( 'Your menu, %s', 'pressylo' ),
						getInitials( account.display_name )
					) }
					className="shrink-0 rounded-full"
				>
					<Avatar name={ account.display_name } />
				</AriaButton>
			}
			header={
				<>
					<div className="font-semibold">
						{ account.display_name }
					</div>
					<div className="text-[13px] text-muted">
						{ account.roles
							.map( ( role ) => labels[ role ] ?? role )
							.join( ', ' ) }
					</div>
				</>
			}
			items={ [
				{
					key: 'account',
					label: __( 'My account', 'pressylo' ),
					icon: UserRound,
					onSelect: () => void navigate( { to: '/my-account' } ),
				},
				...( settings
					? [
							{
								key: settings.key,
								label: settings.label,
								icon: settings.icon,
								onSelect: () =>
									void navigate( { to: settings.to } ),
							},
						]
					: [] ),
				{
					key: 'website',
					label: __( 'View site', 'pressylo' ),
					icon: ExternalLink,
					onSelect: () =>
						void window.open( websiteUrl, '_blank', 'noopener' ),
				},
				{
					key: 'shortcuts',
					label: __( 'Keyboard shortcuts', 'pressylo' ),
					icon: Keyboard,
					onSelect: () => onOpen( 'shortcuts' ),
				},
				...( adminUrl
					? [
							{
								key: 'wordpress',
								label: __( 'WordPress admin', 'pressylo' ),
								icon: Settings2,
								startsGroup: true,
								onSelect: () =>
									window.location.assign( adminUrl ),
							},
						]
					: [] ),
				{
					key: 'sign-out',
					label: __( 'Sign out', 'pressylo' ),
					icon: LogOut,
					startsGroup: ! adminUrl,
					onSelect: signOut,
				},
			] }
		/>
	);
}

function ThemeMenu() {
	const { preferences, change } = usePreferences();
	const choices = [
		{ key: 'light', label: __( 'Light', 'pressylo' ), icon: Sun },
		{ key: 'dark', label: __( 'Dark', 'pressylo' ), icon: Moon },
		{
			key: 'system',
			label: __( 'Like the device', 'pressylo' ),
			icon: SunMoon,
		},
	] as const;
	return (
		<Menu
			label={ __( 'Light or dark', 'pressylo' ) }
			trigger={
				<IconButton
					icon={
						choices.find(
							( { key } ) => key === preferences.color_mode
						)!.icon
					}
					label={ __( 'Light or dark', 'pressylo' ) }
				/>
			}
			items={ choices.map( ( choice ) => ( {
				...choice,
				isChecked: choice.key === preferences.color_mode,
				onSelect: () => change( { color_mode: choice.key } ),
			} ) ) }
		/>
	);
}

function NotificationBell( { unreadCount }: { unreadCount: number } ) {
	const [ isOpen, setOpen ] = useState( false );
	return (
		<>
			<IconButton
				icon={ Bell }
				label={ __( 'Notifications', 'pressylo' ) }
				count={ unreadCount }
				onPress={ () => {
					void queryClient.invalidateQueries( {
						queryKey: [ 'platform', 'platform.list_notifications' ],
					} );
					setOpen( true );
				} }
			/>
			{ isOpen && (
				<Suspense>
					<NotificationPanel
						unreadCount={ unreadCount }
						onClose={ () => setOpen( false ) }
					/>
				</Suspense>
			) }
		</>
	);
}

export function PageTop( {
	unreadCount,
	onOpen,
}: {
	unreadCount: number;
	onOpen: ( layer: Layer ) => void;
} ) {
	const navigate = useNavigate();
	const newCommands = getNewCommands();
	const urgent = commands
		.getAll()
		.filter( ( command ) => command.isUrgent && canOpen( command ) );
	return (
		<header className="sticky top-0 z-20 flex h-14 items-center gap-2 border-b border-line bg-card px-3 md:px-6">
			<button
				type="button"
				onClick={ () => onOpen( 'search' ) }
				className="me-auto flex h-11 min-w-0 flex-1 items-center gap-2 rounded-md border border-line px-3 text-subtle hover:border-line-strong sm:max-w-95 md:h-9"
			>
				<Search size={ 16 } aria-hidden className="shrink-0" />
				<span className="truncate">
					{ __( 'Search or jump to…', 'pressylo' ) }
				</span>
				<kbd
					aria-hidden
					className="ms-auto hidden rounded-sm border border-line px-1.5 font-mono text-xs md:inline"
				>
					Ctrl K
				</kbd>
			</button>
			<a
				href={ getStart().website_url }
				target="_blank"
				rel="noreferrer"
				className={ `${ getButtonClasses( 'quiet' ) } max-lg:hidden` }
			>
				<ExternalLink size={ 16 } aria-hidden />
				{ __( 'View site', 'pressylo' ) }
			</a>
			{ urgent.map( ( { key, label, icon: Icon, to } ) => (
				<Link
					key={ key }
					to={ to as never }
					aria-label={ label }
					className={ getButtonClasses( 'danger' ) }
				>
					<Icon size={ 16 } aria-hidden />
					<span className="hidden lg:inline">{ label }</span>
				</Link>
			) ) }
			{ newCommands.length > 0 && (
				<Menu
					label={ __( 'Add something new', 'pressylo' ) }
					trigger={
						<Button
							kind="main"
							icon={ Plus }
							aria-label={ __( 'New', 'pressylo' ) }
						>
							<span className="hidden sm:inline">
								{ __( 'New', 'pressylo' ) }
							</span>
						</Button>
					}
					items={ newCommands.map( ( { key, label, icon, to } ) => ( {
						key,
						label,
						icon,
						onSelect: () => void navigate( { to } ),
					} ) ) }
				/>
			) }
			<IconButton
				icon={ CircleQuestionMark }
				label={ __( 'Help for this page', 'pressylo' ) }
				onPress={ () => onOpen( 'help' ) }
			/>
			<NotificationBell unreadCount={ unreadCount } />
			<span className="hidden sm:contents">
				<ThemeMenu />
			</span>
			<ProfileMenu onOpen={ onOpen } />
		</header>
	);
}
