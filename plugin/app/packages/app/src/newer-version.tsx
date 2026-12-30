/**
 * Two people change the same record. Nobody overwrites the other: what only
 * one of them has changed is joined, and for the rest a person decides.
 */
import { useState } from 'react';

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
