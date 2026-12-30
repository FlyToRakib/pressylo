/**
 * The fields of an assignment or a pitch.
 */
import {
	ColleagueChoice,
	Form,
	type FormField,
	type Found,
	MediaDialog,
	MomentField,
	useDeskChoices,
	useSectionChoices,
} from '@pressylo/app';
import { Button, Dialog, IconButton, showMessage } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Paperclip, X } from 'lucide-react';
import { useState } from 'react';
import {
	acceptPitch,
	type Assignment,
	createAssignment,
	submitPitch,
	updateAssignment,
} from './assignment-actions';

/** "accept" says yes to a pitch, and may change it on the way. */
export type FormPurpose = 'create' | 'edit' | 'pitch' | 'accept';

const getTexts = (): Record<
	FormPurpose,
	{ title: string; button: string; done: string }
> => ( {
	create: {
		title: __( 'New assignment', 'pressylo' ),
		button: __( 'Give the assignment', 'pressylo' ),
		done: __( 'The person was told.', 'pressylo' ),
	},
	edit: {
		title: __( 'Change the assignment', 'pressylo' ),
		button: __( 'Save', 'pressylo' ),
		done: __( 'Saved.', 'pressylo' ),
	},
	pitch: {
		title: __( 'New pitch', 'pressylo' ),
		button: __( 'Send', 'pressylo' ),
		done: __( 'Your idea was sent.', 'pressylo' ),
	},
	accept: {
		title: __( 'Accept the pitch', 'pressylo' ),
		button: __( 'Accept', 'pressylo' ),
		done: __( 'The person was told.', 'pressylo' ),
	},
} );

const ACTIONS = {
	create: createAssignment,
	edit: updateAssignment,
	pitch: submitPitch,
	accept: acceptPitch,
};

const findPerson = ( id = 0, name = '' ): Found[] =>
	id ? [ { id, name } ] : [];

function Files( {
	files,
	onChange,
}: {
	files: Found[];
	onChange: ( files: Found[] ) => void;
} ) {
	const [ isOpen, setOpen ] = useState( false );
	return (
		<div
			role="group"
			aria-label={ __( 'Files', 'pressylo' ) }
			className="grid gap-1"
		>
			{ files.map( ( { id, name } ) => (
				<div key={ id } className="flex items-center gap-2">
					<Paperclip size={ 16 } aria-hidden />
					<span className="min-w-0 flex-1 truncate">{ name }</span>
					<IconButton
						icon={ X }
						label={ __( 'Remove', 'pressylo' ) }
						onPress={ () =>
							onChange(
								files.filter( ( file ) => file.id !== id )
							)
						}
					/>
				</div>
			) ) }
			<div>
				<Button icon={ Paperclip } onPress={ () => setOpen( true ) }>
					{ __( 'Add a file', 'pressylo' ) }
				</Button>
			</div>
			{ isOpen && (
				<MediaDialog
					title={ __( 'Add a file', 'pressylo' ) }
					type={ undefined }
					onClose={ () => setOpen( false ) }
					onChoose={ ( items ) => {
						setOpen( false );
						const known = files.map( ( { id } ) => id );
						onChange( [
							...files,
							...items
								.filter( ( { id } ) => ! known.includes( id ) )
								.map( ( { id, title } ) => ( {
									id,
									name: title,
								} ) ),
						] );
					} }
				/>
			) }
		</div>
	);
}

export function AssignmentForm( {
	purpose,
	assignment,
	day = null,
	onClose,
}: {
	purpose: FormPurpose;
	/** Null for a new one. */
	assignment: Assignment | null;
	/** When it is due at first, e.g. chosen in the calendar. */
	day?: string | null;
	onClose: () => void;
} ) {
	const sections = useSectionChoices();
	const desks = useDeskChoices();
	const none = { value: '0', label: __( 'None', 'pressylo' ) };
	const [ writer, setWriter ] = useState( () =>
		findPerson( assignment?.assignee_id, assignment?.assignee_name )
	);
	const [ photographer, setPhotographer ] = useState( () =>
		findPerson( assignment?.photographer_id, assignment?.photographer_name )
	);
	const [ files, setFiles ] = useState< Found[] >( () =>
		( assignment?.attachments ?? [] ).map( ( { id, title } ) => ( {
			id,
			name: title,
		} ) )
	);
	const isPitch = purpose === 'pitch';
	const texts = getTexts()[ purpose ];
	const person = (
		name: string,
		label: string,
		chosen: Found[],
		setChosen: ( people: Found[] ) => void
	): FormField => ( {
		name,
		label,
		kind: 'custom',
		render: ( { error, onChange } ) => (
			<ColleagueChoice
				label={ label }
				chosen={ chosen }
				error={ error }
				onChange={ ( people ) => {
					setChosen( people );
					onChange( String( people[ 0 ]?.id ?? 0 ) );
				} }
			/>
		),
	} );
	const fields: FormField[] = [
		{
			name: 'title',
			label: isPitch
				? __( 'Your idea in one line', 'pressylo' )
				: __( 'What is it about?', 'pressylo' ),
			kind: 'text',
			isRequired: true,
			maxLength: 300,
		},
		{
			name: 'brief',
			label: isPitch
				? __( 'Why readers should know it', 'pressylo' )
				: __( 'What is wanted', 'pressylo' ),
			kind: 'long_text',
			maxLength: 10000,
		},
		...( isPitch
			? []
			: [
					person(
						'assignee_id',
						__( 'Who writes it', 'pressylo' ),
						writer,
						setWriter
					),
				] ),
		{
			name: 'due_at',
			label: __( 'Due', 'pressylo' ),
			kind: 'custom',
			render: ( { value, error, onChange } ) => (
				<MomentField
					label={ __( 'Due', 'pressylo' ) }
					value={ value || null }
					error={ error }
					onChange={ ( moment ) => onChange( moment ?? '' ) }
				/>
			),
		},
		{
			name: 'section_id',
			label: __( 'Section', 'pressylo' ),
			kind: 'choice',
			choices: [ none, ...sections ],
			isHalf: desks.length > 0 && ! isPitch,
		},
		...( desks.length && ! isPitch
			? [
					{
						name: 'desk_id',
						label: __( 'Desk', 'pressylo' ),
						kind: 'choice' as const,
						choices: [ none, ...desks ],
						isHalf: true,
					},
				]
			: [] ),
		...( isPitch
			? []
			: [
					{
						...person(
							'photographer_id',
							__( 'Who takes the pictures', 'pressylo' ),
							photographer,
							setPhotographer
						),
						isExtra: ! photographer.length,
					},
				] ),
		{
			name: 'place_name',
			label: __( 'Place', 'pressylo' ),
			kind: 'text',
			maxLength: 200,
			isExtra: true,
		},
		{
			name: 'length_words',
			label: __( 'Length', 'pressylo' ),
			kind: 'number',
			unit: __( 'words', 'pressylo' ),
			minValue: 0,
			maxValue: 100000,
			help: __( '0 means as long as it needs.', 'pressylo' ),
			isExtra: true,
		},
	];
	return (
		<Dialog title={ texts.title } isOpen onClose={ onClose } isWide>
			<Form
				action={ ACTIONS[ purpose ] as typeof createAssignment }
				fields={ fields }
				values={ {
					title: assignment?.title ?? '',
					brief: assignment?.brief ?? '',
					assignee_id: String( assignment?.assignee_id ?? 0 ),
					photographer_id: String( assignment?.photographer_id ?? 0 ),
					due_at: assignment?.due_at ?? day ?? '',
					section_id: String( assignment?.section_id ?? 0 ),
					desk_id: String( assignment?.desk_id ?? 0 ),
					place_name: assignment?.place_name ?? '',
					length_words: assignment?.length_words ?? 0,
				} }
				{ ...( assignment && {
					fixedInput: {
						assignment_id: assignment.id,
						version: assignment.version,
					},
				} ) }
				prepare={ ( values ) => ( {
					...values,
					due_at: values.due_at || null,
					...Object.fromEntries(
						[
							'section_id',
							'desk_id',
							'assignee_id',
							'photographer_id',
						]
							.filter( ( name ) => name in values )
							.map( ( name ) => [
								name,
								Number( values[ name ] ),
							] )
					),
					attachment_ids: files.map( ( { id } ) => id ),
				} ) }
				hasOtherParts
				refreshes={ [ 'articles', 'workflow' ] }
				submitLabel={ texts.button }
				onCancel={ onClose }
				onFinished={ () => {
					showMessage( texts.done );
					onClose();
				} }
			>
				<Files files={ files } onChange={ setFiles } />
			</Form>
		</Dialog>
	);
}
