import { EmptyState, PageHeader, SearchField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { SearchX } from 'lucide-react';
import { useState } from 'react';
import { ArticleList, useArticles } from './articles';

export default function HelpScreen() {
	const [ text, setText ] = useState( '' );
	const wanted = text.trim().toLocaleLowerCase();
	const articles = useArticles();
	const found = ( articles.data ?? [] ).filter(
		( { title, keywords = '', steps } ) =>
			[ title, keywords, ...steps ]
				.join( ' ' )
				.toLocaleLowerCase()
				.includes( wanted )
	);
	return (
		<div className="mx-auto max-w-200">
			<PageHeader
				title={ __( 'Help', 'pressylo' ) }
				description={ __( 'Short answers, step by step.', 'pressylo' ) }
			/>
			<SearchField
				label={ __( 'Search the help', 'pressylo' ) }
				value={ text }
				onChange={ setText }
				className="mb-4"
			/>
			<ArticleList choose={ () => found } />
			{ articles.data && ! found.length && (
				<EmptyState
					icon={ SearchX }
					title={ __( 'Nothing found', 'pressylo' ) }
				>
					{ __(
						'Try another word, or ask an administrator.',
						'pressylo'
					) }
				</EmptyState>
			) }
		</div>
	);
}
