import { Badge } from '@pressylo/ui';
import { getStages } from './article-names';

export function StageBadge( { stage }: { stage: string } ) {
	const found = getStages().find( ( { value } ) => value === stage );
	return <Badge tone={ found?.tone ?? 'neutral' }>{ found?.label }</Badge>;
}
