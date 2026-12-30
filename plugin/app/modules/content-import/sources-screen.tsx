/**
 * Where articles come from.
 */
import { Loaded, Question, useListState } from '@pressylo/app';
import { can, formatTimeAgo, useAction, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	EmptyState,
	getButtonClasses,
	Notice,
	PageHeader,
	Row,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { FileInput, Plus } from 'lucide-react';
import { useState } from 'react';
import { listSources, type Source, stopPublishing } from './import-actions';
import { getTypes } from './import-names';
import { NewSource } from './new-source';

function SourceRow( { source }: { source: Source } ) {
	const { name, last_run_at: visited, waiting_count: waiting } = source;
	return (
		<Row
			name={ name }
			title={
				<Link
					to={ `/imports/${ source.id }` }
					className="inline-flex min-h-11 items-center font-semibold wrap-anywhere hover:underline"
				>
					{ name }
				</Link>
			}
			end={
				<span className="flex flex-wrap gap-2">
					{ source.last_problem && (
						<Badge tone="danger">
							{ __( 'No answer', 'pressylo' ) }
						</Badge>
					) }
					{ source.is_trusted && (
						<Badge tone="info">
							{ __( 'Publishes by itself', 'pressylo' ) }
						</Badge>
					) }
					{ source.status === 'paused' && (
						<Badge tone="warning">
							{ __( 'Off', 'pressylo' ) }
						</Badge>
					) }
				</span>
			}
		>
			{ [
				getTypes().find( ( { value } ) => value === source.source_type )
					?.label,
				waiting > 0 &&
					sprintf(
						/* translators: %d: number of articles. */
						_n(
							'%d article waits',
							'%d articles wait',
							waiting,
							'pressylo'
						),
						waiting
					),
				visited &&
					sprintf(
						/* translators: %s: how long ago. */
						__( 'Looked %s', 'pressylo' ),
						formatTimeAgo( visited )
					),
			]
				.filter( Boolean )
				.join( ' · ' ) }
		</Row>
	);
}

export default function SourcesScreen() {
	const { state, change } = useListState();
	const sources = useAction( listSources, {} );
	const [ isStopping, setStopping ] = useState( false );
	const stop = useChange( stopPublishing, {
		onFinished: () => setStopping( false ),
	} );
	const list = sources.data?.sources ?? [];
	const isAutomatic = list.some( ( { is_trusted: is } ) => is );
	const add = (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New source', 'pressylo' ) }
		</Button>
	);
	return (
		<>
			<PageHeader
				title={ __( 'Content import', 'pressylo' ) }
				description={ __(
					'Articles from your apps, agencies, feeds and tables.',
					'pressylo'
				) }
				actions={
					<>
						{ can( 'publish_articles' ) && (
							<Link
								to="/imports/items"
								className={ getButtonClasses( 'normal' ) }
							>
								{ __( 'What came in', 'pressylo' ) }
							</Link>
						) }
						{ add }
					</>
				}
			/>
			<Loaded questions={ [ sources ] }>
				{ () => (
					<div className="grid gap-4">
						{ isAutomatic && (
							<Notice tone="info">
								<span className="flex flex-wrap items-center justify-between gap-3">
									{ __(
										'Some sources publish without a person.',
										'pressylo'
									) }
									{ can( 'publish_articles' ) && (
										<Button
											kind="danger"
											onPress={ () =>
												setStopping( true )
											}
										>
											{ __( 'Stop all', 'pressylo' ) }
										</Button>
									) }
								</span>
							</Notice>
						) }
						{ list.length > 0 ? (
							<Card>
								{ list.map( ( source ) => (
									<SourceRow
										key={ source.id }
										source={ source }
									/>
								) ) }
							</Card>
						) : (
							<EmptyState
								icon={ FileInput }
								title={ __( 'No sources', 'pressylo' ) }
								action={ add }
							>
								{ __(
									'Let another program, an agency or a feed bring articles. At first they only become drafts.',
									'pressylo'
								) }
							</EmptyState>
						) }
					</div>
				) }
			</Loaded>
			{ state.new && (
				<NewSource onClose={ () => change( { new: '' } ) } />
			) }
			{ isStopping && (
				<Question
					title={ __(
						'Stop publishing without a person?',
						'pressylo'
					) }
					confirmLabel={ __( 'Stop all', 'pressylo' ) }
					isPending={ stop.isPending }
					error={ stop.error }
					onConfirm={ () => stop.mutate( {} ) }
					onClose={ () => setStopping( false ) }
				>
					{ __(
						'From now on, all sources only make drafts. What is online stays online.',
						'pressylo'
					) }
				</Question>
			) }
		</>
	);
}
