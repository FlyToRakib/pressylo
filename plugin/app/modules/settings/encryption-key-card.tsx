import { Question } from '@pressylo/app';
import { defineAction, useAction, useChange } from '@pressylo/data';
import { ActionRow, Button, Card, showMessage } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';

const getKey = defineAction( 'platform.get_encryption_key', 'GET' );
const replaceKey = defineAction( 'platform.replace_encryption_key', 'POST' );

/** The key that protects secrets and news tips. */
export function EncryptionKeyCard() {
	const [ isAsking, setAsking ] = useState( false );
	const key = useAction( getKey, {} );
	const replace = useChange( replaceKey, {
		onFinished: () => {
			showMessage( __( 'The new key is in use.', 'pressylo' ) );
			setAsking( false );
		},
	} );
	if ( ! key.data ) {
		return null;
	}
	return (
		<Card
			title={ __( 'Encryption key', 'pressylo' ) }
			className="mt-4"
		>
			<p>
				{ __(
					'It protects keys of other services, the second step and news tips.',
					'pressylo'
				) }
			</p>
			<p>
				{ key.data.is_in_config_file
					? __(
							'To replace it, rename its line in wp-config.php to PRESSYLO_ENCRYPTION_KEY_OLD and write a new line PRESSYLO_ENCRYPTION_KEY. Everything is encrypted again by itself.',
							'pressylo'
						)
					: __(
							'When it is replaced, everything is encrypted again in the background. Nothing is lost.',
							'pressylo'
						) }
			</p>
			{ key.data.is_being_replaced && (
				<p role="status">
					{ __(
						'Everything is being encrypted with the new key.',
						'pressylo'
					) }
				</p>
			) }
			<details>
				<summary className="cursor-pointer">
					{ __( 'If somebody has stolen the key', 'pressylo' ) }
				</summary>
				<ol className="mt-2 list-decimal ps-5">
					<li>{ __( 'Replace the key.', 'pressylo' ) }</li>
					<li>
						{ __(
							'Make new keys at your AI, email and social media services and at Cloudflare, and enter them here.',
							'pressylo'
						) }
					</li>
					<li>
						{ __(
							'Make new secrets for webhooks and sources of articles.',
							'pressylo'
						) }
					</li>
					<li>
						{ __(
							'Everybody sets up the second step again.',
							'pressylo'
						) }
					</li>
					<li>
						{ __(
							'Think about who is named in the news tips, and warn them.',
							'pressylo'
						) }
					</li>
				</ol>
				<p className="mt-2">
					{ __(
						'Passwords and API keys of Pressylo are safe: they are never stored in a readable form.',
						'pressylo'
					) }
				</p>
			</details>
			{ ! key.data.is_in_config_file && (
				<ActionRow>
					<Button
						isDisabled={ key.data.is_being_replaced }
						onPress={ () => setAsking( true ) }
					>
						{ __( 'Replace the key…', 'pressylo' ) }
					</Button>
				</ActionRow>
			) }
			{ isAsking && (
				<Question
					title={ __( 'Replace the encryption key?', 'pressylo' ) }
					confirmLabel={ __( 'Replace', 'pressylo' ) }
					isPending={ replace.isPending }
					error={ replace.error }
					onConfirm={ () => replace.mutate( {} ) }
					onClose={ () => setAsking( false ) }
				>
					{ __(
						'Pressylo makes a new key. Nobody notices it, and no work stops.',
						'pressylo'
					) }
				</Question>
			) }
		</Card>
	);
}
