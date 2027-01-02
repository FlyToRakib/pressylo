import { SecondStepNeeded, widgets } from '@pressylo/app';
import { can, formatDate, getStart, getToday } from '@pressylo/data';
import { EmptyState, joinClasses, LoadingCard, PageHeader } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { CircleCheckBig } from 'lucide-react';
import { Suspense } from 'react';

/** Good morning, afternoon or evening, by the clock of the device. */
function getGreeting( name: string ) {
	const hour = new Date().getHours();
	if ( hour >= 4 && hour < 12 ) {
		/* translators: %s: name of the person. */
		return sprintf( __( 'Good morning, %s', 'pressylo' ), name );
	}
	if ( hour >= 12 && hour < 17 ) {
		/* translators: %s: name of the person. */
		return sprintf( __( 'Good afternoon, %s', 'pressylo' ), name );
	}
	/* translators: %s: name of the person. */
	return sprintf( __( 'Good evening, %s', 'pressylo' ), name );
}

export default function HomeScreen() {
	const { account } = getStart();
	// Before the second step is set up, the server shows nothing of the Newsroom.
	const shown = widgets
		.getAll()
		.filter(
			( { permission } ) =>
				! account.must_set_up_second_step &&
				( ! permission || can( permission ) )
		)
		.sort( ( a, b ) => a.order - b.order );
	const columns = [
		shown.filter( ( { isWide } ) => isWide ),
		shown.filter( ( { isWide } ) => ! isWide ),
	].filter( ( column ) => column.length > 0 );
	return (
		<>
			<PageHeader
				title={ getGreeting( account.display_name ) }
				description={ formatDate( getToday() ) }
			/>
			{ account.must_set_up_second_step && (
				<div className="rounded-lg border border-line bg-card">
					<SecondStepNeeded>
						{ __(
							'Your role needs a second step at sign-in. Please set it up first.',
							'pressylo'
						) }
					</SecondStepNeeded>
				</div>
			) }
			<div
				className={ joinClasses(
					'group',
					account.must_set_up_second_step && 'hidden'
				) }
			>
				<div
					className={ joinClasses(
						'grid items-start gap-4',
						// Without cards on one side the other side takes the whole width.
						columns.length > 1 && 'xl:flex'
					) }
				>
					{ columns.map( ( column, place ) => (
						<div
							key={ place }
							className={ joinClasses(
								'grid min-w-0 gap-4 empty:hidden',
								place === 0
									? 'xl:flex-[3_1_0]'
									: 'xl:flex-[2_1_0]'
							) }
						>
							{ column.map( ( { key, component: Widget } ) => (
								<Suspense
									key={ key }
									fallback={ <LoadingCard /> }
								>
									<Widget />
								</Suspense>
							) ) }
						</div>
					) ) }
				</div>
				{ /* Cards that have nothing to say do not appear at all. */ }
				<div className="rounded-lg border border-line bg-card group-has-[section]:hidden">
					<EmptyState
						icon={ CircleCheckBig }
						title={ __( 'Nothing waits for you', 'pressylo' ) }
					>
						{ __(
							'News and things that need your decision appear here.',
							'pressylo'
						) }
					</EmptyState>
				</div>
			</div>
		</>
	);
}
