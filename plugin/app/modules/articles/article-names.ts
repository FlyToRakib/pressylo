/**
 * What people call the values of an article.
 */
import { getStart } from '@pressylo/data';
import type { Tone } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

export const getStoryFormats = () => [
	{ value: 'standard', label: __( 'News', 'pressylo' ) },
	{ value: 'breaking', label: __( 'Breaking news', 'pressylo' ) },
	{ value: 'live_blog', label: __( 'Live blog', 'pressylo' ) },
	{ value: 'video', label: __( 'Video', 'pressylo' ) },
	{ value: 'audio', label: __( 'Audio', 'pressylo' ) },
	{ value: 'gallery', label: __( 'Photo gallery', 'pressylo' ) },
	{ value: 'opinion', label: __( 'Opinion', 'pressylo' ) },
	{ value: 'editorial', label: __( 'Editorial', 'pressylo' ) },
	{ value: 'analysis', label: __( 'Analysis', 'pressylo' ) },
	{ value: 'interview', label: __( 'Interview', 'pressylo' ) },
	{ value: 'review', label: __( 'Review', 'pressylo' ) },
	{ value: 'explainer', label: __( 'Explainer', 'pressylo' ) },
	{ value: 'fact_check', label: __( 'Fact check', 'pressylo' ) },
	{ value: 'press_release', label: __( 'Press release', 'pressylo' ) },
	{ value: 'sponsored', label: __( 'Paid content', 'pressylo' ) },
	...Object.entries( getStart().story_formats ).map(
		( [ value, label ] ) => ( { value, label } )
	),
];

export const getStages = (): Array< {
	value: string;
	label: string;
	tone: Tone;
} > => [
	{ value: 'writing', label: __( 'Writing', 'pressylo' ), tone: 'neutral' },
	{ value: 'returned', label: __( 'Returned', 'pressylo' ), tone: 'warning' },
	{
		value: 'section_edit',
		label: __( 'Section edit', 'pressylo' ),
		tone: 'info',
	},
	{ value: 'copy_edit', label: __( 'Copy edit', 'pressylo' ), tone: 'info' },
	{
		value: 'fact_check',
		label: __( 'Facts are checked', 'pressylo' ),
		tone: 'info',
	},
	{
		value: 'legal_review',
		label: __( 'Legal review', 'pressylo' ),
		tone: 'info',
	},
	{ value: 'ready', label: __( 'Ready', 'pressylo' ), tone: 'success' },
	{ value: 'scheduled', label: __( 'Scheduled', 'pressylo' ), tone: 'info' },
	{
		value: 'published',
		label: __( 'Published', 'pressylo' ),
		tone: 'success',
	},
	{ value: 'spiked', label: __( 'Not used', 'pressylo' ), tone: 'neutral' },
];

export const getCreditRoles = () => [
	{ value: 'reporter', label: __( 'Text', 'pressylo' ) },
	{ value: 'photographer', label: __( 'Photos', 'pressylo' ) },
	{ value: 'translator', label: __( 'Translation', 'pressylo' ) },
	{ value: 'editor', label: __( 'Editing', 'pressylo' ) },
];

export const getVerdicts = () => [
	{ value: 'true', label: __( 'True', 'pressylo' ) },
	{ value: 'mostly_true', label: __( 'Mostly true', 'pressylo' ) },
	{ value: 'half_true', label: __( 'Half true', 'pressylo' ) },
	{ value: 'mostly_false', label: __( 'Mostly false', 'pressylo' ) },
	{ value: 'false', label: __( 'False', 'pressylo' ) },
	{ value: 'unproven', label: __( 'Not proven', 'pressylo' ) },
];

export const nameArticle = ( headline: string ) =>
	headline || __( 'Without a headline', 'pressylo' );
