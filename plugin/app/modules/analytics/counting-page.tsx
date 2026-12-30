/**
 * Whether visits are counted, and when.
 */
import { SettingsForm } from '@pressylo/app';
import { Card, PageHeader, SelectField, Switch, TextField } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { formatNumber } from '@pressylo/data';

interface Counting {
	is_counting: boolean;
	waits_for_consent: boolean;
	counts_every: number;
	hides_people: boolean;
	google_tag_id: string;
}

export default function CountingPage() {
	return (
		<>
			<PageHeader
				title={ __( 'Counting of visits', 'pressylo' ) }
				description={ __(
					'Counted on your own server, without cookies and without names. Reports about ads need it.',
					'pressylo'
				) }
			/>
			<SettingsForm< Counting > section="analytics">
				{ ( { values, errors, change } ) => (
					<div className="grid gap-4">
						<Card>
							<div className="grid gap-4">
								<Switch
									isSelected={ values.is_counting }
									onChange={ ( isOn ) =>
										change( { is_counting: isOn } )
									}
								>
									{ __( 'Count visits', 'pressylo' ) }
								</Switch>
								<Switch
									isSelected={ values.waits_for_consent }
									onChange={ ( isOn ) =>
										change( { waits_for_consent: isOn } )
									}
								>
									{ __(
										'Only after a reader agreed',
										'pressylo'
									) }
								</Switch>
								<SelectField
									label={ __(
										'How many are counted',
										'pressylo'
									) }
									help={ __(
										'A part is enough for a very busy website. The numbers are then estimates. Ads are always counted completely.',
										'pressylo'
									) }
									choices={ [ 1, 5, 10, 50 ].map(
										( step ) => ( {
											value: String( step ),
											label:
												step === 1
													? __(
															'Every visit',
															'pressylo'
														)
													: sprintf(
															/* translators: %s: number, e.g. 10. */
															__(
																'One of %s visits',
																'pressylo'
															),
															formatNumber( step )
														),
										} )
									) }
									value={ String( values.counts_every || 1 ) }
									onChange={ ( step ) =>
										change( {
											counts_every: Number( step ),
										} )
									}
								/>
							</div>
						</Card>
						<Card title={ __( 'People', 'pressylo' ) }>
							<Switch
								isSelected={ values.hides_people }
								onChange={ ( isOn ) =>
									change( { hides_people: isOn } )
								}
							>
								{ __(
									'Only chief editors see numbers of single colleagues',
									'pressylo'
								) }
							</Switch>
						</Card>
						<Card title="Google Analytics">
							<TextField
								label={ __( 'Measurement number', 'pressylo' ) }
								placeholder="G-XXXXXXXXXX"
								help={ __(
									'Empty: nothing is sent to Google. Otherwise it starts only after a reader agreed in your consent plugin.',
									'pressylo'
								) }
								value={ values.google_tag_id }
								error={ errors.google_tag_id }
								maxLength={ 22 }
								onChange={ ( id ) =>
									change( {
										google_tag_id: id.trim().toUpperCase(),
									} )
								}
							/>
						</Card>
					</div>
				) }
			</SettingsForm>
		</>
	);
}
