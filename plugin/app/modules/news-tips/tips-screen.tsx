/**
 * News tips of readers. Few people see this screen.
 */
import { ListPage } from '@pressylo/app';
import { formatDateTime, formatNumber } from '@pressylo/data';
import { Badge } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { ShieldQuestion } from 'lucide-react';
import { getStates, listTips } from './tip-actions';

export default function TipsScreen() {
	return (
		<ListPage
			screen="news_tips"
			title={ __( 'News tips', 'pressylo' ) }
			description={ __(
				'Confidential. The log remembers who opens a tip.',
				'pressylo'
			) }
			action={ listTips }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getStates().map( ( { value, label } ) => ( {
						value,
						label,
					} ) ),
				},
			] }
			columns={ [
				{
					key: 'subject',
					label: __( 'About', 'pressylo' ),
					isTitle: true,
					render: ( { id, subject } ) => (
						<Link
							to={ `/tips/${ id }` }
							className="inline-flex min-h-11 items-center font-semibold wrap-anywhere hover:underline"
						>
							{ subject }
						</Link>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => {
						const state = getStates().find(
							( { value } ) => value === status
						)!;
						return (
							<Badge tone={ state.tone }>{ state.label }</Badge>
						);
					},
				},
				{
					key: 'assigned_name',
					label: __( 'Who', 'pressylo' ),
					render: ( { assigned_name: name } ) => name || '–',
				},
				{
					key: 'file_count',
					label: __( 'Files', 'pressylo' ),
					isNumber: true,
					render: ( { file_count: count } ) => formatNumber( count ),
				},
				{
					key: 'created_at',
					label: __( 'Came', 'pressylo' ),
					render: ( { created_at: moment } ) =>
						formatDateTime( moment ),
				},
			] }
			empty={ {
				icon: ShieldQuestion,
				title: __( 'No tips', 'pressylo' ),
				text: __(
					'Readers send them on the page “Send us a tip” of your website. Put a link to it into a menu.',
					'pressylo'
				),
			} }
		/>
	);
}
