/**
 * Better words for one paragraph, below the settings of the paragraph.
 */
import { Button, Notice, SelectField, TextField } from '@pressylo/ui';
import { useChange } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { WandSparkles } from 'lucide-react';
import { useState } from 'react';
import { getWordPress } from '../articles/block-editor';
import { readPlainText } from '../articles/compare-texts';
import { Difference } from '../articles/difference';
import { improveText } from './ai-actions';

type Wish =
	'correct' | 'shorter' | 'longer' | 'simpler' | 'house_style' | 'own';

const getWishes = (): Array< { value: Wish; label: string } > => [
	{ value: 'correct', label: __( 'Correct mistakes', 'pressylo' ) },
	{ value: 'shorter', label: __( 'Shorter', 'pressylo' ) },
	{ value: 'longer', label: __( 'In more detail', 'pressylo' ) },
	{ value: 'simpler', label: __( 'Simpler words', 'pressylo' ) },
	{ value: 'house_style', label: __( 'In our style', 'pressylo' ) },
	{ value: 'own', label: __( 'An own wish', 'pressylo' ) },
];

function Improvement( {
	articleId,
	clientId,
	text,
	onHelped,
}: {
	articleId: number;
	clientId: string;
	text: string;
	onHelped: () => void;
} ) {
	const [ wish, setWish ] = useState< Wish >( 'correct' );
	const [ instruction, setInstruction ] = useState( '' );
	const editor = getWordPress().data.useDispatch( 'core/block-editor' );
	const improve = useChange( improveText );
	const better = improve.data?.text;
	return (
		<section className="pressylo-paper grid gap-3 border-t border-line p-4">
			<h3 className="font-semibold">
				{ __( 'Improve with AI', 'pressylo' ) }
			</h3>
			<SelectField
				label={ __( 'What to change', 'pressylo' ) }
				choices={ getWishes() }
				value={ wish }
				onChange={ ( value ) => setWish( value as Wish ) }
			/>
			{ wish === 'own' && (
				<TextField
					label={ __( 'Your wish', 'pressylo' ) }
					rows={ 2 }
					maxLength={ 1000 }
					value={ instruction }
					onChange={ setInstruction }
				/>
			) }
			<Button
				icon={ WandSparkles }
				isPending={ improve.isPending }
				isDisabled={ wish === 'own' && ! instruction.trim() }
				onPress={ () =>
					improve.mutate( {
						article_id: articleId,
						text,
						change: wish,
						instruction,
					} )
				}
			>
				{ __( 'Show me', 'pressylo' ) }
			</Button>
			{ improve.error && (
				<Notice tone="danger">{ improve.error.message }</Notice>
			) }
			{ better && (
				<div className="grid gap-3" aria-live="polite">
					<Difference
						before={ readPlainText( text ) }
						after={ readPlainText( better ) }
					/>
					<div className="flex flex-wrap gap-2">
						<Button
							kind="main"
							onPress={ () => {
								editor.updateBlockAttributes( clientId, {
									content: better,
								} );
								onHelped();
								improve.reset();
							} }
						>
							{ __( 'Take it', 'pressylo' ) }
						</Button>
						<Button onPress={ () => improve.reset() }>
							{ __( 'Keep mine', 'pressylo' ) }
						</Button>
					</div>
				</div>
			) }
		</section>
	);
}

/** Only for blocks that are one piece of text. */
export function ImproveText( {
	articleId,
	onHelped,
}: {
	articleId: number;
	/** Called when somebody takes words of AI. */
	onHelped: () => void;
} ) {
	const { data } = getWordPress();
	const block = data.useSelect(
		( select ) => select( 'core/block-editor' ).getSelectedBlock(),
		[]
	);
	const text = String( block?.attributes.content ?? '' );
	if ( ! block || ! readPlainText( text ).trim() ) {
		return null;
	}
	return (
		<Improvement
			// Another paragraph begins anew.
			key={ block.clientId }
			articleId={ articleId }
			text={ text }
			clientId={ block.clientId }
			onHelped={ onHelped }
		/>
	);
}
