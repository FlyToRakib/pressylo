import { defineAction } from '@pressylo/data';

export const getHealth = defineAction( 'platform.get_health', 'GET' );
export const restartJob = defineAction( 'platform.restart_job', 'POST' );
