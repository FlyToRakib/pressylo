import { Loaded, orderSections, useListState } from '@pressylo/app';
import { formatNumber, useAction } from '@pressylo/data';
import { Badge, Button, Card, PageHeader, Table } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { FolderPlus } from 'lucide-react';
import { useState } from 'react';
import { listSections, type Term } from './taxonomy-actions';
import { TermDialog } from './term-dialog';

export default function SectionsScreen() {
	const list = useAction( listSections, {} );
	const { state, change } = useListState();
	const [ opened, setOpened ] = useState< Term | null >( null );
	return (
		<>
			<PageHeader
				title={ __( 'Sections', 'pressylo' ) }
				description={ __(
					'The parts of the newspaper, such as Politics or Sport.',
					'pressylo'
				) }
				actions={
					<Button
						kind="main"
						icon={ FolderPlus }
						onPress={ () => change( { new: '1' } ) }
					>
						{ __( 'New section', 'pressylo' ) }
					</Button>
				}
			/>
			<Loaded questions={ [ list ] }>
				{ () => (
					<Card isFlush>
						<Table
							label={ __( 'Sections', 'pressylo' ) }
							items={ orderSections( list.data!.items ) }
							getKey={ ( { id } ) => id }
							columns={ [
								{
									key: 'name',
									label: __( 'Name', 'pressylo' ),
									isTitle: true,
									render: ( section ) => (
										<span
											className="flex flex-wrap items-center gap-2"
											style={ {
												paddingInlineStart: `${ section.level * 1.5 }rem`,
											} }
										>
											<button
												type="button"
												className="min-h-11 text-start font-semibold hover:underline md:min-h-0"
												onClick={ () =>
													setOpened( section )
												}
											>
												{ section.name }
											</button>
											{ section.is_default && (
												<Badge>
													{ __(
														'Default',
														'pressylo'
													) }
												</Badge>
											) }
											{ section.is_being_removed && (
												<Badge tone="warning">
													{ __(
														'Is being removed',
														'pressylo'
													) }
												</Badge>
											) }
										</span>
									),
								},
								{
									key: 'slug',
									label: __( 'Address', 'pressylo' ),
									render: ( { slug } ) => (
										<span className="break-all">
											{ slug }
										</span>
									),
								},
								{
									key: 'article_count',
									label: __( 'Articles', 'pressylo' ),
									isNumber: true,
									render: ( { article_count: count } ) =>
										formatNumber( count ),
								},
							] }
						/>
					</Card>
				) }
			</Loaded>
			{ ( opened || state.new ) && (
				<TermDialog
					isSection
					term={ opened }
					onClose={ () => {
						setOpened( null );
						change( { new: '' } );
					} }
				/>
			) }
		</>
	);
}
