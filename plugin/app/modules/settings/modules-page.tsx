/**
 * Which parts of the newspaper are used.
 */
import { Loaded } from '@pressylo/app';
import { defineAction, useAction, useChange } from '@pressylo/data';
import { Card, PageHeader, Row, showError, Switch } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';

const listModules = defineAction( 'platform.list_modules', 'GET' );
const setModuleState = defineAction( 'platform.set_module_state', 'POST' );

export default function ModulesPage() {
	const modules = useAction( listModules, {} );
	const change = useChange( setModuleState, {
		// Menus and pages of the app are made when it opens.
		onFinished: () => window.location.reload(),
	} );
	return (
		<>
			<PageHeader
				title={ __( 'Modules', 'pressylo' ) }
				description={ __(
					'What is off costs no time and shows nowhere. Its data stays.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ modules ] }>
				{ () => (
					<Card>
						{ modules.data!.modules.map(
							( {
								module,
								label,
								description,
								needs,
								is_enabled: isEnabled,
							} ) => (
								<Row
									key={ module }
									title={ label }
									name={ label }
									end={
										<Switch
											aria-label={ label }
											isSelected={ isEnabled }
											isDisabled={ change.isPending }
											onChange={ ( isOn ) =>
												change.mutate(
													{
														module,
														is_enabled: isOn,
													},
													{ onError: showError }
												)
											}
										>
											{ '' }
										</Switch>
									}
								>
									<p>{ description }</p>
									{ needs.length > 0 && ! isEnabled && (
										<p>
											{ sprintf(
												/* translators: %s: names of modules. */
												__( 'Needs: %s', 'pressylo' ),
												needs.join( ', ' )
											) }
										</p>
									) }
								</Row>
							)
						) }
					</Card>
				) }
			</Loaded>
		</>
	);
}
