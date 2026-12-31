import type { Tone } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import type { Item, Source } from './import-actions';

export const getTypes = (): Array< {
	value: Source[ 'source_type' ];
	label: string;
} > => [
	{ value: 'app', label: __( 'An app that sends articles', 'pressylo' ) },
	{ value: 'feed', label: __( 'A feed (RSS or Atom)', 'pressylo' ) },
	{ value: 'api', label: __( 'An outside API (JSON)', 'pressylo' ) },
	{ value: 'file', label: __( 'A table (CSV)', 'pressylo' ) },
];

export const getRights = (): Array< {
	value: Source[ 'rights' ];
	label: string;
} > => [
	{
		value: 'facts_only',
		label: __( 'No. Only show us what they write about', 'pressylo' ),
	},
	{ value: 'licensed', label: __( 'Yes, we have a contract', 'pressylo' ) },
	{ value: 'own', label: __( 'Yes, the texts are ours', 'pressylo' ) },
];

export const getResults = (): Array< {
	value: Source[ 'result_mode' ];
	label: string;
} > => [
	{ value: 'draft', label: __( 'Drafts', 'pressylo' ) },
	{
		value: 'approval',
		label: __( 'Articles that wait for approval', 'pressylo' ),
	},
	{
		value: 'publish',
		label: __( 'Published articles, after all checks', 'pressylo' ),
	},
];

export const getAiSteps = () => [
	{ value: 'none', label: __( 'Nothing', 'pressylo' ) },
	{ value: 'topics', label: __( 'Topics and search data', 'pressylo' ) },
	{
		value: 'translation',
		label: __( 'Translate it into our language', 'pressylo' ),
	},
	{ value: 'summary', label: __( 'Write a short summary', 'pressylo' ) },
	{
		value: 'article',
		label: __( 'Write a new article from the facts', 'pressylo' ),
	},
];

export const getStates = (): Record< Item[ 'status' ], [ string, Tone ] > => ( {
	received: [ __( 'Just arrived', 'pressylo' ), 'info' ],
	working: [ __( 'Just arrived', 'pressylo' ), 'info' ],
	writing: [ __( 'AI works on it', 'pressylo' ), 'info' ],
	idea: [ __( 'Idea', 'pressylo' ), 'neutral' ],
	waiting: [ __( 'Waits for you', 'pressylo' ), 'warning' ],
	draft: [ __( 'Draft', 'pressylo' ), 'neutral' ],
	published: [ __( 'Published', 'pressylo' ), 'success' ],
	skipped: [ __( 'Not used', 'pressylo' ), 'neutral' ],
} );

/** Fields of an article in the answer of an outside API. */
export const getPathNames = (): Array< [ string, string ] > => [
	[ 'external_id', __( 'Number', 'pressylo' ) ],
	[ 'headline', __( 'Headline', 'pressylo' ) ],
	[ 'body', __( 'Text', 'pressylo' ) ],
	[ 'standfirst', __( 'Standfirst', 'pressylo' ) ],
	[ 'section', __( 'Section', 'pressylo' ) ],
	[ 'topics', __( 'Topics', 'pressylo' ) ],
	[ 'original_url', __( 'Address of the article', 'pressylo' ) ],
	[ 'published_at', __( 'Time', 'pressylo' ) ],
	[ 'image_url', __( 'Address of the picture', 'pressylo' ) ],
	[ 'image_credit', __( 'Photographer', 'pressylo' ) ],
];
