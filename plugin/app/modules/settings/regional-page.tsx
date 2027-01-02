import { Form, Loaded } from '@pressylo/app';
import {
	defineAction,
	formatWeekday,
	getStart,
	useAction,
} from '@pressylo/data';
import { Card, PageHeader, reloadPage, showMessage } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

const getRegion = defineAction( 'platform.get_regional_settings', 'GET' );
const updateRegion = defineAction(
	'platform.update_regional_settings',
	'POST'
);

export default function RegionalPage() {
	const region = useAction( getRegion, {} );
	const names = Object.fromEntries( getStart().languages );
	return (
		<>
			<PageHeader
				title={ __( 'Language and time', 'pressylo' ) }
				description={ __(
					'For the whole website. The second calendar beside the date is under “Imprint and profiles”.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ region ] }>
				{ () => {
					const {
						languages,
						time_zones: zones,
						date_formats: dates,
						time_formats: times,
						first_day_of_week: firstDay,
						...values
					} = region.data!;
					return (
						<Card>
							<Form
								action={ updateRegion }
								values={ {
									...values,
									first_day_of_week: String( firstDay ),
								} }
								prepare={ ( {
									first_day_of_week: day,
									...rest
								} ) => ( {
									...rest,
									first_day_of_week: Number( day ),
								} ) }
								fields={ [
									{
										name: 'language',
										label: __(
											'Language of the website',
											'pressylo'
										),
										help: __(
											'A new language is installed when you save, which can take some seconds. Articles stay in the language they were written in.',
											'pressylo'
										),
										kind: 'choice',
										isHalf: true,
										choices: languages.map( ( value ) => ( {
											value,
											label: names[ value ] ?? value,
										} ) ),
									},
									{
										name: 'time_zone',
										label: __( 'Time zone', 'pressylo' ),
										kind: 'choice',
										isHalf: true,
										choices: zones.map( ( value ) => ( {
											value,
											label: value.replaceAll( '_', ' ' ),
										} ) ),
									},
									{
										name: 'date_format',
										label: __( 'Date', 'pressylo' ),
										kind: 'choice',
										isHalf: true,
										choices: dates.map(
											( { value, example } ) => ( {
												value,
												label: example,
											} )
										),
									},
									{
										name: 'time_format',
										label: __( 'Time', 'pressylo' ),
										kind: 'choice',
										isHalf: true,
										choices: times.map(
											( { value, example } ) => ( {
												value,
												label: example,
											} )
										),
									},
									{
										name: 'first_day_of_week',
										label: __(
											'The week begins on',
											'pressylo'
										),
										kind: 'choice',
										isHalf: true,
										choices: [ 0, 1, 2, 3, 4, 5, 6 ].map(
											( day ) => ( {
												value: String( day ),
												label: formatWeekday( day ),
											} )
										),
									},
								] }
								submitLabel={ __( 'Save', 'pressylo' ) }
								onFinished={ () => {
									showMessage( __( 'Saved.', 'pressylo' ) );
									// All texts and dates come in the new form.
									window.setTimeout( reloadPage, 600 );
								} }
							/>
						</Card>
					);
				} }
			</Loaded>
		</>
	);
}
