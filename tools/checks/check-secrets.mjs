/**
 * Stops secrets from being committed. With --staged it looks only at what the
 * next commit would add; the pre-commit hook uses that.
 */
import {
	finishCheck,
	getLineNumber,
	isStartedDirectly,
	isTextFile,
	listProjectFiles,
	listWithGit,
	readProjectFile,
} from './project-files.mjs';

const FORBIDDEN_FILES =
	/(^|\/)(\.env(\.(?!example$|[\w-]+\.example$).+)?|auth\.json|id_(rsa|ed25519|ecdsa)|credentials\.json|wp-config\.php)$|\.(pem|key|p12|pfx|sql|sql\.gz)$/i;

const SECRETS = [
	[ /-----BEGIN [A-Z ]*PRIVATE KEY-----\s*[A-Za-z0-9+/]/g, 'private key' ],
	[ /\bAKIA[0-9A-Z]{16}\b/g, 'Amazon key' ],
	[ /\bgh[pousr]_[A-Za-z0-9]{30,}\b/g, 'GitHub token' ],
	[ /\bgithub_pat_[A-Za-z0-9_]{40,}\b/g, 'GitHub token' ],
	[ /\bsk_(live|test)_[A-Za-z0-9]{16,}\b/g, 'payment key' ],
	[
		/\bsk_[A-Za-z0-9&^%$#@!*(){}[\]<>?,.;:~|-]{28,}/g,
		'licensing service key',
	],
	[ /\bsk-(ant-|proj-)?[A-Za-z0-9_-]{24,}\b/g, 'AI service key' ],
	[ /\bAIza[0-9A-Za-z_-]{35}\b/g, 'Google key' ],
	[ /\bxox[abprs]-[A-Za-z0-9-]{10,}\b/g, 'Slack token' ],
	[ /\bnpm_[A-Za-z0-9]{36}\b/g, 'npm token' ],
	[
		/\b(secret|api_?key|access_?token|auth_?token|private_?key|passwd)\b['"]?\s*(=>|[:=])\s*['"][A-Za-z0-9+/_-]{20,}={0,2}['"]/gi,
		'value that looks like a secret',
	],
];

/**
 * Secrets in one file. The secret itself is never printed.
 *
 * @param {string} file    Path from the root of the repository.
 * @param {string} content Its content.
 * @return {string[]} One line for each problem.
 */
export function findSecrets( file, content ) {
	const problems = FORBIDDEN_FILES.test( file )
		? [ `${ file }: this kind of file is never committed` ]
		: [];
	for ( const [ pattern, kind ] of SECRETS ) {
		for ( const match of content.matchAll( pattern ) ) {
			problems.push(
				`${ file }:${ getLineNumber( content, match.index ) }: ${ kind }`
			);
		}
	}
	return problems;
}

if ( isStartedDirectly( import.meta.url ) ) {
	const files = process.argv.includes( '--staged' )
		? listWithGit(
				'diff',
				'--cached',
				'--name-only',
				'--diff-filter=ACMR',
				'-z'
			)
		: listProjectFiles();
	finishCheck(
		'Secrets',
		files.flatMap( ( file ) =>
			findSecrets(
				file,
				isTextFile( file ) ? readProjectFile( file ) : ''
			)
		)
	);
}
