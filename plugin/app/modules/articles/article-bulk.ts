/**
 * What can be done with many articles at once.
 */
import type { Bulk } from '@pressylo/app';
import { can, runAction } from '@pressylo/data';
import type { Choice } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { FolderInput, Trash2, Undo, Undo2, UsersRound } from 'lucide-react';
import {
	type ArticleChanges,
	bringBack,
	deleteArticle,
	type ListedArticle,
	restoreArticle,
	trashArticle,
	unpublishArticle,
	updateArticle,
} from './article-actions';
import { nameArticle } from './article-names';

const refer = ( { id, version }: { id: number; version: number } ) => ( {
	article_id: id,
	version,
} );

/**
 * Changes one field, and knows the way back.
 *
 * @param write Makes the change from a value.
 * @param read  The value until now.
 */
const changeField = (
	write: ( value: number ) => ArticleChanges,
	read: ( article: ListedArticle ) => number
) => ( {
	run: ( article: ListedArticle, chosen: string ) =>
		runAction( updateArticle, {
			...refer( article ),
			...write( Number( chosen ) ),
		} ),
	undo: ( article: ListedArticle, answer: unknown ) =>
		runAction( updateArticle, {
			article_id: article.id,
			version: ( answer as { version: number } ).version,
			...write( read( article ) ),
		} ),
} );

const isPublic = ( { status }: ListedArticle ) =>
	[ 'publish', 'private', 'future' ].includes( status );

export function getArticleBulk(
	isTrash: boolean,
	sections: Choice[],
	desks: Choice[]
): Bulk< ListedArticle > {
	const canTrash = can( 'delete_articles' ) || can( 'edit_own_articles' );
	const shared = {
		getName: ( { headline }: ListedArticle ) => nameArticle( headline ),
		refreshes: [ 'articles' ],
	};
	if ( isTrash ) {
		return {
			...shared,
			steps: [
				...( canTrash
					? [
							{
								key: 'restore',
								label: __( 'Bring back', 'pressylo' ),
								icon: Undo2,
								run: ( article: ListedArticle ) =>
									runAction(
										restoreArticle,
										refer( article )
									),
							},
						]
					: [] ),
				...( can( 'delete_articles' )
					? [
							{
								key: 'delete',
								label: __( 'Delete forever', 'pressylo' ),
								icon: Trash2,
								isDanger: true,
								question: __(
									'They cannot come back.',
									'pressylo'
								),
								run: ( { id }: ListedArticle ) =>
									runAction( deleteArticle, {
										article_id: id,
									} ),
							},
						]
					: [] ),
			],
		};
	}
	return {
		...shared,
		steps: [
			{
				key: 'section',
				label: __( 'Change the section', 'pressylo' ),
				icon: FolderInput,
				choice: {
					label: __( 'Main section', 'pressylo' ),
					choices: sections,
				},
				...changeField(
					( value ) => ( { main_section_id: value } ),
					( article ) => article.main_section_id
				),
			},
			...( desks.length
				? [
						{
							key: 'desk',
							label: __( 'Change the desk', 'pressylo' ),
							icon: UsersRound,
							choice: {
								label: __( 'Desk', 'pressylo' ),
								choices: [
									{
										value: '0',
										label: __( 'None', 'pressylo' ),
									},
									...desks,
								],
							},
							...changeField(
								( value ) => ( { desk_id: value } ),
								( article ) => article.desk_id
							),
						},
					]
				: [] ),
			...( can( 'unpublish_articles' )
				? [
						{
							key: 'unpublish',
							label: __( 'Take off the website', 'pressylo' ),
							icon: Undo,
							fits: isPublic,
							question: __(
								'Readers do not find them any more. They become drafts.',
								'pressylo'
							),
							run: ( article: ListedArticle ) =>
								runAction( unpublishArticle, refer( article ) ),
						},
					]
				: [] ),
			...( canTrash
				? [
						{
							key: 'trash',
							label: __( 'Move to the trash', 'pressylo' ),
							icon: Trash2,
							isDanger: true,
							fits: ( article: ListedArticle ) =>
								! isPublic( article ),
							run: ( article: ListedArticle ) =>
								runAction( trashArticle, refer( article ) ),
							undo: ( { id }: ListedArticle ) => bringBack( id ),
						},
					]
				: [] ),
		],
	};
}
