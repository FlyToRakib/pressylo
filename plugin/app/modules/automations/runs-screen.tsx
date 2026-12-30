/**
 * What automations did, and what did not work.
 */
import { ListPage } from '@pressylo/app';
import { formatDateTime, useAction, useChange } from '@pressylo/data';
import { Badge, Button, showError } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { History } from 'lucide-react';
import {
	listAutomations,
	listRuns,
	retryRun,
	type Run,
} from './automation-actions';
import { getStates } from './automation-names';

function RetryButton( { run }: { run: Run } ) {
	const retry = useChange( retryRun );
	return (
		<Button
			isPending={ retry.isPending }
			onPress={ () =>
				retry.mutate( { run_id: run.id }, { onError: showError } )
			}
		>
			{ __( 'Try again', 'pressylo' ) }
		</Button>
	);
}

export default function RunsScreen() {
	const { data } = useAction( listAutomations, {} );
	return (
		<ListPage
			screen="automation_runs"
			title={ __( 'What automations did', 'pressylo' ) }
			action={ listRuns }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getStates().map( ( { value, label } ) => ( {
						value,
						label,
					} ) ),
				},
				{
					name: 'automation_id',
					label: __( 'Automation', 'pressylo' ),
					choices: ( data?.automations ?? [] ).map(
						( { id, name } ) => ( {
							value: String( id ),
							label: name,
						} )
					),
				},
			] }
			columns={ [
				{
					key: 'name',
					label: __( 'Automation', 'pressylo' ),
					isTitle: true,
					render: ( run ) => (
						<span className="grid">
							<span className="font-semibold wrap-anywhere">
								{ run.name ||
									__( 'Deleted automation', 'pressylo' ) }
							</span>
							<span className="text-[13px] text-muted">
								{ formatDateTime( run.created_at ) }
							</span>
						</span>
					),
				},
				{
					key: 'headline',
					label: __( 'Article', 'pressylo' ),
					render: ( { article_id: id, headline } ) =>
						id && headline ? (
							<Link
								to={ `/articles/${ id }` }
								className="inline-flex min-h-11 items-center wrap-anywhere hover:underline"
							>
								{ headline }
							</Link>
						) : (
							'–'
						),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( run ) => {
						const state = getStates().find(
							( { value } ) => value === run.status
						);
						return (
							<span className="grid justify-items-start gap-1">
								<Badge tone={ state?.tone ?? 'neutral' }>
									{ state?.label ?? run.status }
								</Badge>
								{ run.results.map( ( result, place ) => (
									<span
										// Steps have no name of their own.
										key={ place }
										className="text-[13px] wrap-anywhere text-muted"
									>
										{ [ result.label, result.message ]
											.filter( Boolean )
											.join( ': ' ) }
									</span>
								) ) }
							</span>
						);
					},
				},
				{
					key: 'actions',
					label: __( 'Actions', 'pressylo' ),
					render: ( run ) =>
						run.status === 'failed' ? (
							<RetryButton run={ run } />
						) : null,
				},
			] }
			empty={ {
				icon: History,
				title: __( 'Nothing yet', 'pressylo' ),
				text: __(
					'As soon as an automation runs, you see here what it did.',
					'pressylo'
				),
			} }
		/>
	);
}
