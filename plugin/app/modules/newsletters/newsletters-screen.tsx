/**
 * All newsletters, and below them their issues.
 */
import { describeWeekPlan, ListPage } from '@pressylo/app';
import {
	formatDateTime,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	getButtonClasses,
	Notice,
	showError,
} from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Mail, Plus } from 'lucide-react';
import { getIssueStates, IssueState } from './issue-state';
import {
	createIssue,
	listIssues,
	listNewsletters,
	type Newsletter,
} from './newsletter-actions';

function NewsletterCard( { newsletter }: { newsletter: Newsletter } ) {
	const navigate = useNavigate();
	const create = useChange( createIssue, {
		onFinished: ( { id } ) =>
			void navigate( { to: `/newsletters/issues/${ id }` } ),
	} );
	const { subscriber_count: count, next_issue_at: next } = newsletter;
	return (
		<Card title={ newsletter.name }>
			<div className="grid gap-3">
				{ ! newsletter.is_active && (
					<div>
						<Badge tone="neutral">
							{ __( 'Switched off', 'pressylo' ) }
						</Badge>
					</div>
				) }
				<p>
					{ sprintf(
						/* translators: %s: number of people. */
						_n(
							'%s person gets it.',
							'%s people get it.',
							count,
							'pressylo'
						),
						formatNumber( count )
					) }
				</p>
				<p className="text-muted">
					{ next
						? sprintf(
								/* translators: 1: a day and a time, e.g. "Every day at 07:00". 2: date and time. */
								__( '%1$s. Next: %2$s.', 'pressylo' ),
								describeWeekPlan( newsletter.schedule ),
								formatDateTime( next )
							)
						: __(
								'Without a plan. You make each issue.',
								'pressylo'
							) }
				</p>
				<div className="flex flex-wrap gap-2">
					<Button
						icon={ Plus }
						isPending={ create.isPending }
						onPress={ () =>
							create.mutate(
								{ newsletter_id: newsletter.id },
								{ onError: showError }
							)
						}
					>
						{ __( 'New issue', 'pressylo' ) }
					</Button>
					<Link
						to={ `/newsletters/${ newsletter.id }` }
						aria-label={ sprintf(
							/* translators: %s: name of a newsletter. */
							__( 'Change %s', 'pressylo' ),
							newsletter.name
						) }
						className={ getButtonClasses( 'quiet' ) }
					>
						{ __( 'Change', 'pressylo' ) }
					</Link>
				</div>
			</div>
		</Card>
	);
}

export default function NewslettersScreen() {
	const { data } = useAction( listNewsletters, {} );
	const newsletters = data?.newsletters ?? [];
	return (
		<ListPage
			screen="newsletter_issues"
			title={ __( 'Newsletters', 'pressylo' ) }
			description={ __(
				'Your best articles, by email to those who want them.',
				'pressylo'
			) }
			action={ listIssues }
			filters={ [
				{
					name: 'newsletter_id',
					label: __( 'Newsletter', 'pressylo' ),
					choices: newsletters.map( ( { id, name } ) => ( {
						value: String( id ),
						label: name,
					} ) ),
				},
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getIssueStates().map( ( { value, label } ) => ( {
						value,
						label,
					} ) ),
				},
			] }
			actions={
				<>
					{ data && newsletters.length > 0 && (
						<a
							href={ data.page_url }
							target="_blank"
							rel="noreferrer"
							className={ getButtonClasses() }
						>
							{ __( 'Page for readers', 'pressylo' ) }
						</a>
					) }
					<Link
						to="/newsletters/new"
						className={ getButtonClasses( 'main' ) }
					>
						<Plus size={ 16 } aria-hidden />
						{ __( 'New newsletter', 'pressylo' ) }
					</Link>
				</>
			}
			columns={ [
				{
					key: 'subject',
					label: __( 'Issue', 'pressylo' ),
					isTitle: true,
					render: ( issue ) => (
						<span className="grid">
							<Link
								to={ `/newsletters/issues/${ issue.id }` }
								className="font-semibold wrap-anywhere hover:underline"
							>
								{ issue.subject ||
									__( 'Without a subject', 'pressylo' ) }
							</Link>
							<span className="text-[13px] text-muted">
								{ issue.newsletter_name }
							</span>
						</span>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => <IssueState status={ status } />,
				},
				{
					key: 'send_at',
					label: __( 'When', 'pressylo' ),
					render: ( { send_at: moment } ) =>
						moment ? formatDateTime( moment ) : '–',
				},
				{
					key: 'sent_count',
					label: __( 'Sent to', 'pressylo' ),
					render: ( { sent_count: count } ) =>
						count ? formatNumber( count ) : '–',
				},
				{
					key: 'click_count',
					label: __( 'Visits', 'pressylo' ),
					render: ( { click_count: count } ) =>
						count ? formatNumber( count ) : '–',
				},
			] }
			empty={ {
				icon: Mail,
				title: __( 'No issues yet', 'pressylo' ),
				text: newsletters.length
					? __(
							'Press "New issue" above. It is filled with articles at once.',
							'pressylo'
						)
					: __(
							'Make a newsletter first. Then readers can sign up for it.',
							'pressylo'
						),
			} }
		>
			{ data && (
				<div className="mb-4 grid gap-4">
					{ data.unconfirmed_count > 0 && (
						<Notice tone="info">
							{ sprintf(
								/* translators: %s: number of people. */
								_n(
									'%s person has signed up, but has not pressed the button in the email yet.',
									'%s people have signed up, but have not pressed the button in the email yet.',
									data.unconfirmed_count,
									'pressylo'
								),
								formatNumber( data.unconfirmed_count )
							) }
						</Notice>
					) }
					<div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
						{ newsletters.map( ( newsletter ) => (
							<NewsletterCard
								key={ newsletter.id }
								newsletter={ newsletter }
							/>
						) ) }
					</div>
				</div>
			) }
		</ListPage>
	);
}
