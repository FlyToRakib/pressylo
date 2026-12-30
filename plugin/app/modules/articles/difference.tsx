import { joinClasses } from '@pressylo/ui';
import { useMemo } from 'react';
import { compareTexts, readPlainText } from './compare-texts';

/** Deleted words are struck out, new ones underlined: not only a color. */
export function Difference( {
	before,
	after,
}: {
	before: string;
	after: string;
} ) {
	const pieces = useMemo(
		() => compareTexts( before, after ),
		[ before, after ]
	);
	return (
		<div className="leading-relaxed whitespace-pre-wrap">
			{ pieces.map( ( { text, kind }, place ) => {
				if ( kind === 'same' ) {
					return <span key={ place }>{ text }</span>;
				}
				const Tag = kind === 'gone' ? 'del' : 'ins';
				return (
					<Tag
						key={ place }
						className={ joinClasses(
							'rounded-sm px-0.5',
							kind === 'gone'
								? 'bg-danger-subtle text-danger line-through'
								: 'bg-success-subtle text-success underline'
						) }
					>
						{ text }
					</Tag>
				);
			} ) }
		</div>
	);
}

/** Everything that readers read, as plain text. */
export const writePlainly = ( {
	headline,
	standfirst,
	content,
}: {
	headline: string;
	standfirst: string;
	content: string;
} ) =>
	[ headline, standfirst, readPlainText( content ) ]
		.filter( Boolean )
		.join( '\n\n' );
