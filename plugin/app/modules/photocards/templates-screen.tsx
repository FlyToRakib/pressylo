/**
 * How photocards look. A design cannot break: only its values change.
 */
import { ArticleChoice, ColorField, Loaded } from '@pressylo/app';
import { ActionError, useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Card,
	Dialog,
	Notice,
	PageHeader,
	Row,
	SelectField,
	Switch,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { LiveCard } from './live-card';
import {
	createTemplate,
	listTemplates,
	type Template,
	updateTemplate,
} from './photocard-actions';

function TemplateDialog( {
	template,
	onClose,
}: {
	template: Template;
	onClose: () => void;
} ) {
	const [ name, setName ] = useState( template.name );
	const [ isActive, setActive ] = useState( template.is_active );
	const [ settings, setSettings ] = useState( template.settings );
	const [ article, setArticle ] = useState< { id: number; name: string }[] >(
		[]
	);
	const save = useChange( updateTemplate, { onFinished: onClose } );
	const copy = useChange( createTemplate, { onFinished: onClose } );
	const error = save.error ?? copy.error;
	const errors = error instanceof ActionError ? error.fields : {};
	const set = ( changes: Partial< Template[ 'settings' ] > ) =>
		setSettings( { ...settings, ...changes } );
	const isTop = template.design === 'top_stories';
	return (
		<Dialog title={ template.name } isOpen isWide onClose={ onClose }>
			<div className="grid items-start gap-5 md:grid-cols-2">
				<div className="grid gap-4">
					{ error && (
						<Notice tone="danger">{ error.message }</Notice>
					) }
					<TextField
						label={ __( 'Name', 'pressylo' ) }
						value={ name }
						maxLength={ 60 }
						error={ errors.name }
						onChange={ setName }
					/>
					<ColorField
						label={ __( 'Color', 'pressylo' ) }
						value={ settings.color }
						error={ errors[ 'settings.color' ] }
						onChange={ ( color ) => set( { color } ) }
					/>
					<SelectField
						label={ __( 'In the corner', 'pressylo' ) }
						choices={ [
							{ value: 'date', label: __( 'Date', 'pressylo' ) },
							{
								value: 'address',
								label: __(
									'Address of the website',
									'pressylo'
								),
							},
							{
								value: 'text',
								label: __( 'Own words', 'pressylo' ),
							},
							{
								value: 'none',
								label: __( 'Nothing', 'pressylo' ),
							},
						] }
						value={ settings.corner }
						onChange={ ( corner ) =>
							set( {
								corner: corner as Template[ 'settings' ][ 'corner' ],
							} )
						}
					/>
					{ settings.corner === 'text' && (
						<TextField
							label={ __( 'Own words', 'pressylo' ) }
							value={ settings.corner_text }
							maxLength={ 60 }
							onChange={ ( text ) =>
								set( { corner_text: text } )
							}
						/>
					) }
					<SelectField
						label={ __( 'Logo and name', 'pressylo' ) }
						choices={ [
							{
								value: 'start',
								label: __( 'At the beginning', 'pressylo' ),
							},
							{
								value: 'end',
								label: __( 'At the end', 'pressylo' ),
							},
						] }
						value={ settings.logo_place }
						onChange={ ( place ) =>
							set( {
								logo_place:
									place as Template[ 'settings' ][ 'logo_place' ],
							} )
						}
					/>
					{ [ 'standard', 'two_photos' ].includes(
						template.design
					) && (
						<SelectField
							label={ __( 'Headline', 'pressylo' ) }
							choices={ [
								{
									value: 'below',
									label: __( 'Below the photo', 'pressylo' ),
								},
								{
									value: 'above',
									label: __( 'Above the photo', 'pressylo' ),
								},
							] }
							value={ settings.text_place }
							onChange={ ( place ) =>
								set( {
									text_place:
										place as Template[ 'settings' ][ 'text_place' ],
								} )
							}
						/>
					) }
					{ ! [ 'breaking', 'live', 'coverage', 'number' ].includes(
						template.design
					) && (
						<ColorField
							label={ __( 'Background', 'pressylo' ) }
							value={ settings.ground }
							error={ errors[ 'settings.ground' ] }
							onChange={ ( ground ) => set( { ground } ) }
						/>
					) }
					<Switch
						isSelected={ settings.shows_label }
						onChange={ ( isOn ) => set( { shows_label: isOn } ) }
					>
						{ __( 'Shows the section', 'pressylo' ) }
					</Switch>
					<Switch
						isSelected={ settings.shows_credit }
						onChange={ ( isOn ) => set( { shows_credit: isOn } ) }
					>
						{ __( 'Shows the photographer', 'pressylo' ) }
					</Switch>
					<Switch
						isSelected={ settings.has_frame }
						onChange={ ( isOn ) => set( { has_frame: isOn } ) }
					>
						{ __( 'Has a frame', 'pressylo' ) }
					</Switch>
					<Switch isSelected={ isActive } onChange={ setActive }>
						{ __( 'Can be chosen', 'pressylo' ) }
					</Switch>
				</div>
				<div className="grid gap-4">
					{ ! isTop && (
						<ArticleChoice
							label={ __( 'Try it with an article', 'pressylo' ) }
							chosen={ article }
							onChange={ setArticle }
						/>
					) }
					{ article[ 0 ] && (
						<LiveCard
							input={ {
								article_id: article[ 0 ].id,
								template_key: template.template_key,
								settings,
							} }
						/>
					) }
				</div>
			</div>
			<ActionRow>
				<Button
					isPending={ copy.isPending }
					isDisabled={ name.trim() === template.name }
					onPress={ () =>
						copy.mutate( {
							name,
							design: template.design,
							settings,
						} )
					}
				>
					{ __( 'Save as a new one', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ save.isPending }
					onPress={ () =>
						save.mutate( {
							template_key: template.template_key,
							version: template.version,
							name,
							settings,
							is_active: isActive,
						} )
					}
				>
					{ __( 'Save', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

export default function TemplatesScreen() {
	const templates = useAction( listTemplates, {} );
	const [ chosen, setChosen ] = useState< Template | null >( null );
	return (
		<>
			<PageHeader
				title={ __( 'Templates of photocards', 'pressylo' ) }
				description={ __(
					'Every card takes your name, logo and color. Here you change the rest.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ templates ] }>
				{ () => (
					<Card>
						{ templates.data!.templates.map( ( template ) => (
							<Row
								key={ template.template_key }
								title={ template.name }
								name={ template.name }
								end={
									<>
										{ ! template.is_active && (
											<Badge>
												{ __( 'Off', 'pressylo' ) }
											</Badge>
										) }
										<span
											aria-hidden
											className="size-6 rounded-full border border-line"
											style={ {
												background:
													template.settings.color,
											} }
										/>
										<Button
											aria-label={ sprintf(
												/* translators: %s: name of a template. */
												__( 'Change: %s', 'pressylo' ),
												template.name
											) }
											onPress={ () =>
												setChosen( template )
											}
										>
											{ __( 'Change', 'pressylo' ) }
										</Button>
									</>
								}
							/>
						) ) }
					</Card>
				) }
			</Loaded>
			{ chosen && (
				<TemplateDialog
					template={ chosen }
					onClose={ () => setChosen( null ) }
				/>
			) }
		</>
	);
}
