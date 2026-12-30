/**
 * Where an article stands, what is still missing, and how it came here.
 */
import { formatDateTime, useChange } from '@pressylo/data';
import { Badge, Checkbox, joinClasses, Notice, showError } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { CircleCheck, CircleDashed } from 'lucide-react';
import { nameStage } from './use-stage-steps';
import { checkChecklistItem, type Progress } from './workflow-actions';

export function ProgressGroup( {
	progress,
	canCheck,
}: {
	progress: Progress;
	/** Whether this person may tick something. */
	canCheck: boolean;
} ) {
	const { checklist, changes, stages, stage: current } = progress;
	const check = useChange( checkChecklistItem );
	const problems = progress.next_stage
		? progress.send_problems
		: progress.publish_problems;
	const place = stages.indexOf( current );
	return (
		<div className="grid gap-4">
			{ stages.length > 0 && (
				<ol className="flex flex-wrap items-center gap-1.5 text-[13px]">
					{ stages.map( ( stage, index ) => (
						<li
							key={ stage }
							aria-current={
								stage === current ? 'step' : undefined
							}
							className={ joinClasses(
								'rounded-md px-2 py-0.5',
								stage === current
									? 'bg-accent-subtle font-semibold text-accent-text'
									: 'bg-sunken text-muted'
							) }
						>
							{ nameStage( stage ) }
							{ index < place && ' ✓' }
						</li>
					) ) }
				</ol>
			) }
			{ problems.length > 0 && (
				<Notice tone="warning">
					<ul className="grid gap-1">
						{ problems.map( ( problem ) => (
							<li key={ problem }>{ problem }</li>
						) ) }
					</ul>
				</Notice>
			) }
			{ checklist.length > 0 && (
				<ul
					aria-label={ __( 'Checklist', 'pressylo' ) }
					className="grid gap-1"
				>
					{ checklist.map( ( item ) => (
						<li key={ item.key }>
							{ item.is_automatic ? (
								<span className="flex min-h-9 items-center gap-2.5">
									{ item.is_done ? (
										<CircleCheck
											size={ 18 }
											aria-label={ __(
												'Done',
												'pressylo'
											) }
											className="shrink-0 text-success"
										/>
									) : (
										<CircleDashed
											size={ 18 }
											aria-label={ __(
												'Missing',
												'pressylo'
											) }
											className="shrink-0 text-muted"
										/>
									) }
									{ item.label }
									{ item.is_required && (
										<Badge>
											{ __( 'Required', 'pressylo' ) }
										</Badge>
									) }
								</span>
							) : (
								<Checkbox
									isSelected={ item.is_done }
									isDisabled={ ! canCheck || check.isPending }
									onChange={ ( isChecked ) =>
										check.mutate(
											{
												article_id: progress.article_id,
												item_key: item.key,
												is_checked: isChecked,
											},
											{ onError: showError }
										)
									}
								>
									{ item.label }
									{ item.checked_by_name && (
										<small className="block text-muted">
											{ item.checked_by_name }
										</small>
									) }
									{ item.is_required && ! item.is_done && (
										<small className="block text-muted">
											{ __( 'Required', 'pressylo' ) }
										</small>
									) }
								</Checkbox>
							) }
						</li>
					) ) }
				</ul>
			) }
			{ changes.length > 0 && (
				<details>
					<summary className="flex min-h-11 cursor-pointer items-center text-accent-text underline md:min-h-8">
						{ __( 'How it came here', 'pressylo' ) }
					</summary>
					<ol className="grid gap-3 pt-1">
						{ changes.map( ( change ) => (
							<li key={ change.id } className="text-[13px]">
								<p className="font-semibold">
									{ nameStage( change.to_stage ) }
								</p>
								<p className="text-muted">
									{ [
										change.user_name,
										formatDateTime( change.created_at ),
									]
										.filter( Boolean )
										.join( ' · ' ) }
								</p>
								{ change.reason && (
									<p className="whitespace-pre-wrap">
										{ change.reason }
									</p>
								) }
							</li>
						) ) }
					</ol>
				</details>
			) }
			{ ! stages.length && ! changes.length && (
				<p className="text-muted">
					{ sprintf(
						/* translators: %s: stage of an article, e.g. "Writing". */
						__( 'Now at: %s', 'pressylo' ),
						nameStage( current )
					) }
				</p>
			) }
		</div>
	);
}
