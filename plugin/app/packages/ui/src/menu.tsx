/**
 * The content of a menu.
 */
import { __ } from '@wordpress/i18n';
import { Check, type LucideIcon } from 'lucide-react';
import type { ReactElement, ReactNode } from 'react';
import {
	Menu as AriaMenu,
	MenuItem as AriaMenuItem,
	MenuTrigger,
	Popover,
	Separator,
} from 'react-aria-components';
import { joinClasses } from './join-classes';
import { OPTION_CLASSES, POPOVER_CLASSES } from './popover-classes';

export interface MenuItem {
	key: string;
	label: string;
	icon?: LucideIcon;
	isDanger?: boolean;
	isChecked?: boolean;
	/** A line above it. */
	startsGroup?: boolean;
	onSelect: () => void;
}

export interface MenuProps {
	label: string;
	/** The button that opens it. */
	trigger: ReactElement;
	items: MenuItem[];
	/** Shown above the items, e.g. who is signed in. */
	header?: ReactNode;
}

export function LoadedMenu( { label, trigger, items, header }: MenuProps ) {
	return (
		<MenuTrigger>
			{ trigger }
			<Popover
				placement="bottom end"
				className={ joinClasses(
					POPOVER_CLASSES,
					'min-w-52 max-w-80'
				) }
			>
				{ header && (
					<div className="border-b border-line px-2.5 pt-1.5 pb-2.5">
						{ header }
					</div>
				) }
				<AriaMenu
					aria-label={ label }
					className="outline-none"
					onAction={ ( key ) =>
						items.find( ( item ) => item.key === key )?.onSelect()
					}
				>
					{ items.flatMap(
						( { key, icon: Icon, startsGroup, ...item } ) => [
							...( startsGroup
								? [
										<Separator
											key={ `${ key }-line` }
											className="my-1 border-t border-line"
										/>,
									]
								: [] ),
							<AriaMenuItem
								key={ key }
								id={ key }
								textValue={ item.label }
								className={ joinClasses(
									OPTION_CLASSES,
									item.isDanger && 'text-danger'
								) }
							>
								{ Icon && (
									<Icon
										size={ 16 }
										aria-hidden
										className="shrink-0"
									/>
								) }
								<span className="flex-1">{ item.label }</span>
								{ item.isChecked && (
									<Check
										size={ 16 }
										role="img"
										aria-label={ __(
											'Chosen',
											'pressylo'
										) }
									/>
								) }
							</AriaMenuItem>,
						]
					) }
				</AriaMenu>
			</Popover>
		</MenuTrigger>
	);
}
