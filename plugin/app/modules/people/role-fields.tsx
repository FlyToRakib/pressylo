/**
 * Which roles somebody has, for what, and until when.
 */
import {
	DateField,
	SeveralChoices,
	useDeskChoices,
	useSectionChoices,
} from '@pressylo/app';
import { useAction } from '@pressylo/data';
import {
	Button,
	IconButton,
	Notice,
	SelectField,
	Skeleton,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Plus, Trash2 } from 'lucide-react';
import { type AssignedRole, listRoles, type Role } from './people-actions';

const MOST_ROLES = 5;

/** What the form holds. The day is one at the publication. */
export interface ChosenRole {
	role: string;
	scope_type: string;
	scope_ids: number[];
	ends_at: string;
}

export const EMPTY_ROLE: ChosenRole = {
	role: '',
	scope_type: 'all',
	scope_ids: [],
	ends_at: '',
};

export const readRoles = ( roles: AssignedRole[] ): ChosenRole[] =>
	roles.map( ( { ends_at: end, ...role } ) => ( {
		...role,
		ends_at: end?.slice( 0, 10 ) ?? '',
	} ) );

/** As the server wants it. */
export const writeRoles = ( roles: ChosenRole[] ) =>
	roles
		.filter( ( { role } ) => role )
		.map( ( { ends_at: end, scope_type: scope, ...role } ) => ( {
			...role,
			scope_type: scope as 'all' | 'own' | 'section' | 'desk',
			ends_at: end || null,
		} ) );

export function RoleFields( {
	value,
	errors,
	onChange,
}: {
	value: ChosenRole[];
	/** By path, e.g. "roles.0.role". */
	errors: Record< string, string >;
	onChange: ( roles: ChosenRole[] ) => void;
} ) {
	const { data, error } = useAction( listRoles, {} );
	const sections = useSectionChoices();
	const desks = useDeskChoices();
	if ( error ) {
		return <Notice tone="danger">{ error.message }</Notice>;
	}
	if ( ! data ) {
		return <Skeleton lines={ 2 } />;
	}
	const change = ( place: number, changes: Partial< ChosenRole > ) =>
		onChange(
			value.map( ( role, other ) =>
				other === place ? { ...role, ...changes } : role
			)
		);
	const getChoices = ( current: string ) =>
		data.roles
			.filter(
				( { key, can_be_given: isPossible } ) =>
					key === current ||
					( isPossible &&
						! value.some( ( { role } ) => role === key ) )
			)
			.map( ( { key, label } ) => ( { value: key, label } ) );
	const scopes = [
		{
			value: 'all',
			label: __( 'The whole publication', 'pressylo' ),
		},
		{ value: 'own', label: __( 'Only own work', 'pressylo' ) },
		{ value: 'section', label: __( 'Only some sections', 'pressylo' ) },
		...( desks.length
			? [
					{
						value: 'desk',
						label: __( 'Only some desks', 'pressylo' ),
					},
				]
			: [] ),
	];
	/** Its usual limit, when it can be chosen here. */
	const getScope = ( role: Role | undefined ) =>
		role?.scope_type === 'desk' && ! desks.length
			? 'all'
			: ( role?.scope_type ?? 'all' );
	return (
		<div className="grid gap-3">
			{ value.map( ( role, place ) => (
				<div
					key={ place }
					role="group"
					aria-label={ sprintf(
						/* translators: %d: number, e.g. "Role 1". */
						__( 'Role %d', 'pressylo' ),
						place + 1
					) }
					className="grid items-start gap-3 rounded-md border border-line p-3 sm:grid-cols-2"
				>
					<div className="flex items-end gap-2 sm:col-span-2">
						<SelectField
							label={ __( 'Role', 'pressylo' ) }
							choices={ [
								{
									value: '',
									label: __( 'Please choose', 'pressylo' ),
								},
								...getChoices( role.role ),
							] }
							value={ role.role }
							error={ errors[ `roles.${ place }.role` ] }
							onChange={ ( key ) =>
								change( place, {
									role: key,
									scope_ids: [],
									scope_type: getScope(
										data.roles.find(
											( one ) => one.key === key
										)
									),
								} )
							}
							className="flex-1"
						/>
						{ value.length > 1 && (
							<IconButton
								icon={ Trash2 }
								label={ __( 'Remove this role', 'pressylo' ) }
								onPress={ () =>
									onChange(
										value.filter(
											( _, other ) => other !== place
										)
									)
								}
							/>
						) }
					</div>
					<SelectField
						label={ __( 'Valid for', 'pressylo' ) }
						choices={ scopes }
						value={ role.scope_type }
						onChange={ ( scope ) =>
							change( place, {
								scope_type: scope,
								scope_ids: [],
							} )
						}
					/>
					<DateField
						label={ __( 'Last day, if it ends', 'pressylo' ) }
						value={ role.ends_at }
						error={ errors[ `roles.${ place }.ends_at` ] }
						onChange={ ( day ) =>
							change( place, { ends_at: day } )
						}
					/>
					{ [ 'section', 'desk' ].includes( role.scope_type ) && (
						<div className="sm:col-span-2">
							<SeveralChoices
								label={
									role.scope_type === 'desk'
										? __( 'Desks', 'pressylo' )
										: __( 'Sections', 'pressylo' )
								}
								choices={
									role.scope_type === 'desk'
										? desks
										: sections
								}
								value={ role.scope_ids.map( String ) }
								error={ errors[ `roles.${ place }.scope_ids` ] }
								onChange={ ( ids ) =>
									change( place, {
										scope_ids: ids.map( Number ),
									} )
								}
							/>
						</div>
					) }
				</div>
			) ) }
			{ value.length < MOST_ROLES && (
				<div>
					<Button
						kind="quiet"
						icon={ Plus }
						onPress={ () => onChange( [ ...value, EMPTY_ROLE ] ) }
					>
						{ __( 'Another role', 'pressylo' ) }
					</Button>
				</div>
			) }
		</div>
	);
}
