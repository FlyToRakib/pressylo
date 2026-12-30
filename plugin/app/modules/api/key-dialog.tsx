/**
 * Makes a key for a program.
 */
import { DateField, SeveralChoices, useSectionChoices } from '@pressylo/app';
import { ActionError, joinMoment, useChange } from '@pressylo/data';
import { ActionRow, Button, Dialog, Notice, TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { createApiKey, type KnownKeys } from './api-actions';
import { ShownOnce } from './shown-once';

export function KeyDialog( {
	known,
	onClose,
}: {
	known: KnownKeys;
	onClose: () => void;
} ) {
	const [ name, setName ] = useState( '' );
	const [ permissions, setPermissions ] = useState< string[] >( [] );
	const [ sections, setSections ] = useState< string[] >( [] );
	const [ addresses, setAddresses ] = useState( '' );
	const [ day, setDay ] = useState( '' );
	const choices = useSectionChoices();
	const create = useChange( createApiKey );
	const errors =
		create.error instanceof ActionError ? create.error.fields : {};
	return (
		<Dialog
			title={ __( 'New key', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ create.data ? (
				<ShownOnce
					label={ __( 'Key', 'pressylo' ) }
					value={ create.data.secret }
					onClose={ onClose }
				/>
			) : (
				<form
					className="grid gap-4"
					onSubmit={ ( event ) => {
						event.preventDefault();
						create.mutate( {
							name,
							permissions,
							section_ids: sections.map( Number ),
							allowed_addresses: addresses
								.split( /[\s,]+/ )
								.filter( Boolean ),
							expires_at: day ? joinMoment( day, '23:59' ) : null,
						} );
					} }
				>
					{ create.error && (
						<Notice tone="danger">{ create.error.message }</Notice>
					) }
					<TextField
						label={ __( 'For which program?', 'pressylo' ) }
						value={ name }
						maxLength={ 120 }
						error={ errors.name }
						isRequired
						onChange={ setName }
					/>
					<SeveralChoices
						label={ __( 'What may it do?', 'pressylo' ) }
						choices={ known.permissions.map(
							( { key, label } ) => ( { value: key, label } )
						) }
						value={ permissions }
						error={ errors.permissions }
						onChange={ setPermissions }
					/>
					{ choices.length > 0 && (
						<SeveralChoices
							label={ __(
								'Only in these sections. Nothing chosen: in all.',
								'pressylo'
							) }
							choices={ choices }
							value={ sections }
							error={ errors.section_ids }
							onChange={ setSections }
						/>
					) }
					<DateField
						label={ __( 'Last day', 'pressylo' ) }
						error={ errors.expires_at }
						value={ day }
						onChange={ setDay }
					/>
					<TextField
						label={ __( 'Only from these addresses', 'pressylo' ) }
						help={ __(
							'IP addresses of the server, e.g. 203.0.113.7. Empty: from everywhere.',
							'pressylo'
						) }
						value={ addresses }
						error={ errors.allowed_addresses }
						onChange={ setAddresses }
					/>
					<ActionRow>
						<Button onPress={ onClose }>
							{ __( 'Cancel', 'pressylo' ) }
						</Button>
						<Button
							type="submit"
							kind="main"
							isPending={ create.isPending }
							isDisabled={ permissions.length === 0 }
						>
							{ __( 'Make the key', 'pressylo' ) }
						</Button>
					</ActionRow>
				</form>
			) }
		</Dialog>
	);
}
