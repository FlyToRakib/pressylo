/**
 * All articles in the format "Live blog".
 */
import { ListPage } from '@pressylo/app';
import { defineAction, formatDateTime } from '@pressylo/data';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Radio } from 'lucide-react';

const listArticles = defineAction( 'articles.list_articles', 'GET' );

export default function LiveBlogsScreen() {
	return (
		<ListPage
			screen="live-blogs"
			title={ __( 'Live blogs', 'pressylo' ) }
			description={ __(
				'Report minute by minute. To begin one, write an article and choose the format “Live blog”.',
				'pressylo'
			) }
			action={ listArticles }
			fixedInput={ { filter: { story_format: 'live_blog' } } }
			searchLabel={ __( 'Search live blogs', 'pressylo' ) }
			columns={ [
				{
					key: 'headline',
					label: __( 'Article', 'pressylo' ),
					isTitle: true,
					render: ( { id, headline } ) => (
						<Link
							to={ `/live-blogs/${ id }` }
							className="inline-flex min-h-11 items-center font-semibold break-words hover:underline"
						>
							{ headline ||
								__( 'Without a headline', 'pressylo' ) }
						</Link>
					),
				},
				{
					key: 'section',
					label: __( 'Section', 'pressylo' ),
					render: ( { section_name: name } ) => name,
				},
				{
					key: 'published_at',
					label: __( 'Published', 'pressylo' ),
					render: ( { published_at: moment } ) =>
						moment
							? formatDateTime( moment )
							: __( 'Not yet', 'pressylo' ),
				},
			] }
			empty={ {
				icon: Radio,
				title: __( 'No live blogs', 'pressylo' ),
				text: __(
					'An election night, a match, a storm: readers get each new entry without loading the page again.',
					'pressylo'
				),
			} }
		/>
	);
}
