import { LoaderCircle, type LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import {
	Button as AriaButton,
	type ButtonProps as AriaButtonProps,
	Tooltip,
	TooltipTrigger,
} from 'react-aria-components';
import { joinClasses } from './join-classes';

export type ButtonKind = 'main' | 'normal' | 'quiet' | 'danger';

const KINDS: Record< ButtonKind, string > = {
	main: 'border-accent bg-accent text-white hover:border-accent-hover hover:bg-accent-hover',
	normal: 'border-line bg-card text-ink hover:bg-sunken',
	quiet: 'border-transparent text-muted hover:bg-sunken',
	danger: 'border-danger bg-card text-danger hover:bg-danger-subtle',
};

/** Links that look like buttons use the same classes. */
export const getButtonClasses = ( kind: ButtonKind = 'normal' ) =>
	joinClasses(
		'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-md border px-3.5 py-1.5 text-center font-semibold transition-colors md:min-h-9',
		'disabled:cursor-not-allowed disabled:opacity-50',
		KINDS[ kind ]
	);

export interface ButtonProps extends Omit< AriaButtonProps, 'children' > {
	children: ReactNode;
	kind?: ButtonKind;
	icon?: LucideIcon;
	className?: string;
}

/** A button. While it works it shows that, and cannot be pressed twice. */
export function Button( {
	children,
	kind = 'normal',
	icon: Icon,
	className,
	isPending,
	...props
}: ButtonProps ) {
	return (
		<AriaButton
			{ ...props }
			isPending={ isPending ?? false }
			className={ joinClasses( getButtonClasses( kind ), className ) }
		>
			{ isPending ? (
				<LoaderCircle
					size={ 16 }
					aria-hidden
					className="animate-spin"
				/>
			) : (
				Icon && <Icon size={ 16 } aria-hidden className="shrink-0" />
			) }
			{ children }
		</AriaButton>
	);
}

interface IconButtonProps extends Omit< AriaButtonProps, 'children' > {
	icon: LucideIcon;
	label: string;
	/** Small number on the icon. */
	count?: number;
	className?: string;
}

/** A button with only a picture. Its name appears beside the mouse. */
export function IconButton( {
	icon: Icon,
	label,
	count = 0,
	className,
	...props
}: IconButtonProps ) {
	const shownCount = count > 99 ? '99+' : String( count );
	return (
		<TooltipTrigger delay={ 500 }>
			<AriaButton
				{ ...props }
				aria-label={ count ? `${ label }: ${ shownCount }` : label }
				className={ joinClasses(
					'relative grid size-11 flex-none! place-items-center rounded-md text-muted transition-colors hover:bg-sunken disabled:opacity-50 md:size-9',
					className
				) }
			>
				<Icon size={ 18 } aria-hidden />
				{ count > 0 && (
					<span className="absolute end-0.5 top-0.5 min-w-4 rounded-full bg-accent px-1 text-[11px] leading-4 font-semibold text-white">
						{ shownCount }
					</span>
				) }
			</AriaButton>
			<Tooltip
				offset={ 6 }
				className="rounded-sm bg-ink px-2 py-1 text-xs text-page"
			>
				{ label }
			</Tooltip>
		</TooltipTrigger>
	);
}
