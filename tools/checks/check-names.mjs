/**
 * Checks names, and the line that stops a direct call of a PHP file.
 *
 * Names of other projects of the owner stand in private/forbidden-words.txt,
 * which is never uploaded. So this part runs only on the owner's computer.
 */
import { existsSync, readFileSync } from 'node:fs';
import path from 'node:path';
import {
	finishCheck,
	isStartedDirectly,
	isTextFile,
	listProjectFiles,
	readProjectFile,
	ROOT,
} from './project-files.mjs';

const UNCLEAR_NAME =
	/^(data\d+|tmp|temp|misc|helpers?|managers?|utils?|functions\d+)\.(php|js|mjs|ts|tsx|css)$/i;
const GUARDS = [
	"if ( ! defined( 'ABSPATH' ) ) {",
	"if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {",
];

/**
 * @param {string}   file    Path from the root of the repository.
 * @param {string}   content Its content.
 * @param {string[]} words   Words that may not appear.
 * @return {string[]} One line for each problem.
 */
export function findNameProblems( file, content, words = [] ) {
	const problems = [];
	if ( UNCLEAR_NAME.test( path.posix.basename( file ) ) ) {
		problems.push( `${ file }: the name does not say what is inside` );
	}
	if (
		/^(plugin|theme)\/.*\.php$/.test( file ) &&
		! file.includes( '/tests/' ) &&
		! GUARDS.some( ( guard ) => content.includes( guard ) )
	) {
		problems.push( `${ file }: does not stop when it is called directly` );
	}
	const text = `${ file }\n${ content }`.toLowerCase();
	for ( const word of words ) {
		if ( text.includes( word ) ) {
			problems.push( `${ file }: contains a private project name` );
		}
	}
	if ( /[A-Z]:\\(?!\\)\w+\\/.test( content ) ) {
		problems.push( `${ file }: contains a path of a computer` );
	}
	return problems;
}

if ( isStartedDirectly( import.meta.url ) ) {
	const wordFile = path.join( ROOT, 'private/forbidden-words.txt' );
	const words = existsSync( wordFile )
		? readFileSync( wordFile, 'utf8' )
				.toLowerCase()
				.split( /\s+/ )
				.filter( Boolean )
		: [];
	finishCheck(
		'Names',
		listProjectFiles()
			.filter( isTextFile )
			.flatMap( ( file ) =>
				findNameProblems( file, readProjectFile( file ), words )
			)
	);
}
