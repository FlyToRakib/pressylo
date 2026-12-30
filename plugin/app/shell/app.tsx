import { can, getStart, queryClient } from '@pressylo/data';
import { NoAccess, NotFound, routes } from '@pressylo/app';
import {
	ErrorState,
	MessageRegion,
	showKeptMessage,
	Skeleton,
} from '@pressylo/ui';
import { QueryClientProvider } from '@tanstack/react-query';
import {
	createBrowserHistory,
	createHashHistory,
	createRootRoute,
	createRoute,
	createRouter,
	lazyRouteComponent,
	RouterProvider,
} from '@tanstack/react-router';
import { type ReactNode, useEffect, useState } from 'react';
import {
	I18nProvider,
	RouterProvider as AriaRouter,
} from 'react-aria-components';
import { Frame } from './frame';
import { RequestQuestions } from './request-questions';
import { ThemeProvider } from './theme';

function createAppRouter() {
	const start = getStart();
	const rootRoute = createRootRoute( {
		component: Frame,
		notFoundComponent: NotFound,
	} );
	return createRouter( {
		routeTree: rootRoute.addChildren(
			routes.getAll().map( ( { path, load, permission } ) =>
				createRoute( {
					getParentRoute: () => rootRoute,
					path,
					component:
						permission && ! can( permission )
							? NoAccess
							: lazyRouteComponent( load ),
				} )
			)
		),
		// Values stay texts. Otherwise a code like 00012 would become a number.
		parseSearch: ( text ) =>
			Object.fromEntries( new URLSearchParams( text ) ),
		stringifySearch: ( values ) => {
			const text = new URLSearchParams(
				Object.entries( values )
					.filter( ( [ , value ] ) => value !== undefined )
					.map( ( [ name, value ] ) => [ name, String( value ) ] )
			).toString();
			return text ? `?${ text }` : '';
		},
		history: start.has_nice_addresses
			? createBrowserHistory()
			: createHashHistory(),
		basepath: start.has_nice_addresses
			? new URL( start.newsroom_url ).pathname
			: '/',
		defaultPendingComponent: () => <Skeleton lines={ 8 } />,
		defaultErrorComponent: ( { error, reset } ) => (
			<ErrorState error={ error as Error } onRetry={ reset } />
		),
		defaultPreload: 'intent',
		// Loading a screen early must not ask the server for its data.
		defaultPreloadStaleTime: 0,
		scrollRestoration: true,
	} );
}

function Providers( { children }: { children: ReactNode } ) {
	return (
		<I18nProvider locale={ getStart().locale.replaceAll( '_', '-' ) }>
			<QueryClientProvider client={ queryClient }>
				<ThemeProvider>{ children }</ThemeProvider>
			</QueryClientProvider>
		</I18nProvider>
	);
}

export function App() {
	const [ router ] = useState( createAppRouter );
	useEffect( showKeptMessage, [] );
	return (
		<Providers>
			<AriaRouter navigate={ ( to ) => void router.navigate( { to } ) }>
				<RequestQuestions />
				<RouterProvider router={ router } />
				<MessageRegion />
			</AriaRouter>
		</Providers>
	);
}
