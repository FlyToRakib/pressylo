/**
 * Names of automations, and examples to begin with.
 */
import { __, sprintf } from '@wordpress/i18n';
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

export const getDays = () => [
	{ value: 'every_day', label: __( 'Every day', 'pressylo' ) },
	{ value: 'weekdays', label: __( 'On working days', 'pressylo' ) },
	{ value: 'once_a_week', label: __( 'Once a week', 'pressylo' ) },
];

export const getWeekdays = () =>
	[
		__( 'Sunday', 'pressylo' ),
		__( 'Monday', 'pressylo' ),
		__( 'Tuesday', 'pressylo' ),
		__( 'Wednesday', 'pressylo' ),
		__( 'Thursday', 'pressylo' ),
		__( 'Friday', 'pressylo' ),
		__( 'Saturday', 'pressylo' ),
	].map( ( label, day ) => ( { value: String( day ), label } ) );

export const getConditionFields = (): {
	value: Condition[ 'field' ];
	label: string;
}[] => [
	{ value: 'section', label: __( 'Section', 'pressylo' ) },
	{ value: 'topic', label: __( 'Topic', 'pressylo' ) },
	{ value: 'author', label: __( 'Author', 'pressylo' ) },
	{ value: 'format', label: __( 'Kind of article', 'pressylo' ) },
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
	const { days, weekday = 1, time = '' } = automation.schedule;
	return sprintf(
		/* translators: 1: a day, e.g. "Every day" or "Monday". 2: a time. */
		__( '%1$s at %2$s', 'pressylo' ),
		days === 'once_a_week'
			? getWeekdays()[ weekday ]!.label
			: getDays().find( ( { value } ) => value === days )!.label,
		time
	);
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
