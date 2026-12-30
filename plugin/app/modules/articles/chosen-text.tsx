import type { ReactNode } from 'react';
import { getWordPress } from './block-editor';
import { readPlainText } from './compare-texts';

/** Knows the words of the paragraph in which somebody is. */
export function ChosenText( {
	children,
}: {
	children: ( text: string ) => ReactNode;
} ) {
	const { blocks, data } = getWordPress();
	const code = data.useSelect( ( select ) => {
		const block = select( 'core/block-editor' ).getSelectedBlock();
		return block ? blocks.serialize( [ block ] ) : '';
	}, [] );
	return <>{ children( readPlainText( code ) ) }</>;
}
