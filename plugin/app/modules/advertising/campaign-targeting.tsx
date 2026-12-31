/**
 * Who sees the ads of a campaign. Nothing chosen means everybody, always.
 */
import {
	type Found,
	SearchChoice,
	SeveralChoices,
	useSectionChoices,
} from '@pressylo/app';
import {
	can,
	defineAction,
	formatHour,
	formatWeekday,
	useAction,
} from '@pressylo/data';
import { Button, Card, Notice, TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import type { Campaign } from './ad-actions';
import { getDevices, getPageKinds } from './ad-names';

const listTopics = defineAction( 'taxonomy.list_topics', 'GET' );
const listSponsorPages = defineAction(
	'advertising.list_sponsor_pages',
	'GET'
);

type Targeting = Campaign[ 'targeting' ];

const count = ( most: number ) =>
	Array.from( { length: most }, ( _, number ) => number );

function TopicChoice( {
	label,
	value,
	onChange,
}: {
	label: string;
	value: number[];
	onChange: ( ids: number[] ) => void;
} ) {
	const [ text, setText ] = useState( '' );
	const [ known, setKnown ] = useState< Found[] >( [] );
	const names = useAction(
		listTopics,
		{ filter: { ids: value } },
		{ isEnabled: value.length > 0, keepsOld: true }
	);
	const found = useAction(
		listTopics,
		{ filter: { search: text } },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	const all = [ ...( names.data?.items ?? [] ), ...known ];
	return (
		<SearchChoice
			label={ label }
			onSearch={ setText }
			found={ found.data?.items ?? [] }
			isSearching={ found.isFetching }
			error={ found.error }
			chosen={ value.map( ( id ) => ( {
				id,
				name: all.find( ( one ) => one.id === id )?.name ?? '…',
			} ) ) }
			most={ 50 }
			onChange={ ( chosen ) => {
				setKnown( chosen );
				onChange( chosen.map( ( { id } ) => id ) );
			} }
		/>
	);
}

/** One special coverage or live blog that a sponsor has alone. */
function SponsorPageChoice( {
	kind,
	label,
	value,
	onChange,
}: {
	kind: 'coverage' | 'live_blogs';
	label: string;
	value: number[];
	onChange: ( ids: number[] ) => void;
} ) {
	const [ text, setText ] = useState( '' );
	const [ known, setKnown ] = useState< Found[] >( [] );
	const names = useAction(
		listSponsorPages,
		{ [ kind === 'coverage' ? 'coverage_ids' : 'live_blog_ids' ]: value },
		{ isEnabled: value.length > 0, keepsOld: true }
	);
	const found = useAction(
		listSponsorPages,
		{ search: text },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	const all = [ ...( names.data?.[ kind ] ?? [] ), ...known ];
	return (
		<SearchChoice
			label={ label }
			onSearch={ setText }
			found={ found.data?.[ kind ] ?? [] }
			isSearching={ found.isFetching }
			error={ found.error }
			chosen={ value.map( ( id ) => ( {
				id,
				name: all.find( ( one ) => one.id === id )?.name ?? '…',
			} ) ) }
			most={ 50 }
			onChange={ ( chosen ) => {
				setKnown( chosen );
				onChange( chosen.map( ( { id } ) => id ) );
			} }
		/>
	);
}

/** People write "bn, en". */
const readLanguages = ( text: string ) =>
	text
		.toLowerCase()
		.split( /[\s,]+/ )
		.filter( Boolean );

export function CampaignTargeting( {
	value,
	error,
	onChange,
}: {
	value: Targeting;
	error: string | undefined;
	onChange: ( value: Targeting ) => void;
} ) {
	const isUsed = Object.values( value ).some( ( list ) => list.length > 0 );
	const [ isOpen, setOpen ] = useState( isUsed );
	const [ languages, setLanguages ] = useState(
		value.languages.join( ', ' )
	);
	const sections = useSectionChoices();
	const change = ( changes: Partial< Targeting > ) =>
		onChange( { ...value, ...changes } );
	const numbers = ( chosen: string[] ) => chosen.map( Number );
	return (
		<Card title={ __( 'Who sees it', 'pressylo' ) }>
			{ error && <Notice tone="danger">{ error }</Notice> }
			{ ! isOpen ? (
				<div className="flex flex-wrap items-center justify-between gap-3">
					<p className="text-muted">
						{ __(
							'Everybody, on all pages, at any time.',
							'pressylo'
						) }
					</p>
					<Button onPress={ () => setOpen( true ) }>
						{ __( 'Choose', 'pressylo' ) }
					</Button>
				</div>
			) : (
				<div className="grid gap-4 sm:grid-cols-2">
					<p className="text-muted sm:col-span-2">
						{ __(
							'Where nothing is chosen, there is no limit.',
							'pressylo'
						) }
					</p>
					<SeveralChoices
						label={ __( 'Only in these sections', 'pressylo' ) }
						choices={ sections }
						value={ value.section_ids.map( String ) }
						onChange={ ( chosen ) =>
							change( { section_ids: numbers( chosen ) } )
						}
					/>
					<SeveralChoices
						label={ __( 'Not in these sections', 'pressylo' ) }
						choices={ sections }
						value={ value.excluded_section_ids.map( String ) }
						onChange={ ( chosen ) =>
							change( {
								excluded_section_ids: numbers( chosen ),
							} )
						}
					/>
					<TopicChoice
						label={ __( 'Only with these topics', 'pressylo' ) }
						value={ value.topic_ids }
						onChange={ ( ids ) => change( { topic_ids: ids } ) }
					/>
					<TopicChoice
						label={ __( 'Not with these topics', 'pressylo' ) }
						value={ value.excluded_topic_ids }
						onChange={ ( ids ) =>
							change( { excluded_topic_ids: ids } )
						}
					/>
					{ can( 'manage_campaigns' ) && (
						<>
							<SponsorPageChoice
								kind="coverage"
								label={ __(
									'Only on this special coverage',
									'pressylo'
								) }
								value={ value.coverage_ids }
								onChange={ ( ids ) =>
									change( { coverage_ids: ids } )
								}
							/>
							<SponsorPageChoice
								kind="live_blogs"
								label={ __(
									'Only on this live blog',
									'pressylo'
								) }
								value={ value.live_blog_ids }
								onChange={ ( ids ) =>
									change( { live_blog_ids: ids } )
								}
							/>
						</>
					) }
					<SeveralChoices
						label={ __( 'Kinds of pages', 'pressylo' ) }
						choices={ getPageKinds() }
						value={ value.pages }
						onChange={ ( pages ) =>
							change( { pages: pages as Targeting[ 'pages' ] } )
						}
					/>
					<SeveralChoices
						label={ __( 'Devices', 'pressylo' ) }
						choices={ getDevices() }
						value={ value.devices }
						onChange={ ( devices ) =>
							change( {
								devices: devices as Targeting[ 'devices' ],
							} )
						}
					/>
					<SeveralChoices
						label={ __( 'Days of the week', 'pressylo' ) }
						choices={ count( 7 ).map( ( day ) => ( {
							value: String( day ),
							label: formatWeekday( day ),
						} ) ) }
						value={ value.days.map( String ) }
						onChange={ ( chosen ) =>
							change( { days: numbers( chosen ) } )
						}
					/>
					<SeveralChoices
						label={ __( 'Hours of the day', 'pressylo' ) }
						choices={ count( 24 ).map( ( hour ) => ( {
							value: String( hour ),
							label: formatHour( hour ),
						} ) ) }
						value={ value.hours.map( String ) }
						onChange={ ( chosen ) =>
							change( { hours: numbers( chosen ) } )
						}
					/>
					<TextField
						label={ __( 'Languages of the website', 'pressylo' ) }
						help={ __(
							'Two letters each, e.g. bn, en.',
							'pressylo'
						) }
						value={ languages }
						maxLength={ 100 }
						onChange={ ( text ) => {
							setLanguages( text );
							change( { languages: readLanguages( text ) } );
						} }
					/>
				</div>
			) }
		</Card>
	);
}
