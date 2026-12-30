import { Loaded } from '@pressylo/app';
import { formatDateTime, useAction } from '@pressylo/data';
import { Badge, Button, Card, PageHeader, Row } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { RefreshCw } from 'lucide-react';
import { getHealth } from './health-actions';

export default function HealthScreen() {
	const health = useAction( getHealth, {} );
	return (
		<div className="mx-auto max-w-200">
			<PageHeader
				title={ __( 'Health', 'pressylo' ) }
				description={ __(
					'Whether everything behind the newspaper works.',
					'pressylo'
				) }
				actions={
					<Button
						icon={ RefreshCw }
						isPending={ health.isFetching }
						onPress={ () => void health.refetch() }
					>
						{ __( 'Check again', 'pressylo' ) }
					</Button>
				}
			/>
			<Loaded questions={ [ health ] }>
				{ () => (
					<div className="grid gap-4">
						<Card>
							{ health.data!.checks.map( ( check ) => (
								<Row
									key={ check.key }
									title={ check.label }
									end={ <State check={ check } /> }
								>
									{ check.problems.map( ( problem ) => (
										<p key={ problem }>{ problem }</p>
									) ) }
								</Row>
							) ) }
						</Card>
						{ health.data!.errors.length > 0 && (
							<Card title={ __( 'Last errors', 'pressylo' ) }>
								{ health.data!.errors.map( ( error ) => (
									<Row
										key={ error.reference }
										title={ error.reference }
									>
										<p>
											{ formatDateTime(
												error.happened_at
											) }
											{ ' · ' }
											{ error.place }
										</p>
										<p className="font-mono text-[13px] break-all">
											{ error.error } { error.file }
										</p>
									</Row>
								) ) }
							</Card>
						) }
					</div>
				) }
			</Loaded>
		</div>
	);
}

function State( {
	check: { problems, is_advice: isAdvice },
}: {
	check: { problems: string[]; is_advice: boolean };
} ) {
	if ( ! problems.length ) {
		return <Badge tone="success">{ __( 'Good', 'pressylo' ) }</Badge>;
	}
	return isAdvice ? (
		<Badge tone="warning">{ __( 'Could be better', 'pressylo' ) }</Badge>
	) : (
		<Badge tone="danger">{ __( 'Needs help', 'pressylo' ) }</Badge>
	);
}
