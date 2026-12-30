/**
 * One automation: when it runs, for what, and what it does.
 */
import {
	ArticleChoice,
	type Found,
	Loaded,
	Question,
	useLeaveWarning,
	useListState,
} from '@pressylo/app';
import { ActionError, useAction, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	Notice,
	PageHeader,
	SelectField,
	showMessage,
	Switch,
	TextField,
} from '@pressylo/ui';
import { useNavigate, useParams } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
	type Automation,
	createAutomation,
	deleteAutomation,
	type Draft,
	type Known,
	listAutomations,
	testAutomation,
	updateAutomation,
} from './automation-actions';
import { Conditions } from './automation-conditions';
import { createDraft, getDays, getWeekdays } from './automation-names';
import { Steps } from './automation-steps';

const AT_A_TIME = 'time';

const pick = ( automation: Automation ): Draft => ( {
	name: automation.name,
	event: automation.event,
	schedule: automation.schedule,
	conditions: automation.conditions,
	steps: automation.steps,
	is_active: automation.is_active,
} );

/** Shows what it would do, without doing it. */
function TryIt( {
	automation,
	needsArticle,
}: {
	automation: Automation;
	needsArticle: boolean;
} ) {
	const [ chosen, setChosen ] = useState< Found[] >( [] );
	const isReady = ! needsArticle || chosen.length > 0;
	const [ isAsked, setAsked ] = useState( false );
	const test = useAction(
		testAutomation,
		{ automation_id: automation.id, article_id: chosen[ 0 ]?.id ?? 0 },
		{ isEnabled: isReady && ( needsArticle || isAsked ) }
	);
	return (
		<Card title={ __( 'Try it', 'pressylo' ) }>
			<div className="grid gap-4">
				<p className="text-muted">
					{ __(
						'Shows what would happen. Nothing is sent and nothing is made.',
						'pressylo'
					) }
				</p>
				{ needsArticle ? (
					<ArticleChoice
						label={ __( 'With this article', 'pressylo' ) }
						chosen={ chosen }
						onChange={ setChosen }
					/>
				) : (
					<div>
						<Button onPress={ () => setAsked( true ) }>
							{ __( 'Show it', 'pressylo' ) }
						</Button>
					</div>
				) }
				<div aria-live="polite" className="grid gap-3">
					{ test.error && (
						<Notice tone="danger">{ test.error.message }</Notice>
					) }
					{ test.data && ! test.data.is_met && (
						<Notice tone="warning">
							{ __(
								'Nothing: the conditions do not fit this article.',
								'pressylo'
							) }
						</Notice>
					) }
					{ test.data?.is_met &&
						test.data.steps.map( ( step, place ) => (
							// Steps have no name of their own.
							<div key={ place } className="grid gap-1">
								<strong>{ step.label }</strong>
								{ step.problem && (
									<Notice tone="danger">
										{ step.problem }
									</Notice>
								) }
								{ step.settings.map( ( { label, value } ) => (
									<p key={ label } className="wrap-anywhere">
										<span className="text-muted">
											{ `${ label }: ` }
										</span>
										{ value }
									</p>
								) ) }
							</div>
						) ) }
				</div>
			</div>
		</Card>
	);
}

function AutomationForm( {
	automation,
	known,
	draft,
}: {
	automation?: Automation | undefined;
	known: Known;
	draft: Draft;
} ) {
	const navigate = useNavigate();
	const [ values, setValues ] = useState( draft );
	const [ isRemoving, setRemoving ] = useState( false );
	const [ isSaved, setSaved ] = useState( false );
	const finish = () => {
		showMessage( __( 'Saved.', 'pressylo' ) );
		void navigate( { to: '/automations' } );
	};
	const options = {
		onFinished: () => {
			setSaved( true );
			// The question about lost changes must know it first.
			setTimeout( finish );
		},
	};
	const create = useChange( createAutomation, options );
	const update = useChange( updateAutomation, options );
	const remove = useChange( deleteAutomation, options );
	const isChanged = JSON.stringify( values ) !== JSON.stringify( draft );
	useLeaveWarning( isChanged && ! isSaved );
	const save = automation ? update : create;
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const set = ( changes: Partial< Draft > ) =>
		setValues( { ...values, ...changes } );
	const { event, schedule } = values;
	const hasArticle = known.events.some(
		( one ) => one.event === event && one.has_article
	);
	return (
		<form
			className="grid gap-4"
			onSubmit={ ( submitted ) => {
				submitted.preventDefault();
				const input = {
					...values,
					conditions: hasArticle ? values.conditions : [],
				};
				if ( automation ) {
					update.mutate( {
						...input,
						automation_id: automation.id,
						version: automation.version,
					} );
				} else {
					create.mutate( input );
				}
			} }
		>
			<PageHeader
				title={ automation?.name ?? __( 'New automation', 'pressylo' ) }
				actions={
					<>
						{ automation && (
							<Button
								icon={ Trash2 }
								onPress={ () => setRemoving( true ) }
							>
								{ __( 'Delete', 'pressylo' ) }
							</Button>
						) }
						<Button
							type="submit"
							kind="main"
							isPending={ save.isPending }
						>
							{ __( 'Save', 'pressylo' ) }
						</Button>
					</>
				}
			/>
			{ save.error && (
				<Notice tone="danger">
					{ errors.is_active ?? save.error.message }
				</Notice>
			) }
			{ automation?.pause_reason && (
				<Notice tone="warning">{ automation.pause_reason }</Notice>
			) }
			<Card title={ __( 'When this happens', 'pressylo' ) }>
				<div className="grid gap-4">
					<TextField
						label={ __( 'Name', 'pressylo' ) }
						value={ values.name }
						maxLength={ 120 }
						error={ errors.name }
						isRequired
						onChange={ ( name ) => set( { name } ) }
					/>
					<SelectField
						label={ __( 'When', 'pressylo' ) }
						choices={ [
							...known.events.map( ( one ) => ( {
								value: one.event,
								label: one.label,
							} ) ),
							{
								value: AT_A_TIME,
								label: __( 'At a fixed time', 'pressylo' ),
							},
						] }
						value={ event || AT_A_TIME }
						error={ errors.event }
						onChange={ ( value ) =>
							set( { event: value === AT_A_TIME ? '' : value } )
						}
					/>
					{ ! event && (
						<div className="grid gap-4 sm:grid-cols-3">
							<SelectField
								label={ __( 'Days', 'pressylo' ) }
								choices={ getDays() }
								value={ schedule.days ?? 'every_day' }
								onChange={ ( days ) =>
									set( {
										schedule: {
											...schedule,
											days: days as NonNullable<
												typeof schedule.days
											>,
										},
									} )
								}
							/>
							{ schedule.days === 'once_a_week' && (
								<SelectField
									label={ __( 'Day', 'pressylo' ) }
									choices={ getWeekdays() }
									value={ String( schedule.weekday ) }
									onChange={ ( day ) =>
										set( {
											schedule: {
												...schedule,
												weekday: Number( day ),
											},
										} )
									}
								/>
							) }
							<TextField
								type="time"
								label={ __( 'Time', 'pressylo' ) }
								value={ schedule.time ?? '' }
								error={ errors[ 'schedule.time' ] }
								isRequired
								onChange={ ( time ) =>
									set( { schedule: { ...schedule, time } } )
								}
							/>
						</div>
					) }
					<Switch
						isSelected={ values.is_active }
						onChange={ ( isOn ) => set( { is_active: isOn } ) }
					>
						{ __( 'Switched on', 'pressylo' ) }
					</Switch>
				</div>
			</Card>
			{ hasArticle && (
				<Conditions
					conditions={ values.conditions }
					error={ save.error?.message }
					onChange={ ( conditions ) => set( { conditions } ) }
				/>
			) }
			<Steps
				steps={ values.steps }
				kinds={ known.steps }
				people={ known.people }
				errors={ errors }
				onChange={ ( steps ) => set( { steps } ) }
			/>
			{ automation && ! isChanged && (
				<TryIt automation={ automation } needsArticle={ hasArticle } />
			) }
			{ automation && isRemoving && (
				<Question
					title={ __( 'Delete this automation?', 'pressylo' ) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ () => setRemoving( false ) }
					onConfirm={ () =>
						remove.mutate( { automation_id: automation.id } )
					}
				>
					{ __( 'What it has done stays.', 'pressylo' ) }
				</Question>
			) }
		</form>
	);
}

export default function AutomationScreen() {
	const { id } = useParams( { strict: false } ) as { id?: string };
	const { state } = useListState();
	const known = useAction( listAutomations, {} );
	return (
		<Loaded questions={ [ known ] }>
			{ () => {
				const data = known.data!;
				const automation = data.automations.find(
					( one ) => String( one.id ) === id
				);
				if ( id && ! automation ) {
					return (
						<Notice tone="warning">
							{ __(
								'This automation does not exist any more.',
								'pressylo'
							) }
						</Notice>
					);
				}
				return (
					<AutomationForm
						key={ automation?.version ?? 0 }
						automation={ automation }
						known={ data }
						draft={
							automation
								? pick( automation )
								: createDraft( data, state.example )
						}
					/>
				);
			} }
		</Loaded>
	);
}
