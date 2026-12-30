/**
 * Hide items and change their order, with buttons: works with a finger, a
 * mouse and the keyboard.
 */
import { type NavItem, usePreferences } from '@pressylo/app';
import { ActionRow, Button, Checkbox, Dialog, IconButton } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowDown, ArrowUp, Pin, PinOff } from 'lucide-react';
import { useState } from 'react';
import {
	getAllowedItems,
	getGroupLabels,
	groupItems,
	orderItems,
} from './navigation';

/** Without these nobody finds the way back. */
const ALWAYS_SHOWN = [ 'home', 'settings' ];

export default function CustomizeMenu( { onClose }: { onClose: () => void } ) {
	const { preferences, change } = usePreferences();
	const [ items, setItems ] = useState( () =>
		orderItems( getAllowedItems(), preferences.item_order )
	);
	const [ hidden, setHidden ] = useState( preferences.hidden_items );
	const [ pinned, setPinned ] = useState( preferences.pinned_items );
	const move = ( item: NavItem, step: 1 | -1 ) => {
		const group = items.filter( ( other ) => other.group === item.group );
		const other = group[ group.indexOf( item ) + step ];
		if ( other ) {
			setItems(
				items.map( ( current ) => {
					if ( current === item ) {
						return other;
					}
					return current === other ? item : current;
				} )
			);
		}
	};
	return (
		<Dialog
			title={ __( 'Customize the menu', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ groupItems( items )
				.filter( ( { items: inGroup } ) => inGroup.length > 0 )
				.map( ( { group, items: inGroup } ) => (
					<fieldset key={ group }>
						<legend className="mb-1 text-[13px] font-semibold text-subtle">
							{ getGroupLabels()[ group ] }
						</legend>
						{ inGroup.map( ( item, place ) => (
							<div
								key={ item.key }
								className="flex items-center gap-1"
							>
								<div className="flex-1">
									<Checkbox
										isSelected={
											! hidden.includes( item.key )
										}
										isDisabled={ ALWAYS_SHOWN.includes(
											item.key
										) }
										onChange={ ( isShown ) =>
											setHidden(
												isShown
													? hidden.filter(
															( key ) =>
																key !== item.key
														)
													: [ ...hidden, item.key ]
											)
										}
									>
										{ item.label }
									</Checkbox>
								</div>
								<IconButton
									icon={
										pinned.includes( item.key )
											? PinOff
											: Pin
									}
									label={
										pinned.includes( item.key )
											? sprintf(
													/* translators: %s: name of a page. */
													__(
														'Unpin "%s"',
														'pressylo'
													),
													item.label
												)
											: sprintf(
													/* translators: %s: name of a page. */
													__(
														'Pin "%s" at the top',
														'pressylo'
													),
													item.label
												)
									}
									onPress={ () =>
										setPinned(
											pinned.includes( item.key )
												? pinned.filter(
														( key ) =>
															key !== item.key
													)
												: [ ...pinned, item.key ]
										)
									}
								/>
								<IconButton
									icon={ ArrowUp }
									label={ sprintf(
										/* translators: %s: name of a page. */ __(
											'Move "%s" up',
											'pressylo'
										),
										item.label
									) }
									isDisabled={ place === 0 }
									onPress={ () => move( item, -1 ) }
								/>
								<IconButton
									icon={ ArrowDown }
									label={ sprintf(
										/* translators: %s: name of a page. */ __(
											'Move "%s" down',
											'pressylo'
										),
										item.label
									) }
									isDisabled={ place === inGroup.length - 1 }
									onPress={ () => move( item, 1 ) }
								/>
							</div>
						) ) }
					</fieldset>
				) ) }
			<ActionRow>
				<Button
					kind="quiet"
					onPress={ () => {
						change( {
							hidden_items: [],
							item_order: [],
							pinned_items: [],
						} );
						onClose();
					} }
				>
					{ __( 'Back to the standard', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					onPress={ () => {
						change( {
							hidden_items: hidden,
							pinned_items: pinned,
							item_order: items.map( ( { key } ) => key ),
						} );
						onClose();
					} }
				>
					{ __( 'Save', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
