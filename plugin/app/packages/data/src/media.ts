/**
 * Files for the media library of WordPress.
 */
import { withRequestKey } from './client';
import { sendRequest } from './request';
import { shrinkPhoto } from './shrink-photo';
import { getStart } from './start';

/** Slow lines need time for a large picture. */
const TIME_LIMIT = 5 * 60_000;

export interface UploadedFile {
	id: number;
	url: string;
}

/**
 * Puts a file into the library. A large photo is made smaller before, and
 * WordPress makes the sizes of a picture.
 *
 * @param file What the person has chosen.
 */
export async function uploadFile( file: File ): Promise< UploadedFile > {
	// WordPress reads the name only from a form or from plain letters in a header.
	const body = new FormData();
	body.append( 'file', await shrinkPhoto( file ) );
	const { id, source_url: url } = await withRequestKey( ( headers ) =>
		sendRequest< { id: number; source_url: string } >(
			getStart().media_url,
			{
				method: 'POST',
				body,
				signal: AbortSignal.timeout( TIME_LIMIT ),
				headers,
			}
		)
	);
	return { id, url };
}
