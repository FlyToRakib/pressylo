import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'find',
		title: __( 'Find a page, a person or a setting', 'pressylo' ),
		steps: [
			__(
				'Press the field at the top, or Ctrl and K on a computer.',
				'pressylo'
			),
			__( 'Write a part of the name.', 'pressylo' ),
			__( 'Choose the result with a click or with Enter.', 'pressylo' ),
		],
		keywords: __( 'search command', 'pressylo' ),
	},
	{
		key: 'menu',
		title: __( 'Make the menu fit your work', 'pressylo' ),
		steps: [
			__( 'Press "Customize the menu" below the menu.', 'pressylo' ),
			__(
				'Pin what you use most, and hide what you do not need.',
				'pressylo'
			),
			__( 'Press "Save". Only your own menu changes.', 'pressylo' ),
		],
	},
	{
		key: 'phone',
		title: __( 'Put the Newsroom on your phone', 'pressylo' ),
		steps: [
			__( 'Open this page on your phone.', 'pressylo' ),
			__(
				'iPhone: press "Share", then "Add to Home Screen". Android: press the menu of the browser, then "Install app".',
				'pressylo'
			),
			__(
				'Open "My notifications" there and switch on messages on the screen.',
				'pressylo'
			),
		],
		keywords: __( 'app mobile push', 'pressylo' ),
	},
	{
		key: 'safe-account',
		title: __( 'Protect your account', 'pressylo' ),
		steps: [
			__(
				'Open your menu at the top, then "My account" and "Sign-in and security".',
				'pressylo'
			),
			__(
				'Set up the authenticator app and save the recovery codes.',
				'pressylo'
			),
			__(
				'Add a passkey to sign in with your fingerprint or face.',
				'pressylo'
			),
		],
		keywords: __( 'password code passkey', 'pressylo' ),
	},
];
export default getArticles;
