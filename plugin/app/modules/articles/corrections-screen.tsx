/**
 * Everything that was corrected in public.
 */
import { ListPage } from '@pressylo/app';
import { formatDateTime } from '@pressylo/data';
import { Badge } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { FilePenLine } from 'lucide-react';
import { listCorrections } from './article-actions';
import { nameArticle } from './article-names';
import { getCorrectionKinds } from './correction-names';
import { readPlainText } from './compare-texts';

export default function CorrectionsScreen() {
	return (
		<ListPage
			screen="corrections"
			title={ __( 'Corrections', 'pressylo' ) }
			description={ __(
				'What readers were told after publishing. To add one, open the article and its menu.',
				'pressylo'
			) }
			action={ listCorrections }
			filters={ [
				{
					name: 'correction_type',
					label: __( 'Kind', 'pressylo' ),
					choices: getCorrectionKinds().map(
						( { value, label } ) => ( { value, label } )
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
							className="inline-flex min-h-11 items-center font-semibold break-words hover:underline"
						>
							{ nameArticle( headline ) }
						</Link>
					),
				},
				{
					key: 'kind',
					label: __( 'Kind', 'pressylo' ),
					render: ( { correction_type: kind } ) => (
						<Badge
							tone={
								kind === 'retraction' ? 'danger' : 'neutral'
							}
						>
							{
								getCorrectionKinds().find(
									( { value } ) => value === kind
								)?.label
							}
						</Badge>
					),
				},
				{
					key: 'body',
					label: __( 'What readers see', 'pressylo' ),
					render: ( { body } ) => (
						<span className="line-clamp-3 break-words">
							{ readPlainText( body ) }
						</span>
					),
				},
				{
					key: 'person',
					label: __( 'Approved by', 'pressylo' ),
					render: ( { approved_by_name: name } ) => name,
				},
				{
					key: 'published_at',
					label: __( 'Published', 'pressylo' ),
					render: ( { published_at: moment } ) =>
						formatDateTime( moment ),
				},
			] }
			empty={ {
				icon: FilePenLine,
				title: __( 'No corrections', 'pressylo' ),
				text: __(
					'Corrections of published articles appear here.',
					'pressylo'
				),
			} }
		/>
	);
}
