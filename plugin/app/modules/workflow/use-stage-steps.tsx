/**
 * Moves articles from stage to stage: on, back, or aside.
 */
import { Question } from '@pressylo/app';
import { useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	type MenuItem,
	Notice,
	showError,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowRight, Archive, CornerUpLeft } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { getStages, nameArticle } from '../articles/article-names';
import { returnArticle, sendToStage, spikeArticle } from './workflow-actions';

/** What is known about an article that can be moved. */
export interface Movable {
	id: number;
	version: number;
	headline: string;
	stage: string;
	next_stage: string;
	may_send: boolean;
	return_stages: string[];
	may_spike: boolean;
}

export const nameStage = ( stage: string ) =>
	getStages().find( ( { value } ) => value === stage )?.label ?? stage;

/** What the button for the next step says. */
export function nameSending( stage: string ) {
	if ( stage === 'spiked' ) {
		return __( 'Take up again', 'pressylo' );
	}
	return [ 'writing', 'returned' ].includes( stage )
		? __( 'Send in', 'pressylo' )
		: __( 'Approve', 'pressylo' );
}

function ReturnDialog( {
	article,
	stage,
	onFinished,
	onClose,
}: {
	article: Movable;
	stage: string;
	onFinished: () => void;
	onClose: () => void;
} ) {
	const [ reason, setReason ] = useState( '' );
	const change = useChange( returnArticle, {
		refreshes: [ 'articles' ],
		onFinished: () => {
			showMessage( __( 'It was sent back.', 'pressylo' ) );
			onFinished();
		},
	} );
	return (
		<Dialog
			title={ sprintf(
				/* translators: %s: stage of an article, e.g. "Writing". */
				__( 'Back to: %s', 'pressylo' ),
				nameStage( stage )
			) }
			isOpen
			onClose={ onClose }
		>
			<p className="font-semibold">{ nameArticle( article.headline ) }</p>
			{ change.error && (
				<Notice tone="danger">{ change.error.message }</Notice>
			) }
			<TextField
				label={ __( 'What is missing?', 'pressylo' ) }
				value={ reason }
				onChange={ setReason }
				isRequired
				autoFocus
				rows={ 3 }
				maxLength={ 500 }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ change.isPending }
					isDisabled={ ! reason.trim() }
					onPress={ () =>
						change.mutate( {
							article_id: article.id,
							version: article.version,
							to_stage: stage as 'returned',
							reason,
						} )
					}
				>
					{ __( 'Send back', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

/**
 * The steps, and the question that belongs to them.
 *
 * @param onFinished Called when an article has moved.
 */
export function useStageSteps( onFinished: () => void = () => {} ): {
	/** To the next stage, or to a chosen one. */
	send: ( article: Movable, stage?: string ) => void;
	goBack: ( article: Movable, stage: string ) => void;
	spike: ( article: Movable ) => void;
	getItems: ( article: Movable ) => MenuItem[];
	isPending: boolean;
	question: ReactNode;
} {
	const [ asked, setAsked ] = useState< {
		article: Movable;
		stage: string;
	} | null >( null );
	const finish = () => {
		setAsked( null );
		onFinished();
	};
	const sending = useChange( sendToStage, {
		refreshes: [ 'articles' ],
		onFinished: ( { stage } ) => {
			showMessage(
				sprintf(
					/* translators: %s: stage of an article, e.g. "Copy edit". */
					__( 'Now at: %s', 'pressylo' ),
					nameStage( stage )
				)
			);
			finish();
		},
	} );
	const taking = useChange( returnArticle, {
		refreshes: [ 'articles' ],
		onFinished: finish,
	} );
	const spiking = useChange( spikeArticle, {
		refreshes: [ 'articles' ],
		onFinished: () => {
			showMessage( __( 'The article was put aside.', 'pressylo' ) );
			finish();
		},
	} );
	const refer = ( { id, version }: Movable ) => ( {
		article_id: id,
		version,
	} );
	const send = ( article: Movable, stage = '' ) =>
		sending.mutate(
			{ ...refer( article ), to_stage: stage as '' },
			{ onError: showError }
		);
	const goBack = ( article: Movable, stage: string ) => {
		if ( stage === 'writing' ) {
			// The writer takes the own article back. That needs no reason.
			taking.mutate(
				{ ...refer( article ), to_stage: 'writing', reason: '' },
				{ onError: showError }
			);
		} else {
			setAsked( { article, stage } );
		}
	};
	const spike = ( article: Movable ) =>
		setAsked( { article, stage: 'spiked' } );
	return {
		send,
		goBack,
		spike,
		isPending: sending.isPending || taking.isPending,
		getItems: ( article ) => [
			...( article.may_send
				? [
						{
							key: 'send',
							label: `${ nameSending( article.stage ) }: ${ nameStage( article.next_stage ) }`,
							icon: ArrowRight,
							onSelect: () => send( article ),
						},
					]
				: [] ),
			...article.return_stages.map( ( stage ) => ( {
				key: `back-${ stage }`,
				label: sprintf(
					/* translators: %s: stage of an article, e.g. "Writing". */
					__( 'Back to: %s', 'pressylo' ),
					nameStage( stage )
				),
				icon: CornerUpLeft,
				onSelect: () => goBack( article, stage ),
			} ) ),
			...( article.may_spike
				? [
						{
							key: 'spike',
							label: __( 'Put aside', 'pressylo' ),
							icon: Archive,
							onSelect: () => spike( article ),
						},
					]
				: [] ),
		],
		question:
			asked &&
			( asked.stage === 'spiked' ? (
				<Question
					title={ __( 'Put the article aside?', 'pressylo' ) }
					confirmLabel={ __( 'Put aside', 'pressylo' ) }
					reasonLabel={ __( 'Reason, for the writer', 'pressylo' ) }
					isPending={ spiking.isPending }
					error={ spiking.error }
					onConfirm={ ( reason ) =>
						spiking.mutate( { ...refer( asked.article ), reason } )
					}
					onClose={ () => {
						spiking.reset();
						setAsked( null );
					} }
				>
					<p className="font-semibold">
						{ nameArticle( asked.article.headline ) }
					</p>
					<p>
						{ __(
							'It is not used, but it is kept. You can take it up again.',
							'pressylo'
						) }
					</p>
				</Question>
			) : (
				<ReturnDialog
					article={ asked.article }
					stage={ asked.stage }
					onFinished={ finish }
					onClose={ () => setAsked( null ) }
				/>
			) ),
	};
}
