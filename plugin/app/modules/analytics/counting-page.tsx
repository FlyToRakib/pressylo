/**
 * Whether visits are counted, and when.
 */
import { SettingsForm } from '@pressylo/app';
import { Card, PageHeader, Switch } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

interface Counting {
	is_counting: boolean;
	waits_for_consent: boolean;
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
				{ ( { values, change } ) => (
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
						</div>
					</Card>
				) }
			</SettingsForm>
		</>
	);
}
