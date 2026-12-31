/**
 * Breaking news: a headline, one paragraph, and it is public. Everything else
 * can wait until afterwards.
 */
import { Form, useSectionChoices } from '@pressylo/app';
import { Card, PageHeader, showMessage } from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { publishBreakingNews } from './article-actions';

export default function BreakingNewsScreen() {
	const navigate = useNavigate();
	const sections = useSectionChoices();
	return (
		<>
			<PageHeader
				title={ __( 'Breaking news', 'pressylo' ) }
				description={ __(
					'Readers see it at once. You can add to it afterwards.',
					'pressylo'
				) }
			/>
			<Card className="max-w-180">
				<Form
					action={ publishBreakingNews }
					fields={ [
						{
							name: 'headline',
							label: __( 'Headline', 'pressylo' ),
							kind: 'text',
							maxLength: 300,
							isRequired: true,
						},
						{
							name: 'text',
							label: __( 'What has happened?', 'pressylo' ),
							kind: 'long_text',
							help: __( 'One paragraph is enough.', 'pressylo' ),
							maxLength: 5000,
							isRequired: true,
						},
						{
							name: 'main_section_id',
							label: __( 'Section', 'pressylo' ),
							kind: 'choice',
							choices: sections,
							isRequired: sections.length > 0,
						},
					] }
					prepare={ ( values ) => ( {
						...values,
						main_section_id: Number( values.main_section_id ),
					} ) }
					submitLabel={ __( 'Publish now', 'pressylo' ) }
					onFinished={ ( { id } ) => {
						showMessage(
							__( 'The article is on the website.', 'pressylo' )
						);
						void navigate( { to: `/articles/${ id }` } );
					} }
				/>
			</Card>
		</>
	);
}
