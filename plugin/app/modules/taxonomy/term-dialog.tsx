/**
 * Makes or changes a section or a topic.
 */
import {
	type Found,
	Form,
	Question,
	SearchChoice,
	useSectionChoices,
} from '@pressylo/app';
import { formatNumber, useAction, useChange } from '@pressylo/data';
import { Button, Dialog, Notice, SelectField, showMessage } from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
	createSection,
	createTopic,
	deleteSection,
	deleteTopic,
	listSections,
	listTopics,
	mergeTopics,
	type Term,
	updateSection,
	updateTopic,
} from './taxonomy-actions';

interface TermDialogProps {
	isSection: boolean;
	/** Null for a new one. */
	term: Term | null;
	onClose: () => void;
}

/** Articles of a section and of all sections in it. */
const countAddresses = ( all: Term[], id: number ): number =>
	( all.find( ( one ) => one.id === id )?.article_count ?? 0 ) +
	all
		.filter( ( { parent_id: parent } ) => parent === id )
		.reduce( ( sum, one ) => sum + countAddresses( all, one.id ), 0 );

export function TermDialog( { isSection, term, onClose }: TermDialogProps ) {
	const [ isDeleting, setDeleting ] = useState( false );
	const parents = useSectionChoices().filter(
		( { value } ) => value !== String( term?.id )
	);
	const moved = useAction( listSections, {}, { isEnabled: isSection } );
	const changed = term
		? countAddresses( moved.data?.items ?? [], term.id )
		: 0;
	const form = {
		values: {
			name: term?.name ?? '',
			slug: term?.slug ?? '',
			description: term?.description ?? '',
			...( isSection && { parent_id: String( term?.parent_id ?? 0 ) } ),
		},
		fields: [
			{
				name: 'name',
				label: __( 'Name', 'pressylo' ),
				kind: 'text' as const,
				isRequired: true,
				maxLength: 200,
			},
			...( isSection
				? [
						...( changed
							? [
									{
										name: 'moved',
										label: '',
										kind: 'custom' as const,
										isShown: (
											values: Record< string, unknown >
										) =>
											values.slug !== term?.slug ||
											values.parent_id !==
												String( term?.parent_id ),
										render: () => (
											<Notice>
												{ sprintf(
													/* translators: %s: number of articles. */
													_n(
														'The address of up to %s article changes. The old one leads to the new one.',
														'The addresses of up to %s articles change. The old ones lead to the new ones.',
														changed,
														'pressylo'
													),
													formatNumber( changed )
												) }
											</Notice>
										),
									},
								]
							: [] ),
						{
							name: 'parent_id',
							label: __( 'Belongs to', 'pressylo' ),
							help: __(
								'Two or three levels are enough. From the fourth on, addresses get long.',
								'pressylo'
							),
							kind: 'choice' as const,
							choices: [
								{
									value: '0',
									label: __(
										'Stands on its own',
										'pressylo'
									),
								},
								...parents,
							],
						},
					]
				: [] ),
			{
				name: 'description',
				label: __( 'Description', 'pressylo' ),
				kind: 'long_text' as const,
				help: __(
					'Readers and search engines see it at the top of the page.',
					'pressylo'
				),
				maxLength: 5000,
			},
			{
				name: 'slug',
				label: __( 'Word in the address', 'pressylo' ),
				kind: 'text' as const,
				isExtra: true,
				help: term
					? __(
							'Old addresses lead to the new one, but only change it when you must.',
							'pressylo'
						)
					: __( 'Empty: made from the name.', 'pressylo' ),
				maxLength: 200,
			},
		],
		prepare: ( {
			parent_id: parent,
			moved: _moved,
			...values
		}: Record< string, unknown > ) => ( {
			...values,
			...( isSection && { parent_id: Number( parent ) } ),
		} ),
		submitLabel: __( 'Save', 'pressylo' ),
		onCancel: onClose,
		onFinished: () => {
			showMessage( __( 'Saved.', 'pressylo' ) );
			onClose();
		},
	};
	if ( isDeleting && term ) {
		return isSection ? (
			<DeleteSection section={ term } onClose={ onClose } />
		) : (
			<DeleteTopic topic={ term } onClose={ onClose } />
		);
	}
	let title: string = isSection
		? __( 'New section', 'pressylo' )
		: __( 'New topic', 'pressylo' );
	if ( term ) {
		title = term.name;
	}
	return (
		<Dialog title={ title } isOpen onClose={ onClose }>
			{ term ? (
				<Form
					{ ...form }
					action={ isSection ? updateSection : updateTopic }
					fixedInput={ {
						[ isSection ? 'section_id' : 'topic_id' ]: term.id,
					} }
				/>
			) : (
				<Form
					{ ...form }
					action={ isSection ? createSection : createTopic }
				/>
			) }
			{ term && ! term.is_default && (
				<div className="border-t border-line pt-3">
					<Button
						kind="danger"
						icon={ Trash2 }
						onPress={ () => setDeleting( true ) }
					>
						{ __( 'Delete', 'pressylo' ) }
					</Button>
				</div>
			) }
		</Dialog>
	);
}

const tellStarted = () =>
	showMessage(
		__( 'The articles are moving. This can take some minutes.', 'pressylo' )
	);

function DeleteSection( {
	section,
	onClose,
}: {
	section: Term;
	onClose: () => void;
} ) {
	const choices = useSectionChoices().filter(
		( { value } ) => value !== String( section.id )
	);
	const [ chosen, setChosen ] = useState( '' );
	const remove = useChange( deleteSection, {
		refreshes: [ 'articles' ],
		onFinished: () => {
			tellStarted();
			onClose();
		},
	} );
	const replacement = chosen || choices[ 0 ]?.value || '';
	return (
		<Question
			title={ __( 'Delete this section?', 'pressylo' ) }
			confirmLabel={ __( 'Delete', 'pressylo' ) }
			isPending={ remove.isPending }
			error={ remove.error }
			onConfirm={ () =>
				remove.mutate( {
					section_id: section.id,
					replacement_id: Number( replacement ),
				} )
			}
			onClose={ onClose }
		>
			<SelectField
				label={ __( 'Its articles go to', 'pressylo' ) }
				choices={ choices }
				value={ replacement }
				onChange={ setChosen }
			/>
		</Question>
	);
}

/** Topics can go away, or become one with another topic. */
function DeleteTopic( {
	topic,
	onClose,
}: {
	topic: Term;
	onClose: () => void;
} ) {
	const [ text, setText ] = useState( '' );
	const [ chosen, setChosen ] = useState< Found[] >( [] );
	const found = useAction(
		listTopics,
		{ filter: { search: text } },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	const finish = () => {
		tellStarted();
		onClose();
	};
	const options = { refreshes: [ 'articles' ], onFinished: finish };
	const remove = useChange( deleteTopic, options );
	const merge = useChange( mergeTopics, options );
	const [ target ] = chosen;
	return (
		<Question
			title={ __( 'Delete this topic?', 'pressylo' ) }
			confirmLabel={ __( 'Delete', 'pressylo' ) }
			isPending={ remove.isPending || merge.isPending }
			error={ remove.error ?? merge.error }
			onConfirm={ () =>
				target
					? merge.mutate( {
							topic_ids: [ topic.id ],
							replacement_id: target.id,
						} )
					: remove.mutate( { topic_id: topic.id } )
			}
			onClose={ onClose }
		>
			<SearchChoice
				label={ __(
					'Its articles get this topic instead',
					'pressylo'
				) }
				help={ __(
					'Leave it empty when no other topic fits.',
					'pressylo'
				) }
				onSearch={ setText }
				found={ ( found.data?.items ?? [] ).filter(
					( { id } ) => id !== topic.id
				) }
				isSearching={ found.isFetching }
				error={ found.error }
				chosen={ chosen }
				onChange={ setChosen }
			/>
		</Question>
	);
}
