/**
 * Lists the project's own files and prints what a check found.
 */
import { spawnSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

export const ROOT = path.resolve(
	path.dirname( fileURLToPath( import.meta.url ) ),
	'../..'
);

const TEXT_FILE =
	/\.(php|mjs|cjs|js|jsx|ts|tsx|css|json|md|txt|yml|yaml|sh|html|dist|lock|svg|example)$/;

/**
 * Runs Git and returns the file names it printed.
 *
 * @param {...string} gitArguments Arguments of Git.
 * @return {string[]} Paths from the root of the repository.
 */
export function listWithGit( ...gitArguments ) {
	const { status, stdout, stderr } = spawnSync( 'git', gitArguments, {
		cwd: ROOT,
		encoding: 'utf8',
		maxBuffer: 64 * 1024 * 1024,
	} );
	if ( 0 !== status ) {
		throw new Error( stderr );
	}
	return stdout.split( '\0' ).filter( Boolean );
}

/**
 * Every file Git knows or would add: nothing installed, built or ignored.
 *
 * @return {string[]} Paths from the root of the repository.
 */
export function listProjectFiles() {
	return listWithGit(
		'ls-files',
		'-z',
		'--cached',
		'--others',
		'--exclude-standard'
	).filter( ( file ) => existsSync( path.join( ROOT, file ) ) );
}

/**
 * @param {string} file Path from the root of the repository.
 * @return {boolean} Whether it can be read as text.
 */
export function isTextFile( file ) {
	return TEXT_FILE.test( file );
}

/**
 * @param {string} file Path from the root of the repository.
 * @return {string} Its content.
 */
export function readProjectFile( file ) {
	return readFileSync( path.join( ROOT, file ), 'utf8' );
}

/**
 * Line number of a position in a text.
 *
 * @param {string} content  Text.
 * @param {number} position Position.
 * @return {number} Line, counted from 1.
 */
export function getLineNumber( content, position ) {
	return content.slice( 0, position ).split( '\n' ).length;
}

/**
 * Prints the result and ends the script: 0 when nothing was found, else 1.
 *
 * @param {string}   checkName What was checked.
 * @param {string[]} problems  One line for each problem.
 */
export function finishCheck( checkName, problems ) {
	if ( problems.length ) {
		process.stderr.write(
			`${ checkName }: ${ problems.length } problem(s)\n${ problems.map( ( problem ) => `  ${ problem }` ).join( '\n' ) }\n`
		);
		process.exit( 1 );
	}
	process.stdout.write( `${ checkName }: OK\n` );
}

/**
 * Whether a script was started by itself, not imported by a test.
 *
 * @param {string} moduleUrl `import.meta.url` of the script.
 * @return {boolean} True when started by itself.
 */
export function isStartedDirectly( moduleUrl ) {
	return (
		Boolean( process.argv[ 1 ] ) &&
		path.resolve( process.argv[ 1 ] ) === fileURLToPath( moduleUrl )
	);
}
