/**
 * One news tip.
 */
import {
	ColleagueChoice,
	type Found,
	Loaded,
	Question,
	useOpened,
} from '@pressylo/app';
import {
	ActionError,
	can,
	formatDateTime,
	runAction,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Card,
	Dialog,
	getButtonClasses,
	Notice,
	PageHeader,
	showError,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { Link, useNavigate, useParams } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Download, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
	assignTip,
	deleteTip,
	getStates,
	getTip,
	getTipFile,
	makeAssignment,
	type Tip,
} from './tip-actions';

/** Nothing in it is opened by the browser, only saved. */
async function saveFile( tipId: number, number: number ) {
	const { name, content } = await runAction( getTipFile, {
		tip_id: tipId,
		number,
	} );
	const bytes = Uint8Array.from( window.atob( content ), ( sign ) =>
		sign.charCodeAt( 0 )
	);
	const url = URL.createObjectURL(
		new Blob( [ bytes ], { type: 'application/octet-stream' } )
	);
	const link = document.createElement( 'a' );
	link.href = url;
	link.download = name;
	link.click();
	URL.revokeObjectURL( url );
}

function PersonDialog( { tip, onClose }: { tip: Tip; onClose: () => void } ) {
	const [ chosen, setChosen ] = useState< Found[] >( [] );
	const assign = useChange( assignTip, { onFinished: onClose } );
	const errors =
		assign.error instanceof ActionError ? assign.error.fields : {};
	return (
		<Dialog
			title={ __( 'Who looks into it?', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ assign.error && ! errors.user_id && (
				<Notice tone="danger">{ assign.error.message }</Notice>
			) }
			<ColleagueChoice
				label={ __( 'Person', 'pressylo' ) }
				help={ __( 'Only people who may see news tips.', 'pressylo' ) }
				chosen={ chosen }
				error={ errors.user_id }
				onChange={ setChosen }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isDisabled={ ! chosen.length }
					isPending={ assign.isPending }
					onPress={ () =>
						assign.mutate( {
							tip_id: tip.id,
							version: tip.version,
							user_id: chosen[ 0 ]!.id,
						} )
					}
				>
					{ __( 'Save', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

function AssignmentDialog( {
	tip,
	onClose,
}: {
	tip: Tip;
	onClose: () => void;
} ) {
	const [ title, setTitle ] = useState( '' );
	const [ brief, setBrief ] = useState( '' );
	const [ chosen, setChosen ] = useState< Found[] >( [] );
	const make = useChange( makeAssignment, {
		onFinished: () => {
			showMessage( __( 'The assignment is made.', 'pressylo' ) );
			onClose();
		},
	} );
	const errors = make.error instanceof ActionError ? make.error.fields : {};
	return (
		<Dialog
			title={ __( 'Make an assignment', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<p className="text-muted">
				{ __(
					'More people see assignments than tips. Write nothing that could tell who the source is.',
					'pressylo'
				) }
			</p>
			{ make.error && (
				<Notice tone="danger">{ make.error.message }</Notice>
			) }
			<TextField
				label={ __( 'Title', 'pressylo' ) }
				value={ title }
				maxLength={ 300 }
				isRequired
				error={ errors.title }
				onChange={ setTitle }
			/>
			<TextField
				label={ __( 'What is to do?', 'pressylo' ) }
				value={ brief }
				rows={ 5 }
				maxLength={ 10000 }
				error={ errors.brief }
				onChange={ setBrief }
			/>
			<ColleagueChoice
				label={ __( 'Reporter', 'pressylo' ) }
				chosen={ chosen }
				error={ errors.assignee_id }
				onChange={ setChosen }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isDisabled={ ! title.trim() || ! chosen.length }
					isPending={ make.isPending }
					onPress={ () =>
						make.mutate( {
							tip_id: tip.id,
							version: tip.version,
							title,
							brief,
							assignee_id: chosen[ 0 ]!.id,
						} )
					}
				>
					{ __( 'Make', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

function TipView( { tip: current }: { tip: Tip } ) {
	const tip = useOpened( current );
	const navigate = useNavigate();
	const [ open, setOpen ] = useState<
		'person' | 'assignment' | 'delete' | null
	>( null );
	const close = () => setOpen( null );
	const remove = useChange( deleteTip, {
		onFinished: () => void navigate( { to: '/tips' } ),
	} );
	const state = getStates().find( ( { value } ) => value === tip.status )!;
	return (
		<>
			<PageHeader
				title={ tip.subject }
				description={ formatDateTime( tip.created_at ) }
				actions={
					<>
						<Button
							icon={ Trash2 }
							onPress={ () => setOpen( 'delete' ) }
						>
							{ __( 'Delete', 'pressylo' ) }
						</Button>
						<Button onPress={ () => setOpen( 'person' ) }>
							{ __( 'Give to somebody', 'pressylo' ) }
						</Button>
						{ ! tip.assignment_id &&
							can( 'manage_assignments' ) && (
								<Button
									kind="main"
									onPress={ () => setOpen( 'assignment' ) }
								>
									{ __( 'Make an assignment', 'pressylo' ) }
								</Button>
							) }
						{ tip.assignment_id > 0 && (
							<Link
								to={ `/assignments/${ tip.assignment_id }` }
								className={ getButtonClasses( 'normal' ) }
							>
								{ __( 'Open the assignment', 'pressylo' ) }
							</Link>
						) }
					</>
				}
			/>
			<p className="mb-4 flex flex-wrap items-center gap-3">
				<Badge tone={ state.tone }>{ state.label }</Badge>
				{ tip.assigned_name }
			</p>
			<div className="grid max-w-3xl gap-4">
				<Card title={ __( 'The tip', 'pressylo' ) }>
					<p className="wrap-anywhere whitespace-pre-line">
						{ tip.text }
					</p>
				</Card>
				<Card title={ __( 'How to reach the person', 'pressylo' ) }>
					<p className="wrap-anywhere">
						{ tip.contact ||
							__(
								'Not told. The tip is anonymous.',
								'pressylo'
							) }
					</p>
				</Card>
				{ tip.files.length > 0 && (
					<Card title={ __( 'Files', 'pressylo' ) }>
						<p className="mb-4 text-muted">
							{ __(
								'They come from a stranger and can be harmful. Open them only on a computer with protection.',
								'pressylo'
							) }
						</p>
						<ul className="grid gap-2">
							{ tip.files.map( ( { name }, number ) => (
								<li key={ number }>
									<Button
										icon={ Download }
										onPress={ () =>
											void saveFile(
												tip.id,
												number
											).catch( showError )
										}
									>
										{ name }
									</Button>
								</li>
							) ) }
						</ul>
					</Card>
				) }
			</div>
			{ open === 'person' && (
				<PersonDialog tip={ tip } onClose={ close } />
			) }
			{ open === 'assignment' && (
				<AssignmentDialog tip={ tip } onClose={ close } />
			) }
			{ open === 'delete' && (
				<Question
					title={ __( 'Delete this tip?', 'pressylo' ) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ close }
					onConfirm={ () => remove.mutate( { tip_id: tip.id } ) }
				>
					{ __(
						'Its files are deleted too. It cannot be brought back.',
						'pressylo'
					) }
				</Question>
			) }
		</>
	);
}

export default function TipScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const tip = useAction( getTip, { tip_id: id } );
	return (
		<Loaded questions={ [ tip ] }>
			{ () => <TipView key={ tip.data!.version } tip={ tip.data! } /> }
		</Loaded>
	);
}
