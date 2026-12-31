import { Loaded, SettingsForm } from '@pressylo/app';
import {
	type ActionOutput,
	defineAction,
	formatHour,
	useAction,
} from '@pressylo/data';
import { Badge, Card, Checkbox, PageHeader, SelectField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';

const listTypes = defineAction( 'platform.list_notification_types', 'GET' );
type Kinds = ActionOutput< 'platform.list_notification_types' >;

interface StartChoice {
	role: string;
	type: string;
	channels: string[];
}

interface Notifications {
	quiet_from: number;
	quiet_to: number;
	summary_hour: number;
	start_channels: StartChoice[];
}

/** What people of a role get at first by push and email. */
function StartCard( {
	kinds: { roles, types },
	choices,
	onChange,
}: {
	kinds: Kinds;
	choices: StartChoice[];
	onChange: ( choices: StartChoice[] ) => void;
} ) {
	const [ role, setRole ] = useState( roles[ 0 ]?.key ?? '' );
	const channels = [
		{ channel: 'push', label: __( 'On the screen', 'pressylo' ) },
		{ channel: 'email', label: __( 'Email', 'pressylo' ) },
	] as const;
	return (
		<Card title={ __( 'What is on at first', 'pressylo' ) }>
			<SelectField
				label={ __( 'Role', 'pressylo' ) }
				choices={ roles.map( ( { key, label } ) => ( {
					value: key,
					label,
				} ) ) }
				value={ role }
				onChange={ setRole }
				className="mb-3 max-w-72"
			/>
			{ types
				.filter( ( kind ) => kind.roles.includes( role ) )
				.map( ( kind ) => {
					const isSame = ( choice: StartChoice ) =>
						choice.role === role && choice.type === kind.type;
					const usual = channels
						.map( ( { channel } ) => channel )
						.filter( ( channel ) => kind[ channel ] );
					const own: string[] =
						choices.find( isSame )?.channels ?? usual;
					return (
						<div
							key={ kind.type }
							role="group"
							aria-label={ kind.label }
							className="flex flex-wrap items-center gap-x-5 border-t border-line py-2"
						>
							<span className="min-w-0 flex-[1_1_12rem] font-semibold">
								{ kind.label }
							</span>
							{ kind.is_required ? (
								<Badge>{ __( 'Always', 'pressylo' ) }</Badge>
							) : (
								channels.map( ( { channel, label } ) => (
									<Checkbox
										key={ channel }
										isSelected={ own.includes( channel ) }
										onChange={ ( isOn ) => {
											const next = channels
												.map( ( one ) => one.channel )
												.filter( ( one ) =>
													one === channel
														? isOn
														: own.includes( one )
												);
											const others = choices.filter(
												( choice ) => ! isSame( choice )
											);
											// Our own start values need no entry.
											onChange(
												next.join() === usual.join()
													? others
													: [
															...others,
															{
																role,
																type: kind.type,
																channels: next,
															},
														]
											);
										} }
									>
										{ label }
									</Checkbox>
								) )
							) }
						</div>
					);
				} ) }
		</Card>
	);
}

type HourName = Exclude< keyof Notifications, 'start_channels' >;

const HOURS = Array.from( { length: 24 }, ( _, hour ) => hour );

export default function NotificationsPage() {
	const fields: Array< [ HourName, string ] > = [
		[ 'quiet_from', __( 'Quiet from', 'pressylo' ) ],
		[ 'quiet_to', __( 'Quiet until', 'pressylo' ) ],
		[ 'summary_hour', __( 'Daily summary at', 'pressylo' ) ],
	];
	const kinds = useAction( listTypes, {} );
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
					<div className="grid gap-4">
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
											change( {
												[ name ]: Number( hour ),
											} )
										}
									/>
								) ) }
							</div>
						</Card>
						<Loaded questions={ [ kinds ] }>
							{ () => (
								<StartCard
									kinds={ kinds.data! }
									choices={ values.start_channels }
									onChange={ ( choices ) =>
										change( { start_channels: choices } )
									}
								/>
							) }
						</Loaded>
					</div>
				) }
			</SettingsForm>
		</>
	);
}
