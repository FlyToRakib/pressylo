/**
 * Fields in which people choose.
 */
import { Check, ChevronDown } from 'lucide-react';
import type { ReactNode } from 'react';
import {
	Button as AriaButton,
	Checkbox as AriaCheckbox,
	ListBox,
	ListBoxItem,
	Popover,
	Radio,
	RadioGroup,
	Select,
	SelectValue,
	Switch as AriaSwitch,
} from 'react-aria-components';
import {
	FieldLabel,
	FieldNotes,
	type FieldProps,
	INPUT_CLASSES,
} from './fields';
import { joinClasses } from './join-classes';
import { keepSigns } from './keep-signs';
import { OPTION_CLASSES, POPOVER_CLASSES } from './popover-classes';

export interface Choice {
	value: string;
	label: string;
	help?: string;
}

interface ChoiceFieldProps extends FieldProps {
	choices: Choice[];
	value: string;
	onChange: ( value: string ) => void;
}

export function SelectField( {
	label,
	isLabelHidden = false,
	help,
	error,
	choices,
	value,
	onChange,
	className,
	...props
}: ChoiceFieldProps ) {
	return (
		<Select
			{ ...props }
			value={ value }
			onChange={ ( key ) => onChange( String( key ) ) }
			isInvalid={ Boolean( error ) }
			validationBehavior="aria"
			className={ joinClasses( 'grid content-start gap-1', className ) }
		>
			<FieldLabel
				isRequired={ props.isRequired }
				isHidden={ isLabelHidden }
			>
				{ label }
			</FieldLabel>
			<AriaButton
				className={ joinClasses(
					INPUT_CLASSES,
					'flex items-center justify-between gap-2 text-start'
				) }
			>
				<SelectValue className="truncate data-[placeholder]:text-subtle">
					{ keepSigns(
						choices.find( ( choice ) => choice.value === value )
							?.label ?? '–'
					) }
				</SelectValue>
				<ChevronDown size={ 16 } aria-hidden className="shrink-0" />
			</AriaButton>
			<FieldNotes help={ help } error={ error } />
			<Popover
				className={ joinClasses(
					POPOVER_CLASSES,
					'max-h-80 min-w-(--trigger-width)'
				) }
			>
				<ListBox items={ choices } className="outline-none">
					{ ( choice ) => (
						<ListBoxItem
							id={ choice.value }
							textValue={ keepSigns( choice.label ) }
							className={ OPTION_CLASSES }
						>
							{ ( { isSelected } ) => (
								<>
									<span className="min-w-0 flex-1">
										{ keepSigns( choice.label ) }
										{ choice.help && (
											<small className="block text-muted">
												{ choice.help }
											</small>
										) }
									</span>
									{ isSelected && (
										<Check
											size={ 16 }
											aria-hidden
											className="text-accent-text"
										/>
									) }
								</>
							) }
						</ListBoxItem>
					) }
				</ListBox>
			</Popover>
		</Select>
	);
}

/** A few choices that are all visible. */
export function RadioField( {
	label,
	help,
	error,
	choices,
	className,
	...props
}: ChoiceFieldProps ) {
	return (
		<RadioGroup
			{ ...props }
			isInvalid={ Boolean( error ) }
			validationBehavior="aria"
			className={ joinClasses( 'grid content-start gap-1', className ) }
		>
			<FieldLabel isRequired={ props.isRequired }>{ label }</FieldLabel>
			{ choices.map( ( choice ) => (
				<Radio
					key={ choice.value }
					value={ choice.value }
					className="group flex min-h-11 cursor-pointer items-center gap-2.5 md:min-h-8"
				>
					<span className="size-4.5 shrink-0 rounded-full border border-line-strong bg-card group-data-[focus-visible]:outline-2 group-data-[focus-visible]:outline-offset-2 group-data-[focus-visible]:outline-accent-text group-data-[selected]:border-[5.5px] group-data-[selected]:border-accent" />
					<span>
						{ keepSigns( choice.label ) }
						{ choice.help && (
							<small className="block text-muted">
								{ choice.help }
							</small>
						) }
					</span>
				</Radio>
			) ) }
			<FieldNotes help={ help } error={ error } />
		</RadioGroup>
	);
}

interface OnOffProps {
	children?: ReactNode;
	/** Read aloud when there is no text beside it. */
	label?: string;
	isSelected: boolean;
	onChange: ( isSelected: boolean ) => void;
	isDisabled?: boolean;
}

const CHECKBOX_BOX =
	'grid size-4.5 shrink-0 place-items-center rounded-sm border border-line-strong bg-card text-white group-data-[focus-visible]:outline-2 group-data-[focus-visible]:outline-offset-2 group-data-[focus-visible]:outline-accent-text group-data-[selected]:border-accent group-data-[selected]:bg-accent';

export function Checkbox( { children, label, ...props }: OnOffProps ) {
	return (
		<AriaCheckbox
			{ ...props }
			{ ...( label && { 'aria-label': label } ) }
			className="group flex min-h-11 cursor-pointer items-center gap-2.5 data-[disabled]:cursor-not-allowed data-[disabled]:opacity-50 md:min-h-8"
		>
			{ ( { isSelected } ) => (
				<>
					<span className={ CHECKBOX_BOX }>
						{ isSelected && <Check size={ 14 } aria-hidden /> }
					</span>
					{ children && <span>{ children }</span> }
				</>
			) }
		</AriaCheckbox>
	);
}

/** For settings that work at once or with the save bar. */
export function Switch( { children, ...props }: Omit< OnOffProps, 'label' > ) {
	return (
		<AriaSwitch
			{ ...props }
			className="group flex min-h-11 cursor-pointer items-center justify-between gap-4 data-[disabled]:cursor-not-allowed data-[disabled]:opacity-50 md:min-h-9"
		>
			<span>{ children }</span>
			<span className="flex h-6 w-10 shrink-0 items-center rounded-full bg-line-strong p-0.5 transition-colors group-data-[focus-visible]:outline-2 group-data-[focus-visible]:outline-offset-2 group-data-[focus-visible]:outline-accent-text group-data-[selected]:bg-accent">
				<span className="size-5 rounded-full bg-white transition-transform group-data-[selected]:translate-x-4 rtl:group-data-[selected]:-translate-x-4" />
			</span>
		</AriaSwitch>
	);
}
