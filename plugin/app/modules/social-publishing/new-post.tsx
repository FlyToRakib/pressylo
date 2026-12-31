/**
 * Posts an article now or later.
 */
import { MomentField } from '@pressylo/app';
import {
	ActionError,
	type ActionInput,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	Notice,
	SelectField,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import {
	type Account,
	listAccounts,
	publishPost,
	schedulePost,
} from './social-actions';
import { PostPreview } from './post-preview';
import { getImages } from './social-names';

type Image = NonNullable<
	ActionInput< 'social_publishing.publish_social_post' >[ 'image' ]
>;

export function NewPost( {
	articleId,
	isPublic,
	account,
	onClose,
}: {
	articleId: number;
	isPublic: boolean;
	account: Account;
	onClose: () => void;
} ) {
	const { data } = useAction( listAccounts, {} );
	const [ text, setText ] = useState( account.options.text );
	const [ image, setImage ] = useState< Image >( account.options.image );
	const [ when, setWhen ] = useState( 'now' );
	const [ moment, setMoment ] = useState( '' );
	const finished = ( message: string ) => ( {
		onFinished: () => {
			showMessage( message );
			onClose();
		},
	} );
	const publish = useChange(
		publishPost,
		finished( __( 'It is being posted.', 'pressylo' ) )
	);
	const plan = useChange(
		schedulePost,
		finished( __( 'The post was planned.', 'pressylo' ) )
	);
	const error = publish.error ?? plan.error;
	const errors = error instanceof ActionError ? error.fields : {};
	const isLater = when === 'later';
	const input = {
		article_id: articleId,
		account_id: account.id,
		// The same text follows later changes of the account.
		text: text === account.options.text ? '' : text,
		image,
	};
	return (
		<Dialog
			title={ sprintf(
				/* translators: 1: name of a network, 2: name of the account. */
				__( '%1$s: %2$s', 'pressylo' ),
				account.label,
				account.name
			) }
			isOpen
			onClose={ onClose }
		>
			<div className="grid gap-4">
				{ error && <Notice tone="danger">{ error.message }</Notice> }
				<TextField
					label={ __( 'Text', 'pressylo' ) }
					help={ sprintf(
						/* translators: 1: words in braces, 2: number of characters. */
						__(
							'%1$s are filled from the article. At most %2$d characters.',
							'pressylo'
						),
						'{headline} {summary} {section} {url}',
						account.text_limit
					) }
					value={ text }
					rows={ 5 }
					maxLength={ 5000 }
					error={ errors.text }
					onChange={ setText }
				/>
				<SelectField
					label={ __( 'Picture', 'pressylo' ) }
					choices={ getImages() }
					value={ image }
					onChange={ ( value ) => setImage( value as Image ) }
				/>
				<PostPreview input={ input } limit={ account.text_limit } />
				<SelectField
					label={ __( 'When', 'pressylo' ) }
					choices={ [
						{
							value: 'now',
							label: isPublic
								? __( 'Now', 'pressylo' )
								: __(
										'When the article is published',
										'pressylo'
									),
						},
						{
							value: 'later',
							label: __( 'At a chosen time', 'pressylo' ),
						},
					] }
					value={ when }
					onChange={ setWhen }
				/>
				{ isLater && (
					<MomentField
						label={ __( 'Time', 'pressylo' ) }
						value={ moment }
						error={ errors.send_at }
						onChange={ ( value ) => setMoment( value ?? '' ) }
					/>
				) }
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						kind="main"
						isPending={ publish.isPending || plan.isPending }
						isDisabled={ ! data || ( isLater && ! moment ) }
						onPress={ () => {
							if ( isPublic && ! isLater ) {
								publish.mutate( input );
							} else {
								plan.mutate( {
									...input,
									...( isLater && { send_at: moment } ),
								} );
							}
						} }
					>
						{ isPublic && ! isLater
							? __( 'Post now', 'pressylo' )
							: __( 'Plan the post', 'pressylo' ) }
					</Button>
				</ActionRow>
			</div>
		</Dialog>
	);
}
