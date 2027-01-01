/**
 * Messages for the person, on the page and in the panel of the bell.
 */
import {
	formatNumber,
	formatTimeAgo,
	type ListItem,
	useChange,
	useListAction,
} from '@pressylo/data';
import {
	Button,
	EmptyState,
	ErrorState,
	joinClasses,
	showError,
	Skeleton,
} from '@pressylo/ui';
import { getLinkTo } from '@pressylo/app';
import { useNavigate } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { BellRing } from 'lucide-react';
import { listNotifications, markRead } from './notification-actions';

type Item = ListItem< 'platform.list_notifications' >;

function NotificationRow( {
	item,
	onOpen,
}: {
	item: Item;
	onOpen: ( item: Item ) => void;
} ) {
	return (
		<li className="border-b border-line last:border-b-0">
			<button
				type="button"
				onClick={ () => onOpen( item ) }
				className="flex w-full items-start gap-3 px-5 py-3 text-start hover:bg-sunken"
			>
				<span
					className={ joinClasses(
						'mt-1.5 size-2 shrink-0 rounded-full',
						! item.is_read && 'bg-accent'
					) }
				/>
				<span className="min-w-0 flex-1">
					<span
						className={ joinClasses(
							'block',
							! item.is_read && 'font-semibold'
						) }
					>
						{ ! item.is_read && (
							<span className="sr-only">
								{ __( 'New:', 'pressylo' ) }{ ' ' }
							</span>
						) }
						{ item.title }
						{ item.ids.length > 1 && (
							<span className="ms-2 rounded-full bg-sunken px-2 text-[13px] font-semibold text-muted">
								<span aria-hidden="true">
									{ formatNumber( item.ids.length ) }
								</span>
								<span className="sr-only">
									{ sprintf(
										/* translators: %s: number of messages about the same thing. */
										__( '%s messages', 'pressylo' ),
										formatNumber( item.ids.length )
									) }
								</span>
							</span>
						) }
					</span>
					<span className="block break-words whitespace-pre-line text-muted">
						{ item.text }
					</span>
					<time
						dateTime={ item.created_at }
						className="block text-[13px] text-muted"
					>
						{ formatTimeAgo( item.created_at ) }
					</time>
				</span>
			</button>
		</li>
	);
}

/** Marks everything as read. */
export function MarkAllButton( { isDisabled }: { isDisabled?: boolean } ) {
	const mark = useChange( markRead );
	return (
		<Button
			isPending={ mark.isPending }
			isDisabled={ isDisabled ?? false }
			onPress={ () => mark.mutate( {}, { onError: showError } ) }
		>
			{ __( 'Mark all as read', 'pressylo' ) }
		</Button>
	);
}

export function NotificationList( {
	isUnreadOnly = false,
	onLeave,
}: {
	isUnreadOnly?: boolean;
	/** Called before another page opens. */
	onLeave?: () => void;
} ) {
	const navigate = useNavigate();
	const mark = useChange( markRead );
	const list = useListAction( listNotifications, {
		is_unread_only: isUnreadOnly,
	} );
	if ( list.isPending ) {
		return <Skeleton lines={ 6 } />;
	}
	if ( list.isError ) {
		return (
			<ErrorState
				error={ list.error }
				onRetry={ () => void list.refetch() }
			/>
		);
	}
	const items = list.data.pages.flatMap( ( page ) => page.items );
	if ( ! items.length ) {
		return (
			<EmptyState
				icon={ BellRing }
				title={ __( 'You have seen everything', 'pressylo' ) }
			>
				{ __( 'New messages for you appear here.', 'pressylo' ) }
			</EmptyState>
		);
	}
	const open = ( item: Item ) => {
		if ( ! item.is_read ) {
			// The page opens at once. An error would only be in the way.
			mark.mutate( { ids: item.ids } );
		}
		if ( item.path.includes( '://' ) ) {
			window.location.assign( item.path );
		} else if ( item.path ) {
			onLeave?.();
			void navigate( getLinkTo( item.path ) );
		}
	};
	return (
		<>
			<ul>
				{ items.map( ( item ) => (
					<NotificationRow
						key={ item.ids[ 0 ] }
						item={ item }
						onOpen={ open }
					/>
				) ) }
			</ul>
			{ list.hasNextPage && (
				<div className="p-3 text-center">
					<Button
						isPending={ list.isFetchingNextPage }
						onPress={ () => void list.fetchNextPage() }
					>
						{ __( 'Show more', 'pressylo' ) }
					</Button>
				</div>
			) }
		</>
	);
}
