/**
 * Marks a link that somebody pays for. Readers get a notice above the
 * article, search engines the word "sponsored" at the link.
 */
import { __ } from '@wordpress/i18n';
import type { ComponentType, ReactNode } from 'react';

/** The website looks for the same class. */
const CLASS = 'pressylo-paid-link';

interface Format {
	type: string;
	attributes?: Record< string, string >;
}

interface RichText {
	formats: Array< Format[] | undefined >;
	activeFormats?: Format[];
}

/** Only what is used here. */
interface WordPress {
	richText: {
		registerFormatType: (
			name: string,
			settings: Record< string, unknown >
		) => void;
	};
	blockEditor: {
		RichTextToolbarButton: ComponentType< {
			icon: ReactNode;
			title: string;
			isActive: boolean;
			onClick: () => void;
		} >;
	};
}

interface EditProps {
	value: RichText;
	onChange: ( value: RichText ) => void;
}

const readClasses = ( format: Format ) =>
	( format.attributes?.class ?? '' ).split( /\s+/ ).filter( Boolean );

/**
 * The text with the other state of one link.
 *
 * @param value The text.
 * @param link  The link the cursor is in.
 */
export function togglePaidLink( value: RichText, link: Format ): RichText {
	const classes = readClasses( link );
	const wanted = classes.includes( CLASS )
		? classes.filter( ( name ) => name !== CLASS )
		: [ ...classes, CLASS ];
	const changed = {
		...link,
		// WordPress leaves an empty class away.
		attributes: { ...link.attributes, class: wanted.join( ' ' ) },
	};
	// All letters of a link share one object. That is how WordPress knows where it ends.
	const change = ( formats?: Format[] ) =>
		formats?.map( ( format ) => ( format === link ? changed : format ) );
	return {
		...value,
		formats: Array.from( value.formats, change ),
		activeFormats: change( value.activeFormats ),
	};
}

/** The link at the cursor, or at the beginning of what is chosen. */
const findLink = ( value: RichText & { start?: number; end?: number } ) => {
	const isLink = ( { type }: Format ) => type === 'core/link';
	return (
		value.activeFormats?.find( isLink ) ??
		( value.start === undefined || value.start === value.end
			? undefined
			: value.formats[ value.start ]?.find( isLink ) )
	);
};

/** Adds the button to the tools of a text. */
export function registerPaidLink() {
	const { richText, blockEditor } = ( window as unknown as { wp: WordPress } )
		.wp;
	const { RichTextToolbarButton } = blockEditor;
	richText.registerFormatType( 'pressylo/paid-link', {
		title: __( 'Paid link', 'pressylo' ),
		// A format needs a tag of its own. This one is never written.
		tagName: 'span',
		className: `${ CLASS }-tool`,
		edit: function PaidLink( { value, onChange }: EditProps ) {
			const link = findLink( value );
			return link ? (
				<RichTextToolbarButton
					icon={
						<svg viewBox="0 0 24 24" width="24" height="24">
							<path
								d="M12 4v16M16 8c0-2-8-2.5-8 .7 0 3.3 8 2.4 8 5.8 0 3.2-8 3-8 .6"
								fill="none"
								stroke="currentColor"
								strokeWidth="1.5"
							/>
						</svg>
					}
					title={ __( 'Paid link', 'pressylo' ) }
					isActive={ readClasses( link ).includes( CLASS ) }
					onClick={ () => onChange( togglePaidLink( value, link ) ) }
				/>
			) : null;
		},
	} );
}
