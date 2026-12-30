import { Skeleton } from '@pressylo/ui';
import { type ComponentProps, lazy, Suspense } from 'react';

const LoadedDateField = lazy(
	() => import( /* webpackChunkName: "date-field" */ './date-field' )
);

/** The calendar is large, so it comes only with the forms that need it. */
export const DateField = (
	props: ComponentProps< typeof LoadedDateField >
) => (
	<Suspense fallback={ <Skeleton lines={ 1 } /> }>
		<LoadedDateField { ...props } />
	</Suspense>
);
