/**
 * The own text beside the text that somebody else has saved.
 */
import { formatDateTime, useAction } from '@pressylo/data';
import { ActionRow, Button, Dialog } from '@pressylo/ui';
import { Loaded } from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { getArticle } from './article-actions';
import { Difference, writePlainly } from './difference';
import type { Draft } from './use-draft';

export function BothVersions( {
	draft,
	onTakeOther,
	onClose,
}: {
	draft: Draft;
	onTakeOther: () => void;
	onClose: () => void;
} ) {
	const other = useAction( getArticle, { article_id: draft.article.id } );
	const own = writePlainly( { ...draft.article, ...draft.getChanges() } );
	return (
		<Dialog
			title={ __( 'Two versions of this article', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			<Loaded questions={ [ other ] }>
				{ () => {
					const saved = writePlainly( other.data! );
					return (
						<div className="grid gap-4 md:grid-cols-2">
							<section className="min-w-0">
								<h3 className="mb-2 font-semibold">
									{ __(
										'Saved by somebody else',
										'pressylo'
									) }
								</h3>
								<p className="mb-2 text-[13px] text-muted">
									{ formatDateTime( other.data!.updated_at ) }
								</p>
								<p className="max-h-[50dvh] overflow-y-auto leading-relaxed whitespace-pre-wrap">
									{ saved }
								</p>
							</section>
							<section className="min-w-0">
								<h3 className="mb-2 font-semibold">
									{ __( 'Yours', 'pressylo' ) }
								</h3>
								<p className="mb-2 text-[13px] text-muted">
									{ __(
										'Struck out: only in the other. Underlined: only in yours.',
										'pressylo'
									) }
								</p>
								<div className="max-h-[50dvh] overflow-y-auto">
									<Difference
										before={ saved }
										after={ own }
									/>
								</div>
							</section>
						</div>
					);
				} }
			</Loaded>
			<ActionRow>
				<Button onPress={ onTakeOther }>
					{ __( 'Take the other', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					onPress={ () => {
						draft.keepOwn();
						onClose();
					} }
				>
					{ __( 'Keep mine', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
