import { Loaded, Question } from '@pressylo/app';
import {
	ActionError,
	type ActionOutput,
	can,
	defineAction,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Card,
	Checkbox,
	Dialog,
	Notice,
	PageHeader,
	Row,
	SelectField,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { listRoles, type Role } from '../people/people-actions';

const createRole = defineAction( 'access.create_role', 'POST' );
const updateRole = defineAction( 'access.update_role', 'POST' );
const deleteRole = defineAction( 'access.delete_role', 'POST' );

type Permission =
	ActionOutput< 'access.list_roles' >[ 'permissions' ][ number ];
type Scope = 'all' | 'desk' | 'section' | 'own' | 'advertiser';

const getScopes = () => [
	{ value: 'all', label: __( 'The whole publication', 'pressylo' ) },
	{ value: 'desk', label: __( 'Some desks', 'pressylo' ) },
	{ value: 'section', label: __( 'Some sections', 'pressylo' ) },
	{ value: 'own', label: __( 'Only own work', 'pressylo' ) },
	{ value: 'advertiser', label: __( 'Some advertisers', 'pressylo' ) },
];

function DeleteQuestion( {
	role,
	roles,
	onClose,
}: {
	role: Role;
	roles: Role[];
	onClose: () => void;
} ) {
	const [ replacement, setReplacement ] = useState( '' );
	const remove = useChange( deleteRole, {
		refreshes: [ 'accounts' ],
		onFinished: () => {
			showMessage( __( 'The role was deleted.', 'pressylo' ) );
			onClose();
		},
	} );
	return (
		<Question
			title={ __( 'Delete this role?', 'pressylo' ) }
			confirmLabel={ __( 'Delete', 'pressylo' ) }
			isPending={ remove.isPending }
			error={ remove.error }
			onClose={ onClose }
			onConfirm={ () =>
				remove.mutate( {
					role: role.key,
					...( replacement && { replacement } ),
				} )
			}
		>
			<p className="mb-3">
				<b>{ role.label }</b>
			</p>
			<SelectField
				label={ __( 'People with this role get', 'pressylo' ) }
				choices={ [
					{ value: '', label: __( 'Nobody has it', 'pressylo' ) },
					...roles
						.filter(
							( { key, can_be_given: isPossible } ) =>
								isPossible && key !== role.key
						)
						.map( ( { key, label } ) => ( { value: key, label } ) ),
				] }
				value={ replacement }
				onChange={ setReplacement }
			/>
		</Question>
	);
}

/** Permissions below the names of their modules. */
function groupPermissions( permissions: Permission[] ) {
	const groups = new Map< string, Permission[] >();
	permissions.forEach( ( permission ) =>
		groups.set( permission.module_label, [
			...( groups.get( permission.module_label ) ?? [] ),
			permission,
		] )
	);
	return [ ...groups ];
}

interface Draft {
	/** Empty for a new one. */
	role: Role | null;
	label: string;
	scope: string;
	permissions: string[];
}

function RoleDialog( {
	draft,
	permissions,
	onCopy,
	onDelete,
	onClose,
}: {
	draft: Draft;
	permissions: Permission[];
	onCopy: () => void;
	onDelete: () => void;
	onClose: () => void;
} ) {
	const { role } = draft;
	const [ label, setLabel ] = useState( draft.label );
	const [ scope, setScope ] = useState( draft.scope );
	const [ chosen, setChosen ] = useState( draft.permissions );
	const canChange = can( 'manage_roles' ) && ( ! role || role.can_be_given );
	const options = {
		refreshes: [ 'accounts' ],
		onFinished: () => {
			showMessage( __( 'The role was saved.', 'pressylo' ) );
			onClose();
		},
	};
	const create = useChange( createRole, options );
	const update = useChange( updateRole, options );
	const { error, isPending } = role ? update : create;
	const fields = error instanceof ActionError ? error.fields : {};
	const save = () => {
		const input = {
			label,
			permissions: chosen,
			scope_type: scope as Scope,
		};
		if ( role ) {
			update.mutate( {
				...input,
				role: role.key,
				version: role.version,
			} );
		} else {
			create.mutate( input );
		}
	};
	return (
		<Dialog
			title={ role?.label ?? __( 'New role', 'pressylo' ) }
			kind="drawer"
			isOpen
			onClose={ onClose }
			footer={
				<ActionRow>
					{ role?.is_custom && canChange && (
						<Button kind="danger" onPress={ onDelete }>
							{ __( 'Delete', 'pressylo' ) }
						</Button>
					) }
					{ role && can( 'manage_roles' ) && (
						<Button onPress={ onCopy }>
							{ __( 'Copy', 'pressylo' ) }
						</Button>
					) }
					{ canChange && (
						<Button
							kind="main"
							isPending={ isPending }
							isDisabled={ ! label.trim() }
							onPress={ save }
						>
							{ __( 'Save', 'pressylo' ) }
						</Button>
					) }
				</ActionRow>
			}
		>
			{ error && <Notice tone="danger">{ error.message }</Notice> }
			{ ! canChange && (
				<Notice>
					{ __(
						'You can look at this role, but not change it.',
						'pressylo'
					) }
				</Notice>
			) }
			<TextField
				label={ __( 'Name', 'pressylo' ) }
				value={ label }
				onChange={ setLabel }
				error={ fields.label }
				maxLength={ 60 }
				isDisabled={ ! canChange }
				isRequired
			/>
			<SelectField
				label={ __( 'Usually valid for', 'pressylo' ) }
				choices={ getScopes() }
				value={ scope }
				onChange={ setScope }
				error={ fields.scope_type }
				isDisabled={ ! canChange }
			/>
			{ groupPermissions( permissions ).map( ( [ module, inside ] ) => (
				<fieldset key={ module }>
					<legend className="mb-1 text-[13px] font-semibold text-muted">
						{ module }
					</legend>
					{ inside.map( ( permission ) => (
						<Checkbox
							key={ permission.key }
							isSelected={ chosen.includes( permission.key ) }
							isDisabled={
								! canChange || ! can( permission.key )
							}
							onChange={ ( isOn ) =>
								setChosen(
									isOn
										? [ ...chosen, permission.key ]
										: chosen.filter(
												( key ) =>
													key !== permission.key
											)
								)
							}
						>
							{ permission.label }
						</Checkbox>
					) ) }
				</fieldset>
			) ) }
		</Dialog>
	);
}

export default function RolesScreen() {
	const list = useAction( listRoles, {} );
	const [ draft, setDraft ] = useState< Draft | null >( null );
	const [ deleting, setDeleting ] = useState< Role | null >( null );
	const open = ( role: Role ) =>
		setDraft( {
			role,
			label: role.label,
			scope: role.scope_type,
			permissions: role.permissions,
		} );
	return (
		<div className="mx-auto max-w-200">
			<PageHeader
				title={ __( 'Roles', 'pressylo' ) }
				description={ __(
					'A role says what somebody may see and do.',
					'pressylo'
				) }
				actions={
					can( 'manage_roles' ) && (
						<Button
							kind="main"
							icon={ Plus }
							onPress={ () =>
								setDraft( {
									role: null,
									label: '',
									scope: 'all',
									permissions: [ 'access_newsroom' ],
								} )
							}
						>
							{ __( 'New role', 'pressylo' ) }
						</Button>
					)
				}
			/>
			<Loaded questions={ [ list ] }>
				{ () => (
					<Card>
						{ list
							.data!.roles.filter(
								( { key } ) => key !== 'reader'
							)
							.map( ( role ) => (
								<Row
									key={ role.key }
									name={ role.label }
									title={
										<span className="inline-flex flex-wrap items-center gap-2">
											{ role.label }
											{ role.is_custom && (
												<Badge>
													{ __( 'Own', 'pressylo' ) }
												</Badge>
											) }
										</span>
									}
									end={
										<Button onPress={ () => open( role ) }>
											{ __( 'Open', 'pressylo' ) }
										</Button>
									}
								>
									{ sprintf(
										/* translators: %d: number of permissions. */
										_n(
											'%d permission',
											'%d permissions',
											role.permissions.length,
											'pressylo'
										),
										role.permissions.length
									) }
								</Row>
							) ) }
					</Card>
				) }
			</Loaded>
			{ draft && list.data && (
				<RoleDialog
					// A copy begins as a new form.
					key={ draft.role?.key ?? `new-${ draft.label }` }
					draft={ draft }
					permissions={ list.data.permissions }
					onClose={ () => setDraft( null ) }
					onDelete={ () => {
						setDeleting( draft.role );
						setDraft( null );
					} }
					onCopy={ () =>
						setDraft( {
							...draft,
							role: null,
							label: sprintf(
								/* translators: %s: name of a role. */
								__( '%s (copy)', 'pressylo' ),
								draft.label
							),
							permissions: draft.permissions.filter( can ),
						} )
					}
				/>
			) }
			{ deleting && list.data && (
				<DeleteQuestion
					role={ deleting }
					roles={ list.data.roles }
					onClose={ () => setDeleting( null ) }
				/>
			) }
		</div>
	);
}
