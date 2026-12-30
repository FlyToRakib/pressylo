import { __ } from '@wordpress/i18n';

/**
 * Where the articles of a zone come from.
 *
 * @param mode Name in the code.
 */
export const nameFillMode = ( mode: string ) =>
	( {
		manual: __( 'Only what I choose', 'pressylo' ),
		mixed: __( 'My choice first, then the newest', 'pressylo' ),
		newest: __( 'The newest, by itself', 'pressylo' ),
		most_read: __( 'The most read', 'pressylo' ),
		coverage: __( 'A special coverage', 'pressylo' ),
		live: __( 'Live blogs that are running', 'pressylo' ),
		by_itself: __( 'By itself', 'pressylo' ),
	} )[ mode ] ?? mode;

/**
 * How a zone looks. A child theme may have looks of its own.
 *
 * @param look Name in the theme.
 */
export const nameLook = ( look: string ) =>
	( {
		lead_and_grid: __( 'One large, four small', 'pressylo' ),
		lead_and_list: __( 'One large, a list beside it', 'pressylo' ),
		card_row: __( 'Equal cards', 'pressylo' ),
		headline_list: __( 'Only headlines', 'pressylo' ),
		three_columns: __( 'Beside other sections', 'pressylo' ),
		swipe_row: __( 'Row to swipe', 'pressylo' ),
		portraits: __( 'Faces of the authors', 'pressylo' ),
		wide_feature: __( 'Very large picture', 'pressylo' ),
	} )[ look ] ?? look.replaceAll( '_', ' ' );
