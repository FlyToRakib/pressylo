/**
 * All fields, in one file that is loaded after the first screen.
 */
import { loadLater } from './load-later';

const loadFields = () => import( /* webpackChunkName: "forms" */ './fields' );
const loadChoices = () => import( /* webpackChunkName: "forms" */ './choices' );
/** Label and field, so the page does not jump. */
const HEIGHT = 60;

export const FieldLabel = loadLater(
	async () => ( await loadFields() ).FieldLabel
);
export const TextField = loadLater(
	async () => ( await loadFields() ).TextField,
	HEIGHT
);
export const PasswordField = loadLater(
	async () => ( await loadFields() ).PasswordField,
	HEIGHT
);
export const NumberField = loadLater(
	async () => ( await loadFields() ).NumberField,
	HEIGHT
);
export const SearchField = loadLater(
	async () => ( await loadFields() ).SearchField,
	HEIGHT
);
export const SelectField = loadLater(
	async () => ( await loadChoices() ).SelectField,
	HEIGHT
);
export const RadioField = loadLater(
	async () => ( await loadChoices() ).RadioField,
	HEIGHT
);
export const Checkbox = loadLater(
	async () => ( await loadChoices() ).Checkbox
);
export const Switch = loadLater( async () => ( await loadChoices() ).Switch );
