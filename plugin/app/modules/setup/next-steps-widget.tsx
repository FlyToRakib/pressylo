import { getLinkTo } from '@pressylo/app';
import { useAction, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	getButtonClasses,
	LoadingCard,
	showError,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Circle, CircleCheckBig } from 'lucide-react';
import { closeNextSteps, getSetupProgress } from './setup-actions';

/** What a new newspaper should do. It disappears when all of it is done. */
export default function NextStepsWidget() {
	const { data, isPending } = useAction( getSetupProgress, {} );
	const close = useChange( closeNextSteps );
	if ( isPending ) {
		return <LoadingCard />;
	}
	if ( ! data || data.are_next_steps_closed ) {
		return null;
	}
	const hide = (
		<Button
			kind="quiet"
			isPending={ close.isPending }
			onPress={ () => close.mutate( {}, { onError: showError } ) }
		>
			{ __( 'Hide', 'pressylo' ) }
		</Button>
	);
	if ( ! data.is_finished ) {
		return (
			<Card
				title={ __( 'Set up your newspaper', 'pressylo' ) }
				action={ hide }
			>
				<p className="mb-4 text-muted">
					{ data.has_articles
						? __(
								'Your articles, sections, addresses and pages stay as they are. Pressylo only asks what is new.',
								'pressylo'
							)
						: __(
								'Name, sections and look in about ten minutes. Every question has a good answer ready.',
								'pressylo'
							) }
				</p>
				<Link
					{ ...getLinkTo( 'setup' ) }
					className={ getButtonClasses( 'main' ) }
				>
					{ data.steps.some( ( { state } ) => state !== 'open' )
						? __( 'Go on', 'pressylo' )
						: __( 'Start', 'pressylo' ) }
				</Link>
			</Card>
		);
	}
	const isDone = data.next_steps.every( ( step ) => step.is_done );
	return isDone ? null : (
		<Card title={ __( 'Your next steps', 'pressylo' ) } action={ hide }>
			<ul className="grid gap-1">
				{ data.next_steps.map(
					( { key, label, path, is_done: isStepDone } ) => (
						<li
							key={ key }
							className="flex min-h-9 items-center gap-3"
						>
							{ isStepDone ? (
								<CircleCheckBig
									size={ 18 }
									role="img"
									aria-label={ __( 'Done', 'pressylo' ) }
									className="shrink-0 text-success"
								/>
							) : (
								<Circle
									size={ 18 }
									role="img"
									aria-label={ __( 'Open', 'pressylo' ) }
									className="shrink-0 text-muted"
								/>
							) }
							{ path && ! isStepDone ? (
								<Link
									{ ...getLinkTo( path ) }
									className="hover:underline"
								>
									{ label }
								</Link>
							) : (
								<span
									className={ isStepDone ? 'text-muted' : '' }
								>
									{ label }
								</span>
							) }
						</li>
					)
				) }
			</ul>
		</Card>
	);
}
