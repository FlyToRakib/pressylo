/**
 * Notices of the newspaper and of readers.
 */
import {
	Form,
	type FormField,
	ListPage,
	Question,
	useListState,
	WebsiteLink,
} from '@pressylo/app';
import { formatDate, getToday, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	Dialog,
	Notice,
	showError,
	showMessage,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Plus, Tag } from 'lucide-react';
import { useState } from 'react';
import {
	approveClassified,
	type Classified,
	createClassified,
	endClassified,
	listClassifieds,
	updateClassified,
} from './classified-actions';
import { getCategories, getStates } from './classified-names';

const DAYS = 30;

function getLastDay() {
	const day = new Date( `${ getToday() }T12:00:00Z` );
	day.setUTCDate( day.getUTCDate() + DAYS );
	return day.toISOString().slice( 0, 10 );
}

const getFields = (): FormField[] => [
	{
		name: 'category',
		label: __( 'Kind', 'pressylo' ),
		kind: 'choice',
		choices: getCategories(),
		isHalf: true,
	},
	{
		name: 'price_text',
		label: __( 'Price or salary', 'pressylo' ),
		kind: 'text',
		maxLength: 80,
		isHalf: true,
	},
	{
		name: 'title',
		label: __( 'Title', 'pressylo' ),
		kind: 'text',
		maxLength: 160,
		isRequired: true,
	},
	{
		name: 'body',
		label: __( 'Text', 'pressylo' ),
		kind: 'long_text',
		maxLength: 5000,
		isRequired: true,
	},
	{
		name: 'contact',
		label: __( 'Contact', 'pressylo' ),
		kind: 'long_text',
		maxLength: 500,
		help: __(
			'Readers see this. It is deleted when the notice ends.',
			'pressylo'
		),
		isRequired: true,
	},
	{
		name: 'starts_on',
		label: __( 'First day', 'pressylo' ),
		kind: 'date',
		isRequired: true,
		isHalf: true,
	},
	{
		name: 'ends_on',
		label: __( 'Last day', 'pressylo' ),
		kind: 'date',
		isRequired: true,
		isHalf: true,
	},
];

function ClassifiedDialog( {
	classified,
	onClose,
}: {
	classified: Classified | null;
	onClose: () => void;
} ) {
	const [ isEnding, setEnding ] = useState( false );
	const approve = useChange( approveClassified, { onFinished: onClose } );
	const end = useChange( endClassified, { onFinished: onClose } );
	const target = {
		classified_id: classified?.id ?? 0,
		version: classified?.version ?? 0,
	};
	const isWaiting = classified?.status === 'waiting';
	const form = {
		fields: getFields(),
		values: {
			category: classified?.category ?? 'jobs',
			title: classified?.title ?? '',
			body: classified?.body ?? '',
			contact: classified?.contact ?? '',
			price_text: classified?.price_text ?? '',
			starts_on: classified?.starts_on ?? getToday(),
			ends_on: classified?.ends_on ?? getLastDay(),
		},
		submitLabel: __( 'Save', 'pressylo' ),
		onCancel: onClose,
		onFinished: () => {
			showMessage( __( 'Saved.', 'pressylo' ) );
			onClose();
		},
	};
	if ( isEnding ) {
		return (
			<Question
				title={
					isWaiting
						? __( 'Decline this notice?', 'pressylo' )
						: __( 'End this notice?', 'pressylo' )
				}
				confirmLabel={
					isWaiting
						? __( 'Decline', 'pressylo' )
						: __( 'End', 'pressylo' )
				}
				isPending={ end.isPending }
				error={ end.error }
				onClose={ () => setEnding( false ) }
				onConfirm={ () => end.mutate( target ) }
			>
				{ __(
					'Readers do not see it. Its contact data is deleted.',
					'pressylo'
				) }
			</Question>
		);
	}
	return (
		<Dialog
			title={ classified?.title ?? __( 'New notice', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			{ classified ? (
				<div className="grid gap-4">
					{ isWaiting && (
						<Notice tone="warning">
							{ __(
								'A reader has sent this. Save your changes before you approve it.',
								'pressylo'
							) }
						</Notice>
					) }
					<div className="flex flex-wrap gap-2">
						{ classified.status !== 'published' && (
							<Button
								kind="main"
								isPending={ approve.isPending }
								onPress={ () =>
									approve.mutate( target, {
										onError: showError,
									} )
								}
							>
								{ __( 'Approve', 'pressylo' ) }
							</Button>
						) }
						{ classified.status === 'published' && (
							<WebsiteLink url={ classified.url } />
						) }
						{ classified.status !== 'ended' && (
							<Button onPress={ () => setEnding( true ) }>
								{ isWaiting
									? __( 'Decline', 'pressylo' )
									: __( 'End', 'pressylo' ) }
							</Button>
						) }
					</div>
					<Form
						{ ...form }
						action={ updateClassified }
						fixedInput={ target }
					/>
				</div>
			) : (
				<Form { ...form } action={ createClassified } />
			) }
		</Dialog>
	);
}

export default function ClassifiedsScreen() {
	const { state, change } = useListState();
	const [ opened, setOpened ] = useState< Classified | null >( null );
	const add = (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New notice', 'pressylo' ) }
		</Button>
	);
	return (
		<ListPage
			screen="classifieds"
			title={ __( 'Classifieds', 'pressylo' ) }
			description={ __(
				'Jobs, property, tenders and notices. What readers send waits here for you.',
				'pressylo'
			) }
			action={ listClassifieds }
			actions={ add }
			searchLabel={ __( 'Search classifieds', 'pressylo' ) }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getStates().map( ( { value, label } ) => ( {
						value,
						label,
					} ) ),
				},
				{
					name: 'category',
					label: __( 'Kind', 'pressylo' ),
					choices: getCategories(),
				},
			] }
			columns={ [
				{
					key: 'title',
					label: __( 'Title', 'pressylo' ),
					isTitle: true,
					render: ( classified ) => (
						<Button
							kind="quiet"
							className="-ms-3.5 text-start text-ink"
							onPress={ () => setOpened( classified ) }
						>
							{ classified.title }
						</Button>
					),
				},
				{
					key: 'category',
					label: __( 'Kind', 'pressylo' ),
					render: ( { category } ) =>
						getCategories().find(
							( { value } ) => value === category
						)?.label,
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
					key: 'ends_on',
					label: __( 'Last day', 'pressylo' ),
					render: ( { ends_on: day } ) => formatDate( day ),
				},
			] }
			empty={ {
				icon: Tag,
				title: __( 'No notices yet', 'pressylo' ),
				text: __(
					'Add the first one. Readers can also send notices with a form.',
					'pressylo'
				),
				action: add,
			} }
		>
			{ ( state.new || opened ) && (
				<ClassifiedDialog
					classified={ opened }
					onClose={ () => {
						setOpened( null );
						if ( state.new ) {
							change( { new: '' } );
						}
					} }
				/>
			) }
		</ListPage>
	);
}
