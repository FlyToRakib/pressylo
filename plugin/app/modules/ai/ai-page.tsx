/**
 * How much AI does, and what it may cost.
 */
import { SettingsForm } from '@pressylo/app';
import { useAction } from '@pressylo/data';
import {
	Button,
	Card,
	IconButton,
	NumberField,
	PageHeader,
	RadioField,
	SelectField,
	Switch,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Plus, Trash2 } from 'lucide-react';
import { type AiServices, listAiProviders } from './ai-actions';
import { ArchiveRepairCard } from './archive-repair-card';
import { ProviderCard } from './provider-card';
import { UsageCard } from './usage-card';

interface WordRule {
	use: string;
	avoid: string;
}

interface Values {
	levels: Record< string, string >;
	strengths: Record< string, string >;
	house_style: string;
	word_rules: WordRule[];
	monthly_limit: number;
	person_limit: number;
	sends_embargoed: boolean;
	searches_web: boolean;
	reader_label: string;
	repairs_in_a_day: number;
}

interface PartProps {
	values: Values;
	errors: Record< string, string >;
	change: ( changes: Partial< Values > ) => void;
}

function Tasks( {
	values,
	change,
	tasks,
}: PartProps & { tasks: AiServices[ 'tasks' ] } ) {
	return (
		<Card title={ __( 'What AI does', 'pressylo' ) }>
			<ul className="grid gap-5">
				{ tasks.map(
					( {
						key,
						label,
						level,
						automatic_text: automaticText,
						is_strong: isStrong,
					} ) => {
						const chosen = values.levels[ key ] ?? level;
						return (
							<li
								key={ key }
								className="grid gap-2 sm:grid-cols-[1fr_12rem_12rem] sm:gap-4"
							>
								<div>
									<strong>{ label }</strong>
									{ automaticText &&
										chosen === 'automatic' && (
											<p className="text-muted">
												{ automaticText }
											</p>
										) }
								</div>
								<SelectField
									label={ sprintf(
										/* translators: %s: a task. */
										__( 'Who does it: %s', 'pressylo' ),
										label
									) }
									isLabelHidden
									choices={ [
										{
											value: 'off',
											label: __(
												'People, by hand',
												'pressylo'
											),
										},
										{
											value: 'suggest',
											label: __(
												'AI suggests',
												'pressylo'
											),
										},
										...( automaticText
											? [
													{
														value: 'automatic',
														label: __(
															'AI does it',
															'pressylo'
														),
													},
												]
											: [] ),
									] }
									value={ chosen }
									onChange={ ( value ) =>
										change( {
											levels: {
												...values.levels,
												[ key ]: value,
											},
										} )
									}
								/>
								<SelectField
									label={ sprintf(
										/* translators: %s: a task. */
										__( 'Model: %s', 'pressylo' ),
										label
									) }
									isLabelHidden
									isDisabled={ chosen === 'off' }
									choices={ [
										{
											value: 'own',
											label: __(
												'Model that fits',
												'pressylo'
											),
										},
										{
											value: 'quick',
											label: __(
												'Quick and cheap',
												'pressylo'
											),
										},
										{
											value: 'strong',
											label: __( 'Strong', 'pressylo' ),
										},
									] }
									value={ values.strengths[ key ] ?? 'own' }
									onChange={ ( value ) =>
										change( {
											strengths: {
												...values.strengths,
												[ key ]: value,
											},
										} )
									}
								/>
								{ isStrong && (
									<span className="sr-only">
										{ __(
											'Uses the strong model.',
											'pressylo'
										) }
									</span>
								) }
							</li>
						);
					}
				) }
			</ul>
		</Card>
	);
}

function HouseStyle( { values, errors, change }: PartProps ) {
	const rules = values.word_rules;
	const setRule = ( place: number, changes: Partial< WordRule > ) =>
		change( {
			word_rules: rules.map( ( rule, other ) =>
				other === place ? { ...rule, ...changes } : rule
			),
		} );
	return (
		<Card title={ __( 'Our style', 'pressylo' ) }>
			<div className="grid gap-4">
				<TextField
					label={ __( 'How we write', 'pressylo' ) }
					help={ __(
						'Sent with every request for a text.',
						'pressylo'
					) }
					rows={ 6 }
					maxLength={ 6000 }
					value={ values.house_style }
					error={ errors.house_style }
					onChange={ ( text ) => change( { house_style: text } ) }
				/>
				<fieldset className="grid gap-3">
					<legend className="font-semibold">
						{ __( 'Our words', 'pressylo' ) }
					</legend>
					{ rules.map( ( { use, avoid }, place ) => (
						<div key={ place } className="flex items-end gap-2">
							<TextField
								label={ __( 'We write', 'pressylo' ) }
								className="min-w-0 flex-1"
								maxLength={ 100 }
								value={ use }
								error={ errors[ `word_rules.${ place }.use` ] }
								onChange={ ( text ) =>
									setRule( place, { use: text } )
								}
							/>
							<TextField
								label={ __( 'Not', 'pressylo' ) }
								className="min-w-0 flex-1"
								maxLength={ 100 }
								value={ avoid }
								error={
									errors[ `word_rules.${ place }.avoid` ]
								}
								onChange={ ( text ) =>
									setRule( place, { avoid: text } )
								}
							/>
							<IconButton
								icon={ Trash2 }
								label={ sprintf(
									/* translators: %s: a word. */
									__( 'Remove: %s', 'pressylo' ),
									use || avoid
								) }
								onPress={ () =>
									change( {
										word_rules: rules.filter(
											( _, other ) => other !== place
										),
									} )
								}
							/>
						</div>
					) ) }
					<Button
						icon={ Plus }
						className="justify-self-start"
						onPress={ () =>
							change( {
								word_rules: [
									...rules,
									{ use: '', avoid: '' },
								],
							} )
						}
					>
						{ __( 'Add a word', 'pressylo' ) }
					</Button>
				</fieldset>
			</div>
		</Card>
	);
}

function Limits( { values, errors, change }: PartProps ) {
	return (
		<Card title={ __( 'Limits', 'pressylo' ) }>
			<div className="grid gap-4 sm:grid-cols-2">
				<NumberField
					label={ __( 'Most money in a month', 'pressylo' ) }
					unit="US$"
					minValue={ 0 }
					maxValue={ 1_000_000 }
					value={ values.monthly_limit }
					error={ errors.monthly_limit }
					help={ __(
						'Then AI pauses and people work on by hand. 0 means no limit.',
						'pressylo'
					) }
					onChange={ ( money ) => change( { monthly_limit: money } ) }
				/>
				<NumberField
					label={ __( 'Most money for each person', 'pressylo' ) }
					unit="US$"
					minValue={ 0 }
					maxValue={ 1_000_000 }
					value={ values.person_limit }
					error={ errors.person_limit }
					help={ __( '0 means no limit.', 'pressylo' ) }
					onChange={ ( money ) => change( { person_limit: money } ) }
				/>
				<NumberField
					label={ __(
						'Automatic repairs in a day, at most',
						'pressylo'
					) }
					minValue={ 1 }
					maxValue={ 5000 }
					value={ values.repairs_in_a_day }
					error={ errors.repairs_in_a_day }
					onChange={ ( count ) =>
						change( { repairs_in_a_day: count } )
					}
				/>
			</div>
		</Card>
	);
}

const Honesty = ( { values, change }: PartProps ) => (
	<Card title={ __( 'Readers and sources', 'pressylo' ) }>
		<div className="grid gap-4">
			<RadioField
				label={ __( 'Tell readers that AI has helped', 'pressylo' ) }
				choices={ [
					{
						value: 'written',
						label: __( 'When AI wrote the text', 'pressylo' ),
					},
					{
						value: 'all',
						label: __( 'Also when it only helped', 'pressylo' ),
					},
					{ value: 'none', label: __( 'Never', 'pressylo' ) },
				] }
				value={ values.reader_label }
				onChange={ ( label ) => change( { reader_label: label } ) }
			/>
			<Switch
				isSelected={ values.searches_web }
				onChange={ ( isOn ) => change( { searches_web: isOn } ) }
			>
				{ __(
					'AI may search the internet for facts. The service takes extra money for it.',
					'pressylo'
				) }
			</Switch>
			<Switch
				isSelected={ values.sends_embargoed }
				onChange={ ( isOn ) => change( { sends_embargoed: isOn } ) }
			>
				{ __(
					'Articles with an embargo may be sent to the AI service.',
					'pressylo'
				) }
			</Switch>
			<p className="text-muted">
				{ __(
					'Never sent: news tips, subscribers, contacts of advertisers and accounts.',
					'pressylo'
				) }
			</p>
		</div>
	</Card>
);

export default function AiPage() {
	const services = useAction( listAiProviders, {} );
	return (
		<>
			<PageHeader
				title={ __( 'AI', 'pressylo' ) }
				description={ __(
					'You decide for each task how much AI does. Everything also works without it.',
					'pressylo'
				) }
			/>
			<div className="grid gap-4">
				<ProviderCard />
				<SettingsForm< Values > section="ai">
					{ ( { values, errors, change } ) => {
						const props = { values, errors, change };
						return (
							<>
								{ services.data && (
									<Tasks
										{ ...props }
										tasks={ services.data.tasks }
									/>
								) }
								<Limits { ...props } />
								<Honesty { ...props } />
								<HouseStyle { ...props } />
							</>
						);
					} }
				</SettingsForm>
				<UsageCard />
				<ArchiveRepairCard />
			</div>
		</>
	);
}
