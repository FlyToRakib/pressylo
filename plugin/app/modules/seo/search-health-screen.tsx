/**
 * What keeps the newspaper from being found.
 */
import { getLinkTo, Loaded } from '@pressylo/app';
import { can, formatNumber, useAction } from '@pressylo/data';
import {
	Badge,
	Card,
	Facts,
	getButtonClasses,
	Notice,
	PageHeader,
	Row,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { getSearchHealth } from './seo-actions';

const FileLink = ( { url }: { url: string } ) => (
	<a
		href={ url }
		target="_blank"
		rel="noreferrer"
		className="text-accent-text hover:underline"
	>
		{ new URL( url ).pathname }
	</a>
);

export default function SearchHealthScreen() {
	const health = useAction( getSearchHealth, {} );
	return (
		<>
			<PageHeader
				title={ __( 'Search health', 'pressylo' ) }
				description={ __(
					'Titles, sitemaps and data for search engines are made by themselves. Here is what only people can do.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ health ] }>
				{ () => {
					const {
						problems,
						other_plugin: otherPlugin,
						news,
						checks,
						redirect_count: redirects,
						missing_count: missing,
						topics,
						sitemap_url: sitemapUrl,
						news_url: newsUrl,
					} = health.data!;
					const open = news.filter( ( { is_ok: isOk } ) => ! isOk );
					const found = checks
						.filter( ( { article_count: count } ) => count > 0 )
						.sort( ( a, b ) => b.article_count - a.article_count );
					return (
						<div className="grid gap-4">
							{ problems.map( ( problem ) => (
								<Notice key={ problem } tone="danger">
									{ problem }
								</Notice>
							) ) }
							{ otherPlugin && (
								<Notice>
									{ sprintf(
										/* translators: %s: name of a plugin. */
										__(
											'The plugin "%s" writes titles and data for search engines too. Pressylo steps back, so nothing is said twice.',
											'pressylo'
										),
										otherPlugin
									) }
								</Notice>
							) }
							<Card
								title={ __(
									'Ready for Google News',
									'pressylo'
								) }
								action={
									<Badge
										tone={
											open.length ? 'warning' : 'success'
										}
									>
										{ sprintf(
											/* translators: 1: finished points, 2: all points. */
											__( '%1$s of %2$s', 'pressylo' ),
											formatNumber(
												news.length - open.length
											),
											formatNumber( news.length )
										) }
									</Badge>
								}
							>
								{ open.length ? (
									open.map(
										( { key, label, help, path } ) => (
											<Row
												key={ key }
												title={ label }
												name={ label }
												end={
													path && (
														<Link
															to={
																`/${ path }` as never
															}
															className={ getButtonClasses() }
														>
															{ __(
																'Open',
																'pressylo'
															) }
														</Link>
													)
												}
											>
												{ help }
											</Row>
										)
									)
								) : (
									<p>
										{ __(
											'Everything that Google asks for is there. Google decides by itself what it shows.',
											'pressylo'
										) }
									</p>
								) }
							</Card>
							<Card title={ __( 'Articles', 'pressylo' ) }>
								{ found.length ? (
									found.map(
										( {
											key,
											label,
											article_count: count,
										} ) => (
											<Row
												key={ key }
												title={ label }
												name={ label }
												end={
													<Link
														{ ...getLinkTo(
															`search-health/articles?check=${ key }`
														) }
														className={ getButtonClasses() }
													>
														{ __(
															'Show',
															'pressylo'
														) }
													</Link>
												}
											>
												{ sprintf(
													/* translators: %s: number of articles. */
													_n(
														'%s article',
														'%s articles',
														count,
														'pressylo'
													),
													formatNumber( count )
												) }
											</Row>
										)
									)
								) : (
									<p>
										{ __(
											'No problems were found. All public articles are checked again and again.',
											'pressylo'
										) }
									</p>
								) }
							</Card>
							{ topics.empty_count + topics.small_count > 0 && (
								<Card
									title={ __( 'Topics', 'pressylo' ) }
									action={
										<Link
											{ ...getLinkTo(
												'topics?sort=article_count'
											) }
											className={ getButtonClasses() }
										>
											{ __( 'Show', 'pressylo' ) }
										</Link>
									}
								>
									<p>
										{ sprintf(
											/* translators: 1: number of topics, 2: number of topics without articles, 3: number of topics with one or two articles. */
											__(
												'Of %1$s topics, %2$s have no article and %3$s have only one or two. Search engines do not list them. Join topics that mean the same.',
												'pressylo'
											),
											formatNumber( topics.all_count ),
											formatNumber( topics.empty_count ),
											formatNumber( topics.small_count )
										) }
									</p>
								</Card>
							) }
							<Card
								title={ __(
									'Addresses and files',
									'pressylo'
								) }
								action={
									can( 'manage_redirects' ) && (
										<Link
											to={ '/redirects' as never }
											className={ getButtonClasses() }
										>
											{ __(
												'Old addresses',
												'pressylo'
											) }
										</Link>
									)
								}
							>
								<Facts
									facts={ [
										[
											__(
												'Old addresses that lead on',
												'pressylo'
											),
											formatNumber( redirects ),
										],
										[
											__(
												'Addresses not found',
												'pressylo'
											),
											formatNumber( missing ),
										],
										[
											__(
												'Sitemap for search engines',
												'pressylo'
											),
											<FileLink
												key="sitemap"
												url={ sitemapUrl }
											/>,
										],
										[
											__(
												'Sitemap for news',
												'pressylo'
											),
											<FileLink
												key="news"
												url={ newsUrl }
											/>,
										],
									] }
								/>
							</Card>
						</div>
					);
				} }
			</Loaded>
		</>
	);
}
