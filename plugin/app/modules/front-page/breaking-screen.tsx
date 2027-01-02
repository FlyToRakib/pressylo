/**
 * The bar with breaking news above every page.
 */
import {
	ArticleChoice,
	FormOfVersion,
	Loaded,
	MomentField,
	useLeaveWarning,
	useOpened,
} from '@pressylo/app';
import {
	ActionError,
	type ActionOutput,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Button,
	Card,
	EmptyState,
	Notice,
	NumberField,
	PageHeader,
	RadioField,
	Switch,
	TextField,
	UnsavedChanges,
	showError,
	showMessage,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Megaphone, Plus } from 'lucide-react';
import { useState } from 'react';
import { getBreaking, updateBreaking } from './planner-actions';

type Bar = ActionOutput< 'front_page.get_breaking_bar' >;
type Item = Bar[ 'items' ][ number ];

const SECONDS = [ 3, 15 ] as const;
const MOST = 5;
const HOURS = 3;

const makeItem = (): Item => ( {
	text: '',
	url: '',
	article_id: 0,
	headline: '',
	ends_at: new Date( Date.now() + HOURS * 3_600_000 ).toISOString(),
} );

function BarForm( { bar }: { bar: Bar } ) {
	const first = useOpened( bar );
	const [ values, setValues ] = useState( first );
	const save = useChange( updateBreaking, {
		onFinished: () =>
			showMessage( __( 'Readers see the new bar.', 'pressylo' ) ),
	} );
	const setItem = ( index: number, changes: Partial< Item > ) =>
		setValues( {
			...values,
			items: values.items.map( ( item, place ) =>
				place === index ? { ...item, ...changes } : item
			),
		} );
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const isChanged = JSON.stringify( values ) !== JSON.stringify( first );
	useLeaveWarning( isChanged && ! save.isSuccess );
	return (
		<div className="grid gap-4">
			{ save.error && (
				<Notice tone="danger">{ save.error.message }</Notice>
			) }
			<Card>
				<Switch
					isSelected={ values.adds_articles }
					onChange={ ( isOn ) =>
						setValues( { ...values, adds_articles: isOn } )
					}
				>
					{ __(
						'Articles that are published as breaking news appear here by themselves, for three hours',
						'pressylo'
					) }
				</Switch>
			</Card>
			<Card title={ __( 'How the bar moves', 'pressylo' ) }>
				<div className="grid gap-4">
					<RadioField
						label={ __( 'Movement', 'pressylo' ) }
						help={ __(
							'A single message always stands still. Readers who switched off movement on their device see none.',
							'pressylo'
						) }
						choices={ [
							{
								value: 'slide',
								label: __( 'Slide', 'pressylo' ),
								help: __(
									'One message, then the next one.',
									'pressylo'
								),
							},
							{
								value: 'scroll',
								label: __( 'Scroll', 'pressylo' ),
								help: __(
									'All messages pass by in one line.',
									'pressylo'
								),
							},
							{
								value: 'still',
								label: __( 'Still', 'pressylo' ),
								help: __(
									'All messages stand side by side.',
									'pressylo'
								),
							},
						] }
						value={ values.motion }
						onChange={ ( motion ) =>
							setValues( {
								...values,
								motion: motion as Bar[ 'motion' ],
							} )
						}
					/>
					{ values.motion === 'slide' && (
						<NumberField
							label={ __( 'Time for each message', 'pressylo' ) }
							unit={ __( 'seconds', 'pressylo' ) }
							value={ values.seconds }
							minValue={ SECONDS[ 0 ] }
							maxValue={ SECONDS[ 1 ] }
							error={ errors.seconds }
							onChange={ ( seconds ) =>
								setValues( {
									...values,
									seconds: Math.round( seconds ),
								} )
							}
						/>
					) }
					{ values.motion === 'scroll' && (
						<RadioField
							label={ __( 'Speed', 'pressylo' ) }
							choices={ [
								{
									value: 'slow',
									label: __( 'Slow', 'pressylo' ),
								},
								{
									value: 'normal',
									label: __( 'Normal', 'pressylo' ),
								},
								{
									value: 'fast',
									label: __( 'Fast', 'pressylo' ),
								},
							] }
							value={ values.speed }
							onChange={ ( speed ) =>
								setValues( {
									...values,
									speed: speed as Bar[ 'speed' ],
								} )
							}
						/>
					) }
					<Switch
						isSelected={ values.has_dot }
						onChange={ ( isOn ) =>
							setValues( { ...values, has_dot: isOn } )
						}
					>
						{ __(
							'A glowing dot beside the word “Breaking”',
							'pressylo'
						) }
					</Switch>
				</div>
			</Card>
			{ ! values.items.length && (
				<EmptyState
					icon={ Megaphone }
					title={ __( 'Nothing is breaking', 'pressylo' ) }
				>
					{ __( 'Readers see no bar now.', 'pressylo' ) }
				</EmptyState>
			) }
			{ values.items.map( ( item, index ) => (
				<Card
					key={ index }
					title={ sprintf(
						/* translators: %d: number of a message. */
						__( 'Message %d', 'pressylo' ),
						index + 1
					) }
					action={
						<Button
							kind="quiet"
							onPress={ () =>
								setValues( {
									...values,
									items: values.items.filter(
										( _one, place ) => place !== index
									),
								} )
							}
						>
							{ __( 'Remove', 'pressylo' ) }
						</Button>
					}
				>
					<div className="grid gap-4">
						<ArticleChoice
							label={ __( 'Article', 'pressylo' ) }
							isPublic
							chosen={
								item.article_id
									? [
											{
												id: item.article_id,
												name: item.headline,
											},
										]
									: []
							}
							onChange={ ( [ found ] ) =>
								setItem( index, {
									article_id: found?.id ?? 0,
									headline: found?.name ?? '',
								} )
							}
						/>
						<TextField
							label={ __( 'Text', 'pressylo' ) }
							help={
								item.article_id
									? __(
											'Empty: the headline of the article.',
											'pressylo'
										)
									: undefined
							}
							value={ item.text }
							maxLength={ 200 }
							error={ errors[ `items.${ index }` ] }
							onChange={ ( text ) => setItem( index, { text } ) }
						/>
						{ ! item.article_id && (
							<TextField
								label={ __( 'Link', 'pressylo' ) }
								type="url"
								value={ item.url }
								maxLength={ 500 }
								onChange={ ( url ) =>
									setItem( index, { url } )
								}
							/>
						) }
						<MomentField
							label={ __( 'Until', 'pressylo' ) }
							value={ item.ends_at }
							onChange={ ( moment ) =>
								setItem( index, { ends_at: moment } )
							}
						/>
					</div>
				</Card>
			) ) }
			{ values.items.length < MOST && (
				<Button
					icon={ Plus }
					className="justify-self-start"
					onPress={ () =>
						setValues( {
							...values,
							items: [ makeItem(), ...values.items ],
						} )
					}
				>
					{ __( 'Add a message', 'pressylo' ) }
				</Button>
			) }
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ save.isPending }
				onReset={ () => setValues( first ) }
				onSave={ () =>
					save.mutate(
						{
							version: first.version,
							adds_articles: values.adds_articles,
							motion: values.motion,
							seconds: values.seconds,
							speed: values.speed,
							has_dot: values.has_dot,
							items: values.items.map(
								( { headline: _headline, ...item } ) => item
							),
						},
						{ onError: showError }
					)
				}
			/>
		</div>
	);
}

export default function BreakingScreen() {
	const bar = useAction( getBreaking, {} );
	return (
		<>
			<PageHeader
				title={ __( 'Breaking bar', 'pressylo' ) }
				description={ __(
					'One to five short messages above every page. Each one ends by itself.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ bar ] }>
				{ () => (
					<FormOfVersion record={ bar.data! }>
						{ ( opened ) => <BarForm bar={ opened } /> }
					</FormOfVersion>
				) }
			</Loaded>
		</>
	);
}
