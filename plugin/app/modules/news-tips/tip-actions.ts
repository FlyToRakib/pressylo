import { type ActionOutput, defineAction } from '@pressylo/data';
import type { Tone } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

export const listTips = defineAction( 'news_tips.list_news_tips', 'GET' );
export const getTip = defineAction( 'news_tips.get_news_tip', 'GET' );
export const getTipFile = defineAction( 'news_tips.get_news_tip_file', 'GET' );
export const assignTip = defineAction( 'news_tips.assign_news_tip', 'POST' );
export const makeAssignment = defineAction(
	'news_tips.turn_tip_into_assignment',
	'POST'
);
export const deleteTip = defineAction( 'news_tips.delete_news_tip', 'POST' );

export type Tip = ActionOutput< 'news_tips.get_news_tip' >;

export const getStates = (): Array< {
	value: Tip[ 'status' ];
	label: string;
	tone: Tone;
} > => [
	{ value: 'new', label: __( 'New', 'pressylo' ), tone: 'warning' },
	{
		value: 'open',
		label: __( 'Somebody looks into it', 'pressylo' ),
		tone: 'info',
	},
	{
		value: 'used',
		label: __( 'Became an assignment', 'pressylo' ),
		tone: 'success',
	},
];
