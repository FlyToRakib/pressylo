/**
 * Names of automations, and examples to begin with.
 */
import { describeWeekPlan } from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import type {
	Automation,
	Condition,
	Draft,
	Known,
	Run,
	StepKind,
} from './automation-actions';

export const getStates = (): {
	value: Run[ 'status' ];
	label: string;
	tone: 'neutral' | 'success' | 'warning' | 'danger';
}[] => [
	{ value: 'done', label: __( 'Done', 'pressylo' ), tone: 'success' },
	{ value: 'waiting', label: __( 'Waits', 'pressylo' ), tone: 'neutral' },
	{
		value: 'running',
		label: __( 'Is running', 'pressylo' ),
		tone: 'neutral',
	},
	{ value: 'skipped', label: __( 'Left out', 'pressylo' ), tone: 'neutral' },
	{
		value: 'failed',
		label: __( 'Did not work', 'pressylo' ),
		tone: 'danger',
	},
];

export const getConditionFields = (): {
	value: Condition[ 'field' ];
	label: string;
}[] => [
	{ value: 'section', label: __( 'Section', 'pressylo' ) },
	{ value: 'topic', label: __( 'Topic', 'pressylo' ) },
	{ value: 'author', label: __( 'Author', 'pressylo' ) },
	{ value: 'format', label: __( 'Kind of article', 'pressylo' ) },
	{ value: 'language', label: __( 'Language', 'pressylo' ) },
	{ value: 'is_breaking', label: __( 'Breaking news', 'pressylo' ) },
	{
		value: 'is_written_by_ai',
		label: __( 'AI has helped to write it', 'pressylo' ),
	},
	{ value: 'stage', label: __( 'Stage', 'pressylo' ) },
];

/** When it runs, in a few words. */
export function describeStart( automation: Automation, known: Known ) {
	if ( automation.event ) {
		return (
			known.events.find( ( { event } ) => event === automation.event )
				?.label ?? automation.event
		);
	}
	return describeWeekPlan( automation.schedule );
}

/** Empty fields of a step. */
export const createStep = (
	kind: StepKind,
	values: Record< string, string > = {}
) => ( {
	step: kind.step,
	settings: kind.fields.map( ( { name, choices } ) => ( {
		name,
		value: values[ name ] ?? choices[ 0 ]?.value ?? '',
	} ) ),
} );

interface Example {
	key: string;
	title: string;
	event: string;
	step: string;
	conditions?: Condition[];
	values?: Record< string, string >;
}

const getAllExamples = (): Example[] => [
	{
		key: 'post',
		title: __( 'Post every new article in a social network', 'pressylo' ),
		event: 'article_published',
		step: 'create_social_post',
	},
	{
		key: 'card',
		title: __( 'Make a photocard of breaking news', 'pressylo' ),
		event: 'article_published',
		step: 'create_photocard',
		conditions: [ { field: 'is_breaking', values: [ 'yes' ] } ],
	},
	{
		key: 'push',
		title: __( 'Send a push message about breaking news', 'pressylo' ),
		event: 'article_published',
		step: 'send_push',
		conditions: [ { field: 'is_breaking', values: [ 'yes' ] } ],
	},
	{
		key: 'newsletter',
		title: __( 'Send breaking news as a newsletter', 'pressylo' ),
		event: 'article_published',
		step: 'send_newsletter',
		conditions: [ { field: 'is_breaking', values: [ 'yes' ] } ],
	},
	{
		key: 'tell',
		title: __( 'Tell colleagues about a new article', 'pressylo' ),
		event: 'article_published',
		step: 'notify_people',
		values: {
			/* translators: "{headline}" stays as it is. */
			title: __( 'New: {headline}', 'pressylo' ),
		},
	},
	{
		key: 'desk',
		title: __(
			'Tell a desk about articles of its section, e.g. sports',
			'pressylo'
		),
		event: 'article_published',
		step: 'notify_people',
		conditions: [ { field: 'section', values: [] } ],
		values: {
			/* translators: "{headline}" stays as it is. */
			title: __( 'New: {headline}', 'pressylo' ),
		},
	},
	{
		key: 'withdrawn',
		title: __( 'Email the team when an article is withdrawn', 'pressylo' ),
		event: 'article_retracted',
		step: 'email_team',
		values: {
			/* translators: "{headline}" stays as it is. */
			title: __( 'Withdrawn: {headline}', 'pressylo' ),
			text: '{url}',
		},
	},
	{
		key: 'webhook',
		title: __( 'Tell another program about a new article', 'pressylo' ),
		event: 'article_published',
		step: 'call_webhook',
	},
];

/** Only examples whose modules are on. */
export const getExamples = ( { events, steps }: Known ) =>
	getAllExamples().flatMap( ( example ) => {
		const kind = steps.find( ( { step } ) => step === example.step );
		return kind && events.some( ( { event } ) => event === example.event )
			? [ { ...example, kind } ]
			: [];
	} );

export function createDraft( known: Known, key?: string | undefined ): Draft {
	const example = getExamples( known ).find( ( one ) => one.key === key );
	return {
		name: example?.title ?? '',
		event: example?.event ?? 'article_published',
		schedule: { days: 'every_day', weekday: 1, time: '07:00' },
		conditions: example?.conditions ?? [],
		steps: [
			createStep( example?.kind ?? known.steps[ 0 ]!, example?.values ),
		],
		is_active: true,
	};
}
