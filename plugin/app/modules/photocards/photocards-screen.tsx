/**
 * All photocards.
 */
import { ListPage, useListState } from '@pressylo/app';
import { can, formatDateTime } from '@pressylo/data';
import { Button, getButtonClasses } from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Images, Plus } from 'lucide-react';
import { NewPhotocard } from './new-photocard';
import { listPhotocards } from './photocard-actions';
import { getSizes, getStates } from './photocard-names';
import { CardBadge, CardPicture } from './photocard-parts';

export default function PhotocardsScreen() {
	const { state, change } = useListState();
	const navigate = useNavigate();
	const add = (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New photocard', 'pressylo' ) }
		</Button>
	);
	return (
		<ListPage
			screen="photocards"
			title={ __( 'Photocards', 'pressylo' ) }
			description={ __(
				'Pictures with a headline for social networks. New articles get one by themselves.',
				'pressylo'
			) }
			action={ listPhotocards }
			actions={
				<>
					{ can( 'manage_photocard_templates' ) && (
						<Link
							to="/photocards/templates"
							className={ getButtonClasses( 'normal' ) }
						>
							{ __( 'Templates', 'pressylo' ) }
						</Link>
					) }
					{ add }
				</>
			}
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getStates().map( ( { value, label } ) => ( {
						value,
						label,
					} ) ),
				},
				{
					name: 'size',
					label: __( 'Size', 'pressylo' ),
					choices: getSizes(),
				},
			] }
			columns={ [
				{
					key: 'headline',
					label: __( 'Photocard', 'pressylo' ),
					isTitle: true,
					render: ( card ) => (
						<Link
							to={ `/photocards/${ card.id }` }
							className="flex items-center gap-3 font-semibold wrap-anywhere hover:underline"
						>
							<CardPicture
								card={ card }
								className="h-16 w-16 shrink-0"
							/>
							{ card.headline }
						</Link>
					),
				},
				{
					key: 'size',
					label: __( 'Size', 'pressylo' ),
					render: ( { size } ) =>
						getSizes().find( ( { value } ) => value === size )
							?.label,
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => <CardBadge status={ status } />,
				},
				{
					key: 'updated_at',
					label: __( 'Changed', 'pressylo' ),
					render: ( { updated_at: moment } ) =>
						formatDateTime( moment ),
				},
			] }
			empty={ {
				icon: Images,
				title: __( 'No photocards yet', 'pressylo' ),
				text: __(
					'Publish an article, or make a card for one that is already public.',
					'pressylo'
				),
				action: add,
			} }
		>
			{ state.new && (
				<NewPhotocard
					onClose={ () => change( { new: '' } ) }
					onCreated={ ( [ card ] ) =>
						void navigate( { to: `/photocards/${ card!.id }` } )
					}
				/>
			) }
		</ListPage>
	);
}
