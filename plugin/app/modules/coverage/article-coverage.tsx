/**
 * Special coverage of an article, inside the editor.
 */
import { SearchChoice } from '@pressylo/app';
import { defineAction, useAction, useChange } from '@pressylo/data';
import { showError } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { listPackages } from './coverage-actions';

const MOST = 20;

const getArticleCoverage = defineAction(
	'coverage.get_article_coverage',
	'GET'
);
const updateArticleCoverage = defineAction(
	'coverage.update_article_coverage',
	'POST'
);

export function ArticleCoverage( { articleId }: { articleId: number } ) {
	const [ text, setText ] = useState( '' );
	const { data } = useAction( getArticleCoverage, { article_id: articleId } );
	const found = useAction(
		listPackages,
		{ filter: { search: text } },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	const change = useChange( updateArticleCoverage );
	if ( ! data ) {
		return null;
	}
	return (
		<SearchChoice
			label={ __( 'Belongs to', 'pressylo' ) }
			help={ __( 'It then stands first on that page.', 'pressylo' ) }
			onSearch={ setText }
			found={ ( found.data?.items ?? [] ).map( ( { id, title } ) => ( {
				id,
				name: title,
			} ) ) }
			isSearching={ found.isFetching || change.isPending }
			error={ found.error }
			chosen={ data.packages.map( ( { id, title } ) => ( {
				id,
				name: title,
			} ) ) }
			most={ MOST }
			onChange={ ( chosen ) =>
				change.mutate(
					{
						article_id: articleId,
						coverage_ids: chosen.map( ( { id } ) => id ),
					},
					{ onError: showError }
				)
			}
		/>
	);
}
