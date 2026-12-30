import { useChange } from '@pressylo/data';
import { ActionRow, Button, Dialog, Notice, TextField } from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { translateArticle } from './ai-actions';
import type { TextDialogProps } from './text-dialogs';

/** The translation is a draft of its own. */
export function TranslateDialog( { articleId, onClose }: TextDialogProps ) {
	const navigate = useNavigate();
	const [ language, setLanguage ] = useState( '' );
	const translate = useChange( translateArticle, {
		refreshes: [ 'articles' ],
		onFinished: ( { article_id: id } ) =>
			void navigate( { to: `/articles/${ id }` } ),
	} );
	return (
		<Dialog
			title={ __( 'Translate', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					translate.mutate( { article_id: articleId, language } );
				} }
			>
				{ translate.error && (
					<Notice tone="danger">{ translate.error.message }</Notice>
				) }
				<TextField
					label={ __( 'Into which language', 'pressylo' ) }
					help={ __(
						'For example: Bangla, English, Spanish.',
						'pressylo'
					) }
					value={ language }
					maxLength={ 60 }
					isRequired
					onChange={ setLanguage }
				/>
				<p className="text-muted">
					{ __(
						'You get a new draft. This article stays as it is.',
						'pressylo'
					) }
				</p>
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						type="submit"
						kind="main"
						isDisabled={ language.trim().length < 2 }
						isPending={ translate.isPending }
					>
						{ __( 'Translate', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Dialog>
	);
}
