/**
 * What AI has prepared for this person.
 */
import { Loaded } from '@pressylo/app';
import { useAction } from '@pressylo/data';
import { Card, EmptyState, PageHeader } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { ListChecks } from 'lucide-react';
import { listChangeRequests } from './ai-actions';
import { ChangeCard } from './change-card';

export default function ChangesScreen() {
	const list = useAction( listChangeRequests, {} );
	return (
		<div className="mx-auto max-w-200">
			<PageHeader
				title={ __( 'Changes by AI', 'pressylo' ) }
				description={ __(
					'Prepared for you. Nothing happens before you say yes.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ list ] }>
				{ () =>
					list.data!.items.length ? (
						<div className="grid gap-4">
							{ list.data!.items.map( ( change ) => (
								<ChangeCard
									key={ change.id }
									change={ change }
								/>
							) ) }
						</div>
					) : (
						<Card>
							<EmptyState
								icon={ ListChecks }
								title={ __( 'Nothing waits', 'pressylo' ) }
							>
								{ __(
									'When the assistant or your AI app wants to change something, you decide here.',
									'pressylo'
								) }
							</EmptyState>
						</Card>
					)
				}
			</Loaded>
		</div>
	);
}
