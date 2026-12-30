/**
 * Photocards of an article, inside the editor.
 */
import { useAction } from '@pressylo/data';
import { Button } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { NewPhotocard } from './new-photocard';
import { listPhotocards } from './photocard-actions';
import { getSizes } from './photocard-names';
import { CardPicture } from './photocard-parts';

export function ArticlePhotocards( { articleId }: { articleId: number } ) {
	const [ isAdding, setAdding ] = useState( false );
	const { data } = useAction( listPhotocards, {
		filter: { article_id: articleId },
		limit: 20,
	} );
	if ( ! data ) {
		return null;
	}
	return (
		<>
			{ data.items.length > 0 && (
				<ul className="grid grid-cols-2 gap-3">
					{ data.items.map( ( card ) => (
						<li key={ card.id }>
							<Link
								to={ `/photocards/${ card.id }` }
								className="grid gap-1 text-[13px] hover:underline"
							>
								<CardPicture
									card={ card }
									className="aspect-square w-full"
								/>
								{
									getSizes().find(
										( { value } ) => value === card.size
									)?.label
								}
							</Link>
						</li>
					) ) }
				</ul>
			) }
			<Button
				icon={ Plus }
				className="justify-self-start"
				onPress={ () => setAdding( true ) }
			>
				{ __( 'New photocard', 'pressylo' ) }
			</Button>
			{ isAdding && (
				<NewPhotocard
					articleId={ articleId }
					onClose={ () => setAdding( false ) }
					onCreated={ () => setAdding( false ) }
				/>
			) }
		</>
	);
}
