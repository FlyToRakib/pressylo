/**
 * Questions about the newspaper in own words. The assistant sees and does only
 * what this person may do.
 */
import { can, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	EmptyState,
	getButtonClasses,
	joinClasses,
	Notice,
	PageHeader,
	Skeleton,
	TextField,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { ListChecks, SendHorizontal, Sparkles } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { askAssistant, type ChangeRequest } from './ai-actions';
import { ChangeCard } from './change-card';
import { useAi } from './use-ai';

interface Turn {
	role: 'user' | 'assistant';
	text: string;
	changes?: ChangeRequest[];
}

/** So many are sent with the next question. */
const REMEMBERED = 10;

const getExamples = () => [
	__( 'What is late today?', 'pressylo' ),
	__( 'Which articles were read most this week?', 'pressylo' ),
	__( 'Which articles have no photo?', 'pressylo' ),
];

function Talk() {
	const [ turns, setTurns ] = useState< Turn[] >( [] );
	const [ text, setText ] = useState( '' );
	const end = useRef< HTMLDivElement >( null );
	const ask = useChange( askAssistant );
	const send = ( question: string ) => {
		setText( '' );
		setTurns( [ ...turns, { role: 'user', text: question } ] );
		ask.mutate(
			{
				question,
				turns: turns
					.filter( ( turn ) => turn.text )
					.slice( -REMEMBERED )
					.map( ( turn ) => ( {
						role: turn.role,
						text: turn.text,
					} ) ),
			},
			{
				onSuccess: ( answer ) =>
					setTurns( ( old ) => [
						...old,
						{ role: 'assistant', ...answer },
					] ),
				onError: () => {
					// The question comes back into the field.
					setTurns( turns );
					setText( question );
				},
			}
		);
	};
	useEffect( () => {
		if ( turns.length ) {
			end.current?.scrollIntoView( { block: 'nearest' } );
		}
	}, [ turns ] );
	return (
		<>
			{ ! turns.length && (
				<Card>
					<EmptyState
						icon={ Sparkles }
						title={ __( 'What do you want to know?', 'pressylo' ) }
						action={
							<div className="flex flex-wrap justify-center gap-2">
								{ getExamples().map( ( example ) => (
									<Button
										key={ example }
										onPress={ () => send( example ) }
									>
										{ example }
									</Button>
								) ) }
							</div>
						}
					>
						{ __(
							'The assistant sees what you may see. Before it changes something, it asks you.',
							'pressylo'
						) }
					</EmptyState>
				</Card>
			) }
			<div role="log" className="grid gap-4">
				{ turns.map( ( turn, place ) => (
					<div
						key={ place }
						className={ joinClasses(
							'grid gap-3',
							turn.role === 'user' && 'justify-items-end'
						) }
					>
						<div
							className={ joinClasses(
								'max-w-full rounded-lg px-4 py-3 whitespace-pre-line wrap-anywhere',
								turn.role === 'user'
									? 'bg-accent-subtle'
									: 'border border-line bg-card'
							) }
						>
							<span className="sr-only">
								{ turn.role === 'user'
									? __( 'You:', 'pressylo' )
									: __( 'Assistant:', 'pressylo' ) }
							</span>
							{ turn.text }
						</div>
						{ turn.changes?.map( ( change ) => (
							<ChangeCard key={ change.id } change={ change } />
						) ) }
					</div>
				) ) }
				{ ask.isPending && <Skeleton lines={ 2 } /> }
			</div>
			<div ref={ end } />
			{ ask.error && (
				<Notice tone="danger">{ ask.error.message }</Notice>
			) }
			<form
				className="flex items-end gap-2"
				onSubmit={ ( event ) => {
					event.preventDefault();
					if ( text.trim() && ! ask.isPending ) {
						send( text.trim() );
					}
				} }
			>
				<TextField
					label={ __( 'Your question', 'pressylo' ) }
					value={ text }
					maxLength={ 2000 }
					className="min-w-0 flex-1"
					onChange={ setText }
				/>
				<Button
					type="submit"
					kind="main"
					icon={ SendHorizontal }
					isPending={ ask.isPending }
				>
					{ __( 'Ask', 'pressylo' ) }
				</Button>
			</form>
			<p className="text-[13px] text-muted">
				{ __(
					'AI can be wrong. The talk is not kept when you leave this page.',
					'pressylo'
				) }
			</p>
		</>
	);
}

export default function AssistantScreen() {
	const ai = useAi();
	let content = <Talk />;
	if ( ! ai.isKnown ) {
		content = <Skeleton lines={ 5 } />;
	} else if ( ! ai.canDo( 'assistant' ) || ! ai.canUseTools ) {
		content = (
			<Card>
				<EmptyState
					icon={ Sparkles }
					title={ __( 'The assistant is not ready', 'pressylo' ) }
					action={
						can( 'manage_ai' ) && (
							<Link
								to="/settings/ai"
								className={ getButtonClasses( 'main' ) }
							>
								{ __( 'Open the settings', 'pressylo' ) }
							</Link>
						)
					}
				>
					{ ai.isConnected
						? __(
								'It is switched off, or the connected service cannot do it.',
								'pressylo'
							)
						: __(
								'It needs an AI service. The owner connects one in the settings.',
								'pressylo'
							) }
				</EmptyState>
			</Card>
		);
	}
	return (
		<div className="mx-auto max-w-200">
			<PageHeader
				title={ __( 'Assistant', 'pressylo' ) }
				actions={
					<Link to="/changes" className={ getButtonClasses() }>
						<ListChecks size={ 16 } aria-hidden />
						{ __( 'Changes by AI', 'pressylo' ) }
					</Link>
				}
			/>
			<div className="grid gap-4">{ content }</div>
		</div>
	);
}
