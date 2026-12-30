/**
 * How an article will look in search results, and what can be better.
 */
import { useAction, useChange } from '@pressylo/data';
import { Button, Notice, showMessage } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { WandSparkles } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { PrepareDialog } from '../ai/prepare-dialog';
import { useAi } from '../ai/use-ai';
import { checkArticleSeo, repairArticleSeo } from '../seo/seo-actions';

export function ArticleSearch( {
	articleId,
	isSaving,
	canRepair,
	getVersion,
	saveAnd,
	onRepaired,
}: {
	articleId: number;
	/** What was saved is checked again. */
	isSaving: boolean;
	canRepair: boolean;
	getVersion: () => number;
	/** Saves what was typed, then goes on. */
	saveAnd: ( step: () => void ) => void;
	onRepaired: () => void;
} ) {
	const ai = useAi();
	const [ isAsking, setAsking ] = useState( false );
	const { data, refetch } = useAction( checkArticleSeo, {
		article_id: articleId,
	} );
	const repair = useChange( repairArticleSeo, {
		onFinished: () => {
			showMessage( __( 'Repaired.', 'pressylo' ) );
			onRepaired();
		},
	} );
	const wasSaving = useRef( false );
	useEffect( () => {
		if ( wasSaving.current && ! isSaving ) {
			void refetch();
		}
		wasSaving.current = isSaving;
	}, [ isSaving, refetch ] );
	if ( ! data ) {
		return null;
	}
	return (
		<>
			<div className="grid gap-1 rounded-md border border-line p-3">
				<p className="text-[13px] break-all text-muted">{ data.url }</p>
				<p className="font-semibold wrap-anywhere text-accent-text">
					{ data.title || __( 'Without headline', 'pressylo' ) }
				</p>
				<p className="text-[13px] wrap-anywhere">
					{ data.description }
				</p>
			</div>
			{ repair.error && (
				<Notice tone="danger">{ repair.error.message }</Notice>
			) }
			{ data.problems.length ? (
				<ul className="grid gap-3">
					{ data.problems.map(
						( { key, label, text, repaired_by: repairedBy } ) => (
							<li key={ key } className="grid gap-1">
								<strong>{ label }</strong>
								<span className="text-muted">{ text }</span>
								{ repairedBy === 'rule' && canRepair && (
									<Button
										className="justify-self-start"
										isPending={ repair.isPending }
										onPress={ () =>
											saveAnd( () =>
												repair.mutate( {
													article_id: articleId,
													version: getVersion(),
												} )
											)
										}
									>
										{ __( 'Repair', 'pressylo' ) }
									</Button>
								) }
								{ repairedBy === 'ai' &&
									canRepair &&
									ai.canDo( 'seo_repair' ) && (
										<Button
											className="justify-self-start"
											icon={ WandSparkles }
											aria-label={ sprintf(
												/* translators: %s: what is missing. */
												__(
													'Let AI repair it: %s',
													'pressylo'
												),
												label
											) }
											onPress={ () =>
												saveAnd( () =>
													setAsking( true )
												)
											}
										>
											{ __(
												'Let AI repair it',
												'pressylo'
											) }
										</Button>
									) }
							</li>
						)
					) }
				</ul>
			) : (
				<p className="text-muted">
					{ __( 'Everything is right.', 'pressylo' ) }
				</p>
			) }
			{ isAsking && (
				<PrepareDialog
					articleId={ articleId }
					task="seo_repair"
					getVersion={ getVersion }
					onAccepted={ onRepaired }
					onClose={ () => setAsking( false ) }
				/>
			) }
		</>
	);
}
