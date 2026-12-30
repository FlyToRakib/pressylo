/**
 * Help for the page that is open, beside the page.
 */
import { ArticleList } from '../modules/help/articles';
import { Button, Dialog, getButtonClasses } from '@pressylo/ui';
import { Link, useRouterState } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';

export default function PageHelp( {
	onClose,
	onStartTour,
}: {
	onClose: () => void;
	onStartTour: () => void;
} ) {
	const page = useRouterState( {
		select: ( { location } ) => location.pathname,
	} );
	return (
		<Dialog
			title={ __( 'Help', 'pressylo' ) }
			kind="drawer"
			isOpen
			onClose={ onClose }
		>
			<ArticleList
				choose={ ( articles ) => {
					const fitting = articles.filter(
						( { path } ) => path !== '/' && page.includes( path )
					);
					return fitting.length
						? fitting
						: articles.filter( ( { path } ) => path === '/' );
				} }
			/>
			<div className="flex flex-wrap gap-2">
				<Link
					to="/help"
					onClick={ onClose }
					className={ getButtonClasses() }
				>
					{ __( 'All help', 'pressylo' ) }
				</Link>
				<Button kind="quiet" onPress={ onStartTour }>
					{ __( 'Show me around', 'pressylo' ) }
				</Button>
			</div>
		</Dialog>
	);
}
