/**
 * The pages before the Newsroom: signing in and passwords. They
 * are small, because people open them on slow phones and for the first time.
 */
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import '../packages/ui/src/fonts.css';
import '../packages/ui/src/styles.css';
import { ForgotPassword, NewPassword } from './password-pages';
import { PublicFrame } from './public-frame';
import { SignIn } from './sign-in-page';
import { getSignInStart } from './sign-in-data';

function Page() {
	const { path } = getSignInStart();
	switch ( path ) {
		case 'forgot-password':
			return <ForgotPassword />;
		case 'new-password':
			return <NewPassword />;
		default:
			return <SignIn isSessionExpired={ path === 'session-expired' } />;
	}
}

createRoot( document.getElementById( 'pressylo' )! ).render(
	<StrictMode>
		<PublicFrame>
			<Page />
		</PublicFrame>
	</StrictMode>
);
