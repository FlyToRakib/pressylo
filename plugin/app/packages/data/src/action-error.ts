/**
 * What the server says when something does not work.
 */
export interface ErrorAnswer {
	code?: string;
	message?: string;
	field_errors?: Record< string, string >;
	/** WordPress itself puts more here. */
	data?: Record< string, unknown > | null;
	[ detail: string ]: unknown;
}

export class ActionError extends Error {
	readonly code: string;
	readonly status: number;
	/** One sentence for each wrong field. */
	readonly fields: Record< string, string >;
	readonly details: Record< string, unknown >;

	constructor( answer: ErrorAnswer, status: number, fallback: string ) {
		super( answer.message || fallback );
		const {
			code,
			message,
			data,
			field_errors: fields,
			...details
		} = answer;
		this.code = code ?? 'unexpected_error';
		this.status = status;
		this.fields = fields ?? {};
		this.details = { ...data, ...details };
	}

	/** Nothing reached the server: it can be sent again later. */
	get isOffline() {
		return this.status === 0;
	}
}
