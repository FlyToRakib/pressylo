/**
 * Everything about an article that is not its text.
 */
import {
	type Found,
	MediaField,
	MomentField,
	SearchChoice,
	SeveralChoices,
	useDeskChoices,
	useSectionChoices,
} from '@pressylo/app';
import {
	can,
	defineAction,
	isModuleOn,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Button,
	IconButton,
	NumberField,
	SelectField,
	showError,
	Switch,
	TextField,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { PictureSeries } from './picture-series';
import { ChevronDown, Plus, X } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import {
	type Article,
	type ArticleChanges,
	listArticles,
} from './article-actions';
import {
	getCreditRoles,
	getLanguages,
	getUsedFormats,
	getVerdicts,
	nameArticle,
} from './article-names';
import { PreviewLinks } from './preview-links';
import type { Draft } from './use-draft';

const listSponsors = defineAction( 'advertising.list_sponsors', 'GET' );
const listTopics = defineAction( 'taxonomy.list_topics', 'GET' );
const createTopic = defineAction( 'taxonomy.create_topic', 'POST' );
const listAuthors = defineAction( 'authors.list_author_profiles', 'GET' );

/** Fields as they stand on the screen. */
export type Fields = Omit< Article, 'content' >;

export interface GroupProps {
	fields: Fields;
	errors: Record< string, string >;
	/** Sends the second value when it is written in another way. */
	set: ( shown: Partial< Fields >, sent?: ArticleChanges ) => void;
}

/** A part that can be closed. The browser remembers nothing, so few are open. */
export function Group( {
	title,
	isOpen = false,
	children,
}: {
	title: string;
	isOpen?: boolean;
	children: ReactNode;
} ) {
	return (
		<details open={ isOpen } className="group border-b border-line">
			<summary className="flex min-h-12 cursor-pointer list-none items-center justify-between px-4 font-semibold -outline-offset-2 hover:bg-sunken [&::-webkit-details-marker]:hidden">
				{ title }
				<ChevronDown
					size={ 16 }
					aria-hidden
					className="transition-transform group-open:rotate-180"
				/>
			</summary>
			<div className="grid gap-4 px-4 pt-1 pb-5">{ children }</div>
		</details>
	);
}

function Topics( { fields, errors, set }: GroupProps ) {
	const [ text, setText ] = useState( '' );
	const found = useAction(
		listTopics,
		{ filter: { search: text } },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	const change = ( topics: Found[] ) =>
		set( { topics }, { topic_ids: topics.map( ( { id } ) => id ) } );
	const create = useChange( createTopic, {
		onFinished: ( topic ) => {
			change( [ ...fields.topics, topic ] );
			setText( '' );
		},
	} );
	const isNew =
		text.length > 1 &&
		found.isSuccess &&
		! found.data.items.some(
			( { name } ) => name.toLowerCase() === text.toLowerCase()
		);
	return (
		<div className="grid gap-2">
			<SearchChoice
				label={ __( 'Topics', 'pressylo' ) }
				onSearch={ setText }
				found={ found.data?.items ?? [] }
				isSearching={ found.isFetching }
				error={ found.error }
				chosen={ fields.topics }
				onChange={ change }
				most={ 50 }
			/>
			{ isNew && can( 'manage_topics' ) && (
				<Button
					icon={ Plus }
					isPending={ create.isPending }
					onPress={ () =>
						create.mutate( { name: text }, { onError: showError } )
					}
				>
					{ sprintf(
						/* translators: %s: name of a topic. */
						__( 'Add "%s"', 'pressylo' ),
						text
					) }
				</Button>
			) }
			{ isNew && ! can( 'manage_topics' ) && (
				<p className="text-[13px] text-muted">
					{ __(
						'This topic does not exist yet, and only the chief editors can add one. The article can go on without it.',
						'pressylo'
					) }
				</p>
			) }
			{ errors.topic_ids && (
				<p className="text-[13px] font-medium text-danger">
					{ errors.topic_ids }
				</p>
			) }
		</div>
	);
}

function PlaceGroup( props: GroupProps ) {
	const { fields, errors, set } = props;
	const sections = useSectionChoices();
	const desks = useDeskChoices();
	const others = fields.section_ids.filter(
		( id ) => id !== fields.main_section_id
	);
	return (
		<Group title={ __( 'Section and topics', 'pressylo' ) } isOpen>
			<SelectField
				label={ __( 'Main section', 'pressylo' ) }
				choices={ sections }
				value={ String( fields.main_section_id || '' ) }
				error={ errors.main_section_id }
				onChange={ ( value ) => {
					const id = Number( value );
					set( {
						main_section_id: id,
						section_ids: [ id, ...others ],
					} );
				} }
			/>
			<details>
				<summary className="flex min-h-11 cursor-pointer items-center text-accent-text underline md:min-h-8">
					{ __( 'Also in other sections', 'pressylo' ) }
					{ others.length > 0 && ` (${ others.length })` }
				</summary>
				<SeveralChoices
					label={ __( 'Other sections', 'pressylo' ) }
					choices={ sections.filter(
						( { value } ) =>
							Number( value ) !== fields.main_section_id
					) }
					value={ others.map( String ) }
					error={ errors.section_ids }
					onChange={ ( values ) =>
						set( {
							section_ids: [
								fields.main_section_id,
								...values.map( Number ),
							].filter( Boolean ),
						} )
					}
				/>
			</details>
			<Topics { ...props } />
			<SelectField
				label={ __( 'Kind of article', 'pressylo' ) }
				choices={ getUsedFormats( fields.story_format ) }
				value={ fields.story_format }
				onChange={ ( value ) =>
					set( { story_format: value }, {
						story_format: value,
					} as ArticleChanges )
				}
			/>
			<FormatFields { ...props } />
			{ desks.length > 0 && (
				<SelectField
					label={ __( 'Desk', 'pressylo' ) }
					choices={ [
						{ value: '0', label: __( 'None', 'pressylo' ) },
						...desks,
					] }
					value={ String( fields.desk_id ) }
					error={ errors.desk_id }
					onChange={ ( value ) =>
						set( { desk_id: Number( value ) } )
					}
				/>
			) }
		</Group>
	);
}

/** Reviews, fact checks and interviews need some more. */
function FormatFields( { fields, set }: GroupProps ) {
	const values = fields.format_fields;
	const change = ( added: Article[ 'format_fields' ] ) =>
		set( { format_fields: { ...values, ...added } } );
	const text = (
		name:
			| 'reviewed_item'
			| 'claim'
			| 'claimed_by'
			| 'person_name'
			| 'person_role',
		label: string,
		rows?: number
	) => (
		<TextField
			key={ name }
			label={ label }
			value={ values[ name ] ?? '' }
			maxLength={ name === 'claim' ? 500 : 200 }
			{ ...( rows && { rows } ) }
			onChange={ ( value ) => change( { [ name ]: value } ) }
		/>
	);
	switch ( fields.story_format ) {
		case 'review':
			return (
				<>
					{ text(
						'reviewed_item',
						__( 'What is reviewed', 'pressylo' )
					) }
					<NumberField
						label={ __( 'Stars, 0 to 5', 'pressylo' ) }
						value={ values.rating ?? 0 }
						minValue={ 0 }
						maxValue={ 5 }
						onChange={ ( rating ) => change( { rating } ) }
					/>
				</>
			);
		case 'live_blog':
			return can( 'manage_live_blogs' ) ? (
				<Link
					to={ `/live-blogs/${ fields.id }` }
					className="inline-flex min-h-11 items-center font-semibold underline"
				>
					{ __( 'Write live entries', 'pressylo' ) }
				</Link>
			) : null;
		case 'fact_check':
			return (
				<>
					{ text( 'claim', __( 'What was claimed', 'pressylo' ), 3 ) }
					{ text( 'claimed_by', __( 'Who claimed it', 'pressylo' ) ) }
					<SelectField
						label={ __( 'Result', 'pressylo' ) }
						choices={ [
							{
								value: '',
								label: __( 'Please choose', 'pressylo' ),
							},
							...getVerdicts(),
						] }
						value={ values.verdict ?? '' }
						onChange={ ( verdict ) =>
							verdict && change( { verdict: verdict as 'true' } )
						}
					/>
				</>
			);
		case 'interview':
			return (
				<>
					{ text( 'person_name', __( 'Who answers', 'pressylo' ) ) }
					{ text(
						'person_role',
						__( 'What the person does', 'pressylo' )
					) }
				</>
			);
		default:
			return null;
	}
}

function MediaGroup( { fields, errors, set }: GroupProps ) {
	const lead = fields.lead_media;
	const kinds = [
		{ value: '', label: __( 'Only the picture', 'pressylo' ) },
		{ value: 'video', label: __( 'A video', 'pressylo' ) },
		{ value: 'audio', label: __( 'A recording', 'pressylo' ) },
		{ value: 'gallery', label: __( 'Several pictures', 'pressylo' ) },
	];
	return (
		<Group title={ __( 'Picture and video', 'pressylo' ) } isOpen>
			<MediaField
				label={ __( 'Main picture', 'pressylo' ) }
				url={ fields.image_url }
				error={ errors.main_image_id }
				onChange={ ( item ) =>
					set(
						{
							main_image_id: item?.id ?? 0,
							image_url: item?.preview_url ?? '',
						},
						{ main_image_id: item?.id ?? 0 }
					)
				}
			/>
			<SelectField
				label={ __( 'At the top of the article', 'pressylo' ) }
				choices={ kinds }
				value={ lead.kind ?? '' }
				onChange={ ( kind ) =>
					set( {
						lead_media: kind ? { kind: kind as 'video' } : {},
					} )
				}
			/>
			{ lead.kind === 'gallery' && (
				<PictureSeries
					ids={ lead.attachment_ids ?? [] }
					error={ errors[ 'lead_media.attachment_ids' ] }
					onChange={ ( ids ) =>
						set( {
							lead_media: {
								kind: 'gallery',
								attachment_ids: ids,
							},
						} )
					}
				/>
			) }
			{ ( lead.kind === 'video' || lead.kind === 'audio' ) && (
				<>
					<TextField
						label={ __( 'Its web address', 'pressylo' ) }
						type="url"
						help={ __( 'E.g. a video on YouTube.', 'pressylo' ) }
						value={ lead.url ?? '' }
						error={ errors[ 'lead_media.url' ] }
						maxLength={ 2000 }
						onChange={ ( url ) =>
							set( {
								lead_media: {
									kind: lead.kind!,
									url,
									...( url && {
										caption: lead.caption ?? '',
										credit: lead.credit ?? '',
									} ),
								},
							} )
						}
					/>
					{ lead.url && (
						<>
							<TextField
								label={ __( 'What it shows', 'pressylo' ) }
								value={ lead.caption ?? '' }
								maxLength={ 500 }
								onChange={ ( caption ) =>
									set( { lead_media: { ...lead, caption } } )
								}
							/>
							<TextField
								label={ __( 'Who made it', 'pressylo' ) }
								value={ lead.credit ?? '' }
								maxLength={ 200 }
								onChange={ ( credit ) =>
									set( { lead_media: { ...lead, credit } } )
								}
							/>
						</>
					) }
					{ ! lead.url && (
						<MediaField
							label={ __( 'Or a file of our own', 'pressylo' ) }
							type={ lead.kind }
							url=""
							{ ...( lead.attachment_id && {
								name: __( 'A file is chosen.', 'pressylo' ),
							} ) }
							onChange={ ( item ) =>
								set( {
									lead_media: {
										kind: lead.kind!,
										...( item && {
											attachment_id: item.id,
										} ),
									},
								} )
							}
						/>
					) }
				</>
			) }
		</Group>
	);
}

function AuthorGroup( { fields, errors, set }: GroupProps ) {
	const [ text, setText ] = useState( '' );
	const found = useAction(
		listAuthors,
		{ filter: { search: text } },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	const change = ( bylines: Article[ 'bylines' ] ) =>
		set(
			{ bylines },
			{
				bylines: bylines.map(
					( { author_profile_id: id, credit_role: role } ) => ( {
						author_profile_id: id,
						credit_role: role as 'reporter',
					} )
				),
			}
		);
	return (
		<Group title={ __( 'Authors', 'pressylo' ) }>
			{ fields.bylines.map( ( byline, place ) => (
				<div
					key={ `${ byline.author_profile_id }${ byline.credit_role }` }
					className="flex items-end gap-2"
				>
					<SelectField
						label={ byline.display_name }
						choices={ getCreditRoles() }
						value={ byline.credit_role }
						className="flex-1"
						onChange={ ( role ) =>
							change(
								fields.bylines.map( ( one, other ) =>
									other === place
										? { ...one, credit_role: role }
										: one
								)
							)
						}
					/>
					<IconButton
						icon={ X }
						label={ __( 'Remove', 'pressylo' ) }
						onPress={ () =>
							change(
								fields.bylines.filter(
									( _, other ) => other !== place
								)
							)
						}
					/>
				</div>
			) ) }
			<SearchChoice
				label={ __( 'Add an author', 'pressylo' ) }
				onSearch={ setText }
				found={ ( found.data?.items ?? [] )
					.filter(
						( { id } ) =>
							! fields.bylines.some(
								( one ) => one.author_profile_id === id
							)
					)
					.map( ( { id, display_name: name, job_title: note } ) => ( {
						id,
						name,
						note,
					} ) ) }
				isSearching={ found.isFetching }
				error={ found.error }
				chosen={ [] }
				onChange={ ( [ author ] ) =>
					author &&
					change( [
						...fields.bylines,
						{
							author_profile_id: author.id,
							display_name: author.name,
							credit_role: 'reporter',
						},
					] )
				}
			/>
			{ errors.bylines && (
				<p className="text-[13px] font-medium text-danger">
					{ errors.bylines }
				</p>
			) }
		</Group>
	);
}

function TimeGroup( { fields, errors, set }: GroupProps ) {
	return (
		<Group title={ __( 'Times and priority', 'pressylo' ) }>
			<SelectField
				label={ __( 'Priority', 'pressylo' ) }
				choices={ [
					{ value: '0', label: __( 'Normal', 'pressylo' ) },
					{ value: '1', label: __( 'Important', 'pressylo' ) },
					{ value: '2', label: __( 'Very important', 'pressylo' ) },
					{ value: '3', label: __( 'Top story', 'pressylo' ) },
				] }
				value={ String( fields.priority ) }
				onChange={ ( value ) => set( { priority: Number( value ) } ) }
			/>
			<MomentField
				label={ __( 'Must be ready', 'pressylo' ) }
				value={ fields.due_at }
				error={ errors.due_at }
				onChange={ ( moment ) => set( { due_at: moment } ) }
			/>
			{ can( 'set_embargo' ) && (
				<MomentField
					label={ __( 'Embargo until', 'pressylo' ) }
					help={ __(
						'Nobody can publish it before, on no way.',
						'pressylo'
					) }
					value={ fields.embargo_until }
					error={ errors.embargo_until }
					onChange={ ( moment ) => set( { embargo_until: moment } ) }
				/>
			) }
			<MomentField
				label={ __( 'Ends', 'pressylo' ) }
				value={ fields.expires_at }
				error={ errors.expires_at }
				onChange={ ( moment ) => set( { expires_at: moment } ) }
			/>
			{ fields.expires_at && (
				<SelectField
					label={ __( 'What happens then', 'pressylo' ) }
					choices={ [
						{
							value: 'unlist',
							label: __(
								'It leaves all lists, its address stays',
								'pressylo'
							),
						},
						{
							value: 'unpublish',
							label: __( 'It leaves the website', 'pressylo' ),
						},
					] }
					value={ fields.expiry_action }
					onChange={ ( value ) =>
						set( { expiry_action: value as 'unlist' } )
					}
				/>
			) }
		</Group>
	);
}

function WordsGroup( { fields, set }: GroupProps ) {
	const text = (
		name:
			| 'front_headline'
			| 'social_headline'
			| 'dateline'
			| 'place_name'
			| 'source_name'
			| 'label',
		label: string,
		help?: string
	) => (
		<TextField
			label={ label }
			value={ fields[ name ] }
			maxLength={
				{ front_headline: 300, social_headline: 300, label: 20 }[
					name as 'label'
				] ?? 190
			}
			{ ...( help && { help } ) }
			onChange={ ( value ) => set( { [ name ]: value } ) }
		/>
	);
	return (
		<Group title={ __( 'Other headlines and words', 'pressylo' ) }>
			{ text(
				'front_headline',
				__( 'Headline on the front page', 'pressylo' ),
				__( 'Empty: the normal one.', 'pressylo' )
			) }
			{ text(
				'social_headline',
				__( 'Headline when it is shared', 'pressylo' )
			) }
			{ text(
				'label',
				__( 'Small label', 'pressylo' ),
				__( 'E.g. "Exclusive" or "Live".', 'pressylo' )
			) }
			{ text(
				'dateline',
				__( 'Place at the beginning', 'pressylo' ),
				__( 'E.g. "Dhaka".', 'pressylo' )
			) }
			<SelectField
				label={ __( 'Language of the text', 'pressylo' ) }
				choices={ [
					{
						value: 'site',
						label: __( 'As the website', 'pressylo' ),
					},
					...getLanguages(),
				] }
				value={ fields.language || 'site' }
				onChange={ ( language ) =>
					set( { language: language === 'site' ? '' : language } )
				}
			/>
			{ text( 'place_name', __( 'Where it happened', 'pressylo' ) ) }
			{ text(
				'source_name',
				__( 'Source', 'pressylo' ),
				__( 'E.g. the name of an agency.', 'pressylo' )
			) }
		</Group>
	);
}

export function SearchGroup( { fields, errors, set }: GroupProps ) {
	const search = fields.search_settings;
	const change = ( added: Article[ 'search_settings' ] ) =>
		set( { search_settings: { ...search, ...added } } );
	return (
		<Group title={ __( 'Search engines and address', 'pressylo' ) }>
			<TextField
				label={ __( 'Title in search results', 'pressylo' ) }
				placeholder={ fields.headline }
				value={ search.title ?? '' }
				maxLength={ 200 }
				onChange={ ( title ) => change( { title } ) }
			/>
			<TextField
				label={ __( 'Description in search results', 'pressylo' ) }
				placeholder={ fields.standfirst }
				value={ search.description ?? '' }
				maxLength={ 500 }
				rows={ 3 }
				onChange={ ( description ) => change( { description } ) }
			/>
			<TextField
				label={ __( 'Words in the address', 'pressylo' ) }
				help={ __( 'Empty: made from the headline.', 'pressylo' ) }
				value={ fields.slug }
				maxLength={ 200 }
				onChange={ ( slug ) => set( { slug } ) }
			/>
			<TextField
				label={ __( 'Address of the original', 'pressylo' ) }
				type="url"
				help={ __(
					'Only when another website had it first.',
					'pressylo'
				) }
				value={ search.original_url ?? '' }
				error={ errors[ 'search_settings.original_url' ] }
				maxLength={ 2000 }
				onChange={ ( url ) => change( { original_url: url } ) }
			/>
			<Switch
				isSelected={ search.is_hidden ?? false }
				onChange={ ( isHidden ) => change( { is_hidden: isHidden } ) }
			>
				{ __( 'Hide from search engines', 'pressylo' ) }
			</Switch>
			<SelectField
				label={ __( 'Text in search results', 'pressylo' ) }
				help={ __(
					'Without text, the article also disappears from answers of AI services.',
					'pressylo'
				) }
				choices={ [
					{
						value: 'normal',
						label: __( 'As in the settings', 'pressylo' ),
					},
					{
						value: 'short',
						label: __( 'Only a short part', 'pressylo' ),
					},
					{ value: 'none', label: __( 'None', 'pressylo' ) },
				] }
				value={ search.excerpt_rule || 'normal' }
				onChange={ ( rule ) =>
					change( {
						excerpt_rule:
							rule === 'normal' ? '' : ( rule as 'short' ),
					} )
				}
			/>
		</Group>
	);
}

function RelatedGroup( { fields, set }: GroupProps ) {
	const [ text, setText ] = useState( '' );
	const found = useAction(
		listArticles,
		{ filter: { search: text }, limit: 10 },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	return (
		<Group title={ __( 'Read also', 'pressylo' ) }>
			<SearchChoice
				label={ __( 'Related articles', 'pressylo' ) }
				help={ __(
					'Empty: the website finds them by itself.',
					'pressylo'
				) }
				onSearch={ setText }
				found={ ( found.data?.items ?? [] )
					.filter( ( { id } ) => id !== fields.id )
					.map( ( { id, headline, section_name: note } ) => ( {
						id,
						name: nameArticle( headline ),
						note,
					} ) ) }
				isSearching={ found.isFetching }
				error={ found.error }
				chosen={ fields.related.map( ( { id, headline } ) => ( {
					id,
					name: nameArticle( headline ),
				} ) ) }
				onChange={ ( chosen ) =>
					set(
						{
							related: chosen.map( ( { id, name } ) => ( {
								id,
								headline: name,
							} ) ),
						},
						{ related_ids: chosen.map( ( { id } ) => id ) }
					)
				}
				most={ 10 }
			/>
		</Group>
	);
}

/** Whose name stands above a paid article. */
function SponsorChoice( { fields, errors, set }: GroupProps ) {
	const [ text, setText ] = useState( '' );
	const own = useAction(
		listSponsors,
		{ id: fields.sponsor_id },
		{ isEnabled: fields.sponsor_id > 0, keepsOld: true }
	);
	const found = useAction(
		listSponsors,
		{ search: text },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	return (
		<>
			<SearchChoice
				label={ __( 'Who paid', 'pressylo' ) }
				help={ __( 'Readers see this name.', 'pressylo' ) }
				onSearch={ setText }
				found={ found.data?.sponsors ?? [] }
				isSearching={ found.isFetching }
				error={ found.error }
				chosen={
					fields.sponsor_id
						? [
								{
									id: fields.sponsor_id,
									name:
										[
											...( own.data?.sponsors ?? [] ),
											...( found.data?.sponsors ?? [] ),
										].find(
											( { id } ) =>
												id === fields.sponsor_id
										)?.name ?? '…',
								},
							]
						: []
				}
				onChange={ ( [ sponsor ] ) =>
					set( { sponsor_id: sponsor?.id ?? 0 } )
				}
			/>
			{ errors.sponsor_id && (
				<p className="text-[13px] font-medium text-danger">
					{ errors.sponsor_id }
				</p>
			) }
		</>
	);
}

function RulesGroup( { fields, errors, set }: GroupProps ) {
	const flag = (
		name:
			| 'is_breaking'
			| 'is_exclusive'
			| 'is_sponsored'
			| 'has_paid_links'
			| 'has_comments',
		label: string
	) => (
		<Switch
			isSelected={ fields[ name ] }
			onChange={ ( isOn ) => set( { [ name ]: isOn } ) }
		>
			{ label }
		</Switch>
	);
	return (
		<Group title={ __( 'Labels, ads and comments', 'pressylo' ) }>
			{ can( 'publish_breaking_news' ) &&
				flag( 'is_breaking', __( 'Breaking news', 'pressylo' ) ) }
			{ errors.is_breaking && (
				<p className="text-[13px] font-medium text-danger">
					{ errors.is_breaking }
				</p>
			) }
			{ flag( 'is_exclusive', __( 'Only we have it', 'pressylo' ) ) }
			{ flag( 'has_comments', __( 'Readers may comment', 'pressylo' ) ) }
			{ flag(
				'is_sponsored',
				__( 'Somebody paid for this article', 'pressylo' )
			) }
			{ fields.is_sponsored && isModuleOn( 'advertising' ) && (
				<SponsorChoice
					fields={ fields }
					errors={ errors }
					set={ set }
				/>
			) }
			{ flag(
				'has_paid_links',
				__( 'It has links that earn money', 'pressylo' )
			) }
			<SelectField
				label={ __( 'Ads in this article', 'pressylo' ) }
				choices={ [
					{ value: 'all', label: __( 'All', 'pressylo' ) },
					{
						value: 'own_only',
						label: __( 'Only our own', 'pressylo' ),
					},
					{ value: 'none', label: __( 'None', 'pressylo' ) },
				] }
				value={ fields.ad_mode }
				onChange={ ( value ) => set( { ad_mode: value as 'all' } ) }
			/>
			<SelectField
				label={ __( 'Message to phones', 'pressylo' ) }
				choices={ [
					{
						value: 'auto',
						label: __( 'As in the settings', 'pressylo' ),
					},
					{ value: 'off', label: __( 'None', 'pressylo' ) },
				] }
				value={ fields.push_mode }
				onChange={ ( value ) => set( { push_mode: value as 'auto' } ) }
			/>
			{ isModuleOn( 'web_push' ) && fields.push_mode !== 'off' && (
				<TextField
					label={ __( 'Words of the message', 'pressylo' ) }
					help={ __( 'Empty takes the headline.', 'pressylo' ) }
					value={ fields.push_text }
					maxLength={ 150 }
					error={ errors.push_text }
					onChange={ ( text ) => set( { push_text: text } ) }
				/>
			) }
			<SelectField
				label={ __( 'Help of an AI', 'pressylo' ) }
				choices={ [
					{ value: 'none', label: __( 'None', 'pressylo' ) },
					{
						value: 'assisted',
						label: __( 'It helped', 'pressylo' ),
					},
					{
						value: 'written',
						label: __( 'It wrote the text', 'pressylo' ),
					},
				] }
				value={ fields.ai_use }
				onChange={ ( value ) => set( { ai_use: value as 'none' } ) }
			/>
		</Group>
	);
}

export function ArticleSettings( {
	fields,
	setFields,
	errors,
	onChange,
}: {
	fields: Fields;
	setFields: ( change: ( old: Fields ) => Fields ) => void;
	errors: Record< string, string >;
	onChange: Draft[ 'change' ];
} ) {
	const props: GroupProps = {
		fields,
		errors,
		set: ( shown, sent ) => {
			setFields( ( old ) => ( { ...old, ...shown } ) );
			onChange( ( sent ?? shown ) as Parameters< typeof onChange >[ 0 ] );
		},
	};
	return (
		<>
			<PlaceGroup { ...props } />
			<MediaGroup { ...props } />
			<AuthorGroup { ...props } />
			<TimeGroup { ...props } />
			<WordsGroup { ...props } />
			<SearchGroup { ...props } />
			<RelatedGroup { ...props } />
			<RulesGroup { ...props } />
			{ fields.allowed_actions.includes( 'share' ) && (
				<Group title={ __( 'Share the draft', 'pressylo' ) }>
					<PreviewLinks articleId={ fields.id } />
				</Group>
			) }
		</>
	);
}
