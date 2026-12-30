/**
 * Pictures of the media library of WordPress.
 */
import { withRequestKey } from './client';
import { sendRequest } from './request';
import { getStart } from './start';

/** Slow lines need time for a large picture. */
const TIME_LIMIT = 5 * 60_000;

export interface Picture {
	id: number;
	url: string;
}

/**
 * Puts a picture into the library. WordPress makes its sizes.
 *
 * @param file What the person has chosen.
 */
export async function uploadPicture( file: File ): Promise< Picture > {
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
