/**
 * All posts in social networks.
 */
import { ListPage } from '@pressylo/app';
import { can, useAction } from '@pressylo/data';
import { getButtonClasses } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Share2 } from 'lucide-react';
import { PostButtons, PostState } from './post-parts';
import { listAccounts, listPosts } from './social-actions';
import { getStates } from './social-names';

export default function SocialScreen() {
	const { data } = useAction( listAccounts, {} );
	const connect = can( 'manage_settings' ) && (
		<Link
			to="/settings/social"
			className={ getButtonClasses(
				data?.accounts.length ? 'normal' : 'main'
			) }
		>
			{ __( 'Accounts', 'pressylo' ) }
		</Link>
	);
	return (
		<ListPage
			screen="social"
			title={ __( 'Social networks', 'pressylo' ) }
			description={ __(
				'What was posted, what is planned and what went wrong. New posts are made in the article.',
				'pressylo'
			) }
			action={ listPosts }
			actions={ connect }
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
					name: 'account_id',
					label: __( 'Account', 'pressylo' ),
					choices: ( data?.accounts ?? [] ).map(
						( { id, label, name } ) => ( {
							value: String( id ),
							label: `${ label }, ${ name }`,
						} )
					),
				},
			] }
			columns={ [
				{
					key: 'headline',
					label: __( 'Article', 'pressylo' ),
					isTitle: true,
					render: ( { article_id: id, headline } ) => (
						<Link
							to={ `/articles/${ id }` }
							className="inline-flex min-h-11 items-center font-semibold wrap-anywhere hover:underline"
						>
							{ headline }
						</Link>
					),
				},
				{
					key: 'network',
					label: __( 'Account', 'pressylo' ),
					render: ( { label, account_name: name } ) =>
						`${ label }, ${ name }`,
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( post ) => <PostState post={ post } />,
				},
				{
					key: 'actions',
					label: __( 'Actions', 'pressylo' ),
					render: ( post ) => <PostButtons post={ post } />,
				},
			] }
			empty={ {
				icon: Share2,
				title: __( 'No posts yet', 'pressylo' ),
				text: __(
					'Connect your page or channel, then post from an article.',
					'pressylo'
				),
				action: connect || undefined,
			} }
		/>
	);
}
