/**
 * Named filters of a list.
 */
import { can, defineAction, useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Checkbox,
	Dialog,
	IconButton,
	Menu,
	Notice,
	Row,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Bookmark, Trash2 } from 'lucide-react';
import { useState } from 'react';

const listViews = defineAction( 'platform.list_saved_views', 'GET' );
const createView = defineAction( 'platform.save_view', 'POST' );
const deleteView = defineAction( 'platform.delete_saved_view', 'POST' );

interface SavedViewsProps {
	screen: string;
	settings: Record< string, string >;
	onChoose: ( settings: Record< string, string > ) => void;
}

function SaveViewDialog( {
	screen,
	settings,
	onClose,
}: Omit< SavedViewsProps, 'onChoose' > & { onClose: () => void } ) {
	const [ name, setName ] = useState( '' );
	const [ isShared, setShared ] = useState( false );
	const create = useChange( createView, {
		onFinished: () => {
			showMessage( __( 'The view was saved.', 'pressylo' ) );
			onClose();
		},
	} );
	return (
		<Dialog
			title={ __( 'Save this view', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					create.mutate( {
						screen,
						name,
						filters: settings,
						is_shared: isShared,
					} );
				} }
			>
				{ create.error && (
					<Notice tone="danger">{ create.error.message }</Notice>
				) }
				<TextField
					label={ __( 'Name', 'pressylo' ) }
					value={ name }
					onChange={ setName }
					maxLength={ 100 }
					isRequired
					autoFocus
				/>
				{ can( 'manage_settings' ) && (
					<Checkbox isSelected={ isShared } onChange={ setShared }>
						{ __( 'Everybody can use it', 'pressylo' ) }
					</Checkbox>
				) }
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						kind="main"
						type="submit"
						isDisabled={ ! name.trim() }
						isPending={ create.isPending }
					>
						{ __( 'Save', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Dialog>
	);
}

export function SavedViews( { screen, settings, onChoose }: SavedViewsProps ) {
	const [ opened, setOpened ] = useState< 'save' | 'manage' | null >( null );
	const views = useAction( listViews, { screen } ).data?.items ?? [];
	const remove = useChange( deleteView );
	const own = views.filter( ( view ) => view.is_own );
	return (
		<>
			<Menu
				label={ __( 'Saved views', 'pressylo' ) }
				trigger={
					<Button icon={ Bookmark }>
						{ __( 'Views', 'pressylo' ) }
					</Button>
				}
				items={ [
					...views.map( ( view ) => ( {
						key: `view-${ view.id }`,
						label: view.name,
						onSelect: () => onChoose( view.filters ),
					} ) ),
					{
						key: 'save',
						label: __( 'Save this view', 'pressylo' ),
						startsGroup: views.length > 0,
						onSelect: () => setOpened( 'save' ),
					},
					...( own.length
						? [
								{
									key: 'manage',
									label: __( 'Delete views', 'pressylo' ),
									onSelect: () => setOpened( 'manage' ),
								},
							]
						: [] ),
				] }
			/>
			{ opened === 'save' && (
				<SaveViewDialog
					screen={ screen }
					settings={ settings }
					onClose={ () => setOpened( null ) }
				/>
			) }
			<Dialog
				title={ __( 'Your saved views', 'pressylo' ) }
				isOpen={ opened === 'manage' && own.length > 0 }
				onClose={ () => setOpened( null ) }
			>
				<div>
					{ own.map( ( view ) => (
						<Row
							key={ view.id }
							title={ view.name }
							end={
								<IconButton
									icon={ Trash2 }
									label={ __( 'Delete', 'pressylo' ) }
									onPress={ () =>
										remove.mutate( { id: view.id } )
									}
								/>
							}
						/>
					) ) }
				</div>
			</Dialog>
		</>
	);
}
