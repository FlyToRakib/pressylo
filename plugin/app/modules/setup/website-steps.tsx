/**
 * How the website looks, what AI may do, who finds it and how fast it is.
 */
import { Loaded, useOpened } from '@pressylo/app';
import {
	type ActionInput,
	type ActionOutput,
	can,
	isModuleOn,
	runAction,
	useAction,
} from '@pressylo/data';
import { getButtonClasses, Notice, RadioField, Switch } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { type AiServices, listAiProviders } from '../ai/ai-actions';
import { ProviderCard } from '../ai/provider-card';
import {
	AppearanceField,
	getAppearance,
	Preview,
	updateAppearance,
	type Values,
} from '../front-page/appearance-page';
import { listRobots, type Robot } from '../seo/seo-actions';
import {
	getAddresses,
	getLabels,
	updateAddresses,
} from '../settings/addresses-page';
import { getStatus } from '../speed/speed-actions';
import { InUse } from '../speed/speed-screen';
import { getSettings, type Setup, updateSettings } from './setup-actions';
import { StepFrame, useStep } from './step-frame';

type Appearance = ActionOutput< 'front_page.get_appearance' >;

/** What fits the kind of newspaper, as far as the theme knows it. */
function getProposedLook( setup: Setup, { fields, values }: Appearance ) {
	const isTouched = setup.steps.some(
		( { key, state } ) => key === 'look' && state === 'done'
	);
	const look = setup.kinds.find( ( { key } ) => key === setup.kind )?.look;
	const proposed: Values = {};
	if ( setup.has_articles || isTouched || ! look ) {
		return proposed;
	}
	for ( const [ key, value ] of Object.entries( look ) ) {
		const choice = fields
			.find( ( field ) => field.key === key )
			?.choices.find( ( one ) => one.value === value );
		if ( choice && values[ key ] !== value ) {
			// The color of the brand was perhaps chosen a minute ago.
			const { accent_color: _color, ...rest } = choice.sets;
			Object.assign( proposed, rest, { [ key ]: value } );
		}
	}
	return proposed;
}

function LookQuestions( { appearance }: { appearance: Appearance } ) {
	const { setup } = useStep();
	const [ changes, setChanges ] = useState< Values >( () =>
		getProposedLook( setup, appearance )
	);
	const values = { ...appearance.values, ...changes };
	return (
		<StepFrame
			step="look"
			title={ __( 'How should the website look?', 'pressylo' ) }
			text={ __(
				'The picture shows your real front page. Nothing changes before you save.',
				'pressylo'
			) }
			onSave={ async () => {
				if ( Object.keys( changes ).length ) {
					await runAction( updateAppearance, { values: changes } );
				}
			} }
		>
			{ ! setup.is_our_theme && (
				<Notice
					action={
						<a
							href={ setup.themes_url }
							target="_blank"
							rel="noreferrer"
							className={ getButtonClasses() }
						>
							{ __( 'Look at Pressylo Daily', 'pressylo' ) }
						</a>
					}
				>
					{ __(
						'Your present theme stays. Pressylo Daily is our free newspaper theme, made for everything Pressylo can do.',
						'pressylo'
					) }
				</Notice>
			) }
			{ appearance.fields.length > 0 && (
				<div className="grid items-start gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
					<div className="grid gap-5">
						{ appearance.fields.map( ( field ) => (
							<AppearanceField
								key={ field.key }
								field={ field }
								value={ values[ field.key ] ?? '' }
								error={ undefined }
								onChange={ ( added ) =>
									setChanges( { ...changes, ...added } )
								}
							/>
						) ) }
					</div>
					<Preview url={ appearance.preview_url } values={ values } />
				</div>
			) }
		</StepFrame>
	);
}

export function LookStep() {
	const appearance = useAction( getAppearance, {} );
	return (
		<Loaded questions={ [ appearance ] }>
			{ () => <LookQuestions appearance={ appearance.data! } /> }
		</Loaded>
	);
}

type Amount = 'off' | 'suggest' | 'automatic';

function findAmount( tasks: AiServices[ 'tasks' ] ): Amount {
	if ( tasks.every( ( { level } ) => level === 'off' ) ) {
		return 'off';
	}
	return tasks.some( ( { level } ) => level === 'automatic' )
		? 'automatic'
		: 'suggest';
}

function AiQuestions( { services }: { services: AiServices } ) {
	const { providers, tasks } = services;
	const present = useOpened( findAmount( tasks ) );
	const [ amount, setAmount ] = useState< string >( present );
	const isConnected = providers.some( ( one ) => one.is_connected );
	return (
		<StepFrame
			step="ai"
			title={ __( 'Do you want help from AI?', 'pressylo' ) }
			text={ __(
				'It is not needed. Everything works without it, and you can connect it at any time.',
				'pressylo'
			) }
			onSave={ async () => {
				if ( isConnected && amount !== present ) {
					await runAction( updateSettings, {
						section: 'ai',
						values: {
							levels: Object.fromEntries(
								tasks.map(
									( { key, automatic_text: text } ) => [
										key,
										amount === 'automatic' && ! text
											? 'suggest'
											: amount,
									]
								)
							),
						},
					} );
				}
			} }
		>
			<ProviderCard />
			{ isConnected && (
				<RadioField
					label={ __( 'How much may AI do?', 'pressylo' ) }
					value={ amount }
					onChange={ setAmount }
					choices={ [
						{
							value: 'suggest',
							label: __(
								'It suggests, people decide',
								'pressylo'
							),
							help: __( 'A good start.', 'pressylo' ),
						},
						{
							value: 'automatic',
							label: __(
								'It also does small work by itself',
								'pressylo'
							),
							help: __(
								'For example descriptions of pictures. Settings, AI shows each task.',
								'pressylo'
							),
						},
						{
							value: 'off',
							label: __( 'Nothing for now', 'pressylo' ),
						},
					] }
				/>
			) }
		</StepFrame>
	);
}

export function AiStep() {
	const services = useAction( listAiProviders, {} );
	return (
		<Loaded questions={ [ services ] }>
			{ () => <AiQuestions services={ services.data! } /> }
		</Loaded>
	);
}

type Style = ActionInput< 'articles.update_address_settings' >[ 'style' ];

const TRAINING = [ 'training' ];
const ALL_AI = [ 'training', 'ai_search', 'user_request' ];

function findAccess( refused: string[] | undefined ) {
	if ( ! refused ) {
		return 'all';
	}
	return refused === ALL_AI ? 'none' : 'no_training';
}

interface FoundProps {
	addresses: ActionOutput< 'articles.get_address_settings' >;
	robots: Robot[];
	search: Record< string, unknown >;
	/** Empty when the module is off. */
	counting: Record< string, unknown > | undefined;
}

function SearchQuestions( {
	addresses,
	robots,
	search,
	counting,
}: FoundProps ) {
	const { setup } = useStep();
	// A new website starts with good addresses, also when WordPress has only numbers.
	const isFirstTime =
		! setup.has_articles &&
		setup.steps.some(
			( { key, state } ) => key === 'search' && state === 'open'
		);
	const [ style, setStyle ] = useState(
		isFirstTime && addresses.style === 'wordpress'
			? 'section_number_words'
			: addresses.style
	);
	const oldRefused = search.refused_robots as string[];
	const getNames = ( purposes: string[] ) =>
		robots
			.filter( ( { purpose } ) => purposes.includes( purpose ) )
			.map( ( { name } ) => name );
	const present = useOpened(
		[ ALL_AI, TRAINING ].find( ( purposes ) =>
			getNames( purposes ).every( ( name ) =>
				oldRefused.includes( name )
			)
		)
	);
	const presentAccess = findAccess( present );
	const [ access, setAccess ] = useState< string >( presentAccess );
	const [ isCounting, setCounting ] = useState(
		Boolean( counting?.is_counting )
	);
	const [ hasIndexNow, setIndexNow ] = useState(
		Boolean( search.has_index_now )
	);
	const labels = getLabels();

	const save = async () => {
		if ( ! setup.has_articles && style !== addresses.style ) {
			await runAction( updateAddresses, { style: style as Style } );
		}
		const others = oldRefused.filter(
			( name ) => ! getNames( ALL_AI ).includes( name )
		);
		const refused = {
			all: [],
			no_training: getNames( TRAINING ),
			none: getNames( ALL_AI ),
		}[ access ];
		await runAction( updateSettings, {
			section: 'search',
			values: {
				has_index_now: hasIndexNow,
				...( access !== presentAccess &&
					refused && { refused_robots: [ ...others, ...refused ] } ),
			},
		} );
		if ( counting && isCounting !== counting.is_counting ) {
			await runAction( updateSettings, {
				section: 'analytics',
				values: { is_counting: isCounting },
			} );
		}
	};

	return (
		<StepFrame
			step="search"
			title={ __( 'How do readers find you?', 'pressylo' ) }
			text={ __(
				'Search engines get everything they need by themselves. Only these things are your decision.',
				'pressylo'
			) }
			onSave={ save }
		>
			{ setup.has_articles ? (
				<Notice>
					{ __(
						'The addresses of your articles stay as they are.',
						'pressylo'
					) }
				</Notice>
			) : (
				<RadioField
					label={ __( 'How an address looks', 'pressylo' ) }
					value={ style }
					onChange={ setStyle }
					choices={ Object.entries( labels ).map(
						( [ value, label ] ) => ( {
							value,
							label,
							help:
								addresses.styles.find(
									( { key } ) => key === value
								)?.example ?? '',
						} )
					) }
				/>
			) }
			<RadioField
				label={ __(
					'May AI services read your articles?',
					'pressylo'
				) }
				value={ access }
				onChange={ setAccess }
				choices={ [
					{
						value: 'all',
						label: __( 'Yes, all of them', 'pressylo' ),
					},
					{
						value: 'no_training',
						label: __(
							'Only those that name you as a source',
							'pressylo'
						),
						help: __(
							'Services that only collect texts to train AI are asked to stay away.',
							'pressylo'
						),
					},
					{
						value: 'none',
						label: __( 'No', 'pressylo' ),
						help: __(
							'You are not named in their answers then.',
							'pressylo'
						),
					},
				] }
			/>
			<div className="grid gap-4">
				{ counting && (
					<div>
						<Switch
							isSelected={ isCounting }
							onChange={ setCounting }
						>
							{ __( 'Count visits', 'pressylo' ) }
						</Switch>
						<p className="text-muted">
							{ __(
								'Counted are the article, the kind of device, the website a reader came from, and how far they read. It happens on your own server, without cookies and without names. Single visits are deleted after a day, and only sums for each day stay. After 13 months, they become sums for each month.',
								'pressylo'
							) }
						</p>
					</div>
				) }
				<div>
					<Switch isSelected={ hasIndexNow } onChange={ setIndexNow }>
						{ __( 'Tell search engines about news', 'pressylo' ) }
					</Switch>
					<p className="text-muted">
						{ __(
							'After publishing, the address of the article goes to IndexNow. Bing and others then look at it at once.',
							'pressylo'
						) }
					</p>
				</div>
			</div>
		</StepFrame>
	);
}

export function SearchStep() {
	const hasCounting = isModuleOn( 'analytics' ) && can( 'manage_settings' );
	const addresses = useAction( getAddresses, {} );
	const robots = useAction( listRobots, {} );
	const search = useAction( getSettings, { section: 'search' } );
	const counting = useAction(
		getSettings,
		{ section: 'analytics' },
		{ isEnabled: hasCounting }
	);
	return (
		<Loaded
			questions={ [
				addresses,
				robots,
				search,
				...( hasCounting ? [ counting ] : [] ),
			] }
		>
			{ () => (
				<SearchQuestions
					addresses={ addresses.data! }
					robots={ robots.data!.robots }
					search={ search.data!.values }
					counting={ counting.data?.values }
				/>
			) }
		</Loaded>
	);
}

export function SpeedStep() {
	const status = useAction( getStatus, {} );
	return (
		<StepFrame
			step="speed"
			title={ __( 'Is the website fast?', 'pressylo' ) }
			text={ __(
				'A cache keeps finished pages, so many readers can come at once. One is enough.',
				'pressylo'
			) }
		>
			<Loaded questions={ [ status ] }>
				{ () => (
					<div className="grid gap-4">
						{ status.data!.problems.map( ( problem ) => (
							<Notice key={ problem } tone="warning">
								{ problem }
							</Notice>
						) ) }
						<InUse status={ status.data! } />
					</div>
				) }
			</Loaded>
		</StepFrame>
	);
}
