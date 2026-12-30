/**
 * How often readers get push messages.
 */
import { SettingsForm } from '@pressylo/app';
import { formatHour } from '@pressylo/data';
import { Card, PageHeader, SelectField, Switch } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

interface Push {
	sends_articles: boolean;
	most_a_day: number;
	quiet_from: number;
	quiet_to: number;
}

const getHours = () =>
	Array.from( { length: 24 }, ( _, hour ) => ( {
		value: String( hour ),
		label: formatHour( hour ),
	} ) );

const COUNTS = [ 1, 2, 3, 4, 5, 6, 8, 10, 15, 20 ].map( ( count ) => ( {
	value: String( count ),
	label: String( count ),
} ) );

export default function PushPage() {
	return (
		<>
			<PageHeader title={ __( 'Push messages', 'pressylo' ) } />
			<SettingsForm< Push > section="web_push">
				{ ( { values, change } ) => (
					<Card>
						<div className="grid gap-4">
							<Switch
								isSelected={ values.sends_articles }
								onChange={ ( isOn ) =>
									change( { sends_articles: isOn } )
								}
							>
								{ __(
									'Send each new article to those who follow it',
									'pressylo'
								) }
							</Switch>
							<SelectField
								label={ __(
									'At most so many a day for each device',
									'pressylo'
								) }
								choices={ COUNTS }
								value={ String( values.most_a_day ) }
								onChange={ ( count ) =>
									change( { most_a_day: Number( count ) } )
								}
							/>
							<div className="grid gap-4 sm:grid-cols-2">
								<SelectField
									label={ __(
										'Quiet time from',
										'pressylo'
									) }
									choices={ getHours() }
									value={ String( values.quiet_from ) }
									onChange={ ( hour ) =>
										change( { quiet_from: Number( hour ) } )
									}
								/>
								<SelectField
									label={ __( 'until', 'pressylo' ) }
									choices={ getHours() }
									value={ String( values.quiet_to ) }
									onChange={ ( hour ) =>
										change( { quiet_to: Number( hour ) } )
									}
								/>
							</div>
							<p className="text-muted">
								{ __(
									'Breaking news is always sent at once, also at night.',
									'pressylo'
								) }
							</p>
						</div>
					</Card>
				) }
			</SettingsForm>
		</>
	);
}
