/**
 * Finds one of many, e.g. a person, by typing the beginning of the name.
 */
import {
	Button,
	ErrorState,
	FieldLabel,
	IconButton,
	SearchField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { X } from 'lucide-react';
import { useEffect, useState } from 'react';

export interface Found {
	id: number;
	name: string;
	/** A second line, so two people with one name can be told apart. */
	note?: string;
}

interface SearchChoiceProps {
	label: string;
	isRequired?: boolean;
	help?: string;
	/** Called when somebody has stopped typing. */
	onSearch: ( text: string ) => void;
	found: Found[];
	isSearching: boolean;
	error?: Error | null;
	chosen: Found[];
	onChange: ( chosen: Found[] ) => void;
	/** Without it only one can be chosen. */
	most?: number;
}

const LETTERS_NEEDED = 2;

export function SearchChoice( {
	label,
	isRequired,
	help,
	onSearch,
	found,
	isSearching,
	error,
	chosen,
	onChange,
	most = 1,
}: SearchChoiceProps ) {
	const [ text, setText ] = useState( '' );
	const isReady = text.trim().length >= LETTERS_NEEDED;
	useEffect( () => {
		const timer = setTimeout( () => onSearch( text.trim() ), 300 );
		return () => clearTimeout( timer );
		// Only typing starts the clock.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ text ] );
	const others = found.filter(
		( { id } ) => ! chosen.some( ( one ) => one.id === id )
	);
	return (
		<div className="grid content-start gap-1">
			<FieldLabel isRequired={ isRequired }>{ label }</FieldLabel>
			{ chosen.map( ( one ) => (
				<div
					key={ one.id }
					className="flex items-center justify-between gap-2 rounded-md bg-accent-subtle ps-3 text-accent-text"
				>
					<span className="min-w-0 font-semibold break-words">
						{ one.name }
					</span>
					<IconButton
						icon={ X }
						label={ __( 'Remove', 'pressylo' ) }
						onPress={ () =>
							onChange(
								chosen.filter( ( { id } ) => id !== one.id )
							)
						}
					/>
				</div>
			) ) }
			{ chosen.length < most && (
				// One block, so an empty list of hits makes no gap below the field.
				<div>
					<SearchField
						label={ label }
						placeholder={ __( 'Type a name', 'pressylo' ) }
						value={ text }
						onChange={ setText }
					/>
					{ help && (
						<span className="mt-1 block text-[13px] text-muted">
							{ help }
						</span>
					) }
					{ error && <ErrorState error={ error } /> }
					<div aria-live="polite">
						{ isReady && ! others.length && ! error && (
							<p className="px-3 py-2 text-muted">
								{ isSearching
									? __( 'Searching…', 'pressylo' )
									: __( 'Nothing was found.', 'pressylo' ) }
							</p>
						) }
						{ isReady && others.length > 0 && (
							<ul className="relative mt-1 max-h-60 overflow-y-auto rounded-md border border-line">
								{ others.map( ( one ) => (
									<li
										key={ one.id }
										className="border-b border-line last:border-b-0"
									>
										<Button
											kind="quiet"
											className="w-full justify-start rounded-none text-start text-ink"
											onPress={ () => {
												onChange( [ ...chosen, one ] );
												setText( '' );
											} }
										>
											<span className="min-w-0 break-words">
												{ one.name }
												{ one.note && (
													<small className="block font-normal text-muted">
														{ one.note }
													</small>
												) }
											</span>
										</Button>
									</li>
								) ) }
							</ul>
						) }
					</div>
				</div>
			) }
		</div>
	);
}
