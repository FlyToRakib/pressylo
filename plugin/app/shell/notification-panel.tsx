import { Dialog, getButtonClasses } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import {
	MarkAllButton,
	NotificationList,
} from '../modules/notifications/notification-list';

/** What the bell opens. */
export default function NotificationPanel( {
	unreadCount,
	onClose,
}: {
	unreadCount: number;
	onClose: () => void;
} ) {
	return (
		<Dialog
			title={ __( 'Notifications', 'pressylo' ) }
			kind="drawer"
			isOpen
			onClose={ onClose }
		>
			<div className="flex flex-wrap gap-2">
				<MarkAllButton isDisabled={ ! unreadCount } />
				<Link
					to="/notifications"
					onClick={ onClose }
					className={ getButtonClasses() }
				>
					{ __( 'Show all', 'pressylo' ) }
				</Link>
			</div>
			<div className="-mx-5 border-t border-line">
				<NotificationList onLeave={ onClose } />
			</div>
		</Dialog>
	);
}
