import { joinClasses } from './join-classes';

/** The logo, or the first letter of the name until there is one. */
export function PublicationLogo( {
	name,
	url,
	darkUrl,
	isLarge = false,
}: {
	name: string;
	url: string;
	/** For a dark screen. Without it the normal one is used. */
	darkUrl: string;
	isLarge?: boolean;
} ) {
	// A wide logo needs its width to be readable.
	const size = isLarge ? 'max-h-12 max-w-60' : 'size-8';
	if ( ! url ) {
		return (
			<span
				aria-hidden
				className={ joinClasses(
					'grid shrink-0 place-items-center bg-accent font-bold text-white',
					isLarge ? 'size-12 rounded-lg text-xl' : 'size-8 rounded-md'
				) }
			>
				{ [ ...name ][ 0 ]?.toLocaleUpperCase() }
			</span>
		);
	}
	return (
		<>
			<img
				src={ url }
				alt=""
				className={ joinClasses(
					size,
					'shrink-0 object-contain',
					darkUrl
						? 'dark:hidden'
						: 'dark:rounded-sm dark:bg-white dark:p-0.5'
				) }
			/>
			{ darkUrl && (
				<img
					src={ darkUrl }
					alt=""
					className={ joinClasses(
						size,
						'hidden shrink-0 object-contain dark:block'
					) }
				/>
			) }
		</>
	);
}
