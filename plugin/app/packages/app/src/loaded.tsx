/**
 * Shows a skeleton, an error or the content.
 */
import { ActionError } from '@pressylo/data';
import {
	EmptyState,
	ErrorState,
	getButtonClasses,
	Skeleton,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { ShieldCheck } from 'lucide-react';
import type { ReactNode } from 'react';

interface Question {
	data: unknown;
	error: Error | null;
	refetch: () => unknown;
}

/** Trying again does not help here, so this shows the way out. */
export const SecondStepNeeded = ( { children }: { children: ReactNode } ) => (
	<div role="alert">
		<EmptyState
			icon={ ShieldCheck }
			title={ __( 'Please protect your account first', 'pressylo' ) }
			action={
				<Link
					to="/my-account/security"
					className={ getButtonClasses( 'main' ) }
				>
					{ __( 'Set it up', 'pressylo' ) }
				</Link>
			}
		>
			{ children }
		</EmptyState>
	</div>
);

export function Loaded( {
	questions,
	children,
}: {
	questions: Question[];
	/** Called when everything is here. */
	children: () => ReactNode;
} ) {
	const failed = questions.find( ( { data, error } ) => error && ! data );
	if (
		failed?.error instanceof ActionError &&
		failed.error.code === 'second_step_setup_required'
	) {
		return <SecondStepNeeded>{ failed.error.message }</SecondStepNeeded>;
	}
	if ( failed?.error ) {
		return (
			<ErrorState
				error={ failed.error }
				onRetry={ () =>
					questions.forEach( ( { refetch } ) => void refetch() )
				}
			/>
		);
	}
	return questions.every( ( { data } ) => data ) ? (
		<>{ children() }</>
	) : (
		<Skeleton lines={ 8 } />
	);
}
