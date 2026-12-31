import { useChange } from '@pressylo/data';
import { ActionRow, Button, Dialog, Notice, SelectField } from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { getLanguages } from '../articles/article-names';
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
				<SelectField
					label={ __( 'Into which language', 'pressylo' ) }
					choices={ getLanguages() }
					value={ language }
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
						isDisabled={ ! language }
						isPending={ translate.isPending }
					>
						{ __( 'Translate', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Dialog>
	);
}
