/**
 * How an app sends articles, and how a table is read.
 */
import { type CustomFieldProps, SearchChoice } from '@pressylo/app';
import {
	createAddress,
	defineAction,
	runAction,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Button,
	Card,
	FileButton,
	showError,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { useQueryClient } from '@tanstack/react-query';
import { __, sprintf } from '@wordpress/i18n';
import { Send } from 'lucide-react';
import { useState } from 'react';
import { type Source, submitItem } from './import-actions';
import { readArticles } from './table-file';

const LARGEST_FILE = 50_000_000;
// The server takes 60 in a minute.
const PAUSE = 1100;

const EXAMPLE = {
	external_id: 'a-1001',
	headline: 'The new bridge is open',
	body: '<p>First paragraph.</p><p>Second paragraph.</p>',
	standfirst: 'After three years, the first cars crossed the river.',
	section: 'National',
	topics: [ 'Traffic' ],
	source_urls: [ 'https://example.com/press' ],
	is_ai_written: false,
};

const listAuthors = defineAction( 'authors.list_author_profiles', 'GET' );

/** Who stands above the articles of a source. The value is an id, or "0". */
export function AuthorField( { value, onChange }: CustomFieldProps ) {
	const id = Number( value );
	const [ text, setText ] = useState( '' );
	const saved = useAction(
		listAuthors,
		{ filter: { ids: [ id ] } },
		{ isEnabled: id > 0, keepsOld: true }
	);
	const found = useAction(
		listAuthors,
		{ filter: { search: text } },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	const nameAuthors = ( list: typeof saved ) =>
		( list.data?.items ?? [] ).map(
			( { id: author, display_name: name, job_title: note } ) => ( {
				id: author,
				name,
				note,
			} )
		);
	return (
		<SearchChoice
			label={ __( 'Author', 'pressylo' ) }
			help={ __(
				'Stands above every article of this source, e.g. "News desk".',
				'pressylo'
			) }
			onSearch={ setText }
			found={ nameAuthors( found ) }
			isSearching={ found.isFetching }
			error={ found.error ?? saved.error }
			chosen={ [ ...nameAuthors( saved ), ...nameAuthors( found ) ]
				.filter( ( author ) => author.id === id )
				.slice( 0, 1 ) }
			onChange={ ( [ author ] ) => onChange( String( author?.id ?? 0 ) ) }
		/>
	);
}

export function AppExample( { source }: { source: Source } ) {
	const send = useChange( submitItem, {
		onFinished: () =>
			showMessage(
				__( 'A test article is on its way to your drafts.', 'pressylo' )
			),
	} );
	return (
		<Card
			title={ __( 'How the app sends an article', 'pressylo' ) }
			action={
				<Button
					icon={ Send }
					isPending={ send.isPending }
					onPress={ () =>
						send.mutate(
							{
								...EXAMPLE,
								source_id: source.id,
								external_id: `test-${ Date.now() }`,
							},
							{ onError: showError }
						)
					}
				>
					{ __( 'Send test', 'pressylo' ) }
				</Button>
			}
		>
			<div className="grid gap-4">
				<TextField
					label={ __( 'Address', 'pressylo' ) }
					help={ __( 'The app sends with POST.', 'pressylo' ) }
					value={
						createAddress( '/content-import/submit-item' ).href
					}
					onChange={ () => {} }
				/>
				<div className="grid min-w-0 gap-1">
					<strong>{ __( 'Example', 'pressylo' ) }</strong>
					<pre
						// The keyboard must be able to scroll it.

						tabIndex={ 0 }
						className="overflow-x-auto rounded-md bg-sunken p-3 text-[13px]"
						dir="ltr"
					>
						{ [
							'Authorization: Bearer …',
							'Content-Type: application/json',
							'',
							JSON.stringify( EXAMPLE, null, 2 ),
						].join( '\n' ) }
					</pre>
				</div>
				<p className="text-muted">
					{ __(
						'Needed are external_id, headline and body. The same external_id never makes a second article.',
						'pressylo'
					) }
				</p>
				<p className="text-muted">
					{ __(
						'Instead of headline and body, the app can send material and instruction. Then AI writes the article from these facts and source_urls.',
						'pressylo'
					) }
				</p>
			</div>
		</Card>
	);
}

export function TableImport( { source }: { source: Source } ) {
	const queries = useQueryClient();
	const [ progress, setProgress ] = useState( '' );
	const run = async ( file: File ) => {
		if ( file.size > LARGEST_FILE ) {
			showError(
				new Error( __( 'This file is too large.', 'pressylo' ) )
			);
			return;
		}
		const articles = readArticles( await file.text() );
		if ( articles.length === 0 ) {
			showError(
				new Error(
					__(
						'There are no articles in this file. The first line must name the fields.',
						'pressylo'
					)
				)
			);
			return;
		}
		try {
			for ( const [ at, article ] of articles.entries() ) {
				setProgress(
					sprintf(
						/* translators: 1: number of an article, 2: number of all articles. */
						__(
							'%1$d of %2$d. Please leave this page open.',
							'pressylo'
						),
						at + 1,
						articles.length
					)
				);
				await runAction( submitItem, {
					...article,
					source_id: source.id,
				} );
				if ( articles.length > 50 ) {
					await new Promise( ( resolve ) => {
						setTimeout( resolve, PAUSE );
					} );
				}
			}
			showMessage( __( 'All articles were read.', 'pressylo' ) );
		} catch ( error ) {
			showError( error );
		}
		setProgress( '' );
		void queries.invalidateQueries();
	};
	return (
		<Card title={ __( 'Read a table', 'pressylo' ) }>
			<div className="grid justify-items-start gap-3">
				<p>
					{ __(
						'Save the table as a CSV file. Its first line names the fields:',
						'pressylo'
					) }
				</p>
				<code className="wrap-anywhere" dir="ltr">
					external_id, headline, body, standfirst, section, topics,
					original_url, published_at, image_url, image_credit
				</code>
				<FileButton
					accept=".csv,.tsv,.txt,text/csv,text/plain"
					isPending={ progress !== '' }
					onChoose={ ( file ) => void run( file ) }
				>
					{ __( 'Choose a file', 'pressylo' ) }
				</FileButton>
				<span aria-live="polite">{ progress }</span>
			</div>
		</Card>
	);
}
