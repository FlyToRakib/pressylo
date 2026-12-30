import { defineAction, type ListItem } from '@pressylo/data';

export const listSections = defineAction( 'taxonomy.list_sections', 'GET' );
export const createSection = defineAction( 'taxonomy.create_section', 'POST' );
export const updateSection = defineAction( 'taxonomy.update_section', 'POST' );
export const deleteSection = defineAction( 'taxonomy.delete_section', 'POST' );
export const listTopics = defineAction( 'taxonomy.list_topics', 'GET' );
export const createTopic = defineAction( 'taxonomy.create_topic', 'POST' );
export const updateTopic = defineAction( 'taxonomy.update_topic', 'POST' );
export const deleteTopic = defineAction( 'taxonomy.delete_topic', 'POST' );
export const mergeTopics = defineAction( 'taxonomy.merge_topics', 'POST' );
export const listDesks = defineAction( 'taxonomy.list_desks', 'GET' );
export const createDesk = defineAction( 'taxonomy.create_desk', 'POST' );
export const updateDesk = defineAction( 'taxonomy.update_desk', 'POST' );
export const deleteDesk = defineAction( 'taxonomy.delete_desk', 'POST' );

export type Term = ListItem< 'taxonomy.list_topics' >;
