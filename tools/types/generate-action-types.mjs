/**
 * Writes the TypeScript types of all actions from their schemas, so the app
 * cannot send or expect anything else than PHP does.
 *
 *   wp pressylo describe-actions > actions.json
 *   npm run types -- actions.json          writes the file
 *   npm run types -- actions.json --check  fails when it is old
 */
import { readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { format, resolveConfig } from 'prettier';
import { isStartedDirectly, ROOT } from '../checks/project-files.mjs';

const TYPES_FILE = 'plugin/app/packages/data/src/action-types.ts';
const SIMPLE_TYPES = {
	string: 'string',
	integer: 'number',
	number: 'number',
	boolean: 'boolean',
	null: 'null',
};

/**
 * TypeScript type of a schema.
 *
 * @param {Object} schema JSON Schema.
 * @param {string} indent Tabs before the lines of an object.
 * @return {string} For example "string | null".
 */
export function toType( schema, indent = '' ) {
	if ( schema.enum ) {
		return schema.enum
			.map( ( value ) => `'${ String( value ).replace( /'/g, "\\'" ) }'` )
			.join( ' | ' );
	}
	if ( Array.isArray( schema.type ) ) {
		return schema.type
			.map( ( type ) => toType( { ...schema, type }, indent ) )
			.join( ' | ' );
	}
	if ( 'array' === schema.type ) {
		return `Array< ${ schema.items ? toType( schema.items, indent ) : 'unknown' } >`;
	}
	if ( 'object' === schema.type ) {
		return toObjectType( schema, indent );
	}
	return SIMPLE_TYPES[ schema.type ] ?? 'unknown';
}

function toObjectType( schema, indent ) {
	const fields = Object.entries( schema.properties ?? {} );
	if ( 0 === fields.length ) {
		if ( true === schema.additionalProperties ) {
			return 'Record< string, unknown >';
		}
		return schema.additionalProperties
			? `Record< string, ${ toType( schema.additionalProperties, indent ) } >`
			: 'Record< string, never >';
	}
	const required = schema.required ?? [];
	const lines = fields.map(
		( [ name, field ] ) =>
			`${ indent }\t${ /^\w+$/.test( name ) ? name : `'${ name }'` }${ required.includes( name ) ? '' : '?' }: ${ toType( field, `${ indent }\t` ) };`
	);
	return `{\n${ lines.join( '\n' ) }\n${ indent }}`;
}

/**
 * The whole file.
 *
 * @param {Array<Object>} actions What "wp pressylo describe-actions" prints.
 * @return {string} TypeScript.
 */
export function createTypesFile( actions ) {
	const entries = actions
		.sort( ( first, second ) => ( first.name < second.name ? -1 : 1 ) )
		.map(
			( action ) =>
				`\t'${ action.name }': {\n` +
				`\t\tmethod: '${ action.http_method }';\n` +
				`\t\tinput: ${ toType( action.input_schema, '\t\t' ) };\n` +
				`\t\toutput: ${ toType( action.output_schema, '\t\t' ) };\n` +
				`\t};`
		);
	return `/**
 * Made by tools/types/generate-action-types.mjs from the schemas in PHP.
 * Changes by hand are lost.
 */
export interface ActionTypes {
${ entries.join( '\n' ) }
}
`;
}

if ( isStartedDirectly( import.meta.url ) ) {
	const [ source ] = process.argv.slice( 2 );
	const file = path.join( ROOT, TYPES_FILE );
	const wanted = await format(
		createTypesFile( JSON.parse( readFileSync( source, 'utf8' ) ) ),
		{ ...( await resolveConfig( file ) ), filepath: file }
	);
	if ( ! process.argv.includes( '--check' ) ) {
		writeFileSync( file, wanted );
	} else if ( readFileSync( file, 'utf8' ) !== wanted ) {
		process.stderr.write( `${ TYPES_FILE } is old.\n` );
		process.exitCode = 1;
	}
}
