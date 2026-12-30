/**
 * A short walk through the Newsroom at the first visit.
 */
import { getStart } from '@pressylo/data';
import { ActionRow, Button, Dialog } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Home, type LucideIcon, Plus, Search, UserRound } from 'lucide-react';
import { useState } from 'react';

interface Stop {
	icon: LucideIcon;
	title: string;
	text: string;
}

const getStops = (): Stop[] => [
	{
		icon: Home,
		title: sprintf(
			/* translators: %s: name of the publication. */
			__( 'Welcome to %s', 'pressylo' ),
			getStart().publication_name
		),
		text: __(
			'Home shows what waits for you today. You only see what belongs to your role.',
			'pressylo'
		),
	},
	{
		icon: Search,
		title: __( 'Find everything', 'pressylo' ),
		text: __(
			'The field at the top finds people, pages and settings. On a computer, press Ctrl and K.',
			'pressylo'
		),
	},
	{
		icon: Plus,
		title: __( 'Add something new', 'pressylo' ),
		text: __(
			'Everything that you may add is behind the button "New", on every page.',
			'pressylo'
		),
	},
	{
		icon: UserRound,
		title: __( 'Your menu', 'pressylo' ),
		text: __(
			'Behind your initials at the top you find your account, help and "Sign out". Beside it you choose light or dark.',
			'pressylo'
		),
	},
];

export default function Tour( { onClose }: { onClose: () => void } ) {
	const [ stops ] = useState( getStops );
	const [ place, setPlace ] = useState( 0 );
	const { icon: Icon, title, text } = stops[ place ]!;
	const isLast = place === stops.length - 1;
	return (
		<Dialog title={ title } isOpen onClose={ onClose }>
			<div className="grid justify-items-center gap-3 py-2 text-center">
				<span className="grid size-14 place-items-center rounded-full bg-accent-subtle text-accent-text">
					<Icon size={ 26 } aria-hidden />
				</span>
				<p aria-live="polite">{ text }</p>
				<p className="text-[13px] text-muted">
					{ sprintf(
						/* translators: 1: number of this step, 2: number of steps. */
						__( '%1$d of %2$d', 'pressylo' ),
						place + 1,
						stops.length
					) }
				</p>
			</div>
			<ActionRow>
				{ ! isLast && (
					<Button kind="quiet" onPress={ onClose }>
						{ __( 'Skip', 'pressylo' ) }
					</Button>
				) }
				<Button
					kind="main"
					onPress={ () =>
						isLast ? onClose() : setPlace( place + 1 )
					}
				>
					{ isLast
						? __( 'Start', 'pressylo' )
						: __( 'Next', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
