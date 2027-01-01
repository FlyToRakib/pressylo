/**
 * All automations, with examples to begin with.
 */
import { Loaded } from '@pressylo/app';
import {
	can,
	formatDateTime,
	isModuleOn,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Card,
	getButtonClasses,
	PageHeader,
	Row,
	showError,
	Switch,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Plus } from 'lucide-react';
import {
	type Automation,
	type Known,
	listAutomations,
	updateAutomation,
} from './automation-actions';
import { describeStart, getExamples } from './automation-names';

function AutomationRow( {
	automation,
	known,
}: {
	automation: Automation;
	known: Known;
} ) {
	const change = useChange( updateAutomation );
	const {
		id,
		version,
		name,
		is_active: isActive,
		next_run_at: next,
		pause_reason: reason,
	} = automation;
	const steps = automation.steps.map(
		( { step } ) =>
			known.steps.find( ( one ) => one.step === step )?.label ?? step
	);
	return (
		<Row
			title={
				<Link
					to={ `/automations/${ id }` }
					className="inline-flex min-h-11 items-center font-semibold wrap-anywhere hover:underline"
				>
					{ name }
				</Link>
			}
			name={ name }
			end={
				<>
					{ reason && (
						<Badge tone="warning">
							{ __( 'Stopped', 'pressylo' ) }
						</Badge>
					) }
					<Switch
						isSelected={ isActive }
						isDisabled={ change.isPending }
						onChange={ ( isOn ) =>
							change.mutate(
								{
									automation_id: id,
									version,
									is_active: isOn,
								},
								{ onError: showError }
							)
						}
					>
						<span className="sr-only">
							{ sprintf(
								/* translators: %s: name of an automation. */
								__( '%s is switched on', 'pressylo' ),
								name
							) }
						</span>
					</Switch>
				</>
			}
		>
			{ [ describeStart( automation, known ), steps.join( ', ' ) ].join(
				' → '
			) }
			{ next && (
				<span className="block">
					{ sprintf(
						/* translators: %s: day and time. */
						__( 'Next: %s', 'pressylo' ),
						formatDateTime( next )
					) }
				</span>
			) }
			{ reason && <span className="block">{ reason }</span> }
		</Row>
	);
}

export default function AutomationsScreen() {
	const known = useAction( listAutomations, {} );
	const morning = __( 'Send a newsletter every morning', 'pressylo' );
	return (
		<>
			<PageHeader
				title={ __( 'Automations', 'pressylo' ) }
				description={ __(
					'When this happens, do that. They never publish or delete anything.',
					'pressylo'
				) }
				actions={
					<>
						<Link
							to="/automations/runs"
							className={ getButtonClasses( 'normal' ) }
						>
							{ __( 'What they did', 'pressylo' ) }
						</Link>
						<Link
							to="/automations/new"
							className={ getButtonClasses( 'main' ) }
						>
							<Plus size={ 16 } aria-hidden />
							{ __( 'New automation', 'pressylo' ) }
						</Link>
					</>
				}
			/>
			<Loaded questions={ [ known ] }>
				{ () => (
					<div className="grid gap-4">
						{ known.data!.automations.length > 0 && (
							<Card title={ __( 'Yours', 'pressylo' ) }>
								{ known.data!.automations.map(
									( automation ) => (
										<AutomationRow
											key={ automation.id }
											automation={ automation }
											known={ known.data! }
										/>
									)
								) }
							</Card>
						) }
						<Card
							title={ __( 'Begin with an example', 'pressylo' ) }
						>
							{ getExamples( known.data! ).map(
								( { key, title } ) => (
									<Row
										key={ key }
										title={ title }
										name={ title }
										end={
											<Link
												to="/automations/new"
												search={
													{ example: key } as never
												}
												className={ getButtonClasses(
													'normal'
												) }
											>
												{ __( 'Use it', 'pressylo' ) }
												<span className="sr-only">
													{ `: ${ title }` }
												</span>
											</Link>
										}
									/>
								)
							) }
							{ isModuleOn( 'newsletters' ) &&
								can( 'manage_newsletters' ) && (
									<Row
										title={ morning }
										name={ morning }
										end={
											<Link
												to="/newsletters/new"
												className={ getButtonClasses(
													'normal'
												) }
											>
												{ __( 'Use it', 'pressylo' ) }
												<span className="sr-only">
													{ `: ${ morning }` }
												</span>
											</Link>
										}
									/>
								) }
						</Card>
					</div>
				) }
			</Loaded>
		</>
	);
}
