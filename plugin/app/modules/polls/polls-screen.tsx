/**
 * All polls.
 */
import { ListPage } from '@pressylo/app';
import { formatDateTime, formatNumber } from '@pressylo/data';
import { Badge, getButtonClasses } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { ChartBar, Plus } from 'lucide-react';
import { describeState, listPolls } from './poll-actions';

export default function PollsScreen() {
	const add = (
		<Link to="/polls/new" className={ getButtonClasses( 'main' ) }>
			<Plus aria-hidden size={ 18 } />
			{ __( 'New poll', 'pressylo' ) }
		</Link>
	);
	return (
		<ListPage
			screen="polls"
			title={ __( 'Polls', 'pressylo' ) }
			description={ __(
				'One question to your readers. The newest open one stands beside your articles, or choose one with the block “Poll”.',
				'pressylo'
			) }
			action={ listPolls }
			actions={ add }
			searchLabel={ __( 'Search polls', 'pressylo' ) }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: [
						{ value: 'draft', label: __( 'Draft', 'pressylo' ) },
						{
							value: 'published',
							label: __( 'On the website', 'pressylo' ),
						},
						{ value: 'archived', label: __( 'Ended', 'pressylo' ) },
					],
				},
			] }
			columns={ [
				{
					key: 'question',
					label: __( 'Question', 'pressylo' ),
					isTitle: true,
					render: ( { id, question } ) => (
						<Link
							to={ `/polls/${ id }` }
							className="inline-flex min-h-11 items-center font-semibold wrap-anywhere hover:underline"
						>
							{ question }
						</Link>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( poll ) => {
						const { label, tone } = describeState( poll );
						return <Badge tone={ tone }>{ label }</Badge>;
					},
				},
				{
					key: 'vote_count',
					label: __( 'Votes', 'pressylo' ),
					isNumber: true,
					render: ( { vote_count: count } ) => formatNumber( count ),
				},
				{
					key: 'ends_at',
					label: __( 'Ends', 'pressylo' ),
					render: ( { ends_at: moment } ) =>
						moment ? formatDateTime( moment ) : '–',
				},
			] }
			empty={ {
				icon: ChartBar,
				title: __( 'No polls', 'pressylo' ),
				text: __(
					'Ask what readers think. Everybody votes once, and the result appears at once.',
					'pressylo'
				),
				action: add,
			} }
		/>
	);
}
