/**
 * What an automation does, one step after the other.
 */
import { ColleagueChoice, type Found } from '@pressylo/app';
import {
	Button,
	Card,
	IconButton,
	Notice,
	SelectField,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { Step, StepField, StepKind } from './automation-actions';
import { createStep } from './automation-names';

const MOST = 5;
const MOST_PEOPLE = 50;

function StepValue( {
	field,
	value,
	people,
	error,
	onChange,
}: {
	field: StepField;
	value: string;
	people: Found[];
	error: string | undefined;
	onChange: ( value: string ) => void;
} ) {
	const [ found, setFound ] = useState< Found[] >( [] );
	const { label, help, kind, choices, is_required: isRequired } = field;
	if ( kind === 'people' || kind === 'person' ) {
		return (
			<ColleagueChoice
				label={ label }
				{ ...( help && { help } ) }
				most={ kind === 'person' ? 1 : MOST_PEOPLE }
				error={ error }
				chosen={ value
					.split( ',' )
					.filter( Boolean )
					.map(
						( id ) =>
							[ ...found, ...people ].find(
								( one ) => String( one.id ) === id
							) ?? { id: Number( id ), name: id }
					) }
				onChange={ ( chosen ) => {
					setFound( chosen );
					onChange( chosen.map( ( { id } ) => id ).join( ',' ) );
				} }
			/>
		);
	}
	if ( kind === 'choice' ) {
		return (
			<SelectField
				label={ label }
				help={ help }
				error={ error }
				choices={ choices }
				value={ value }
				onChange={ onChange }
			/>
		);
	}
	return (
		<TextField
			label={ label }
			help={ help }
			error={ error }
			isRequired={ isRequired }
			value={ value }
			maxLength={ 2000 }
			{ ...( kind === 'long_text' && { rows: 3 } ) }
			onChange={ onChange }
		/>
	);
}

export function Steps( {
	steps,
	kinds,
	people,
	errors,
	onChange,
}: {
	steps: Step[];
	kinds: StepKind[];
	people: Found[];
	errors: Record< string, string >;
	onChange: ( steps: Step[] ) => void;
} ) {
	const change = ( place: number, step: Step ) =>
		onChange(
			steps.map( ( old, index ) => ( index === place ? step : old ) )
		);
	const choices = kinds.map( ( { step, label } ) => ( {
		value: step,
		label,
	} ) );
	return (
		<Card title={ __( 'Then do this', 'pressylo' ) }>
			<ol className="grid gap-4">
				{ steps.map( ( { step, settings }, place ) => {
					const kind = kinds.find( ( one ) => one.step === step );
					const path = `steps.${ place }`;
					return (
						// Steps have no name of their own.
						<li
							key={ place }
							className="grid gap-3 rounded-md border border-line p-3"
						>
							<div className="flex items-end gap-2">
								<SelectField
									className="grow"
									label={ sprintf(
										/* translators: %d: number of the step. */
										__( 'Step %d', 'pressylo' ),
										place + 1
									) }
									choices={
										kind
											? choices
											: [
													...choices,
													{
														value: step,
														label: step,
													},
												]
									}
									value={ step }
									onChange={ ( value ) => {
										const next = kinds.find(
											( one ) => one.step === value
										);
										if ( next ) {
											change( place, createStep( next ) );
										}
									} }
								/>
								{ steps.length > 1 && (
									<IconButton
										icon={ Trash2 }
										label={ sprintf(
											/* translators: %d: number of the step. */
											__( 'Remove step %d', 'pressylo' ),
											place + 1
										) }
										onPress={ () =>
											onChange(
												steps.filter(
													( _, index ) =>
														index !== place
												)
											)
										}
									/>
								) }
							</div>
							{ errors[ path ] && (
								<Notice tone="danger">
									{ errors[ path ] }
								</Notice>
							) }
							{ ! kind && (
								<Notice tone="warning">
									{ __(
										'The module of this step is switched off.',
										'pressylo'
									) }
								</Notice>
							) }
							{ kind?.fields.map( ( field ) => (
								<StepValue
									key={ `${ step }-${ field.name }` }
									field={ field }
									people={ people }
									value={
										settings.find(
											( { name } ) => name === field.name
										)?.value ?? ''
									}
									error={
										errors[ `${ path }.${ field.name }` ]
									}
									onChange={ ( value ) =>
										change( place, {
											step,
											settings: [
												...settings.filter(
													( { name } ) =>
														name !== field.name
												),
												{ name: field.name, value },
											],
										} )
									}
								/>
							) ) }
						</li>
					);
				} ) }
			</ol>
			{ steps.length < MOST && (
				<Button
					className="mt-4"
					icon={ Plus }
					onPress={ () =>
						onChange( [ ...steps, createStep( kinds[ 0 ]! ) ] )
					}
				>
					{ __( 'Add a step', 'pressylo' ) }
				</Button>
			) }
		</Card>
	);
}
