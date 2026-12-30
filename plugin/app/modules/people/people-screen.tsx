import { Form, ListPage, useListState } from '@pressylo/app';
import {
	ActionError,
	formatDate,
	getStart,
	type ListItem,
} from '@pressylo/data';
import {
	Avatar,
	Badge,
	Button,
	Dialog,
	showMessage,
	Switch,
} from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { UserPlus, UsersRound } from 'lucide-react';
import { useState } from 'react';
import { createPerson, listPeople } from './people-actions';
import { EMPTY_ROLE, RoleFields, writeRoles } from './role-fields';

type Person = ListItem< 'accounts.list_staff_accounts' >;

/** Names of the roles of a person. */
export const nameRoles = (
	person: Pick< Person, 'roles' | 'is_administrator' >
) => {
	const labels = getStart().role_labels;
	return [
		...( person.is_administrator
			? [ __( 'Administrator', 'pressylo' ) ]
			: [] ),
		...person.roles.map( ( { role } ) => labels[ role ] ?? role ),
	].join( ', ' );
};

function AddPersonDialog( { onClose }: { onClose: () => void } ) {
	const navigate = useNavigate();
	const [ roles, setRoles ] = useState( [ EMPTY_ROLE ] );
	const [ errors, setErrors ] = useState< Record< string, string > >( {} );
	const [ isInvited, setInvited ] = useState( true );
	return (
		<Dialog
			title={ __( 'Add a person', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			<Form
				action={ createPerson }
				fields={ [
					{
						name: 'display_name',
						label: __( 'Name', 'pressylo' ),
						kind: 'text',
						maxLength: 100,
						isRequired: true,
						isHalf: true,
					},
					{
						name: 'email',
						label: __( 'Email', 'pressylo' ),
						kind: 'email',
						maxLength: 100,
						isRequired: true,
						isHalf: true,
					},
				] }
				prepare={ ( values ) => ( {
					...values,
					roles: writeRoles( roles ),
					with_invitation: isInvited,
				} ) }
				onRefused={ ( error: ActionError ) => {
					setErrors( error.fields );
					return false;
				} }
				submitLabel={ __( 'Add', 'pressylo' ) }
				onCancel={ onClose }
				onFinished={ ( person ) => {
					showMessage(
						isInvited
							? __(
									'The person was added and gets an email.',
									'pressylo'
								)
							: __( 'The person was added.', 'pressylo' )
					);
					void navigate( { to: `/people/${ person.id }` } );
				} }
			>
				<RoleFields
					value={ roles }
					errors={ errors }
					onChange={ setRoles }
				/>
				<Switch isSelected={ isInvited } onChange={ setInvited }>
					{ __( 'Send the invitation now', 'pressylo' ) }
				</Switch>
			</Form>
		</Dialog>
	);
}

export default function PeopleScreen() {
	const { state, change } = useListState();
	return (
		<>
			<ListPage
				screen="people"
				title={ __( 'People', 'pressylo' ) }
				description={ __(
					'Everybody who works in the Newsroom.',
					'pressylo'
				) }
				action={ listPeople }
				searchLabel={ __( 'Search by name or email', 'pressylo' ) }
				filters={ [
					{
						name: 'role',
						label: __( 'Role', 'pressylo' ),
						choices: Object.entries( getStart().role_labels )
							.filter( ( [ key ] ) => key !== 'reader' )
							.map( ( [ value, label ] ) => ( {
								value,
								label,
							} ) ),
					},
					{
						name: 'status',
						label: __( 'State', 'pressylo' ),
						choices: [
							{
								value: 'active',
								label: __( 'Active', 'pressylo' ),
							},
							{
								value: 'suspended',
								label: __( 'Blocked', 'pressylo' ),
							},
						],
					},
				] }
				actions={
					<Button
						kind="main"
						icon={ UserPlus }
						onPress={ () => change( { new: '1' } ) }
					>
						{ __( 'Add a person', 'pressylo' ) }
					</Button>
				}
				columns={ [
					{
						key: 'name',
						label: __( 'Name', 'pressylo' ),
						isTitle: true,
						render: ( person ) => (
							<Link
								to={ `/people/${ person.id }` }
								className="flex min-h-11 items-center gap-3 font-semibold hover:underline md:min-h-0"
							>
								<Avatar name={ person.display_name } />
								{ person.display_name }
							</Link>
						),
					},
					{
						key: 'email',
						label: __( 'Email', 'pressylo' ),
						render: ( { email } ) => (
							<span className="break-all">{ email }</span>
						),
					},
					{
						key: 'roles',
						label: __( 'Roles', 'pressylo' ),
						render: nameRoles,
					},
					{
						key: 'status',
						label: __( 'State', 'pressylo' ),
						render: ( { status } ) =>
							status === 'active' ? (
								<Badge tone="success">
									{ __( 'Active', 'pressylo' ) }
								</Badge>
							) : (
								<Badge tone="danger">
									{ __( 'Blocked', 'pressylo' ) }
								</Badge>
							),
					},
					{
						key: 'created_at',
						label: __( 'Added', 'pressylo' ),
						isExtra: true,
						render: ( person ) => formatDate( person.created_at ),
					},
				] }
				empty={ {
					icon: UsersRound,
					title: __( 'Nobody is here yet', 'pressylo' ),
					text: __(
						'Add the people who write, edit and manage.',
						'pressylo'
					),
				} }
			/>
			{ state.new && (
				<AddPersonDialog onClose={ () => change( { new: '' } ) } />
			) }
		</>
	);
}
