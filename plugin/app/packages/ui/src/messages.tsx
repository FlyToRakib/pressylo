/**
 * Short messages in the corner.
 */
import { __ } from '@wordpress/i18n';
import { X } from 'lucide-react';
import {
	Button as AriaButton,
	UNSTABLE_Toast as AriaToast,
	UNSTABLE_ToastContent as ToastContent,
	UNSTABLE_ToastQueue as ToastQueue,
	UNSTABLE_ToastRegion as ToastRegion,
	Text,
} from 'react-aria-components';
import { type Tone, TONE_ICONS, TONES } from './feedback';
import { joinClasses } from './join-classes';

interface Message {
	text: string;
	tone: Tone;
	undo?: () => void;
	open?: () => void;
}
export const messages = new ToastQueue< Message >( { maxVisibleToasts: 3 } );

export function MessageRegion() {
	return (
		<ToastRegion
			queue={ messages }
			aria-label={ __( 'Messages', 'pressylo' ) }
			// The buttons of a dialog are at the bottom of a phone.
			className="fixed inset-x-4 bottom-20 z-50 grid gap-2 outline-none sm:inset-x-auto sm:end-6 sm:w-96 md:bottom-6 [body:has([data-bottom-bar])_&]:bottom-52 md:[body:has([data-bottom-bar])_&]:bottom-28 max-md:[body:has([data-dialog])_&]:top-4 max-md:[body:has([data-dialog])_&]:bottom-auto"
		>
			{ ( { toast } ) => {
				const { text, tone, undo, open } = toast.content;
				const act = undo ?? open;
				const Icon = TONE_ICONS[ tone ];
				return (
					<AriaToast
						toast={ toast }
						className="flex animate-appear items-start gap-2.5 rounded-md border border-line bg-card p-3 shadow-lg"
					>
						<Icon
							size={ 18 }
							aria-hidden
							className={ joinClasses(
								'mt-px shrink-0',
								TONES[ tone ],
								'bg-transparent!'
							) }
						/>
						<ToastContent className="min-w-0 flex-1">
							<Text slot="title">{ text }</Text>
						</ToastContent>
						{ act && (
							<AriaButton
								onPress={ () => {
									act();
									messages.close( toast.key );
								} }
								className="font-semibold text-accent-text"
							>
								{ undo
									? __( 'Undo', 'pressylo' )
									: __( 'Open', 'pressylo' ) }
							</AriaButton>
						) }
						<AriaButton
							slot="close"
							aria-label={ __( 'Close', 'pressylo' ) }
							className="-m-1 grid size-7 shrink-0 place-items-center rounded-sm text-muted hover:bg-sunken"
						>
							<X size={ 16 } aria-hidden />
						</AriaButton>
					</AriaToast>
				);
			} }
		</ToastRegion>
	);
}
