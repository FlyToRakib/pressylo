import { SettingsForm } from '@pressylo/app';
import { getStart, isModuleOn } from '@pressylo/data';
import { Card, Checkbox, PageHeader } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { getStoryFormats } from './article-names';

interface Editorial {
	used_formats: string[];
}

export default function KindsPage() {
	const formats = getStoryFormats();
	return (
		<>
			<PageHeader
				title={ __( 'Kinds of articles', 'pressylo' ) }
				description={ __(
					'Writers choose from these. Fewer kinds make the choice easier. Articles keep the kind they have.',
					'pressylo'
				) }
			/>
			<SettingsForm< Editorial > section="editorial">
				{ ( { values, change } ) => {
					const used = values.used_formats.length
						? values.used_formats
						: formats.map( ( { value } ) => value );
					const set = ( next: string[] ) => {
						// All of them is the same as no choice, also for kinds of the future.
						const chosen =
							next.length === formats.length ? [] : next;
						change( { used_formats: chosen } );
						getStart().used_formats = chosen;
					};
					return (
						<Card>
							<div className="grid gap-x-5 sm:grid-cols-2">
								{ formats.map( ( { value, label } ) => (
									<Checkbox
										key={ value }
										isSelected={ used.includes( value ) }
										// Without any kind nobody could write.
										isDisabled={ value === 'standard' }
										onChange={ ( isOn ) =>
											set(
												isOn
													? [ ...used, value ]
													: used.filter(
															( one ) =>
																one !== value
														)
											)
										}
									>
										{ label }
									</Checkbox>
								) ) }
							</div>
						</Card>
					);
				} }
			</SettingsForm>
			{ isModuleOn( 'ai' ) && (
				<p className="mt-4 text-muted">
					<Link
						to="/settings/ai"
						className="font-semibold text-accent-text underline-offset-4 hover:underline"
					>
						{ __(
							'The style of the newspaper is under “AI”.',
							'pressylo'
						) }
					</Link>
				</p>
			) }
		</>
	);
}
