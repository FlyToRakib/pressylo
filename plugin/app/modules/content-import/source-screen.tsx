/**
 * One source: how it is connected, its rules and whether it may publish.
 */
import {
	Form,
	type FormField,
	Loaded,
	NotFound,
	Question,
	useSectionChoices,
	RecordHistory,
} from '@pressylo/app';
import { can, isModuleOn, useAction, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	Notice,
	PageHeader,
	showError,
	showMessage,
} from '@pressylo/ui';
import { useNavigate, useParams } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { RefreshCw, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
	deleteSource,
	listSources,
	runSource,
	type Source,
	stopPublishing,
	trustSource,
	updateSource,
} from './import-actions';
import { getLicences } from '../media-library/media-actions';
import {
	getAiSteps,
	getPathNames,
	getResults,
	getRights,
} from './import-names';
import { AppExample, AuthorField, TableImport } from './source-parts';

const splitWords = ( text: unknown ) =>
	String( text )
		.split( /[,\n]/ )
		.map( ( word ) => word.trim() )
		.filter( Boolean );

const isWrittenByAi = ( step: unknown ) =>
	step === 'summary' || step === 'article';

function Trust( { source }: { source: Source } ) {
	const [ isAsking, setAsking ] = useState( false );
	const finish = { onFinished: () => setAsking( false ) };
	const trust = useChange( trustSource, finish );
	const stop = useChange( stopPublishing, finish );
	const { is_trusted: isTrusted } = source;
	return (
		<Card title={ __( 'Publish without a person', 'pressylo' ) }>
			<div className="grid justify-items-start gap-3">
				<p>
					{ isTrusted
						? sprintf(
								/* translators: %s: name of a person. */
								__(
									'Articles go online when all checks are passed. %s has allowed it.',
									'pressylo'
								),
								source.trusted_by_name
							)
						: __(
								'Articles become drafts. A person publishes them.',
								'pressylo'
							) }
				</p>
				<p className="text-muted">
					{ __(
						'The checks: complete, not published before, with a source, not copied, no sensitive subject, not too many. Until somebody has read it, an article has only your own ads and is not in search engines.',
						'pressylo'
					) }
				</p>
				{ isTrusted && can( 'publish_articles' ) && (
					<Button
						kind="danger"
						isPending={ stop.isPending }
						onPress={ () =>
							stop.mutate(
								{ source_id: source.id },
								{ onError: showError }
							)
						}
					>
						{ __( 'Stop it', 'pressylo' ) }
					</Button>
				) }
				{ ! isTrusted && can( 'trust_import_sources' ) && (
					<Button
						isDisabled={ source.rights === 'facts_only' }
						onPress={ () => setAsking( true ) }
					>
						{ __( 'Allow it', 'pressylo' ) }
					</Button>
				) }
			</div>
			{ isAsking && (
				<Question
					title={ sprintf(
						/* translators: %s: name of a source. */
						__( 'Let "%s" publish by itself?', 'pressylo' ),
						source.name
					) }
					confirmLabel={ __( 'Allow it', 'pressylo' ) }
					isPending={ trust.isPending }
					error={ trust.error }
					onConfirm={ () =>
						trust.mutate( {
							source_id: source.id,
							version: source.version,
							is_trusted: true,
						} )
					}
					onClose={ () => setAsking( false ) }
				>
					{ __(
						'You answer for what goes online. You can stop it at any time.',
						'pressylo'
					) }
				</Question>
			) }
		</Card>
	);
}

function SourceForm( { source }: { source: Source } ) {
	const sections = useSectionChoices();
	const { rules, source_type: type } = source;
	const isFetched = type === 'feed' || type === 'api';
	const fields: FormField[] = [
		{
			name: 'name',
			label: __( 'Name', 'pressylo' ),
			kind: 'text',
			isRequired: true,
			maxLength: 120,
		},
		{
			name: 'status',
			label: __( 'Switched on', 'pressylo' ),
			kind: 'switch',
		},
		...( isFetched
			? ( [
					{
						name: 'url',
						label: __( 'Address', 'pressylo' ),
						kind: 'text',
						isRequired: true,
					},
					{
						name: 'minutes_between',
						label: __( 'Look every', 'pressylo' ),
						kind: 'number',
						unit: __( 'minutes', 'pressylo' ),
						minValue: 15,
						maxValue: 1440,
					},
					{
						name: 'secret',
						label: __( 'Password', 'pressylo' ),
						help: source.has_secret
							? __(
									'One is saved. Enter a new one to replace it.',
									'pressylo'
								)
							: __(
									'Only when the service wants one. It is sent as "Authorization", e.g. "Bearer abc".',
									'pressylo'
								),
						kind: 'text',
						isExtra: true,
					},
				] as FormField[] )
			: [] ),
		{
			name: 'rights',
			label: __( 'May you print its texts?', 'pressylo' ),
			kind: 'radio',
			choices: getRights(),
		},
		{
			name: 'result_mode',
			label: __( 'What comes from it?', 'pressylo' ),
			kind: 'radio',
			choices: getResults(),
			isShown: ( { rights } ) => rights !== 'facts_only',
		},
		{
			name: 'image_licence',
			label: __( 'May you use its pictures?', 'pressylo' ),
			kind: 'choice',
			choices: [
				{ value: '', label: __( 'No', 'pressylo' ) },
				...getLicences(),
			],
			isShown: ( { rights } ) => rights !== 'facts_only',
		},
		{
			name: 'text_length',
			label: __( 'How much of the text?', 'pressylo' ),
			kind: 'radio',
			choices: [
				{ value: 'full', label: __( 'All of it', 'pressylo' ) },
				{
					value: 'short',
					label: __(
						'The beginning, with a link to the original',
						'pressylo'
					),
				},
			],
			isShown: ( { rights, ai_step: step } ) =>
				rights !== 'facts_only' && ! isWrittenByAi( step ),
		},
		...( isModuleOn( 'ai' )
			? ( [
					{
						name: 'ai_step',
						label: __( 'What does AI do first?', 'pressylo' ),
						help: __(
							'It needs a connected AI service. What AI has written is always marked.',
							'pressylo'
						),
						kind: 'choice',
						choices: getAiSteps(),
					},
					{
						name: 'ai_instruction',
						label: __( 'How to write it', 'pressylo' ),
						kind: 'long_text',
						maxLength: 2000,
						isShown: ( { ai_step: step } ) => isWrittenByAi( step ),
					},
				] as FormField[] )
			: [] ),
		{
			name: 'label',
			label: __( 'Small label', 'pressylo' ),
			help: __( 'E.g. the name of an agency.', 'pressylo' ),
			kind: 'text',
			maxLength: 20,
		},
		{
			name: 'section_id',
			label: __( 'Usual section', 'pressylo' ),
			help: __(
				'When an article brings no section that you have.',
				'pressylo'
			),
			kind: 'choice',
			choices: [
				{ value: '0', label: __( 'None', 'pressylo' ) },
				...sections,
			],
		},
		{
			name: 'author_profile_id',
			label: __( 'Author', 'pressylo' ),
			kind: 'custom',
			render: ( props ) => <AuthorField { ...props } />,
		},
		...( isFetched
			? ( [
					{
						name: 'needed_words',
						label: __( 'Only with one of these words', 'pressylo' ),
						help: __(
							'With commas between them. Empty: all.',
							'pressylo'
						),
						kind: 'text',
					},
					{
						name: 'refused_words',
						label: __( 'Never with these words', 'pressylo' ),
						kind: 'text',
					},
				] as FormField[] )
			: [] ),
		{
			name: 'accepts_updates',
			label: __(
				'A newer version changes a draft that nobody has touched',
				'pressylo'
			),
			kind: 'switch',
		},
		{
			name: 'hourly_limit',
			label: __( 'Most published in an hour', 'pressylo' ),
			kind: 'number',
			minValue: 1,
			maxValue: 100,
			isHalf: true,
			isShown: ( { result_mode: mode } ) => mode === 'publish',
		},
		{
			name: 'daily_limit',
			label: __( 'Most published in a day', 'pressylo' ),
			kind: 'number',
			minValue: 1,
			maxValue: 1000,
			isHalf: true,
			isShown: ( { result_mode: mode } ) => mode === 'publish',
		},
		{
			name: 'is_indexed_before_review',
			label: __(
				'Search engines may show it before somebody has read it',
				'pressylo'
			),
			kind: 'switch',
			isShown: ( { result_mode: mode } ) => mode === 'publish',
		},
		...( type === 'api'
			? ( [
					{
						name: 'list_path',
						label: __( 'Where the list lies', 'pressylo' ),
						help: __(
							'E.g. "data.items". Empty when the answer is the list.',
							'pressylo'
						),
						kind: 'text',
						heading: __(
							'Fields in the answer of the API',
							'pressylo'
						),
					},
					...getPathNames().map( ( [ name, label ] ) => ( {
						name: `path_${ name }`,
						label,
						kind: 'text' as const,
						isHalf: true,
					} ) ),
				] as FormField[] )
			: [] ),
	];
	return (
		<Card title={ __( 'Settings', 'pressylo' ) }>
			<Form
				action={ updateSource }
				fields={ fields }
				values={ {
					name: source.name,
					status: source.status === 'active',
					url: source.url,
					minutes_between: source.minutes_between,
					secret: '',
					rights: source.rights,
					result_mode: source.result_mode,
					image_licence: rules.image_licence ?? '',
					text_length: rules.text_length ?? 'full',
					ai_step: rules.ai_step ?? 'none',
					ai_instruction: rules.ai_instruction ?? '',
					label: rules.label ?? '',
					section_id: String( rules.section_id ?? 0 ),
					author_profile_id: String( rules.author_profile_id ?? 0 ),
					needed_words: ( rules.needed_words ?? [] ).join( ', ' ),
					refused_words: ( rules.refused_words ?? [] ).join( ', ' ),
					accepts_updates: rules.accepts_updates ?? false,
					hourly_limit: source.hourly_limit,
					daily_limit: source.daily_limit,
					is_indexed_before_review: source.is_indexed_before_review,
					list_path: rules.list_path ?? '',
					...Object.fromEntries(
						getPathNames().map( ( [ name ] ) => [
							`path_${ name }`,
							(
								rules.paths as
									Record< string, string > | undefined
							 )?.[ name ] ?? '',
						] )
					),
				} }
				fixedInput={ { source_id: source.id, version: source.version } }
				prepare={ ( values ) => ( {
					name: values.name,
					status: values.status ? 'active' : 'paused',
					rights: values.rights,
					result_mode:
						values.rights === 'facts_only'
							? 'draft'
							: values.result_mode,
					hourly_limit: values.hourly_limit,
					daily_limit: values.daily_limit,
					is_indexed_before_review: values.is_indexed_before_review,
					...( isFetched
						? {
								url: values.url,
								minutes_between: values.minutes_between,
								secret: values.secret,
							}
						: {} ),
					rules: {
						...rules,
						section_id: Number( values.section_id ),
						author_profile_id: Number( values.author_profile_id ),
						accepts_updates: values.accepts_updates,
						image_licence: values.image_licence,
						text_length: values.text_length,
						ai_step: values.ai_step,
						ai_instruction: values.ai_instruction,
						label: values.label,
						...( isFetched
							? {
									needed_words: splitWords(
										values.needed_words
									),
									refused_words: splitWords(
										values.refused_words
									),
								}
							: {} ),
						...( type === 'api'
							? {
									list_path: values.list_path,
									paths: Object.fromEntries(
										getPathNames().map( ( [ name ] ) => [
											name,
											values[ `path_${ name }` ],
										] )
									),
								}
							: {} ),
					},
				} ) }
				submitLabel={ __( 'Save', 'pressylo' ) }
				onFinished={ () => showMessage( __( 'Saved.', 'pressylo' ) ) }
			/>
		</Card>
	);
}

function OneSource( { source }: { source: Source } ) {
	const navigate = useNavigate();
	const [ isRemoving, setRemoving ] = useState( false );
	const run = useChange( runSource, {
		onFinished: ( { new_count: count, problem } ) =>
			problem
				? showError( new Error( problem ) )
				: showMessage(
						count
							? sprintf(
									/* translators: %d: number of articles. */
									_n(
										'%d new article',
										'%d new articles',
										count,
										'pressylo'
									),
									count
								)
							: __(
									'It works. Nothing new at the moment.',
									'pressylo'
								)
					),
	} );
	const remove = useChange( deleteSource, {
		onFinished: () => void navigate( { to: '/imports' } ),
	} );
	const type = source.source_type;
	return (
		<>
			<PageHeader
				title={ source.name }
				history={
					<RecordHistory
						type="import_source"
						id={ source.id }
						permission="manage_imports"
					/>
				}
				actions={
					<>
						{ ( type === 'feed' || type === 'api' ) && (
							<Button
								icon={ RefreshCw }
								isPending={ run.isPending }
								onPress={ () =>
									run.mutate(
										{ source_id: source.id },
										{ onError: showError }
									)
								}
							>
								{ __( 'Look now', 'pressylo' ) }
							</Button>
						) }
						<Button
							icon={ Trash2 }
							onPress={ () => setRemoving( true ) }
						>
							{ __( 'Delete', 'pressylo' ) }
						</Button>
					</>
				}
			/>
			<div className="grid gap-4">
				{ source.last_problem && (
					<Notice tone="danger">{ source.last_problem }</Notice>
				) }
				{ type === 'app' && <AppExample source={ source } /> }
				{ type === 'file' && <TableImport source={ source } /> }
				<SourceForm source={ source } />
				<Trust source={ source } />
			</div>
			{ isRemoving && (
				<Question
					title={ sprintf(
						/* translators: %s: name of a source. */
						__( 'Delete "%s"?', 'pressylo' ),
						source.name
					) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onConfirm={ () =>
						remove.mutate( { source_id: source.id } )
					}
					onClose={ () => setRemoving( false ) }
				>
					{ __(
						'Nothing comes from it any more. Its articles stay.',
						'pressylo'
					) }
				</Question>
			) }
		</>
	);
}

export default function SourceScreen() {
	const { id } = useParams( { strict: false } );
	const sources = useAction( listSources, {} );
	const source = sources.data?.sources.find(
		( one ) => String( one.id ) === id
	);
	return (
		<Loaded questions={ [ sources ] }>
			{ () =>
				source ? <OneSource source={ source } /> : <NotFound />
			}
		</Loaded>
	);
}
