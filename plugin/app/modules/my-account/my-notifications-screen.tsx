/**
 * What a person wants to be told, where and when.
 */
import { Loaded } from '@pressylo/app';
import {
	type ActionOutput,
	defineAction,
	formatHour,
	formatWeekday,
	getStart,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Card,
	Checkbox,
	PageHeader,
	SelectField,
	showError,
	Switch,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { PushCard } from '../notifications/push-card';

const getPreferences = defineAction(
	'platform.get_notification_preferences',
	'GET'
);
const updatePreferences = defineAction(
	'platform.update_notification_preferences',
	'POST'
);
type Preferences = ActionOutput< 'platform.get_notification_preferences' >;

const HOURS = Array.from( { length: 24 }, ( _, hour ) => hour );
const getHourChoices = () =>
	HOURS.map( ( hour ) => ( {
		value: String( hour ),
		label: formatHour( hour ),
	} ) );

function ScheduleCard( { schedule }: { schedule: Preferences[ 'schedule' ] } ) {
	const update = useChange( updatePreferences );
	const change = ( changes: Partial< Preferences[ 'schedule' ] > ) =>
		update.mutate(
			{ schedule: { ...schedule, ...changes } },
			{ onError: showError }
		);
	const hourField = (
		label: string,
		name: 'quiet_from' | 'quiet_to' | 'summary_hour'
	) => (
		<SelectField
			label={ label }
			choices={ getHourChoices() }
			value={ String( schedule[ name ] ) }
			onChange={ ( hour ) => change( { [ name ]: Number( hour ) } ) }
		/>
	);
	const { first_day_of_week: first } = getStart();
	return (
		<Card title={ __( 'When', 'pressylo' ) }>
			<div className="grid gap-4">
				<div className="grid gap-4 sm:grid-cols-2">
					{ hourField(
						__( 'Quiet from', 'pressylo' ),
						'quiet_from'
					) }
					{ hourField( __( 'Quiet until', 'pressylo' ), 'quiet_to' ) }
				</div>
				<fieldset>
					<legend className="font-medium">
						{ __( 'Days off', 'pressylo' ) }
					</legend>
					<div className="flex flex-wrap gap-x-5">
						{ [ 0, 1, 2, 3, 4, 5, 6 ]
							.map( ( place ) => ( place + first ) % 7 )
							.map( ( day ) => (
								<Checkbox
									key={ day }
									isSelected={ schedule.days_off.includes(
										day
									) }
									onChange={ ( isOff ) =>
										change( {
											days_off: isOff
												? [ ...schedule.days_off, day ]
												: schedule.days_off.filter(
														( other ) =>
															other !== day
													),
										} )
									}
								>
									{ formatWeekday( day ) }
								</Checkbox>
							) ) }
					</div>
				</fieldset>
				<p className="text-muted">
					{ __(
						'In quiet hours and on days off nothing appears on your screen. Messages about the safety of your account always come.',
						'pressylo'
					) }
				</p>
				<Switch
					isSelected={ schedule.has_summary }
					onChange={ ( isOn ) => change( { has_summary: isOn } ) }
				>
					{ __( 'One email a day in place of many', 'pressylo' ) }
				</Switch>
				{ schedule.has_summary &&
					hourField(
						__( 'Send it at', 'pressylo' ),
						'summary_hour'
					) }
			</div>
		</Card>
	);
}

function TypeCard( { types }: { types: Preferences[ 'types' ] } ) {
	const update = useChange( updatePreferences );
	const channels = [
		{ channel: 'push', label: __( 'On the screen', 'pressylo' ) },
		{ channel: 'email', label: __( 'Email', 'pressylo' ) },
	] as const;
	return (
		<Card title={ __( 'What', 'pressylo' ) }>
			<p className="mb-3 text-muted">
				{ __(
					'Everything appears behind the bell. Choose what you also get in another way.',
					'pressylo'
				) }
			</p>
			{ types.map( ( entry ) => (
				<div
					key={ entry.type }
					role="group"
					aria-label={ entry.label }
					className="flex flex-wrap items-center gap-x-5 border-t border-line py-2"
				>
					<span className="min-w-0 flex-[1_1_12rem] font-semibold">
						{ entry.label }
					</span>
					{ entry.is_required ? (
						<Badge>{ __( 'Always', 'pressylo' ) }</Badge>
					) : (
						channels.map( ( { channel, label } ) => (
							<Checkbox
								key={ channel }
								isSelected={ entry[ channel ] }
								onChange={ ( isOn ) =>
									update.mutate(
										{
											choices: [
												{
													type: entry.type,
													channel,
													is_on: isOn,
												},
											],
										},
										{ onError: showError }
									)
								}
							>
								{ label }
							</Checkbox>
						) )
					) }
				</div>
			) ) }
		</Card>
	);
}

export default function MyNotificationsScreen() {
	const preferences = useAction( getPreferences, {} );
	return (
		<div className="mx-auto max-w-180">
			<PageHeader title={ __( 'My notifications', 'pressylo' ) } />
			<Loaded questions={ [ preferences ] }>
				{ () => (
					<div className="grid gap-4">
						<PushCard publicKey={ preferences.data!.push_key } />
						<TypeCard types={ preferences.data!.types } />
						<ScheduleCard schedule={ preferences.data!.schedule } />
					</div>
				) }
			</Loaded>
		</div>
	);
}
