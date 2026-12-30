/**
 * Starts the app. React comes from WordPress.
 */
import { loadWaitingParts } from '@pressylo/ui';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import '../packages/ui/src/fonts.css';
import '../packages/ui/src/styles.css';
import { App } from './app';
import { registerModules } from '../modules/modules';
import { registerServiceWorker } from './service-worker';

registerModules();
registerServiceWorker();
createRoot( document.getElementById( 'pressylo' )! ).render(
	<StrictMode>
		<App />
	</StrictMode>
);
loadWaitingParts();
