/**
 * Repairs old articles, some each day.
 */
import { formatNumber, useAction, useChange } from '@pressylo/data';
import { Button, Card, NumberField, showError } from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import {
	getArchiveRepair,
	startArchiveRepair,
	stopArchiveRepair,
} from './ai-actions';
import { formatMoney } from './ai-names';
import { useAi } from './use-ai';

export function ArchiveRepairCard() {
	const ai = useAi();
	const isPossible = ai.canDo( 'seo_repair' );
	const { data } = useAction(
		getArchiveRepair,
		{},
		{ isEnabled: isPossible }
	);
	const [ most, setMost ] = useState( 100 );
	const start = useChange( startArchiveRepair );
	const stop = useChange( stopArchiveRepair );
	if ( ! isPossible || ! data ) {
		return null;
	}
	const count = data.article_count;
	const part = count ? Math.min( most, count ) / count : 0;
	return (
		<Card title={ __( 'Repair the archive', 'pressylo' ) }>
			<div className="grid gap-4">
				<p>
					{ sprintf(
						/* translators: %s: number of articles. */
						_n(
							'%s published article has gaps that can be repaired: title and description for search, topics, key points, words for pictures, links, order of headings.',
							'%s published articles have gaps that can be repaired: title and description for search, topics, key points, words for pictures, links, order of headings.',
							count,
							'pressylo'
						),
						formatNumber( count )
					) }
				</p>
				{ data.is_running && (
					<div className="flex flex-wrap items-center gap-3">
						<span role="status">
							{ sprintf(
								/* translators: %s: number of articles. */
								__(
									'It works in the background. Still to do: %s',
									'pressylo'
								),
								formatNumber( data.left_count )
							) }
						</span>
						<Button
							isPending={ stop.isPending }
							onPress={ () =>
								stop.mutate( {}, { onError: showError } )
							}
						>
							{ __( 'Stop', 'pressylo' ) }
						</Button>
					</div>
				) }
				{ ! data.is_running && count > 0 && (
					<>
						<NumberField
							label={ __( 'Repair at most', 'pressylo' ) }
							unit={ __( 'articles', 'pressylo' ) }
							value={ most }
							minValue={ 1 }
							maxValue={ 100000 }
							onChange={ setMost }
							{ ...( data.cost !== null && {
								help: sprintf(
									/* translators: %s: an amount of money. */
									__( 'Costs about %s.', 'pressylo' ),
									formatMoney( data.cost * part )
								),
							} ) }
						/>
						<Button
							className="justify-self-start"
							isPending={ start.isPending }
							onPress={ () =>
								start.mutate(
									{ most_articles: most },
									{ onError: showError }
								)
							}
						>
							{ __( 'Start', 'pressylo' ) }
						</Button>
					</>
				) }
			</div>
		</Card>
	);
}
