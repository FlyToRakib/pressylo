import { getStart, saveFile } from '@pressylo/data';
import { ActionRow, Button, Dialog, Notice } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Download } from 'lucide-react';

/** Shown once. The server keeps only their hashes. */
export function RecoveryCodes( {
	codes,
	onClose,
}: {
	codes: string[];
	onClose: () => void;
} ) {
	const save = () =>
		saveFile(
			new Blob( [
				[ getStart().publication_name, '', ...codes, '' ].join(
					'\r\n'
				),
			] ),
			'recovery-codes.txt'
		);
	return (
		<Dialog
			title={ __( 'Your recovery codes', 'pressylo' ) }
			isOpen
			isDismissable={ false }
			onClose={ onClose }
		>
			<p>
				{ __(
					'With one of these codes you can sign in when your phone is lost. Each code works once.',
					'pressylo'
				) }
			</p>
			<ul
				dir="ltr"
				className="grid grid-cols-2 gap-2 rounded-md bg-sunken p-4 text-center font-mono select-all"
			>
				{ codes.map( ( code ) => (
					<li key={ code }>{ code }</li>
				) ) }
			</ul>
			<Notice tone="warning">
				{ __(
					'Save or print them now. They are not shown again.',
					'pressylo'
				) }
			</Notice>
			<ActionRow>
				<Button icon={ Download } onPress={ save }>
					{ __( 'Save as a file', 'pressylo' ) }
				</Button>
				<Button kind="main" onPress={ onClose }>
					{ __( 'I have saved them', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
