/**
 * Parts that only show something.
 */
import type { ReactNode } from 'react';
import { Skeleton, type Tone, TONES } from './feedback';
import { joinClasses } from './join-classes';
import { keepSigns } from './keep-signs';

/** A word on a light color. The word says it all, the color only helps. */
export const Badge = ( {
	tone = 'neutral',
	children,
}: {
	tone?: Tone;
	children: ReactNode;
} ) => (
	<span
		className={ joinClasses(
			'inline-block rounded-md px-2 py-0.5 text-xs font-semibold whitespace-nowrap',
			TONES[ tone ]
		) }
	>
		{ keepSigns( children ) }
	</span>
);

/** Letters of a name: "Amina Diallo" gives "AD". Works in every script. */
export const getInitials = ( name: string ) => {
	const words = name.trim().split( /\s+/ );
	const first = ( word = '' ) =>
		[ ...new Intl.Segmenter().segment( word ) ][ 0 ]?.segment ?? '';
	return (
		first( words[ 0 ] ) +
		( words.length > 1 ? first( words.at( -1 ) ) : '' )
	).toLocaleUpperCase();
};

export const Avatar = ( {
	name,
	isLarge,
}: {
	name: string;
	isLarge?: boolean;
} ) => (
	<span
		aria-hidden
		className={ joinClasses(
			'grid shrink-0 place-items-center rounded-full bg-accent-subtle font-semibold text-accent-text',
			isLarge ? 'size-14 text-lg' : 'size-8.5 text-[13px]'
		) }
	>
		{ getInitials( name ) }
	</span>
);

export function Card( {
	title,
	action,
	children,
	isFlush,
	className,
}: {
	title?: string;
	action?: ReactNode;
	children: ReactNode;
	/** Without space around the content, for tables. */
	isFlush?: boolean;
	className?: string;
} ) {
	return (
		<section
			className={ joinClasses(
				'min-w-0 rounded-lg border border-line bg-card',
				className
			) }
		>
			{ title && (
				<header className="flex flex-wrap items-center justify-between gap-2 px-5 pt-4 pb-3">
					<h2 className="text-[15px] font-semibold">{ title }</h2>
					{ action }
				</header>
			) }
			<div
				className={ joinClasses(
					! isFlush && 'px-5 pb-4.5',
					! isFlush && ! title && 'pt-4.5'
				) }
			>
				{ children }
			</div>
		</section>
	);
}

/** Keeps the place of a card on Home until its content is here. */
export const LoadingCard = () => (
	<Card>
		<Skeleton lines={ 2 } />
	</Card>
);

/** One line in a card: what it is, a second line, and something on the right. */
export const Row = ( {
	title,
	children,
	end,
	name,
}: {
	title: ReactNode;
	children?: ReactNode;
	end?: ReactNode;
	/** Said with the buttons of the row, when each row has the same ones. */
	name?: string;
} ) => (
	<div
		{ ...( name && { role: 'group', 'aria-label': name } ) }
		className="flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-line py-2.5 first:border-t-0 first:pt-0 last:pb-0"
	>
		<div className="min-w-0 flex-[1_1_10rem]">
			<div className="font-semibold">{ keepSigns( title ) }</div>
			{ children && (
				<div className="text-muted">{ keepSigns( children ) }</div>
			) }
		</div>
		{ end && (
			<div className="flex flex-wrap items-center gap-2">{ end }</div>
		) }
	</div>
);

/** Names and values, e.g. on the record of a person. */
export const Facts = ( {
	facts,
}: {
	facts: Array< [ name: string, value: ReactNode ] >;
} ) => (
	<dl className="grid gap-3">
		{ facts.map( ( [ name, value ] ) => (
			<div key={ name } className="grid gap-x-4 sm:grid-cols-[9rem_1fr]">
				<dt className="text-muted">{ name }</dt>
				<dd className="min-w-0">{ keepSigns( value ) || '–' }</dd>
			</div>
		) ) }
	</dl>
);

export function PageHeader( {
	title,
	description,
	start,
	history,
	actions,
}: {
	title: string;
	/** Button that shows what happened to the record. */
	history?: ReactNode;
	description?: ReactNode;
	start?: ReactNode;
	actions?: ReactNode;
} ) {
	return (
		<header className="mb-5 flex flex-wrap items-center justify-between gap-3">
			<div className="flex min-w-0 flex-[1_1_12rem] items-center gap-3">
				{ start }
				<div className="min-w-0">
					<h1
						tabIndex={ -1 }
						className="text-[22px] leading-tight font-semibold tracking-[-0.01em] outline-none"
					>
						{ title }
					</h1>
					{ description && (
						<div className="text-muted">{ description }</div>
					) }
				</div>
			</div>
			{ ( actions || history ) && (
				<div className="flex w-full flex-wrap gap-2 empty:hidden *:flex-auto has-[>.size-11:only-child]:w-auto sm:w-auto sm:*:flex-none">
					{ history }
					{ actions }
				</div>
			) }
		</header>
	);
}
