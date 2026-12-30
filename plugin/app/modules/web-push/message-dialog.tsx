/**
 * A push message by hand: about an article, or with own words.
 */
import { ArticleChoice, type Found } from '@pressylo/app';
import {
	ActionError,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	Notice,
	RadioField,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { getPushAudience, sendPushMessage } from './push-actions';

type Audience = 'everyone' | 'breaking' | 'followers';

export function MessageDialog( { onClose }: { onClose: () => void } ) {
	const [ kind, setKind ] = useState( 'article' );
	const [ chosen, setChosen ] = useState< Found[] >( [] );
	const [ audience, setAudience ] = useState< Audience >( 'everyone' );
	const [ words, setWords ] = useState( { title: '', text: '', url: '' } );
	const isArticle = kind === 'article';
	const articleId = isArticle ? ( chosen[ 0 ]?.id ?? 0 ) : 0;
	const reach = useAction( getPushAudience, { article_id: articleId } );
	const send = useChange( sendPushMessage, {
		onFinished: () => {
			showMessage( __( 'The message is on its way.', 'pressylo' ) );
			onClose();
		},
	} );
	const errors = send.error instanceof ActionError ? send.error.fields : {};
	const goal =
		! isArticle && audience === 'followers' ? 'everyone' : audience;
	const count = reach.data?.[ goal ] ?? 0;
	return (
		<Dialog
			title={ __( 'New push message', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ send.error && (
				<Notice tone="danger">
					{ errors.audience ?? send.error.message }
				</Notice>
			) }
			<RadioField
				label={ __( 'What is it about?', 'pressylo' ) }
				value={ kind }
				onChange={ setKind }
				choices={ [
					{ value: 'article', label: __( 'An article', 'pressylo' ) },
					{
						value: 'words',
						label: __( 'Something else', 'pressylo' ),
					},
				] }
			/>
			{ isArticle ? (
				<ArticleChoice
					label={ __( 'Article', 'pressylo' ) }
					chosen={ chosen }
					isPublic
					onChange={ setChosen }
				/>
			) : (
				<>
					<TextField
						label={ __( 'Title', 'pressylo' ) }
						value={ words.title }
						maxLength={ 60 }
						error={ errors.title }
						isRequired
						onChange={ ( title ) =>
							setWords( { ...words, title } )
						}
					/>
					<TextField
						label={ __( 'Text', 'pressylo' ) }
						value={ words.text }
						maxLength={ 150 }
						error={ errors.text }
						isRequired
						onChange={ ( text ) => setWords( { ...words, text } ) }
					/>
					<TextField
						label={ __( 'Page that it opens', 'pressylo' ) }
						help={ __(
							'An address of your website. Empty opens the front page.',
							'pressylo'
						) }
						value={ words.url }
						maxLength={ 500 }
						error={ errors.url }
						onChange={ ( url ) => setWords( { ...words, url } ) }
					/>
				</>
			) }
			<RadioField
				label={ __( 'Who gets it?', 'pressylo' ) }
				value={ goal }
				onChange={ ( value ) => setAudience( value as Audience ) }
				choices={ [
					{ value: 'everyone', label: __( 'Everybody', 'pressylo' ) },
					{
						value: 'breaking',
						label: __( 'Who wants breaking news', 'pressylo' ),
					},
					...( isArticle
						? [
								{
									value: 'followers',
									label: __(
										'Who follows its section, topics or author',
										'pressylo'
									),
								},
							]
						: [] ),
				] }
			/>
			{ reach.data?.is_quiet && goal !== 'breaking' && (
				<Notice tone="warning">
					{ __(
						'It is the quiet time of your readers. Only breaking news can be sent now.',
						'pressylo'
					) }
				</Notice>
			) }
			<p aria-live="polite" className="text-muted">
				{ reach.data &&
					sprintf(
						/* translators: %s: number of devices. */
						_n(
							'%s device gets it.',
							'%s devices get it.',
							count,
							'pressylo'
						),
						formatNumber( count )
					) }
			</p>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ send.isPending }
					isDisabled={ isArticle && ! articleId }
					onPress={ () =>
						send.mutate( {
							audience: goal,
							...( isArticle
								? { article_id: articleId }
								: words ),
						} )
					}
				>
					{ __( 'Send now', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
