/**
 * Signs at their place on pages that run from right to left.
 */

/** Invisible. What stands beside it runs from left to right. */
const MARK = '\u200E';

/**
 * Browsers turn "A+" into "+A" and "+880" into "880+" there.
 *
 * @param content What is shown. Only texts are changed.
 */
export const keepSigns = < Content >( content: Content ) =>
	typeof content === 'string' && document.documentElement.dir === 'rtl'
		? content
				.replace(
					/([A-Za-z0-9])([+\u2212-])(?![\p{L}\p{N}])/gu,
					`$1$2${ MARK }`
				)
				.replace(
					/(^|[^\p{L}\p{N}])([+\u2212-]\p{Sc}?[0-9])/gu,
					`$1${ MARK }$2`
				)
		: content;
