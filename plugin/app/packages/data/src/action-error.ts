/**
 * What the server says when something does not work.
 */
export interface ErrorAnswer {
	code?: string;
	message?: string;
	data?: Record< string, unknown > & {
		status?: number;
		field_errors?: Record< string, string >;
	};
}

export class ActionError extends Error {
	readonly code: string;
	readonly status: number;
	/** One sentence for each wrong field. */
	readonly fields: Record< string, string >;
	readonly details: Record< string, unknown >;

	constructor( answer: ErrorAnswer, status: number, fallback: string ) {
		super( answer.message || fallback );
		this.code = answer.code ?? 'unexpected_error';
		this.status = status;
		this.fields = answer.data?.field_errors ?? {};
		this.details = answer.data ?? {};
	}

	/** Nothing reached the server: it can be sent again later. */
	get isOffline() {
		return this.status === 0;
	}
}
