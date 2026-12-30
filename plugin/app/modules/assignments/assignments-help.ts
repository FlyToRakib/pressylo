import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'give-assignment',
		title: __( 'Give somebody an assignment', 'pressylo' ),
		permission: 'manage_assignments',
		steps: [
			__( 'Open "Assignments" and press "New assignment".', 'pressylo' ),
			__(
				'Say what it is about, who does it, and when it is due.',
				'pressylo'
			),
			__(
				'The person gets a message. After the yes, a draft is ready.',
				'pressylo'
			),
		],
		keywords: __( 'reporter photographer deadline task', 'pressylo' ),
	},
	{
		key: 'send-pitch',
		title: __( 'Suggest an article', 'pressylo' ),
		permission: 'submit_pitches',
		steps: [
			__( 'Open "Pitches" and press "New pitch".', 'pressylo' ),
			__( 'Write your idea and why readers should know it.', 'pressylo' ),
			__( 'You get a message when an editor has decided.', 'pressylo' ),
		],
		keywords: __( 'idea story proposal', 'pressylo' ),
	},
	{
		key: 'move-in-calendar',
		title: __( 'Move something in the calendar', 'pressylo' ),
		steps: [
			__( 'Open "Calendar" and find the day.', 'pressylo' ),
			__(
				'Drag the entry to another day. Or press the small clock on it and choose day and time.',
				'pressylo'
			),
		],
		keywords: __( 'reschedule planned deadline', 'pressylo' ),
	},
];

export default getArticles;
