/**
 * Teams of the newsroom.
 */
import {
	type Found,
	Loaded,
	Question,
	SearchChoice,
	SeveralChoices,
	useListState,
	useSectionChoices,
} from '@pressylo/app';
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
	Button,
	Card,
	Dialog,
	EmptyState,
	Notice,
	PageHeader,
	Row,
	SelectField,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { LayoutPanelLeft, Plus } from 'lucide-react';
import { useState } from 'react';
import {
	createDesk,
	deleteDesk,
	listDesks,
	updateDesk,
} from './taxonomy-actions';

type Desk = ActionOutput< 'taxonomy.list_desks' >[ 'items' ][ number ];

const MOST_PEOPLE = 200;
const listPeople = defineAction( 'accounts.list_staff_accounts', 'GET' );
const listAuthors = defineAction( 'authors.list_author_profiles', 'GET' );

/** Not everybody who arranges desks may see the accounts. */
function usePeople( text: string ) {
	const isWanted = text.length > 1;
	const mayManage = can( 'manage_people' );
	const input = { filter: { search: text } };
	const people = useAction( listPeople, input, {
		isEnabled: isWanted && mayManage,
		keepsOld: true,
	} );
	const authors = useAction( listAuthors, input, {
		isEnabled: isWanted && ! mayManage,
		keepsOld: true,
	} );
	const { error, isFetching } = mayManage ? people : authors;
	const found: Found[] = mayManage
		? ( people.data?.items ?? [] ).map(
				( { id, display_name: name, email } ) => ( {
					id,
					name,
					note: email,
				} )
			)
		: ( authors.data?.items ?? [] )
				.filter( ( { user_id: id } ) => id > 0 )
				.map( ( { user_id: id, display_name: name } ) => ( {
					id,
					name,
				} ) );
	return { found, error, isSearching: isFetching };
}

function DeskDialog( {
	desk,
	onClose,
}: {
	desk: Desk | null;
	onClose: () => void;
} ) {
	const [ name, setName ] = useState( desk?.name ?? '' );
	const [ members, setMembers ] = useState< Found[] >( desk?.members ?? [] );
	const [ lead, setLead ] = useState( String( desk?.lead_user_id ?? 0 ) );
	const [ sections, setSections ] = useState(
		( desk?.section_ids ?? [] ).map( String )
	);
	const [ text, setText ] = useState( '' );
	const [ isDeleting, setDeleting ] = useState( false );
	const choices = useSectionChoices();
	const people = usePeople( text );
	const options = {
		onFinished: () => {
			showMessage( __( 'Saved.', 'pressylo' ) );
			onClose();
		},
	};
	const create = useChange( createDesk, options );
	const update = useChange( updateDesk, options );
	const remove = useChange( deleteDesk, { onFinished: onClose } );
	const error = create.error ?? update.error;
	const errors = error instanceof ActionError ? error.fields : {};
	const save = () => {
		const input = {
			name,
			lead_user_id: members.some( ( { id } ) => String( id ) === lead )
				? Number( lead )
				: 0,
			section_ids: sections.map( Number ),
			member_ids: members.map( ( { id } ) => id ),
		};
		if ( desk ) {
			update.mutate( {
				...input,
				desk_id: desk.id,
				version: desk.version,
			} );
		} else {
			create.mutate( input );
		}
	};
	if ( isDeleting && desk ) {
		return (
			<Question
				title={ __( 'Delete this desk?', 'pressylo' ) }
				confirmLabel={ __( 'Delete', 'pressylo' ) }
				isPending={ remove.isPending }
				error={ remove.error }
				onConfirm={ () => remove.mutate( { desk_id: desk.id } ) }
				onClose={ onClose }
			>
				{ __( 'Its people and articles stay.', 'pressylo' ) }
			</Question>
		);
	}
	return (
		<Dialog
			title={ desk?.name ?? __( 'New desk', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ error && ! Object.keys( errors ).length && (
				<Notice tone="danger">{ error.message }</Notice>
			) }
			<TextField
				label={ __( 'Name', 'pressylo' ) }
				value={ name }
				onChange={ setName }
				error={ errors.name }
				isRequired
				maxLength={ 100 }
			/>
			<SearchChoice
				label={ __( 'People', 'pressylo' ) }
				{ ...people }
				onSearch={ setText }
				chosen={ members }
				onChange={ setMembers }
				most={ MOST_PEOPLE }
			/>
			{ members.length > 0 && (
				<SelectField
					label={ __( 'Head of the desk', 'pressylo' ) }
					value={ lead }
					onChange={ setLead }
					error={ errors.lead_user_id }
					choices={ [
						{ value: '0', label: __( 'Nobody', 'pressylo' ) },
						...members.map( ( { id, name: person } ) => ( {
							value: String( id ),
							label: person,
						} ) ),
					] }
				/>
			) }
			<SeveralChoices
				label={ __( 'Sections it works for', 'pressylo' ) }
				choices={ choices }
				value={ sections }
				onChange={ setSections }
			/>
			<ActionRow>
				{ desk && (
					<Button
						kind="danger"
						className="sm:me-auto"
						onPress={ () => setDeleting( true ) }
					>
						{ __( 'Delete', 'pressylo' ) }
					</Button>
				) }
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ create.isPending || update.isPending }
					onPress={ save }
				>
					{ __( 'Save', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

export default function DesksScreen() {
	const list = useAction( listDesks, {} );
	const { state, change } = useListState();
	const [ opened, setOpened ] = useState< Desk | null >( null );
	const add = (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New desk', 'pressylo' ) }
		</Button>
	);
	return (
		<div className="mx-auto max-w-200">
			<PageHeader
				title={ __( 'Desks', 'pressylo' ) }
				description={ __(
					'Teams that work together. Roles can be limited to a desk.',
					'pressylo'
				) }
				actions={ add }
			/>
			<Loaded questions={ [ list ] }>
				{ () => (
					<Card>
						{ ! list.data!.items.length && (
							<EmptyState
								icon={ LayoutPanelLeft }
								title={ __( 'No desks yet', 'pressylo' ) }
							>
								{ __(
									'Small newspapers do not need any.',
									'pressylo'
								) }
							</EmptyState>
						) }
						{ list.data!.items.map( ( desk ) => (
							<Row
								key={ desk.id }
								name={ desk.name }
								title={ desk.name }
								end={
									<Button onPress={ () => setOpened( desk ) }>
										{ __( 'Open', 'pressylo' ) }
									</Button>
								}
							>
								{ desk.members
									.map( ( { name } ) => name )
									.join( ', ' ) ||
									__( 'Nobody yet', 'pressylo' ) }
							</Row>
						) ) }
					</Card>
				) }
			</Loaded>
			{ ( opened || state.new ) && (
				<DeskDialog
					desk={ opened }
					onClose={ () => {
						setOpened( null );
						change( { new: '' } );
					} }
				/>
			) }
		</div>
	);
}
