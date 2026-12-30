/**
 * Articles that one of the checks has found.
 */
import { ListPage } from '@pressylo/app';
import { formatDate, useAction } from '@pressylo/data';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { SearchCheck } from 'lucide-react';
import { nameArticle } from '../articles/article-names';
import { getSearchHealth, listSearchProblems } from './seo-actions';

export default function SearchProblemsScreen() {
	const checks = useAction( getSearchHealth, {} ).data?.checks ?? [];
	return (
		<ListPage
			screen="search-problems"
			title={ __( 'Articles for search engines', 'pressylo' ) }
			action={ listSearchProblems }
			filters={ [
				{
					name: 'check',
					label: __( 'What is wrong', 'pressylo' ),
					choices: checks.map( ( { key, label } ) => ( {
						value: key,
						label,
					} ) ),
				},
			] }
			columns={ [
				{
					key: 'headline',
					label: __( 'Article', 'pressylo' ),
					isTitle: true,
					render: ( { article_id: id, headline } ) => (
						<Link
							to="/articles/$id"
							params={ { id: String( id ) } as never }
							className="hover:underline"
						>
							{ nameArticle( headline ) }
						</Link>
					),
				},
				{
					key: 'check',
					label: __( 'What is wrong', 'pressylo' ),
					render: ( { check } ) =>
						checks.find( ( { key } ) => key === check )?.label ??
						check,
				},
				{
					key: 'found_at',
					label: __( 'Found', 'pressylo' ),
					render: ( { found_at: moment } ) => formatDate( moment ),
				},
			] }
			empty={ {
				icon: SearchCheck,
				title: __( 'Nothing to repair', 'pressylo' ),
				text: __(
					'Public articles are checked again and again. What is found appears here.',
					'pressylo'
				),
			} }
		/>
	);
}
