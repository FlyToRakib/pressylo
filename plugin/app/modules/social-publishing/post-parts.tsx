/**
 * State of a post, and what can be done with it.
 */
import { Question } from '@pressylo/app';
import { formatDateTime, formatNumber, useChange } from '@pressylo/data';
import { Badge, Button, showError } from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { cancelPost, retryPost, type SocialPost } from './social-actions';
import { getStates } from './social-names';

export function PostState( { post }: { post: SocialPost } ) {
	const state = getStates().find( ( { value } ) => value === post.status )!;
	const moment = post.sent_at || post.send_at;
	return (
		<span className="grid justify-items-start gap-1">
			<span className="flex flex-wrap items-center gap-2">
				<Badge tone={ state.tone }>{ state.label }</Badge>
				{ post.is_outdated && post.status === 'sent' && (
					<Badge tone="warning">
						{ __( 'Shows an old state', 'pressylo' ) }
					</Badge>
				) }
				{ post.status === 'waiting' && ! moment && (
					<span className="text-[13px] text-muted">
						{ __( 'with the article', 'pressylo' ) }
					</span>
				) }
				{ moment && (
					<span className="text-[13px] text-muted">
						{ formatDateTime( moment ) }
					</span>
				) }
			</span>
			{ post.visit_count > 0 && (
				<span className="text-[13px] text-muted">
					{ sprintf(
						/* translators: %s: number of visits. */
						_n(
							'%s visit from this post',
							'%s visits from this post',
							post.visit_count,
							'pressylo'
						),
						formatNumber( post.visit_count )
					) }
				</span>
			) }
			{ post.problem && (
				<span className="text-[13px] wrap-anywhere text-muted">
					{ post.problem }
				</span>
			) }
		</span>
	);
}

export function PostButtons( { post }: { post: SocialPost } ) {
	const [ isAsking, setAsking ] = useState( false );
	const retry = useChange( retryPost );
	const cancel = useChange( cancelPost, {
		onFinished: () => setAsking( false ),
	} );
	const isSent = post.status === 'sent';
	const target = { social_post_id: post.id };
	return (
		<span className="flex flex-wrap items-center gap-2">
			{ post.url && (
				<a
					href={ post.url }
					target="_blank"
					rel="noreferrer noopener"
					className="inline-flex min-h-11 items-center font-semibold text-accent-text hover:underline md:min-h-9"
				>
					{ __( 'Look at it', 'pressylo' ) }
				</a>
			) }
			{ [ 'failed', 'canceled' ].includes( post.status ) && (
				<Button
					isPending={ retry.isPending }
					onPress={ () =>
						retry.mutate( target, { onError: showError } )
					}
				>
					{ __( 'Try again', 'pressylo' ) }
				</Button>
			) }
			{ [ 'waiting', 'sent' ].includes( post.status ) && (
				<Button onPress={ () => setAsking( true ) }>
					{ isSent
						? __( 'Take away', 'pressylo' )
						: __( 'Stop', 'pressylo' ) }
				</Button>
			) }
			{ isAsking && (
				<Question
					title={
						isSent
							? __( 'Take this post away?', 'pressylo' )
							: __( 'Stop this post?', 'pressylo' )
					}
					confirmLabel={
						isSent
							? __( 'Take away', 'pressylo' )
							: __( 'Stop', 'pressylo' )
					}
					isPending={ cancel.isPending }
					error={ cancel.error }
					onClose={ () => setAsking( false ) }
					onConfirm={ () => cancel.mutate( target ) }
				>
					{ isSent
						? __(
								'It is deleted in the network, with its comments. This cannot be undone.',
								'pressylo'
							)
						: __( 'It is not sent.', 'pressylo' ) }
				</Question>
			) }
		</span>
	);
}
