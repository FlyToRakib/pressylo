import { ListPage, useListState } from '@pressylo/app';
import { formatNumber } from '@pressylo/data';
import { Badge, Button } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Plus, Tags } from 'lucide-react';
import { useState } from 'react';
import { listTopics, type Term } from './taxonomy-actions';
import { TermDialog } from './term-dialog';

export default function TopicsScreen() {
	const { state, change } = useListState();
	const [ opened, setOpened ] = useState< Term | null >( null );
	return (
		<>
			<ListPage
				screen="topics"
				title={ __( 'Topics', 'pressylo' ) }
				description={ __(
					'What articles are about. Each topic has its own page on the website.',
					'pressylo'
				) }
				action={ listTopics }
				searchLabel={ __( 'Search topics', 'pressylo' ) }
				actions={
					<Button
						kind="main"
						icon={ Plus }
						onPress={ () => change( { new: '1' } ) }
					>
						{ __( 'New topic', 'pressylo' ) }
					</Button>
				}
				columns={ [
					{
						key: 'name',
						label: __( 'Name', 'pressylo' ),
						isTitle: true,
						render: ( topic ) => (
							<span className="flex flex-wrap items-center gap-2">
								<button
									type="button"
									className="min-h-11 text-start font-semibold hover:underline md:min-h-0"
									onClick={ () => setOpened( topic ) }
								>
									{ topic.name }
								</button>
								{ topic.is_being_removed && (
									<Badge tone="warning">
										{ __( 'Is being removed', 'pressylo' ) }
									</Badge>
								) }
							</span>
						),
					},
					{
						key: 'slug',
						label: __( 'Address', 'pressylo' ),
						render: ( { slug } ) => (
							<span className="break-all">{ slug }</span>
						),
					},
					{
						key: 'article_count',
						label: __( 'Articles', 'pressylo' ),
						isNumber: true,
						sort: 'article_count',
						render: ( { article_count: count } ) =>
							formatNumber( count ),
					},
				] }
				empty={ {
					icon: Tags,
					title: __( 'No topics yet', 'pressylo' ),
					text: __(
						'Topics can also be added while writing an article.',
						'pressylo'
					),
				} }
			/>
			{ ( opened || state.new ) && (
				<TermDialog
					isSection={ false }
					term={ opened }
					onClose={ () => {
						setOpened( null );
						change( { new: '' } );
					} }
				/>
			) }
		</>
	);
}
