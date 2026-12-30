/** Joins the class names that apply. */
export const joinClasses = (
	...classes: Array< string | false | null | undefined >
) => classes.filter( Boolean ).join( ' ' );
