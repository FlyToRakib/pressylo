import { useListState } from '@pressylo/app';
import { Card, getButtonClasses, PageHeader, SelectField } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Settings2 } from 'lucide-react';
import { MarkAllButton, NotificationList } from './notification-list';

export default function NotificationScreen() {
	const { state, change } = useListState();
	const isUnreadOnly = state.show === 'unread';
	return (
		<div className="mx-auto max-w-180">
			<PageHeader
				title={ __( 'Notifications', 'pressylo' ) }
				actions={
					<>
						<Link
							to="/my-account/notifications"
							className={ getButtonClasses() }
						>
							<Settings2 size={ 16 } aria-hidden />
							{ __( 'What I get', 'pressylo' ) }
						</Link>
						<MarkAllButton />
					</>
				}
			/>
			<SelectField
				label={ __( 'Show', 'pressylo' ) }
				choices={ [
					{ value: '', label: __( 'All', 'pressylo' ) },
					{ value: 'unread', label: __( 'Unread', 'pressylo' ) },
				] }
				value={ state.show ?? '' }
				onChange={ ( show ) => change( { show } ) }
				className="mb-4 max-w-48"
			/>
			<Card isFlush>
				<NotificationList isUnreadOnly={ isUnreadOnly } />
			</Card>
		</div>
	);
}
