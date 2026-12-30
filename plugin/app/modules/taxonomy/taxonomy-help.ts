import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'sections-topics-desks',
		title: __( 'Section, topic or desk?', 'pressylo' ),
		steps: [
			__(
				'A section is a part of the newspaper, such as Sport. Every article has one main section.',
				'pressylo'
			),
			__(
				'A topic is a word for what an article is about, such as a city or a person. An article can have many.',
				'pressylo'
			),
			__(
				'A desk is a team of people. Readers never see it.',
				'pressylo'
			),
		],
		keywords: __( 'category tag team', 'pressylo' ),
	},
	{
		key: 'delete-section',
		title: __( 'Delete a section', 'pressylo' ),
		permission: 'manage_sections',
		steps: [
			__( 'Open the section and press "Delete".', 'pressylo' ),
			__(
				'Choose the section that gets the articles. No article is lost.',
				'pressylo'
			),
			__(
				'The old address leads to the new section afterwards.',
				'pressylo'
			),
		],
	},
];

export default getArticles;
