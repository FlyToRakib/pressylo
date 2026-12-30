/**
 * A new card for an article, or one for the top stories.
 */
import { ArticleChoice, SeveralChoices } from '@pressylo/app';
import { type ActionError, useAction, useChange } from '@pressylo/data';
import { ActionRow, Button, Dialog, Notice, SelectField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import {
	createPhotocard,
	createTopStoriesCards,
	listTemplates,
	type Photocard,
	type Size,
} from './photocard-actions';
import { getSizes } from './photocard-names';
import { getTemplateChoices } from './photocard-parts';

interface Chosen {
	id: number;
	name: string;
}

const MOST_STORIES = 5;

export function NewPhotocard( {
	articleId = 0,
	onClose,
	onCreated,
}: {
	/** Without it a person chooses the article. */
	articleId?: number;
	onClose: () => void;
	onCreated: ( cards: Photocard[] ) => void;
} ) {
	const [ kind, setKind ] = useState( 'article' );
	const [ articles, setArticles ] = useState< Chosen[] >( [] );
	const [ template, setTemplate ] = useState( '' );
	const [ sizes, setSizes ] = useState< string[] >( [ 'square' ] );
	const [ size, setSize ] = useState( 'square' );
	const templates = useAction( listTemplates, {} );
	const finished = {
		onFinished: ( { photocards }: { photocards: Photocard[] } ) =>
			onCreated( photocards ),
	};
	const create = useChange( createPhotocard, finished );
	const createTop = useChange( createTopStoriesCards, finished );
	const isTop = kind === 'top_stories';
	const change = isTop ? createTop : create;
	const ids = articleId ? [ articleId ] : articles.map( ( { id } ) => id );
	const error = change.error as ActionError | null;
	return (
		<Dialog
			title={ __( 'New photocard', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<div className="grid gap-4">
				{ error && <Notice tone="danger">{ error.message }</Notice> }
				{ ! articleId && (
					<SelectField
						label={ __( 'What for', 'pressylo' ) }
						choices={ [
							{
								value: 'article',
								label: __( 'One article', 'pressylo' ),
							},
							{
								value: 'top_stories',
								label: __( 'Top stories', 'pressylo' ),
							},
						] }
						value={ kind }
						onChange={ ( value ) => {
							setKind( value );
							setArticles( [] );
						} }
					/>
				) }
				{ ! articleId && (
					<ArticleChoice
						label={
							isTop
								? __( 'Two to five articles', 'pressylo' )
								: __( 'Article', 'pressylo' )
						}
						chosen={ articles }
						most={ isTop ? MOST_STORIES : 1 }
						isPublic={ isTop }
						onChange={ setArticles }
					/>
				) }
				{ ! isTop && (
					<SelectField
						label={ __( 'Template', 'pressylo' ) }
						choices={ [
							{
								value: '',
								label: __(
									'What fits the article',
									'pressylo'
								),
							},
							...getTemplateChoices(
								( templates.data?.templates ?? [] ).filter(
									( { design } ) => design !== 'top_stories'
								)
							),
						] }
						value={ template }
						onChange={ setTemplate }
					/>
				) }
				{ isTop ? (
					<SelectField
						label={ __( 'Size', 'pressylo' ) }
						choices={ getSizes() }
						value={ size }
						onChange={ setSize }
					/>
				) : (
					<SeveralChoices
						label={ __( 'Sizes', 'pressylo' ) }
						choices={ getSizes() }
						value={ sizes }
						onChange={ setSizes }
					/>
				) }
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						kind="main"
						isPending={ change.isPending }
						isDisabled={
							( ! isTop && ! sizes.length ) ||
							ids.length < ( isTop ? 2 : 1 )
						}
						onPress={ () =>
							isTop
								? createTop.mutate( {
										article_ids: ids,
										size: size as Size,
										with_articles: false,
									} )
								: create.mutate( {
										article_id: ids[ 0 ]!,
										sizes: sizes as Size[],
										...( template && {
											template_key: template,
										} ),
									} )
						}
					>
						{ __( 'Create', 'pressylo' ) }
					</Button>
				</ActionRow>
			</div>
		</Dialog>
	);
}
