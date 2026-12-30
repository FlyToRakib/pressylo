import { Loaded } from '@pressylo/app';
import {
	type ActionOutput,
	defineAction,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import { Button, Card, Notice, PageHeader, showError } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';

const getSample = defineAction( 'front_page.get_sample_newspaper', 'GET' );
const addSample = defineAction( 'front_page.add_sample_newspaper', 'POST' );
const removeSample = defineAction(
	'front_page.remove_sample_newspaper',
	'POST'
);

type Sample = ActionOutput< 'front_page.get_sample_newspaper' >;

function SampleCard( { sample }: { sample: Sample } ) {
	const add = useChange( addSample );
	const remove = useChange( removeSample, {
		refreshes: [ 'articles', 'taxonomy', 'authors', 'media_library' ],
	} );
	const { state, done, total } = sample;
	return (
		<Card>
			<div className="grid justify-items-start gap-4">
				<p>
					{ sprintf(
						/* translators: %s: number of articles. */
						__(
							'%s invented articles with pictures, sections and authors. So you see your website as it will be. Search engines do not get them, and one click removes exactly these.',
							'pressylo'
						),
						formatNumber( total )
					) }
				</p>
				{ state === 'adding' && (
					<Notice>
						{ sprintf(
							/* translators: 1: number of finished articles, 2: number of all articles. */
							__(
								'%1$s of %2$s articles are there. You can go on working.',
								'pressylo'
							),
							formatNumber( done ),
							formatNumber( total )
						) }
					</Notice>
				) }
				{ state === 'removing' && (
					<Notice>
						{ __(
							'The sample articles are being removed.',
							'pressylo'
						) }
					</Notice>
				) }
				{ state === 'none' && (
					<Button
						kind="main"
						isPending={ add.isPending }
						onPress={ () =>
							add.mutate( {}, { onError: showError } )
						}
					>
						{ __( 'Add the sample newspaper', 'pressylo' ) }
					</Button>
				) }
				{ state === 'ready' && (
					<Button
						kind="danger"
						isPending={ remove.isPending }
						onPress={ () =>
							remove.mutate( {}, { onError: showError } )
						}
					>
						{ __( 'Remove the sample newspaper', 'pressylo' ) }
					</Button>
				) }
			</div>
		</Card>
	);
}

export default function SampleNewspaperPage() {
	const sample = useAction( getSample, {}, { interval: 5000 } );
	return (
		<>
			<PageHeader
				title={ __( 'Sample newspaper', 'pressylo' ) }
				description={ __(
					'A full newspaper to look at, before your own articles are there.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ sample ] }>
				{ () => <SampleCard sample={ sample.data! } /> }
			</Loaded>
		</>
	);
}
