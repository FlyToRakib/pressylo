/**
 * Files of the library that AI may read.
 */
import { MediaDialog } from '@pressylo/app';
import { Button, FieldLabel, IconButton } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { FileText, X } from 'lucide-react';
import { useState } from 'react';

const MOST = 5;

interface SourceFile {
	id: number;
	title: string;
}

const readFiles = ( value: string ): SourceFile[] =>
	JSON.parse( value || '[]' );

/** Ids for the server. */
export const getFileIds = ( value: unknown ) =>
	readFiles( String( value ) ).map( ( { id } ) => id );

export function SourceFiles( {
	value,
	onChange,
}: {
	/** The files as JSON, because a form keeps texts. */
	value: string;
	onChange: ( value: string ) => void;
} ) {
	const [ isOpen, setOpen ] = useState( false );
	const files = readFiles( value );
	const save = ( chosen: SourceFile[] ) =>
		onChange( JSON.stringify( chosen.slice( 0, MOST ) ) );
	const label = __( 'Files with facts', 'pressylo' );
	return (
		<div role="group" aria-label={ label } className="grid gap-1.5">
			<FieldLabel>{ label }</FieldLabel>
			<ul className="grid gap-1">
				{ files.map( ( { id, title } ) => (
					<li key={ id } className="flex items-center gap-2">
						<span className="min-w-0 grow wrap-anywhere">
							{ title }
						</span>
						<IconButton
							icon={ X }
							label={ sprintf(
								/* translators: %s: name of a file. */
								__( 'Remove %s', 'pressylo' ),
								title
							) }
							onPress={ () =>
								save( files.filter( ( one ) => one.id !== id ) )
							}
						/>
					</li>
				) ) }
			</ul>
			{ files.length < MOST && (
				<Button
					icon={ FileText }
					className="justify-self-start"
					onPress={ () => setOpen( true ) }
				>
					{ __( 'Choose files', 'pressylo' ) }
				</Button>
			) }
			<p className="text-muted">
				{ __( 'PDF, Word (.docx) or text, up to 8 MB.', 'pressylo' ) }
			</p>
			{ isOpen && (
				<MediaDialog
					title={ label }
					type="document"
					isMultiple
					onClose={ () => setOpen( false ) }
					onChoose={ ( items ) => {
						setOpen( false );
						save( [
							...files,
							...items
								.filter(
									( { id } ) =>
										! files.some( ( one ) => one.id === id )
								)
								.map( ( { id, title } ) => ( { id, title } ) ),
						] );
					} }
				/>
			) }
		</div>
	);
}
