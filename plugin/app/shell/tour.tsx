/**
 * A short walk through the Newsroom at the first visit.
 */
import { can, getStart } from '@pressylo/data';
import { ActionRow, Button, Dialog } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import {
	CheckCheck,
	Home,
	Images,
	LayoutTemplate,
	ListChecks,
	type LucideIcon,
	Megaphone,
	MessagesSquare,
	PenLine,
	Plus,
	Search,
	UserRound,
} from 'lucide-react';
import { useState } from 'react';

interface Stop {
	icon: LucideIcon;
	title: string;
	text: string;
}

/** What somebody does most, by what the role allows. Two are enough. */
const getRoleStops = (): Stop[] => {
	const all: Array< Stop & { permissions: string[] } > = [
		{
			permissions: [ 'manage_settings' ],
			icon: ListChecks,
			title: __( 'Get ready to publish', 'pressylo' ),
			text: __(
				'"Your next steps" on Home leads you through everything that a new newspaper needs. Invite your colleagues under "People".',
				'pressylo'
			),
		},
		{
			permissions: [ 'manage_front_page' ],
			icon: LayoutTemplate,
			title: __( 'Arrange the front page', 'pressylo' ),
			text: __(
				'Under "Front page" you see the real page and move articles by dragging. Readers see it after you publish it.',
				'pressylo'
			),
		},
		{
			permissions: [
				'publish_articles',
				'approve_section_edit',
				'approve_copy_edit',
				'approve_fact_check',
				'approve_legal_review',
			],
			icon: CheckCheck,
			title: __( 'Check what others have written', 'pressylo' ),
			text: __(
				'"Waits for you" on Home lists every article that needs you. Open it, change it and send it on.',
				'pressylo'
			),
		},
		{
			permissions: [ 'create_articles', 'edit_own_articles' ],
			icon: PenLine,
			title: __( 'Write', 'pressylo' ),
			text: __(
				'Your text is saved while you write. When it is ready, one button sends it on.',
				'pressylo'
			),
		},
		{
			permissions: [ 'manage_campaigns', 'manage_own_orders' ],
			icon: Megaphone,
			title: __( 'Sell ads', 'pressylo' ),
			text: __(
				'Under "Ads" an order becomes a campaign, and later an invoice.',
				'pressylo'
			),
		},
		{
			permissions: [ 'moderate_comments' ],
			icon: MessagesSquare,
			title: __( 'Talk with readers', 'pressylo' ),
			text: __(
				'Under "Comments" you decide what appears, one by one or several at once.',
				'pressylo'
			),
		},
		{
			permissions: [ 'manage_media' ],
			icon: Images,
			title: __( 'Look after the pictures', 'pressylo' ),
			text: __(
				'Under "Media" you add credits and licences, and find pictures without them.',
				'pressylo'
			),
		},
	];
	return all
		.filter( ( { permissions } ) => permissions.some( can ) )
		.slice( 0, 2 );
};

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
	...getRoleStops(),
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
			'Behind your initials at the top you find your account and "Sign out". The "?" beside it explains the page that is open.',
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
