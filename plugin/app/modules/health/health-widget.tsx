import { useAction } from '@pressylo/data';
import { Card, getButtonClasses, LoadingCard, Row } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { getHealth } from './health-actions';

/** Appears on Home only when something needs help. */
export default function HealthWidget() {
	const { data, isPending } = useAction( getHealth, {} );
	if ( isPending ) {
		return <LoadingCard />;
	}
	const problems =
		data?.checks.filter(
			( check ) => check.problems.length && ! check.is_advice
		) ?? [];
	return problems.length ? (
		<Card
			title={ __( 'This needs help', 'pressylo' ) }
			action={
				<Link to="/health" className={ getButtonClasses() }>
					{ __( 'Show all', 'pressylo' ) }
				</Link>
			}
		>
			{ problems.map( ( check ) => (
				<Row key={ check.key } title={ check.label }>
					{ check.problems[ 0 ] }
				</Row>
			) ) }
		</Card>
	) : null;
}
