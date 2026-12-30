import { Loaded } from '@pressylo/app';
import {
	type ActionOutput,
	defineAction,
	formatDate,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Card,
	Dialog,
	Notice,
	NumberField,
	PageHeader,
	Row,
	showMessage,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';

const getRetention = defineAction( 'platform.get_data_retention', 'GET' );
const updateRetention = defineAction(
	'platform.update_data_retention',
	'POST'
);
type Rule = ActionOutput< 'platform.get_data_retention' >[ 'rules' ][ number ];

const describeDays = ( days: number ) =>
	days
		? sprintf(
				/* translators: %s: number of days. */
				_n( '%s day', '%s days', days, 'pressylo' ),
				formatNumber( days )
			)
		: __( 'For ever', 'pressylo' );

function RuleDialog( { rule, onClose }: { rule: Rule; onClose: () => void } ) {
	const [ days, setDays ] = useState( rule.next_days ?? rule.days );
	const isValid = days === 0 || days >= rule.fewest_days;
	const preview = useAction(
		getRetention,
		{ preview: { key: rule.key, days } },
		{ isEnabled: isValid && days !== rule.days }
	);
	const update = useChange( updateRetention, {
		onFinished: () => {
			showMessage( __( 'It was saved.', 'pressylo' ) );
			onClose();
		},
	} );
	const count = preview.data?.due_count;
	return (
		<Dialog title={ rule.label } isOpen onClose={ onClose }>
			{ update.error && (
				<Notice tone="danger">{ update.error.message }</Notice>
			) }
			<NumberField
				label={ __( 'Keep for', 'pressylo' ) }
				unit={ __( 'days', 'pressylo' ) }
				minValue={ 0 }
				value={ days }
				onChange={ setDays }
				help={ sprintf(
					/* translators: %s: number of days. */
					__( 'At least %s days. 0 means for ever.', 'pressylo' ),
					formatNumber( rule.fewest_days )
				) }
				error={
					isValid ? undefined : __( 'This is too short.', 'pressylo' )
				}
			/>
			{ typeof count === 'number' && count > 0 && (
				<Notice tone="warning">
					{ sprintf(
						/* translators: %s: number of records. */
						_n(
							'%s entry would be deleted. You have some days to change your mind.',
							'%s entries would be deleted. You have some days to change your mind.',
							count,
							'pressylo'
						),
						formatNumber( count )
					) }
				</Notice>
			) }
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isDisabled={ ! isValid }
					isPending={ update.isPending }
					onPress={ () => update.mutate( { key: rule.key, days } ) }
				>
					{ __( 'Save', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

export default function DataRetentionPage() {
	const retention = useAction( getRetention, {} );
	const [ opened, setOpened ] = useState< Rule | null >( null );
	return (
		<>
			<PageHeader
				title={ __( 'How long data is kept', 'pressylo' ) }
				description={ __(
					'Older entries are deleted by themselves. Articles and pictures are never touched.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ retention ] }>
				{ () => (
					<Card>
						{ retention.data!.rules.map( ( rule ) => (
							<Row
								key={ rule.key }
								name={ rule.label }
								title={ rule.label }
								end={
									<Button onPress={ () => setOpened( rule ) }>
										{ __( 'Change', 'pressylo' ) }
									</Button>
								}
							>
								<p>{ describeDays( rule.days ) }</p>
								{ rule.next_days !== null && (
									<p>
										{ sprintf(
											/* translators: 1: e.g. "30 days", 2: date. */
											__( '%1$s from %2$s', 'pressylo' ),
											describeDays( rule.next_days ),
											formatDate( rule.starts_at )
										) }
									</p>
								) }
							</Row>
						) ) }
					</Card>
				) }
			</Loaded>
			{ opened && (
				<RuleDialog
					rule={ opened }
					onClose={ () => setOpened( null ) }
				/>
			) }
		</>
	);
}
