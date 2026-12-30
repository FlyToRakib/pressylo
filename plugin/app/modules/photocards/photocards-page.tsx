/**
 * When photocards are made by themselves.
 */
import { SettingsForm, SeveralChoices, useSectionChoices } from '@pressylo/app';
import { Card, PageHeader, Switch } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import type { Size } from './photocard-actions';
import { getSizes } from './photocard-names';

interface Photocards {
	is_automatic: boolean;
	sizes: Size[];
	section_ids: number[];
	is_share_image: boolean;
}

export default function PhotocardsPage() {
	const sections = useSectionChoices();
	return (
		<>
			<PageHeader
				title={ __( 'Photocards', 'pressylo' ) }
				description={ __(
					'Pictures with a headline for social networks.',
					'pressylo'
				) }
			/>
			<SettingsForm< Photocards > section="photocards">
				{ ( { values, errors, change } ) => (
					<Card>
						<div className="grid gap-5">
							<Switch
								isSelected={ values.is_automatic }
								onChange={ ( isOn ) =>
									change( { is_automatic: isOn } )
								}
							>
								{ __(
									'Every new article gets a card',
									'pressylo'
								) }
							</Switch>
							{ values.is_automatic && (
								<>
									<SeveralChoices
										label={ __( 'Sizes', 'pressylo' ) }
										choices={ getSizes() }
										value={ values.sizes }
										error={ errors.sizes }
										onChange={ ( sizes ) =>
											change( {
												sizes: sizes as Size[],
											} )
										}
									/>
									<SeveralChoices
										label={ __(
											'Only these sections (none means all)',
											'pressylo'
										) }
										choices={ sections }
										value={ values.section_ids.map(
											String
										) }
										error={ errors.section_ids }
										onChange={ ( ids ) =>
											change( {
												section_ids: ids.map( Number ),
											} )
										}
									/>
								</>
							) }
							<Switch
								isSelected={ values.is_share_image }
								onChange={ ( isOn ) =>
									change( { is_share_image: isOn } )
								}
							>
								{ __(
									'Show the card, not the photo, when somebody shares an article',
									'pressylo'
								) }
							</Switch>
						</div>
					</Card>
				) }
			</SettingsForm>
		</>
	);
}
