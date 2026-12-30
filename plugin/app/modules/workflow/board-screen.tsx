/**
 * Unpublished articles in columns, one for each stage. They move by drag, by
 * the menu and by keyboard. On a phone one stage is shown at a time.
 */
import {
	Loaded,
	useDeskChoices,
	useListState,
	useSectionChoices,
} from '@pressylo/app';
import { formatDateTime, formatTimeAgo, useAction } from '@pressylo/data';
import {
	Badge,
	getButtonClasses,
	IconButton,
	joinClasses,
	Menu,
	PageHeader,
	SelectField,
	showMessage,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Ellipsis, List } from 'lucide-react';
import { useState } from 'react';
import { nameArticle } from '../articles/article-names';
import { nameStage, useStageSteps } from './use-stage-steps';
import {
	type BoardCard,
	type BoardColumn,
	getWorkflowBoard,
} from './workflow-actions';

const isLate = ( { due_at: moment }: BoardCard ) =>
	Boolean( moment ) &&
	Date.parse( `${ moment!.replace( ' ', 'T' ) }Z` ) < Date.now();

function CardView( {
	card,
	steps,
	onDrag,
}: {
	card: BoardCard;
	steps: ReturnType< typeof useStageSteps >;
	onDrag: ( card: BoardCard | null ) => void;
} ) {
	const items = steps.getItems( card );
	const name = nameArticle( card.headline );
	return (
		<li
			draggable={ items.length > 0 }
			onDragStart={ ( event ) => {
				event.dataTransfer.setData( 'text/plain', String( card.id ) );
				event.dataTransfer.effectAllowed = 'move';
				onDrag( card );
			} }
			onDragEnd={ () => onDrag( null ) }
			className={ joinClasses(
				'grid gap-1.5 rounded-md border bg-card p-3',
				items.length > 0 && 'md:cursor-grab',
				isLate( card ) ? 'border-danger' : 'border-line'
			) }
		>
			<div className="flex items-start gap-1">
				<Link
					to={ `/articles/${ card.id }` }
					draggable={ false }
					className="min-w-0 flex-1 py-1 font-semibold break-words hover:underline"
				>
					{ name }
				</Link>
				{ items.length > 0 && (
					<Menu
						label={ sprintf(
							/* translators: %s: headline. */
							__( 'Move: %s', 'pressylo' ),
							name
						) }
						trigger={
							<IconButton
								icon={ Ellipsis }
								label={ sprintf(
									/* translators: %s: headline. */
									__( 'Move: %s', 'pressylo' ),
									name
								) }
							/>
						}
						items={ items }
					/>
				) }
			</div>
			<p className="text-[13px] text-muted">
				{ [
					card.section_name,
					card.author_names.join( ', ' ),
					formatTimeAgo( card.waits_since ),
				]
					.filter( Boolean )
					.join( ' · ' ) }
			</p>
			{ ( card.is_breaking || card.due_at ) && (
				<p className="flex flex-wrap gap-1">
					{ card.is_breaking && (
						<Badge tone="danger">
							{ __( 'Breaking', 'pressylo' ) }
						</Badge>
					) }
					{ card.due_at && (
						<Badge tone={ isLate( card ) ? 'danger' : 'neutral' }>
							{ isLate( card )
								? sprintf(
										/* translators: %s: day and time. */
										__( 'Late: %s', 'pressylo' ),
										formatDateTime( card.due_at )
									)
								: sprintf(
										/* translators: %s: day and time. */
										__( 'Due %s', 'pressylo' ),
										formatDateTime( card.due_at )
									) }
						</Badge>
					) }
				</p>
			) }
		</li>
	);
}

/** Whether an article may come here at all. The server looks closer. */
const mayDrop = (
	card: BoardCard,
	from: number,
	to: number,
	stage: string
) => {
	if ( card.stage === stage ) {
		return false;
	}
	if ( stage === 'spiked' ) {
		return card.may_spike;
	}
	if ( card.return_stages.includes( stage ) ) {
		return true;
	}
	return (
		card.may_send &&
		stage !== 'scheduled' &&
		( to > from || card.stage === 'spiked' )
	);
};

function Columns( { columns }: { columns: BoardColumn[] } ) {
	const [ shown, setShown ] = useState( '' );
	const [ dragged, setDragged ] = useState< BoardCard | null >( null );
	const [ target, setTarget ] = useState( '' );
	const steps = useStageSteps();
	const current =
		columns.find( ( { stage } ) => stage === shown ) ??
		columns.find( ( { items } ) => items.length ) ??
		columns[ 0 ]!;
	const placeOf = ( stage: string ) =>
		columns.findIndex( ( column ) => column.stage === stage );
	const drop = ( stage: string ) => {
		setTarget( '' );
		setDragged( null );
		if ( ! dragged || dragged.stage === stage ) {
			return;
		}
		if (
			! mayDrop(
				dragged,
				placeOf( dragged.stage ),
				placeOf( stage ),
				stage
			)
		) {
			showMessage( __( 'It cannot go there.', 'pressylo' ), {
				tone: 'warning',
			} );
		} else if ( stage === 'spiked' ) {
			steps.spike( dragged );
		} else if ( dragged.return_stages.includes( stage ) ) {
			steps.goBack( dragged, stage );
		} else {
			steps.send(
				dragged,
				dragged.stage === 'spiked' ? undefined : stage
			);
		}
	};
	return (
		<>
			<div
				role="group"
				aria-label={ __( 'Stage', 'pressylo' ) }
				className="mb-3 flex gap-1 overflow-x-auto border-b border-line md:hidden"
			>
				{ columns.map( ( { stage, items } ) => (
					<button
						key={ stage }
						type="button"
						aria-pressed={ stage === current.stage }
						onClick={ () => setShown( stage ) }
						className={ joinClasses(
							'min-h-11 shrink-0 border-b-2 px-3 font-semibold -outline-offset-2',
							stage === current.stage
								? 'border-accent text-accent-text'
								: 'border-transparent text-muted'
						) }
					>
						{ nameStage( stage ) } ({ items.length })
					</button>
				) ) }
			</div>
			<div
				role="region"
				aria-label={ __( 'Board', 'pressylo' ) }
				tabIndex={ 0 }
				className="flex items-start gap-3 md:overflow-x-auto md:pb-3"
			>
				{ columns.map( ( { stage, items, has_more: hasMore } ) => (
					<section
						key={ stage }
						aria-label={ nameStage( stage ) }
						onDragOver={ ( event ) => {
							if ( dragged ) {
								event.preventDefault();
								setTarget( stage );
							}
						} }
						onDrop={ ( event ) => {
							event.preventDefault();
							drop( stage );
						} }
						className={ joinClasses(
							'grid min-w-0 content-start gap-2 rounded-lg border-2 bg-sunken p-2 max-md:w-full md:w-72 md:shrink-0',
							stage !== current.stage && 'max-md:hidden',
							target === stage &&
								dragged &&
								dragged.stage !== stage
								? 'border-accent'
								: 'border-transparent'
						) }
					>
						<h2 className="flex items-center justify-between px-1 py-1 font-semibold max-md:sr-only">
							{ nameStage( stage ) }
							<span className="text-[13px] font-normal text-muted">
								{ items.length }
								{ hasMore && '+' }
							</span>
						</h2>
						<ul className="grid gap-2">
							{ items.map( ( card ) => (
								<CardView
									key={ card.id }
									card={ card }
									steps={ steps }
									onDrag={ ( moved ) => {
										setDragged( moved );
										setTarget( '' );
									} }
								/>
							) ) }
						</ul>
						{ ! items.length && (
							<p className="px-1 pb-2 text-[13px] text-muted">
								{ __( 'Nothing here.', 'pressylo' ) }
							</p>
						) }
						{ hasMore && (
							<Link
								to="/articles"
								search={ { stage } as never }
								className="px-1 py-2 text-accent-text underline"
							>
								{ __( 'Show all', 'pressylo' ) }
							</Link>
						) }
					</section>
				) ) }
			</div>
			{ steps.question }
		</>
	);
}

export default function BoardScreen() {
	const { state, change } = useListState();
	const sections = useSectionChoices();
	const desks = useDeskChoices();
	const board = useAction(
		getWorkflowBoard,
		{
			section_id: Number( state.section_id ?? 0 ),
			desk_id: Number( state.desk_id ?? 0 ),
		},
		{ keepsOld: true, interval: 60_000 }
	);
	const count = ( board.data?.columns ?? [] )
		.flatMap( ( { items } ) => items )
		.filter( isLate ).length;
	const all = { value: '0', label: __( 'All', 'pressylo' ) };
	return (
		<>
			<PageHeader
				title={ __( 'Board', 'pressylo' ) }
				description={
					count > 0 &&
					sprintf(
						/* translators: %d: number of articles. */
						_n(
							'%d article is late.',
							'%d articles are late.',
							count,
							'pressylo'
						),
						count
					)
				}
				actions={
					<>
						<SelectField
							label={ __( 'Section', 'pressylo' ) }
							isLabelHidden
							choices={ [
								{
									...all,
									label: __( 'All sections', 'pressylo' ),
								},
								...sections,
							] }
							value={ state.section_id ?? '0' }
							onChange={ ( value ) =>
								change( {
									section_id: value === '0' ? '' : value,
								} )
							}
						/>
						{ desks.length > 0 && (
							<SelectField
								label={ __( 'Desk', 'pressylo' ) }
								isLabelHidden
								choices={ [
									{
										...all,
										label: __( 'All desks', 'pressylo' ),
									},
									...desks,
								] }
								value={ state.desk_id ?? '0' }
								onChange={ ( value ) =>
									change( {
										desk_id: value === '0' ? '' : value,
									} )
								}
							/>
						) }
						<Link to="/articles" className={ getButtonClasses() }>
							<List size={ 16 } aria-hidden />
							{ __( 'As a list', 'pressylo' ) }
						</Link>
					</>
				}
			/>
			<Loaded questions={ [ board ] }>
				{ () => <Columns columns={ board.data!.columns } /> }
			</Loaded>
		</>
	);
}
