/**
 * Finds articles by their headline.
 */
import { defineAction, formatDateTime, useAction } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { type Found, SearchChoice } from './search-choice';

const listArticles = defineAction( 'articles.list_articles', 'GET' );

export function ArticleChoice( {
	isPublic = false,
	...props
}: {
	label: string;
	help?: string;
	chosen: Found[];
	onChange: ( chosen: Found[] ) => void;
	/** Without it only one can be chosen. */
	most?: number;
	/** Only what readers can see. */
	isPublic?: boolean;
} ) {
	const [ text, setText ] = useState( '' );
	const found = useAction(
		listArticles,
		{
			filter: {
				search: text,
				...( isPublic && { stage: 'published' as const } ),
			},
			limit: 20,
		},
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	return (
		<SearchChoice
			{ ...props }
			onSearch={ setText }
			found={ ( found.data?.items ?? [] ).map( ( article ) => ( {
				id: article.id,
				name:
					article.headline || __( 'Without a headline', 'pressylo' ),
				note: [
					article.section_name,
					article.published_at
						? formatDateTime( article.published_at )
						: __( 'Not published', 'pressylo' ),
				]
					.filter( Boolean )
					.join( ' · ' ),
			} ) ) }
			isSearching={ found.isFetching }
			error={ found.error }
		/>
	);
}
