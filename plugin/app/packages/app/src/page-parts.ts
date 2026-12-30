/**
 * The large patterns, loaded after the first screen.
 */
import { loadLater } from '@pressylo/ui';

export const Form = loadLater(
	async () =>
		( await import( /* webpackChunkName: "forms" */ './form' ) ).Form,
	240
);
export const ListPage = loadLater(
	async () =>
		( await import( /* webpackChunkName: "lists" */ './list-page' ) )
			.ListPage,
	400
);
export const SettingsForm = loadLater(
	async () =>
		( await import( /* webpackChunkName: "forms" */ './settings-form' ) )
			.SettingsForm,
	240
);
export const ColorField = loadLater(
	async () =>
		( await import( /* webpackChunkName: "forms" */ './color-field' ) )
			.ColorField,
	60
);
