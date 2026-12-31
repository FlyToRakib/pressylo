import { Form, Loaded, usePreferences } from '@pressylo/app';
import {
	can,
	getStart,
	isModuleOn,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Avatar,
	Card,
	Facts,
	getButtonClasses,
	PageHeader,
	SelectField,
	showError,
	showMessage,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Bell, PlugZap, ShieldCheck } from 'lucide-react';
import { getMyAccount, updateMyAccount } from './my-account-actions';

function LanguageField( { name, current }: { name: string; current: string } ) {
	const update = useChange( updateMyAccount, {
		onFinished: () => window.location.reload(),
	} );
	return (
		<SelectField
			label={ __( 'Language', 'pressylo' ) }
			choices={ [
				{ value: '', label: __( 'Like the website', 'pressylo' ) },
				...getStart().languages.map( ( [ value, label ] ) => ( {
					value,
					label,
				} ) ),
			] }
			value={ current }
			isDisabled={ update.isPending }
			onChange={ ( locale ) =>
				update.mutate(
					{ display_name: name, locale },
					{ onError: showError }
				)
			}
		/>
	);
}

/** On a phone the menu at the top has no room for it. */
function LookField() {
	const { preferences, change } = usePreferences();
	const choices = [
		{ value: 'light', label: __( 'Light', 'pressylo' ) },
		{ value: 'dark', label: __( 'Dark', 'pressylo' ) },
		{ value: 'system', label: __( 'Like the device', 'pressylo' ) },
	] as const;
	return (
		<SelectField
			label={ __( 'Light or dark', 'pressylo' ) }
			choices={ [ ...choices ] }
			value={ preferences.color_mode }
			onChange={ ( chosen ) =>
				change( {
					color_mode: choices.find(
						( { value } ) => value === chosen
					)!.value,
				} )
			}
		/>
	);
}

export default function MyAccountScreen() {
	const account = useAction( getMyAccount, {} );
	const labels = getStart().role_labels;
	return (
		<Loaded questions={ [ account ] }>
			{ () => {
				const own = account.data!;
				return (
					<div className="mx-auto max-w-160">
						<PageHeader
							title={ own.display_name }
							description={ own.roles
								.map( ( role ) => labels[ role ] ?? role )
								.join( ', ' ) }
							start={
								<Avatar name={ own.display_name } isLarge />
							}
							actions={
								<>
									<Link
										to="/my-account/notifications"
										className={ getButtonClasses() }
									>
										<Bell size={ 16 } aria-hidden />
										{ __( 'My notifications', 'pressylo' ) }
									</Link>
									{ isModuleOn( 'mcp' ) &&
										can( 'connect_ai_apps' ) && (
											<Link
												to="/my-account/ai-apps"
												className={ getButtonClasses() }
											>
												<PlugZap
													size={ 16 }
													aria-hidden
												/>
												{ __(
													'My AI apps',
													'pressylo'
												) }
											</Link>
										) }
									<Link
										to="/my-account/security"
										className={ getButtonClasses() }
									>
										<ShieldCheck size={ 16 } aria-hidden />
										{ __(
											'Sign-in and security',
											'pressylo'
										) }
									</Link>
								</>
							}
						/>
						<div className="grid gap-4">
							<Card title={ __( 'About you', 'pressylo' ) }>
								<div className="grid gap-4">
									<Facts
										facts={ [
											[
												__( 'Email', 'pressylo' ),
												<span
													key="email"
													className="break-all"
												>
													{ own.email }
												</span>,
											],
											[
												__( 'Username', 'pressylo' ),
												own.username,
											],
										] }
									/>
									<Form
										action={ updateMyAccount }
										fixedInput={ { locale: own.locale } }
										values={ {
											display_name: own.display_name,
										} }
										fields={ [
											{
												name: 'display_name',
												label: __( 'Name', 'pressylo' ),
												kind: 'text',
												maxLength: 100,
												isRequired: true,
												help: __(
													'This is how your colleagues see you.',
													'pressylo'
												),
											},
										] }
										submitLabel={ __( 'Save', 'pressylo' ) }
										onFinished={ () =>
											showMessage(
												__(
													'Your name was saved.',
													'pressylo'
												)
											)
										}
									/>
									<p className="text-muted">
										{ __(
											'If your email address has changed, please tell an administrator.',
											'pressylo'
										) }
									</p>
								</div>
							</Card>
							<Card>
								<div className="grid gap-4">
									<LanguageField
										name={ own.display_name }
										current={ own.locale }
									/>
									<LookField />
								</div>
							</Card>
						</div>
					</div>
				);
			} }
		</Loaded>
	);
}
