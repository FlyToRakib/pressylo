import { SettingsForm } from '@pressylo/app';
import { formatHour } from '@pressylo/data';
import { Card, PageHeader, SelectField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

interface Notifications {
	quiet_from: number;
	quiet_to: number;
	summary_hour: number;
}

const HOURS = Array.from( { length: 24 }, ( _, hour ) => hour );

export default function NotificationsPage() {
	const fields: Array< [ keyof Notifications, string ] > = [
		[ 'quiet_from', __( 'Quiet from', 'pressylo' ) ],
		[ 'quiet_to', __( 'Quiet until', 'pressylo' ) ],
		[ 'summary_hour', __( 'Daily summary at', 'pressylo' ) ],
	];
	return (
		<>
			<PageHeader
				title={ __( 'Notifications', 'pressylo' ) }
				description={ __(
					'This is how it begins for everybody. Each person can change it for themselves.',
					'pressylo'
				) }
			/>
			<SettingsForm< Notifications > section="notifications">
				{ ( { values, errors, change } ) => (
					<Card>
						<div className="grid gap-4 sm:grid-cols-3">
							{ fields.map( ( [ name, label ] ) => (
								<SelectField
									key={ name }
									label={ label }
									choices={ HOURS.map( ( hour ) => ( {
										value: String( hour ),
										label: formatHour( hour ),
									} ) ) }
									value={ String( values[ name ] ) }
									error={ errors[ name ] }
									onChange={ ( hour ) =>
										change( { [ name ]: Number( hour ) } )
									}
								/>
							) ) }
						</div>
					</Card>
				) }
			</SettingsForm>
		</>
	);
}
