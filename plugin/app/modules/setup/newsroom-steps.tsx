/**
 * What kind of newspaper it is, its sections and its team.
 */
import { Loaded } from '@pressylo/app';
import {
	defineAction,
	getStart,
	isModuleOn,
	runAction,
	useAction,
} from '@pressylo/data';
import {
	Button,
	Checkbox,
	RadioField,
	showError,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import {
	createSection,
	listSections,
	type Term,
	updateSection,
} from '../taxonomy/taxonomy-actions';
import {
	type Kind,
	type Setup,
	type StepKey,
	updateSettings,
} from './setup-actions';
import { StepFrame, useSaveStep, useStep } from './step-frame';

const listWorkflows = defineAction( 'workflow.list_workflows', 'GET' );
const updateWorkflow = defineAction( 'workflow.update_workflow', 'POST' );

const isSame = ( a: string, b: string ) =>
	a.trim().toLowerCase() === b.trim().toLowerCase();

/** Sections that fit and do not exist yet. */
const getMissing = ( setup: Setup, kind: string, sections: Term[] ) =>
	( setup.kinds.find( ( { key } ) => key === kind )?.sections ?? [] ).filter(
		( name ) =>
			! sections.some( ( section ) => isSame( section.name, name ) )
	);

/** The first section of WordPress has no real name. */
const findNameless = ( sections: Term[] ) =>
	sections.find(
		( { is_default: isDefault, slug } ) =>
			isDefault && slug === 'uncategorized'
	);

async function saveSections( names: string[], nameless: Term | undefined ) {
	for ( const name of names ) {
		await runAction( createSection, { name } );
	}
	if ( nameless ) {
		await runAction( updateSection, {
			section_id: nameless.id,
			name: __( 'News', 'pressylo' ),
			slug: 'news',
		} );
	}
}

/** Kinds of articles that fit. An existing newspaper keeps all. */
async function saveFormats( setup: Setup, kind: string ) {
	const formats = setup.kinds.find( ( { key } ) => key === kind )?.formats;
	if ( formats && ! setup.has_articles && isModuleOn( 'articles' ) ) {
		await runAction( updateSettings, {
			section: 'editorial',
			values: { used_formats: formats },
		} );
		getStart().used_formats = formats;
	}
}

function KindQuestion( { sections }: { sections: Term[] } ) {
	const { setup, goOn } = useStep();
	const [ kind, setKind ] = useState( setup.kind || 'daily' );
	const [ isWorking, setWorking ] = useState( false );
	const save = useSaveStep();

	const takeRecommended = async () => {
		setWorking( true );
		try {
			await saveSections(
				getMissing( setup, kind, sections ).filter(
					( name ) => ! isSame( name, __( 'News', 'pressylo' ) )
				),
				findNameless( sections )
			);
			await saveFormats( setup, kind );
			const { mutateAsync } = save;
			await mutateAsync( { step: 'kind', kind: kind as Kind } );
			await mutateAsync( { step: 'sections' } );
			// These have a good setting from the start.
			const left: StepKey[] = [ 'team', 'look', 'ai' ];
			for ( const step of left ) {
				await mutateAsync( { step, is_skipped: true } );
			}
			goOn( 'search' );
		} catch ( error ) {
			showError( error as Error );
			setWorking( false );
		}
	};

	return (
		<StepFrame
			step="kind"
			title={ __( 'What kind of newspaper is it?', 'pressylo' ) }
			text={ __(
				'Pressylo proposes sections, a look and kinds of articles that fit.',
				'pressylo'
			) }
			onSave={ async () => {
				await saveFormats( setup, kind );
				return { kind: kind as Kind };
			} }
			extra={
				! setup.has_articles && (
					<Button
						isPending={ isWorking }
						onPress={ () => void takeRecommended() }
					>
						{ __( 'Use recommended settings', 'pressylo' ) }
					</Button>
				)
			}
		>
			<RadioField
				label={ __( 'Kind', 'pressylo' ) }
				value={ kind }
				onChange={ setKind }
				choices={ [
					{
						value: 'daily',
						label: __( 'Daily newspaper', 'pressylo' ),
						help: __(
							'News of the country and the world, all day.',
							'pressylo'
						),
					},
					{
						value: 'local',
						label: __( 'Local news', 'pressylo' ),
						help: __( 'One town or region.', 'pressylo' ),
					},
					{
						value: 'magazine',
						label: __( 'Magazine', 'pressylo' ),
						help: __(
							'Longer stories, few in a week.',
							'pressylo'
						),
					},
					{
						value: 'own',
						label: __( 'My own mix', 'pressylo' ),
						help: __(
							'You choose the sections yourself.',
							'pressylo'
						),
					},
				] }
			/>
		</StepFrame>
	);
}

export function KindStep() {
	const sections = useAction( listSections, {} );
	return (
		<Loaded questions={ [ sections ] }>
			{ () => <KindQuestion sections={ sections.data!.items } /> }
		</Loaded>
	);
}

interface Proposal {
	name: string;
	isChosen: boolean;
}

function SectionQuestions( { sections }: { sections: Term[] } ) {
	const { setup } = useStep();
	const nameless = findNameless( sections );
	const [ proposals, setProposals ] = useState< Proposal[] >( () =>
		getMissing( setup, setup.kind, sections ).map( ( name ) => ( {
			name,
			// An existing website has its sections.
			isChosen: ! setup.has_articles,
		} ) )
	);
	const change = ( place: number, changes: Partial< Proposal > ) =>
		setProposals(
			proposals.map( ( proposal, index ) =>
				index === place ? { ...proposal, ...changes } : proposal
			)
		);
	const known = sections.filter( ( section ) => section !== nameless );

	const save = async () => {
		const names = proposals
			.filter( ( { name, isChosen } ) => isChosen && name.trim() )
			.map( ( { name } ) => name.trim() )
			// Written twice, or the name that the first section gets.
			.filter(
				( name, place, all ) =>
					all.findIndex( ( one ) => isSame( one, name ) ) === place &&
					! known.some( ( section ) =>
						isSame( section.name, name )
					) &&
					! ( nameless && isSame( name, __( 'News', 'pressylo' ) ) )
			);
		await saveSections( names, nameless );
	};

	return (
		<StepFrame
			step="sections"
			title={ __( 'Which sections do you have?', 'pressylo' ) }
			text={ __(
				'They become the menu of the website. Every article belongs to one.',
				'pressylo'
			) }
			onSave={ save }
		>
			{ known.length > 0 && (
				<div>
					<h3 className="font-semibold">
						{ __( 'You have these', 'pressylo' ) }
					</h3>
					<p className="mt-1 text-muted">
						{ known.map( ( { name } ) => name ).join( ' · ' ) }
					</p>
				</div>
			) }
			<fieldset className="grid gap-2">
				<legend className="mb-1.5 font-semibold">
					{ __( 'Add these', 'pressylo' ) }
				</legend>
				{ proposals.map( ( { name, isChosen }, place ) => (
					<div
						key={ place }
						className="grid grid-cols-[1.75rem_minmax(0,20rem)] items-center gap-1"
					>
						<Checkbox
							label={ sprintf(
								/* translators: %s: name of a section. */
								__( 'Add “%s”', 'pressylo' ),
								name
							) }
							isSelected={ isChosen }
							onChange={ ( isOn ) =>
								change( place, { isChosen: isOn } )
							}
						/>
						<TextField
							label={ __( 'Name of the section', 'pressylo' ) }
							isLabelHidden
							value={ name }
							maxLength={ 200 }
							isDisabled={ ! isChosen }
							onChange={ ( text ) =>
								change( place, { name: text } )
							}
						/>
					</div>
				) ) }
				<div>
					<Button
						icon={ Plus }
						onPress={ () =>
							setProposals( [
								...proposals,
								{ name: '', isChosen: true },
							] )
						}
					>
						{ __( 'Another section', 'pressylo' ) }
					</Button>
				</div>
			</fieldset>
			{ nameless && (
				<p className="text-muted">
					{ __(
						'The section “Uncategorized” of WordPress is called “News” from now on. It takes articles for which nobody chose a section.',
						'pressylo'
					) }
				</p>
			) }
		</StepFrame>
	);
}

export function SectionsStep() {
	const { setup } = useStep();
	const sections = useAction( listSections, {} );
	return (
		<Loaded questions={ [ sections ] }>
			{ () => (
				// The answer of the step before may come a moment later.
				<SectionQuestions
					key={ setup.kind }
					sections={ sections.data!.items }
				/>
			) }
		</Loaded>
	);
}

type Workflow = 'free' | 'simple' | 'standard' | 'strict';

function TeamQuestion( { present }: { present: Workflow } ) {
	const [ workflow, setWorkflow ] = useState< string >( present );
	return (
		<StepFrame
			step="team"
			title={ __( 'How many are you?', 'pressylo' ) }
			text={ __(
				'This decides who looks at an article before it is published.',
				'pressylo'
			) }
			onSave={ async () => {
				if ( workflow !== present ) {
					await runAction( updateWorkflow, {
						workflow: workflow as Workflow,
						is_start: true,
					} );
				}
			} }
		>
			<RadioField
				label={ __( 'Team', 'pressylo' ) }
				value={ workflow }
				onChange={ setWorkflow }
				choices={ [
					{
						value: 'free',
						label: __( 'Only me, or a few', 'pressylo' ),
						help: __(
							'Who may publish does it at once. No approval.',
							'pressylo'
						),
					},
					{
						value: 'simple',
						label: __( 'A small team', 'pressylo' ),
						help: __(
							'Somebody else looks at each article before it is published.',
							'pressylo'
						),
					},
					{
						value: 'standard',
						label: __( 'A large newsroom', 'pressylo' ),
						help: __(
							'Section editors and copy editors approve one after the other.',
							'pressylo'
						),
					},
					...( present === 'strict'
						? [
								{
									value: 'strict',
									label: __(
										'As it is: with fact check and legal check',
										'pressylo'
									),
								},
							]
						: [] ),
				] }
			/>
		</StepFrame>
	);
}

export function TeamStep() {
	const workflows = useAction( listWorkflows, {} );
	return (
		<Loaded questions={ [ workflows ] }>
			{ () => (
				<TeamQuestion
					present={
						( workflows.data!.workflows.find(
							( { is_start: isStart } ) => isStart
						)?.key ?? 'free' ) as Workflow
					}
				/>
			) }
		</Loaded>
	);
}
