/**
 * Sets up a new newspaper, one question after the other.
 */
import { Loaded, useListState } from '@pressylo/app';
import { useAction } from '@pressylo/data';
import { Card, joinClasses, PageHeader } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Check } from 'lucide-react';
import type { ComponentType } from 'react';
import { KindStep, SectionsStep, TeamStep } from './newsroom-steps';
import { PublicationStep } from './publication-step';
import { getStepNames, ReadyStep } from './ready-step';
import { getSetupProgress, type Setup } from './setup-actions';
import { StepContext } from './step-frame';
import { AiStep, LookStep, SearchStep, SpeedStep } from './website-steps';

const STEPS: Record< string, ComponentType > = {
	publication: PublicationStep,
	kind: KindStep,
	sections: SectionsStep,
	team: TeamStep,
	look: LookStep,
	ai: AiStep,
	search: SearchStep,
	speed: SpeedStep,
	ready: ReadyStep,
};

function Steps( { setup }: { setup: Setup } ) {
	const { state, change } = useListState();
	const names = getStepNames();
	const keys = [ ...setup.steps.map( ( { key } ) => key ), 'ready' ];
	const states = Object.fromEntries(
		setup.steps.map( ( { key, state: one } ) => [ key, one ] )
	);
	const open =
		state.step && keys.includes( state.step )
			? state.step
			: ( keys.find( ( key ) => states[ key ] === 'open' ) ?? 'ready' );
	const place = keys.indexOf( open );
	const Step = STEPS[ open ]!;
	const previous = keys[ place - 1 ];
	return (
		<div className="grid items-start gap-4 lg:grid-cols-[14rem_minmax(0,1fr)]">
			<nav aria-label={ __( 'Steps', 'pressylo' ) }>
				<p className="text-muted lg:hidden">
					{ sprintf(
						/* translators: 1: number of the step, 2: number of all steps, 3: name of the step. */
						__( 'Step %1$d of %2$d: %3$s', 'pressylo' ),
						place + 1,
						keys.length,
						names[ open ] ?? ''
					) }
				</p>
				<ol className="hidden gap-0.5 lg:grid">
					{ keys.map( ( key, index ) => (
						<li key={ key }>
							<button
								type="button"
								aria-current={
									key === open ? 'step' : undefined
								}
								onClick={ () => change( { step: key } ) }
								className={ joinClasses(
									'flex min-h-10 w-full cursor-pointer items-center gap-3 rounded-md px-2.5 text-start hover:bg-sunken',
									key === open && 'bg-sunken font-semibold'
								) }
							>
								<span
									className={ joinClasses(
										'grid size-6 shrink-0 place-items-center rounded-full border text-[13px]',
										states[ key ] === 'done'
											? 'border-success text-success'
											: 'border-line-strong text-muted'
									) }
								>
									{ states[ key ] === 'done' ? (
										<Check
											size={ 14 }
											role="img"
											aria-label={ __(
												'Done',
												'pressylo'
											) }
										/>
									) : (
										index + 1
									) }
								</span>
								{ names[ key ] }
							</button>
						</li>
					) ) }
				</ol>
			</nav>
			<Card>
				<StepContext.Provider
					key={ open }
					value={ {
						setup,
						goOn: ( step ) =>
							change( {
								step: step ?? keys[ place + 1 ] ?? 'ready',
							} ),
						goBack: previous
							? () => change( { step: previous } )
							: undefined,
					} }
				>
					<Step />
				</StepContext.Provider>
			</Card>
		</div>
	);
}

export default function SetupScreen() {
	const setup = useAction( getSetupProgress, {} );
	return (
		<>
			<PageHeader
				title={ __( 'Set up your newspaper', 'pressylo' ) }
				description={ __(
					'It takes about ten minutes. You can stop at any time and go on later.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ setup ] }>
				{ () => <Steps setup={ setup.data! } /> }
			</Loaded>
		</>
	);
}
