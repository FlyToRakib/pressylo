/**
 * A whole draft from a topic. It opens in the editor, where one can watch it.
 */
import { type CustomFieldProps, Form, useSectionChoices } from '@pressylo/app';
import { formatMoney } from './ai-names';
import { Dialog } from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { getLanguages, getStoryFormats } from '../articles/article-names';
import { writeArticle } from './ai-actions';
import { getFileIds, SourceFiles } from './source-files';
import { useAi } from './use-ai';

const NOT_BY_AI = [ 'live_blog', 'video', 'audio', 'gallery', 'sponsored' ];

export function WriteDialog( {
	topic = '',
	source = '',
	onClose,
}: {
	topic?: string;
	/** Address of a page with the facts. */
	source?: string;
	onClose: () => void;
} ) {
	const navigate = useNavigate();
	const { canSearchWeb, articleCost } = useAi();
	const sections = useSectionChoices();
	return (
		<Dialog
			title={ __( 'Write with AI', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			<Form
				action={ writeArticle }
				refreshes={ [ 'articles' ] }
				values={ {
					topic,
					sources: source,
					file_ids: '',
					section_id: '0',
					story_format: 'standard',
					length: 500,
					is_web_search_allowed: canSearchWeb,
				} }
				fields={ [
					{
						name: 'topic',
						label: __( 'What is it about', 'pressylo' ),
						kind: 'text',
						maxLength: 300,
						isRequired: true,
					},
					{
						name: 'instruction',
						label: __( 'How to write it', 'pressylo' ),
						kind: 'long_text',
						maxLength: 2000,
						help: __(
							'For example: simple language, with a table of prices.',
							'pressylo'
						),
					},
					{
						name: 'material',
						label: __( 'Your facts and notes', 'pressylo' ),
						kind: 'long_text',
						maxLength: 30000,
						help: __(
							'A press release, quotes, numbers. AI uses only what stands here and in the sources.',
							'pressylo'
						),
					},
					{
						name: 'file_ids',
						label: __( 'Files with facts', 'pressylo' ),
						kind: 'custom',
						render: ( { value, onChange }: CustomFieldProps ) => (
							<SourceFiles
								value={ value }
								onChange={ onChange }
							/>
						),
					},
					{
						name: 'sources',
						label: __( 'Addresses of sources', 'pressylo' ),
						kind: 'long_text',
						maxLength: 5000,
						help: __(
							'One address on each line, at most 10.',
							'pressylo'
						),
					},
					...( canSearchWeb
						? [
								{
									name: 'is_web_search_allowed',
									label: __(
										'Search the internet for facts',
										'pressylo'
									),
									kind: 'switch' as const,
								},
							]
						: [] ),
					{
						name: 'section_id',
						label: __( 'Section', 'pressylo' ),
						kind: 'choice',
						isHalf: true,
						choices: [
							{
								value: '0',
								label: __( 'AI suggests one', 'pressylo' ),
							},
							...sections,
						],
					},
					{
						name: 'length',
						label: __( 'Length', 'pressylo' ),
						kind: 'number',
						unit: __( 'words', 'pressylo' ),
						minValue: 100,
						maxValue: 2500,
						isHalf: true,
					},
					{
						name: 'story_format',
						label: __( 'Kind', 'pressylo' ),
						kind: 'choice',
						isExtra: true,
						isHalf: true,
						choices: getStoryFormats().filter(
							( { value } ) => ! NOT_BY_AI.includes( value )
						),
					},
					{
						name: 'language',
						label: __( 'Language', 'pressylo' ),
						kind: 'choice',
						isExtra: true,
						isHalf: true,
						choices: [
							{
								value: '',
								label: __( 'As the website', 'pressylo' ),
							},
							...getLanguages(),
						],
					},
				] }
				prepare={ ( values ) => ( {
					...values,
					section_id: Number( values.section_id ),
					file_ids: getFileIds( values.file_ids ),
					sources: String( values.sources )
						.split( /\s+/ )
						.filter( Boolean ),
				} ) }
				findField={ ( path ) => path.split( '.' )[ 0 ] ?? path }
				submitLabel={ __( 'Write the draft', 'pressylo' ) }
				onCancel={ onClose }
				onFinished={ ( { article_id: id } ) =>
					void navigate( { to: `/articles/${ id }` } )
				}
			>
				{ articleCost !== null && (
					<p className="text-muted">
						{ sprintf(
							/* translators: %s: an amount of money. */
							__( 'An article costs about %s.', 'pressylo' ),
							formatMoney( articleCost )
						) }
					</p>
				) }
			</Form>
		</Dialog>
	);
}
