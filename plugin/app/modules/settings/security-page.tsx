import { SettingsForm } from '@pressylo/app';
import {
	Card,
	NumberField,
	PageHeader,
	RadioField,
	Switch,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { EncryptionKeyCard } from './encryption-key-card';

interface Security {
	second_step_for: string;
	session_hours: number;
	remember_days: number;
	idle_hours: number;
	password_length: number;
	only_newsroom: boolean;
}

export default function SecurityPage() {
	const staffLabel = __( 'The staff works only in the Newsroom', 'pressylo' );
	return (
		<>
			<PageHeader title={ __( 'Sign-in and security', 'pressylo' ) } />
			<SettingsForm< Security > section="security">
				{ ( { values, errors, change } ) => (
					<>
						<Card title={ __( 'Second step', 'pressylo' ) }>
							<RadioField
								label={ __(
									'Who needs a code after the password',
									'pressylo'
								) }
								choices={ [
									{
										value: 'important',
										label: __(
											'People with important rights',
											'pressylo'
										),
										help: __(
											'Everybody who publishes, manages people, settings or money.',
											'pressylo'
										),
									},
									{
										value: 'all_staff',
										label: __( 'Everybody', 'pressylo' ),
									},
									{
										value: 'nobody',
										label: __(
											'Nobody has to',
											'pressylo'
										),
										help: __(
											'People can still switch it on for themselves.',
											'pressylo'
										),
									},
								] }
								value={ values.second_step_for }
								error={ errors.second_step_for }
								onChange={ ( choice ) =>
									change( { second_step_for: choice } )
								}
							/>
						</Card>
						<Card title={ __( 'Signing in again', 'pressylo' ) }>
							<div className="grid gap-4 sm:grid-cols-2">
								<NumberField
									label={ __( 'After', 'pressylo' ) }
									unit={ __( 'hours', 'pressylo' ) }
									minValue={ 1 }
									maxValue={ 72 }
									value={ values.session_hours }
									error={ errors.session_hours }
									onChange={ ( hours ) =>
										change( { session_hours: hours } )
									}
								/>
								<NumberField
									label={ __(
										'With "Stay signed in", after',
										'pressylo'
									) }
									unit={ __( 'days', 'pressylo' ) }
									minValue={ 1 }
									maxValue={ 90 }
									value={ values.remember_days }
									error={ errors.remember_days }
									onChange={ ( days ) =>
										change( { remember_days: days } )
									}
								/>
								<NumberField
									label={ __(
										'When nothing was done for',
										'pressylo'
									) }
									unit={ __( 'hours', 'pressylo' ) }
									help={ __(
										'0 means: this does not matter.',
										'pressylo'
									) }
									minValue={ 0 }
									maxValue={ 720 }
									value={ values.idle_hours }
									error={ errors.idle_hours }
									onChange={ ( hours ) =>
										change( { idle_hours: hours } )
									}
								/>
							</div>
						</Card>
						<Card title={ __( 'Passwords', 'pressylo' ) }>
							<NumberField
								label={ __( 'At least', 'pressylo' ) }
								unit={ __( 'characters', 'pressylo' ) }
								help={ __(
									'Passwords that are known from break-ins are always refused.',
									'pressylo'
								) }
								minValue={ 8 }
								maxValue={ 64 }
								value={ values.password_length }
								error={ errors.password_length }
								onChange={ ( length ) =>
									change( { password_length: length } )
								}
							/>
						</Card>
						<Card title={ __( 'WordPress admin', 'pressylo' ) }>
							<Switch
								isSelected={ values.only_newsroom }
								onChange={ ( isOnly ) =>
									change( { only_newsroom: isOnly } )
								}
							>
								{ staffLabel }
								<small className="block text-muted">
									{ __(
										'Whoever opens the WordPress admin comes to the Newsroom. Administrators can always open both.',
										'pressylo'
									) }
								</small>
							</Switch>
						</Card>
					</>
				) }
			</SettingsForm>
			<EncryptionKeyCard />
		</>
	);
}
