import { formatNumber } from '@pressylo/data';

/** What services cost is counted in US dollars. */
export const formatMoney = ( dollars: number ) =>
	`$${ formatNumber( dollars, 2 ) }`;
