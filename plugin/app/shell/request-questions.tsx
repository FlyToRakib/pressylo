/**
 * Questions in the middle of the work: "please sign in again" and "is it
 * really you?". What the person was typing stays on the screen.
 */
import { setRequestQuestions } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { lazy, Suspense, useEffect, useState } from 'react';
import type { RequestQuestion } from './question-dialog';

const QuestionDialog = lazy(
	() =>
		import( /* webpackChunkName: "question-dialog" */ './question-dialog' )
);

type Kind = RequestQuestion[ 'kind' ];

export function RequestQuestions() {
	const [ question, setQuestion ] = useState< RequestQuestion | null >(
		null
	);
	useEffect( () => {
		// Several requests can stop at the same time. They share one question.
		const open: Partial< Record< Kind, Promise< void > > > = {};
		const ask = ( kind: Kind ) =>
			( open[ kind ] ??= new Promise< void >( ( resolve, reject ) =>
				setQuestion( {
					kind,
					finish: resolve,
					cancel: () =>
						reject(
							new Error(
								__( 'Nothing was changed.', 'pressylo' )
							)
						),
				} )
			).finally( () => {
				delete open[ kind ];
				setQuestion( null );
			} ) );
		setRequestQuestions( {
			askSignIn: () => ask( 'sign-in' ),
			askConfirmation: () => ask( 'confirmation' ),
		} );
	}, [] );
	return (
		question && (
			<Suspense>
				<QuestionDialog { ...question } />
			</Suspense>
		)
	);
}
