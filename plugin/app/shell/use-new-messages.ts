/**
 * A short note at the edge when a message arrives while the Newsroom is open.
 */
import { getLinkTo } from '@pressylo/app';
import { runAction } from '@pressylo/data';
import { showMessage } from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { _n, sprintf } from '@wordpress/i18n';
import { useEffect, useRef } from 'react';
import {
	listNotifications,
	markRead,
} from '../modules/notifications/notification-actions';

export function useNewMessages( unreadCount: number | undefined ) {
	const navigate = useNavigate();
	const known = useRef( unreadCount );
	useEffect( () => {
		const before = known.current;
		known.current = unreadCount;
		// The first number only tells what was there already.
		if (
			before === undefined ||
			unreadCount === undefined ||
			unreadCount <= before ||
			document.hidden
		) {
			return;
		}
		const show = async () => {
			const { items } = await runAction( listNotifications, {
				is_unread_only: true,
			} );
			const item = items[ 0 ];
			if ( ! item ) {
				return;
			}
			const more = unreadCount - before - 1;
			showMessage(
				more > 0
					? sprintf(
							/* translators: 1: title of a message, 2: number of other messages. */
							_n(
								'%1$s (and %2$d more)',
								'%1$s (and %2$d more)',
								more,
								'pressylo'
							),
							item.title,
							more
						)
					: item.title,
				{
					tone: 'info',
					open: () => {
						if ( more > 0 || ! item.path ) {
							void navigate( { to: '/notifications' } );
							return;
						}
						void runAction( markRead, { ids: item.ids } );
						if ( item.path.includes( '://' ) ) {
							window.location.assign( item.path );
						} else {
							void navigate( getLinkTo( item.path ) );
						}
					},
				}
			);
		};
		// The bell shows it anyway.
		show().catch( () => undefined );
	}, [ unreadCount, navigate ] );
}
