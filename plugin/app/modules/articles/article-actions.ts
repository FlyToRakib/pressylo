import {
	type ActionInput,
	type ActionOutput,
	defineAction,
	runAction,
	type ListItem,
} from '@pressylo/data';

export const listArticles = defineAction( 'articles.list_articles', 'GET' );
export const getArticle = defineAction( 'articles.get_article', 'GET' );
export const createArticle = defineAction( 'articles.create_article', 'POST' );
export const updateArticle = defineAction( 'articles.update_article', 'POST' );
export const autosaveArticle = defineAction(
	'articles.autosave_article',
	'POST'
);
export const duplicateArticle = defineAction(
	'articles.duplicate_article',
	'POST'
);
export const lockArticle = defineAction( 'articles.lock_article', 'POST' );
export const releaseArticleLock = defineAction(
	'articles.release_article_lock',
	'POST'
);
export const listRevisions = defineAction( 'articles.list_revisions', 'GET' );
export const compareRevisions = defineAction(
	'articles.compare_revisions',
	'GET'
);
export const restoreRevision = defineAction(
	'articles.restore_revision',
	'POST'
);
export const publishArticle = defineAction(
	'articles.publish_article',
	'POST'
);
export const publishBreakingNews = defineAction(
	'articles.publish_breaking_news',
	'POST'
);
export const scheduleArticle = defineAction(
	'articles.schedule_article',
	'POST'
);
export const unpublishArticle = defineAction(
	'articles.unpublish_article',
	'POST'
);
export const markAsReviewed = defineAction(
	'articles.mark_article_as_reviewed',
	'POST'
);
export const listPreviewLinks = defineAction(
	'articles.list_preview_links',
	'GET'
);
export const createPreviewLink = defineAction(
	'articles.create_preview_link',
	'POST'
);
export const revokePreviewLink = defineAction(
	'articles.revoke_preview_link',
	'POST'
);
export const trashArticle = defineAction( 'articles.trash_article', 'POST' );
export const restoreArticle = defineAction(
	'articles.restore_article',
	'POST'
);
export const listCorrections = defineAction(
	'articles.list_corrections',
	'GET'
);
export const publishCorrection = defineAction(
	'articles.publish_correction',
	'POST'
);
export const retractArticle = defineAction(
	'articles.retract_article',
	'POST'
);
export const deleteArticle = defineAction( 'articles.delete_article', 'POST' );

/**
 * Takes an article out of the trash that was just moved there.
 *
 * @param id Its number.
 */
export const bringBack = async ( id: number ) => {
	// Moving it made a new version.
	const { version } = await runAction( getArticle, { article_id: id } );
	return runAction( restoreArticle, { article_id: id, version } );
};

export type Article = ActionOutput< 'articles.get_article' >;
export type ListedArticle = ListItem< 'articles.list_articles' >;
/** Everything that can be changed. */
export type ArticleChanges = Omit<
	ActionInput< 'articles.update_article' >,
	'article_id' | 'version'
>;
