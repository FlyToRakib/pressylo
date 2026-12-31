/**
 * Small helps for writing. Each one shows its answer, and a person decides.
 */
import { useChange } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Dialog,
	Notice,
	RadioField,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import {
	acceptSuggestions,
	checkClaims,
	suggestHeadlines,
	summarizeArticle,
	writeSocialTexts,
	writeStandfirst,
} from './ai-actions';
import { Answer, CopyButton } from './answer';
import { useAnswer } from './use-ai';

export interface TextDialogProps {
	articleId: number;
	getVersion: () => number;
	/** Puts words into the editor. */
	onText: ( text: { headline?: string; standfirst?: string } ) => void;
	/** The server has saved something. */
	onSaved: () => void;
	onClose: () => void;
}

export function HeadlinesDialog( {
	articleId,
	onText,
	onClose,
}: TextDialogProps ) {
	const [ chosen, setChosen ] = useState( '' );
	const question = useAnswer( suggestHeadlines, { article_id: articleId } );
	return (
		<Dialog
			title={ __( 'Ideas for the headline', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<Answer question={ question }>
				{ question.data && (
					<>
						<RadioField
							label={ __( 'Headline', 'pressylo' ) }
							choices={ question.data.headlines.map(
								( headline ) => ( {
									value: headline,
									label: headline,
								} )
							) }
							value={ chosen }
							onChange={ setChosen }
						/>
						<ActionRow>
							<Button onPress={ question.ask }>
								{ __( 'Other ideas', 'pressylo' ) }
							</Button>
							<Button
								kind="main"
								isDisabled={ ! chosen }
								onPress={ () => {
									onClose();
									onText( { headline: chosen } );
								} }
							>
								{ __( 'Take it', 'pressylo' ) }
							</Button>
						</ActionRow>
					</>
				) }
			</Answer>
		</Dialog>
	);
}

export function StandfirstDialog( {
	articleId,
	onText,
	onClose,
}: TextDialogProps ) {
	/** Null until somebody changes the answer. */
	const [ typed, setTyped ] = useState< string | null >( null );
	const question = useAnswer( writeStandfirst, { article_id: articleId } );
	const text = typed ?? question.data?.standfirst ?? '';
	return (
		<Dialog
			title={ __( 'Introduction', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<Answer question={ question }>
				{ question.data && (
					<>
						<TextField
							label={ __( 'Introduction', 'pressylo' ) }
							rows={ 4 }
							maxLength={ 1000 }
							value={ text }
							onChange={ setTyped }
						/>
						<ActionRow>
							<Button
								onPress={ () => {
									setTyped( null );
									question.ask();
								} }
							>
								{ __( 'Another one', 'pressylo' ) }
							</Button>
							<Button
								kind="main"
								isDisabled={ ! text }
								onPress={ () => {
									onClose();
									onText( { standfirst: text } );
								} }
							>
								{ __( 'Take it', 'pressylo' ) }
							</Button>
						</ActionRow>
					</>
				) }
			</Answer>
		</Dialog>
	);
}

/** Saves what the server puts into the right place. */
function useAccept( {
	articleId,
	getVersion,
	onSaved,
	onClose,
}: TextDialogProps ) {
	const accept = useChange( acceptSuggestions, {
		refreshes: [ 'articles' ],
		onFinished: () => {
			showMessage( __( 'Saved. You can undo it.', 'pressylo' ) );
			onClose();
			onSaved();
		},
	} );
	return {
		error: accept.error,
		isPending: accept.isPending,
		save: ( values: Record< string, string | string[] > ) =>
			accept.mutate( {
				article_id: articleId,
				version: getVersion(),
				task: 'preparation',
				values: Object.fromEntries(
					Object.entries( values ).filter(
						( [ , value ] ) => value.length
					)
				),
			} ),
	};
}

export function SummaryDialog( props: TextDialogProps ) {
	const question = useAnswer( summarizeArticle, {
		article_id: props.articleId,
	} );
	const accept = useAccept( props );
	const { data } = question;
	return (
		<Dialog
			title={ __( 'Summary and key points', 'pressylo' ) }
			isOpen
			onClose={ props.onClose }
		>
			<Answer question={ question }>
				{ data && (
					<>
						{ accept.error && (
							<Notice tone="danger">
								{ accept.error.message }
							</Notice>
						) }
						<p>{ data.summary }</p>
						<ul className="grid list-disc gap-1 ps-5">
							{ data.key_points.map( ( point ) => (
								<li key={ point }>{ point }</li>
							) ) }
						</ul>
						<ActionRow>
							<CopyButton
								text={ data.summary }
								name={ __( 'Summary', 'pressylo' ) }
							/>
							<Button
								kind="main"
								isPending={ accept.isPending }
								onPress={ () =>
									accept.save( {
										key_points: data.key_points,
									} )
								}
							>
								{ __(
									'Put the points above the text',
									'pressylo'
								) }
							</Button>
						</ActionRow>
					</>
				) }
			</Answer>
		</Dialog>
	);
}

const getFindings = () => ( {
	claim: __( 'Check this', 'pressylo' ),
	missing: __( 'Something is missing', 'pressylo' ),
	one_sided: __( 'Takes sides', 'pressylo' ),
	legal: __( 'Could bring trouble in court', 'pressylo' ),
	headline: __( 'The headline says something else', 'pressylo' ),
} );

export function ClaimsDialog( { articleId, onClose }: TextDialogProps ) {
	const question = useAnswer( checkClaims, { article_id: articleId } );
	return (
		<Dialog
			title={ __( 'What a person should check', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			<Answer question={ question }>
				{ question.data && (
					<>
						{ question.data.claims.length ? (
							<ul className="grid gap-3">
								{ question.data.claims.map(
									( { kind, text, reason } ) => (
										<li
											key={ `${ text } ${ reason }` }
											className="grid justify-items-start gap-1"
										>
											<Badge
												tone={
													kind === 'legal'
														? 'danger'
														: 'neutral'
												}
											>
												{ getFindings()[ kind ] }
											</Badge>
											{ text && (
												<q className="wrap-anywhere">
													{ text }
												</q>
											) }
											<span className="text-muted">
												{ reason }
											</span>
										</li>
									)
								) }
							</ul>
						) : (
							<p>{ __( 'AI found nothing.', 'pressylo' ) }</p>
						) }
						<p className="text-muted">
							{ __(
								'AI can be wrong. It does not replace your own check.',
								'pressylo'
							) }
						</p>
						<ActionRow>
							<Button kind="main" onPress={ onClose }>
								{ __( 'Done', 'pressylo' ) }
							</Button>
						</ActionRow>
					</>
				) }
			</Answer>
		</Dialog>
	);
}

export function ChannelTextsDialog( props: TextDialogProps ) {
	const question = useAnswer( writeSocialTexts, {
		article_id: props.articleId,
	} );
	const accept = useAccept( props );
	const { data } = question;
	return (
		<Dialog
			title={ __( 'Texts for other channels', 'pressylo' ) }
			isOpen
			isWide
			onClose={ props.onClose }
		>
			<Answer question={ question }>
				{ data && (
					<>
						{ accept.error && (
							<Notice tone="danger">
								{ accept.error.message }
							</Notice>
						) }
						{ [
							{
								name: __(
									'Headline in social networks',
									'pressylo'
								),
								text: data.social_headline,
							},
							{
								name: __( 'Push message', 'pressylo' ),
								text: data.push_text,
							},
							{ name: 'Facebook', text: data.facebook },
							{ name: 'X', text: data.x },
							{
								name: __( 'Newsletter', 'pressylo' ),
								text: data.newsletter,
							},
						].map( ( { name, text } ) => (
							<section
								key={ name }
								className="flex flex-wrap items-start justify-between gap-2"
							>
								<div className="min-w-0 flex-[1_1_16rem]">
									<h3 className="font-semibold">{ name }</h3>
									<p className="whitespace-pre-line wrap-anywhere">
										{ text }
									</p>
								</div>
								<CopyButton text={ text } name={ name } />
							</section>
						) ) }
						<ActionRow>
							<Button onPress={ props.onClose }>
								{ __( 'Close', 'pressylo' ) }
							</Button>
							<Button
								kind="main"
								isPending={ accept.isPending }
								onPress={ () =>
									accept.save( {
										social_headline: data.social_headline,
										push_text: data.push_text,
									} )
								}
							>
								{ __(
									'Save headline and push message',
									'pressylo'
								) }
							</Button>
						</ActionRow>
					</>
				) }
			</Answer>
		</Dialog>
	);
}
