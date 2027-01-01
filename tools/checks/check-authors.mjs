/**
 * Every commit carries only the name of a person on the list, and no line that
 * names a tool or another author.
 *
 * Without an argument it reads all commits. With --message <file> it reads the
 * message of the commit that is being made. With --text <file> it reads the
 * text of a pull request or a release.
 */
import { spawnSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { finishCheck, isStartedDirectly, ROOT } from './project-files.mjs';

const FORBIDDEN_LINE =
	/^\s*(co-authored-by\s*:|.*\bgenerated (with|by)\b|.*-session\s*:\s*http)/im;
// GitHub itself signs merges that are made on its website.
const GITHUB = 'noreply@github.com';

/**
 * @param {Object}   commit           Commit.
 * @param {string}   commit.id        Short number, or a name for the message.
 * @param {string}   commit.author    Email of the author. Empty: not checked.
 * @param {string}   commit.committer Email of the committer.
 * @param {string}   commit.message   Message.
 * @param {string[]} people           Allowed emails.
 * @return {string[]} One line for each problem.
 */
export function findAuthorProblems( commit, people ) {
	const problems = [];
	if ( commit.author && ! people.includes( commit.author ) ) {
		problems.push( `${ commit.id }: author is not on the list` );
	}
	if (
		commit.committer &&
		! [ ...people, GITHUB ].includes( commit.committer )
	) {
		problems.push( `${ commit.id }: committer is not on the list` );
	}
	if ( FORBIDDEN_LINE.test( commit.message ) ) {
		problems.push( `${ commit.id }: message names a co-author or a tool` );
	}
	return problems;
}

/**
 * @param {...string} gitArguments Arguments of Git.
 * @return {string} What it printed.
 */
function askGit( ...gitArguments ) {
	const { status, stdout, stderr } = spawnSync( 'git', gitArguments, {
		cwd: ROOT,
		encoding: 'utf8',
	} );
	if ( 0 !== status ) {
		throw new Error( stderr );
	}
	return stdout;
}

if ( isStartedDirectly( import.meta.url ) ) {
	const people = readFileSync(
		path.join( ROOT, 'tools/checks/allowed-authors.txt' ),
		'utf8'
	)
		.split( /\s+/ )
		.filter( Boolean );
	const isText = process.argv.includes( '--text' );
	const position = process.argv.indexOf( isText ? '--text' : '--message' );
	const commits =
		-1 === position
			? askGit( 'log', '--format=%h%x1f%ae%x1f%ce%x1f%B%x1e' )
					.split( '\x1e' )
					.map( ( entry ) => entry.trim().split( '\x1f' ) )
					.filter( ( parts ) => 4 === parts.length )
					.map( ( [ id, author, committer, message ] ) => ( {
						id,
						author,
						committer,
						message,
					} ) )
			: [
					{
						id: isText ? 'This text' : 'This commit',
						author: isText
							? ''
							: askGit( 'config', 'user.email' ).trim(),
						committer: '',
						message: readFileSync(
							process.argv[ position + 1 ],
							'utf8'
						),
					},
				];
	finishCheck(
		'Authors',
		commits.flatMap( ( commit ) => findAuthorProblems( commit, people ) )
	);
}
