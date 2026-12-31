/**
 * Rules for ads, and what stands on invoices.
 */
import { SettingsForm, SeveralChoices, useSectionChoices } from '@pressylo/app';
import {
	Card,
	Notice,
	NumberField,
	PageHeader,
	SelectField,
	Switch,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { getCategories } from './ad-names';

interface AdRules {
	is_active: boolean;
	label: string;
	refused_categories: string[];
	own_only_section_ids: number[];
	no_ads_section_ids: number[];
	network_consent: string;
	is_personal: boolean;
	age_treatment: string;
	has_auto_ads: boolean;
	image_kilobytes: number;
	paragraphs_before: number;
	words_before: number;
	words_between: number;
	most_in_article: number;
	currency: string;
	tax_name: string;
	tax_rate: number;
	invoice_prefix: string;
	days_to_pay: number;
	sends_invoices: boolean;
	invoice_note: string;
}

type NumberName = {
	[ Name in keyof AdRules ]: AdRules[ Name ] extends number ? Name : never;
}[ keyof AdRules ];

/** The server counts hundredths of a percent. */
const HUNDREDTHS = 100;

export default function RulesPage() {
	const sections = useSectionChoices();
	const inText: Array< [ NumberName, string, number, number ] > = [
		[
			'paragraphs_before',
			__( 'Paragraphs before the first ad', 'pressylo' ),
			2,
			10,
		],
		[
			'words_before',
			__( 'Words before the first ad', 'pressylo' ),
			100,
			1000,
		],
		[
			'words_between',
			__( 'Words between two ads', 'pressylo' ),
			200,
			2000,
		],
		[ 'most_in_article', __( 'Most ads in one text', 'pressylo' ), 0, 5 ],
	];
	return (
		<>
			<PageHeader title={ __( 'Rules for ads', 'pressylo' ) } />
			<SettingsForm< AdRules > section="advertising">
				{ ( { values, errors, change } ) => (
					<>
						<Card title={ __( 'On the website', 'pressylo' ) }>
							<div className="grid gap-4">
								<Switch
									isSelected={ values.is_active }
									onChange={ ( isOn ) =>
										change( { is_active: isOn } )
									}
								>
									{ __( 'Show ads', 'pressylo' ) }
								</Switch>
								<SelectField
									label={ __(
										'Word above each ad',
										'pressylo'
									) }
									help={ __(
										'Google allows only these two.',
										'pressylo'
									) }
									choices={ [
										{
											value: 'advertisements',
											label: __(
												'Advertisements',
												'pressylo'
											),
										},
										{
											value: 'sponsored_links',
											label: __(
												'Sponsored links',
												'pressylo'
											),
										},
									] }
									value={ values.label }
									error={ errors.label }
									onChange={ ( label ) =>
										change( { label } )
									}
								/>
								<div className="grid gap-4 sm:grid-cols-2">
									{ inText.map(
										( [ name, label, least, most ] ) => (
											<NumberField
												key={ name }
												label={ label }
												value={ values[ name ] }
												minValue={ least }
												maxValue={ most }
												error={ errors[ name ] }
												onChange={ ( number ) =>
													change( {
														[ name ]: number,
													} )
												}
											/>
										)
									) }
									<NumberField
										label={ __(
											'Heaviest picture',
											'pressylo'
										) }
										unit={ __( 'KB', 'pressylo' ) }
										value={ values.image_kilobytes }
										minValue={ 50 }
										maxValue={ 1000 }
										error={ errors.image_kilobytes }
										onChange={ ( number ) =>
											change( {
												image_kilobytes: number,
											} )
										}
									/>
								</div>
							</div>
						</Card>
						<Card title={ __( 'What is not wanted', 'pressylo' ) }>
							<div className="grid gap-4 sm:grid-cols-2">
								<SeveralChoices
									label={ __(
										'We never show ads for',
										'pressylo'
									) }
									choices={ getCategories().filter(
										( { value } ) => value !== 'general'
									) }
									value={ values.refused_categories }
									error={ errors.refused_categories }
									onChange={ ( chosen ) =>
										change( { refused_categories: chosen } )
									}
								/>
								<SeveralChoices
									label={ __(
										'Sections without any ads',
										'pressylo'
									) }
									choices={ sections }
									value={ values.no_ads_section_ids.map(
										String
									) }
									error={ errors.no_ads_section_ids }
									onChange={ ( chosen ) =>
										change( {
											no_ads_section_ids:
												chosen.map( Number ),
										} )
									}
								/>
								<SeveralChoices
									label={ __(
										'Sections without ad networks',
										'pressylo'
									) }
									choices={ sections }
									value={ values.own_only_section_ids.map(
										String
									) }
									error={ errors.own_only_section_ids }
									onChange={ ( chosen ) =>
										change( {
											own_only_section_ids:
												chosen.map( Number ),
										} )
									}
								/>
							</div>
						</Card>
						<Card title={ __( 'Ad networks', 'pressylo' ) }>
							<div className="grid gap-4">
								<SelectField
									label={ __(
										'When readers have to agree',
										'pressylo'
									) }
									help={ __(
										'Google asks for a certified consent tool in the European Economic Area, the United Kingdom and Switzerland. The page “Ad networks” explains it.',
										'pressylo'
									) }
									choices={ [
										{
											value: 'wait',
											label: __(
												'Load the network only after a reader agreed',
												'pressylo'
											),
										},
										{
											value: 'not_needed',
											label: __(
												'Load it at once',
												'pressylo'
											),
										},
									] }
									value={ values.network_consent }
									onChange={ ( choice ) =>
										change( { network_consent: choice } )
									}
								/>
								<Switch
									isSelected={ values.is_personal }
									onChange={ ( isOn ) =>
										change( { is_personal: isOn } )
									}
								>
									{ __(
										'Networks may choose ads by what a reader did before',
										'pressylo'
									) }
								</Switch>
								<Switch
									isSelected={ values.has_auto_ads }
									onChange={ ( isOn ) =>
										change( { has_auto_ads: isOn } )
									}
								>
									{ __(
										'Google may also choose places by itself',
										'pressylo'
									) }
								</Switch>
								{ values.has_auto_ads && (
									<Notice tone="warning">
										{ __(
											'Google then decides where and how many ads stand on a page. Our limits for number, distance and calm pages do not count for them.',
											'pressylo'
										) }
									</Notice>
								) }
								<SelectField
									label={ __(
										'Is the website made for young people?',
										'pressylo'
									) }
									choices={ [
										{
											value: 'none',
											label: __( 'No', 'pressylo' ),
										},
										{
											value: 'child',
											label: __(
												'For children',
												'pressylo'
											),
										},
										{
											value: 'teen',
											label: __(
												'For teenagers',
												'pressylo'
											),
										},
									] }
									value={ values.age_treatment }
									onChange={ ( choice ) =>
										change( { age_treatment: choice } )
									}
								/>
							</div>
						</Card>
						<Card title={ __( 'Invoices', 'pressylo' ) }>
							<div className="grid gap-4 sm:grid-cols-2">
								<TextField
									label={ __( 'Currency', 'pressylo' ) }
									help={ __(
										'Three letters, e.g. BDT.',
										'pressylo'
									) }
									value={ values.currency }
									maxLength={ 3 }
									error={ errors.currency }
									onChange={ ( text ) =>
										change( {
											currency: text.toUpperCase(),
										} )
									}
								/>
								<TextField
									label={ __(
										'Beginning of the number',
										'pressylo'
									) }
									value={ values.invoice_prefix }
									maxLength={ 12 }
									error={ errors.invoice_prefix }
									onChange={ ( text ) =>
										change( { invoice_prefix: text } )
									}
								/>
								<TextField
									label={ __(
										'Name of the tax',
										'pressylo'
									) }
									help={ __( 'E.g. VAT.', 'pressylo' ) }
									value={ values.tax_name }
									maxLength={ 40 }
									error={ errors.tax_name }
									onChange={ ( text ) =>
										change( { tax_name: text } )
									}
								/>
								<NumberField
									label={ __( 'Tax', 'pressylo' ) }
									unit="%"
									value={ values.tax_rate / HUNDREDTHS }
									minValue={ 0 }
									maxValue={ 50 }
									error={ errors.tax_rate }
									onChange={ ( rate ) =>
										change( {
											tax_rate: Math.round(
												rate * HUNDREDTHS
											),
										} )
									}
								/>
								<NumberField
									label={ __( 'Time to pay', 'pressylo' ) }
									unit={ __( 'days', 'pressylo' ) }
									value={ values.days_to_pay }
									minValue={ 0 }
									maxValue={ 120 }
									error={ errors.days_to_pay }
									onChange={ ( days ) =>
										change( { days_to_pay: days } )
									}
								/>
								<div className="sm:col-span-2">
									<Switch
										isSelected={ values.sends_invoices }
										onChange={ ( isOn ) =>
											change( { sends_invoices: isOn } )
										}
									>
										{ __(
											'Send each new invoice to the advertiser by email',
											'pressylo'
										) }
									</Switch>
								</div>
								<div className="sm:col-span-2">
									<TextField
										label={ __(
											'Text below each invoice',
											'pressylo'
										) }
										help={ __(
											'E.g. the bank account.',
											'pressylo'
										) }
										value={ values.invoice_note }
										rows={ 3 }
										maxLength={ 1000 }
										error={ errors.invoice_note }
										onChange={ ( text ) =>
											change( { invoice_note: text } )
										}
									/>
								</div>
							</div>
						</Card>
					</>
				) }
			</SettingsForm>
		</>
	);
}
