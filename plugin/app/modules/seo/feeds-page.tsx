/**
 * Feeds for everybody, and for partners with their own address.
 */
import {
	Form,
	Loaded,
	Question,
	SettingsForm,
	useSectionChoices,
} from '@pressylo/app';
import { formatDate, useAction, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	Dialog,
	IconButton,
	Notice,
	PageHeader,
	Row,
	SelectField,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
	createPartnerFeed,
	deletePartnerFeed,
	listPartnerFeeds,
	type PartnerFeed,
} from './seo-actions';

function NewFeedDialog( { onClose }: { onClose: () => void } ) {
	const [ url, setUrl ] = useState( '' );
	const sections = useSectionChoices();
	return (
		<Dialog
			title={ __( 'New partner', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ url ? (
				<div className="grid gap-4">
					<Notice tone="success">
						{ __(
							'Give this address to the partner now. It is shown only once.',
							'pressylo'
						) }
					</Notice>
					<TextField
						label={ __( 'Address of the feed', 'pressylo' ) }
						value={ url }
						onChange={ () => {} }
					/>
				</div>
			) : (
				<Form
					action={ createPartnerFeed }
					fields={ [
						{
							name: 'name',
							label: __( 'Name', 'pressylo' ),
							kind: 'text',
							isRequired: true,
						},
						{
							name: 'section_id',
							label: __( 'Articles', 'pressylo' ),
							kind: 'choice',
							choices: [
								{
									value: '0',
									label: __( 'All sections', 'pressylo' ),
								},
								...sections,
							],
						},
						{
							name: 'has_full_text',
							label: __( 'With the whole text', 'pressylo' ),
							kind: 'switch',
						},
					] }
					values={ {
						name: '',
						section_id: '0',
						has_full_text: false,
					} }
					prepare={ ( values ) => ( {
						...values,
						section_id: Number( values.section_id ),
					} ) }
					submitLabel={ __( 'Make the address', 'pressylo' ) }
					onCancel={ onClose }
					onFinished={ ( feed ) => setUrl( feed.url ) }
				/>
			) }
		</Dialog>
	);
}

function PartnersCard() {
	const feeds = useAction( listPartnerFeeds, {} );
	const [ isAdding, setIsAdding ] = useState( false );
	const [ chosen, setChosen ] = useState< PartnerFeed | null >( null );
	const remove = useChange( deletePartnerFeed, {
		onFinished: () => setChosen( null ),
	} );
	return (
		<Card
			title={ __( 'Partners', 'pressylo' ) }
			action={
				<Button icon={ Plus } onPress={ () => setIsAdding( true ) }>
					{ __( 'New partner', 'pressylo' ) }
				</Button>
			}
		>
			<p className="mb-3 text-muted">
				{ __(
					'For news apps and other websites that may show your articles. Each one has an own address that you can end.',
					'pressylo'
				) }
			</p>
			<Loaded questions={ [ feeds ] }>
				{ () => (
					<>
						{ feeds.data!.feeds.map( ( feed ) => (
							<Row
								key={ feed.id }
								title={ feed.name }
								name={ feed.name }
								end={
									<IconButton
										icon={ Trash2 }
										label={ sprintf(
											/* translators: %s: name of a partner. */
											__( 'Remove: %s', 'pressylo' ),
											feed.name
										) }
										onPress={ () => setChosen( feed ) }
									/>
								}
							>
								{ feed.last_used_on
									? sprintf(
											/* translators: %s: a day. */
											__( 'Last read on %s', 'pressylo' ),
											formatDate( feed.last_used_on )
										)
									: __( 'Not read yet', 'pressylo' ) }
							</Row>
						) ) }
					</>
				) }
			</Loaded>
			{ isAdding && (
				<NewFeedDialog onClose={ () => setIsAdding( false ) } />
			) }
			{ chosen && (
				<Question
					title={ sprintf(
						/* translators: %s: name of a partner. */
						__( 'End the feed of %s?', 'pressylo' ),
						chosen.name
					) }
					confirmLabel={ __( 'End it', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onConfirm={ () => remove.mutate( { feed_id: chosen.id } ) }
					onClose={ () => setChosen( null ) }
				>
					{ __( 'The address stops working at once.', 'pressylo' ) }
				</Question>
			) }
		</Card>
	);
}

export default function FeedsPage() {
	return (
		<>
			<PageHeader
				title={ __( 'Feeds', 'pressylo' ) }
				description={ __(
					'News readers and apps get your newest articles there.',
					'pressylo'
				) }
			/>
			<div className="grid gap-4">
				<SettingsForm< { feed_text: string } > section="search">
					{ ( { values, change } ) => (
						<Card title={ __( 'For everybody', 'pressylo' ) }>
							<SelectField
								label={ __( 'What stands in it', 'pressylo' ) }
								choices={ [
									{
										value: 'full',
										label: __(
											'The whole text',
											'pressylo'
										),
									},
									{
										value: 'short',
										label: __(
											'Only the beginning, with a link',
											'pressylo'
										),
									},
								] }
								value={ values.feed_text }
								onChange={ ( feedText ) =>
									change( { feed_text: feedText } )
								}
							/>
						</Card>
					) }
				</SettingsForm>
				<PartnersCard />
			</div>
		</>
	);
}
