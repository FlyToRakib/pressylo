import { useChange } from '@pressylo/data';
import { ActionRow, Button, showError } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import {
	createContext,
	type ReactNode,
	useContext,
	useLayoutEffect,
	useRef,
	useState,
} from 'react';
import {
	saveSetupStep,
	type Setup,
	type StepAnswers,
	type StepKey,
} from './setup-actions';

export interface StepTools {
	setup: Setup;
	/** Opens the step after this one, or a certain one. */
	goOn: ( step?: StepKey ) => void;
	/** Missing in the first step. */
	goBack?: ( () => void ) | undefined;
}

export const StepContext = createContext< StepTools | null >( null );

export const useStep = () => useContext( StepContext )!;

/** Remembers that a step is done. Everything on the screen is read anew. */
export const useSaveStep = () =>
	useChange( saveSetupStep, {
		refreshes: [ 'taxonomy', 'workflow', 'front_page', 'articles', 'ai' ],
	} );

/** The question, its explanation in one sentence, and the way on. */
export function StepTitle( { title, text }: { title: string; text: string } ) {
	const heading = useRef< HTMLHeadingElement >( null );
	// Who listens to the screen hears the new question. Before it is painted, so
	// nobody who types at once loses the first letters.
	useLayoutEffect( () => heading.current?.focus(), [] );
	return (
		<header>
			<h2
				ref={ heading }
				tabIndex={ -1 }
				className="text-xl font-semibold outline-none"
			>
				{ title }
			</h2>
			<p className="mt-1 text-muted">{ text }</p>
		</header>
	);
}

/**
 * One step. "onSave" does the work with the same actions as the normal
 * screens, then the step counts as done.
 */
export function StepFrame( {
	step,
	title,
	text,
	children,
	extra,
	onSave,
}: {
	step: StepKey;
	title: string;
	text: string;
	children: ReactNode;
	extra?: ReactNode;
	onSave?: () => Promise< StepAnswers | void >;
} ) {
	const { goOn, goBack } = useStep();
	const [ isWorking, setWorking ] = useState( false );
	const save = useSaveStep();
	const leave = async ( isSkipped: boolean ) => {
		setWorking( true );
		try {
			const answers = isSkipped ? {} : await onSave?.();
			await save.mutateAsync( {
				step,
				is_skipped: isSkipped,
				...answers,
			} );
			goOn();
		} catch ( error ) {
			showError( error as Error );
			setWorking( false );
		}
	};
	return (
		<form
			className="grid gap-6"
			noValidate
			onSubmit={ ( event ) => {
				event.preventDefault();
				void leave( false );
			} }
		>
			<StepTitle title={ title } text={ text } />
			{ children }
			<ActionRow>
				{ goBack && (
					<Button
						kind="quiet"
						onPress={ goBack }
						isDisabled={ isWorking }
					>
						{ __( 'Back', 'pressylo' ) }
					</Button>
				) }
				<Button
					onPress={ () => void leave( true ) }
					isDisabled={ isWorking }
				>
					{ __( 'Skip', 'pressylo' ) }
				</Button>
				{ extra }
				<Button kind="main" type="submit" isPending={ isWorking }>
					{ __( 'Save and continue', 'pressylo' ) }
				</Button>
			</ActionRow>
		</form>
	);
}
