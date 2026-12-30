/**
 * Posts of an article, inside the editor.
 */
import { useAction } from '@pressylo/data';
import { Button } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Send } from 'lucide-react';
import { useState } from 'react';
import { NewPost } from './new-post';
import { PostButtons, PostState } from './post-parts';
import { type Account, listAccounts, listPosts } from './social-actions';

export function ArticleSocial( {
	articleId,
	isPublic,
}: {
	articleId: number;
	isPublic: boolean;
} ) {
	const [ chosen, setChosen ] = useState< Account | null >( null );
	const accounts = useAction( listAccounts, {} );
	const posts = useAction( listPosts, {
		filter: { article_id: articleId },
		limit: 100,
	} );
	if ( ! accounts.data || ! posts.data ) {
		return null;
	}
	if ( ! accounts.data.accounts.length ) {
		return (
			<p className="text-muted">
				{ __(
					'No account is connected yet. The owner does this in the settings.',
					'pressylo'
				) }
			</p>
		);
	}
	return (
		<>
			<ul className="grid gap-4">
				{ accounts.data.accounts.map( ( account ) => {
					const post = posts.data.items.find(
						( { account_id: id } ) => id === account.id
					);
					const isFree =
						! post ||
						[ 'canceled', 'removed' ].includes( post.status );
					return (
						<li key={ account.id } className="grid gap-1.5">
							<strong className="wrap-anywhere">
								{ `${ account.label }, ${ account.name }` }
							</strong>
							{ post && <PostState post={ post } /> }
							{ post && ! isFree && (
								<PostButtons post={ post } />
							) }
							{ isFree && (
								<Button
									icon={ Send }
									className="justify-self-start"
									isDisabled={ ! account.is_working }
									aria-label={ sprintf(
										/* translators: 1: name of a network, 2: name of the account. */
										__( 'Post: %1$s, %2$s', 'pressylo' ),
										account.label,
										account.name
									) }
									onPress={ () => setChosen( account ) }
								>
									{ __( 'Post', 'pressylo' ) }
								</Button>
							) }
						</li>
					);
				} ) }
			</ul>
			{ chosen && (
				<NewPost
					articleId={ articleId }
					isPublic={ isPublic }
					account={ chosen }
					onClose={ () => setChosen( null ) }
				/>
			) }
		</>
	);
}
