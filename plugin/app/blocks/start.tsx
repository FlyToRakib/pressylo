/**
 * News blocks in the block editor, in the Newsroom and in wp-admin. PHP says
 * what each one is called, what stands in it and what is asked.
 */
import { __ } from '@wordpress/i18n';
import { type ComponentType, type ReactNode, useEffect, useState } from 'react';

type Values = Record< string, string | number >;
type Change = ( changes: Values ) => void;

interface Field {
	type: string;
	default: string | number;
	control: keyof typeof SOURCES | 'number' | 'text';
	label: string;
	most?: number;
}

type Template = Array< [ string, object?, Template? ] >;

interface NewsBlock {
	title: string;
	description: string;
	icon: string;
	/** What stands in a new box. Without it PHP prints the block. */
	template?: Template;
	is_fixed?: boolean;
	fields?: Record< string, Field >;
}

interface Choice {
	value: number;
	label: string;
}

interface WordPress {
	apiFetch: < Answer >( options: { path: string } ) => Promise< Answer >;
	blocks: {
		registerBlockType: ( name: string, settings: object ) => void;
	};
	blockEditor: {
		InnerBlocks: { Content: ComponentType };
		InspectorControls: ComponentType< { children: ReactNode } >;
		useBlockProps: ( () => object ) & { save: () => object };
		useInnerBlocksProps: ( props: object, options: object ) => object;
	};
	components: {
		ComboboxControl: ComponentType< {
			label: string;
			value: number | null;
			options: Choice[];
			onFilterValueChange: ( text: string ) => void;
			onChange: ( value: number | null | undefined ) => void;
			__next40pxDefaultSize: boolean;
			__nextHasNoMarginBottom: boolean;
		} >;
		PanelBody: ComponentType< { title: string; children: ReactNode } >;
		Placeholder: ComponentType< {
			icon: string;
			label: string;
			instructions: string;
		} >;
		RangeControl: ComponentType< {
			label: string;
			value: number;
			min: number;
			max: number;
			onChange: ( value?: number ) => void;
			__next40pxDefaultSize: boolean;
			__nextHasNoMarginBottom: boolean;
		} >;
		TextControl: ComponentType< {
			label: string;
			value: string;
			onChange: ( value: string ) => void;
			__next40pxDefaultSize: boolean;
			__nextHasNoMarginBottom: boolean;
		} >;
	};
}

const {
	wp: { apiFetch, blocks, blockEditor, components },
	pressyloBlocks,
} = window as unknown as {
	wp: WordPress;
	pressyloBlocks: Record< string, NewsBlock >;
};

const LOOK = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };

const readTitle = ( html: string ) =>
	new window.DOMParser().parseFromString( html, 'text/html' ).body
		.textContent ?? '';

/** Published articles and sections, as WordPress gives them to everybody. */
/** Places that the ad team made. Others stand in the theme already. */
const readAdSlots = async (): Promise< Choice[] > =>
	(
		await apiFetch< {
			slots: Array< { id: number; name: string; origin: string } >;
		} >( { path: '/pressylo/v1/ad-slots' } )
	).slots
		.filter( ( { origin } ) => origin === 'own' )
		.map( ( { id, name } ) => ( { value: id, label: name } ) );

const SOURCES = {
	article: {
		one: async ( id: number ): Promise< Choice > => {
			const post = await apiFetch< { title: { rendered: string } } >( {
				path: `/wp/v2/posts/${ id }?_fields=title`,
			} );
			return { value: id, label: readTitle( post.title.rendered ) };
		},
		search: async ( text: string ): Promise< Choice[] > =>
			(
				await apiFetch<
					Array< { id: number; title: { rendered: string } } >
				>( {
					path: `/wp/v2/posts?_fields=id,title&per_page=20&search=${ encodeURIComponent( text ) }`,
				} )
			).map( ( { id, title } ) => ( {
				value: id,
				label: readTitle( title.rendered ),
			} ) ),
	},
	'ad-slot': {
		one: async ( id: number ): Promise< Choice > =>
			( await readAdSlots() ).find( ( { value } ) => value === id ) ?? {
				value: id,
				label: `#${ id }`,
			},
		search: async ( text: string ): Promise< Choice[] > =>
			( await readAdSlots() ).filter( ( { label } ) =>
				label.toLowerCase().includes( text.toLowerCase() )
			),
	},
	poll: {
		one: async ( id: number ): Promise< Choice > => {
			const poll = await apiFetch< { question: string } >( {
				path: `/pressylo/v1/polls/get-poll?poll_id=${ id }`,
			} );
			return { value: id, label: poll.question };
		},
		search: async ( text: string ): Promise< Choice[] > =>
			(
				await apiFetch< {
					items: Array< { id: number; question: string } >;
				} >( {
					path: `/pressylo/v1/polls/list-polls?filter[search]=${ encodeURIComponent( text ) }`,
				} )
			).items.map( ( { id, question } ) => ( {
				value: id,
				label: question,
			} ) ),
	},
	section: {
		one: async ( id: number ): Promise< Choice > => {
			const term = await apiFetch< { name: string } >( {
				path: `/wp/v2/categories/${ id }?_fields=name`,
			} );
			return { value: id, label: readTitle( term.name ) };
		},
		search: async ( text: string ): Promise< Choice[] > =>
			(
				await apiFetch< Array< { id: number; name: string } > >( {
					path: `/wp/v2/categories?_fields=id,name&per_page=50&search=${ encodeURIComponent( text ) }`,
				} )
			).map( ( { id, name } ) => ( {
				value: id,
				label: readTitle( name ),
			} ) ),
	},
};

/**
 * One article or section.
 *
 * @param props          From the block.
 * @param props.kind     What is looked for.
 * @param props.label    Name of the field.
 * @param props.value    Its id, 0 for none.
 * @param props.onChange Gets the new id.
 */
function RecordControl( {
	kind,
	label,
	value,
	onChange,
}: {
	kind: keyof typeof SOURCES;
	label: string;
	value: number;
	onChange: ( id: number ) => void;
} ) {
	const [ text, setText ] = useState( '' );
	const [ found, setFound ] = useState< Choice[] >( [] );
	const [ chosen, setChosen ] = useState< Choice | null >( null );
	useEffect( () => {
		if ( ! value ) {
			return;
		}
		let isOpen = true;
		SOURCES[ kind ]
			.one( value )
			.catch( () => ( { value, label: `#${ value }` } ) )
			.then( ( choice ) => isOpen && setChosen( choice ) );
		return () => {
			isOpen = false;
		};
	}, [ kind, value ] );
	useEffect( () => {
		let isOpen = true;
		const timer = setTimeout(
			() =>
				void SOURCES[ kind ]
					.search( text )
					.catch( () => [] )
					.then( ( choices ) => isOpen && setFound( choices ) ),
			250
		);
		return () => {
			isOpen = false;
			clearTimeout( timer );
		};
	}, [ kind, text ] );
	const options =
		value &&
		chosen?.value === value &&
		! found.some( ( choice ) => choice.value === value )
			? [ chosen, ...found ]
			: found;
	return (
		<components.ComboboxControl
			{ ...LOOK }
			label={ label }
			value={ value || null }
			options={ options }
			onFilterValueChange={ setText }
			onChange={ ( id ) => onChange( Number( id ?? 0 ) ) }
		/>
	);
}

function Control( {
	field,
	value,
	onChange,
}: {
	field: Field;
	value: string | number;
	onChange: ( value: string | number ) => void;
} ) {
	const { label } = field;
	switch ( field.control ) {
		case 'number':
			return (
				<components.RangeControl
					{ ...LOOK }
					label={ label }
					value={ Number( value ) }
					min={ 1 }
					max={ field.most ?? 10 }
					onChange={ ( number ) =>
						onChange( number ?? field.default )
					}
				/>
			);
		case 'text':
			return (
				<components.TextControl
					{ ...LOOK }
					label={ label }
					value={ String( value ) }
					onChange={ onChange }
				/>
			);
		default:
			return (
				<RecordControl
					kind={ field.control }
					label={ label }
					value={ Number( value ) }
					onChange={ onChange }
				/>
			);
	}
}

/**
 * A box: normal blocks with a frame around them.
 *
 * @param block Its description.
 */
function describeBox( block: NewsBlock ) {
	const { InnerBlocks, useBlockProps, useInnerBlocksProps } = blockEditor;
	return {
		edit: function Box() {
			return (
				<div
					{ ...useInnerBlocksProps( useBlockProps(), {
						template: block.template,
						templateLock: block.is_fixed ? 'all' : false,
					} ) }
				/>
			);
		},
		save: () => (
			<div { ...useBlockProps.save() }>
				<InnerBlocks.Content />
			</div>
		),
	};
}

/**
 * A block that PHP prints. The editor shows what it is and asks for its values.
 *
 * @param block Its description.
 */
function describePrinted( block: NewsBlock ) {
	const { InspectorControls, useBlockProps } = blockEditor;
	const fields = Object.entries( block.fields ?? {} );
	return {
		edit: function Printed( {
			attributes,
			setAttributes,
		}: {
			attributes: Values;
			setAttributes: Change;
		} ) {
			return (
				<div { ...useBlockProps() }>
					{ fields.length > 0 && (
						<InspectorControls>
							<components.PanelBody
								title={ __( 'Settings', 'pressylo' ) }
							>
								{ fields.map( ( [ name, field ] ) => (
									<Control
										key={ name }
										field={ field }
										value={
											attributes[ name ] ?? field.default
										}
										onChange={ ( value ) =>
											setAttributes( { [ name ]: value } )
										}
									/>
								) ) }
							</components.PanelBody>
						</InspectorControls>
					) }
					<components.Placeholder
						icon={ block.icon }
						label={ block.title }
						instructions={ block.description }
					/>
				</div>
			);
		},
		save: () => null,
	};
}

for ( const [ name, block ] of Object.entries( pressyloBlocks ) ) {
	blocks.registerBlockType( `pressylo/${ name }`, {
		apiVersion: 3,
		title: block.title,
		description: block.description,
		icon: block.icon,
		category: 'pressylo',
		attributes: Object.fromEntries(
			Object.entries( block.fields ?? {} ).map( ( [ key, field ] ) => [
				key,
				{ type: field.type, default: field.default },
			] )
		),
		supports: { anchor: true, html: false },
		...( block.template ? describeBox( block ) : describePrinted( block ) ),
	} );
}
