/**
 * Words for pictures and sound.
 */
import { useChange } from '@pressylo/data';
import { ActionRow, Button, Dialog, showError, TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Captions, WandSparkles } from 'lucide-react';
import { useState } from 'react';
import { describeImage, transcribeMedia } from './ai-actions';
import { Answer, CopyButton } from './answer';
import { useAi, useAnswer } from './use-ai';

export function DescribeImage( {
	attachmentId,
	onText,
}: {
	attachmentId: number;
	onText: ( text: string ) => void;
} ) {
	const ai = useAi();
	const describe = useChange( describeImage, {
		onFinished: ( { alt_text: text } ) => onText( text ),
	} );
	if ( ! ai.canDo( 'media' ) ) {
		return null;
	}
	return (
		<Button
			icon={ WandSparkles }
			className="justify-self-start"
			isPending={ describe.isPending }
			onPress={ () =>
				describe.mutate(
					{ attachment_id: attachmentId },
					{ onError: showError }
				)
			}
		>
			{ __( 'Let AI describe it', 'pressylo' ) }
		</Button>
	);
}

function TranscriptDialog( {
	attachmentId,
	onClose,
}: {
	attachmentId: number;
	onClose: () => void;
} ) {
	const question = useAnswer( transcribeMedia, {
		attachment_id: attachmentId,
	} );
	return (
		<Dialog
			title={ __( 'What is said', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			<Answer question={ question }>
				{ question.data && (
					<>
						<TextField
							label={ __( 'Text', 'pressylo' ) }
							rows={ 12 }
							value={ question.data.text }
							onChange={ () => {} }
						/>
						<ActionRow>
							<CopyButton
								text={ question.data.text }
								name={ __( 'Text', 'pressylo' ) }
							/>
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

export function Transcribe( { attachmentId }: { attachmentId: number } ) {
	const ai = useAi();
	const [ isOpen, setOpen ] = useState( false );
	if ( ! ai.canTranscribe || ! ai.canDo( 'media' ) ) {
		return null;
	}
	return (
		<>
			<Button icon={ Captions } onPress={ () => setOpen( true ) }>
				{ __( 'Write down what is said', 'pressylo' ) }
			</Button>
			{ isOpen && (
				<TranscriptDialog
					attachmentId={ attachmentId }
					onClose={ () => setOpen( false ) }
				/>
			) }
		</>
	);
}
