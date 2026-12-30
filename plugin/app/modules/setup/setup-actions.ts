import {
	type ActionInput,
	type ActionOutput,
	defineAction,
} from '@pressylo/data';

export const getSetupProgress = defineAction(
	'platform.get_setup_progress',
	'GET'
);
export const saveSetupStep = defineAction( 'platform.save_setup_step', 'POST' );
export const finishSetup = defineAction( 'platform.finish_setup', 'POST' );
export const closeNextSteps = defineAction(
	'platform.close_next_steps',
	'POST'
);
export const getSettings = defineAction( 'platform.get_settings', 'GET' );
export const updateSettings = defineAction(
	'platform.update_settings',
	'POST'
);

export type Setup = ActionOutput< 'platform.get_setup_progress' >;
type StepInput = ActionInput< 'platform.save_setup_step' >;
export type StepKey = StepInput[ 'step' ];
export type Kind = NonNullable< StepInput[ 'kind' ] >;
/** What the server remembers of a step, besides that it is done. */
export type StepAnswers = Omit< StepInput, 'step' | 'is_skipped' >;
