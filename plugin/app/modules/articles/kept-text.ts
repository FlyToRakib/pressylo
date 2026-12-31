/**
 * Text that could not be sent stays on this device, for the same person and
 * the same article, until it is saved or thrown away. Signing out removes it.
 */
import { getStart, keepOnDevice } from '@pressylo/data';

export interface KeptText {
	saved_at: string;
	headline?: string;
	standfirst?: string;
	content?: string;
}

const getName = ( articleId: number ) =>
	`text-${ getStart().account.id }-${ articleId }`;

export const keepText = (
	articleId: number,
	text: Omit< KeptText, 'saved_at' >
) =>
	keepOnDevice.write( getName( articleId ), {
		...text,
		saved_at: new Date().toISOString(),
	} );

export const readKeptText = ( articleId: number ) =>
	keepOnDevice.read< KeptText >( getName( articleId ) );

export const forgetKeptText = ( articleId: number ) =>
	keepOnDevice.remove( getName( articleId ) );
