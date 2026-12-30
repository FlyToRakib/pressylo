/**
 * Accounts of readers. They are private, so nothing of them can be exported.
 */
import { ListPage, Question } from '@pressylo/app';
import {
	formatDate,
	formatNumber,
	formatTimeAgo,
	type ListItem,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	getButtonClasses,
	Notice,
	showError,
	showMessage,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { UserRound } from 'lucide-react';
import { useState } from 'react';
import {
	deleteReader,
	getReaderNumbers,
	listReaders,
	reactivateReader,
	suspendReader,
} from './reader-actions';

type Reader = ListItem< 'readers.list_readers' >;

const getStates = () => [
	{
		value: 'active',
		label: __( 'Active', 'pressylo' ),
		tone: 'success' as const,
	},
	{
		value: 'unconfirmed',
		label: __( 'Not confirmed', 'pressylo' ),
		tone: 'neutral' as const,
	},
	{
		value: 'suspended',
		label: __( 'Blocked', 'pressylo' ),
		tone: 'danger' as const,
	},
];

function ReaderButtons( { reader }: { reader: Reader } ) {
	const [ isAsking, setAsking ] = useState( false );
	const suspend = useChange( suspendReader );
	const reactivate = useChange( reactivateReader );
	const remove = useChange( deleteReader, {
		onFinished: () => {
			setAsking( false );
			showMessage( __( 'The account is being deleted.', 'pressylo' ) );
		},
	} );
	const isBlocked = reader.status === 'suspended';
	const change = isBlocked ? reactivate : suspend;
	return (
		<span className="flex flex-wrap gap-2">
			<Button
				isPending={ change.isPending }
				onPress={ () =>
					change.mutate(
						{ user_id: reader.id },
						{ onError: showError }
					)
				}
			>
				{ isBlocked
					? __( 'Unblock', 'pressylo' )
					: __( 'Block', 'pressylo' ) }
			</Button>
			<Button kind="danger" onPress={ () => setAsking( true ) }>
				{ __( 'Delete', 'pressylo' ) }
			</Button>
			{ isAsking && (
				<Question
					title={ sprintf(
						/* translators: %s: name of a person. */
						__( 'Delete the account of "%s"?', 'pressylo' ),
						reader.name
					) }
					confirmLabel={ __( 'Delete', 'pressylo' ) }
					isPending={ remove.isPending }
					onClose={ () => setAsking( false ) }
					onConfirm={ () =>
						remove.mutate(
							{ user_id: reader.id },
							{ onError: showError }
						)
					}
				>
					{ __(
						'Everything that this person saved goes, too. This cannot be undone.',
						'pressylo'
					) }
				</Question>
			) }
		</span>
	);
}

function Numbers() {
	const { data } = useAction( getReaderNumbers, {} );
	if ( ! data ) {
		return null;
	}
	const { settings_url: url } = data;
	return (
		<div className="mb-4 grid gap-3">
			<p className="text-muted">
				{ sprintf(
					/* translators: 1: number of readers, 2: number of new readers. */
					__( '%1$s readers, %2$s new in 30 days.', 'pressylo' ),
					formatNumber( data.active ),
					formatNumber( data.new_in_30_days )
				) }
			</p>
			{ ! data.is_registration_open && (
				<Notice tone="info">
					<span className="flex flex-wrap items-center gap-3">
						{ __(
							'New readers cannot register. WordPress has a switch for it: "Anyone can register".',
							'pressylo'
						) }
						{ url && (
							<a href={ url } className={ getButtonClasses() }>
								{ __( 'Open the setting', 'pressylo' ) }
							</a>
						) }
					</span>
				</Notice>
			) }
		</div>
	);
}

export default function ReadersScreen() {
	const { data } = useAction( getReaderNumbers, {} );
	return (
		<ListPage
			screen="reader_accounts"
			title={ __( 'Reader accounts', 'pressylo' ) }
			description={ __(
				'People who save and follow on the website.',
				'pressylo'
			) }
			action={ listReaders }
			searchLabel={ __( 'Search by name or email', 'pressylo' ) }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getStates().map( ( { value, label } ) => ( {
						value,
						label,
					} ) ),
				},
			] }
			actions={
				data && (
					<a
						href={ data.account_url }
						target="_blank"
						rel="noreferrer"
						className={ getButtonClasses() }
					>
						{ __( 'Page for readers', 'pressylo' ) }
					</a>
				)
			}
			columns={ [
				{
					key: 'name',
					label: __( 'Name', 'pressylo' ),
					isTitle: true,
					render: ( reader ) => (
						<span className="grid">
							<span className="font-semibold wrap-anywhere">
								{ reader.name }
							</span>
							<span className="text-[13px] wrap-anywhere text-muted">
								{ reader.email }
							</span>
						</span>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => {
						const state = getStates().find(
							( { value } ) => value === status
						);
						return (
							<Badge tone={ state?.tone ?? 'neutral' }>
								{ state?.label ?? status }
							</Badge>
						);
					},
				},
				{
					key: 'created_at',
					label: __( 'Since', 'pressylo' ),
					render: ( reader ) => formatDate( reader.created_at ),
				},
				{
					key: 'last_visit_at',
					label: __( 'Last visit', 'pressylo' ),
					render: ( { last_visit_at: moment } ) =>
						moment ? formatTimeAgo( moment ) : '–',
				},
				{
					key: 'actions',
					label: __( 'Actions', 'pressylo' ),
					render: ( reader ) => <ReaderButtons reader={ reader } />,
				},
			] }
			empty={ {
				icon: UserRound,
				title: __( 'No readers yet', 'pressylo' ),
				text: __(
					'As soon as somebody makes an account on the website, you see it here.',
					'pressylo'
				),
			} }
		>
			<Numbers />
		</ListPage>
	);
}
