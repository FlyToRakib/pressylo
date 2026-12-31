/**
 * How the app answers: messages, warnings, and what is shown instead of
 * content.
 */
import { __ } from '@wordpress/i18n';
import {
	CircleAlert,
	CircleCheck,
	Info,
	type LucideIcon,
	TriangleAlert,
} from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { Button } from './button';
import { joinClasses } from './join-classes';

export type Tone = 'neutral' | 'info' | 'success' | 'warning' | 'danger';

export const TONES: Record< Tone, string > = {
	neutral: 'bg-sunken text-muted',
	info: 'bg-info-subtle text-info',
	success: 'bg-success-subtle text-success',
	warning: 'bg-warning-subtle text-warning',
	danger: 'bg-danger-subtle text-danger',
};
export const TONE_ICONS: Record< Tone, LucideIcon > = {
	neutral: Info,
	info: Info,
	success: CircleCheck,
	warning: TriangleAlert,
	danger: CircleAlert,
};

/** The part that shows messages is loaded with the first message. */
export const loadMessages = () =>
	import( /* webpackChunkName: "messages" */ './messages' );

const KEPT_MESSAGE = 'pressylo-kept-message';
let lastMessage = { text: '', tone: 'success' as Tone, shownAt: 0 };

/** Loads the page again. A message that was just shown stays. */
export const reloadPage = () => {
	if ( Date.now() - lastMessage.shownAt < 3_000 ) {
		try {
			sessionStorage.setItem(
				KEPT_MESSAGE,
				JSON.stringify( lastMessage )
			);
		} catch {
			// The browser keeps nothing. Then only the message is lost.
		}
	}
	window.location.reload();
};

/** Shows the message from before the page was loaded again. */
export const showKeptMessage = () => {
	try {
		const kept = sessionStorage.getItem( KEPT_MESSAGE );
		sessionStorage.removeItem( KEPT_MESSAGE );
		if ( kept ) {
			const { text, tone } = JSON.parse( kept );
			showMessage( text, { tone } );
		}
	} catch {
		// Nothing was kept.
	}
};

/**
 * A short message in the corner.
 *
 * @param text         What happened.
 * @param options      More.
 * @param options.tone Kind of message.
 * @param options.undo Takes it back.
 * @param options.open Opens what it is about.
 */
export const showMessage = (
	text: string,
	options: { tone?: Tone; undo?: () => void; open?: () => void } = {}
) => {
	lastMessage = {
		text,
		tone: options.tone ?? 'success',
		shownAt: Date.now(),
	};
	void loadMessages().then( ( { messages } ) =>
		messages.add(
			{ tone: 'success', ...options, text },
			{ timeout: options.undo || options.open ? 10_000 : 6_000 }
		)
	);
};

/** Tells what did not work. */
export const showError = ( error: unknown ) =>
	showMessage( error instanceof Error ? error.message : String( error ), {
		tone: 'danger',
	} );

/**
 * On a phone the answer to a button can appear outside of the visible part of
 * a dialog. Somebody who types is not disturbed.
 *
 * @param notice The answer.
 */
const bringIntoView = ( notice: HTMLElement | null ) => {
	if (
		notice?.closest( '[role="dialog"]' ) &&
		notice.ownerDocument.activeElement?.matches( 'button' )
	) {
		notice.scrollIntoView( { block: 'nearest' } );
	}
};

/** A sentence that stays on the page. */
export function Notice( {
	tone = 'info',
	children,
	action,
}: {
	tone?: Tone;
	children: ReactNode;
	action?: ReactNode;
} ) {
	const Icon = TONE_ICONS[ tone ];
	return (
		<div
			ref={ tone === 'danger' ? bringIntoView : undefined }
			role={ tone === 'danger' ? 'alert' : undefined }
			className={ joinClasses(
				'flex flex-wrap items-center gap-x-3 gap-y-2 rounded-md px-3.5 py-2.5',
				TONES[ tone ]
			) }
		>
			<Icon size={ 18 } aria-hidden className="shrink-0" />
			<div className="min-w-0 flex-[1_1_12rem]">{ children }</div>
			{ action }
		</div>
	);
}

/** Shown when there is nothing yet, with the next step. */
export function EmptyState( {
	icon: Icon,
	title,
	children,
	action,
	isPage,
}: {
	icon: LucideIcon;
	title: string;
	children?: ReactNode;
	action?: ReactNode;
	/** Nothing else is on the page, so this is its title. */
	isPage?: boolean;
} ) {
	const Title = isPage ? 'h1' : 'h2';
	return (
		<div className="grid justify-items-center gap-2 px-6 py-12 text-center">
			<span className="mb-1 grid size-11 place-items-center rounded-full bg-accent-subtle text-accent-text">
				<Icon size={ 22 } aria-hidden />
			</span>
			<Title className="text-base font-semibold">{ title }</Title>
			{ children && (
				<div className="max-w-[52ch] text-muted">{ children }</div>
			) }
			{ action && <div className="mt-2">{ action }</div> }
		</div>
	);
}

/** Shown when something could not be loaded. */
export function ErrorState( {
	error,
	onRetry,
}: {
	error: Error;
	onRetry?: () => void;
} ) {
	// A page that could not be shown at all needs a heading of its own.
	const [ isPage ] = useState( () => ! document.querySelector( 'h1' ) );
	return (
		<div role="alert">
			<EmptyState
				isPage={ isPage }
				icon={ CircleAlert }
				title={ __( 'This could not be shown', 'pressylo' ) }
				action={
					onRetry && (
						<Button onPress={ onRetry }>
							{ __( 'Try again', 'pressylo' ) }
						</Button>
					)
				}
			>
				{ error.message }
			</EmptyState>
		</div>
	);
}

/** Grey lines in the place of the content that is coming. */
export const Skeleton = ( { lines = 5 }: { lines?: number } ) => (
	<div role="status" className="grid gap-3 p-5">
		<span className="sr-only">{ __( 'Loading…', 'pressylo' ) }</span>
		{ Array.from( { length: lines }, ( _, line ) => (
			<span
				key={ line }
				className="h-4 animate-pulse rounded-sm bg-sunken"
				style={ { width: `${ 95 - ( ( line * 17 ) % 45 ) }%` } }
			/>
		) ) }
	</div>
);

/** The state and the buttons of a long list. They stay at the bottom. */
export const StickyFooter = ( {
	text,
	error,
	children,
}: {
	text: ReactNode;
	/** Why it did not work. Above the bar nobody would see it. */
	error?: string | undefined;
	children: ReactNode;
} ) => (
	<div
		data-bottom-bar
		className="sticky bottom-20 z-10 grid gap-3 rounded-lg border border-line bg-card px-4 py-3 shadow-lg md:bottom-4"
	>
		{ error && <Notice tone="danger">{ error }</Notice> }
		<div className="flex flex-wrap items-center justify-between gap-3">
			<span aria-live="polite" className="min-w-0 flex-[1_1_8rem]">
				{ text }
			</span>
			{ children }
		</div>
	</div>
);

/** Stays at the bottom while there are changes that are not saved. */
export function UnsavedChanges( {
	isVisible,
	isPending,
	onSave,
	onReset,
}: {
	isVisible: boolean;
	isPending: boolean;
	onSave: () => void;
	onReset: () => void;
} ) {
	return isVisible ? (
		<div
			data-bottom-bar
			role="region"
			aria-label={ __( 'Unsaved changes', 'pressylo' ) }
			className="sticky bottom-20 z-10 flex animate-appear flex-wrap items-center gap-2 rounded-lg border border-line bg-card px-4 py-3 shadow-lg md:bottom-4"
		>
			<span className="me-auto">
				{ __( 'You have changes that are not saved.', 'pressylo' ) }
			</span>
			<Button kind="quiet" onPress={ onReset } isDisabled={ isPending }>
				{ __( 'Discard', 'pressylo' ) }
			</Button>
			<Button kind="main" onPress={ onSave } isPending={ isPending }>
				{ __( 'Save', 'pressylo' ) }
			</Button>
		</div>
	) : null;
}
