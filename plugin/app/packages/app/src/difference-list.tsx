/**
 * Shows what two people have written into the same fields. Hardly anybody
 * ever sees it, so it is loaded later.
 */
import { Button, Notice } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';

/** Both values of each field side by side. */
export const DifferenceList = ( {
	fields,
	onDecide,
}: {
	fields: { name: string; label: string; own: string; other: string }[];
	onDecide: ( name: string, isOwn: boolean ) => void;
} ) => (
	<Notice tone="warning">
		<p>
			{ __(
				'Somebody else has saved this in the meantime. Which one is right?',
				'pressylo'
			) }
		</p>
		{ fields.map( ( { name, label, own, other } ) => (
			<div key={ name } className="mt-3">
				<p className="font-semibold">{ label }</p>
				<div className="mt-1.5 grid gap-2 sm:grid-cols-2">
					<Button onPress={ () => onDecide( name, true ) }>
						{ sprintf(
							/* translators: %s: what somebody has written. */
							__( 'Mine: %s', 'pressylo' ),
							own || '–'
						) }
					</Button>
					<Button onPress={ () => onDecide( name, false ) }>
						{ sprintf(
							/* translators: %s: what somebody has written. */
							__( 'The other: %s', 'pressylo' ),
							other || '–'
						) }
					</Button>
				</div>
			</div>
		) ) }
	</Notice>
);
