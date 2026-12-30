/**
 * Small parts of the photocard screens.
 */
import { Badge, Button, type Choice, getButtonClasses } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Copy, Download, ImageOff } from 'lucide-react';
import { showError, showMessage } from '@pressylo/ui';
import type { Photocard, Template } from './photocard-actions';
import { getStates } from './photocard-names';

export function CardBadge( { status }: { status: Photocard[ 'status' ] } ) {
	const state = getStates().find( ( { value } ) => value === status )!;
	return <Badge tone={ state.tone }>{ state.label }</Badge>;
}

export function CardPicture( {
	card,
	className = 'h-24 w-24',
}: {
	card: Photocard;
	className?: string;
} ) {
	return card.url ? (
		<img
			src={ card.url }
			alt=""
			loading="lazy"
			className={ `${ className } rounded-md border border-line bg-sunken object-contain` }
		/>
	) : (
		<span
			className={ `${ className } grid place-items-center rounded-md border border-line bg-sunken text-muted` }
		>
			<ImageOff size={ 20 } aria-hidden />
		</span>
	);
}

/** Saves the picture, and copies the text for the post. */
export function CardButtons( { card }: { card: Photocard } ) {
	if ( ! card.url ) {
		return null;
	}
	const text = `${ card.headline }\n\n${ card.article_url }`.trim();
	return (
		<>
			<a
				href={ card.url }
				download={ `photocard-${ card.id }-${ card.size }` }
				className={ getButtonClasses( 'normal' ) }
			>
				<Download size={ 16 } aria-hidden />
				{ __( 'Download', 'pressylo' ) }
			</a>
			<Button
				icon={ Copy }
				onPress={ () =>
					void navigator.clipboard
						.writeText( text )
						.then(
							() =>
								showMessage(
									__(
										'Headline and address were copied.',
										'pressylo'
									)
								),
							showError
						)
				}
			>
				{ __( 'Copy the text', 'pressylo' ) }
			</Button>
		</>
	);
}

export const getTemplateChoices = (
	templates: Template[],
	chosen = ''
): Choice[] =>
	templates
		.filter(
			( { is_active: isActive, template_key: key } ) =>
				isActive || key === chosen
		)
		.map( ( { template_key: value, name: label } ) => ( {
			value,
			label,
		} ) );
