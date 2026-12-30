import { Loaded } from '@pressylo/app';
import { useAction } from '@pressylo/data';
import { PageHeader } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { getMyAccount } from './my-account-actions';
import { PasskeyCard } from './passkey-card';
import { PasswordCard } from './password-card';
import { SecondStepCard } from './second-step-card';
import { SessionCard } from './session-card';

export default function MySecurityScreen() {
	const account = useAction( getMyAccount, {} );
	return (
		<div className="mx-auto max-w-160">
			<PageHeader title={ __( 'Sign-in and security', 'pressylo' ) } />
			<Loaded questions={ [ account ] }>
				{ () => (
					<div className="grid gap-4">
						<SecondStepCard account={ account.data! } />
						<PasskeyCard passkeys={ account.data!.passkeys } />
						<PasswordCard />
						{ /* The list is only for somebody who has passed the second step. */ }
						{ ! account.data!.must_set_up_second_step && (
							<SessionCard />
						) }
					</div>
				) }
			</Loaded>
		</div>
	);
}
