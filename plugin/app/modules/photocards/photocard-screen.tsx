/**
 * One photocard: words, photos and template, with the living picture.
 */
import {
	ArticleChoice,
	Loaded,
	MediaField,
	Question,
	useLeaveWarning,
	useOpened,
	RecordHistory,
} from '@pressylo/app';
import { ActionError, can, useAction, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	Notice,
	PageHeader,
	SelectField,
	TextField,
	UnsavedChanges,
} from '@pressylo/ui';
import { Link, useNavigate, useParams } from '@tanstack/react-router';
import { __, _x } from '@wordpress/i18n';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import { QuoteHelp } from '../ai/quote-help';
import { LiveCard } from './live-card';
import {
	type CardFields,
	deletePhotocard,
	getPhotocard,
	listTemplates,
	type Photocard,
	type Template,
	updatePhotocard,
} from './photocard-actions';
import { getSizes, usesField } from './photocard-names';
import { CardBadge, CardButtons, getTemplateChoices } from './photocard-parts';

interface TextPart {
	name: 'label' | 'number' | 'text' | 'person_name' | 'person_role';
	label: string;
	most: number;
}

const getTexts = (): TextPart[] => [
	{ name: 'label', label: __( 'Label', 'pressylo' ), most: 60 },
	{ name: 'number', label: __( 'Number', 'pressylo' ), most: 40 },
	{ name: 'text', label: __( 'What it means', 'pressylo' ), most: 300 },
	{ name: 'person_name', label: __( 'Name', 'pressylo' ), most: 120 },
	{
		name: 'person_role',
		label: _x( 'Role', 'of a quoted person', 'pressylo' ),
		most: 120,
	},
];

function PhotocardForm( {
	card,
	templates,
}: {
	card: Photocard;
	templates: Template[];
} ) {
	const first = useOpened( card );
	const navigate = useNavigate();
	const [ values, setValues ] = useState( first );
	const [ isRemoving, setRemoving ] = useState( false );
	const save = useChange( updatePhotocard );
	const remove = useChange( deletePhotocard, {
		onFinished: () =>
			void navigate( { to: '/photocards', ignoreBlocker: true } ),
	} );
	const isChanged = JSON.stringify( values ) !== JSON.stringify( first );
	useLeaveWarning( isChanged && ! save.isSuccess );
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const { fields, pictures, template_key: templateKey } = values;
	const design =
		templates.find( ( { template_key: key } ) => key === templateKey )
			?.design ?? 'standard';
	const set = (
		changes: CardFields,
		urls: Partial< typeof pictures > = {}
	) =>
		setValues( {
			...values,
			fields: { ...fields, ...changes },
			pictures: { ...pictures, ...urls },
		} );
	const photos = [
		{ name: 'photo_id', label: __( 'Photo', 'pressylo' ) },
		{ name: 'second_photo_id', label: __( 'Second photo', 'pressylo' ) },
		{ name: 'portrait_id', label: __( 'Portrait', 'pressylo' ) },
	] as const;
	const isTop = design === 'top_stories';
	return (
		<div className="grid gap-4">
			<div className="flex flex-wrap items-center gap-2">
				<CardBadge status={ first.status } />
				{ first.article_id > 0 && (
					<Link
						to={ `/articles/${ first.article_id }` }
						className="inline-flex min-h-11 items-center font-semibold text-accent-text hover:underline"
					>
						{ __( 'To the article', 'pressylo' ) }
					</Link>
				) }
				<span className="ms-auto flex flex-wrap gap-2">
					<CardButtons card={ first } />
					<Button
						icon={ Trash2 }
						onPress={ () => setRemoving( true ) }
					>
						{ __( 'Delete', 'pressylo' ) }
					</Button>
				</span>
			</div>
			{ first.problem && (
				<Notice tone="warning">{ first.problem }</Notice>
			) }
			{ save.error && (
				<Notice tone="danger">{ save.error.message }</Notice>
			) }
			<div className="grid items-start gap-4 lg:grid-cols-2">
				<Card title={ __( 'What stands on it', 'pressylo' ) }>
					<div className="grid gap-4">
						<SelectField
							label={ __( 'Template', 'pressylo' ) }
							choices={ getTemplateChoices(
								templates.filter(
									( one ) =>
										( one.design === 'top_stories' ) ===
										isTop
								),
								templateKey
							) }
							value={ templateKey }
							onChange={ ( key ) =>
								setValues( { ...values, template_key: key } )
							}
						/>
						<TextField
							label={ __( 'Headline', 'pressylo' ) }
							help={ __(
								'Empty takes the one of the article.',
								'pressylo'
							) }
							value={ fields.headline ?? '' }
							rows={ 2 }
							maxLength={ 300 }
							error={ errors[ 'fields.headline' ] }
							onChange={ ( headline ) => set( { headline } ) }
						/>
						{ design === 'quote' && first.article_id > 0 && (
							<QuoteHelp
								articleId={ first.article_id }
								onChoose={ ( quote ) =>
									set( {
										headline: quote.text,
										person_name: quote.name,
										person_role: quote.role,
									} )
								}
							/>
						) }
						{ design !== 'opinion' && ! isTop && (
							<TextField
								label={ __( 'Words in color', 'pressylo' ) }
								help={ __(
									'Words of the headline, with spaces between them.',
									'pressylo'
								) }
								value={ fields.marked_words ?? '' }
								maxLength={ 200 }
								onChange={ ( words ) =>
									set( { marked_words: words } )
								}
							/>
						) }
						{ getTexts()
							.filter( ( { name } ) => usesField( design, name ) )
							.map( ( { name, label, most } ) => (
								<TextField
									key={ name }
									label={ label }
									value={ fields[ name ] ?? '' }
									maxLength={ most }
									isRequired={ name === 'number' }
									error={ errors[ `fields.${ name }` ] }
									onChange={ ( text ) =>
										set( { [ name ]: text } )
									}
								/>
							) ) }
						{ photos
							.filter( ( { name } ) => usesField( design, name ) )
							.map( ( { name, label } ) => (
								<MediaField
									key={ name }
									label={ label }
									url={ pictures[ name ] }
									onChange={ ( item ) =>
										set(
											{ [ name ]: item?.id ?? 0 },
											{
												[ name ]:
													item?.preview_url ?? '',
											}
										)
									}
								/>
							) ) }
						{ isTop && (
							<ArticleChoice
								label={ __( 'Articles', 'pressylo' ) }
								chosen={ ( fields.article_ids ?? [] ).map(
									( id ) => ( { id, name: `#${ id }` } )
								) }
								most={ 5 }
								isPublic
								onChange={ ( chosen ) =>
									set( {
										article_ids: chosen.map(
											( { id } ) => id
										),
									} )
								}
							/>
						) }
						<TextField
							label={ __( 'Sponsor', 'pressylo' ) }
							help={ __(
								'Readers see who pays for this card.',
								'pressylo'
							) }
							value={ fields.sponsor ?? '' }
							maxLength={ 120 }
							onChange={ ( sponsor ) => set( { sponsor } ) }
						/>
					</div>
				</Card>
				<Card
					title={
						getSizes().find(
							( { value } ) => value === first.size
						)!.label
					}
				>
					<LiveCard
						input={ {
							article_id: first.article_id,
							template_key: templateKey,
							size: first.size,
							fields,
						} }
					/>
				</Card>
			</div>
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ save.isPending }
				onReset={ () => setValues( first ) }
				onSave={ () =>
					save.mutate( {
						photocard_id: first.id,
						version: first.version,
						template_key: templateKey,
						fields,
					} )
				}
			/>
			{ isRemoving && (
				<Question
					title={ __( 'Delete this photocard?', 'pressylo' ) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ () => setRemoving( false ) }
					onConfirm={ () =>
						remove.mutate( { photocard_id: first.id } )
					}
				>
					{ __(
						'The picture disappears from the website. Posts that use it already keep their copy.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}

export default function PhotocardScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const card = useAction( getPhotocard, { photocard_id: id } );
	const templates = useAction( listTemplates, {} );
	return (
		<Loaded questions={ [ card, templates ] }>
			{ () => (
				<>
					<PageHeader
						title={ card.data!.headline }
						history={
							<RecordHistory
								type="photocard"
								id={ card.data!.id }
								permission="create_photocards"
							/>
						}
					/>
					{ can( 'create_photocards' ) && (
						<PhotocardForm
							key={ card.data!.version }
							card={ card.data! }
							templates={ templates.data!.templates }
						/>
					) }
				</>
			) }
		</Loaded>
	);
}
