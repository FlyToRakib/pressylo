/**
 * Brings people from another newsletter.
 */
import { SeveralChoices } from '@pressylo/app';
import { formatNumber, runAction } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	FileButton,
	Notice,
	showError,
	TextField,
} from '@pressylo/ui';
import { useQueryClient } from '@tanstack/react-query';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { type Person, readPeople } from './address-file';
import { importSubscribers, type Newsletter } from './newsletter-actions';

const AT_ONCE = 200;
const LARGEST_FILE = 20_000_000;

export function ImportDialog( {
	newsletters,
	onClose,
}: {
	newsletters: Newsletter[];
	onClose: () => void;
} ) {
	const queries = useQueryClient();
	const [ people, setPeople ] = useState< Person[] | null >( null );
	const [ chosen, setChosen ] = useState(
		newsletters.length === 1 ? [ String( newsletters[ 0 ]!.id ) ] : []
	);
	const [ consent, setConsent ] = useState( '' );
	const [ done, setDone ] = useState< number | null >( null );
	const [ result, setResult ] = useState< string | null >( null );
	const run = async () => {
		let added = 0;
		let skipped = 0;
		const wrong: string[] = [];
		try {
			for ( let at = 0; at < people!.length; at += AT_ONCE ) {
				setDone( at );
				const part = await runAction( importSubscribers, {
					people: people!.slice( at, at + AT_ONCE ),
					newsletter_ids: chosen.map( Number ),
					consent_text: consent,
				} );
				added += part.added_count;
				skipped += part.skipped_count;
				wrong.push( ...part.wrong );
			}
			setResult(
				sprintf(
					/* translators: 1: number of people added, 2: number of people left out, 3: number of wrong addresses. */
					__(
						'%1$s added. %2$s left out, because they are there already or have left. %3$s wrong addresses.',
						'pressylo'
					),
					formatNumber( added ),
					formatNumber( skipped ),
					formatNumber( wrong.length )
				)
			);
		} catch ( error ) {
			showError( error );
		}
		setDone( null );
		void queries.invalidateQueries();
	};
	return (
		<Dialog
			title={ __( 'Add from a file', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ result ? (
				<>
					<Notice tone="success">{ result }</Notice>
					<ActionRow>
						<Button kind="main" onPress={ onClose }>
							{ __( 'Close', 'pressylo' ) }
						</Button>
					</ActionRow>
				</>
			) : (
				<>
					<p>
						{ __(
							'Save the people of your old newsletter as a CSV file and choose it here. Only add people who agreed to get emails.',
							'pressylo'
						) }
					</p>
					<div className="flex flex-wrap items-center gap-3">
						<FileButton
							accept=".csv,.txt,.tsv,text/csv,text/plain"
							onChoose={ ( file ) => {
								if ( file.size > LARGEST_FILE ) {
									showError(
										new Error(
											__(
												'This file is too large.',
												'pressylo'
											)
										)
									);
									return;
								}
								void file
									.text()
									.then( ( text ) =>
										setPeople( readPeople( text ) )
									);
							} }
						>
							{ __( 'Choose a file', 'pressylo' ) }
						</FileButton>
						<span aria-live="polite">
							{ people &&
								sprintf(
									/* translators: %s: number of email addresses. */
									_n(
										'%s address found',
										'%s addresses found',
										people.length,
										'pressylo'
									),
									formatNumber( people.length )
								) }
						</span>
					</div>
					<SeveralChoices
						label={ __( 'For which newsletters?', 'pressylo' ) }
						choices={ newsletters.map( ( { id, name } ) => ( {
							value: String( id ),
							label: name,
						} ) ) }
						value={ chosen }
						onChange={ setChosen }
					/>
					<TextField
						label={ __( 'How did they agree?', 'pressylo' ) }
						help={ __(
							'E.g. "Form on our old website, 2025". It is kept with each person, because the law may ask for it.',
							'pressylo'
						) }
						value={ consent }
						maxLength={ 400 }
						isRequired
						onChange={ setConsent }
					/>
					<ActionRow>
						<Button onPress={ onClose }>
							{ __( 'Cancel', 'pressylo' ) }
						</Button>
						<Button
							kind="main"
							isPending={ done !== null }
							isDisabled={
								! people?.length ||
								! chosen.length ||
								consent.trim().length < 10
							}
							onPress={ () => void run() }
						>
							{ __( 'Add', 'pressylo' ) }
						</Button>
					</ActionRow>
				</>
			) }
		</Dialog>
	);
}
