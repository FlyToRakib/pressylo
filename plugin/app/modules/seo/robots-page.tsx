/**
 * Which robots may read the newspaper.
 */
import { Loaded, SettingsForm } from '@pressylo/app';
import { useAction } from '@pressylo/data';
import { Card, Notice, PageHeader, Switch } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { listRobots } from './seo-actions';

interface Access {
	refused_robots: string[];
	has_llms_txt: boolean;
}

const getPurposes = () => [
	{
		key: 'search',
		title: __( 'Search engines', 'pressylo' ),
		text: __(
			'They bring most readers. Without them nobody finds you.',
			'pressylo'
		),
	},
	{
		key: 'ai_search',
		title: __( 'AI services that answer questions', 'pressylo' ),
		text: __( 'They name you as a source and link to you.', 'pressylo' ),
	},
	{
		key: 'user_request',
		title: __( 'Pages that a person asks an AI service for', 'pressylo' ),
		text: __(
			'Somebody pastes your address there. Some services do not follow the rule in this case.',
			'pressylo'
		),
	},
	{
		key: 'training',
		title: __( 'Collecting texts to train AI', 'pressylo' ),
		text: __(
			'This brings no readers. To refuse it changes nothing in search.',
			'pressylo'
		),
	},
];

export default function RobotsPage() {
	const robots = useAction( listRobots, {} );
	return (
		<>
			<PageHeader
				title={ __( 'Robots and AI services', 'pressylo' ) }
				description={ __(
					'You ask robots here to stay away. Honest ones follow it, but it is no lock.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ robots ] }>
				{ () => (
					<SettingsForm< Access > section="search">
						{ ( { values, change } ) => {
							const refused = values.refused_robots;
							const refuse = ( names: string[], isOn: boolean ) =>
								change( {
									refused_robots: isOn
										? refused.filter(
												( name ) =>
													! names.includes( name )
											)
										: [
												...new Set( [
													...refused,
													...names,
												] ),
											],
								} );
							return (
								<div className="grid gap-4">
									{ getPurposes().map(
										( { key, title, text } ) => {
											const group =
												robots.data!.robots.filter(
													( { purpose } ) =>
														purpose === key
												);
											const names = group.map(
												( { name } ) => name
											);
											const isAnyRefused = names.some(
												( name ) =>
													refused.includes( name )
											);
											return (
												<Card
													key={ key }
													title={ title }
												>
													<div className="grid gap-3">
														<p className="text-muted">
															{ text }
														</p>
														{ key === 'search' &&
															isAnyRefused && (
																<Notice tone="danger">
																	{ __(
																		'A search engine is refused. Its readers will not find you any more.',
																		'pressylo'
																	) }
																</Notice>
															) }
														{ group.map(
															( {
																name,
																owner,
																url,
															} ) => (
																<div
																	key={ name }
																	className="flex flex-wrap items-center justify-between gap-x-4 border-t border-line pt-3"
																>
																	<div className="min-w-0 grow">
																		<Switch
																			isSelected={
																				! refused.includes(
																					name
																				)
																			}
																			onChange={ (
																				isOn
																			) =>
																				refuse(
																					[
																						name,
																					],
																					isOn
																				)
																			}
																		>
																			{ `${ owner } (${ name })` }
																		</Switch>
																	</div>
																	<a
																		href={
																			url
																		}
																		target="_blank"
																		rel="noreferrer"
																		aria-label={ sprintf(
																			/* translators: %s: name of a robot. */
																			__(
																				'About it: %s (new tab)',
																				'pressylo'
																			),
																			name
																		) }
																		className="inline-flex min-h-11 items-center text-accent-text hover:underline md:min-h-6"
																	>
																		{ __(
																			'About it',
																			'pressylo'
																		) }
																	</a>
																</div>
															)
														) }
													</div>
												</Card>
											);
										}
									) }
									<Card title="llms.txt">
										<div className="grid gap-3">
											<Switch
												isSelected={
													values.has_llms_txt
												}
												onChange={ ( isOn ) =>
													change( {
														has_llms_txt: isOn,
													} )
												}
											>
												{ __(
													'Offer a short guide for AI services',
													'pressylo'
												) }
											</Switch>
											<p className="text-muted">
												{ __(
													'A list of your sections and newest articles. No large service has promised to read it.',
													'pressylo'
												) }
											</p>
										</div>
									</Card>
								</div>
							);
						} }
					</SettingsForm>
				) }
			</Loaded>
		</>
	);
}
