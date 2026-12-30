/**
 * The frame of all settings: their list on the left, one page on the right.
 */
import { NotFound } from '@pressylo/app';
import { joinClasses, Skeleton } from '@pressylo/ui';
import { Link, useParams } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { ChevronLeft } from 'lucide-react';
import {
	type ComponentType,
	lazy,
	Suspense,
	useLayoutEffect,
	useRef,
} from 'react';
import { getAllowedPages, groupPages } from './settings-pages';

const loadedPages = new Map< string, ComponentType >();

/** The same component every time, otherwise React would start it anew. */
function getPage( key: string ) {
	const page = getAllowedPages().find( ( one ) => one.key === key );
	if ( ! page ) {
		return NotFound;
	}
	if ( ! loadedPages.has( key ) ) {
		loadedPages.set( key, lazy( page.load ) );
	}
	return loadedPages.get( key )!;
}

export default function SettingsScreen() {
	const { page: key } = useParams( { strict: false } ) as { page: string };
	const Page = getPage( key );
	const list = useRef< HTMLElement >( null );
	useLayoutEffect( () => {
		// The list can be longer than the window. The open page stays in sight.
		const nav = list.current;
		const link = nav?.querySelector< HTMLElement >( '[aria-current=page]' );
		if ( ! nav || ! link ) {
			return;
		}
		const { top, bottom } = link.getBoundingClientRect();
		const frame = nav.getBoundingClientRect();
		if ( top < frame.top || bottom > frame.bottom ) {
			nav.scrollTop += top - frame.top - frame.height / 2;
		}
	}, [ key ] );
	return (
		<div className="mx-auto grid max-w-288 items-start gap-6 lg:grid-cols-[13rem_1fr]">
			<nav
				ref={ list }
				aria-label={ __( 'Settings', 'pressylo' ) }
				className="sticky top-20 hidden max-h-[calc(100dvh-6rem)] overflow-y-auto lg:block"
			>
				{ groupPages( getAllowedPages() ).map( ( group ) => (
					<div key={ group.key } className="mb-3 grid gap-0.5">
						<span className="px-2.5 pb-1 text-xs font-semibold text-muted">
							{ group.label }
						</span>
						{ group.pages.map(
							( { key: other, label, icon: Icon } ) => (
								<Link
									key={ other }
									to={ `/settings/${ other }` }
									className={ joinClasses(
										'flex min-h-9 items-center gap-2.5 rounded-md px-2.5 text-muted hover:bg-sunken',
										'aria-[current=page]:bg-accent-subtle aria-[current=page]:font-semibold aria-[current=page]:text-accent-text'
									) }
								>
									<Icon
										size={ 16 }
										aria-hidden
										className="shrink-0"
									/>
									{ label }
								</Link>
							)
						) }
					</div>
				) ) }
			</nav>
			<div className="min-w-0">
				<Link
					to="/settings"
					className="mb-2 inline-flex min-h-11 items-center gap-1 text-muted lg:hidden"
				>
					<ChevronLeft
						size={ 16 }
						aria-hidden
						className="rtl:rotate-180"
					/>
					{ __( 'All settings', 'pressylo' ) }
				</Link>
				<Suspense key={ key } fallback={ <Skeleton lines={ 8 } /> }>
					<Page />
				</Suspense>
			</div>
		</div>
	);
}
