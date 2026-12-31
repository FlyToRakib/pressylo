/**
 * Does the same with many entries of a list, one after the other. Each entry
 * is checked by the server like a single one.
 */
import { queryClient, formatNumber } from '@pressylo/data';
import {
	Button,
	type Choice,
	Dialog,
	ActionRow,
	SelectField,
	showMessage,
	StickyFooter,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import type { LucideIcon } from 'lucide-react';
import { type ReactNode, useState } from 'react';

export interface BulkStep< Item > {
	key: string;
	label: string;
	icon: LucideIcon;
	isDanger?: boolean;
	/** Entries for which it makes no sense are left out. */
	fits?: ( item: Item ) => boolean;
	/** One of these is chosen before. */
	choice?: { label: string; choices: Choice[] };
	/** Asked before, for what cannot be taken back. */
	question?: string;
	run: ( item: Item, chosen: string ) => Promise< unknown >;
	/** Takes it back. Gets the answer of "run". */
	undo?: ( item: Item, answer: unknown ) => Promise< unknown >;
	/** Draws its own dialog instead, e.g. with several fields. */
	render?: ( items: Item[], onDone: () => void ) => ReactNode;
}

export interface Bulk< Item > {
	/** Names an entry for people who do not see it. */
	getName: ( item: Item ) => string;
	steps: Array< BulkStep< Item > >;
	/** Modules whose lists are read again. */
	refreshes: string[];
}

/**
 * One after the other, so the server is not flooded. A problem with one does
 * not stop the rest.
 *
 * @param items    Entries.
 * @param work     What is done with each.
 * @param onChange Called after each one.
 */
async function workThrough< Item >(
	items: Item[],
	work: ( item: Item ) => Promise< unknown >,
	onChange: ( count: number ) => void
) {
	const done: Array< [ Item, unknown ] > = [];
	const problems = new Set< string >();
	for ( const [ place, item ] of items.entries() ) {
		try {
			done.push( [ item, await work( item ) ] );
		} catch ( error ) {
			problems.add(
				error instanceof Error ? error.message : String( error )
			);
		}
		onChange( place + 1 );
	}
	return { done, problems: [ ...problems ] };
}

/**
 * What has happened, in one sentence, with the reasons of what did not work.
 *
 * @param count    How many are done.
 * @param all      How many there were.
 * @param problems Reasons.
 */
const describeResult = ( count: number, all: number, problems: string[] ) =>
	problems.length
		? [
				sprintf(
					/* translators: 1: number of entries, 2: number of all entries. */
					__( '%1$s of %2$s are done.', 'pressylo' ),
					formatNumber( count ),
					formatNumber( all )
				),
				...problems.slice( 0, 3 ),
			].join( ' ' )
		: sprintf(
				/* translators: %s: number of entries. */
				_n(
					'%s entry is done.',
					'%s entries are done.',
					count,
					'pressylo'
				),
				formatNumber( count )
			);

export function BulkBar< Item >( {
	items,
	hasAll,
	bulk,
	onChooseAll,
	onClear,
}: {
	/** What is chosen. */
	items: Item[];
	/** Whether everything on the page is chosen. */
	hasAll: boolean;
	bulk: Bulk< Item >;
	onChooseAll: () => void;
	onClear: () => void;
} ) {
	const [ opened, setOpened ] = useState< BulkStep< Item > | null >( null );
	const [ chosen, setChosen ] = useState( '' );
	const [ count, setCount ] = useState( -1 );
	const isBusy = count >= 0;
	const fitting = opened
		? items.filter( ( item ) => opened.fits?.( item ) ?? true )
		: [];

	const refresh = () =>
		Promise.all(
			[ ...bulk.refreshes, 'platform' ].map( ( module ) =>
				queryClient.invalidateQueries( { queryKey: [ module ] } )
			)
		);

	const run = async ( step: BulkStep< Item >, value: string ) => {
		const wanted = items.filter( ( item ) => step.fits?.( item ) ?? true );
		setCount( 0 );
		const { done, problems } = await workThrough(
			wanted,
			( item ) => step.run( item, value ),
			setCount
		);
		setCount( -1 );
		setOpened( null );
		onClear();
		await refresh();
		const { undo } = step;
		showMessage( describeResult( done.length, wanted.length, problems ), {
			tone: problems.length ? 'warning' : 'success',
			...( undo &&
				done.length > 0 && {
					undo: () =>
						void workThrough(
							done,
							( [ item, answer ] ) => undo( item, answer ),
							() => {}
						).then( async ( back ) => {
							await refresh();
							showMessage(
								describeResult(
									back.done.length,
									done.length,
									back.problems
								),
								{
									tone: back.problems.length
										? 'warning'
										: 'success',
								}
							);
						} ),
				} ),
		} );
	};

	const start = ( step: BulkStep< Item > ) => {
		if ( step.choice || step.question || step.render ) {
			setChosen( '' );
			setOpened( step );
		} else {
			void run( step, '' );
		}
	};

	return (
		<div
			role="region"
			aria-label={ __( 'Chosen entries', 'pressylo' ) }
			// The bar sticks to the bottom of the page, not of this box.
			className="contents"
		>
			<StickyFooter
				text={
					isBusy
						? sprintf(
								/* translators: 1: number of finished entries, 2: number of all entries. */
								__( '%1$s of %2$s…', 'pressylo' ),
								formatNumber( count ),
								formatNumber( items.length )
							)
						: sprintf(
								/* translators: %s: number of entries. */
								_n(
									'%s chosen',
									'%s chosen',
									items.length,
									'pressylo'
								),
								formatNumber( items.length )
							)
				}
			>
				<div className="flex flex-wrap gap-2">
					{ bulk.steps
						.filter( ( { fits } ) =>
							items.some( ( item ) => fits?.( item ) ?? true )
						)
						.map( ( step ) => (
							<Button
								key={ step.key }
								icon={ step.icon }
								kind={ step.isDanger ? 'danger' : 'normal' }
								isDisabled={ isBusy }
								onPress={ () => start( step ) }
							>
								{ step.label }
							</Button>
						) ) }
					{ ! hasAll && (
						<Button
							kind="quiet"
							isDisabled={ isBusy }
							onPress={ onChooseAll }
						>
							{ __( 'Choose all shown', 'pressylo' ) }
						</Button>
					) }
					<Button
						kind="quiet"
						isDisabled={ isBusy }
						onPress={ onClear }
					>
						{ __( 'Choose none', 'pressylo' ) }
					</Button>
				</div>
			</StickyFooter>
			{ opened?.render?.( fitting, () => {
				setOpened( null );
				onClear();
			} ) }
			{ opened && ! opened.render && (
				<Dialog
					title={ opened.label }
					isOpen
					isAlert={ Boolean( opened.question ) }
					onClose={ () => setOpened( null ) }
				>
					<p>
						{ sprintf(
							/* translators: %s: number of entries. */
							_n(
								'This changes %s entry.',
								'This changes %s entries.',
								fitting.length,
								'pressylo'
							),
							formatNumber( fitting.length )
						) }{ ' ' }
						{ opened.question }
					</p>
					{ opened.choice && (
						<SelectField
							label={ opened.choice.label }
							choices={ opened.choice.choices }
							value={ chosen }
							onChange={ setChosen }
						/>
					) }
					<ActionRow>
						<Button
							isDisabled={ isBusy }
							onPress={ () => setOpened( null ) }
						>
							{ __( 'Cancel', 'pressylo' ) }
						</Button>
						<Button
							kind={ opened.isDanger ? 'danger' : 'main' }
							isPending={ isBusy }
							isDisabled={
								Boolean( opened.choice ) && chosen === ''
							}
							onPress={ () => void run( opened, chosen ) }
						>
							{ opened.label }
						</Button>
					</ActionRow>
				</Dialog>
			) }
		</div>
	);
}
