/**
 * Links with which somebody outside can read one draft.
 */
import { formatDateTime, useAction, useChange } from '@pressylo/data';
import {
	Button,
	IconButton,
	Notice,
	showError,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Copy, Link as LinkIcon, X } from 'lucide-react';
import {
	createPreviewLink,
	listPreviewLinks,
	revokePreviewLink,
} from './article-actions';

export function PreviewLinks( { articleId }: { articleId: number } ) {
	const input = { article_id: articleId };
	const links = useAction( listPreviewLinks, input );
	const create = useChange( createPreviewLink );
	const revoke = useChange( revokePreviewLink, {
		onFinished: () => create.reset(),
	} );
	const url = create.data?.url;
	const copy = async () => {
		await navigator.clipboard.writeText( url! );
		showMessage( __( 'The link was copied.', 'pressylo' ) );
	};
	return (
		<>
			<p className="text-muted">
				{ __(
					'Everybody with the link can read this article, for three days. Nothing else.',
					'pressylo'
				) }
			</p>
			{ url && (
				<Notice tone="success">
					<TextField
						label={ __( 'Send this link', 'pressylo' ) }
						value={ url }
						onChange={ () => {} }
						help={ __( 'It is shown only once.', 'pressylo' ) }
					/>
					<Button
						icon={ Copy }
						className="mt-2"
						onPress={ () => void copy().catch( showError ) }
					>
						{ __( 'Copy', 'pressylo' ) }
					</Button>
				</Notice>
			) }
			{ links.data?.items.map( ( link ) => (
				<div
					key={ link.id }
					className="flex items-center justify-between gap-2"
				>
					<span className="min-w-0">
						{ sprintf(
							/* translators: 1: name of a person, 2: date and time. */
							__( 'From %1$s, until %2$s', 'pressylo' ),
							link.created_by_name,
							formatDateTime( link.expires_at )
						) }
					</span>
					<IconButton
						icon={ X }
						label={ __( 'End this link', 'pressylo' ) }
						onPress={ () =>
							revoke.mutate(
								{ ...input, preview_link_id: link.id },
								{ onError: showError }
							)
						}
					/>
				</div>
			) ) }
			<Button
				icon={ LinkIcon }
				isPending={ create.isPending }
				onPress={ () => create.mutate( input, { onError: showError } ) }
			>
				{ __( 'Make a link', 'pressylo' ) }
			</Button>
		</>
	);
}
