/**
 * All special coverage.
 */
import { ListPage, useListState } from '@pressylo/app';
import { ActionError, formatDateTime, useChange } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Dialog,
	Notice,
	TextField,
} from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Layers, Plus } from 'lucide-react';
import { useState } from 'react';
import { createPackage, listPackages } from './coverage-actions';
import { getStates } from './coverage-names';

function NewPackage( { onClose }: { onClose: () => void } ) {
	const [ title, setTitle ] = useState( '' );
	const navigate = useNavigate();
	const create = useChange( createPackage, {
		onFinished: ( { id } ) => void navigate( { to: `/coverage/${ id }` } ),
	} );
	const fields =
		create.error instanceof ActionError ? create.error.fields : {};
	return (
		<Dialog
			title={ __( 'New special coverage', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					create.mutate( { title } );
				} }
			>
				{ create.error && ! fields.title && (
					<Notice tone="danger">{ create.error.message }</Notice>
				) }
				<TextField
					label={ __( 'Name', 'pressylo' ) }
					help={ __( 'For example “Election 2027”.', 'pressylo' ) }
					value={ title }
					maxLength={ 160 }
					error={ fields.title }
					isRequired
					autoFocus
					onChange={ setTitle }
				/>
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						type="submit"
						kind="main"
						isPending={ create.isPending }
					>
						{ __( 'Create', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Dialog>
	);
}

export default function CoverageScreen() {
	const { state, change } = useListState();
	const add = (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New special coverage', 'pressylo' ) }
		</Button>
	);
	return (
		<ListPage
			screen="coverage"
			title={ __( 'Special coverage', 'pressylo' ) }
			description={ __(
				'All articles about one event on one page, in the order you choose.',
				'pressylo'
			) }
			action={ listPackages }
			actions={ add }
			searchLabel={ __( 'Search special coverage', 'pressylo' ) }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getStates().map( ( { value, label } ) => ( {
						value,
						label,
					} ) ),
				},
			] }
			columns={ [
				{
					key: 'title',
					label: __( 'Name', 'pressylo' ),
					isTitle: true,
					render: ( { id, title } ) => (
						<Link
							to={ `/coverage/${ id }` }
							className="inline-flex min-h-11 items-center font-semibold break-words hover:underline"
						>
							{ title }
						</Link>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => {
						const found = getStates().find(
							( { value } ) => value === status
						);
						return (
							<Badge tone={ found?.tone ?? 'neutral' }>
								{ found?.label }
							</Badge>
						);
					},
				},
				{
					key: 'article_count',
					label: __( 'Articles', 'pressylo' ),
					isNumber: true,
					render: ( { article_count: count } ) => count,
				},
				{
					key: 'published_at',
					label: __( 'Published', 'pressylo' ),
					render: ( { published_at: moment } ) =>
						moment ? formatDateTime( moment ) : '–',
				},
			] }
			empty={ {
				icon: Layers,
				title: __( 'No special coverage', 'pressylo' ),
				text: __(
					'An election, a budget, a tournament: give readers one place for everything about it.',
					'pressylo'
				),
				action: add,
			} }
		>
			{ state.new && (
				<NewPackage onClose={ () => change( { new: '' } ) } />
			) }
		</ListPage>
	);
}
