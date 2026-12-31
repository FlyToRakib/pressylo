/**
 * Everybody whose name stands above an article, also without an account.
 */
import {
	type Found,
	Form,
	ListPage,
	MediaField,
	Question,
	SearchChoice,
	useDeskChoices,
	useListState,
} from '@pressylo/app';
import {
	defineAction,
	formatNumber,
	type ListItem,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Avatar,
	Badge,
	Button,
	Dialog,
	Notice,
	showError,
	showMessage,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Feather, Merge, UserPlus } from 'lucide-react';
import { useState } from 'react';

const listAuthors = defineAction( 'authors.list_author_profiles', 'GET' );
const createAuthor = defineAction( 'authors.create_author_profile', 'POST' );
const updateAuthor = defineAction( 'authors.update_author_profile', 'POST' );
const mergeAuthors = defineAction( 'authors.merge_author_profiles', 'POST' );

type Author = ListItem< 'authors.list_author_profiles' >;

/** Names of companies are the same in every language. */
const getLinkNames = (): Record< string, string > => ( {
	email: __( 'Public email', 'pressylo' ),
	website: __( 'Website', 'pressylo' ),
	facebook: 'Facebook',
	x: 'X',
	instagram: 'Instagram',
	linkedin: 'LinkedIn',
	youtube: 'YouTube',
	threads: 'Threads',
	mastodon: 'Mastodon',
	bluesky: 'Bluesky',
} );

const getOldAuthors = defineAction( 'authors.get_old_authors', 'GET' );
const takeOverAuthors = defineAction( 'authors.take_over_old_authors', 'POST' );

/** Offers names that a plugin for several authors has left. */
function OldAuthors() {
	const { data } = useAction( getOldAuthors, {} );
	const takeOver = useChange( takeOverAuthors, {
		refreshes: [ 'articles' ],
	} );
	if ( data?.state === 'running' ) {
		return (
			<Notice>
				{ __(
					'The authors are being taken over. You can go on working.',
					'pressylo'
				) }
			</Notice>
		);
	}
	return data?.state === 'none' && data.article_count ? (
		<Notice
			action={
				<Button
					isPending={ takeOver.isPending }
					onPress={ () =>
						takeOver.mutate( {}, { onError: showError } )
					}
				>
					{ __( 'Take them over', 'pressylo' ) }
				</Button>
			}
		>
			{ sprintf(
				/* translators: 1: number of authors, 2: number of articles. */
				__(
					'Another plugin has left %1$s authors of %2$s articles. Pressylo can take them over, also guests. Names you have chosen here stay.',
					'pressylo'
				),
				formatNumber( data.author_count ),
				formatNumber( data.article_count )
			) }
		</Notice>
	) : null;
}

function MergeQuestion( {
	author,
	onClose,
}: {
	author: Author;
	onClose: () => void;
} ) {
	const [ text, setText ] = useState( '' );
	const [ chosen, setChosen ] = useState< Found[] >( [] );
	const found = useAction(
		listAuthors,
		{ filter: { search: text } },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	const merge = useChange( mergeAuthors, {
		refreshes: [ 'articles' ],
		onFinished: () => {
			showMessage( __( 'The authors are one now.', 'pressylo' ) );
			onClose();
		},
	} );
	const [ target ] = chosen;
	return (
		<Question
			title={ __( 'Merge with another author?', 'pressylo' ) }
			confirmLabel={ __( 'Merge', 'pressylo' ) }
			isPending={ merge.isPending }
			error={ merge.error }
			onConfirm={ () =>
				target &&
				merge.mutate( {
					author_profile_ids: [ author.id ],
					replacement_id: target.id,
				} )
			}
			onClose={ onClose }
		>
			<SearchChoice
				label={ __( 'This author stays', 'pressylo' ) }
				help={ __(
					'Gets all articles. The other profile is removed.',
					'pressylo'
				) }
				isRequired
				onSearch={ setText }
				found={ ( found.data?.items ?? [] )
					.filter( ( { id } ) => id !== author.id )
					.map( ( { id, display_name: name, job_title: note } ) => ( {
						id,
						name,
						note,
					} ) ) }
				isSearching={ found.isFetching }
				error={ found.error }
				chosen={ chosen }
				onChange={ setChosen }
			/>
		</Question>
	);
}

function AuthorDialog( {
	author,
	onClose,
}: {
	author: Author | null;
	onClose: () => void;
} ) {
	const [ photo, setPhoto ] = useState( {
		id: author?.photo_id ?? 0,
		url: author?.photo_url ?? '',
	} );
	const [ isMerging, setMerging ] = useState( false );
	const desks = useDeskChoices();
	const links = getLinkNames();
	if ( isMerging && author ) {
		return <MergeQuestion author={ author } onClose={ onClose } />;
	}
	const form = {
		values: {
			display_name: author?.display_name ?? '',
			job_title: author?.job_title ?? '',
			biography: author?.biography ?? '',
			expertise: author?.expertise ?? '',
			slug: author?.slug ?? '',
			desk_id: String( author?.desk_id ?? 0 ),
			is_public: author?.is_public ?? true,
			...Object.fromEntries(
				Object.keys( links ).map( ( key ) => [
					`links:${ key }`,
					author?.links[ key ] ?? '',
				] )
			),
		},
		fields: [
			{
				name: 'display_name',
				label: __( 'Name', 'pressylo' ),
				kind: 'text' as const,
				isRequired: true,
				maxLength: 150,
				isHalf: true,
			},
			{
				name: 'job_title',
				label: __( 'Job title', 'pressylo' ),
				kind: 'text' as const,
				maxLength: 150,
				isHalf: true,
			},
			...( desks.length
				? [
						{
							name: 'desk_id',
							label: __( 'Desk', 'pressylo' ),
							kind: 'choice' as const,
							choices: [
								{
									value: '0',
									label: __( 'No desk', 'pressylo' ),
								},
								...desks,
							],
						},
					]
				: [] ),
			{
				name: 'biography',
				label: __( 'About the author', 'pressylo' ),
				kind: 'long_text' as const,
				maxLength: 5000,
			},
			{
				name: 'expertise',
				label: __( 'Knows a lot about', 'pressylo' ),
				kind: 'text' as const,
				help: __(
					'E.g. elections, climate. Search engines value it.',
					'pressylo'
				),
				maxLength: 500,
			},
			{
				name: 'is_public',
				label: __( 'Has a page on the website', 'pressylo' ),
				kind: 'switch' as const,
			},
			...Object.entries( links ).map( ( [ key, label ] ) => ( {
				name: `links:${ key }`,
				label,
				kind: 'text' as const,
				isExtra: true,
				isHalf: true,
				maxLength: 500,
			} ) ),
			{
				name: 'slug',
				label: __( 'Word in the address', 'pressylo' ),
				kind: 'text' as const,
				isExtra: true,
				maxLength: 150,
			},
		],
		prepare: ( values: Record< string, unknown > ) => ( {
			...Object.fromEntries(
				Object.entries( values ).filter(
					( [ name ] ) => ! name.startsWith( 'links:' )
				)
			),
			photo_id: photo.id,
			...( 'desk_id' in values && { desk_id: Number( values.desk_id ) } ),
			links: Object.fromEntries(
				Object.keys( links ).map( ( key ) => [
					key,
					values[ `links:${ key }` ],
				] )
			),
		} ),
		submitLabel: __( 'Save', 'pressylo' ),
		onCancel: onClose,
		onFinished: () => {
			showMessage( __( 'Saved.', 'pressylo' ) );
			onClose();
		},
		// The photo is not one of its fields.
		hasOtherParts: true,
		children: (
			<MediaField
				label={ __( 'Photo', 'pressylo' ) }
				url={ photo.url }
				onChange={ ( item ) =>
					setPhoto( {
						id: item?.id ?? 0,
						url: item?.preview_url ?? '',
					} )
				}
			/>
		),
	};
	return (
		<Dialog
			title={ author?.display_name ?? __( 'New author', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			{ author ? (
				<Form
					{ ...form }
					action={ updateAuthor }
					fixedInput={ {
						author_profile_id: author.id,
						version: author.version,
					} }
				/>
			) : (
				<Form { ...form } action={ createAuthor } />
			) }
			{ author && (
				<div className="border-t border-line pt-3">
					<Button icon={ Merge } onPress={ () => setMerging( true ) }>
						{ __( 'Merge with another', 'pressylo' ) }
					</Button>
				</div>
			) }
		</Dialog>
	);
}

export default function AuthorsScreen() {
	const { state, change } = useListState();
	const [ opened, setOpened ] = useState< Author | null >( null );
	return (
		<>
			<ListPage
				screen="authors"
				title={ __( 'Authors', 'pressylo' ) }
				description={ __(
					'The names above the articles, also of guests without an account.',
					'pressylo'
				) }
				action={ listAuthors }
				searchLabel={ __( 'Search by name', 'pressylo' ) }
				actions={
					<Button
						kind="main"
						icon={ UserPlus }
						onPress={ () => change( { new: '1' } ) }
					>
						{ __( 'New author', 'pressylo' ) }
					</Button>
				}
				columns={ [
					{
						key: 'name',
						label: __( 'Name', 'pressylo' ),
						isTitle: true,
						render: ( author ) => (
							<button
								type="button"
								onClick={ () => setOpened( author ) }
								className="flex min-h-11 items-center gap-3 text-start font-semibold hover:underline md:min-h-0"
							>
								{ author.photo_url ? (
									<img
										src={ author.photo_url }
										alt=""
										className="size-8 shrink-0 rounded-full object-cover"
									/>
								) : (
									<Avatar name={ author.display_name } />
								) }
								{ author.display_name }
							</button>
						),
					},
					{
						key: 'job_title',
						label: __( 'Job title', 'pressylo' ),
						render: ( { job_title: job } ) => job,
					},
					{
						key: 'account',
						label: __( 'Account', 'pressylo' ),
						render: ( { user_id: id, is_public: isPublic } ) => (
							<span className="flex flex-wrap gap-1">
								<Badge>
									{ id
										? __( 'Works here', 'pressylo' )
										: __( 'Guest', 'pressylo' ) }
								</Badge>
								{ ! isPublic && (
									<Badge>
										{ __( 'No page', 'pressylo' ) }
									</Badge>
								) }
							</span>
						),
					},
					{
						key: 'article_count',
						label: __( 'Articles', 'pressylo' ),
						isNumber: true,
						render: ( { article_count: count } ) =>
							formatNumber( count ),
					},
				] }
				empty={ {
					icon: Feather,
					title: __( 'No authors yet', 'pressylo' ),
					text: __(
						'Everybody who writes gets a profile with the first article.',
						'pressylo'
					),
				} }
			>
				<div className="mb-4 empty:hidden">
					<OldAuthors />
				</div>
			</ListPage>
			{ ( opened || state.new ) && (
				<AuthorDialog
					author={ opened }
					onClose={ () => {
						setOpened( null );
						change( { new: '' } );
					} }
				/>
			) }
		</>
	);
}
