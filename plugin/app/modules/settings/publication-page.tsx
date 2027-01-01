import { Loaded, SettingsForm } from '@pressylo/app';
import { defineAction, useAction } from '@pressylo/data';
import {
	Card,
	NumberField,
	PageHeader,
	SelectField,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

const listPages = defineAction( 'platform.list_website_pages', 'GET' );

type Publication = Record< string, string > & {
	hijri_shift: number;
};

const NETWORKS: Array< [ string, string ] > = [
	[ 'facebook', 'Facebook' ],
	[ 'x', 'X' ],
	[ 'instagram', 'Instagram' ],
	[ 'youtube', 'YouTube' ],
	[ 'tiktok', 'TikTok' ],
	[ 'linkedin', 'LinkedIn' ],
	[ 'threads', 'Threads' ],
	[ 'bluesky', 'Bluesky' ],
	[ 'mastodon', 'Mastodon' ],
	[ 'whatsapp', 'WhatsApp' ],
	[ 'telegram', 'Telegram' ],
];

export default function PublicationPage() {
	const pages = useAction( listPages, {} );
	const imprint: Array< [ string, string, number ] > = [
		[ 'publisher', __( 'Publisher', 'pressylo' ), 200 ],
		[ 'editor_name', __( 'Editor', 'pressylo' ), 200 ],
		[ 'registration_number', __( 'Registration number', 'pressylo' ), 100 ],
		[ 'phone', __( 'Phone', 'pressylo' ), 50 ],
		[ 'email', __( 'Email', 'pressylo' ), 190 ],
	];
	const addresses: Array< [ string, string ] > = [
		[ 'mistake_email', __( 'Mistakes in articles', 'pressylo' ) ],
		[ 'advertising_email', __( 'Advertising', 'pressylo' ) ],
		[ 'privacy_email', __( 'Privacy', 'pressylo' ) ],
	];
	const places: Array< [ string, string ] > = [
		[ 'about_page_id', __( 'About us', 'pressylo' ) ],
		[ 'team_page_id', __( 'Our team', 'pressylo' ) ],
		[ 'contact_page_id', __( 'Contact', 'pressylo' ) ],
		[ 'rules_page_id', __( 'Editorial rules', 'pressylo' ) ],
		[ 'corrections_page_id', __( 'How we correct mistakes', 'pressylo' ) ],
		[ 'advertise_page_id', __( 'Advertise with us', 'pressylo' ) ],
	];
	return (
		<>
			<PageHeader
				title={ __( 'Imprint and profiles', 'pressylo' ) }
				description={ __(
					'Who makes the newspaper. Readers find it at the end of each page, and search engines read it.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ pages ] }>
				{ () => (
					<SettingsForm< Publication > section="publication">
						{ ( { values, errors, change } ) => (
							<>
								<Card title={ __( 'Imprint', 'pressylo' ) }>
									<div className="grid gap-4 sm:grid-cols-2">
										{ imprint.map(
											( [ name, label, most ] ) => (
												<TextField
													key={ name }
													label={ label }
													value={ String(
														values[ name ] ?? ''
													) }
													error={ errors[ name ] }
													maxLength={ most }
													onChange={ ( text ) =>
														change( {
															[ name ]: text,
														} )
													}
												/>
											)
										) }
										<TextField
											label={ __(
												'Address',
												'pressylo'
											) }
											value={
												values.postal_address ?? ''
											}
											error={ errors.postal_address }
											maxLength={ 500 }
											rows={ 3 }
											onChange={ ( text ) =>
												change( {
													postal_address: text,
												} )
											}
										/>
									</div>
								</Card>
								<Card
									title={ __( 'Contact form', 'pressylo' ) }
								>
									<p className="mb-4 text-muted">
										{ __(
											'Put the block “Contact form” on your contact page. Messages go to these email addresses. An empty one takes the address above.',
											'pressylo'
										) }
									</p>
									<div className="grid gap-4 sm:grid-cols-2">
										{ addresses.map(
											( [ name, label ] ) => (
												<TextField
													key={ name }
													label={ label }
													type="email"
													value={ String(
														values[ name ] ?? ''
													) }
													error={ errors[ name ] }
													maxLength={ 190 }
													onChange={ ( text ) =>
														change( {
															[ name ]: text,
														} )
													}
												/>
											)
										) }
									</div>
								</Card>
								<Card title={ __( 'Pages', 'pressylo' ) }>
									<div className="grid gap-4 sm:grid-cols-2">
										{ places.map( ( [ name, label ] ) => (
											<SelectField
												key={ name }
												label={ label }
												choices={ [
													{
														value: '0',
														label: __(
															'None',
															'pressylo'
														),
													},
													...pages.data!.pages.map(
														( { id, title } ) => ( {
															value: String( id ),
															label:
																title ||
																`#${ id }`,
														} )
													),
												] }
												value={ String(
													values[ name ]
												) }
												error={ errors[ name ] }
												onChange={ ( id ) =>
													change( {
														[ name ]: Number( id ),
													} as unknown as Partial< Publication > )
												}
											/>
										) ) }
									</div>
								</Card>
								<Card title={ __( 'Date', 'pressylo' ) }>
									<div className="grid gap-4 sm:grid-cols-2">
										<SelectField
											label={ __(
												'Second calendar beside the date',
												'pressylo'
											) }
											choices={ [
												{
													value: 'none',
													label: __(
														'None',
														'pressylo'
													),
												},
												{
													value: 'bangla',
													label: __(
														'Bangla',
														'pressylo'
													),
												},
												{
													value: 'hijri',
													label: __(
														'Islamic',
														'pressylo'
													),
												},
											] }
											value={
												values.second_calendar ?? ''
											}
											onChange={ ( calendar ) =>
												change( {
													second_calendar: calendar,
												} )
											}
										/>
										{ values.second_calendar ===
											'hijri' && (
											<NumberField
												label={ __(
													'Move the Islamic date by',
													'pressylo'
												) }
												unit={ __(
													'days',
													'pressylo'
												) }
												minValue={ -2 }
												maxValue={ 2 }
												value={ values.hijri_shift }
												error={ errors.hijri_shift }
												onChange={ ( days ) =>
													change( {
														hijri_shift: days,
													} as Partial< Publication > )
												}
											/>
										) }
									</div>
								</Card>
								<Card
									title={ __(
										'Profiles in networks',
										'pressylo'
									) }
								>
									<div className="grid gap-4 sm:grid-cols-2">
										{ NETWORKS.map( ( [ key, label ] ) => (
											<TextField
												key={ key }
												type="url"
												label={ label }
												value={
													values[ `${ key }_url` ] ??
													''
												}
												error={
													errors[ `${ key }_url` ]
												}
												maxLength={ 500 }
												onChange={ ( url ) =>
													change( {
														[ `${ key }_url` ]: url,
													} )
												}
											/>
										) ) }
									</div>
								</Card>
							</>
						) }
					</SettingsForm>
				) }
			</Loaded>
		</>
	);
}
