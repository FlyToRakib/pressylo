/**
 * Who has to look at an article before it is published.
 */
import { Loaded, SeveralChoices, useSectionChoices } from '@pressylo/app';
import { getStart, useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Card,
	Checkbox,
	Dialog,
	IconButton,
	Notice,
	NumberField,
	PageHeader,
	Row,
	showMessage,
	Switch,
	TextField,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import { getStoryFormats } from '../articles/article-names';
import { nameStage } from './use-stage-steps';
import {
	listWorkflows,
	updateWorkflow,
	type WorkflowChoice,
	type WorkflowRule,
	type WorkflowStage,
} from './workflow-actions';

const STAGES = [
	'section_edit',
	'copy_edit',
	'fact_check',
	'legal_review',
	'ready',
] as const;

type ChecklistItem = WorkflowStage[ 'checklist' ][ number ];
type StoryFormatKey = NonNullable< ChecklistItem[ 'story_formats' ] >[ number ];

/** Something is asked of every kind of story, or only of some. */
function ItemFormats( {
	name,
	formats,
	onChange,
}: {
	name: string;
	formats: string[];
	onChange: ( formats: StoryFormatKey[] ) => void;
} ) {
	const [ isOpen, setOpen ] = useState( false );
	const choices = getStoryFormats();
	const chosen = choices
		.filter( ( { value } ) => formats.includes( value ) )
		.map( ( { label } ) => label );
	return (
		<>
			<Button kind="quiet" onPress={ () => setOpen( true ) }>
				{ chosen.length
					? new Intl.ListFormat(
							getStart().locale.replaceAll( '_', '-' )
						).format( chosen )
					: __( 'All kinds of stories', 'pressylo' ) }
				<span className="sr-only">: { name }</span>
			</Button>
			{ isOpen && (
				<Dialog
					title={ name || __( 'Something else', 'pressylo' ) }
					isOpen
					onClose={ () => setOpen( false ) }
				>
					<SeveralChoices
						label={ __( 'Only for these kinds', 'pressylo' ) }
						choices={ choices }
						value={ formats }
						onChange={ ( value ) =>
							onChange( value as StoryFormatKey[] )
						}
					/>
					<p className="text-muted">
						{ __( 'Without a choice it is for all.', 'pressylo' ) }
					</p>
					<ActionRow>
						<Button kind="main" onPress={ () => setOpen( false ) }>
							{ __( 'Done', 'pressylo' ) }
						</Button>
					</ActionRow>
				</Dialog>
			) }
		</>
	);
}

/** The checklist of one stage: known rules, and own words. */
function ChecklistFields( {
	items,
	rules,
	onChange,
}: {
	items: ChecklistItem[];
	rules: WorkflowRule[];
	onChange: ( items: ChecklistItem[] ) => void;
} ) {
	const isRule = ( key: string ) =>
		rules.some( ( rule ) => rule.key === key );
	const change = ( key: string, changes: Partial< ChecklistItem > ) =>
		onChange(
			items.map( ( item ) =>
				item.key === key ? { ...item, ...changes } : item
			)
		);
	const describe = ( item: ChecklistItem, name: string ) => (
		<span className="flex flex-wrap items-center gap-x-3">
			<ItemFormats
				name={ name }
				formats={ item.story_formats ?? [] }
				onChange={ ( formats ) =>
					change( item.key, { story_formats: formats } )
				}
			/>
			<Checkbox
				isSelected={ item.is_required }
				onChange={ ( isRequired ) =>
					change( item.key, { is_required: isRequired } )
				}
			>
				{ __( 'Required', 'pressylo' ) }
				<span className="sr-only">: { name }</span>
			</Checkbox>
		</span>
	);
	return (
		<fieldset className="grid min-w-0 gap-1">
			<legend className="mb-1 font-semibold">
				{ __( 'Checklist', 'pressylo' ) }
			</legend>
			{ rules.map( ( rule ) => {
				const item = items.find( ( { key } ) => key === rule.key );
				return (
					<div
						key={ rule.key }
						className="flex flex-wrap items-center justify-between gap-x-3"
					>
						<Checkbox
							isSelected={ Boolean( item ) }
							onChange={ ( isUsed ) =>
								onChange(
									isUsed
										? [
												...items,
												{
													key: rule.key,
													label: '',
													is_required: false,
												},
											]
										: items.filter(
												( { key } ) => key !== rule.key
											)
								)
							}
						>
							{ rule.label }
						</Checkbox>
						{ item && describe( item, rule.label ) }
					</div>
				);
			} ) }
			{ items
				.filter( ( { key } ) => ! isRule( key ) )
				.map( ( item ) => (
					<div
						key={ item.key }
						className="flex flex-wrap items-center gap-x-3 gap-y-1"
					>
						<TextField
							label={ __( 'In your own words', 'pressylo' ) }
							isLabelHidden
							value={ item.label }
							maxLength={ 200 }
							className="min-w-40 flex-1"
							onChange={ ( label ) =>
								change( item.key, { label } )
							}
						/>
						{ describe( item, item.label ) }
						<IconButton
							icon={ X }
							label={ __( 'Remove', 'pressylo' ) }
							onPress={ () =>
								onChange(
									items.filter(
										( { key } ) => key !== item.key
									)
								)
							}
						/>
					</div>
				) ) }
			<div>
				<Button
					kind="quiet"
					icon={ Plus }
					isDisabled={ items.length >= 20 }
					onPress={ () =>
						onChange( [
							...items,
							{
								key: `own_${ Date.now().toString( 36 ) }`,
								label: '',
								is_required: true,
							},
						] )
					}
				>
					{ __( 'Something else', 'pressylo' ) }
				</Button>
			</div>
		</fieldset>
	);
}

function WorkflowDialog( {
	workflow,
	rules,
	onClose,
}: {
	workflow: WorkflowChoice;
	rules: WorkflowRule[];
	onClose: () => void;
} ) {
	const sections = useSectionChoices();
	const [ isStart, setStart ] = useState( workflow.is_start );
	const [ sectionIds, setSectionIds ] = useState(
		workflow.section_ids.map( String )
	);
	const [ stages, setStages ] = useState( workflow.stages );
	const isFree = workflow.key === 'free';
	const save = useChange( updateWorkflow, {
		onFinished: () => {
			showMessage( __( 'Saved.', 'pressylo' ) );
			onClose();
		},
	} );
	const change = ( key: string, changes: Partial< WorkflowStage > ) =>
		setStages(
			stages.map( ( stage ) =>
				stage.key === key ? { ...stage, ...changes } : stage
			)
		);
	return (
		<Dialog
			kind="drawer"
			title={ workflow.label }
			isOpen
			onClose={ onClose }
			footer={
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						kind="main"
						isPending={ save.isPending }
						onPress={ () =>
							save.mutate( {
								workflow: workflow.key as 'free',
								section_ids: sectionIds.map( Number ),
								...( isStart && { is_start: true } ),
								...( ! isFree && { stages } ),
							} )
						}
					>
						{ __( 'Save', 'pressylo' ) }
					</Button>
				</ActionRow>
			}
		>
			{ save.error && (
				<Notice tone="danger">{ save.error.message }</Notice>
			) }
			<Switch
				isSelected={ isStart }
				isDisabled={ workflow.is_start }
				onChange={ setStart }
			>
				{ __( 'For all sections that chose nothing else', 'pressylo' ) }
			</Switch>
			<SeveralChoices
				label={ __( 'Only for these sections', 'pressylo' ) }
				choices={ sections }
				value={ sectionIds }
				onChange={ setSectionIds }
			/>
			{ ! isFree &&
				STAGES.map( ( key ) => {
					const stage = stages.find( ( one ) => one.key === key );
					return (
						<section
							key={ key }
							aria-label={ nameStage( key ) }
							className="grid gap-3 border-t border-line pt-3"
						>
							<Switch
								isSelected={ Boolean( stage ) }
								isDisabled={ key === 'ready' }
								onChange={ ( isUsed ) =>
									setStages(
										STAGES.flatMap( ( one ) => {
											const found = stages.find(
												( other ) => other.key === one
											);
											if ( one !== key ) {
												return found ? [ found ] : [];
											}
											return isUsed
												? [
														{
															key,
															checklist: [],
															time_limit_hours: 24,
															needs_other_person: false,
														},
													]
												: [];
										} )
									)
								}
							>
								<strong>{ nameStage( key ) }</strong>
							</Switch>
							{ stage && (
								<>
									<NumberField
										label={ __(
											'Remind people after',
											'pressylo'
										) }
										unit={ __( 'hours', 'pressylo' ) }
										help={ __(
											'0 means never.',
											'pressylo'
										) }
										minValue={ 0 }
										maxValue={ 720 }
										value={ stage.time_limit_hours }
										onChange={ ( hours ) =>
											change( key, {
												time_limit_hours: hours,
											} )
										}
									/>
									<Switch
										isSelected={ stage.needs_other_person }
										onChange={ ( isNeeded ) =>
											change( key, {
												needs_other_person: isNeeded,
											} )
										}
									>
										{ __(
											'Not by the writer of the article',
											'pressylo'
										) }
									</Switch>
									<ChecklistFields
										items={ stage.checklist }
										rules={ rules }
										onChange={ ( checklist ) =>
											change( key, { checklist } )
										}
									/>
								</>
							) }
						</section>
					);
				} ) }
		</Dialog>
	);
}

export default function WorkflowPage() {
	const list = useAction( listWorkflows, {} );
	const [ opened, setOpened ] = useState< WorkflowChoice | null >( null );
	return (
		<>
			<PageHeader
				title={ __( 'Workflow', 'pressylo' ) }
				description={ __(
					'Choose how many people look at an article before readers see it.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ list ] }>
				{ () => (
					<Card>
						{ list.data!.workflows.map( ( workflow ) => (
							<Row
								key={ workflow.key }
								name={ workflow.label }
								title={
									<span className="flex flex-wrap items-center gap-2">
										{ workflow.label }
										{ workflow.is_start && (
											<Badge tone="success">
												{ __(
													'In use for all',
													'pressylo'
												) }
											</Badge>
										) }
										{ workflow.section_ids.length > 0 && (
											<Badge>
												{ sprintf(
													/* translators: %d: number of sections. */
													_n(
														'%d section',
														'%d sections',
														workflow.section_ids
															.length,
														'pressylo'
													),
													workflow.section_ids.length
												) }
											</Badge>
										) }
									</span>
								}
								end={
									<Button
										onPress={ () => setOpened( workflow ) }
									>
										{ __( 'Change', 'pressylo' ) }
									</Button>
								}
							>
								{ workflow.stages.length
									? workflow.stages
											.map( ( { key } ) =>
												nameStage( key )
											)
											.join( ' → ' )
									: __(
											'Whoever may publish does so at once.',
											'pressylo'
										) }
							</Row>
						) ) }
					</Card>
				) }
			</Loaded>
			{ opened && (
				<WorkflowDialog
					workflow={ opened }
					rules={ list.data!.rules }
					onClose={ () => setOpened( null ) }
				/>
			) }
		</>
	);
}
