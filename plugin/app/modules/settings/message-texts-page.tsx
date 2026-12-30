import { Loaded, useLeaveWarning, useListState } from '@pressylo/app';
import {
	ActionError,
	type ActionOutput,
	defineAction,
	getStart,
	useAction,
	useChange,
} from '@pressylo/data';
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
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from 'react';

const listTemplates = defineAction( 'platform.list_message_templates', 'GET' );
const updateTemplate = defineAction(
	'platform.update_message_template',
	'POST'
);
const previewTemplate = defineAction(
	'platform.preview_message_template',
	'GET'
);
type Template =
	ActionOutput< 'platform.list_message_templates' >[ 'items' ][ number ];

/** Asks for the preview when somebody has stopped typing. */
function usePause< Value >( value: Value ) {
	const [ paused, setPaused ] = useState( value );
	const key = JSON.stringify( value );
	useEffect( () => {
		const timer = setTimeout( () => setPaused( JSON.parse( key ) ), 500 );
		return () => clearTimeout( timer );
	}, [ key ] );
	return paused;
}

function TemplateDialog( {
	template,
	language,
	onClose,
}: {
	template: Template;
	language: string;
	onClose: () => void;
} ) {
	const [ words, setWords ] = useState( {
		subject: template.subject,
		body: template.body,
	} );
	const isChanged =
		words.subject !== template.subject || words.body !== template.body;
	useLeaveWarning( isChanged );
	const place = {
		type: template.type,
		channel: template.channel as 'app' | 'email',
		language,
	};
	const isEmail = template.channel === 'email';
	const preview = useAction( previewTemplate, {
		...place,
		...usePause( words ),
	} );
	const update = useChange( updateTemplate, {
		onFinished: () => {
			showMessage( __( 'The text was saved.', 'pressylo' ) );
			onClose();
		},
	} );
	const errors =
		update.error instanceof ActionError ? update.error.fields : {};
	return (
		<Dialog
			title={ template.label }
			isOpen
			isWide
			onClose={ onClose }
			footer={
				<ActionRow>
					{ template.is_changed && (
						<Button
							kind="quiet"
							isDisabled={ update.isPending }
							onPress={ () => update.mutate( place ) }
						>
							{ __( 'Back to our words', 'pressylo' ) }
						</Button>
					) }
					<Button
						kind="main"
						isDisabled={ ! isChanged }
						isPending={ update.isPending }
						onPress={ () =>
							update.mutate( { ...place, ...words } )
						}
					>
						{ __( 'Save', 'pressylo' ) }
					</Button>
				</ActionRow>
			}
		>
			{ update.error && (
				<Notice tone="danger">{ update.error.message }</Notice>
			) }
			<TextField
				label={
					isEmail
						? __( 'Subject', 'pressylo' )
						: __( 'Title', 'pressylo' )
				}
				value={ words.subject }
				error={ errors.subject }
				onChange={ ( subject ) => setWords( { ...words, subject } ) }
				maxLength={ 190 }
			/>
			<TextField
				label={ __( 'Text', 'pressylo' ) }
				value={ words.body }
				error={ errors.body }
				onChange={ ( body ) => setWords( { ...words, body } ) }
				rows={ isEmail ? 8 : 3 }
				maxLength={ 5000 }
			/>
			{ template.placeholders.length > 0 && (
				<div>
					<p className="mb-1 text-[13px] text-muted">
						{ __(
							'These words are filled in. Press one to add it to the text.',
							'pressylo'
						) }
					</p>
					<div className="flex flex-wrap gap-2">
						{ template.placeholders.map( ( { name, label } ) => (
							<Button
								key={ name }
								onPress={ () =>
									setWords( {
										...words,
										body: `${ words.body }{${ name }}`,
									} )
								}
							>
								{ label }
							</Button>
						) ) }
					</div>
				</div>
			) }
			<section aria-label={ __( 'Preview', 'pressylo' ) }>
				<h3 className="mb-2 font-semibold">
					{ __( 'Preview', 'pressylo' ) }
				</h3>
				{ preview.data?.page ? (
					<iframe
						title={ __( 'Preview', 'pressylo' ) }
						sandbox=""
						srcDoc={ preview.data.page }
						className="h-96 w-full rounded-md border border-line bg-white"
					/>
				) : (
					<div className="rounded-md border border-line p-4">
						<p className="font-semibold">{ preview.data?.title }</p>
						<p className="whitespace-pre-line text-muted">
							{ preview.data?.text }
						</p>
					</div>
				) }
			</section>
		</Dialog>
	);
}

export default function MessageTextsPage() {
	const { languages, locale } = getStart();
	const { state, change } = useListState();
	const language = state.language ?? locale;
	const templates = useAction( listTemplates, { language } );
	const [ opened, setOpened ] = useState< Template | null >( null );
	return (
		<>
			<PageHeader
				title={ __( 'Texts of messages', 'pressylo' ) }
				description={ __(
					'Our words are ready in every language. Change them where you like.',
					'pressylo'
				) }
			/>
			{ languages.length > 1 && (
				<SelectField
					label={ __( 'Language', 'pressylo' ) }
					choices={ languages.map( ( [ value, label ] ) => ( {
						value,
						label,
					} ) ) }
					value={ language }
					onChange={ ( value ) => change( { language: value } ) }
					className="mb-4 max-w-60"
				/>
			) }
			<Loaded questions={ [ templates ] }>
				{ () => (
					<Card>
						{ templates.data!.items.map( ( template ) => (
							<Row
								key={ `${ template.type }-${ template.channel }` }
								name={ template.label }
								title={
									<span className="inline-flex flex-wrap items-center gap-2">
										{ template.label }
										<Badge>
											{ template.channel === 'email'
												? __( 'Email', 'pressylo' )
												: __( 'Newsroom', 'pressylo' ) }
										</Badge>
										{ template.is_changed && (
											<Badge tone="info">
												{ __( 'Changed', 'pressylo' ) }
											</Badge>
										) }
									</span>
								}
								end={
									<Button
										onPress={ () => setOpened( template ) }
									>
										{ __( 'Open', 'pressylo' ) }
									</Button>
								}
							>
								{ template.subject }
							</Row>
						) ) }
					</Card>
				) }
			</Loaded>
			{ opened && (
				<TemplateDialog
					template={ opened }
					language={ language }
					onClose={ () => setOpened( null ) }
				/>
			) }
		</>
	);
}
