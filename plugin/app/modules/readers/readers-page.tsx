/**
 * What happens to comments when a reader leaves.
 */
import { SettingsForm } from '@pressylo/app';
import { Card, PageHeader, Switch } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

interface Readers {
	deletes_comments: boolean;
}

export default function ReadersPage() {
	return (
		<>
			<PageHeader title={ __( 'Reader accounts', 'pressylo' ) } />
			<SettingsForm< Readers > section="readers">
				{ ( { values, change } ) => (
					<Card>
						<Switch
							isSelected={ values.deletes_comments }
							onChange={ ( isOn ) =>
								change( { deletes_comments: isOn } )
							}
						>
							{ __(
								'Delete the comments, too, when a reader leaves',
								'pressylo'
							) }
						</Switch>
						<p className="mt-2 text-muted">
							{ __(
								'Otherwise they stay without a name, so talks stay complete.',
								'pressylo'
							) }
						</p>
					</Card>
				) }
			</SettingsForm>
		</>
	);
}
