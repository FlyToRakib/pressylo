import { Loaded, SettingsForm } from '@pressylo/app';
import { defineAction, useAction, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	NumberField,
	PageHeader,
	PasswordField,
	RadioField,
	Row,
	SelectField,
	showError,
	showMessage,
	Switch,
	TextField,
	type Tone,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Send } from 'lucide-react';
import { useState } from 'react';
import { sendTest } from './email-actions';
import { EmailFrame } from './email-frame';
import { EmailServicesCard } from './email-services-card';

const previewEmail = defineAction( 'platform.preview_email', 'GET' );
const checkDomain = defineAction( 'platform.check_email_domain', 'GET' );

interface Email {
	sender_name: string;
	from_address: string;
	reply_address: string;
	sending_method: string;
	smtp_host: string;
	smtp_port: number;
	smtp_encryption: string;
	smtp_username: string;
	smtp_password: string;
	is_for_all_emails: boolean;
	emails_per_minute: number;
}

const TONES: Record< string, Tone > = {
	good: 'success',
	missing: 'danger',
	wrong: 'danger',
};

/** Data of well-known mail servers. Name and password stay with the person. */
const SERVERS: Array< [ string, string, number, string ] > = [
	[ 'Gmail', 'smtp.gmail.com', 587, 'starttls' ],
	[ 'Zoho Mail', 'smtp.zoho.com', 465, 'ssl' ],
	[ 'Yahoo Mail', 'smtp.mail.yahoo.com', 465, 'ssl' ],
	[ 'iCloud Mail', 'smtp.mail.me.com', 587, 'starttls' ],
	[ 'Fastmail', 'smtp.fastmail.com', 465, 'ssl' ],
	[ 'GMX', 'mail.gmx.net', 587, 'starttls' ],
	[ 'Hostinger', 'smtp.hostinger.com', 465, 'ssl' ],
	[ 'Namecheap Private Email', 'mail.privateemail.com', 465, 'ssl' ],
	[ 'Mailjet', 'in-v3.mailjet.com', 587, 'starttls' ],
	[ 'MailerSend', 'smtp.mailersend.net', 587, 'starttls' ],
	[ 'SMTP2GO', 'mail.smtp2go.com', 587, 'starttls' ],
];

/** Emails of accounts, newsletters and invoices, each with an example. */
function PreviewCard() {
	const [ email, setEmail ] = useState( 'account_invitation' );
	const preview = useAction( previewEmail, { email } );
	return (
		<Card title={ __( 'How your emails look', 'pressylo' ) }>
			<Loaded questions={ [ preview ] }>
				{ () => (
					<div className="grid gap-3">
						<SelectField
							label={ __( 'Email', 'pressylo' ) }
							choices={ preview.data!.emails.map(
								( { key, label } ) => ( { value: key, label } )
							) }
							value={ email }
							onChange={ setEmail }
							className="max-w-80"
						/>
						<EmailFrame page={ preview.data!.page } />
					</div>
				) }
			</Loaded>
		</Card>
	);
}

/** Whether other mail servers trust the domain of the sender. */
function DomainCard() {
	const [ selector, setSelector ] = useState( '' );
	const [ asked, setAsked ] = useState< string | null >( null );
	const check = useAction(
		checkDomain,
		asked ? { dkim_selector: asked } : {},
		{ isEnabled: asked !== null }
	);
	return (
		<Card title={ __( 'Do your emails arrive?', 'pressylo' ) }>
			<form
				className="flex flex-wrap items-end gap-3"
				onSubmit={ ( event ) => {
					event.preventDefault();
					setAsked( selector.trim() );
				} }
			>
				<TextField
					label={ __( 'DKIM selector, if you know it', 'pressylo' ) }
					value={ selector }
					onChange={ setSelector }
					maxLength={ 63 }
				/>
				<Button type="submit" isPending={ check.isFetching }>
					{ __( 'Check the domain', 'pressylo' ) }
				</Button>
			</form>
			{ check.error && (
				<p role="alert" className="mt-3 text-danger">
					{ check.error.message }
				</p>
			) }
			<div className="mt-3 empty:hidden">
				{ check.data?.results.map( ( result ) => (
					<Row
						key={ result.check }
						title={ result.check.toUpperCase() }
						end={
							<Badge tone={ TONES[ result.state ] ?? 'warning' }>
								{ result.state === 'good'
									? __( 'Good', 'pressylo' )
									: __( 'Please look', 'pressylo' ) }
							</Badge>
						}
					>
						{ result.text }
					</Row>
				) ) }
			</div>
		</Card>
	);
}

export default function EmailPage() {
	const test = useChange( sendTest, {
		onFinished: ( { recipient } ) =>
			showMessage(
				sprintf(
					/* translators: %s: email address. */
					__( 'A test is on its way to %s.', 'pressylo' ),
					recipient
				)
			),
	} );
	return (
		<>
			<PageHeader
				title={ __( 'Email', 'pressylo' ) }
				actions={
					<Button
						icon={ Send }
						isPending={ test.isPending }
						onPress={ () =>
							test.mutate( {}, { onError: showError } )
						}
					>
						{ __( 'Send me a test', 'pressylo' ) }
					</Button>
				}
			/>
			<div className="grid gap-4">
				<EmailServicesCard />
				<SettingsForm< Email > section="email">
					{ ( { values, errors, change, savedSecrets } ) => (
						<>
							<Card title={ __( 'Sender', 'pressylo' ) }>
								<div className="grid gap-4 sm:grid-cols-2">
									<TextField
										label={ __( 'Name', 'pressylo' ) }
										help={ __(
											'Empty: the name of the publication.',
											'pressylo'
										) }
										value={ values.sender_name }
										error={ errors.sender_name }
										onChange={ ( text ) =>
											change( { sender_name: text } )
										}
										maxLength={ 100 }
									/>
									<TextField
										label={ __( 'Address', 'pressylo' ) }
										type="email"
										value={ values.from_address }
										error={ errors.from_address }
										onChange={ ( text ) =>
											change( { from_address: text } )
										}
										maxLength={ 190 }
									/>
									<TextField
										label={ __(
											'Answers go to',
											'pressylo'
										) }
										type="email"
										value={ values.reply_address }
										error={ errors.reply_address }
										onChange={ ( text ) =>
											change( { reply_address: text } )
										}
										maxLength={ 190 }
									/>
								</div>
							</Card>
							<Card title={ __( 'Sending', 'pressylo' ) }>
								<div className="grid gap-4">
									<RadioField
										label={ __(
											'Send emails through',
											'pressylo'
										) }
										choices={ [
											{
												value: 'wordpress',
												label: __(
													'This website',
													'pressylo'
												),
												help: __(
													'Works at once. Some emails may land in the spam folder.',
													'pressylo'
												),
											},
											{
												value: 'smtp',
												label: __(
													'A mail server (SMTP)',
													'pressylo'
												),
												help: __(
													'Better for many emails. Your email provider gives you the data.',
													'pressylo'
												),
											},
										] }
										value={ values.sending_method }
										error={ errors.sending_method }
										onChange={ ( choice ) =>
											change( { sending_method: choice } )
										}
									/>
									{ values.sending_method === 'smtp' && (
										<div className="grid gap-4 sm:grid-cols-2">
											<div className="sm:col-span-2">
												<SelectField
													label={ __(
														'Your email service',
														'pressylo'
													) }
													help={ __(
														'Fills in server, port and encryption. Some services want a password made for apps.',
														'pressylo'
													) }
													choices={ [
														{
															value: '',
															label: __(
																'Another one',
																'pressylo'
															),
														},
														...SERVERS.map(
															( [
																label,
																value,
															] ) => ( {
																value,
																label,
															} )
														),
													] }
													value={
														SERVERS.find(
															( [ , host ] ) =>
																host ===
																values.smtp_host
														)?.[ 1 ] ?? ''
													}
													onChange={ ( chosen ) => {
														const [
															,
															host = '',
															port = 587,
															encryption = 'starttls',
														] =
															SERVERS.find(
																( [ , one ] ) =>
																	one ===
																	chosen
															) ?? [];
														change( {
															smtp_host: host,
															smtp_port: port,
															smtp_encryption:
																encryption,
														} );
													} }
												/>
											</div>
											<TextField
												label={ __(
													'Server',
													'pressylo'
												) }
												placeholder="smtp.example.com"
												value={ values.smtp_host }
												error={ errors.smtp_host }
												onChange={ ( text ) =>
													change( {
														smtp_host: text,
													} )
												}
												maxLength={ 253 }
											/>
											<NumberField
												label={ __(
													'Port',
													'pressylo'
												) }
												isYear
												minValue={ 1 }
												maxValue={ 65535 }
												value={ values.smtp_port }
												error={ errors.smtp_port }
												onChange={ ( port ) =>
													change( {
														smtp_port: port,
													} )
												}
											/>
											<SelectField
												label={ __(
													'Encryption',
													'pressylo'
												) }
												choices={ [
													{
														value: 'starttls',
														label: 'STARTTLS',
													},
													{
														value: 'ssl',
														label: 'SSL/TLS',
													},
													{
														value: 'none',
														label: __(
															'None',
															'pressylo'
														),
													},
												] }
												value={ values.smtp_encryption }
												error={ errors.smtp_encryption }
												onChange={ ( choice ) =>
													change( {
														smtp_encryption: choice,
													} )
												}
											/>
											<TextField
												label={ __(
													'Username',
													'pressylo'
												) }
												value={ values.smtp_username }
												error={ errors.smtp_username }
												onChange={ ( text ) =>
													change( {
														smtp_username: text,
													} )
												}
												maxLength={ 190 }
											/>
											<PasswordField
												label={ __(
													'Password',
													'pressylo'
												) }
												help={
													savedSecrets.includes(
														'smtp_password'
													)
														? __(
																'One is saved. Write a new one only to change it.',
																'pressylo'
															)
														: __(
																'It is kept encrypted.',
																'pressylo'
															)
												}
												value={
													values.smtp_password ?? ''
												}
												error={ errors.smtp_password }
												onChange={ ( text ) =>
													change( {
														smtp_password: text,
													} )
												}
												autoComplete="off"
											/>
											<div className="self-end pb-1">
												<Switch
													isSelected={
														values.is_for_all_emails
													}
													onChange={ ( isOn ) =>
														change( {
															is_for_all_emails:
																isOn,
														} )
													}
												>
													{ __(
														'Also for emails of WordPress and other plugins',
														'pressylo'
													) }
												</Switch>
											</div>
										</div>
									) }
									<NumberField
										label={ __(
											'At most per minute',
											'pressylo'
										) }
										unit={ __( 'emails', 'pressylo' ) }
										help={ __(
											'Your provider may allow only so many. 0 means no limit.',
											'pressylo'
										) }
										minValue={ 0 }
										maxValue={ 1000 }
										value={ values.emails_per_minute }
										error={ errors.emails_per_minute }
										onChange={ ( count ) =>
											change( {
												emails_per_minute: count,
											} )
										}
									/>
								</div>
							</Card>
						</>
					) }
				</SettingsForm>
				<DomainCard />
				<PreviewCard />
			</div>
		</>
	);
}
