/**
 * The last look before an article is on the website.
 */
import { MomentField } from '@pressylo/app';
import {
	ActionError,
	defineAction,
	formatNumber,
	isModuleOn,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	Notice,
	RadioField,
	showMessage,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import {
	type Article,
	publishArticle,
	scheduleArticle,
} from './article-actions';
import { nameArticle } from './article-names';
import type { Draft } from './use-draft';

const getPushAudience = defineAction( 'web_push.get_push_audience', 'GET' );

/** What most articles have. It is only a hint. */
const findGaps = ( article: Article ) =>
	[
		! article.main_image_id && __( 'It has no main picture.', 'pressylo' ),
		! article.standfirst && __( 'It has no introduction.', 'pressylo' ),
		! article.topics.length && __( 'It has no topics.', 'pressylo' ),
	].filter( Boolean ) as string[];

/** How many devices get a message, before it is too late. */
function PushReach( { article }: { article: Article } ) {
	const { data } = useAction( getPushAudience, { article_id: article.id } );
	if ( ! data ) {
		return null;
	}
	const count =
		( data.sends_articles ? data.followers : 0 ) +
		( article.is_breaking ? data.breaking : 0 );
	if ( ! count ) {
		return null;
	}
	return (
		<>
			<p className="text-muted">
				{ sprintf(
					/* translators: %s: number of devices. */
					_n(
						'A push message goes to %s device.',
						'A push message goes to %s devices.',
						count,
						'pressylo'
					),
					formatNumber( count )
				) }
			</p>
			{ article.is_breaking && data.breaking_today >= 3 && (
				<Notice tone="warning">
					{ __(
						'You have sent breaking news three times or more today. Readers switch it off when it comes too often.',
						'pressylo'
					) }
				</Notice>
			) }
		</>
	);
}

export function PublishDialog( {
	draft,
	onClose,
}: {
	draft: Draft;
	onClose: () => void;
} ) {
	const { article } = draft;
	const isPlanned = article.status === 'future';
	const [ when, setWhen ] = useState( isPlanned ? 'later' : 'now' );
	const [ moment, setMoment ] = useState< string | null >(
		isPlanned ? article.published_at : null
	);
	const finish = ( text: string ) => ( saved: Article ) => {
		draft.accept( saved );
		showMessage( text );
		onClose();
	};
	const publish = useChange( publishArticle, {
		onFinished: finish(
			__( 'The article is on the website.', 'pressylo' )
		),
	} );
	const schedule = useChange( scheduleArticle, {
		onFinished: finish(
			__( 'The article appears at the chosen time.', 'pressylo' )
		),
	} );
	const error = publish.error ?? schedule.error;
	const errors = error instanceof ActionError ? error.fields : {};
	const gaps = findGaps( article );
	return (
		<Dialog
			title={ __( 'Publish', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<p className="text-base font-semibold">
				{ nameArticle( article.headline ) }
			</p>
			{ error && (
				<Notice tone="danger">
					{ Object.values( errors ).join( ' ' ) || error.message }
				</Notice>
			) }
			{ gaps.length > 0 && (
				<Notice tone="warning">
					<ul>
						{ gaps.map( ( gap ) => (
							<li key={ gap }>{ gap }</li>
						) ) }
					</ul>
				</Notice>
			) }
			<RadioField
				label={ __( 'When?', 'pressylo' ) }
				value={ when }
				onChange={ setWhen }
				choices={ [
					{ value: 'now', label: __( 'Now', 'pressylo' ) },
					{ value: 'later', label: __( 'Later', 'pressylo' ) },
				] }
			/>
			{ when === 'later' && (
				<MomentField
					label={ __( 'Day', 'pressylo' ) }
					value={ moment }
					error={ errors.publish_at }
					onChange={ setMoment }
				/>
			) }
			{ isModuleOn( 'web_push' ) && article.push_mode !== 'off' && (
				<PushReach article={ article } />
			) }
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ publish.isPending || schedule.isPending }
					isDisabled={ when === 'later' && ! moment }
					onPress={ () => {
						if ( when === 'later' && moment ) {
							schedule.mutate( {
								...draft.getReference(),
								publish_at: moment,
							} );
						} else {
							publish.mutate( draft.getReference() );
						}
					} }
				>
					{ when === 'later'
						? __( 'Publish later', 'pressylo' )
						: __( 'Publish now', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
