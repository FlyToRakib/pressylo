/**
 * Two people change the same record. Nobody overwrites the other: what only
 * one of them has changed is joined, and for the rest a person decides.
 */
import { Button, Notice } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import {
	createContext,
	Fragment,
	type ReactNode,
	useContext,
	useEffect,
	useState,
} from 'react';

export type Value = string | number | boolean;
export type Values = Record< string, Value >;

/** A field that both have changed, with the value of the other person. */
export type Differences = Record< string, Value >;

/**
 * Joins the own changes with those of somebody else.
 *
 * @param first  What the screen began with.
 * @param own    What stands in the fields now.
 * @param others What is saved now.
 */
export function joinVersions( first: Values, own: Values, others: Values ) {
	const taken: Values = {};
	const differences: Differences = {};
	for ( const [ name, other ] of Object.entries( others ) ) {
		if ( other === first[ name ] || other === own[ name ] ) {
			continue;
		}
		if ( own[ name ] === first[ name ] ) {
			taken[ name ] = other;
		} else {
			differences[ name ] = other;
		}
	}
	return { taken, differences };
}

/**
 * A record as it was when somebody opened it. A list that is read again
 * meanwhile brings a new version, and saving would overwrite it unseen.
 *
 * @param record Record.
 */
export function useOpened< Type >( record: Type ): Type {
	const [ opened ] = useState( () => record );
	return opened;
}

/** Tells the form around it whether there is something to lose. */
const ReportChanges = createContext< ( isChanged: boolean ) => void >(
	() => {}
);

/**
 * Keeps a form from being replaced while it has unsaved changes.
 *
 * @param isChanged Whether there is something to lose.
 */
export function useReportChanges( isChanged: boolean ) {
	const report = useContext( ReportChanges );
	useEffect( () => {
		report( isChanged );
		return () => report( false );
	}, [ report, isChanged ] );
}

/**
 * A form that begins anew with each version of its record. When somebody else
 * has saved while there are own changes, these stay, and the person decides.
 * The form must use "useLeaveWarning".
 *
 * @param props          Properties.
 * @param props.record   The newest version.
 * @param props.children Makes the form.
 */
export function FormOfVersion< Type extends { version: number | string } >( {
	record,
	children,
}: {
	record: Type;
	children: ( opened: Type ) => ReactNode;
} ) {
	const [ opened, setOpened ] = useState( record );
	const [ isChanged, setChanged ] = useState( false );
	const isNewer = record.version !== opened.version;
	if ( isNewer && ! isChanged ) {
		setOpened( record );
	}
	return (
		<ReportChanges.Provider value={ setChanged }>
			{ isNewer && isChanged && (
				<div className="mb-4">
					<Notice
						tone="warning"
						action={
							<Button onPress={ () => setOpened( record ) }>
								{ __( 'Show the new version', 'pressylo' ) }
							</Button>
						}
					>
						{ __(
							'This was changed meanwhile. What you typed is still here. Copy what you need, then continue with the new version.',
							'pressylo'
						) }
					</Notice>
				</div>
			) }
			<Fragment key={ opened.version }>{ children( opened ) }</Fragment>
		</ReportChanges.Provider>
	);
}
