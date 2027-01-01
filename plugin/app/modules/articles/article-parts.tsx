/**
 * For people who may change only a part of an article: the words for search
 * engines and social networks, or the order of its pictures.
 */
import { ActionError, useChange } from '@pressylo/data';
import { Button, Notice, showMessage, TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { type ArticleChanges, updateArticle } from './article-actions';
import { type Fields, Group, SearchGroup } from './article-settings';
import { PictureSeries } from './picture-series';

export function ArticleParts( {
	first,
	version,
	onSaved,
}: {
	first: Fields;
	version: number;
	onSaved: () => void;
} ) {
	const [ fields, setFields ] = useState( first );
	const [ changes, setChanges ] = useState< ArticleChanges >( {} );
	const save = useChange( updateArticle, {
		onFinished: () => {
			showMessage( __( 'Saved.', 'pressylo' ) );
			onSaved();
		},
	} );
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const set = ( shown: Partial< Fields > ) => {
		setFields( ( old ) => ( { ...old, ...shown } ) );
		setChanges( ( old ) => ( { ...old, ...shown } ) as ArticleChanges );
	};
	return (
		<>
			{ first.allowed_actions.includes( 'edit_gallery' ) && (
				<Group title={ __( 'Pictures', 'pressylo' ) } isOpen>
					<PictureSeries
						ids={ fields.lead_media.attachment_ids ?? [] }
						error={ errors[ 'lead_media.attachment_ids' ] }
						onChange={ ( ids ) =>
							set( {
								lead_media: {
									kind: 'gallery',
									attachment_ids: ids,
								},
							} )
						}
					/>
				</Group>
			) }
			{ first.allowed_actions.includes( 'edit_seo' ) && (
				<>
					<SearchGroup
						fields={ fields }
						errors={ errors }
						set={ set }
					/>
					<Group title={ __( 'Social networks', 'pressylo' ) }>
						<TextField
							label={ __(
								'Headline when it is shared',
								'pressylo'
							) }
							placeholder={ fields.headline }
							value={ fields.social_headline }
							maxLength={ 300 }
							onChange={ ( text ) =>
								set( { social_headline: text } )
							}
						/>
					</Group>
				</>
			) }
			<div className="grid gap-2 border-b border-line p-4">
				{ save.error && (
					<Notice tone="danger">{ save.error.message }</Notice>
				) }
				<Button
					kind="main"
					isPending={ save.isPending }
					isDisabled={ ! Object.keys( changes ).length }
					onPress={ () =>
						save.mutate( {
							article_id: first.id,
							version,
							...changes,
						} )
					}
				>
					{ __( 'Save', 'pressylo' ) }
				</Button>
			</div>
		</>
	);
}
