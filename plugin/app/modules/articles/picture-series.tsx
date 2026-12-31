/**
 * Several pictures at the top of an article, in their order.
 */
import { MediaDialog, type MediaItem } from '@pressylo/app';
import { defineAction, useAction } from '@pressylo/data';
import { Button, IconButton, Notice } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowDown, ArrowUp, ImagePlus, X } from 'lucide-react';
import { useState } from 'react';

const MOST = 100;

const listMedia = defineAction( 'media_library.list_media', 'GET' );

export function PictureSeries( {
	ids,
	error,
	onChange,
}: {
	ids: number[];
	error: string | undefined;
	onChange: ( ids: number[] ) => void;
} ) {
	const [ isOpen, setOpen ] = useState( false );
	const [ added, setAdded ] = useState< MediaItem[] >( [] );
	const missing = ids.filter(
		( id ) => ! added.some( ( item ) => item.id === id )
	);
	const { data } = useAction(
		listMedia,
		{ filter: { ids: missing.slice( 0, MOST ) }, limit: MOST },
		{ isEnabled: missing.length > 0, keepsOld: true }
	);
	const known = [ ...added, ...( data?.items ?? [] ) ];
	const move = ( from: number, step: number ) => {
		const moved = [ ...ids ];
		moved.splice( from + step, 0, ...moved.splice( from, 1 ) );
		onChange( moved );
	};
	return (
		<div
			role="group"
			aria-label={ __( 'Pictures', 'pressylo' ) }
			className="grid gap-2"
		>
			{ error && <Notice tone="danger">{ error }</Notice> }
			{ ids.length > 0 && (
				<ol className="grid gap-1.5">
					{ ids.map( ( id, place ) => {
						const item = known.find( ( one ) => one.id === id );
						const name = item?.title || String( place + 1 );
						return (
							<li
								key={ id }
								className="flex items-center gap-1 rounded-md border border-line bg-card p-1"
							>
								<img
									src={ item?.preview_url || undefined }
									alt=""
									loading="lazy"
									className="h-10 w-14 shrink-0 rounded-sm bg-sunken object-cover"
								/>
								<span className="min-w-0 flex-1 truncate px-1 text-[13px]">
									{ name }
								</span>
								<IconButton
									icon={ ArrowUp }
									label={ sprintf(
										/* translators: %s: headline. */
										__( 'Up: %s', 'pressylo' ),
										name
									) }
									isDisabled={ place === 0 }
									onPress={ () => move( place, -1 ) }
								/>
								<IconButton
									icon={ ArrowDown }
									label={ sprintf(
										/* translators: %s: headline. */
										__( 'Down: %s', 'pressylo' ),
										name
									) }
									isDisabled={ place === ids.length - 1 }
									onPress={ () => move( place, 1 ) }
								/>
								<IconButton
									icon={ X }
									label={ sprintf(
										/* translators: %s: headline. */
										__( 'Take away: %s', 'pressylo' ),
										name
									) }
									onPress={ () =>
										onChange(
											ids.filter( ( one ) => one !== id )
										)
									}
								/>
							</li>
						);
					} ) }
				</ol>
			) }
			<div>
				<Button
					icon={ ImagePlus }
					isDisabled={ ids.length >= MOST }
					onPress={ () => setOpen( true ) }
				>
					{ __( 'Add pictures', 'pressylo' ) }
				</Button>
			</div>
			{ isOpen && (
				<MediaDialog
					title={ __( 'Add pictures', 'pressylo' ) }
					type="image"
					isMultiple
					onClose={ () => setOpen( false ) }
					onChoose={ ( items ) => {
						setOpen( false );
						setAdded( [ ...items, ...added ] );
						onChange(
							[
								...new Set( [
									...ids,
									...items.map( ( { id } ) => id ),
								] ),
							].slice( 0, MOST )
						);
					} }
				/>
			) }
		</div>
	);
}
