/**
 * Tells readers that something was wrong, or takes a whole article back.
 */
import { useChange } from '@pressylo/data';
import {
	ActionRow,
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
	type Article,
	publishCorrection,
	retractArticle,
} from './article-actions';
import { nameArticle } from './article-names';
import { getCorrectionKinds } from './correction-names';

export function CorrectionDialog( {
	article,
	version,
	isRetraction,
	onRetracted,
	onClose,
}: {
	article: Article;
	version: number;
	isRetraction: boolean;
	onRetracted: ( article: Article ) => void;
	onClose: () => void;
} ) {
	const [ kind, setKind ] = useState( 'correction' );
	const [ body, setBody ] = useState( '' );
	const publish = useChange( publishCorrection, {
		onFinished: () => {
			showMessage( __( 'Readers see it now.', 'pressylo' ) );
			onClose();
		},
	} );
	const retract = useChange( retractArticle, {
		onFinished: ( saved ) => {
			showMessage( __( 'The article was retracted.', 'pressylo' ) );
			onRetracted( saved );
			onClose();
		},
	} );
	const error = publish.error ?? retract.error;
	return (
		<Dialog
			title={
				isRetraction
					? __( 'Retract the article', 'pressylo' )
					: __( 'Publish a correction', 'pressylo' )
			}
			isOpen
			onClose={ onClose }
		>
			<p className="font-semibold">{ nameArticle( article.headline ) }</p>
			{ error && <Notice tone="danger">{ error.message }</Notice> }
			{ isRetraction ? (
				<Notice tone="warning">
					{ __(
						'Readers see your explanation instead of the text. The article leaves all lists. This stays so.',
						'pressylo'
					) }
				</Notice>
			) : (
				<RadioField
					label={ __( 'What is it?', 'pressylo' ) }
					choices={ getCorrectionKinds().filter(
						( { value } ) => value !== 'retraction'
					) }
					value={ kind }
					onChange={ setKind }
				/>
			) }
			<TextField
				label={
					isRetraction
						? __( 'Why it is taken back', 'pressylo' )
						: __( 'What readers should know', 'pressylo' )
				}
				help={ __(
					'Say what was wrong and what is right. It cannot be deleted later.',
					'pressylo'
				) }
				value={ body }
				onChange={ setBody }
				isRequired
				rows={ 4 }
				maxLength={ 5000 }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind={ isRetraction ? 'danger' : 'main' }
					isPending={ publish.isPending || retract.isPending }
					isDisabled={ ! body.trim() }
					onPress={ () =>
						isRetraction
							? retract.mutate( {
									article_id: article.id,
									version,
									body,
								} )
							: publish.mutate( {
									article_id: article.id,
									correction_type: kind as 'correction',
									body,
								} )
					}
				>
					{ isRetraction
						? __( 'Retract', 'pressylo' )
						: __( 'Publish', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
