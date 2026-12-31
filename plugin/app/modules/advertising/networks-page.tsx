/**
 * Accounts at ad networks, and the file that names who may sell our ads.
 */
import { Loaded } from '@pressylo/app';
import { ActionError, useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Card,
	Notice,
	PageHeader,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import {
	type AdNetworkFacts,
	getAdNetworks,
	updateAdNetwork,
	updateAdsTxt,
} from './ad-actions';

type Network = AdNetworkFacts[ 'networks' ][ number ];

function NetworkCard( { network }: { network: Network } ) {
	const [ account, setAccount ] = useState( network.account );
	const save = useChange( updateAdNetwork, {
		onFinished: () => showMessage( __( 'Saved.', 'pressylo' ) ),
	} );
	const wrong =
		save.error instanceof ActionError ? save.error.fields.account : '';
	return (
		<Card
			title={ network.label }
			action={
				network.account && (
					<Badge tone="success">
						{ __( 'Connected', 'pressylo' ) }
					</Badge>
				)
			}
		>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					save.mutate( { network: network.key, account } );
				} }
			>
				{ save.error && ! wrong && (
					<Notice tone="danger">{ save.error.message }</Notice>
				) }
				<TextField
					label={ network.account_label }
					help={ network.account_help }
					value={ account }
					maxLength={ 60 }
					error={ wrong || undefined }
					onChange={ setAccount }
				/>
				<ActionRow>
					<Button
						type="submit"
						isDisabled={ account === network.account }
						isPending={ save.isPending }
					>
						{ __( 'Save', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Card>
	);
}

/** What the owner has to do outside Pressylo. */
const ConsentCard = () => (
	<Card title={ __( 'Before you show ads of Google', 'pressylo' ) }>
		<ul className="grid list-disc gap-2 ps-5">
			<li>
				{ __(
					'Readers in the European Economic Area, the United Kingdom and Switzerland must agree to personal ads. Google accepts only consent tools that it has certified. Install one of them as a plugin.',
					'pressylo'
				) }{ ' ' }
				<a
					href="https://support.google.com/adsense/answer/13554116"
					target="_blank"
					rel="noreferrer"
					className="font-semibold text-accent-text underline"
				>
					{ __( 'List of Google', 'pressylo' ) }
				</a>
			</li>
			<li>
				{ __(
					'Until a reader agrees, nothing is loaded from Google. You choose this under “Rules”.',
					'pressylo'
				) }
			</li>
			<li>
				{ __(
					'Your privacy page must name the cookies of Google. A text for it stands in the WordPress admin under Settings, Privacy, Policy Guide.',
					'pressylo'
				) }
			</li>
		</ul>
	</Card>
);

function AdsTxtCard( { file }: { file: AdNetworkFacts[ 'ads_txt' ] } ) {
	const [ text, setText ] = useState( file.own_text );
	const save = useChange( updateAdsTxt, {
		onFinished: () => showMessage( __( 'Saved.', 'pressylo' ) ),
	} );
	const wrong =
		save.error instanceof ActionError ? save.error.fields.text : '';
	return (
		<Card
			title="ads.txt"
			action={
				<a
					href={ file.url }
					target="_blank"
					rel="noreferrer"
					className="inline-flex min-h-11 items-center font-semibold text-accent-text hover:underline md:min-h-6"
				>
					{ __( 'Open the file', 'pressylo' ) }
				</a>
			}
		>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					save.mutate( { text } );
				} }
			>
				<p className="text-muted">
					{ __(
						'Buyers of ads read here who may sell yours. Lines of connected networks are added by themselves.',
						'pressylo'
					) }
				</p>
				{ file.problems.length > 0 && (
					<Notice tone="warning">
						{ file.problems.map( ( problem ) => (
							<p key={ problem }>{ problem }</p>
						) ) }
					</Notice>
				) }
				{ save.error && ! wrong && (
					<Notice tone="danger">{ save.error.message }</Notice>
				) }
				<TextField
					label={ __( 'More lines', 'pressylo' ) }
					help={ __(
						'One seller in each line, as the network tells you.',
						'pressylo'
					) }
					value={ text }
					rows={ 5 }
					maxLength={ 60_000 }
					error={ wrong || undefined }
					onChange={ setText }
				/>
				<ActionRow>
					<Button
						type="submit"
						isDisabled={ text === file.own_text }
						isPending={ save.isPending }
					>
						{ __( 'Save', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Card>
	);
}

export default function NetworksPage() {
	const facts = useAction( getAdNetworks, {} );
	return (
		<>
			<PageHeader
				title={ __( 'Ad networks', 'pressylo' ) }
				description={ __(
					'A network fills places that you have not sold yourself. Connect it, then make a campaign of the kind “Ad network”.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ facts ] }>
				{ () => (
					<div className="grid gap-4">
						{ facts.data!.networks.map( ( network ) => (
							<NetworkCard
								key={ network.key }
								network={ network }
							/>
						) ) }
						<ConsentCard />
						<AdsTxtCard file={ facts.data!.ads_txt } />
					</div>
				) }
			</Loaded>
		</>
	);
}
