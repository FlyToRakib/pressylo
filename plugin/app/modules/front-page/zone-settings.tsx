/**
 * Everything about one zone, in a drawer beside the page.
 */
import { useSectionChoices } from '@pressylo/app';
import { defineAction, useAction } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	NumberField,
	SelectField,
	Switch,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import type { Zone } from './planner-actions';
import { nameFillMode, nameLook } from './zone-names';

const listCoverage = defineAction( 'coverage.list_coverage_packages', 'GET' );

export function ZoneSettings( {
	zone,
	isPending,
	onSave,
	onClose,
}: {
	zone: Zone;
	isPending: boolean;
	onSave: ( zone: Zone ) => void;
	onClose: () => void;
} ) {
	const [ values, setValues ] = useState( zone );
	const change = ( changes: Partial< Zone > ) =>
		setValues( { ...values, ...changes } );
	const sections = useSectionChoices();
	const takesCoverage = zone.fill_modes.includes( 'coverage' );
	const coverage = useAction(
		listCoverage,
		{ filter: { status: 'published' } },
		{ isEnabled: takesCoverage }
	);
	return (
		<Dialog title={ zone.label } kind="drawer" isOpen onClose={ onClose }>
			<TextField
				label={ __( 'Heading', 'pressylo' ) }
				help={ sprintf(
					/* translators: %s: name of a block. */
					__( 'Empty: “%s”.', 'pressylo' ),
					zone.shown_section || zone.label
				) }
				value={ values.name }
				maxLength={ 80 }
				onChange={ ( name ) => change( { name } ) }
			/>
			{ zone.fill_modes.length > 1 && (
				<SelectField
					label={ __( 'Articles', 'pressylo' ) }
					value={ values.fill_mode }
					choices={ zone.fill_modes.map( ( mode ) => ( {
						value: mode,
						label: nameFillMode( mode ),
					} ) ) }
					onChange={ ( mode ) => change( { fill_mode: mode } ) }
				/>
			) }
			{ zone.takes_section && (
				<SelectField
					label={ __( 'Section', 'pressylo' ) }
					value={ String( values.section_id ) }
					choices={ [
						{
							value: '0',
							label: __(
								'The largest that is still free',
								'pressylo'
							),
						},
						...sections,
					] }
					onChange={ ( id ) =>
						change( { section_id: Number( id ) } )
					}
				/>
			) }
			{ takesCoverage && (
				<SelectField
					label={ __( 'Special coverage', 'pressylo' ) }
					value={ String( values.coverage_id ) }
					choices={ [
						{ value: '0', label: __( 'The newest', 'pressylo' ) },
						...( coverage.data?.items ?? [] ).map(
							( { id, title } ) => ( {
								value: String( id ),
								label: title,
							} )
						),
					] }
					onChange={ ( id ) =>
						change( { coverage_id: Number( id ) } )
					}
				/>
			) }
			{ zone.looks.length > 1 && (
				<SelectField
					label={ __( 'Look', 'pressylo' ) }
					value={ values.look }
					choices={ zone.looks.map( ( look ) => ( {
						value: look,
						label: nameLook( look ),
					} ) ) }
					onChange={ ( look ) => change( { look } ) }
				/>
			) }
			{ zone.max > 1 && (
				<NumberField
					label={ __( 'How many articles', 'pressylo' ) }
					value={ values.count }
					minValue={ Math.max( 1, zone.min ) }
					maxValue={ zone.max }
					onChange={ ( count ) => change( { count } ) }
				/>
			) }
			{ zone.max > 0 && (
				<Switch
					isSelected={ values.allows_repeats }
					onChange={ ( isAllowed ) =>
						change( { allows_repeats: isAllowed } )
					}
				>
					{ __(
						'Articles may also stand in another block',
						'pressylo'
					) }
				</Switch>
			) }
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ isPending }
					onPress={ () => onSave( values ) }
				>
					{ __( 'Save', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
