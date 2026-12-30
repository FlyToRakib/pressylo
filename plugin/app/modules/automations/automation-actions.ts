import { type ActionOutput, defineAction } from '@pressylo/data';

export const listAutomations = defineAction(
	'automations.list_automations',
	'GET'
);
export const createAutomation = defineAction(
	'automations.create_automation',
	'POST'
);
export const updateAutomation = defineAction(
	'automations.update_automation',
	'POST'
);
export const deleteAutomation = defineAction(
	'automations.delete_automation',
	'POST'
);
export const testAutomation = defineAction(
	'automations.test_automation',
	'GET'
);
export const listRuns = defineAction(
	'automations.list_automation_runs',
	'GET'
);
export const retryRun = defineAction(
	'automations.retry_automation_run',
	'POST'
);

export type Known = ActionOutput< 'automations.list_automations' >;
export type Automation = Known[ 'automations' ][ number ];
export type StepKind = Known[ 'steps' ][ number ];
export type StepField = StepKind[ 'fields' ][ number ];
export type Condition = Automation[ 'conditions' ][ number ];
export type Step = Automation[ 'steps' ][ number ];
export type Run =
	ActionOutput< 'automations.list_automation_runs' >[ 'items' ][ number ];

/** What a person fills in. */
export type Draft = Pick<
	Automation,
	'name' | 'event' | 'schedule' | 'conditions' | 'steps' | 'is_active'
>;
