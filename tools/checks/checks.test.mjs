/**
 * Tests of the checks: each one must find what it looks for.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { findAuthorProblems } from './check-authors.mjs';
import { findNameProblems } from './check-names.mjs';
import { findSecrets } from './check-secrets.mjs';
import { findBrokenPaths } from './message-paths.mjs';

const PEOPLE = [ 'owner@example.com' ];
const commit = ( changes ) => ( {
	id: 'abc',
	author: 'owner@example.com',
	committer: 'noreply@github.com',
	message: 'Add the front page',
	...changes,
} );

test( 'accepts a commit of the owner', () => {
	assert.deepEqual( findAuthorProblems( commit(), PEOPLE ), [] );
} );

test( 'refuses other authors, co-authors and tools', () => {
	for ( const changes of [
		{ author: 'robot@example.com' },
		{ committer: 'robot@example.com' },
		{ message: 'Fix\n\nCo-Authored-By: Somebody <a@example.com>' },
		{ message: 'Fix\n\nGenerated with a tool' },
		{ message: 'Fix\n\nTool-Session: https://example.com/1' },
	] ) {
		assert.equal(
			findAuthorProblems( commit( changes ), PEOPLE ).length,
			1
		);
	}
} );

test( 'refuses a PHP file that can be called directly', () => {
	assert.equal( findNameProblems( 'theme/page.php', '<?php' ).length, 1 );
	assert.deepEqual(
		findNameProblems(
			'theme/page.php',
			"<?php\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}"
		),
		[]
	);
} );

test( 'refuses unclear names, private words and paths', () => {
	assert.equal( findNameProblems( 'tools/utils.mjs', '' ).length, 1 );
	assert.equal(
		findNameProblems( 'docs/a.md', 'Secretproject', [ 'secretproject' ] )
			.length,
		1
	);
	assert.equal(
		findNameProblems( 'docs/a.md', [ 'D:', 'work', 'x' ].join( '\\' ) )
			.length,
		1
	);
} );

test( 'finds secrets', () => {
	const key = [ 'gh', 'p_', 'a'.repeat( 36 ) ].join( '' );
	assert.equal( findSecrets( 'docs/a.md', key ).length, 1 );
	assert.equal( findSecrets( '.env', '' ).length, 1 );
	assert.deepEqual( findSecrets( 'docs/a.md', 'A normal text.' ), [] );
} );

test( 'every message opens a page that the Newsroom has', () => {
	const { broken, count } = findBrokenPaths();
	assert.deepEqual( broken, [] );
	assert.ok( count > 25, `only ${ count } paths were found` );
} );
