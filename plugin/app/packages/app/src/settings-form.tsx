/**
 * One page of settings: cards with fields, and one bar to save them all.
 */
import {
	ActionError,
	defineAction,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ErrorState,
	UnsavedChanges,
	showError,
	showMessage,
	Skeleton,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { type ReactNode, useState } from 'react';
import { useLeaveWarning } from './leave-warning';

const getSettings = defineAction( 'platform.get_settings', 'GET' );
const updateSettings = defineAction( 'platform.update_settings', 'POST' );

type Values = Record< string, unknown >;

interface SettingsFormProps< Section extends object > {
	section: string;
	/** Called when saved, e.g. to load the page again. */
	onSaved?: () => void;
	children: ( tools: {
		values: Section;
		errors: Record< string, string >;
		change: ( changes: Partial< Section > ) => void;
		/** Names of secrets that are saved. Their values never leave the server. */
		savedSecrets: string[];
	} ) => ReactNode;
}

export function SettingsForm< Section extends object >( {
	section,
	onSaved,
	children,
}: SettingsFormProps< Section > ) {
	const settings = useAction( getSettings, { section } );
	const [ changes, setChanges ] = useState< Values >( {} );
	const update = useChange( updateSettings, {
		onFinished: () => {
			setChanges( {} );
			showMessage( __( 'The settings were saved.', 'pressylo' ) );
			onSaved?.();
		},
	} );
	const isChanged = Object.keys( changes ).length > 0;
	useLeaveWarning( isChanged );
	if ( settings.isPending ) {
		return <Skeleton lines={ 8 } />;
	}
	if ( settings.isError ) {
		return (
			<ErrorState
				error={ settings.error }
				onRetry={ () => void settings.refetch() }
			/>
		);
	}
	return (
		<div className="grid gap-4">
			{ children( {
				values: { ...settings.data.values, ...changes } as Section,
				errors:
					update.error instanceof ActionError
						? update.error.fields
						: {},
				savedSecrets: settings.data.set_secrets,
				change: ( added ) => setChanges( { ...changes, ...added } ),
			} ) }
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ update.isPending }
				onReset={ () => {
					setChanges( {} );
					update.reset();
				} }
				onSave={ () =>
					update.mutate(
						{ section, values: changes },
						{ onError: showError }
					)
				}
			/>
		</div>
	);
}
