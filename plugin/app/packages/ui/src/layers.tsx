/**
 * What opens above the page: dialogs, drawers and menus.
 */
import { __ } from '@wordpress/i18n';
import { X } from 'lucide-react';
import type { ReactNode } from 'react';
import {
	Button as AriaButton,
	Dialog as AriaDialog,
	Heading,
	Modal,
	ModalOverlay,
} from 'react-aria-components';
import { joinClasses } from './join-classes';
import { loadLater } from './load-later';
import type { MenuProps } from './menu';

interface DialogProps {
	title: string;
	children: ReactNode;
	isOpen: boolean;
	onClose: () => void;
	/** "drawer" comes from the side and leaves the page visible. */
	kind?: 'dialog' | 'drawer' | 'menu-drawer';
	isWide?: boolean;
	/** False when the question must be answered. */
	isDismissable?: boolean;
	/** For questions that need attention at once. */
	isAlert?: boolean;
	/** Stays in sight while the rest is scrolled. */
	footer?: ReactNode;
}

const DIALOG_PLACES = {
	dialog: 'items-end justify-center md:items-center md:p-6',
	drawer: 'items-stretch justify-end',
	'menu-drawer': 'items-stretch justify-start',
};
const DIALOG_SHAPES = {
	dialog: 'max-h-[92dvh] w-full rounded-t-lg md:max-h-[85dvh] md:rounded-lg',
	drawer: 'h-dvh w-full md:max-w-120 md:border-s md:border-line',
	'menu-drawer': 'h-dvh w-[min(20rem,88vw)] border-e border-line',
};

/** On phones a dialog is a sheet that comes from below. */
export function Dialog( {
	title,
	children,
	isOpen,
	onClose,
	kind = 'dialog',
	isWide = false,
	isDismissable = true,
	isAlert = false,
	footer,
}: DialogProps ) {
	return (
		<ModalOverlay
			isOpen={ isOpen }
			onOpenChange={ ( isNowOpen ) => ! isNowOpen && onClose() }
			isDismissable={ isDismissable && ! isAlert }
			isKeyboardDismissDisabled={ ! isDismissable }
			className={ joinClasses(
				'fixed inset-0 z-40 flex bg-black/45',
				DIALOG_PLACES[ kind ]
			) }
		>
			<Modal
				data-dialog
				className={ joinClasses(
					'animate-appear overflow-hidden bg-card shadow-xl',
					DIALOG_SHAPES[ kind ],
					kind === 'dialog' &&
						( isWide ? 'md:max-w-180' : 'md:max-w-110' )
				) }
			>
				<AriaDialog
					role={ isAlert ? 'alertdialog' : 'dialog' }
					className="flex max-h-[inherit] h-full flex-col outline-none"
				>
					<header className="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
						<Heading
							slot="title"
							className="text-base font-semibold"
						>
							{ title }
						</Heading>
						{ isDismissable && (
							<AriaButton
								aria-label={ __( 'Close', 'pressylo' ) }
								onPress={ onClose }
								className="-me-2 grid size-11 shrink-0 place-items-center rounded-md text-muted hover:bg-sunken md:size-9"
							>
								<X size={ 18 } aria-hidden />
							</AriaButton>
						) }
					</header>
					<div className="relative grid auto-rows-max min-h-0 flex-1 content-start gap-4 overflow-y-auto px-5 py-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
						{ children }
					</div>
					{ footer && (
						<div className="border-t border-line px-5 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
							{ footer }
						</div>
					) }
				</AriaDialog>
			</Modal>
		</ModalOverlay>
	);
}

/** The buttons at the end of a dialog or form. */
export const ActionRow = ( { children }: { children: ReactNode } ) => (
	<div className="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
		{ children }
	</div>
);

const LoadedMenu = loadLater(
	async () =>
		( await import( /* webpackChunkName: "menu" */ './menu' ) ).LoadedMenu,
	( { trigger }: MenuProps ) => trigger
);

/** Until it is loaded, its button stands there already. */
export const Menu = ( props: MenuProps ) => <LoadedMenu { ...props } />;
