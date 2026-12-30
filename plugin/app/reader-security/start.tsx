/**
 * Password, passkeys, second step and devices, for readers. They have no
 * Newsroom, but the same safe sign-in. The cards are those of the Newsroom.
 */
import { getStart, queryClient } from '@pressylo/data';
import { getButtonClasses, MessageRegion } from '@pressylo/ui';
import { QueryClientProvider } from '@tanstack/react-query';
import { __ } from '@wordpress/i18n';
import { StrictMode } from 'react';
import { I18nProvider } from 'react-aria-components';
import { createRoot } from 'react-dom/client';
import MySecurityScreen from '../modules/my-account/my-security-screen';
import '../packages/ui/src/fonts.css';
import '../packages/ui/src/styles.css';
import { RequestQuestions } from '../shell/request-questions';

const { locale, website_url: websiteUrl } = getStart();

createRoot( document.getElementById( 'pressylo' )! ).render(
	<StrictMode>
		<I18nProvider locale={ locale.replaceAll( '_', '-' ) }>
			<QueryClientProvider client={ queryClient }>
				<RequestQuestions />
				<main className="grid gap-4 px-4 py-8">
					<div className="mx-auto w-full max-w-160">
						<a
							href={ websiteUrl }
							className={ getButtonClasses( 'quiet' ) }
						>
							{ __( 'To the website', 'pressylo' ) }
						</a>
					</div>
					<MySecurityScreen />
				</main>
				<MessageRegion />
			</QueryClientProvider>
		</I18nProvider>
	</StrictMode>
);
