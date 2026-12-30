/**
 * Made by tools/types/generate-action-types.mjs from the schemas in PHP.
 * Changes by hand are lost.
 */
export interface ActionTypes {
	'access.assign_role': {
		method: 'POST';
		input: {
			user_id: number;
			roles: Array< {
				role: string;
				scope_type?:
					'' | 'all' | 'desk' | 'section' | 'own' | 'advertiser';
				scope_ids?: Array< number >;
				ends_at?: string | null;
			} >;
		};
		output: {
			id: number;
			username: string;
			display_name: string;
			email: string;
			status: string;
			is_administrator: boolean;
			roles: Array< {
				role: string;
				scope_type: string;
				scope_ids: Array< number >;
				ends_at: string | null;
			} >;
			created_at: string;
		};
	};
	'access.create_role': {
		method: 'POST';
		input: {
			label: string;
			permissions: Array< string >;
			scope_type: 'all' | 'desk' | 'section' | 'own' | 'advertiser';
		};
		output: {
			key: string;
			label: string;
			permissions: Array< string >;
			scope_type: string;
			is_custom: boolean;
			version: number;
			can_be_given: boolean;
		};
	};
	'access.delete_role': {
		method: 'POST';
		input: {
			role: string;
			replacement?: string;
		};
		output: {
			changed_people: number;
		};
	};
	'access.list_roles': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			roles: Array< {
				key: string;
				label: string;
				permissions: Array< string >;
				scope_type: string;
				is_custom: boolean;
				version: number;
				can_be_given: boolean;
			} >;
			permissions: Array< {
				key: string;
				label: string;
				module: string;
				module_label: string;
				ignores_scope: boolean;
			} >;
		};
	};
	'access.update_role': {
		method: 'POST';
		input: {
			role: string;
			label?: string;
			permissions?: Array< string >;
			scope_type?: 'all' | 'desk' | 'section' | 'own' | 'advertiser';
			version: number;
		};
		output: {
			key: string;
			label: string;
			permissions: Array< string >;
			scope_type: string;
			is_custom: boolean;
			version: number;
			can_be_given: boolean;
		};
	};
	'accounts.add_passkey': {
		method: 'POST';
		input: {
			name: string;
			client_data_json: string;
			attestation_object: string;
		};
		output: {
			id: number;
		};
	};
	'accounts.add_second_step': {
		method: 'POST';
		input: {
			method: 'authenticator_app' | 'email_code';
		};
		output: {
			secret: string;
			address: string;
		};
	};
	'accounts.change_own_password': {
		method: 'POST';
		input: {
			password: string;
		};
		output: {
			is_changed: boolean;
		};
	};
	'accounts.confirm_identity': {
		method: 'POST';
		input: {
			proof: string;
			method?: 'password' | 'authenticator_app';
		};
		output: {
			is_confirmed: boolean;
		};
	};
	'accounts.confirm_second_step': {
		method: 'POST';
		input: {
			method: 'authenticator_app' | 'email_code';
			code: string;
		};
		output: {
			recovery_codes: Array< string >;
		};
	};
	'accounts.create_recovery_codes': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			recovery_codes: Array< string >;
		};
	};
	'accounts.create_staff_account': {
		method: 'POST';
		input: {
			display_name: string;
			email: string;
			username?: string;
			roles: Array< {
				role: string;
				scope_type?:
					'' | 'all' | 'desk' | 'section' | 'own' | 'advertiser';
				scope_ids?: Array< number >;
				ends_at?: string | null;
			} >;
			with_invitation?: boolean;
		};
		output: {
			id: number;
			username: string;
			display_name: string;
			email: string;
			status: string;
			is_administrator: boolean;
			roles: Array< {
				role: string;
				scope_type: string;
				scope_ids: Array< number >;
				ends_at: string | null;
			} >;
			created_at: string;
		};
	};
	'accounts.end_other_sessions': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			is_done: boolean;
		};
	};
	'accounts.end_own_session': {
		method: 'POST';
		input: {
			session: string;
		};
		output: {
			is_current: boolean;
		};
	};
	'accounts.get_own_account': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			id: number;
			username: string;
			display_name: string;
			email: string;
			locale: string;
			is_administrator: boolean;
			roles: Array< string >;
			permissions: Array< string >;
			second_steps: Array< string >;
			recovery_code_count: number;
			passkeys: Array< {
				id: number;
				name: string;
				created_at: string;
				last_used_at: string | null;
			} >;
			must_set_up_second_step: boolean;
			is_recently_confirmed: boolean;
		};
	};
	'accounts.get_staff_account': {
		method: 'GET';
		input: {
			user_id: number;
		};
		output: {
			can_be_changed: boolean;
			id: number;
			username: string;
			display_name: string;
			email: string;
			status: string;
			is_administrator: boolean;
			roles: Array< {
				role: string;
				scope_type: string;
				scope_ids: Array< number >;
				ends_at: string | null;
			} >;
			created_at: string;
		};
	};
	'accounts.invite_staff': {
		method: 'POST';
		input: {
			user_id: number;
		};
		output: {
			id: number;
			username: string;
			display_name: string;
			email: string;
			status: string;
			is_administrator: boolean;
			roles: Array< {
				role: string;
				scope_type: string;
				scope_ids: Array< number >;
				ends_at: string | null;
			} >;
			created_at: string;
		};
	};
	'accounts.list_colleagues': {
		method: 'GET';
		input: {
			search?: string;
		};
		output: {
			items: Array< {
				id: number;
				name: string;
			} >;
		};
	};
	'accounts.list_own_sessions': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			items: Array< {
				id: string;
				is_current: boolean;
				started_at: number;
				last_active_at: number;
				ip_address: string;
				user_agent: string;
			} >;
		};
	};
	'accounts.list_staff_accounts': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
				role?: string;
				status?: 'active' | 'suspended';
			};
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				username: string;
				display_name: string;
				email: string;
				status: string;
				is_administrator: boolean;
				roles: Array< {
					role: string;
					scope_type: string;
					scope_ids: Array< number >;
					ends_at: string | null;
				} >;
				created_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'accounts.reactivate_staff_account': {
		method: 'POST';
		input: {
			user_id: number;
		};
		output: {
			id: number;
			username: string;
			display_name: string;
			email: string;
			status: string;
			is_administrator: boolean;
			roles: Array< {
				role: string;
				scope_type: string;
				scope_ids: Array< number >;
				ends_at: string | null;
			} >;
			created_at: string;
		};
	};
	'accounts.remove_passkey': {
		method: 'POST';
		input: {
			id: number;
		};
		output: {
			id: number;
		};
	};
	'accounts.remove_second_step': {
		method: 'POST';
		input: {
			method: 'authenticator_app' | 'email_code';
		};
		output: {
			is_removed: boolean;
		};
	};
	'accounts.rename_passkey': {
		method: 'POST';
		input: {
			id: number;
			name: string;
		};
		output: {
			id: number;
		};
	};
	'accounts.reset_second_step': {
		method: 'POST';
		input: {
			user_id: number;
		};
		output: {
			id: number;
			username: string;
			display_name: string;
			email: string;
			status: string;
			is_administrator: boolean;
			roles: Array< {
				role: string;
				scope_type: string;
				scope_ids: Array< number >;
				ends_at: string | null;
			} >;
			created_at: string;
		};
	};
	'accounts.start_passkey': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			options: Record< string, unknown >;
		};
	};
	'accounts.suspend_staff_account': {
		method: 'POST';
		input: {
			user_id: number;
			reason?: string;
		};
		output: {
			id: number;
			username: string;
			display_name: string;
			email: string;
			status: string;
			is_administrator: boolean;
			roles: Array< {
				role: string;
				scope_type: string;
				scope_ids: Array< number >;
				ends_at: string | null;
			} >;
			created_at: string;
		};
	};
	'accounts.update_own_account': {
		method: 'POST';
		input: {
			display_name: string;
			locale?: string;
		};
		output: {
			display_name: string;
			locale: string;
		};
	};
	'accounts.update_staff_account': {
		method: 'POST';
		input: {
			user_id: number;
			display_name?: string;
			email?: string;
		};
		output: {
			id: number;
			username: string;
			display_name: string;
			email: string;
			status: string;
			is_administrator: boolean;
			roles: Array< {
				role: string;
				scope_type: string;
				scope_ids: Array< number >;
				ends_at: string | null;
			} >;
			created_at: string;
		};
	};
	'articles.autosave_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			headline?: string;
			content?: string;
			standfirst?: string;
			slug?: string;
			main_image_id?: number;
			main_section_id?: number;
			section_ids?: Array< number >;
			topic_ids?: Array< number >;
			bylines?: Array< {
				author_profile_id: number;
				credit_role:
					'reporter' | 'photographer' | 'translator' | 'editor';
			} >;
			has_comments?: boolean;
			story_format?:
				| 'standard'
				| 'breaking'
				| 'live_blog'
				| 'video'
				| 'audio'
				| 'gallery'
				| 'opinion'
				| 'editorial'
				| 'analysis'
				| 'interview'
				| 'review'
				| 'explainer'
				| 'fact_check'
				| 'press_release'
				| 'sponsored';
			desk_id?: number;
			priority?: number;
			due_at?: string | null;
			embargo_until?: string | null;
			expires_at?: string | null;
			expiry_action?: 'unlist' | 'unpublish';
			is_breaking?: boolean;
			is_exclusive?: boolean;
			is_sponsored?: boolean;
			ad_mode?: 'all' | 'own_only' | 'none';
			has_paid_links?: boolean;
			lead_media?: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields?: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings?: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids?: Array< number >;
			place_name?: string;
			kicker?: string;
			dateline?: string;
			source_name?: string;
			front_headline?: string;
			social_headline?: string;
			label?: string;
			push_mode?: 'auto' | 'off';
			ai_use?: 'none' | 'assisted' | 'written';
		};
		output: {
			version: number;
			saved_at: string;
			autosave_id: number;
		};
	};
	'articles.compare_revisions': {
		method: 'GET';
		input: {
			article_id: number;
			from_revision_id: number;
			to_revision_id?: number;
		};
		output: {
			from: {
				headline: string;
				standfirst: string;
				content: string;
				saved_at: string;
			};
			to: {
				headline: string;
				standfirst: string;
				content: string;
				saved_at: string;
			};
		};
	};
	'articles.create_article': {
		method: 'POST';
		input: {
			headline?: string;
			content?: string;
			standfirst?: string;
			slug?: string;
			main_image_id?: number;
			main_section_id?: number;
			section_ids?: Array< number >;
			topic_ids?: Array< number >;
			bylines?: Array< {
				author_profile_id: number;
				credit_role:
					'reporter' | 'photographer' | 'translator' | 'editor';
			} >;
			has_comments?: boolean;
			story_format?:
				| 'standard'
				| 'breaking'
				| 'live_blog'
				| 'video'
				| 'audio'
				| 'gallery'
				| 'opinion'
				| 'editorial'
				| 'analysis'
				| 'interview'
				| 'review'
				| 'explainer'
				| 'fact_check'
				| 'press_release'
				| 'sponsored';
			desk_id?: number;
			priority?: number;
			due_at?: string | null;
			embargo_until?: string | null;
			expires_at?: string | null;
			expiry_action?: 'unlist' | 'unpublish';
			is_breaking?: boolean;
			is_exclusive?: boolean;
			is_sponsored?: boolean;
			ad_mode?: 'all' | 'own_only' | 'none';
			has_paid_links?: boolean;
			lead_media?: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields?: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings?: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids?: Array< number >;
			place_name?: string;
			kicker?: string;
			dateline?: string;
			source_name?: string;
			front_headline?: string;
			social_headline?: string;
			label?: string;
			push_mode?: 'auto' | 'off';
			ai_use?: 'none' | 'assisted' | 'written';
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.create_preview_link': {
		method: 'POST';
		input: {
			article_id: number;
			days?: number;
		};
		output: {
			url: string;
			expires_at: string;
		};
	};
	'articles.delete_article': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			article_id: number;
		};
	};
	'articles.duplicate_article': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.get_address_settings': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			style: string;
			styles: Array< {
				key: string;
				example: string;
			} >;
			article_count: number;
		};
	};
	'articles.get_article': {
		method: 'GET';
		input: {
			article_id: number;
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.list_articles': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
				stage?:
					| 'writing'
					| 'returned'
					| 'section_edit'
					| 'copy_edit'
					| 'fact_check'
					| 'legal_review'
					| 'ready'
					| 'scheduled'
					| 'published'
					| 'spiked';
				post_status?:
					'draft' | 'pending' | 'future' | 'publish' | 'private';
				is_in_trash?: boolean;
				story_format?:
					| 'standard'
					| 'breaking'
					| 'live_blog'
					| 'video'
					| 'audio'
					| 'gallery'
					| 'opinion'
					| 'editorial'
					| 'analysis'
					| 'interview'
					| 'review'
					| 'explainer'
					| 'fact_check'
					| 'press_release'
					| 'sponsored';
				section_id?: number;
				topic_id?: number;
				desk_id?: number;
				author_id?: number;
				needs_review?: boolean;
				published_from?: string;
				published_until?: string;
			};
			sort?: '-updated' | 'updated' | '-published' | 'published' | 'due';
			limit?: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				version: number;
				headline: string;
				status: string;
				stage: string;
				story_format: string;
				main_section_id: number;
				section_name: string;
				desk_id: number;
				author_id: number;
				author_names: Array< string >;
				image_url: string;
				url: string;
				priority: number;
				word_count: number;
				is_breaking: boolean;
				needs_review: boolean;
				due_at: string | null;
				published_at: string | null;
				retracted_at: string | null;
				updated_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'articles.list_corrections': {
		method: 'GET';
		input: {
			filter?: {
				article_id?: number;
				correction_type?:
					'correction' | 'clarification' | 'update' | 'retraction';
			};
			sort?: '-published';
			limit?: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				article_id: number;
				headline: string;
				url: string;
				correction_type: string;
				body: string;
				approved_by_name: string;
				published_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'articles.list_preview_links': {
		method: 'GET';
		input: {
			article_id: number;
		};
		output: {
			items: Array< {
				id: number;
				expires_at: string;
				created_at: string;
				created_by_name: string;
			} >;
		};
	};
	'articles.list_revisions': {
		method: 'GET';
		input: {
			article_id: number;
		};
		output: {
			items: Array< {
				id: number;
				saved_at: string;
				author_name: string;
				word_count: number;
				is_autosave: boolean;
			} >;
		};
	};
	'articles.lock_article': {
		method: 'POST';
		input: {
			article_id: number;
			takes_over?: boolean;
		};
		output: {
			is_own: boolean;
			locked_by_name: string;
		};
	};
	'articles.mark_article_as_reviewed': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.publish_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.publish_correction': {
		method: 'POST';
		input: {
			article_id: number;
			correction_type: 'correction' | 'clarification' | 'update';
			body: string;
		};
		output: {
			id: number;
			article_id: number;
			headline: string;
			url: string;
			correction_type: string;
			body: string;
			approved_by_name: string;
			published_at: string;
		};
	};
	'articles.release_article_lock': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			is_released: boolean;
		};
	};
	'articles.restore_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.restore_revision': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			revision_id: number;
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.retract_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			body: string;
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.revoke_preview_link': {
		method: 'POST';
		input: {
			article_id: number;
			preview_link_id: number;
		};
		output: {
			preview_link_id: number;
		};
	};
	'articles.schedule_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			publish_at: string;
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.trash_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
		};
		output: {
			article_id: number;
		};
	};
	'articles.unpublish_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			reason?: string;
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.update_address_settings': {
		method: 'POST';
		input: {
			style:
				| 'wordpress'
				| 'section_number_words'
				| 'section_number'
				| 'own_script';
		};
		output: {
			style: string;
			styles: Array< {
				key: string;
				example: string;
			} >;
			article_count: number;
		};
	};
	'articles.update_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			is_public_update?: boolean;
			headline?: string;
			content?: string;
			standfirst?: string;
			slug?: string;
			main_image_id?: number;
			main_section_id?: number;
			section_ids?: Array< number >;
			topic_ids?: Array< number >;
			bylines?: Array< {
				author_profile_id: number;
				credit_role:
					'reporter' | 'photographer' | 'translator' | 'editor';
			} >;
			has_comments?: boolean;
			story_format?:
				| 'standard'
				| 'breaking'
				| 'live_blog'
				| 'video'
				| 'audio'
				| 'gallery'
				| 'opinion'
				| 'editorial'
				| 'analysis'
				| 'interview'
				| 'review'
				| 'explainer'
				| 'fact_check'
				| 'press_release'
				| 'sponsored';
			desk_id?: number;
			priority?: number;
			due_at?: string | null;
			embargo_until?: string | null;
			expires_at?: string | null;
			expiry_action?: 'unlist' | 'unpublish';
			is_breaking?: boolean;
			is_exclusive?: boolean;
			is_sponsored?: boolean;
			ad_mode?: 'all' | 'own_only' | 'none';
			has_paid_links?: boolean;
			lead_media?: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields?: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings?: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids?: Array< number >;
			place_name?: string;
			kicker?: string;
			dateline?: string;
			source_name?: string;
			front_headline?: string;
			social_headline?: string;
			label?: string;
			push_mode?: 'auto' | 'off';
			ai_use?: 'none' | 'assisted' | 'written';
		};
		output: {
			content: string;
			standfirst: string;
			slug: string;
			main_image_id: number;
			section_ids: Array< number >;
			topics: Array< {
				id: number;
				name: string;
			} >;
			bylines: Array< {
				author_profile_id: number;
				display_name: string;
				credit_role: string;
			} >;
			related: Array< {
				id: number;
				headline: string;
			} >;
			has_comments: boolean;
			preview_url: string;
			created_at: string;
			autosave_id: number;
			allowed_actions: Array< string >;
			id: number;
			version: number;
			headline: string;
			status: string;
			stage: string;
			story_format: string;
			main_section_id: number;
			section_name: string;
			desk_id: number;
			author_id: number;
			author_names: Array< string >;
			image_url: string;
			url: string;
			priority: number;
			word_count: number;
			is_breaking: boolean;
			needs_review: boolean;
			due_at: string | null;
			published_at: string | null;
			retracted_at: string | null;
			updated_at: string;
			embargo_until: string | null;
			expires_at: string | null;
			expiry_action: 'unlist' | 'unpublish';
			is_exclusive: boolean;
			is_sponsored: boolean;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
			};
			format_fields: {
				rating?: number;
				reviewed_item?: string;
				claim?: string;
				claimed_by?: string;
				verdict?:
					| 'true'
					| 'mostly_true'
					| 'half_true'
					| 'mostly_false'
					| 'false'
					| 'unproven';
				person_name?: string;
				person_role?: string;
			};
			search_settings: {
				title?: string;
				description?: string;
				is_hidden?: boolean;
				original_url?: string;
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'assignments.accept_assignment': {
		method: 'POST';
		input: {
			assignment_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			brief: string;
			section_id: number;
			section_name: string;
			desk_id: number;
			assignee_id: number;
			assignee_name: string;
			photographer_id: number;
			photographer_name: string;
			article_id: number;
			status: string;
			due_at: string | null;
			length_words: number;
			place_name: string;
			attachments: Array< {
				id: number;
				title: string;
				url: string;
			} >;
			decision_reason: string;
			created_by_name: string;
			created_at: string;
			allowed_actions: Array< string >;
		};
	};
	'assignments.accept_pitch': {
		method: 'POST';
		input: {
			assignment_id: number;
			version: number;
			title?: string;
			brief?: string;
			section_id?: number;
			desk_id?: number;
			assignee_id?: number;
			photographer_id?: number;
			due_at?: string | null;
			length_words?: number;
			place_name?: string;
			attachment_ids?: Array< number >;
		};
		output: {
			id: number;
			version: number;
			title: string;
			brief: string;
			section_id: number;
			section_name: string;
			desk_id: number;
			assignee_id: number;
			assignee_name: string;
			photographer_id: number;
			photographer_name: string;
			article_id: number;
			status: string;
			due_at: string | null;
			length_words: number;
			place_name: string;
			attachments: Array< {
				id: number;
				title: string;
				url: string;
			} >;
			decision_reason: string;
			created_by_name: string;
			created_at: string;
			allowed_actions: Array< string >;
		};
	};
	'assignments.cancel_assignment': {
		method: 'POST';
		input: {
			assignment_id: number;
			version: number;
			reason: string;
		};
		output: {
			id: number;
			version: number;
			title: string;
			brief: string;
			section_id: number;
			section_name: string;
			desk_id: number;
			assignee_id: number;
			assignee_name: string;
			photographer_id: number;
			photographer_name: string;
			article_id: number;
			status: string;
			due_at: string | null;
			length_words: number;
			place_name: string;
			attachments: Array< {
				id: number;
				title: string;
				url: string;
			} >;
			decision_reason: string;
			created_by_name: string;
			created_at: string;
			allowed_actions: Array< string >;
		};
	};
	'assignments.complete_assignment': {
		method: 'POST';
		input: {
			assignment_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			brief: string;
			section_id: number;
			section_name: string;
			desk_id: number;
			assignee_id: number;
			assignee_name: string;
			photographer_id: number;
			photographer_name: string;
			article_id: number;
			status: string;
			due_at: string | null;
			length_words: number;
			place_name: string;
			attachments: Array< {
				id: number;
				title: string;
				url: string;
			} >;
			decision_reason: string;
			created_by_name: string;
			created_at: string;
			allowed_actions: Array< string >;
		};
	};
	'assignments.create_assignment': {
		method: 'POST';
		input: {
			title: string;
			brief?: string;
			section_id?: number;
			desk_id?: number;
			assignee_id?: number;
			photographer_id?: number;
			due_at?: string | null;
			length_words?: number;
			place_name?: string;
			attachment_ids?: Array< number >;
			article_id?: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			brief: string;
			section_id: number;
			section_name: string;
			desk_id: number;
			assignee_id: number;
			assignee_name: string;
			photographer_id: number;
			photographer_name: string;
			article_id: number;
			status: string;
			due_at: string | null;
			length_words: number;
			place_name: string;
			attachments: Array< {
				id: number;
				title: string;
				url: string;
			} >;
			decision_reason: string;
			created_by_name: string;
			created_at: string;
			allowed_actions: Array< string >;
		};
	};
	'assignments.decline_assignment': {
		method: 'POST';
		input: {
			assignment_id: number;
			version: number;
			reason: string;
		};
		output: {
			id: number;
			version: number;
			title: string;
			brief: string;
			section_id: number;
			section_name: string;
			desk_id: number;
			assignee_id: number;
			assignee_name: string;
			photographer_id: number;
			photographer_name: string;
			article_id: number;
			status: string;
			due_at: string | null;
			length_words: number;
			place_name: string;
			attachments: Array< {
				id: number;
				title: string;
				url: string;
			} >;
			decision_reason: string;
			created_by_name: string;
			created_at: string;
			allowed_actions: Array< string >;
		};
	};
	'assignments.decline_pitch': {
		method: 'POST';
		input: {
			assignment_id: number;
			version: number;
			reason: string;
		};
		output: {
			id: number;
			version: number;
			title: string;
			brief: string;
			section_id: number;
			section_name: string;
			desk_id: number;
			assignee_id: number;
			assignee_name: string;
			photographer_id: number;
			photographer_name: string;
			article_id: number;
			status: string;
			due_at: string | null;
			length_words: number;
			place_name: string;
			attachments: Array< {
				id: number;
				title: string;
				url: string;
			} >;
			decision_reason: string;
			created_by_name: string;
			created_at: string;
			allowed_actions: Array< string >;
		};
	};
	'assignments.get_calendar': {
		method: 'GET';
		input: {
			from: string;
			until: string;
			section_id?: number;
			desk_id?: number;
		};
		output: {
			items: Array< {
				kind: string;
				record_id: number;
				version: number;
				title: string;
				moment: string;
				state: string;
				section_name: string;
				person_name: string;
				path: string;
				may_move: boolean;
			} >;
			is_full: boolean;
		};
	};
	'assignments.list_assignments': {
		method: 'GET';
		input: {
			filter?: {
				assignment_id?: number;
				kind?: 'pitch' | 'assignment';
				state?: 'open' | 'closed';
				section_id?: number;
				desk_id?: number;
				assignee_id?: number;
				article_id?: number;
				is_own?: boolean;
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				version: number;
				title: string;
				brief: string;
				section_id: number;
				section_name: string;
				desk_id: number;
				assignee_id: number;
				assignee_name: string;
				photographer_id: number;
				photographer_name: string;
				article_id: number;
				status: string;
				due_at: string | null;
				length_words: number;
				place_name: string;
				attachments: Array< {
					id: number;
					title: string;
					url: string;
				} >;
				decision_reason: string;
				created_by_name: string;
				created_at: string;
				allowed_actions: Array< string >;
			} >;
			next_cursor: string | null;
		};
	};
	'assignments.move_calendar_item': {
		method: 'POST';
		input: {
			kind: 'publication' | 'deadline' | 'assignment';
			record_id: number;
			version: number;
			moment: string;
		};
		output: {
			record_id: number;
			version: number;
			moment: string;
		};
	};
	'assignments.submit_pitch': {
		method: 'POST';
		input: {
			title: string;
			brief?: string;
			section_id?: number;
			due_at?: string | null;
			length_words?: number;
			place_name?: string;
			attachment_ids?: Array< number >;
		};
		output: {
			id: number;
			version: number;
			title: string;
			brief: string;
			section_id: number;
			section_name: string;
			desk_id: number;
			assignee_id: number;
			assignee_name: string;
			photographer_id: number;
			photographer_name: string;
			article_id: number;
			status: string;
			due_at: string | null;
			length_words: number;
			place_name: string;
			attachments: Array< {
				id: number;
				title: string;
				url: string;
			} >;
			decision_reason: string;
			created_by_name: string;
			created_at: string;
			allowed_actions: Array< string >;
		};
	};
	'assignments.update_assignment': {
		method: 'POST';
		input: {
			assignment_id: number;
			version: number;
			title?: string;
			brief?: string;
			section_id?: number;
			desk_id?: number;
			assignee_id?: number;
			photographer_id?: number;
			due_at?: string | null;
			length_words?: number;
			place_name?: string;
			attachment_ids?: Array< number >;
		};
		output: {
			id: number;
			version: number;
			title: string;
			brief: string;
			section_id: number;
			section_name: string;
			desk_id: number;
			assignee_id: number;
			assignee_name: string;
			photographer_id: number;
			photographer_name: string;
			article_id: number;
			status: string;
			due_at: string | null;
			length_words: number;
			place_name: string;
			attachments: Array< {
				id: number;
				title: string;
				url: string;
			} >;
			decision_reason: string;
			created_by_name: string;
			created_at: string;
			allowed_actions: Array< string >;
		};
	};
	'authors.create_author_profile': {
		method: 'POST';
		input: {
			display_name: string;
			slug?: string;
			job_title?: string;
			biography?: string;
			expertise?: string;
			photo_id?: number;
			links?: {
				website?: string;
				facebook?: string;
				x?: string;
				instagram?: string;
				linkedin?: string;
				youtube?: string;
				threads?: string;
				mastodon?: string;
				bluesky?: string;
				email?: string;
			};
			is_public?: boolean;
			user_id?: number;
		};
		output: {
			id: number;
			user_id: number;
			display_name: string;
			slug: string;
			job_title: string;
			biography: string;
			expertise: string;
			photo_id: number;
			photo_url: string;
			links: Record< string, string >;
			is_public: boolean;
			article_count: number;
			version: number;
		};
	};
	'authors.get_author_profile': {
		method: 'GET';
		input: {
			author_profile_id: number;
		};
		output: {
			id: number;
			user_id: number;
			display_name: string;
			slug: string;
			job_title: string;
			biography: string;
			expertise: string;
			photo_id: number;
			photo_url: string;
			links: Record< string, string >;
			is_public: boolean;
			article_count: number;
			version: number;
		};
	};
	'authors.list_author_profiles': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
				ids?: Array< number >;
				user_id?: number;
				is_public?: boolean;
			};
			sort?: 'name' | '-id';
			limit?: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				user_id: number;
				display_name: string;
				slug: string;
				job_title: string;
				biography: string;
				expertise: string;
				photo_id: number;
				photo_url: string;
				links: Record< string, string >;
				is_public: boolean;
				article_count: number;
				version: number;
			} >;
			next_cursor: string | null;
		};
	};
	'authors.merge_author_profiles': {
		method: 'POST';
		input: {
			author_profile_ids: Array< number >;
			replacement_id: number;
		};
		output: {
			id: number;
			user_id: number;
			display_name: string;
			slug: string;
			job_title: string;
			biography: string;
			expertise: string;
			photo_id: number;
			photo_url: string;
			links: Record< string, string >;
			is_public: boolean;
			article_count: number;
			version: number;
		};
	};
	'authors.update_author_profile': {
		method: 'POST';
		input: {
			author_profile_id: number;
			version: number;
			display_name?: string;
			slug?: string;
			job_title?: string;
			biography?: string;
			expertise?: string;
			photo_id?: number;
			links?: {
				website?: string;
				facebook?: string;
				x?: string;
				instagram?: string;
				linkedin?: string;
				youtube?: string;
				threads?: string;
				mastodon?: string;
				bluesky?: string;
				email?: string;
			};
			is_public?: boolean;
			user_id?: number;
		};
		output: {
			id: number;
			user_id: number;
			display_name: string;
			slug: string;
			job_title: string;
			biography: string;
			expertise: string;
			photo_id: number;
			photo_url: string;
			links: Record< string, string >;
			is_public: boolean;
			article_count: number;
			version: number;
		};
	};
	'coverage.archive_coverage_package': {
		method: 'POST';
		input: {
			coverage_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			slug: string;
			introduction: string;
			url: string;
			cover_id: number;
			cover_url: string;
			status: 'draft' | 'published' | 'archived';
			live_article_id: number;
			live_headline: string;
			article_count: number;
			published_at: string | null;
			articles: Array< {
				id: number;
				headline: string;
				status: string;
			} >;
		};
	};
	'coverage.create_coverage_package': {
		method: 'POST';
		input: {
			title: string;
			slug?: string;
			introduction?: string;
			cover_id?: number;
			live_article_id?: number;
			article_ids?: Array< number >;
		};
		output: {
			id: number;
			version: number;
			title: string;
			slug: string;
			introduction: string;
			url: string;
			cover_id: number;
			cover_url: string;
			status: 'draft' | 'published' | 'archived';
			live_article_id: number;
			live_headline: string;
			article_count: number;
			published_at: string | null;
			articles: Array< {
				id: number;
				headline: string;
				status: string;
			} >;
		};
	};
	'coverage.get_coverage_package': {
		method: 'GET';
		input: {
			coverage_id: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			slug: string;
			introduction: string;
			url: string;
			cover_id: number;
			cover_url: string;
			status: 'draft' | 'published' | 'archived';
			live_article_id: number;
			live_headline: string;
			article_count: number;
			published_at: string | null;
			articles: Array< {
				id: number;
				headline: string;
				status: string;
			} >;
		};
	};
	'coverage.list_coverage_packages': {
		method: 'GET';
		input: {
			filter?: {
				status?: 'draft' | 'published' | 'archived';
				search?: string;
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id: number;
				version: number;
				title: string;
				slug: string;
				introduction: string;
				url: string;
				cover_id: number;
				cover_url: string;
				status: 'draft' | 'published' | 'archived';
				live_article_id: number;
				live_headline: string;
				article_count: number;
				published_at: string | null;
			} >;
			next_cursor: string | null;
		};
	};
	'coverage.publish_coverage_package': {
		method: 'POST';
		input: {
			coverage_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			slug: string;
			introduction: string;
			url: string;
			cover_id: number;
			cover_url: string;
			status: 'draft' | 'published' | 'archived';
			live_article_id: number;
			live_headline: string;
			article_count: number;
			published_at: string | null;
			articles: Array< {
				id: number;
				headline: string;
				status: string;
			} >;
		};
	};
	'coverage.update_coverage_package': {
		method: 'POST';
		input: {
			coverage_id: number;
			version: number;
			title?: string;
			slug?: string;
			introduction?: string;
			cover_id?: number;
			live_article_id?: number;
			article_ids?: Array< number >;
		};
		output: {
			id: number;
			version: number;
			title: string;
			slug: string;
			introduction: string;
			url: string;
			cover_id: number;
			cover_url: string;
			status: 'draft' | 'published' | 'archived';
			live_article_id: number;
			live_headline: string;
			article_count: number;
			published_at: string | null;
			articles: Array< {
				id: number;
				headline: string;
				status: string;
			} >;
		};
	};
	'front_page.add_sample_newspaper': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			state: 'none' | 'adding' | 'ready' | 'removing';
			done: number;
			total: number;
			article_count: number;
		};
	};
	'front_page.create_page': {
		method: 'POST';
		input: {
			title?: string;
			slug?: string;
			content?: string;
			parent_id?: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			slug: string;
			status: string;
			parent_id: number;
			url: string;
			preview_url: string;
			updated_at: string;
			role: '' | 'front' | 'privacy' | 'posts';
			content: string;
		};
	};
	'front_page.discard_front_page_draft': {
		method: 'POST';
		input: {
			page_key?: string;
			version: number;
		};
		output: {
			page_key: string;
			label: string;
			url: string;
			preview_url: string;
			version: number;
			is_draft: boolean;
			goes_live_at: string | null;
			published_at: string | null;
			published_by: string;
			layout: string;
			layouts: Array< {
				key: string;
				label: string;
			} >;
			warnings: Array< string >;
			zones: Array< {
				key: string;
				label: string;
				name: string;
				is_hidden: boolean;
				is_movable: boolean;
				is_hideable: boolean;
				fill_mode: string;
				fill_modes: Array< string >;
				look: string;
				looks: Array< string >;
				count: number;
				min: number;
				max: number;
				takes_section: boolean;
				takes_articles: boolean;
				section_id: number;
				coverage_id: number;
				allows_repeats: boolean;
				shown_section: string;
				placed: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
					own_headline: string;
					pinned_until: string | null;
				} >;
				automatic: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
				} >;
			} >;
		};
	};
	'front_page.get_appearance': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			theme_name: string;
			is_supported: boolean;
			preview_url: string;
			fields: Array< {
				key: string;
				label: string;
				help: string;
				kind: 'choice' | 'color' | 'switch';
				choices: Array< {
					value: string;
					label: string;
					sets: Record< string, string | boolean >;
				} >;
			} >;
			values: Record< string, string | boolean >;
		};
	};
	'front_page.get_breaking_bar': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			version: number;
			adds_articles: boolean;
			items: Array< {
				text: string;
				url: string;
				article_id: number;
				headline: string;
				ends_at: string | null;
			} >;
		};
	};
	'front_page.get_front_page': {
		method: 'GET';
		input: {
			page_key?: string;
		};
		output: {
			page_key: string;
			label: string;
			url: string;
			preview_url: string;
			version: number;
			is_draft: boolean;
			goes_live_at: string | null;
			published_at: string | null;
			published_by: string;
			layout: string;
			layouts: Array< {
				key: string;
				label: string;
			} >;
			warnings: Array< string >;
			zones: Array< {
				key: string;
				label: string;
				name: string;
				is_hidden: boolean;
				is_movable: boolean;
				is_hideable: boolean;
				fill_mode: string;
				fill_modes: Array< string >;
				look: string;
				looks: Array< string >;
				count: number;
				min: number;
				max: number;
				takes_section: boolean;
				takes_articles: boolean;
				section_id: number;
				coverage_id: number;
				allows_repeats: boolean;
				shown_section: string;
				placed: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
					own_headline: string;
					pinned_until: string | null;
				} >;
				automatic: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
				} >;
			} >;
		};
	};
	'front_page.get_page': {
		method: 'GET';
		input: {
			page_id: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			slug: string;
			status: string;
			parent_id: number;
			url: string;
			preview_url: string;
			updated_at: string;
			role: '' | 'front' | 'privacy' | 'posts';
			content: string;
		};
	};
	'front_page.get_sample_newspaper': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			state: 'none' | 'adding' | 'ready' | 'removing';
			done: number;
			total: number;
			article_count: number;
		};
	};
	'front_page.list_front_page_versions': {
		method: 'GET';
		input: {
			page_key?: string;
		};
		output: {
			versions: Array< {
				id: number;
				is_live: boolean;
				published_at: string | null;
				published_by: string;
				lead_headline: string;
				article_count: number;
			} >;
		};
	};
	'front_page.list_menus': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			menus: Array< {
				place: string;
				label: string;
				name: string;
				version: number;
				items: Array< {
					id: number;
					title: string;
					kind:
						| 'section'
						| 'topic'
						| 'page'
						| 'article'
						| 'link'
						| 'other';
					object_id: number;
					url: string;
					level: number;
				} >;
			} >;
		};
	};
	'front_page.list_pages': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
				status?: 'publish' | 'draft' | 'private' | 'future' | 'pending';
			};
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				version: number;
				title: string;
				slug: string;
				status: string;
				parent_id: number;
				url: string;
				preview_url: string;
				updated_at: string;
				role: '' | 'front' | 'privacy' | 'posts';
			} >;
			next_cursor: string | null;
		};
	};
	'front_page.publish_front_page': {
		method: 'POST';
		input: {
			page_key?: string;
			version: number;
			goes_live_at?: string | null;
		};
		output: {
			page_key: string;
			label: string;
			url: string;
			preview_url: string;
			version: number;
			is_draft: boolean;
			goes_live_at: string | null;
			published_at: string | null;
			published_by: string;
			layout: string;
			layouts: Array< {
				key: string;
				label: string;
			} >;
			warnings: Array< string >;
			zones: Array< {
				key: string;
				label: string;
				name: string;
				is_hidden: boolean;
				is_movable: boolean;
				is_hideable: boolean;
				fill_mode: string;
				fill_modes: Array< string >;
				look: string;
				looks: Array< string >;
				count: number;
				min: number;
				max: number;
				takes_section: boolean;
				takes_articles: boolean;
				section_id: number;
				coverage_id: number;
				allows_repeats: boolean;
				shown_section: string;
				placed: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
					own_headline: string;
					pinned_until: string | null;
				} >;
				automatic: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
				} >;
			} >;
		};
	};
	'front_page.publish_page': {
		method: 'POST';
		input: {
			page_id: number;
			version?: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			slug: string;
			status: string;
			parent_id: number;
			url: string;
			preview_url: string;
			updated_at: string;
			role: '' | 'front' | 'privacy' | 'posts';
			content: string;
		};
	};
	'front_page.remove_sample_newspaper': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			state: 'none' | 'adding' | 'ready' | 'removing';
			done: number;
			total: number;
			article_count: number;
		};
	};
	'front_page.restore_front_page_version': {
		method: 'POST';
		input: {
			version_id: number;
		};
		output: {
			page_key: string;
			label: string;
			url: string;
			preview_url: string;
			version: number;
			is_draft: boolean;
			goes_live_at: string | null;
			published_at: string | null;
			published_by: string;
			layout: string;
			layouts: Array< {
				key: string;
				label: string;
			} >;
			warnings: Array< string >;
			zones: Array< {
				key: string;
				label: string;
				name: string;
				is_hidden: boolean;
				is_movable: boolean;
				is_hideable: boolean;
				fill_mode: string;
				fill_modes: Array< string >;
				look: string;
				looks: Array< string >;
				count: number;
				min: number;
				max: number;
				takes_section: boolean;
				takes_articles: boolean;
				section_id: number;
				coverage_id: number;
				allows_repeats: boolean;
				shown_section: string;
				placed: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
					own_headline: string;
					pinned_until: string | null;
				} >;
				automatic: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
				} >;
			} >;
		};
	};
	'front_page.save_front_page_draft': {
		method: 'POST';
		input: {
			page_key?: string;
			version?: number;
			layout?: string;
			zones: Array< {
				key: string;
				name?: string;
				is_hidden?: boolean;
				fill_mode?:
					| 'manual'
					| 'newest'
					| 'mixed'
					| 'most_read'
					| 'coverage'
					| 'live'
					| 'by_itself';
				look?: string;
				count?: number;
				section_id?: number;
				coverage_id?: number;
				allows_repeats?: boolean;
				placed?: Array< {
					article_id: number;
					headline?: string;
					pinned_until?: string | null;
				} >;
			} >;
		};
		output: {
			page_key: string;
			label: string;
			url: string;
			preview_url: string;
			version: number;
			is_draft: boolean;
			goes_live_at: string | null;
			published_at: string | null;
			published_by: string;
			layout: string;
			layouts: Array< {
				key: string;
				label: string;
			} >;
			warnings: Array< string >;
			zones: Array< {
				key: string;
				label: string;
				name: string;
				is_hidden: boolean;
				is_movable: boolean;
				is_hideable: boolean;
				fill_mode: string;
				fill_modes: Array< string >;
				look: string;
				looks: Array< string >;
				count: number;
				min: number;
				max: number;
				takes_section: boolean;
				takes_articles: boolean;
				section_id: number;
				coverage_id: number;
				allows_repeats: boolean;
				shown_section: string;
				placed: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
					own_headline: string;
					pinned_until: string | null;
				} >;
				automatic: Array< {
					id: number;
					headline: string;
					section_name: string;
					image_url: string;
					published_at: string | null;
					is_visible: boolean;
				} >;
			} >;
		};
	};
	'front_page.trash_page': {
		method: 'POST';
		input: {
			page_id: number;
			version?: number;
		};
		output: {
			page_id: number;
		};
	};
	'front_page.update_appearance': {
		method: 'POST';
		input: {
			values: Record< string, string | boolean >;
		};
		output: {
			theme_name: string;
			is_supported: boolean;
			preview_url: string;
			fields: Array< {
				key: string;
				label: string;
				help: string;
				kind: 'choice' | 'color' | 'switch';
				choices: Array< {
					value: string;
					label: string;
					sets: Record< string, string | boolean >;
				} >;
			} >;
			values: Record< string, string | boolean >;
		};
	};
	'front_page.update_breaking_bar': {
		method: 'POST';
		input: {
			version?: number;
			adds_articles?: boolean;
			items: Array< {
				text?: string;
				url?: string;
				article_id?: number;
				ends_at?: string | null;
			} >;
		};
		output: {
			version: number;
			adds_articles: boolean;
			items: Array< {
				text: string;
				url: string;
				article_id: number;
				headline: string;
				ends_at: string | null;
			} >;
		};
	};
	'front_page.update_menu': {
		method: 'POST';
		input: {
			place: string;
			version?: number;
			name?: string;
			items: Array< {
				id?: number;
				title?: string;
				kind:
					'section' | 'topic' | 'page' | 'article' | 'link' | 'other';
				object_id?: number;
				url?: string;
				level?: number;
			} >;
		};
		output: {
			place: string;
			label: string;
			name: string;
			version: number;
			items: Array< {
				id: number;
				title: string;
				kind:
					'section' | 'topic' | 'page' | 'article' | 'link' | 'other';
				object_id: number;
				url: string;
				level: number;
			} >;
		};
	};
	'front_page.update_page': {
		method: 'POST';
		input: {
			page_id: number;
			version?: number;
			title?: string;
			slug?: string;
			content?: string;
			parent_id?: number;
		};
		output: {
			id: number;
			version: number;
			title: string;
			slug: string;
			status: string;
			parent_id: number;
			url: string;
			preview_url: string;
			updated_at: string;
			role: '' | 'front' | 'privacy' | 'posts';
			content: string;
		};
	};
	'live_blogs.end_live_blog': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			article_id: number;
			status: string;
		};
	};
	'live_blogs.list_live_updates': {
		method: 'GET';
		input: {
			article_id: number;
			offset?: number;
		};
		output: {
			article_id: number;
			headline: string;
			url: string;
			is_public: boolean;
			status: 'upcoming' | 'live' | 'ended';
			started_at: string | null;
			ended_at: string | null;
			count: number;
			updates: Array< {
				id: number;
				version: number;
				article_id: number;
				headline: string;
				body: string;
				image_id: number;
				image_url: string;
				author_name: string;
				is_key_moment: boolean;
				is_pinned: boolean;
				published_at: string;
				updated_at: string;
			} >;
		};
	};
	'live_blogs.pin_live_update': {
		method: 'POST';
		input: {
			live_update_id: number;
			version: number;
			is_pinned: boolean;
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			headline: string;
			body: string;
			image_id: number;
			image_url: string;
			author_name: string;
			is_key_moment: boolean;
			is_pinned: boolean;
			published_at: string;
			updated_at: string;
		};
	};
	'live_blogs.publish_live_update': {
		method: 'POST';
		input: {
			article_id: number;
			headline?: string;
			body?: string;
			image_id?: number;
			is_key_moment?: boolean;
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			headline: string;
			body: string;
			image_id: number;
			image_url: string;
			author_name: string;
			is_key_moment: boolean;
			is_pinned: boolean;
			published_at: string;
			updated_at: string;
		};
	};
	'live_blogs.remove_live_update': {
		method: 'POST';
		input: {
			live_update_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			headline: string;
			body: string;
			image_id: number;
			image_url: string;
			author_name: string;
			is_key_moment: boolean;
			is_pinned: boolean;
			published_at: string;
			updated_at: string;
		};
	};
	'live_blogs.start_live_blog': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			article_id: number;
			status: string;
		};
	};
	'live_blogs.update_live_update': {
		method: 'POST';
		input: {
			live_update_id: number;
			version: number;
			headline?: string;
			body?: string;
			image_id?: number;
			is_key_moment?: boolean;
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			headline: string;
			body: string;
			image_id: number;
			image_url: string;
			author_name: string;
			is_key_moment: boolean;
			is_pinned: boolean;
			published_at: string;
			updated_at: string;
		};
	};
	'media_library.crop_media': {
		method: 'POST';
		input: {
			attachment_id: number;
			x: number;
			y: number;
			width: number;
			height: number;
		};
		output: {
			id: number;
			media_type: string;
			mime_type: string;
			file_name: string;
			byte_size: number;
			width: number;
			height: number;
			url: string;
			preview_url: string;
			title: string;
			alt_text: string;
			caption: string;
			credit: string;
			source_name: string;
			licence: string;
			licence_ends_on: string | null;
			focal_x: number;
			focal_y: number;
			collections: Array< {
				id: number;
				name: string;
			} >;
			uploaded_by: number;
			uploaded_by_name: string;
			uploaded_at: string;
		};
	};
	'media_library.delete_media': {
		method: 'POST';
		input: {
			attachment_ids: Array< number >;
		};
		output: {
			deleted_count: number;
		};
	};
	'media_library.get_media_uses': {
		method: 'GET';
		input: {
			attachment_id: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				title: string;
				status: string;
			} >;
			next_cursor: string | null;
		};
	};
	'media_library.list_media': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
				media_type?: 'image' | 'video' | 'audio' | 'document';
				uploaded_by?: number;
				licence?:
					| ''
					| 'own'
					| 'agency'
					| 'permission'
					| 'press_photo'
					| 'creative_commons'
					| 'public_domain';
				collection_id?: number;
				has_credit?: boolean;
			};
			sort?: '-uploaded' | 'uploaded';
			limit?: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				media_type: string;
				mime_type: string;
				file_name: string;
				byte_size: number;
				width: number;
				height: number;
				url: string;
				preview_url: string;
				title: string;
				alt_text: string;
				caption: string;
				credit: string;
				source_name: string;
				licence: string;
				licence_ends_on: string | null;
				focal_x: number;
				focal_y: number;
				collections: Array< {
					id: number;
					name: string;
				} >;
				uploaded_by: number;
				uploaded_by_name: string;
				uploaded_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'media_library.list_media_collections': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			items: Array< {
				id: number;
				name: string;
				file_count: number;
			} >;
		};
	};
	'media_library.replace_media': {
		method: 'POST';
		input: {
			attachment_id: number;
			replacement_id: number;
		};
		output: {
			id: number;
			media_type: string;
			mime_type: string;
			file_name: string;
			byte_size: number;
			width: number;
			height: number;
			url: string;
			preview_url: string;
			title: string;
			alt_text: string;
			caption: string;
			credit: string;
			source_name: string;
			licence: string;
			licence_ends_on: string | null;
			focal_x: number;
			focal_y: number;
			collections: Array< {
				id: number;
				name: string;
			} >;
			uploaded_by: number;
			uploaded_by_name: string;
			uploaded_at: string;
		};
	};
	'media_library.update_media': {
		method: 'POST';
		input: {
			attachment_ids: Array< number >;
			title?: string;
			alt_text?: string;
			caption?: string;
			credit?: string;
			source_name?: string;
			licence?:
				| ''
				| 'own'
				| 'agency'
				| 'permission'
				| 'press_photo'
				| 'creative_commons'
				| 'public_domain';
			licence_ends_on?: string | null;
			focal_x?: number;
			focal_y?: number;
			collections?: Array< string >;
		};
		output: {
			items: Array< {
				id: number;
				media_type: string;
				mime_type: string;
				file_name: string;
				byte_size: number;
				width: number;
				height: number;
				url: string;
				preview_url: string;
				title: string;
				alt_text: string;
				caption: string;
				credit: string;
				source_name: string;
				licence: string;
				licence_ends_on: string | null;
				focal_x: number;
				focal_y: number;
				collections: Array< {
					id: number;
					name: string;
				} >;
				uploaded_by: number;
				uploaded_by_name: string;
				uploaded_at: string;
			} >;
		};
	};
	'platform.add_staff_device': {
		method: 'POST';
		input: {
			endpoint: string;
			key: string;
			secret: string;
		};
		output: {
			is_on: boolean;
		};
	};
	'platform.check_email_domain': {
		method: 'GET';
		input: {
			dkim_selector?: string;
		};
		output: {
			domain: string;
			results: Array< {
				check: string;
				state: string;
				text: string;
			} >;
		};
	};
	'platform.clear_site_cache': {
		method: 'POST';
		input: {
			url?: string;
		};
		output: {
			plugins: Array< {
				key: string;
				label: string;
				problem: string;
			} >;
			networks: Array< {
				key: string;
				label: string;
			} >;
			cloudflare: {
				domain: string;
				key_end: string;
				has_rules: boolean;
			} | null;
			is_behind_cloudflare: boolean;
			is_litespeed_server: boolean;
			rules: Array< {
				description: string;
				expression: string;
			} >;
			problems: Array< string >;
			cleared: Array< {
				cleared_at: string;
				page_count: number;
				address: string;
				is_all: boolean;
				network: '' | 'waiting' | 'done' | 'failed';
			} >;
		};
	};
	'platform.confirm_site_address': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			status: string;
		};
	};
	'platform.connect_cdn': {
		method: 'POST';
		input: {
			api_token?: string;
		};
		output: {
			plugins: Array< {
				key: string;
				label: string;
				problem: string;
			} >;
			networks: Array< {
				key: string;
				label: string;
			} >;
			cloudflare: {
				domain: string;
				key_end: string;
				has_rules: boolean;
			} | null;
			is_behind_cloudflare: boolean;
			is_litespeed_server: boolean;
			rules: Array< {
				description: string;
				expression: string;
			} >;
			problems: Array< string >;
			cleared: Array< {
				cleared_at: string;
				page_count: number;
				address: string;
				is_all: boolean;
				network: '' | 'waiting' | 'done' | 'failed';
			} >;
		};
	};
	'platform.delete_saved_view': {
		method: 'POST';
		input: {
			id: number;
		};
		output: {
			id: number;
		};
	};
	'platform.disconnect_cdn': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			plugins: Array< {
				key: string;
				label: string;
				problem: string;
			} >;
			networks: Array< {
				key: string;
				label: string;
			} >;
			cloudflare: {
				domain: string;
				key_end: string;
				has_rules: boolean;
			} | null;
			is_behind_cloudflare: boolean;
			is_litespeed_server: boolean;
			rules: Array< {
				description: string;
				expression: string;
			} >;
			problems: Array< string >;
			cleared: Array< {
				cleared_at: string;
				page_count: number;
				address: string;
				is_all: boolean;
				network: '' | 'waiting' | 'done' | 'failed';
			} >;
		};
	};
	'platform.get_brand': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			name: string;
			tagline: string;
			pictures: {
				logo: {
					id: number;
					url: string;
				};
				logo_dark: {
					id: number;
					url: string;
				};
				mark: {
					id: number;
					url: string;
				};
				site_icon: {
					id: number;
					url: string;
				};
				site_icon_dark: {
					id: number;
					url: string;
				};
				share_image: {
					id: number;
					url: string;
				};
			};
			accent_color: string;
			accent_color_dark: string;
			watermark: {
				kind: 'off' | 'logo' | 'text';
				corner:
					'top_left' | 'top_right' | 'bottom_left' | 'bottom_right';
				size: 'small' | 'medium' | 'large';
				strength: number;
				is_on_own_photos: boolean;
			};
			palette: {
				light: {
					accent: string;
					'accent-hover': string;
					'accent-text': string;
					'accent-subtle': string;
				};
				dark: {
					accent: string;
					'accent-hover': string;
					'accent-text': string;
					'accent-subtle': string;
				};
			};
		};
	};
	'platform.get_cache_status': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			plugins: Array< {
				key: string;
				label: string;
				problem: string;
			} >;
			networks: Array< {
				key: string;
				label: string;
			} >;
			cloudflare: {
				domain: string;
				key_end: string;
				has_rules: boolean;
			} | null;
			is_behind_cloudflare: boolean;
			is_litespeed_server: boolean;
			rules: Array< {
				description: string;
				expression: string;
			} >;
			problems: Array< string >;
			cleared: Array< {
				cleared_at: string;
				page_count: number;
				address: string;
				is_all: boolean;
				network: '' | 'waiting' | 'done' | 'failed';
			} >;
		};
	};
	'platform.get_data_retention': {
		method: 'GET';
		input: {
			preview?: {
				key: string;
				days: number;
			};
		};
		output: {
			rules: Array< {
				key: string;
				label: string;
				fewest_days: number;
				days: number;
				next_days: number | null;
				starts_at: string | null;
			} >;
			due_count: number | null;
		};
	};
	'platform.get_health': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			checks: Array< {
				key: string;
				label: string;
				is_advice: boolean;
				problems: Array< string >;
			} >;
			errors: Array< {
				reference: string;
				happened_at: string;
				place: string;
				error: string;
				file: string;
			} >;
		};
	};
	'platform.get_notification_preferences': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			types: Array< {
				type: string;
				label: string;
				is_required: boolean;
				push: boolean;
				email: boolean;
			} >;
			schedule: {
				quiet_from: number;
				quiet_to: number;
				days_off: Array< number >;
				has_summary: boolean;
				summary_hour: number;
			};
			push_key: string;
		};
	};
	'platform.get_settings': {
		method: 'GET';
		input: {
			section: string;
		};
		output: {
			values: Record< string, unknown >;
			set_secrets: Array< string >;
		};
	};
	'platform.get_updates': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			version: string;
			counters: Record< string, number >;
		};
	};
	'platform.list_audit_log_entries': {
		method: 'GET';
		input: {
			filter?: {
				entry_group?:
					'editorial' | 'administration' | 'money' | 'security';
				actor_id?: number;
				action?: string;
				record_type?: string;
				record_id?: number;
				surface?:
					| 'newsroom'
					| 'wp_admin'
					| 'api'
					| 'mcp'
					| 'ai'
					| 'automation'
					| 'import'
					| 'system';
				request_id?: string;
				from?: string;
				to?: string;
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id?: number;
				actor_id?: number;
				surface_id?: number;
				record_id?: number;
				revision_id?: number;
				entry_group?: string;
				actor_name?: string;
				surface?: string;
				address?: string;
				action?: string;
				action_label?: string;
				record_type?: string;
				record_label?: string;
				reason?: string;
				request_id?: string;
				created_at?: string;
				changes?: Record< string, Array< unknown > >;
			} >;
			next_cursor: string | null;
		};
	};
	'platform.list_email_log_entries': {
		method: 'GET';
		input: {
			filter?: {
				status?:
					| 'queued'
					| 'sending'
					| 'sent'
					| 'failed'
					| 'held'
					| 'suppressed'
					| 'bounced';
				recipient?: string;
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id?: number;
				recipient?: string;
				type?: string;
				subject?: string;
				status?: string;
				error?: string;
				created_at?: string;
				sent_at?: string | null;
				can_be_resent?: boolean;
			} >;
			next_cursor: string | null;
		};
	};
	'platform.list_message_templates': {
		method: 'GET';
		input: {
			language: string;
		};
		output: {
			items: Array< {
				type: string;
				label: string;
				channel: string;
				is_changed: boolean;
				subject: string;
				body: string;
				placeholders: Array< {
					name: string;
					label: string;
				} >;
			} >;
		};
	};
	'platform.list_notifications': {
		method: 'GET';
		input: {
			is_unread_only?: boolean;
			cursor?: string;
		};
		output: {
			items: Array< {
				ids: Array< number >;
				type: string;
				title: string;
				text: string;
				path: string;
				is_read: boolean;
				created_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'platform.list_record_history': {
		method: 'GET';
		input: {
			record_type: string;
			record_id: number;
			filter?: Record< string, never >;
			sort?: '-id';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id?: number;
				actor_id?: number;
				surface_id?: number;
				record_id?: number;
				revision_id?: number;
				entry_group?: string;
				actor_name?: string;
				surface?: string;
				address?: string;
				action?: string;
				action_label?: string;
				record_type?: string;
				record_label?: string;
				reason?: string;
				request_id?: string;
				created_at?: string;
				changes?: Record< string, Array< unknown > >;
			} >;
			next_cursor: string | null;
		};
	};
	'platform.list_saved_views': {
		method: 'GET';
		input: {
			screen: string;
		};
		output: {
			items: Array< {
				id: number;
				name: string;
				filters: Record< string, string >;
				is_shared: boolean;
				is_own: boolean;
			} >;
		};
	};
	'platform.list_website_pages': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			pages: Array< {
				id: number;
				title: string;
			} >;
		};
	};
	'platform.mark_notifications_read': {
		method: 'POST';
		input: {
			ids?: Array< number >;
		};
		output: {
			unread_count: number;
		};
	};
	'platform.preview_message_template': {
		method: 'GET';
		input: {
			type: string;
			channel: 'app' | 'email';
			language: string;
			subject: string;
			body?: string;
		};
		output: {
			title: string;
			text: string;
			page: string;
		};
	};
	'platform.remove_staff_device': {
		method: 'POST';
		input: {
			endpoint: string;
		};
		output: {
			is_on: boolean;
		};
	};
	'platform.resend_email': {
		method: 'POST';
		input: {
			id: number;
		};
		output: {
			status: string;
		};
	};
	'platform.save_view': {
		method: 'POST';
		input: {
			screen: string;
			name: string;
			filters: Record< string, string >;
			is_shared?: boolean;
		};
		output: {
			id: number;
		};
	};
	'platform.search_records': {
		method: 'GET';
		input: {
			text: string;
		};
		output: {
			items: Array< {
				kind: string;
				group: string;
				record_id: number;
				title: string;
				subtitle: string;
				route: string;
			} >;
		};
	};
	'platform.send_test_email': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			recipient: string;
		};
	};
	'platform.set_module_state': {
		method: 'POST';
		input: {
			module: string;
			is_enabled: boolean;
		};
		output: {
			module: string;
			is_enabled: boolean;
		};
	};
	'platform.test_site_cache': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			network: 'kept' | 'not_kept' | 'none';
			server: 'kept' | 'not_kept';
			is_newsroom_private: boolean;
			milliseconds: number;
		};
	};
	'platform.update_brand': {
		method: 'POST';
		input: {
			name?: string;
			tagline?: string;
			logo_id?: number;
			logo_dark_id?: number;
			mark_id?: number;
			site_icon_id?: number;
			site_icon_dark_id?: number;
			share_image_id?: number;
			accent_color?: string;
			accent_color_dark?: string;
			watermark?: {
				kind: 'off' | 'logo' | 'text';
				corner:
					'top_left' | 'top_right' | 'bottom_left' | 'bottom_right';
				size: 'small' | 'medium' | 'large';
				strength: number;
				is_on_own_photos: boolean;
			};
		};
		output: {
			name: string;
			tagline: string;
			pictures: {
				logo: {
					id: number;
					url: string;
				};
				logo_dark: {
					id: number;
					url: string;
				};
				mark: {
					id: number;
					url: string;
				};
				site_icon: {
					id: number;
					url: string;
				};
				site_icon_dark: {
					id: number;
					url: string;
				};
				share_image: {
					id: number;
					url: string;
				};
			};
			accent_color: string;
			accent_color_dark: string;
			watermark: {
				kind: 'off' | 'logo' | 'text';
				corner:
					'top_left' | 'top_right' | 'bottom_left' | 'bottom_right';
				size: 'small' | 'medium' | 'large';
				strength: number;
				is_on_own_photos: boolean;
			};
			palette: {
				light: {
					accent: string;
					'accent-hover': string;
					'accent-text': string;
					'accent-subtle': string;
				};
				dark: {
					accent: string;
					'accent-hover': string;
					'accent-text': string;
					'accent-subtle': string;
				};
			};
		};
	};
	'platform.update_data_retention': {
		method: 'POST';
		input: {
			key: string;
			days: number;
		};
		output: {
			rules: Array< {
				key: string;
				label: string;
				fewest_days: number;
				days: number;
				next_days: number | null;
				starts_at: string | null;
			} >;
			due_count: number | null;
		};
	};
	'platform.update_message_template': {
		method: 'POST';
		input: {
			type: string;
			channel: 'app' | 'email';
			language: string;
			subject?: string;
			body?: string;
		};
		output: {
			type: string;
			label: string;
			channel: string;
			is_changed: boolean;
			subject: string;
			body: string;
			placeholders: Array< {
				name: string;
				label: string;
			} >;
		};
	};
	'platform.update_notification_preferences': {
		method: 'POST';
		input: {
			choices?: Array< {
				type: string;
				channel: 'push' | 'email';
				is_on: boolean;
			} >;
			schedule?: {
				quiet_from: number;
				quiet_to: number;
				days_off: Array< number >;
				has_summary: boolean;
				summary_hour: number;
			};
		};
		output: {
			types: Array< {
				type: string;
				label: string;
				is_required: boolean;
				push: boolean;
				email: boolean;
			} >;
			schedule: {
				quiet_from: number;
				quiet_to: number;
				days_off: Array< number >;
				has_summary: boolean;
				summary_hour: number;
			};
			push_key: string;
		};
	};
	'platform.update_own_preferences': {
		method: 'POST';
		input: {
			color_mode?: 'system' | 'light' | 'dark';
			is_sidebar_small?: boolean;
			hidden_items?: Array< string >;
			item_order?: Array< string >;
			pinned_items?: Array< string >;
			open_groups?: Array< string >;
			hidden_columns?: Array< string >;
			seen_tours?: Array< string >;
			seen_version?: string;
		};
		output: {
			color_mode: 'system' | 'light' | 'dark';
			is_sidebar_small: boolean;
			hidden_items: Array< string >;
			item_order: Array< string >;
			pinned_items: Array< string >;
			open_groups: Array< string >;
			hidden_columns: Array< string >;
			seen_tours: Array< string >;
			seen_version: string;
		};
	};
	'platform.update_settings': {
		method: 'POST';
		input: {
			section: string;
			values: Record< string, unknown >;
		};
		output: {
			values: Record< string, unknown >;
			set_secrets: Array< string >;
		};
	};
	'taxonomy.create_desk': {
		method: 'POST';
		input: {
			name: string;
			lead_user_id?: number;
			section_ids?: Array< number >;
			member_ids?: Array< number >;
		};
		output: {
			id: number;
			name: string;
			lead_user_id: number;
			section_ids: Array< number >;
			members: Array< {
				id: number;
				name: string;
			} >;
			version: number;
		};
	};
	'taxonomy.create_section': {
		method: 'POST';
		input: {
			name: string;
			slug?: string;
			description?: string;
			parent_id?: number;
		};
		output: {
			id: number;
			name: string;
			slug: string;
			description: string;
			parent_id: number;
			article_count: number;
			url: string;
			is_default: boolean;
			is_being_removed: boolean;
		};
	};
	'taxonomy.create_topic': {
		method: 'POST';
		input: {
			name: string;
			slug?: string;
			description?: string;
		};
		output: {
			id: number;
			name: string;
			slug: string;
			description: string;
			parent_id: number;
			article_count: number;
			url: string;
			is_default: boolean;
			is_being_removed: boolean;
		};
	};
	'taxonomy.delete_desk': {
		method: 'POST';
		input: {
			desk_id: number;
		};
		output: {
			is_deleted: boolean;
		};
	};
	'taxonomy.delete_section': {
		method: 'POST';
		input: {
			section_id: number;
			replacement_id: number;
		};
		output: {
			is_started: boolean;
		};
	};
	'taxonomy.delete_topic': {
		method: 'POST';
		input: {
			topic_id: number;
		};
		output: {
			is_started: boolean;
		};
	};
	'taxonomy.list_desks': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			items: Array< {
				id: number;
				name: string;
				lead_user_id: number;
				section_ids: Array< number >;
				members: Array< {
					id: number;
					name: string;
				} >;
				version: number;
			} >;
		};
	};
	'taxonomy.list_sections': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			items: Array< {
				id: number;
				name: string;
				slug: string;
				description: string;
				parent_id: number;
				article_count: number;
				url: string;
				is_default: boolean;
				is_being_removed: boolean;
			} >;
		};
	};
	'taxonomy.list_topics': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
				ids?: Array< number >;
			};
			sort?: 'name' | '-article_count';
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				name: string;
				slug: string;
				description: string;
				parent_id: number;
				article_count: number;
				url: string;
				is_default: boolean;
				is_being_removed: boolean;
			} >;
			next_cursor: string | null;
		};
	};
	'taxonomy.merge_topics': {
		method: 'POST';
		input: {
			topic_ids: Array< number >;
			replacement_id: number;
		};
		output: {
			is_started: boolean;
		};
	};
	'taxonomy.update_desk': {
		method: 'POST';
		input: {
			desk_id: number;
			version: number;
			name: string;
			lead_user_id?: number;
			section_ids?: Array< number >;
			member_ids?: Array< number >;
		};
		output: {
			id: number;
			name: string;
			lead_user_id: number;
			section_ids: Array< number >;
			members: Array< {
				id: number;
				name: string;
			} >;
			version: number;
		};
	};
	'taxonomy.update_section': {
		method: 'POST';
		input: {
			section_id: number;
			name?: string;
			slug?: string;
			description?: string;
			parent_id?: number;
		};
		output: {
			id: number;
			name: string;
			slug: string;
			description: string;
			parent_id: number;
			article_count: number;
			url: string;
			is_default: boolean;
			is_being_removed: boolean;
		};
	};
	'taxonomy.update_topic': {
		method: 'POST';
		input: {
			topic_id: number;
			name?: string;
			slug?: string;
			description?: string;
		};
		output: {
			id: number;
			name: string;
			slug: string;
			description: string;
			parent_id: number;
			article_count: number;
			url: string;
			is_default: boolean;
			is_being_removed: boolean;
		};
	};
	'workflow.approve_pending_edit': {
		method: 'POST';
		input: {
			pending_edit_id: number;
			version: number;
			article_version: number;
			is_public_update?: boolean;
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			article_version: number;
			status: string;
			note: string;
			submitted_by_name: string;
			created_at: string;
			current: {
				headline: string;
				standfirst: string;
				content: string;
			};
			suggested: {
				headline: string;
				standfirst: string;
				content: string;
			};
			is_outdated: boolean;
			may_decide: boolean;
			may_withdraw: boolean;
		};
	};
	'workflow.check_checklist_item': {
		method: 'POST';
		input: {
			article_id: number;
			item_key: string;
			is_checked: boolean;
		};
		output: {
			article_id: number;
			version: number;
			stage: string;
			stages: Array< string >;
			next_stage: string;
			may_send: boolean;
			send_problems: Array< string >;
			publish_problems: Array< string >;
			return_stages: Array< string >;
			may_spike: boolean;
			checklist: Array< {
				key: string;
				label: string;
				stage: string;
				is_required: boolean;
				is_automatic: boolean;
				is_done: boolean;
				checked_by_name: string;
			} >;
			changes: Array< {
				id: number;
				from_stage: string;
				to_stage: string;
				user_name: string;
				reason: string;
				created_at: string;
			} >;
			pending_edits: Array< {
				id: number;
				submitted_by_name: string;
				note: string;
				created_at: string;
				is_own: boolean;
			} >;
			open_comment_count: number;
		};
	};
	'workflow.create_editorial_comment': {
		method: 'POST';
		input: {
			article_id: number;
			body: string;
			quote?: string;
			parent_id?: number;
			mentioned_user_ids?: Array< number >;
		};
		output: {
			items: Array< {
				id: number;
				parent_id: number;
				user_id: number;
				user_name: string;
				quote: string;
				body: string;
				mentioned_names: Array< string >;
				created_at: string;
				is_resolved: boolean;
				resolved_by_name: string;
				version: number;
			} >;
		};
	};
	'workflow.get_article_progress': {
		method: 'GET';
		input: {
			article_id: number;
		};
		output: {
			article_id: number;
			version: number;
			stage: string;
			stages: Array< string >;
			next_stage: string;
			may_send: boolean;
			send_problems: Array< string >;
			publish_problems: Array< string >;
			return_stages: Array< string >;
			may_spike: boolean;
			checklist: Array< {
				key: string;
				label: string;
				stage: string;
				is_required: boolean;
				is_automatic: boolean;
				is_done: boolean;
				checked_by_name: string;
			} >;
			changes: Array< {
				id: number;
				from_stage: string;
				to_stage: string;
				user_name: string;
				reason: string;
				created_at: string;
			} >;
			pending_edits: Array< {
				id: number;
				submitted_by_name: string;
				note: string;
				created_at: string;
				is_own: boolean;
			} >;
			open_comment_count: number;
		};
	};
	'workflow.get_pending_edit': {
		method: 'GET';
		input: {
			pending_edit_id: number;
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			article_version: number;
			status: string;
			note: string;
			submitted_by_name: string;
			created_at: string;
			current: {
				headline: string;
				standfirst: string;
				content: string;
			};
			suggested: {
				headline: string;
				standfirst: string;
				content: string;
			};
			is_outdated: boolean;
			may_decide: boolean;
			may_withdraw: boolean;
		};
	};
	'workflow.get_workflow_board': {
		method: 'GET';
		input: {
			section_id?: number;
			desk_id?: number;
			author_id?: number;
		};
		output: {
			columns: Array< {
				stage: string;
				has_more: boolean;
				items: Array< {
					id: number;
					version: number;
					headline: string;
					status: string;
					stage: string;
					story_format: string;
					main_section_id: number;
					section_name: string;
					desk_id: number;
					author_id: number;
					author_names: Array< string >;
					image_url: string;
					url: string;
					priority: number;
					word_count: number;
					is_breaking: boolean;
					needs_review: boolean;
					due_at: string | null;
					published_at: string | null;
					retracted_at: string | null;
					updated_at: string;
					waits_since: string;
					next_stage: string;
					may_send: boolean;
					return_stages: Array< string >;
					may_spike: boolean;
				} >;
			} >;
		};
	};
	'workflow.list_editorial_comments': {
		method: 'GET';
		input: {
			article_id: number;
		};
		output: {
			items: Array< {
				id: number;
				parent_id: number;
				user_id: number;
				user_name: string;
				quote: string;
				body: string;
				mentioned_names: Array< string >;
				created_at: string;
				is_resolved: boolean;
				resolved_by_name: string;
				version: number;
			} >;
		};
	};
	'workflow.list_inbox_items': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			groups: Array< {
				key: string;
				label: string;
				count: number;
				items: Array< {
					record_id: number;
					title: string;
					path: string;
					waits_since: string;
					version: number;
					note: string;
					person_name: string;
					due_at: string;
					stage: string;
				} >;
			} >;
		};
	};
	'workflow.list_workflows': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			workflows: Array< {
				key: string;
				label: string;
				is_start: boolean;
				section_ids: Array< number >;
				stages: Array< {
					key:
						| 'section_edit'
						| 'copy_edit'
						| 'fact_check'
						| 'legal_review'
						| 'ready';
					checklist: Array< {
						key: string;
						label: string;
						is_required: boolean;
					} >;
					time_limit_hours: number;
					needs_other_person: boolean;
				} >;
			} >;
			rules: Array< {
				key: string;
				label: string;
				is_automatic: boolean;
			} >;
		};
	};
	'workflow.reject_pending_edit': {
		method: 'POST';
		input: {
			pending_edit_id: number;
			version: number;
			reason?: string;
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			article_version: number;
			status: string;
			note: string;
			submitted_by_name: string;
			created_at: string;
			current: {
				headline: string;
				standfirst: string;
				content: string;
			};
			suggested: {
				headline: string;
				standfirst: string;
				content: string;
			};
			is_outdated: boolean;
			may_decide: boolean;
			may_withdraw: boolean;
		};
	};
	'workflow.resolve_editorial_comment': {
		method: 'POST';
		input: {
			comment_id: number;
			version: number;
			is_resolved: boolean;
		};
		output: {
			items: Array< {
				id: number;
				parent_id: number;
				user_id: number;
				user_name: string;
				quote: string;
				body: string;
				mentioned_names: Array< string >;
				created_at: string;
				is_resolved: boolean;
				resolved_by_name: string;
				version: number;
			} >;
		};
	};
	'workflow.return_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			reason?: string;
			to_stage?:
				| ''
				| 'writing'
				| 'returned'
				| 'section_edit'
				| 'copy_edit'
				| 'fact_check'
				| 'legal_review'
				| 'ready'
				| 'scheduled'
				| 'published'
				| 'spiked';
		};
		output: {
			article_id: number;
			version: number;
			stage: string;
			stages: Array< string >;
			next_stage: string;
			may_send: boolean;
			send_problems: Array< string >;
			publish_problems: Array< string >;
			return_stages: Array< string >;
			may_spike: boolean;
			checklist: Array< {
				key: string;
				label: string;
				stage: string;
				is_required: boolean;
				is_automatic: boolean;
				is_done: boolean;
				checked_by_name: string;
			} >;
			changes: Array< {
				id: number;
				from_stage: string;
				to_stage: string;
				user_name: string;
				reason: string;
				created_at: string;
			} >;
			pending_edits: Array< {
				id: number;
				submitted_by_name: string;
				note: string;
				created_at: string;
				is_own: boolean;
			} >;
			open_comment_count: number;
		};
	};
	'workflow.send_to_stage': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			to_stage?:
				| ''
				| 'writing'
				| 'returned'
				| 'section_edit'
				| 'copy_edit'
				| 'fact_check'
				| 'legal_review'
				| 'ready'
				| 'scheduled'
				| 'published'
				| 'spiked';
		};
		output: {
			article_id: number;
			version: number;
			stage: string;
			stages: Array< string >;
			next_stage: string;
			may_send: boolean;
			send_problems: Array< string >;
			publish_problems: Array< string >;
			return_stages: Array< string >;
			may_spike: boolean;
			checklist: Array< {
				key: string;
				label: string;
				stage: string;
				is_required: boolean;
				is_automatic: boolean;
				is_done: boolean;
				checked_by_name: string;
			} >;
			changes: Array< {
				id: number;
				from_stage: string;
				to_stage: string;
				user_name: string;
				reason: string;
				created_at: string;
			} >;
			pending_edits: Array< {
				id: number;
				submitted_by_name: string;
				note: string;
				created_at: string;
				is_own: boolean;
			} >;
			open_comment_count: number;
		};
	};
	'workflow.spike_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			reason: string;
		};
		output: {
			article_id: number;
			version: number;
			stage: string;
			stages: Array< string >;
			next_stage: string;
			may_send: boolean;
			send_problems: Array< string >;
			publish_problems: Array< string >;
			return_stages: Array< string >;
			may_spike: boolean;
			checklist: Array< {
				key: string;
				label: string;
				stage: string;
				is_required: boolean;
				is_automatic: boolean;
				is_done: boolean;
				checked_by_name: string;
			} >;
			changes: Array< {
				id: number;
				from_stage: string;
				to_stage: string;
				user_name: string;
				reason: string;
				created_at: string;
			} >;
			pending_edits: Array< {
				id: number;
				submitted_by_name: string;
				note: string;
				created_at: string;
				is_own: boolean;
			} >;
			open_comment_count: number;
		};
	};
	'workflow.submit_pending_edit': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			note?: string;
			headline?: string;
			content?: string;
			standfirst?: string;
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			article_version: number;
			status: string;
			note: string;
			submitted_by_name: string;
			created_at: string;
			current: {
				headline: string;
				standfirst: string;
				content: string;
			};
			suggested: {
				headline: string;
				standfirst: string;
				content: string;
			};
			is_outdated: boolean;
			may_decide: boolean;
			may_withdraw: boolean;
		};
	};
	'workflow.update_workflow': {
		method: 'POST';
		input: {
			workflow: 'free' | 'simple' | 'standard' | 'strict';
			stages?: Array< {
				key:
					| 'section_edit'
					| 'copy_edit'
					| 'fact_check'
					| 'legal_review'
					| 'ready';
				checklist: Array< {
					key: string;
					label?: string;
					is_required: boolean;
				} >;
				time_limit_hours: number;
				needs_other_person: boolean;
			} >;
			section_ids?: Array< number >;
			is_start?: boolean;
		};
		output: {
			workflows: Array< {
				key: string;
				label: string;
				is_start: boolean;
				section_ids: Array< number >;
				stages: Array< {
					key:
						| 'section_edit'
						| 'copy_edit'
						| 'fact_check'
						| 'legal_review'
						| 'ready';
					checklist: Array< {
						key: string;
						label: string;
						is_required: boolean;
					} >;
					time_limit_hours: number;
					needs_other_person: boolean;
				} >;
			} >;
			rules: Array< {
				key: string;
				label: string;
				is_automatic: boolean;
			} >;
		};
	};
}
