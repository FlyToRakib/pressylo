/**
 * Reads help articles of all modules and shows them.
 */
import { type HelpArticle, helpTopics } from '@pressylo/app';
import { can } from '@pressylo/data';
import { ErrorState, Skeleton } from '@pressylo/ui';
import { useQuery } from '@tanstack/react-query';
import { ChevronDown } from 'lucide-react';

export type PlacedArticle = HelpArticle & { path: string };

export const useArticles = () =>
	useQuery( {
		queryKey: [ 'help' ],
		staleTime: Infinity,
		queryFn: async () => {
			const topics = await Promise.all(
				helpTopics.getAll().map( async ( { path, load } ) =>
					( await load() )
						.default()
						.map( ( article ): PlacedArticle => ( {
							...article,
							path,
						} ) )
				)
			);
			return topics
				.flat()
				.filter(
					( { permission } ) => ! permission || can( permission )
				);
		},
	} );

export const Article = ( { article }: { article: PlacedArticle } ) => (
	<details className="group rounded-lg border border-line bg-card">
		<summary className="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2.5 font-semibold">
			{ article.title }
			<ChevronDown
				size={ 16 }
				aria-hidden
				className="shrink-0 text-subtle group-open:rotate-180"
			/>
		</summary>
		<ol className="grid list-decimal gap-2 px-4 pb-4 ps-9 marker:text-muted">
			{ article.steps.map( ( step ) => (
				<li key={ step }>{ step }</li>
			) ) }
		</ol>
	</details>
);

export function ArticleList( {
	choose,
}: {
	choose: ( articles: PlacedArticle[] ) => PlacedArticle[];
} ) {
	const { data, error, refetch } = useArticles();
	if ( error ) {
		return <ErrorState error={ error } onRetry={ () => void refetch() } />;
	}
	if ( ! data ) {
		return <Skeleton />;
	}
	// A module with several pages has its articles on each of them.
	const articles = new Map(
		choose( data ).map( ( article ) => [ article.key, article ] )
	);
	return (
		<div className="grid gap-2">
			{ [ ...articles.values() ].map( ( article ) => (
				<Article key={ article.key } article={ article } />
			) ) }
		</div>
	);
}
