/**
 * Who may comment, and what waits. WordPress keeps these settings.
 */
import { Form, Loaded } from '@pressylo/app';
import { useAction } from '@pressylo/data';
import { Card, PageHeader, showMessage } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { getCommentRules, updateCommentRules } from './comment-actions';

export default function CommentsPage() {
	const rules = useAction( getCommentRules, {} );
	return (
		<>
			<PageHeader
				title={ __( 'Comments', 'pressylo' ) }
				description={ __(
					'Who may comment, and what waits for approval.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ rules ] }>
				{ () => (
					<Card>
						<Form
							action={ updateCommentRules }
							values={ rules.data! }
							fields={ [
								{
									name: 'is_open_at_first',
									label: __(
										'New articles can be commented on',
										'pressylo'
									),
									kind: 'switch',
								},
								{
									name: 'needs_account',
									label: __(
										'Only people with an account may comment',
										'pressylo'
									),
									kind: 'switch',
								},
								{
									name: 'all_wait',
									label: __(
										'Every comment waits for approval',
										'pressylo'
									),
									kind: 'switch',
								},
								{
									name: 'first_one_waits',
									label: __(
										'The first comment of a person waits',
										'pressylo'
									),
									kind: 'switch',
								},
								{
									name: 'closes_after_days',
									label: __(
										'Close comments after how many days',
										'pressylo'
									),
									help: __( '0 means never.', 'pressylo' ),
									kind: 'number',
									isHalf: true,
								},
								{
									name: 'most_links',
									label: __(
										'A comment waits from how many links on',
										'pressylo'
									),
									kind: 'number',
									isHalf: true,
								},
								{
									name: 'waiting_words',
									label: __(
										'These words make a comment wait',
										'pressylo'
									),
									help: __(
										'One word, email address or internet address in each line.',
										'pressylo'
									),
									kind: 'long_text',
									maxLength: 20000,
								},
								{
									name: 'blocked_words',
									label: __(
										'These words move a comment to the trash',
										'pressylo'
									),
									help: __(
										'One word, email address or internet address in each line.',
										'pressylo'
									),
									kind: 'long_text',
									maxLength: 20000,
								},
							] }
							submitLabel={ __( 'Save', 'pressylo' ) }
							onFinished={ () =>
								showMessage( __( 'Saved.', 'pressylo' ) )
							}
						/>
					</Card>
				) }
			</Loaded>
		</>
	);
}
