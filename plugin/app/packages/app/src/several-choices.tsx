/**
 * Some of a few: a list with a box before each line.
 */
import { Checkbox, type Choice } from '@pressylo/ui';

export function SeveralChoices( {
	label,
	choices,
	value,
	error,
	onChange,
}: {
	label: string;
	choices: Choice[];
	value: string[];
	error?: string | undefined;
	onChange: ( value: string[] ) => void;
} ) {
	return (
		<fieldset className="grid min-w-0 gap-1.5">
			<legend className="mb-1.5 font-semibold">{ label }</legend>
			<div className="relative max-h-60 overflow-y-auto rounded-md border border-line px-3 py-1">
				{ choices.map( ( choice ) => (
					<Checkbox
						key={ choice.value }
						isSelected={ value.includes( choice.value ) }
						onChange={ ( isChosen ) =>
							onChange(
								isChosen
									? [ ...value, choice.value ]
									: value.filter(
											( one ) => one !== choice.value
										)
							)
						}
					>
						{ choice.label }
					</Checkbox>
				) ) }
			</div>
			{ error && (
				<p className="text-[13px] font-medium text-danger">{ error }</p>
			) }
		</fieldset>
	);
}
