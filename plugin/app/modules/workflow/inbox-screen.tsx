/**
 * Everything that waits for this person, and stays until it is done.
 */
import { Loaded } from '@pressylo/app';
import { formatNumber, useAction } from '@pressylo/data';
import { Badge, Card, EmptyState, PageHeader } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { CircleCheckBig } from 'lucide-react';
import { InboxRow } from './inbox-parts';
import { useStageSteps } from './use-stage-steps';
import { listInboxItems } from './workflow-actions';

export default function InboxScreen() {
	const inbox = useAction( listInboxItems, {}, { interval: 60_000 } );
	const steps = useStageSteps();
	return (
		<>
			<PageHeader
				title={ __( 'Inbox', 'pressylo' ) }
				description={ __(
					'Work that waits for you. It stays here until it is done.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ inbox ] }>
				{ () =>
					inbox.data!.groups.length ? (
						<div className="grid gap-4">
							{ inbox.data!.groups.map( ( group ) => (
								<Card
									key={ group.key }
									title={ group.label }
									action={
										<Badge>
											{ formatNumber( group.count ) }
										</Badge>
									}
								>
									{ group.items.map( ( item ) => (
										<InboxRow
											key={ `${ item.record_id }-${ item.stage }` }
											item={ item }
											group={ group.key }
											steps={ steps }
										/>
									) ) }
									{ group.count > group.items.length && (
										<p className="border-t border-line pt-3 text-muted">
											{ sprintf(
												/* translators: %s: number. */
												__(
													'And %s more. They follow when these are done.',
													'pressylo'
												),
												formatNumber(
													group.count -
														group.items.length
												)
											) }
										</p>
									) }
								</Card>
							) ) }
						</div>
					) : (
						<Card>
							<EmptyState
								icon={ CircleCheckBig }
								title={ __(
									'Nothing waits for you',
									'pressylo'
								) }
							>
								{ __(
									'Approvals, assignments and returned articles appear here.',
									'pressylo'
								) }
							</EmptyState>
						</Card>
					)
				}
			</Loaded>
			{ steps.question }
		</>
	);
}
