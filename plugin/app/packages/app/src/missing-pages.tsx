import { getButtonClasses, EmptyState } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Compass, Lock } from 'lucide-react';

const HomeLink = () => (
	<Link to="/" className={ getButtonClasses() }>
		{ __( 'Go to Home', 'pressylo' ) }
	</Link>
);

export const NotFound = () => (
	<EmptyState
		isPage
		icon={ Compass }
		title={ __( 'This page does not exist', 'pressylo' ) }
		action={ <HomeLink /> }
	>
		{ __(
			'The link may be old, or the page has moved. Use the search to find what you need.',
			'pressylo'
		) }
	</EmptyState>
);

export const NoAccess = () => (
	<EmptyState
		isPage
		icon={ Lock }
		title={ __( 'You have no access to this page', 'pressylo' ) }
		action={ <HomeLink /> }
	>
		{ __(
			'Your role does not include it. If you need it for your work, please ask an administrator.',
			'pressylo'
		) }
	</EmptyState>
);
