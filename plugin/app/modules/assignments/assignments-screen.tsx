/**
 * Lists of assignments and of pitches. Both work in the same way.
 */
import {
	ListPage,
	useDeskChoices,
	useListState,
	useSectionChoices,
} from '@pressylo/app';
import { can, formatDateTime } from '@pressylo/data';
import { Badge, Button, joinClasses } from '@pressylo/ui';
import { __, _x } from '@wordpress/i18n';
import { ClipboardList, Lightbulb, Plus } from 'lucide-react';
import { type Assignment, listAssignments } from './assignment-actions';
import { AssignmentDialog } from './assignment-dialog';
import { AssignmentForm } from './assignment-form';
import { getStatuses } from './assignment-names';

const isLate = ( { due_at: moment, status }: Assignment ) =>
	Boolean( moment ) &&
	[ 'offered', 'accepted' ].includes( status ) &&
	Date.parse( `${ moment!.replace( ' ', 'T' ) }Z` ) < Date.now();

export function AssignmentList( { isPitch }: { isPitch: boolean } ) {
	const { state, change } = useListState();
	const sections = useSectionChoices();
	const desks = useDeskChoices();
	const mayAdd = can( isPitch ? 'submit_pitches' : 'manage_assignments' );
	const texts = isPitch
		? {
				title: __( 'Pitches', 'pressylo' ),
				description: __(
					'Ideas for articles. An editor says yes or no.',
					'pressylo'
				),
				add: __( 'New pitch', 'pressylo' ),
				empty: __( 'No pitches', 'pressylo' ),
				emptyText: __(
					'Do you have an idea for an article? Send it here.',
					'pressylo'
				),
			}
		: {
				title: __( 'Assignments', 'pressylo' ),
				description: __( 'Who does what, and by when.', 'pressylo' ),
				add: __( 'New assignment', 'pressylo' ),
				empty: __( 'No assignments', 'pressylo' ),
				emptyText: __(
					'Work that editors give to people appears here.',
					'pressylo'
				),
			};
	return (
		<>
			<ListPage
				screen={ isPitch ? 'pitches' : 'assignments' }
				title={ texts.title }
				description={ texts.description }
				action={ listAssignments }
				fixedInput={ {
					filter: { kind: isPitch ? 'pitch' : 'assignment' },
				} }
				filters={ [
					{
						name: 'state',
						label: __( 'State', 'pressylo' ),
						choices: [
							{ value: 'open', label: __( 'Open', 'pressylo' ) },
							{
								value: 'closed',
								label: __( 'Finished', 'pressylo' ),
							},
						],
					},
					{
						name: 'is_own',
						label: __( 'Whose', 'pressylo' ),
						choices: [
							{ value: 'true', label: __( 'Mine', 'pressylo' ) },
						],
					},
					{
						name: 'section_id',
						label: __( 'Section', 'pressylo' ),
						choices: sections,
					},
					...( desks.length && ! isPitch
						? [
								{
									name: 'desk_id',
									label: __( 'Desk', 'pressylo' ),
									choices: desks,
								},
							]
						: [] ),
				] }
				actions={
					mayAdd && (
						<Button
							kind="main"
							icon={ Plus }
							onPress={ () => change( { new: '1' } ) }
						>
							{ texts.add }
						</Button>
					)
				}
				columns={ [
					{
						key: 'title',
						label: isPitch
							? __( 'Idea', 'pressylo' )
							: __( 'Assignment', 'pressylo' ),
						isTitle: true,
						render: ( item ) => (
							<button
								type="button"
								className="min-h-11 text-start font-semibold break-words hover:underline"
								onClick={ () =>
									change( { item: String( item.id ) } )
								}
							>
								{ item.title }
							</button>
						),
					},
					{
						key: 'status',
						label: __( 'State', 'pressylo' ),
						render: ( { status } ) => {
							const [ label, tone ] = getStatuses()[ status ]!;
							return <Badge tone={ tone }>{ label }</Badge>;
						},
					},
					{
						key: 'person',
						label: isPitch
							? _x( 'From', 'a person', 'pressylo' )
							: __( 'Person', 'pressylo' ),
						render: ( item ) =>
							isPitch
								? item.created_by_name
								: [ item.assignee_name, item.photographer_name ]
										.filter( Boolean )
										.join( ', ' ),
					},
					{
						key: 'section',
						label: __( 'Section', 'pressylo' ),
						render: ( { section_name: name } ) => name,
					},
					{
						key: 'due_at',
						label: __( 'Due', 'pressylo' ),
						render: ( item ) => (
							<span
								className={ joinClasses(
									isLate( item ) &&
										'font-semibold text-danger'
								) }
							>
								{ formatDateTime( item.due_at ) }
							</span>
						),
					},
				] }
				empty={ {
					icon: isPitch ? Lightbulb : ClipboardList,
					title: texts.empty,
					text: texts.emptyText,
				} }
			/>
			{ state.item && (
				<AssignmentDialog
					key={ state.item }
					id={ Number( state.item ) }
					isPitch={ isPitch }
					onClose={ () => change( { item: '' } ) }
				/>
			) }
			{ state.new && mayAdd && (
				<AssignmentForm
					purpose={ isPitch ? 'pitch' : 'create' }
					assignment={ null }
					onClose={ () => change( { new: '' } ) }
				/>
			) }
		</>
	);
}

export default function AssignmentsScreen() {
	return <AssignmentList isPitch={ false } />;
}
