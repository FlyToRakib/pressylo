import { getLinkTo } from '@pressylo/app';
import { can, defineAction, runAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Row,
	showError,
	showMessage,
	Switch,
} from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { finishSetup, type StepKey } from './setup-actions';
import { StepTitle, useStep } from './step-frame';

const addSample = defineAction( 'front_page.add_sample_newspaper', 'POST' );

export const getStepNames = (): Record< string, string > => ( {
	publication: __( 'Newspaper', 'pressylo' ),
	kind: __( 'Kind', 'pressylo' ),
	sections: __( 'Sections', 'pressylo' ),
	team: __( 'Team', 'pressylo' ),
	look: __( 'Look', 'pressylo' ),
	ai: __( 'AI', 'pressylo' ),
	search: __( 'Search and visitors', 'pressylo' ),
	speed: __( 'Speed', 'pressylo' ),
	ready: __( 'Ready', 'pressylo' ),
} );

/** What is done, and the pages every newspaper needs. */
export function ReadyStep() {
	const { setup, goOn, goBack } = useStep();
	const navigate = useNavigate();
	const isNew = ! setup.has_articles && ! setup.is_finished;
	const [ hasPages, setPages ] = useState( isNew );
	const [ hasSample, setSample ] = useState( false );
	const [ isWorking, setWorking ] = useState( false );
	const finish = useChange( finishSetup, { refreshes: [ 'front_page' ] } );
	const names = getStepNames();

	const end = async () => {
		setWorking( true );
		try {
			if ( hasSample ) {
				await runAction( addSample, {} );
			}
			await finish.mutateAsync( { has_pages: hasPages } );
			showMessage( __( 'Your newspaper is ready.', 'pressylo' ) );
			void navigate(
				isNew && can( 'create_articles' )
					? getLinkTo( 'articles?new=1' )
					: { to: '/' }
			);
		} catch ( error ) {
			showError( error as Error );
			setWorking( false );
		}
	};

	return (
		<div className="grid gap-6">
			<StepTitle
				title={ __( 'Your newspaper is ready', 'pressylo' ) }
				text={ __(
					'Everything can be changed later. What you skipped has a good setting already.',
					'pressylo'
				) }
			/>
			<div>
				{ setup.steps.map( ( { key, state } ) => (
					<Row
						key={ key }
						title={ names[ key ] }
						name={ names[ key ] }
						end={
							state === 'done' ? (
								<Badge tone="success">
									{ __( 'Done', 'pressylo' ) }
								</Badge>
							) : (
								<Button
									onPress={ () => goOn( key as StepKey ) }
								>
									{ __( 'Do it now', 'pressylo' ) }
								</Button>
							)
						}
					/>
				) ) }
			</div>
			<div className="grid gap-4">
				<div>
					<Switch isSelected={ hasPages } onChange={ setPages }>
						{ __(
							'Make the pages every newspaper needs',
							'pressylo'
						) }
					</Switch>
					<p className="text-muted">
						{ __(
							'Contact, Our team and How we correct mistakes are published. About us, Editorial rules and Privacy wait as drafts for your own words. Pages you have stay as they are.',
							'pressylo'
						) }
					</p>
				</div>
				{ isNew && (
					<div>
						<Switch isSelected={ hasSample } onChange={ setSample }>
							{ __( 'Add sample articles', 'pressylo' ) }
						</Switch>
						<p className="text-muted">
							{ __(
								'So you see how a full website looks. Search engines do not get them, and one click removes them.',
								'pressylo'
							) }
						</p>
					</div>
				) }
			</div>
			<ActionRow>
				{ goBack && (
					<Button
						kind="quiet"
						onPress={ goBack }
						isDisabled={ isWorking }
					>
						{ __( 'Back', 'pressylo' ) }
					</Button>
				) }
				<Button
					kind="main"
					isPending={ isWorking }
					onPress={ () => void end() }
				>
					{ isNew && can( 'create_articles' )
						? __( 'Finish and write the first article', 'pressylo' )
						: __( 'Finish', 'pressylo' ) }
				</Button>
			</ActionRow>
		</div>
	);
}
