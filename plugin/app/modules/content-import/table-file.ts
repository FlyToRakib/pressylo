/**
 * Reads articles from a table. The first line names the fields.
 */

const FIELDS = [
	'external_id',
	'headline',
	'body',
	'standfirst',
	'section',
	'topics',
	'original_url',
	'published_at',
	'image_url',
	'image_credit',
] as const;

export type TableArticle = {
	external_id: string;
	headline: string;
	body: string;
	topics?: string[];
} & Partial<
	Record< Exclude< ( typeof FIELDS )[ number ], 'topics' >, string >
>;

/**
 * Lines and cells. A cell in quotation marks can have commas and new lines.
 *
 * @param text What stands in the file.
 */
function readRows( text: string ): string[][] {
	const firstLine = text.slice( 0, text.search( /[\r\n]|$/ ) );
	const separator =
		[ '\t', ';', ',' ].find( ( sign ) => firstLine.includes( sign ) ) ??
		',';
	const rows: string[][] = [ [] ];
	let cell = '';
	let isQuoted = false;
	for ( let at = 0; at < text.length; at++ ) {
		const sign = text[ at ]!;
		if ( isQuoted ) {
			if ( sign !== '"' ) {
				cell += sign;
			} else if ( text[ at + 1 ] === '"' ) {
				cell += '"';
				at++;
			} else {
				isQuoted = false;
			}
		} else if ( sign === '"' && cell === '' ) {
			isQuoted = true;
		} else if ( sign === separator ) {
			rows.at( -1 )!.push( cell );
			cell = '';
		} else if ( sign === '\n' ) {
			rows.at( -1 )!.push( cell );
			rows.push( [] );
			cell = '';
		} else if ( sign !== '\r' ) {
			cell += sign;
		}
	}
	rows.at( -1 )!.push( cell );
	return rows.filter( ( cells ) => cells.some( ( one ) => one.trim() ) );
}

/**
 * Articles of a table. Lines without a headline or text are left out.
 *
 * @param text What stands in the file.
 */
export function readArticles( text: string ): TableArticle[] {
	const [ headings = [], ...rows ] = readRows(
		text.replace( /^\uFEFF/, '' )
	);
	const names = headings.map( ( heading ) => heading.trim().toLowerCase() );
	return rows.flatMap( ( cells ) => {
		const { topics, ...values }: Record< string, string > =
			Object.fromEntries(
				FIELDS.map( ( name ): [ string, string ] => [
					name,
					( cells[ names.indexOf( name ) ] ?? '' ).trim(),
				] ).filter( ( [ , value ] ) => value )
			);
		const { headline, body } = values;
		if ( ! headline || ! body ) {
			return [];
		}
		const time = Date.parse( values.published_at ?? '' );
		delete values.published_at;
		return [
			{
				...values,
				headline,
				body,
				external_id:
					values.external_id ?? values.original_url ?? headline,
				...( topics
					? {
							topics: topics
								.split( /[,;|]/ )
								.map( ( topic ) => topic.trim() )
								.filter( Boolean )
								.slice( 0, 20 ),
						}
					: {} ),
				...( Number.isNaN( time )
					? {}
					: { published_at: new Date( time ).toISOString() } ),
			},
		];
	} );
}
