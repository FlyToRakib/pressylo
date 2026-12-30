import { loadMessages } from './feedback';
import { loadLater } from './load-later';

export const MessageRegion = loadLater(
	async () => ( await loadMessages() ).MessageRegion
);
