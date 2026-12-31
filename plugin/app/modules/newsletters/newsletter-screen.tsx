/**
 * One newsletter: its name, its plan and what stands in it.
 */
import {
	Loaded,
	Question,
	SeveralChoices,
	useLeaveWarning,
	useSectionChoices,
	WeekPlanFields,
	RecordHistory,
} from '@pressylo/app';
import { ActionError, useAction, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	Notice,
	PageHeader,
	RadioField,
	SelectField,
	showMessage,
	Switch,
	TextField,
} from '@pressylo/ui';
import { useNavigate, useParams } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
	createNewsletter,
	deleteNewsletter,
	listNewsletters,
	type Newsletter,
	updateNewsletter,
} from './newsletter-actions';

type Draft = Omit<
	Newsletter,
	'id' | 'version' | 'next_issue_at' | 'subscriber_count'
>;

const EMPTY: Draft = {
	name: '',
	description: '',
	design: 'pictures',
	is_scheduled: true,
	schedule: { days: 'every_day', weekday: 1, time: '07:00' },
	fill_rule: { source: 'newest', section_ids: [], count: 8 },
	is_automatic: false,
	counts_opens: false,
	is_active: true,
};

const pick = ( newsletter: Newsletter ): Draft => ( {
	name: newsletter.name,
	description: newsletter.description,
	design: newsletter.design,
	is_scheduled: newsletter.is_scheduled,
	schedule: newsletter.schedule,
	fill_rule: newsletter.fill_rule,
	is_automatic: newsletter.is_automatic,
	counts_opens: newsletter.counts_opens,
	is_active: newsletter.is_active,
} );

function NewsletterForm( {
	newsletter,
}: {
	newsletter?: Newsletter | undefined;
} ) {
	const navigate = useNavigate();
	const sections = useSectionChoices();
	const [ first ] = useState( newsletter ? pick( newsletter ) : EMPTY );
	const [ values, setValues ] = useState( first );
	const [ isRemoving, setRemoving ] = useState( false );
	const options = {
		onFinished: () => {
			showMessage( __( 'Saved.', 'pressylo' ) );
			void navigate( { to: '/newsletters', ignoreBlocker: true } );
		},
	};
	const create = useChange( createNewsletter, options );
	const update = useChange( updateNewsletter, options );
	const remove = useChange( deleteNewsletter, options );
	useLeaveWarning( JSON.stringify( values ) !== JSON.stringify( first ) );
	const save = newsletter ? update : create;
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const set = ( changes: Partial< Draft > ) =>
		setValues( { ...values, ...changes } );
	const { fill_rule: rule } = values;
	const setRule = ( changes: Partial< typeof rule > ) =>
		set( { fill_rule: { ...rule, ...changes } } );
	return (
		<form
			className="grid gap-4"
			onSubmit={ ( submitted ) => {
				submitted.preventDefault();
				if ( newsletter ) {
					update.mutate( {
						...values,
						newsletter_id: newsletter.id,
						version: newsletter.version,
					} );
				} else {
					create.mutate( values );
				}
			} }
		>
			<PageHeader
				title={ newsletter?.name ?? __( 'New newsletter', 'pressylo' ) }
				history={
					newsletter && (
						<RecordHistory
							type="newsletter"
							id={ newsletter.id }
							permission="manage_newsletters"
						/>
					)
				}
				actions={
					<>
						{ newsletter && (
							<Button
								icon={ Trash2 }
								onPress={ () => setRemoving( true ) }
							>
								{ __( 'Delete', 'pressylo' ) }
							</Button>
						) }
						<Button
							type="submit"
							kind="main"
							isPending={ save.isPending }
						>
							{ __( 'Save', 'pressylo' ) }
						</Button>
					</>
				}
			/>
			{ save.error && (
				<Notice tone="danger">{ save.error.message }</Notice>
			) }
			<Card title={ __( 'What readers see', 'pressylo' ) }>
				<div className="grid gap-4">
					<TextField
						label={ __( 'Name', 'pressylo' ) }
						value={ values.name }
						maxLength={ 120 }
						error={ errors.name }
						isRequired
						onChange={ ( name ) => set( { name } ) }
					/>
					<TextField
						label={ __( 'One sentence about it', 'pressylo' ) }
						help={ __(
							'It stands beside the name in the form to sign up.',
							'pressylo'
						) }
						value={ values.description }
						maxLength={ 300 }
						error={ errors.description }
						onChange={ ( description ) => set( { description } ) }
					/>
					<RadioField
						label={ __( 'Look', 'pressylo' ) }
						value={ values.design }
						onChange={ ( design ) =>
							set( { design: design as Draft[ 'design' ] } )
						}
						choices={ [
							{
								value: 'pictures',
								label: __( 'With pictures', 'pressylo' ),
							},
							{
								value: 'headlines',
								label: __( 'Only words', 'pressylo' ),
							},
						] }
					/>
					<Switch
						isSelected={ values.is_active }
						onChange={ ( isOn ) => set( { is_active: isOn } ) }
					>
						{ __( 'Readers can sign up', 'pressylo' ) }
					</Switch>
				</div>
			</Card>
			<Card title={ __( 'Which articles', 'pressylo' ) }>
				<div className="grid gap-4">
					<div className="grid gap-4 sm:grid-cols-2">
						<SelectField
							label={ __( 'Fill each issue with', 'pressylo' ) }
							choices={ [
								{
									value: 'newest',
									label: __(
										'The newest articles',
										'pressylo'
									),
								},
								{
									value: 'most_read',
									label: __(
										'The most read articles',
										'pressylo'
									),
								},
							] }
							value={ rule.source ?? 'newest' }
							onChange={ ( source ) =>
								setRule( {
									source: source as 'newest' | 'most_read',
								} )
							}
						/>
						<SelectField
							label={ __( 'How many', 'pressylo' ) }
							choices={ [ 3, 5, 8, 10, 15, 20, 30 ]
								.concat( rule.count ?? [] )
								.filter(
									( one, place, all ) =>
										all.indexOf( one ) === place
								)
								.sort( ( one, other ) => one - other )
								.map( ( count ) => ( {
									value: String( count ),
									label: String( count ),
								} ) ) }
							value={ String( rule.count ?? 8 ) }
							onChange={ ( count ) =>
								setRule( { count: Number( count ) } )
							}
						/>
					</div>
					{ sections.length > 0 && (
						<SeveralChoices
							label={ __(
								'Only from these sections (none means all)',
								'pressylo'
							) }
							choices={ sections }
							value={ ( rule.section_ids ?? [] ).map( String ) }
							onChange={ ( chosen ) =>
								setRule( { section_ids: chosen.map( Number ) } )
							}
						/>
					) }
				</div>
			</Card>
			<Card title={ __( 'When', 'pressylo' ) }>
				<div className="grid gap-4">
					<Switch
						isSelected={ values.is_scheduled }
						onChange={ ( isOn ) => set( { is_scheduled: isOn } ) }
					>
						{ __( 'Make an issue by a plan', 'pressylo' ) }
					</Switch>
					{ values.is_scheduled && (
						<>
							<WeekPlanFields
								plan={ values.schedule }
								errors={ errors }
								onChange={ ( schedule ) => set( { schedule } ) }
							/>
							<RadioField
								label={ __( 'And then?', 'pressylo' ) }
								value={ values.is_automatic ? 'send' : 'wait' }
								onChange={ ( choice ) =>
									set( { is_automatic: choice === 'send' } )
								}
								choices={ [
									{
										value: 'wait',
										label: __(
											'Tell us, and wait until a person sends it',
											'pressylo'
										),
									},
									{
										value: 'send',
										label: __(
											'Send it at once, without a look',
											'pressylo'
										),
									},
								] }
							/>
						</>
					) }
					<Switch
						isSelected={ values.counts_opens }
						onChange={ ( isOn ) => set( { counts_opens: isOn } ) }
					>
						{ __(
							'Count how often an issue is opened',
							'pressylo'
						) }
					</Switch>
					<p className="text-muted">
						{ __(
							'Only a number is kept, never who it was. Many mail programs open pictures by themselves, so the number is a guess.',
							'pressylo'
						) }
					</p>
				</div>
			</Card>
			{ newsletter && isRemoving && (
				<Question
					title={ __( 'Delete this newsletter?', 'pressylo' ) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					error={ remove.error }
					onClose={ () => setRemoving( false ) }
					onConfirm={ () =>
						remove.mutate( { newsletter_id: newsletter.id } )
					}
				>
					{ __(
						'All its issues and sign-ups go, too. This cannot be undone. To pause it, switch it off instead.',
						'pressylo'
					) }
				</Question>
			) }
		</form>
	);
}

export default function NewsletterScreen() {
	const { id } = useParams( { strict: false } ) as { id?: string };
	const known = useAction( listNewsletters, {} );
	return (
		<Loaded questions={ [ known ] }>
			{ () => {
				const newsletter = known.data!.newsletters.find(
					( one ) => String( one.id ) === id
				);
				return id && ! newsletter ? (
					<Notice tone="warning">
						{ __(
							'This newsletter does not exist any more.',
							'pressylo'
						) }
					</Notice>
				) : (
					<NewsletterForm
						key={ newsletter?.version ?? 0 }
						newsletter={ newsletter }
					/>
				);
			} }
		</Loaded>
	);
}
