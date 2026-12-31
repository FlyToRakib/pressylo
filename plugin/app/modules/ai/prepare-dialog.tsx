/**
 * Everything that AI would fill in, before anything is saved.
 */
import { useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Checkbox,
	Dialog,
	Notice,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { type ReactNode, useState } from 'react';
import { acceptSuggestions, type Prepared, prepareArticle } from './ai-actions';
import { Answer } from './answer';
import { useAnswer } from './use-ai';

type Values = Prepared[ 'values' ];
type Name = keyof Values;

/** Sentences that a person can still change. */
const TEXTS = {
	slug: 120,
	search_title: 110,
	search_description: 300,
	front_headline: 100,
	social_headline: 150,
	push_text: 150,
} as const;
type TextName = keyof typeof TEXTS;

const isText = ( name: Name ): name is TextName => name in TEXTS;

export const getFieldNames = (): Record< Name, string > => ( {
	main_section_id: __( 'Section', 'pressylo' ),
	topic_ids: __( 'Topics', 'pressylo' ),
	slug: __( 'Words in the address', 'pressylo' ),
	search_title: __( 'Title in search results', 'pressylo' ),
	search_description: __( 'Description in search results', 'pressylo' ),
	front_headline: __( 'Short headline', 'pressylo' ),
	social_headline: __( 'Headline in social networks', 'pressylo' ),
	push_text: __( 'Push message', 'pressylo' ),
	ad_mode: __( 'Only our own ads', 'pressylo' ),
	main_image_id: __( 'Main picture', 'pressylo' ),
	photo_descriptions: __( 'What can be seen in photos', 'pressylo' ),
	key_points: __( 'Key points', 'pressylo' ),
	links: __( 'Links to own articles', 'pressylo' ),
} );

const Lines = ( { lines }: { lines: string[] } ) => (
	<ul className="grid list-disc gap-1 ps-5">
		{ lines.map( ( line ) => (
			<li key={ line } className="wrap-anywhere">
				{ line }
			</li>
		) ) }
	</ul>
);

/**
 * What cannot be typed over is shown in words.
 *
 * @param name     Field.
 * @param prepared The whole answer.
 */
function describe( name: Name, prepared: Prepared ): ReactNode {
	const { values } = prepared;
	switch ( name ) {
		case 'main_section_id':
			return prepared.section_name;
		case 'topic_ids':
			return prepared.topic_names.join( ', ' );
		case 'ad_mode':
			return prepared.sensitive_reason;
		case 'photo_descriptions':
			return (
				<Lines
					lines={ values.photo_descriptions!.map(
						( { text } ) => text
					) }
				/>
			);
		case 'key_points':
			return <Lines lines={ values.key_points! } />;
		case 'links':
			return (
				<Lines
					lines={ values.links!.map( ( { words }, place ) =>
						sprintf(
							/* translators: 1: words in the text, 2: headline of another article. */
							__( '"%1$s" leads to: %2$s', 'pressylo' ),
							words,
							prepared.link_titles[ place ] ?? ''
						)
					) }
				/>
			);
		default:
			return null;
	}
}

function Suggestions( {
	prepared,
	articleId,
	task,
	getVersion,
	onAccepted,
	onClose,
}: PrepareProps & { prepared: Prepared } ) {
	const [ values, setValues ] = useState( prepared.values );
	const [ refused, setRefused ] = useState< Name[] >( [] );
	const accept = useChange( acceptSuggestions, {
		refreshes: [ 'articles', 'seo', 'workflow' ],
		onFinished: () => {
			showMessage( __( 'Saved. You can undo it.', 'pressylo' ) );
			onClose();
			onAccepted();
		},
	} );
	const { photos } = prepared;
	const names = Object.keys( prepared.values ) as Name[];
	const chosen = names.filter( ( name ) => ! refused.includes( name ) );
	const labels = getFieldNames();
	if ( ! names.length && ! photos.length ) {
		return (
			<>
				<p>
					{ __( 'Nothing is missing in this article.', 'pressylo' ) }
				</p>
				<ActionRow>
					<Button kind="main" onPress={ onClose }>
						{ __( 'Done', 'pressylo' ) }
					</Button>
				</ActionRow>
			</>
		);
	}
	return (
		<>
			{ accept.error && (
				<Notice tone="danger">{ accept.error.message }</Notice>
			) }
			<ul className="grid gap-4">
				{ names.map( ( name ) => {
					const isUsed = ! refused.includes( name );
					return (
						<li key={ name } className="grid gap-1.5">
							<Checkbox
								isSelected={ isUsed }
								onChange={ ( isOn ) =>
									setRefused(
										isOn
											? refused.filter(
													( one ) => one !== name
												)
											: [ ...refused, name ]
									)
								}
							>
								<strong>{ labels[ name ] }</strong>
							</Checkbox>
							<div className="ps-7">
								{ isText( name ) ? (
									<TextField
										label={ labels[ name ] }
										isLabelHidden
										isDisabled={ ! isUsed }
										rows={ 2 }
										maxLength={ TEXTS[ name ] }
										value={ values[ name ] ?? '' }
										onChange={ ( text ) =>
											setValues( {
												...values,
												[ name ]: text,
											} )
										}
									/>
								) : (
									describe( name, prepared )
								) }
							</div>
						</li>
					);
				} ) }
			</ul>
			{ prepared.new_topics.length > 0 && (
				<p className="text-muted">
					{ sprintf(
						/* translators: %s: names of topics. */
						__(
							'These topics would fit, but do not exist yet: %s',
							'pressylo'
						),
						prepared.new_topics.join( ', ' )
					) }
				</p>
			) }
			{ photos.length > 0 && (
				<fieldset className="grid gap-2">
					<legend className="mb-2 font-semibold">
						{ __(
							'A main picture from your library?',
							'pressylo'
						) }
					</legend>
					<div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
						{ photos.map( ( photo ) => {
							const isChosen = values.main_image_id === photo.id;
							return (
								<button
									key={ photo.id }
									type="button"
									aria-pressed={ isChosen }
									onClick={ () => {
										const { main_image_id: _old, ...rest } =
											values;
										setValues(
											isChosen
												? rest
												: {
														...rest,
														main_image_id: photo.id,
													}
										);
									} }
									className={ `grid content-start gap-1 rounded-md border-2 p-1 text-start text-[13px] ${
										isChosen
											? 'border-accent'
											: 'border-line'
									}` }
								>
									<img
										src={ photo.preview_url }
										alt=""
										loading="lazy"
										className="aspect-3/2 w-full rounded-sm object-cover"
									/>
									<span className="wrap-anywhere">
										{ photo.title }
									</span>
								</button>
							);
						} ) }
					</div>
				</fieldset>
			) }
			{ prepared.photo_words && ! photos.length && (
				<p className="text-muted">
					{ sprintf(
						/* translators: %s: some words. */
						__(
							'For a photo, search the library for: %s',
							'pressylo'
						),
						prepared.photo_words
					) }
				</p>
			) }
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ accept.isPending }
					isDisabled={ ! chosen.length && ! values.main_image_id }
					onPress={ () =>
						accept.mutate( {
							article_id: articleId,
							version: getVersion(),
							task,
							values: Object.fromEntries(
								[ ...chosen, 'main_image_id' as const ]
									.filter( ( name ) => values[ name ] )
									.map( ( name ) => [ name, values[ name ] ] )
							),
						} )
					}
				>
					{ __( 'Take these', 'pressylo' ) }
				</Button>
			</ActionRow>
		</>
	);
}

interface PrepareProps {
	articleId: number;
	/** Everything, or only what search engines miss. */
	task: 'preparation' | 'seo_repair';
	getVersion: () => number;
	onAccepted: () => void;
	onClose: () => void;
}

export function PrepareDialog( props: PrepareProps ) {
	const { articleId, task, onClose } = props;
	const question = useAnswer( prepareArticle, {
		article_id: articleId,
		task,
	} );
	return (
		<Dialog
			title={
				task === 'preparation'
					? __( 'Prepare the article', 'pressylo' )
					: __( 'Repair for search engines', 'pressylo' )
			}
			isOpen
			isWide
			onClose={ onClose }
		>
			<Answer question={ question }>
				{ question.data && (
					<Suggestions { ...props } prepared={ question.data } />
				) }
			</Answer>
		</Dialog>
	);
}
