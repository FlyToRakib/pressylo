/**
 * Files for the media library of WordPress.
 */
import { withRequestKey } from './client';
import { sendRequest } from './request';
import { getStart } from './start';

/** Slow lines need time for a large picture. */
const TIME_LIMIT = 5 * 60_000;

export interface UploadedFile {
	id: number;
	url: string;
}

/**
 * Puts a file into the library. WordPress makes the sizes of a picture.
 *
 * @param file What the person has chosen.
 */
export async function uploadFile( file: File ): Promise< UploadedFile > {
	const { id, source_url: url } = await withRequestKey( ( headers ) =>
		sendRequest< { id: number; source_url: string } >(
			getStart().media_url,
			{
				method: 'POST',
				body: file,
				signal: AbortSignal.timeout( TIME_LIMIT ),
				headers: {
					...headers,
					'Content-Type': file.type,
					'Content-Disposition': `attachment; filename*=UTF-8''${ encodeURIComponent( file.name ) }`,
				},
			}
		)
	);
	return { id, url };
}
