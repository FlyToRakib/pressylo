/**
 * A change that somebody suggests for a published article.
 */
import { Loaded, NotFound, Question } from '@pressylo/app';
import { formatDateTime, useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Card,
	getButtonClasses,
	Notice,
	PageHeader,
	showError,
	showMessage,
	Switch,
} from '@pressylo/ui';
import { Link, useNavigate, useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import { nameArticle } from '../articles/article-names';
import { Difference, writePlainly } from '../articles/difference';
import {
	approvePendingEdit,
	getPendingEdit,
	rejectPendingEdit,
} from './workflow-actions';

export default function PendingEditScreen() {
	const params = useParams( { strict: false } ) as Record< string, string >;
	const id = Number( params.edit );
	const isKnown = Number.isInteger( id ) && id > 0;
	const navigate = useNavigate();
	const [ isPublic, setPublic ] = useState( false );
	const [ isRefusing, setRefusing ] = useState( false );
	const edit = useAction(
		getPendingEdit,
		{ pending_edit_id: id },
		{ isEnabled: isKnown }
	);
	const finish = ( text: string ) => {
		showMessage( text );
		void navigate( { to: `/articles/${ edit.data!.article_id }` } );
	};
	const approve = useChange( approvePendingEdit, {
		refreshes: [ 'articles' ],
		onFinished: () =>
			finish( __( 'The website shows the change.', 'pressylo' ) ),
	} );
	const reject = useChange( rejectPendingEdit, {
		onFinished: () =>
			finish( __( 'The change was not used.', 'pressylo' ) ),
	} );
	if ( ! isKnown ) {
		return <NotFound />;
	}
	return (
		<Loaded questions={ [ edit ] }>
			{ () => {
				const {
					current,
					suggested,
					status,
					may_decide: mayDecide,
					may_withdraw: mayWithdraw,
					...one
				} = edit.data!;
				const reference = {
					pending_edit_id: one.id,
					version: one.version,
				};
				const isWaiting = status === 'waiting';
				return (
					<>
						<PageHeader
							title={ nameArticle( current.headline ) }
							description={ sprintf(
								/* translators: 1: name of a person, 2: day and time. */
								__( 'Suggested by %1$s, %2$s', 'pressylo' ),
								one.submitted_by_name,
								formatDateTime( one.created_at )
							) }
							actions={
								<Link
									to={ `/articles/${ one.article_id }` }
									className={ getButtonClasses() }
								>
									<ArrowLeft
										size={ 16 }
										aria-hidden
										className="rtl:rotate-180"
									/>
									{ __( 'To the article', 'pressylo' ) }
								</Link>
							}
						/>
						<div className="grid gap-4">
							{ ! isWaiting && (
								<Notice
									tone={
										status === 'accepted'
											? 'success'
											: 'neutral'
									}
								>
									{ status === 'accepted'
										? __(
												'This change is on the website.',
												'pressylo'
											)
										: __(
												'This change was not used.',
												'pressylo'
											) }
								</Notice>
							) }
							{ isWaiting && one.is_outdated && (
								<Notice tone="warning">
									{ __(
										'The article was changed after this was suggested. Please compare with care.',
										'pressylo'
									) }
								</Notice>
							) }
							{ one.note && (
								<Notice>
									<span className="whitespace-pre-wrap">
										{ one.note }
									</span>
								</Notice>
							) }
							<Card
								title={ __( 'What would change', 'pressylo' ) }
							>
								<p className="mb-3 text-muted">
									{ __(
										'Struck out: is there now. Underlined: would be new.',
										'pressylo'
									) }
								</p>
								<Difference
									before={ writePlainly( current ) }
									after={ writePlainly( suggested ) }
								/>
							</Card>
							{ isWaiting && ( mayDecide || mayWithdraw ) && (
								<Card>
									{ mayDecide && (
										<Switch
											isSelected={ isPublic }
											onChange={ setPublic }
										>
											{ __(
												'Readers see that the article was updated',
												'pressylo'
											) }
										</Switch>
									) }
									<ActionRow>
										<Button
											onPress={ () =>
												mayDecide
													? setRefusing( true )
													: reject.mutate(
															{
																...reference,
																reason: '',
															},
															{
																onError:
																	showError,
															}
														)
											}
										>
											{ mayDecide
												? __( 'Do not use', 'pressylo' )
												: __(
														'Take it back',
														'pressylo'
													) }
										</Button>
										{ mayDecide && (
											<Button
												kind="main"
												isPending={ approve.isPending }
												onPress={ () =>
													approve.mutate(
														{
															...reference,
															article_version:
																one.article_version,
															is_public_update:
																isPublic,
														},
														{ onError: showError }
													)
												}
											>
												{ __(
													'Use the change',
													'pressylo'
												) }
											</Button>
										) }
									</ActionRow>
								</Card>
							) }
						</div>
						{ isRefusing && (
							<Question
								title={ __(
									'Do not use this change?',
									'pressylo'
								) }
								confirmLabel={ __( 'Do not use', 'pressylo' ) }
								reasonLabel={ __(
									'Why? The person reads this.',
									'pressylo'
								) }
								isPending={ reject.isPending }
								error={ reject.error }
								onConfirm={ ( reason ) =>
									reject.mutate( { ...reference, reason } )
								}
								onClose={ () => {
									reject.reset();
									setRefusing( false );
								} }
							>
								{ nameArticle( current.headline ) }
							</Question>
						) }
					</>
				);
			} }
		</Loaded>
	);
}
