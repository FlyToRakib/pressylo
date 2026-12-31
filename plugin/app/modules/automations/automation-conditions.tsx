/**
 * Conditions: which articles an automation is for.
 */
import {
	type Found,
	SearchChoice,
	SeveralChoices,
	useSectionChoices,
} from '@pressylo/app';
import { defineAction, useAction } from '@pressylo/data';
import { Button, Card, IconButton, SelectField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
	getLanguages,
	getStages,
	getStoryFormats,
} from '../articles/article-names';
import type { Condition } from './automation-actions';
import { getConditionFields } from './automation-names';

const listTopics = defineAction( 'taxonomy.list_topics', 'GET' );
const listAuthors = defineAction( 'authors.list_author_profiles', 'GET' );

const MOST = 3;
const MOST_VALUES = 50;

interface ValueProps {
	label: string;
	value: string[];
	error: string | undefined;
	onChange: ( value: string[] ) => void;
}

const toIds = ( chosen: Found[] ) => chosen.map( ( { id } ) => String( id ) );

/** Keeps the names of what was just found, so nothing blinks. */
function useKnownNames( value: string[], saved: Found[] ) {
	const [ found, setFound ] = useState< Found[] >( [] );
	const chosen = value.map(
		( id ) =>
			[ ...found, ...saved ].find(
				( one ) => String( one.id ) === id
			) ?? {
				id: Number( id ),
				name: id,
			}
	);
	return [ chosen, setFound ] as const;
}

function TopicValues( { label, value, onChange }: ValueProps ) {
	const [ text, setText ] = useState( '' );
	const filter = ( input: object ) => ( { filter: input } );
	const saved = useAction(
		listTopics,
		filter( { ids: value.map( Number ) } ),
		{ isEnabled: value.length > 0, keepsOld: true }
	);
	const found = useAction( listTopics, filter( { search: text } ), {
		isEnabled: text.length > 1,
		keepsOld: true,
	} );
	const [ chosen, remember ] = useKnownNames(
		value,
		saved.data?.items ?? []
	);
	return (
		<SearchChoice
			label={ label }
			onSearch={ setText }
			found={ found.data?.items ?? [] }
			isSearching={ found.isFetching }
			error={ found.error }
			chosen={ chosen }
			most={ MOST_VALUES }
			onChange={ ( topics ) => {
				remember( topics );
				onChange( toIds( topics ) );
			} }
		/>
	);
}

const nameAuthors = (
	items: { id: number; display_name: string }[] | undefined
) => ( items ?? [] ).map( ( { id, display_name: name } ) => ( { id, name } ) );

function AuthorValues( { label, value, onChange }: ValueProps ) {
	const [ text, setText ] = useState( '' );
	const saved = useAction(
		listAuthors,
		{ filter: { ids: value.map( Number ) } },
		{ isEnabled: value.length > 0, keepsOld: true }
	);
	const found = useAction(
		listAuthors,
		{ filter: { search: text } },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	const [ chosen, remember ] = useKnownNames(
		value,
		nameAuthors( saved.data?.items )
	);
	return (
		<SearchChoice
			label={ label }
			onSearch={ setText }
			found={ nameAuthors( found.data?.items ) }
			isSearching={ found.isFetching }
			error={ found.error }
			chosen={ chosen }
			most={ MOST_VALUES }
			onChange={ ( authors ) => {
				remember( authors );
				onChange( toIds( authors ) );
			} }
		/>
	);
}

function SectionValues( props: ValueProps ) {
	return <SeveralChoices { ...props } choices={ useSectionChoices() } />;
}

function Values( {
	field,
	...props
}: ValueProps & Pick< Condition, 'field' > ) {
	switch ( field ) {
		case 'section':
			return <SectionValues { ...props } />;
		case 'topic':
			return <TopicValues { ...props } />;
		case 'author':
			return <AuthorValues { ...props } />;
		case 'format':
			return (
				<SeveralChoices { ...props } choices={ getStoryFormats() } />
			);
		case 'language':
			return <SeveralChoices { ...props } choices={ getLanguages() } />;
		case 'stage':
			return <SeveralChoices { ...props } choices={ getStages() } />;
		default:
			return (
				<SelectField
					label={ props.label }
					choices={ [
						{ value: 'yes', label: __( 'Yes', 'pressylo' ) },
						{ value: 'no', label: __( 'No', 'pressylo' ) },
					] }
					value={ props.value[ 0 ] ?? 'yes' }
					onChange={ ( value ) => props.onChange( [ value ] ) }
				/>
			);
	}
}

const createCondition = ( field: Condition[ 'field' ] ): Condition => ( {
	field,
	values: field.startsWith( 'is_' ) ? [ 'yes' ] : [],
} );

export function Conditions( {
	conditions,
	error,
	onChange,
}: {
	conditions: Condition[];
	error: string | undefined;
	onChange: ( conditions: Condition[] ) => void;
} ) {
	const fields = getConditionFields();
	const free = fields.filter(
		( { value } ) => ! conditions.some( ( { field } ) => field === value )
	);
	const change = ( place: number, condition: Condition ) =>
		onChange(
			conditions.map( ( old, index ) =>
				index === place ? condition : old
			)
		);
	return (
		<Card title={ __( 'Only for', 'pressylo' ) }>
			<div className="grid gap-4">
				<p className="text-muted">
					{ conditions.length
						? __( 'All of these must be right.', 'pressylo' )
						: __( 'It is for all articles.', 'pressylo' ) }
				</p>
				{ conditions.map( ( { field, values }, place ) => {
					const { label } = fields.find(
						( { value } ) => value === field
					)!;
					return (
						<div
							key={ field }
							className="grid gap-3 rounded-md border border-line p-3"
						>
							<div className="flex items-end gap-2">
								<SelectField
									className="grow"
									label={ __( 'What counts', 'pressylo' ) }
									choices={ fields.filter(
										( { value } ) =>
											value === field ||
											free.some(
												( one ) => one.value === value
											)
									) }
									value={ field }
									onChange={ ( value ) =>
										change(
											place,
											createCondition(
												value as Condition[ 'field' ]
											)
										)
									}
								/>
								<IconButton
									icon={ Trash2 }
									label={ __(
										'Remove this condition',
										'pressylo'
									) }
									onPress={ () =>
										onChange(
											conditions.filter(
												( _, index ) => index !== place
											)
										)
									}
								/>
							</div>
							<Values
								field={ field }
								label={ label }
								value={ values }
								error={
									error && ! values.length
										? __(
												'Please choose at least one.',
												'pressylo'
											)
										: undefined
								}
								onChange={ ( value ) =>
									change( place, { field, values: value } )
								}
							/>
						</div>
					);
				} ) }
				{ conditions.length < MOST && (
					<div>
						<Button
							icon={ Plus }
							onPress={ () =>
								onChange( [
									...conditions,
									createCondition( free[ 0 ]!.value ),
								] )
							}
						>
							{ __( 'Add a condition', 'pressylo' ) }
						</Button>
					</div>
				) }
			</div>
		</Card>
	);
}
