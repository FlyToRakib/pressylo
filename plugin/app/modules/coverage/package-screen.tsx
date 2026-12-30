/**
 * One special coverage: words, picture and articles in their order.
 */
import {
	ArticleChoice,
	Loaded,
	MediaField,
	Question,
	useLeaveWarning,
	useOpened,
	WebsiteLink,
} from '@pressylo/app';
import { ActionError, useAction, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	IconButton,
	Notice,
	PageHeader,
	Row,
	showError,
	TextField,
	UnsavedChanges,
} from '@pressylo/ui';
import { useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowDown, ArrowUp, X } from 'lucide-react';
import { useState } from 'react';
import {
	archivePackage,
	getPackage,
	type Package,
	publishPackage,
	updatePackage,
} from './coverage-actions';
import { getStates } from './coverage-names';

const MOST = 200;

function PackageForm( { coverage }: { coverage: Package } ) {
	const first = useOpened( coverage );
	const [ values, setValues ] = useState( first );
	const [ isEnding, setEnding ] = useState( false );
	const change = ( changes: Partial< Package > ) =>
		setValues( { ...values, ...changes } );
	const save = useChange( updatePackage );
	const publish = useChange( publishPackage );
	const archive = useChange( archivePackage );
	const isChanged = JSON.stringify( values ) !== JSON.stringify( first );
	useLeaveWarning( isChanged && ! save.isSuccess );
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const target = { coverage_id: first.id, version: first.version };
	const { articles } = values;
	const state = getStates().find( ( { value } ) => value === first.status )!;
	const move = ( from: number, step: number ) => {
		const moved = [ ...articles ];
		moved.splice( from + step, 0, ...moved.splice( from, 1 ) );
		change( { articles: moved } );
	};
	return (
		<div className="grid gap-4">
			<div className="flex flex-wrap items-center gap-2">
				<Badge tone={ state.tone }>{ state.label }</Badge>
				<span className="ms-auto flex flex-wrap gap-2">
					{ first.status !== 'draft' && (
						<WebsiteLink url={ first.url } />
					) }
					{ first.status === 'published' ? (
						<Button onPress={ () => setEnding( true ) }>
							{ __( 'End', 'pressylo' ) }
						</Button>
					) : (
						<Button
							kind="main"
							isDisabled={ isChanged }
							isPending={ publish.isPending }
							onPress={ () =>
								publish.mutate( target, {
									onError: showError,
								} )
							}
						>
							{ __( 'Publish', 'pressylo' ) }
						</Button>
					) }
				</span>
			</div>
			{ save.error && (
				<Notice tone="danger">{ save.error.message }</Notice>
			) }
			<Card title={ __( 'About', 'pressylo' ) }>
				<div className="grid gap-4">
					<TextField
						label={ __( 'Name', 'pressylo' ) }
						value={ values.title }
						maxLength={ 160 }
						error={ errors.title }
						isRequired
						onChange={ ( title ) => change( { title } ) }
					/>
					<TextField
						label={ __( 'Introduction', 'pressylo' ) }
						value={ values.introduction }
						rows={ 3 }
						maxLength={ 2000 }
						error={ errors.introduction }
						onChange={ ( introduction ) =>
							change( { introduction } )
						}
					/>
					<TextField
						label={ __( 'Address', 'pressylo' ) }
						help={ first.url }
						value={ values.slug }
						maxLength={ 100 }
						error={ errors.slug }
						onChange={ ( slug ) => change( { slug } ) }
					/>
					<MediaField
						label={ __( 'Picture', 'pressylo' ) }
						url={ values.cover_url }
						error={ errors.cover_id }
						onChange={ ( item ) =>
							change( {
								cover_id: item?.id ?? 0,
								cover_url: item?.preview_url ?? '',
							} )
						}
					/>
					<ArticleChoice
						label={ __( 'Live blog about it', 'pressylo' ) }
						chosen={
							values.live_article_id
								? [
										{
											id: values.live_article_id,
											name: values.live_headline,
										},
									]
								: []
						}
						onChange={ ( [ found ] ) =>
							change( {
								live_article_id: found?.id ?? 0,
								live_headline: found?.name ?? '',
							} )
						}
					/>
				</div>
			</Card>
			<Card title={ __( 'Articles', 'pressylo' ) }>
				{ errors.article_ids && (
					<Notice tone="danger">{ errors.article_ids }</Notice>
				) }
				{ articles.length < MOST && (
					<ArticleChoice
						label={ __( 'Add an article', 'pressylo' ) }
						chosen={ [] }
						onChange={ ( [ found ] ) =>
							found &&
							! articles.some( ( { id } ) => id === found.id ) &&
							change( {
								articles: [
									{
										id: found.id,
										headline: found.name,
										status: 'publish',
									},
									...articles,
								],
							} )
						}
					/>
				) }
				<div className="mt-3">
					{ articles.map( ( { id, headline, status }, index ) => (
						<Row
							key={ id }
							title={ headline }
							name={ headline }
							end={
								<>
									{ status !== 'publish' && (
										<Badge tone="warning">
											{ __(
												'Not public yet',
												'pressylo'
											) }
										</Badge>
									) }
									<IconButton
										icon={ ArrowUp }
										label={ sprintf(
											/* translators: %s: headline. */
											__( 'Up: %s', 'pressylo' ),
											headline
										) }
										isDisabled={ index === 0 }
										onPress={ () => move( index, -1 ) }
									/>
									<IconButton
										icon={ ArrowDown }
										label={ sprintf(
											/* translators: %s: headline. */
											__( 'Down: %s', 'pressylo' ),
											headline
										) }
										isDisabled={
											index === articles.length - 1
										}
										onPress={ () => move( index, 1 ) }
									/>
									<IconButton
										icon={ X }
										label={ sprintf(
											/* translators: %s: headline. */
											__( 'Take away: %s', 'pressylo' ),
											headline
										) }
										onPress={ () =>
											change( {
												articles: articles.filter(
													( one ) => one.id !== id
												),
											} )
										}
									/>
								</>
							}
						/>
					) ) }
				</div>
			</Card>
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ save.isPending }
				onReset={ () => setValues( first ) }
				onSave={ () =>
					save.mutate( {
						...target,
						title: values.title,
						slug: values.slug,
						introduction: values.introduction,
						cover_id: values.cover_id,
						live_article_id: values.live_article_id,
						article_ids: articles.map( ( { id } ) => id ),
					} )
				}
			/>
			{ isEnding && (
				<Question
					title={ __( 'End the special coverage?', 'pressylo' ) }
					confirmLabel={ __( 'End', 'pressylo' ) }
					isPending={ archive.isPending }
					error={ archive.error }
					isDanger={ false }
					onClose={ () => setEnding( false ) }
					onConfirm={ () => archive.mutate( target ) }
				>
					{ __(
						'It leaves the front page. Its own page stays for readers and search engines.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}

export default function PackageScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const coverage = useAction( getPackage, { coverage_id: id } );
	return (
		<Loaded questions={ [ coverage ] }>
			{ () => (
				<>
					<PageHeader title={ coverage.data!.title } />
					<PackageForm
						key={ coverage.data!.version }
						coverage={ coverage.data! }
					/>
				</>
			) }
		</Loaded>
	);
}
