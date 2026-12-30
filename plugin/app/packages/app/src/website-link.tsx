/**
 * Opens a page of the website beside the app.
 */
import { getButtonClasses } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Eye } from 'lucide-react';

export const WebsiteLink = ( { url }: { url: string } ) => (
	<a
		href={ url }
		target="_blank"
		rel="noreferrer"
		aria-label={ __( 'Look at it (new tab)', 'pressylo' ) }
		className={ getButtonClasses() }
	>
		<Eye size={ 16 } aria-hidden />
		{ __( 'Look at it', 'pressylo' ) }
	</a>
);
