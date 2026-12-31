/**
 * What search engines are told about the newspaper.
 */
import { SettingsForm, SeveralChoices, useSectionChoices } from '@pressylo/app';
import { Card, PageHeader, Switch, TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

interface Search {
	news_name: string;
	google_code: string;
	bing_code: string;
	is_sponsored_indexed: boolean;
	hidden_section_ids: number[];
	quiet_section_ids: number[];
	short_section_ids: number[];
	has_index_now: boolean;
	checks_other_links: boolean;
}

export default function SearchPage() {
	const sections = useSectionChoices();
	return (
		<>
			<PageHeader
				title={ __( 'Search engines', 'pressylo' ) }
				description={ __(
					'Everything works without these settings.',
					'pressylo'
				) }
			/>
			<SettingsForm< Search > section="search">
				{ ( { values, errors, change } ) => (
					<div className="grid gap-4">
						<Card title={ __( 'News', 'pressylo' ) }>
							<div className="grid gap-4">
								<TextField
									label={ __(
										'Name in Google News',
										'pressylo'
									) }
									help={ __(
										'Exactly as Google News shows it. Empty: the name of the newspaper.',
										'pressylo'
									) }
									value={ values.news_name }
									maxLength={ 200 }
									onChange={ ( name ) =>
										change( { news_name: name } )
									}
								/>
								<Switch
									isSelected={ values.has_index_now }
									onChange={ ( isOn ) =>
										change( { has_index_now: isOn } )
									}
								>
									{ __(
										'Tell Bing and others at once about new articles (IndexNow)',
										'pressylo'
									) }
								</Switch>
								<Switch
									isSelected={ values.checks_other_links }
									onChange={ ( isOn ) =>
										change( { checks_other_links: isOn } )
									}
								>
									{ __(
										'Also try links to other websites, and show those that lead nowhere',
										'pressylo'
									) }
								</Switch>
							</div>
						</Card>
						<Card
							title={ __( 'Prove that it is yours', 'pressylo' ) }
						>
							<div className="grid gap-4 md:grid-cols-2">
								<TextField
									label={ __(
										'Code from Google Search Console',
										'pressylo'
									) }
									value={ values.google_code }
									error={ errors.google_code }
									maxLength={ 100 }
									onChange={ ( code ) =>
										change( { google_code: code.trim() } )
									}
								/>
								<TextField
									label={ __(
										'Code from Bing Webmaster Tools',
										'pressylo'
									) }
									value={ values.bing_code }
									error={ errors.bing_code }
									maxLength={ 100 }
									onChange={ ( code ) =>
										change( { bing_code: code.trim() } )
									}
								/>
							</div>
						</Card>
						<Card
							title={ __( 'What may not be shown', 'pressylo' ) }
						>
							<div className="grid gap-4">
								<Switch
									isSelected={ values.is_sponsored_indexed }
									onChange={ ( isOn ) =>
										change( { is_sponsored_indexed: isOn } )
									}
								>
									{ __(
										'Paid articles appear in search engines',
										'pressylo'
									) }
								</Switch>
								{ sections.length > 0 && (
									<div className="grid gap-4 md:grid-cols-2">
										<SeveralChoices
											label={ __(
												'Hidden sections',
												'pressylo'
											) }
											choices={ sections }
											value={ values.hidden_section_ids.map(
												String
											) }
											onChange={ ( ids ) =>
												change( {
													hidden_section_ids:
														ids.map( Number ),
												} )
											}
										/>
										<SeveralChoices
											label={ __(
												'Sections without text in results',
												'pressylo'
											) }
											choices={ sections }
											value={ values.quiet_section_ids.map(
												String
											) }
											onChange={ ( ids ) =>
												change( {
													quiet_section_ids:
														ids.map( Number ),
												} )
											}
										/>
										<SeveralChoices
											label={ __(
												'Sections with a short text in results',
												'pressylo'
											) }
											choices={ sections }
											value={ values.short_section_ids.map(
												String
											) }
											onChange={ ( ids ) =>
												change( {
													short_section_ids:
														ids.map( Number ),
												} )
											}
										/>
									</div>
								) }
								<p className="text-muted">
									{ __(
										'Without text in results, an article also disappears from answers of AI services.',
										'pressylo'
									) }
								</p>
								<p className="text-muted">
									{ __(
										'Google has its own switch for its AI answers: open Google Search Console, then "Settings".',
										'pressylo'
									) }
								</p>
							</div>
						</Card>
					</div>
				) }
			</SettingsForm>
		</>
	);
}
