import { Dialog } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { getNewCommands } from './shortcuts';

const Key = ( { children }: { children: string } ) => (
	<kbd className="rounded-sm border border-line-strong px-1.5 font-mono text-xs">
		{ children }
	</kbd>
);

export default function ShortcutList( { onClose }: { onClose: () => void } ) {
	const rows: Array< [ keys: string[], label: string ] > = [
		[ [ 'Ctrl', 'K' ], __( 'Search or jump to a page', 'pressylo' ) ],
		[ [ '/' ], __( 'Search', 'pressylo' ) ],
		[ [ 'G', 'H' ], __( 'Go to Home', 'pressylo' ) ],
		[ [ 'G', 'S' ], __( 'Go to Settings', 'pressylo' ) ],
		...getNewCommands()
			.filter( ( { shortcut } ) => shortcut )
			.map( ( { shortcut, label } ): [ string[], string ] => [
				[ 'N', shortcut!.toUpperCase() ],
				label,
			] ),
		[ [ '?' ], __( 'Show this list', 'pressylo' ) ],
		[ [ 'Esc' ], __( 'Close', 'pressylo' ) ],
	];
	return (
		<Dialog
			title={ __( 'Keyboard shortcuts', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<dl className="grid gap-2">
				{ rows.map( ( [ keys, label ] ) => (
					<div key={ label } className="flex justify-between gap-4">
						<dt>{ label }</dt>
						<dd className="flex shrink-0 items-center gap-1">
							{ keys.map( ( key ) => (
								<Key key={ key }>{ key }</Key>
							) ) }
						</dd>
					</div>
				) ) }
			</dl>
		</Dialog>
	);
}
