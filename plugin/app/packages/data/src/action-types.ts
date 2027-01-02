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
	'accounts.extend_own_session': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			ends_at: number;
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
	'accounts.hand_over_work': {
		method: 'POST';
		input: {
			user_id: number;
			new_user_id: number;
		};
		output: {
			count: number;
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
			user_id?: number;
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
	'advertising.approve_creative': {
		method: 'POST';
		input: {
			creative_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			campaign_id: number;
			campaign_name: string;
			advertiser_name: string;
			review_status: 'waiting' | 'approved' | 'rejected';
			review_note: string;
			link_problem: string;
			image_url: string;
			video_url: string;
			phone_image_url: string;
			creative_type: 'image' | 'text' | 'native' | 'video' | 'network';
			size: string;
			media_id: number;
			phone_size: string;
			phone_media_id: number;
			headline: string;
			body: string;
			target_url: string;
			alt_text: string;
			paid_by: string;
			network_key: string;
			network_unit: string;
			weight: number;
		};
	};
	'advertising.cancel_ad_order': {
		method: 'POST';
		input: {
			order_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			order_number: string;
			advertiser_id: number;
			advertiser_name: string;
			sales_name: string;
			status: 'draft' | 'confirmed' | 'cancelled';
			starts_on: string | null;
			ends_on: string | null;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			note: string;
			created_at: string;
			lines: Array< {
				id: number;
				line_type:
					| 'campaign'
					| 'sponsored_article'
					| 'newsletter'
					| 'photocard'
					| 'notice'
					| 'other';
				label: string;
				campaign_id: number;
				campaign_name: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
				billed_amount: number;
			} >;
			open_amount: number;
		};
	};
	'advertising.cancel_invoice': {
		method: 'POST';
		input: {
			invoice_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			invoice_number: string;
			order_id: number;
			advertiser_id: number;
			advertiser_name: string;
			credits_invoice_id: number;
			status: 'issued' | 'paid' | 'credited' | 'cancelled';
			is_overdue: boolean;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_name: string;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			paid_amount: number;
			credited_amount: number;
			open_amount: number;
			issued_on: string;
			due_on: string;
			sent_at: string | null;
			note: string;
			from: {
				name: string;
				address: string;
			};
			to: {
				name: string;
				contact_name: string;
				email: string;
				address: string;
				tax_number: string;
			};
			invoice_lines: Array< {
				label: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
			} >;
			payments: Array< {
				id: number;
				paid_on: string;
				amount: number;
				method:
					'bank' | 'cash' | 'mobile' | 'card' | 'cheque' | 'other';
				reference: string;
			} >;
		};
	};
	'advertising.create_ad_order': {
		method: 'POST';
		input: {
			advertiser_id: number;
			starts_on?: string;
			ends_on?: string;
			discount_amount?: number;
			is_confirmed?: boolean;
			note?: string;
			lines?: Array< {
				id?: number;
				line_type:
					| 'campaign'
					| 'sponsored_article'
					| 'newsletter'
					| 'photocard'
					| 'notice'
					| 'other';
				label: string;
				campaign_id?: number;
				price_model?: 'fixed' | 'cpm' | 'cpc';
				quantity?: number;
				unit_amount: number;
			} >;
		};
		output: {
			id: number;
			version: number;
			order_number: string;
			advertiser_id: number;
			advertiser_name: string;
			sales_name: string;
			status: 'draft' | 'confirmed' | 'cancelled';
			starts_on: string | null;
			ends_on: string | null;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			note: string;
			created_at: string;
			lines: Array< {
				id: number;
				line_type:
					| 'campaign'
					| 'sponsored_article'
					| 'newsletter'
					| 'photocard'
					| 'notice'
					| 'other';
				label: string;
				campaign_id: number;
				campaign_name: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
				billed_amount: number;
			} >;
			open_amount: number;
		};
	};
	'advertising.create_ad_slot': {
		method: 'POST';
		input: {
			name: string;
			sizes: {
				phone: Array< string >;
				tablet: Array< string >;
				desktop: Array< string >;
			};
			is_active?: boolean;
			is_exclusive?: boolean;
			rate_amount?: number;
			rate_model?: 'fixed' | 'cpm' | 'cpc';
		};
		output: {
			id: number;
			key: string;
			name: string;
			origin: 'theme' | 'plugin' | 'own';
			sizes: {
				phone: Array< string >;
				tablet: Array< string >;
				desktop: Array< string >;
			};
			largest: {
				phone: string;
				tablet: string;
				desktop: string;
			};
			is_active: boolean;
			is_exclusive: boolean;
			rate_amount: number;
			rate_model: 'fixed' | 'cpm' | 'cpc';
			version: number;
		};
	};
	'advertising.create_advertiser': {
		method: 'POST';
		input: {
			name: string;
			category?:
				| 'general'
				| 'food'
				| 'retail'
				| 'fashion'
				| 'vehicles'
				| 'property'
				| 'finance'
				| 'telecom'
				| 'technology'
				| 'health'
				| 'education'
				| 'travel'
				| 'culture'
				| 'jobs'
				| 'government'
				| 'politics'
				| 'charity'
				| 'alcohol'
				| 'gambling'
				| 'dating';
			contact_name?: string;
			email?: string;
			phone?: string;
			address?: string;
			tax_number?: string;
			sales_user_id?: number;
			is_active?: boolean;
			gets_report?: boolean;
		};
		output: {
			id: number;
			version: number;
			name: string;
			category:
				| 'general'
				| 'food'
				| 'retail'
				| 'fashion'
				| 'vehicles'
				| 'property'
				| 'finance'
				| 'telecom'
				| 'technology'
				| 'health'
				| 'education'
				| 'travel'
				| 'culture'
				| 'jobs'
				| 'government'
				| 'politics'
				| 'charity'
				| 'alcohol'
				| 'gambling'
				| 'dating';
			contact_name: string;
			email: string;
			phone: string;
			address: string;
			tax_number: string;
			sales_user_id: number;
			sales_name: string;
			is_active: boolean;
			gets_report: boolean;
		};
	};
	'advertising.create_campaign': {
		method: 'POST';
		input: {
			name: string;
			advertiser_id?: number;
			priority_tier?: 'sponsorship' | 'standard' | 'network' | 'house';
			price_model?: 'fixed' | 'cpm' | 'cpc';
			unit_amount?: number;
			starts_at?: string;
			ends_at?: string;
			impression_goal?: number;
			click_goal?: number;
			budget_amount?: number;
			daily_limit?: number;
			is_even?: boolean;
			weight?: number;
			frequency_cap?: number;
			targeting?: {
				section_ids?: Array< number >;
				excluded_section_ids?: Array< number >;
				topic_ids?: Array< number >;
				excluded_topic_ids?: Array< number >;
				coverage_ids?: Array< number >;
				live_blog_ids?: Array< number >;
				pages?: Array<
					| 'front'
					| 'section'
					| 'topic'
					| 'author'
					| 'article'
					| 'live_blog'
					| 'coverage'
					| 'list'
				>;
				devices?: Array< 'phone' | 'tablet' | 'desktop' >;
				days?: Array< number >;
				hours?: Array< number >;
				languages?: Array< string >;
			};
			slot_keys?: Array< string >;
		};
		output: {
			id: number;
			version: number;
			status: 'draft' | 'running' | 'paused' | 'ended';
			is_waiting_for_start: boolean;
			stop_reason: string;
			advertiser_name: string;
			order_id: number;
			delivered_impressions: number;
			delivered_clicks: number;
			percent: number | null;
			creative_counts: {
				waiting: number;
				approved: number;
				rejected: number;
			};
			problems: Array< string >;
			ends_at: string | null;
			targeting: {
				section_ids: Array< number >;
				excluded_section_ids: Array< number >;
				topic_ids: Array< number >;
				excluded_topic_ids: Array< number >;
				coverage_ids: Array< number >;
				live_blog_ids: Array< number >;
				pages: Array<
					| 'front'
					| 'section'
					| 'topic'
					| 'author'
					| 'article'
					| 'live_blog'
					| 'coverage'
					| 'list'
				>;
				devices: Array< 'phone' | 'tablet' | 'desktop' >;
				days: Array< number >;
				hours: Array< number >;
				languages: Array< string >;
			};
			name: string;
			advertiser_id: number;
			priority_tier: 'sponsorship' | 'standard' | 'network' | 'house';
			price_model: 'fixed' | 'cpm' | 'cpc';
			unit_amount: number;
			starts_at: string;
			impression_goal: number;
			click_goal: number;
			budget_amount: number;
			daily_limit: number;
			is_even: boolean;
			weight: number;
			frequency_cap: number;
			slot_keys: Array< string >;
		};
	};
	'advertising.credit_invoice': {
		method: 'POST';
		input: {
			invoice_id: number;
			version: number;
			amount?: number;
			reason: string;
		};
		output: {
			id: number;
			version: number;
			invoice_number: string;
			order_id: number;
			advertiser_id: number;
			advertiser_name: string;
			credits_invoice_id: number;
			status: 'issued' | 'paid' | 'credited' | 'cancelled';
			is_overdue: boolean;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_name: string;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			paid_amount: number;
			credited_amount: number;
			open_amount: number;
			issued_on: string;
			due_on: string;
			sent_at: string | null;
			note: string;
			from: {
				name: string;
				address: string;
			};
			to: {
				name: string;
				contact_name: string;
				email: string;
				address: string;
				tax_number: string;
			};
			invoice_lines: Array< {
				label: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
			} >;
			payments: Array< {
				id: number;
				paid_on: string;
				amount: number;
				method:
					'bank' | 'cash' | 'mobile' | 'card' | 'cheque' | 'other';
				reference: string;
			} >;
		};
	};
	'advertising.end_campaign': {
		method: 'POST';
		input: {
			campaign_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			status: 'draft' | 'running' | 'paused' | 'ended';
			is_waiting_for_start: boolean;
			stop_reason: string;
			advertiser_name: string;
			order_id: number;
			delivered_impressions: number;
			delivered_clicks: number;
			percent: number | null;
			creative_counts: {
				waiting: number;
				approved: number;
				rejected: number;
			};
			problems: Array< string >;
			ends_at: string | null;
			targeting: {
				section_ids: Array< number >;
				excluded_section_ids: Array< number >;
				topic_ids: Array< number >;
				excluded_topic_ids: Array< number >;
				coverage_ids: Array< number >;
				live_blog_ids: Array< number >;
				pages: Array<
					| 'front'
					| 'section'
					| 'topic'
					| 'author'
					| 'article'
					| 'live_blog'
					| 'coverage'
					| 'list'
				>;
				devices: Array< 'phone' | 'tablet' | 'desktop' >;
				days: Array< number >;
				hours: Array< number >;
				languages: Array< string >;
			};
			name: string;
			advertiser_id: number;
			priority_tier: 'sponsorship' | 'standard' | 'network' | 'house';
			price_model: 'fixed' | 'cpm' | 'cpc';
			unit_amount: number;
			starts_at: string;
			impression_goal: number;
			click_goal: number;
			budget_amount: number;
			daily_limit: number;
			is_even: boolean;
			weight: number;
			frequency_cap: number;
			slot_keys: Array< string >;
		};
	};
	'advertising.get_ad_availability': {
		method: 'GET';
		input: {
			from: string;
			until: string;
		};
		output: {
			bookings: Array< {
				slot_key: string;
				campaign_id: number;
				name: string;
				advertiser_name: string;
				status: 'draft' | 'running' | 'paused' | 'ended';
				starts_at: string;
				ends_at: string | null;
				first_day: string;
				last_day: string;
			} >;
			rooms: Array< {
				slot_key: string;
				usual_views: number | null;
				overbooked_days: Array< string >;
			} >;
		};
	};
	'advertising.get_ad_income': {
		method: 'GET';
		input: {
			from: string;
			until: string;
		};
		output: {
			currency: string;
			net_amount: number;
			tax_amount: number;
			paid_amount: number;
			open_amount: number;
			months: Array< {
				key: string;
				label: string;
				net_amount: number;
			} >;
			advertisers: Array< {
				key: string;
				label: string;
				net_amount: number;
			} >;
			kinds: Array< {
				key: string;
				label: string;
				net_amount: number;
			} >;
			places: Array< {
				key: string;
				label: string;
				net_amount: number;
			} >;
			sellers: Array< {
				key: string;
				label: string;
				net_amount: number;
			} >;
		};
	};
	'advertising.get_ad_networks': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			networks: Array< {
				key: string;
				label: string;
				account: string;
				account_label: string;
				account_help: string;
				unit_label: string;
				unit_help: string;
			} >;
			ads_txt: {
				own_text: string;
				text: string;
				url: string;
				problems: Array< string >;
			};
		};
	};
	'advertising.get_ad_order': {
		method: 'GET';
		input: {
			order_id: number;
		};
		output: {
			id: number;
			version: number;
			order_number: string;
			advertiser_id: number;
			advertiser_name: string;
			sales_name: string;
			status: 'draft' | 'confirmed' | 'cancelled';
			starts_on: string | null;
			ends_on: string | null;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			note: string;
			created_at: string;
			lines: Array< {
				id: number;
				line_type:
					| 'campaign'
					| 'sponsored_article'
					| 'newsletter'
					| 'photocard'
					| 'notice'
					| 'other';
				label: string;
				campaign_id: number;
				campaign_name: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
				billed_amount: number;
			} >;
			open_amount: number;
		};
	};
	'advertising.get_ad_report': {
		method: 'GET';
		input: {
			campaign_id: number;
			from: string;
			until: string;
		};
		output: {
			campaign: {
				id: number;
				version: number;
				status: 'draft' | 'running' | 'paused' | 'ended';
				is_waiting_for_start: boolean;
				stop_reason: string;
				advertiser_name: string;
				order_id: number;
				delivered_impressions: number;
				delivered_clicks: number;
				percent: number | null;
				creative_counts: {
					waiting: number;
					approved: number;
					rejected: number;
				};
				problems: Array< string >;
				ends_at: string | null;
				targeting: {
					section_ids: Array< number >;
					excluded_section_ids: Array< number >;
					topic_ids: Array< number >;
					excluded_topic_ids: Array< number >;
					coverage_ids: Array< number >;
					live_blog_ids: Array< number >;
					pages: Array<
						| 'front'
						| 'section'
						| 'topic'
						| 'author'
						| 'article'
						| 'live_blog'
						| 'coverage'
						| 'list'
					>;
					devices: Array< 'phone' | 'tablet' | 'desktop' >;
					days: Array< number >;
					hours: Array< number >;
					languages: Array< string >;
				};
				name: string;
				advertiser_id: number;
				priority_tier: 'sponsorship' | 'standard' | 'network' | 'house';
				price_model: 'fixed' | 'cpm' | 'cpc';
				unit_amount: number;
				starts_at: string;
				impression_goal: number;
				click_goal: number;
				budget_amount: number;
				daily_limit: number;
				is_even: boolean;
				weight: number;
				frequency_cap: number;
				slot_keys: Array< string >;
			};
			total: {
				loaded: number;
				viewable: number;
				clicks: number;
			};
			earned_amount: number;
			currency: string;
			days: Array< {
				key: string;
				label: string;
				loaded: number;
				viewable: number;
				clicks: number;
			} >;
			creatives: Array< {
				key: string;
				label: string;
				loaded: number;
				viewable: number;
				clicks: number;
			} >;
			slots: Array< {
				key: string;
				label: string;
				loaded: number;
				viewable: number;
				clicks: number;
			} >;
			devices: Array< {
				key: string;
				label: string;
				loaded: number;
				viewable: number;
				clicks: number;
			} >;
		};
	};
	'advertising.get_campaign': {
		method: 'GET';
		input: {
			campaign_id: number;
		};
		output: {
			id: number;
			version: number;
			status: 'draft' | 'running' | 'paused' | 'ended';
			is_waiting_for_start: boolean;
			stop_reason: string;
			advertiser_name: string;
			order_id: number;
			delivered_impressions: number;
			delivered_clicks: number;
			percent: number | null;
			creative_counts: {
				waiting: number;
				approved: number;
				rejected: number;
			};
			problems: Array< string >;
			ends_at: string | null;
			targeting: {
				section_ids: Array< number >;
				excluded_section_ids: Array< number >;
				topic_ids: Array< number >;
				excluded_topic_ids: Array< number >;
				coverage_ids: Array< number >;
				live_blog_ids: Array< number >;
				pages: Array<
					| 'front'
					| 'section'
					| 'topic'
					| 'author'
					| 'article'
					| 'live_blog'
					| 'coverage'
					| 'list'
				>;
				devices: Array< 'phone' | 'tablet' | 'desktop' >;
				days: Array< number >;
				hours: Array< number >;
				languages: Array< string >;
			};
			name: string;
			advertiser_id: number;
			priority_tier: 'sponsorship' | 'standard' | 'network' | 'house';
			price_model: 'fixed' | 'cpm' | 'cpc';
			unit_amount: number;
			starts_at: string;
			impression_goal: number;
			click_goal: number;
			budget_amount: number;
			daily_limit: number;
			is_even: boolean;
			weight: number;
			frequency_cap: number;
			slot_keys: Array< string >;
		};
	};
	'advertising.get_invoice': {
		method: 'GET';
		input: {
			invoice_id: number;
		};
		output: {
			id: number;
			version: number;
			invoice_number: string;
			order_id: number;
			advertiser_id: number;
			advertiser_name: string;
			credits_invoice_id: number;
			status: 'issued' | 'paid' | 'credited' | 'cancelled';
			is_overdue: boolean;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_name: string;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			paid_amount: number;
			credited_amount: number;
			open_amount: number;
			issued_on: string;
			due_on: string;
			sent_at: string | null;
			note: string;
			from: {
				name: string;
				address: string;
			};
			to: {
				name: string;
				contact_name: string;
				email: string;
				address: string;
				tax_number: string;
			};
			invoice_lines: Array< {
				label: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
			} >;
			payments: Array< {
				id: number;
				paid_on: string;
				amount: number;
				method:
					'bank' | 'cash' | 'mobile' | 'card' | 'cheque' | 'other';
				reference: string;
			} >;
		};
	};
	'advertising.get_rate_card': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			currency: string;
			prices: Array< {
				line_type:
					| 'campaign'
					| 'sponsored_article'
					| 'newsletter'
					| 'photocard'
					| 'notice'
					| 'other';
				label: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				unit_amount: number;
			} >;
			discounts: Array< {
				from_amount: number;
				rate: number;
			} >;
		};
	};
	'advertising.issue_invoice': {
		method: 'POST';
		input: {
			order_id: number;
			note?: string;
		};
		output: {
			id: number;
			version: number;
			invoice_number: string;
			order_id: number;
			advertiser_id: number;
			advertiser_name: string;
			credits_invoice_id: number;
			status: 'issued' | 'paid' | 'credited' | 'cancelled';
			is_overdue: boolean;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_name: string;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			paid_amount: number;
			credited_amount: number;
			open_amount: number;
			issued_on: string;
			due_on: string;
			sent_at: string | null;
			note: string;
			from: {
				name: string;
				address: string;
			};
			to: {
				name: string;
				contact_name: string;
				email: string;
				address: string;
				tax_number: string;
			};
			invoice_lines: Array< {
				label: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
			} >;
			payments: Array< {
				id: number;
				paid_on: string;
				amount: number;
				method:
					'bank' | 'cash' | 'mobile' | 'card' | 'cheque' | 'other';
				reference: string;
			} >;
		};
	};
	'advertising.list_ad_orders': {
		method: 'GET';
		input: {
			filter?: {
				status?: 'draft' | 'confirmed' | 'cancelled';
				advertiser_id?: number;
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
				order_number: string;
				advertiser_id: number;
				advertiser_name: string;
				sales_name: string;
				status: 'draft' | 'confirmed' | 'cancelled';
				starts_on: string | null;
				ends_on: string | null;
				currency: string;
				net_amount: number;
				discount_amount: number;
				tax_rate: number;
				tax_amount: number;
				total_amount: number;
				note: string;
				created_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'advertising.list_ad_slots': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			slots: Array< {
				id: number;
				key: string;
				name: string;
				origin: 'theme' | 'plugin' | 'own';
				sizes: {
					phone: Array< string >;
					tablet: Array< string >;
					desktop: Array< string >;
				};
				largest: {
					phone: string;
					tablet: string;
					desktop: string;
				};
				is_active: boolean;
				is_exclusive: boolean;
				rate_amount: number;
				rate_model: 'fixed' | 'cpm' | 'cpc';
				version: number;
			} >;
			standard_sizes: Array< string >;
			currency: string;
		};
	};
	'advertising.list_advertisers': {
		method: 'GET';
		input: {
			filter?: {
				ids?: Array< number >;
				is_active?: boolean;
				sales_user_id?: number;
				search?: string;
			};
			sort?: 'name' | '-id';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id: number;
				version: number;
				name: string;
				category:
					| 'general'
					| 'food'
					| 'retail'
					| 'fashion'
					| 'vehicles'
					| 'property'
					| 'finance'
					| 'telecom'
					| 'technology'
					| 'health'
					| 'education'
					| 'travel'
					| 'culture'
					| 'jobs'
					| 'government'
					| 'politics'
					| 'charity'
					| 'alcohol'
					| 'gambling'
					| 'dating';
				contact_name: string;
				email: string;
				phone: string;
				address: string;
				tax_number: string;
				sales_user_id: number;
				sales_name: string;
				is_active: boolean;
				gets_report: boolean;
			} >;
			next_cursor: string | null;
		};
	};
	'advertising.list_campaigns': {
		method: 'GET';
		input: {
			filter?: {
				status?: 'draft' | 'running' | 'paused' | 'ended';
				advertiser_id?: number;
				order_id?: number;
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
				status: 'draft' | 'running' | 'paused' | 'ended';
				is_waiting_for_start: boolean;
				stop_reason: string;
				advertiser_name: string;
				order_id: number;
				delivered_impressions: number;
				delivered_clicks: number;
				percent: number | null;
				creative_counts: {
					waiting: number;
					approved: number;
					rejected: number;
				};
				problems: Array< string >;
				ends_at: string | null;
				targeting: {
					section_ids: Array< number >;
					excluded_section_ids: Array< number >;
					topic_ids: Array< number >;
					excluded_topic_ids: Array< number >;
					coverage_ids: Array< number >;
					live_blog_ids: Array< number >;
					pages: Array<
						| 'front'
						| 'section'
						| 'topic'
						| 'author'
						| 'article'
						| 'live_blog'
						| 'coverage'
						| 'list'
					>;
					devices: Array< 'phone' | 'tablet' | 'desktop' >;
					days: Array< number >;
					hours: Array< number >;
					languages: Array< string >;
				};
				name: string;
				advertiser_id: number;
				priority_tier: 'sponsorship' | 'standard' | 'network' | 'house';
				price_model: 'fixed' | 'cpm' | 'cpc';
				unit_amount: number;
				starts_at: string;
				impression_goal: number;
				click_goal: number;
				budget_amount: number;
				daily_limit: number;
				is_even: boolean;
				weight: number;
				frequency_cap: number;
				slot_keys: Array< string >;
			} >;
			next_cursor: string | null;
		};
	};
	'advertising.list_creatives': {
		method: 'GET';
		input: {
			filter?: {
				id?: number;
				campaign_id?: number;
				review_status?: 'waiting' | 'approved' | 'rejected';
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
				campaign_id: number;
				campaign_name: string;
				advertiser_name: string;
				review_status: 'waiting' | 'approved' | 'rejected';
				review_note: string;
				link_problem: string;
				image_url: string;
				video_url: string;
				phone_image_url: string;
				creative_type:
					'image' | 'text' | 'native' | 'video' | 'network';
				size: string;
				media_id: number;
				phone_size: string;
				phone_media_id: number;
				headline: string;
				body: string;
				target_url: string;
				alt_text: string;
				paid_by: string;
				network_key: string;
				network_unit: string;
				weight: number;
			} >;
			next_cursor: string | null;
		};
	};
	'advertising.list_invoices': {
		method: 'GET';
		input: {
			filter?: {
				status?: 'issued' | 'paid' | 'credited' | 'cancelled';
				advertiser_id?: number;
				order_id?: number;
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
				invoice_number: string;
				order_id: number;
				advertiser_id: number;
				advertiser_name: string;
				credits_invoice_id: number;
				status: 'issued' | 'paid' | 'credited' | 'cancelled';
				is_overdue: boolean;
				currency: string;
				net_amount: number;
				discount_amount: number;
				tax_name: string;
				tax_rate: number;
				tax_amount: number;
				total_amount: number;
				paid_amount: number;
				credited_amount: number;
				open_amount: number;
				issued_on: string;
				due_on: string;
				sent_at: string | null;
				note: string;
			} >;
			next_cursor: string | null;
		};
	};
	'advertising.list_sponsor_pages': {
		method: 'GET';
		input: {
			search?: string;
			coverage_ids?: Array< number >;
			live_blog_ids?: Array< number >;
		};
		output: {
			coverage: Array< {
				id: number;
				name: string;
			} >;
			live_blogs: Array< {
				id: number;
				name: string;
			} >;
		};
	};
	'advertising.list_sponsors': {
		method: 'GET';
		input: {
			search?: string;
			id?: number;
		};
		output: {
			sponsors: Array< {
				id: number;
				name: string;
			} >;
		};
	};
	'advertising.pause_campaign': {
		method: 'POST';
		input: {
			campaign_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			status: 'draft' | 'running' | 'paused' | 'ended';
			is_waiting_for_start: boolean;
			stop_reason: string;
			advertiser_name: string;
			order_id: number;
			delivered_impressions: number;
			delivered_clicks: number;
			percent: number | null;
			creative_counts: {
				waiting: number;
				approved: number;
				rejected: number;
			};
			problems: Array< string >;
			ends_at: string | null;
			targeting: {
				section_ids: Array< number >;
				excluded_section_ids: Array< number >;
				topic_ids: Array< number >;
				excluded_topic_ids: Array< number >;
				coverage_ids: Array< number >;
				live_blog_ids: Array< number >;
				pages: Array<
					| 'front'
					| 'section'
					| 'topic'
					| 'author'
					| 'article'
					| 'live_blog'
					| 'coverage'
					| 'list'
				>;
				devices: Array< 'phone' | 'tablet' | 'desktop' >;
				days: Array< number >;
				hours: Array< number >;
				languages: Array< string >;
			};
			name: string;
			advertiser_id: number;
			priority_tier: 'sponsorship' | 'standard' | 'network' | 'house';
			price_model: 'fixed' | 'cpm' | 'cpc';
			unit_amount: number;
			starts_at: string;
			impression_goal: number;
			click_goal: number;
			budget_amount: number;
			daily_limit: number;
			is_even: boolean;
			weight: number;
			frequency_cap: number;
			slot_keys: Array< string >;
		};
	};
	'advertising.record_ad_payment': {
		method: 'POST';
		input: {
			invoice_id: number;
			version: number;
			paid_on: string;
			amount: number;
			method: 'bank' | 'cash' | 'mobile' | 'card' | 'cheque' | 'other';
			reference?: string;
		};
		output: {
			id: number;
			version: number;
			invoice_number: string;
			order_id: number;
			advertiser_id: number;
			advertiser_name: string;
			credits_invoice_id: number;
			status: 'issued' | 'paid' | 'credited' | 'cancelled';
			is_overdue: boolean;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_name: string;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			paid_amount: number;
			credited_amount: number;
			open_amount: number;
			issued_on: string;
			due_on: string;
			sent_at: string | null;
			note: string;
			from: {
				name: string;
				address: string;
			};
			to: {
				name: string;
				contact_name: string;
				email: string;
				address: string;
				tax_number: string;
			};
			invoice_lines: Array< {
				label: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
			} >;
			payments: Array< {
				id: number;
				paid_on: string;
				amount: number;
				method:
					'bank' | 'cash' | 'mobile' | 'card' | 'cheque' | 'other';
				reference: string;
			} >;
		};
	};
	'advertising.reject_creative': {
		method: 'POST';
		input: {
			creative_id: number;
			version: number;
			reason: string;
		};
		output: {
			id: number;
			version: number;
			campaign_id: number;
			campaign_name: string;
			advertiser_name: string;
			review_status: 'waiting' | 'approved' | 'rejected';
			review_note: string;
			link_problem: string;
			image_url: string;
			video_url: string;
			phone_image_url: string;
			creative_type: 'image' | 'text' | 'native' | 'video' | 'network';
			size: string;
			media_id: number;
			phone_size: string;
			phone_media_id: number;
			headline: string;
			body: string;
			target_url: string;
			alt_text: string;
			paid_by: string;
			network_key: string;
			network_unit: string;
			weight: number;
		};
	};
	'advertising.send_invoice': {
		method: 'POST';
		input: {
			invoice_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			invoice_number: string;
			order_id: number;
			advertiser_id: number;
			advertiser_name: string;
			credits_invoice_id: number;
			status: 'issued' | 'paid' | 'credited' | 'cancelled';
			is_overdue: boolean;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_name: string;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			paid_amount: number;
			credited_amount: number;
			open_amount: number;
			issued_on: string;
			due_on: string;
			sent_at: string | null;
			note: string;
			from: {
				name: string;
				address: string;
			};
			to: {
				name: string;
				contact_name: string;
				email: string;
				address: string;
				tax_number: string;
			};
			invoice_lines: Array< {
				label: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
			} >;
			payments: Array< {
				id: number;
				paid_on: string;
				amount: number;
				method:
					'bank' | 'cash' | 'mobile' | 'card' | 'cheque' | 'other';
				reference: string;
			} >;
		};
	};
	'advertising.start_campaign': {
		method: 'POST';
		input: {
			campaign_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			status: 'draft' | 'running' | 'paused' | 'ended';
			is_waiting_for_start: boolean;
			stop_reason: string;
			advertiser_name: string;
			order_id: number;
			delivered_impressions: number;
			delivered_clicks: number;
			percent: number | null;
			creative_counts: {
				waiting: number;
				approved: number;
				rejected: number;
			};
			problems: Array< string >;
			ends_at: string | null;
			targeting: {
				section_ids: Array< number >;
				excluded_section_ids: Array< number >;
				topic_ids: Array< number >;
				excluded_topic_ids: Array< number >;
				coverage_ids: Array< number >;
				live_blog_ids: Array< number >;
				pages: Array<
					| 'front'
					| 'section'
					| 'topic'
					| 'author'
					| 'article'
					| 'live_blog'
					| 'coverage'
					| 'list'
				>;
				devices: Array< 'phone' | 'tablet' | 'desktop' >;
				days: Array< number >;
				hours: Array< number >;
				languages: Array< string >;
			};
			name: string;
			advertiser_id: number;
			priority_tier: 'sponsorship' | 'standard' | 'network' | 'house';
			price_model: 'fixed' | 'cpm' | 'cpc';
			unit_amount: number;
			starts_at: string;
			impression_goal: number;
			click_goal: number;
			budget_amount: number;
			daily_limit: number;
			is_even: boolean;
			weight: number;
			frequency_cap: number;
			slot_keys: Array< string >;
		};
	};
	'advertising.submit_creative': {
		method: 'POST';
		input: {
			campaign_id: number;
			creative_type: 'image' | 'text' | 'native' | 'video' | 'network';
			size?: string;
			media_id?: number;
			phone_size?: string;
			phone_media_id?: number;
			headline?: string;
			body?: string;
			target_url?: string;
			alt_text?: string;
			paid_by?: string;
			network_key?: string;
			network_unit?: string;
			weight?: number;
		};
		output: {
			id: number;
			version: number;
			campaign_id: number;
			campaign_name: string;
			advertiser_name: string;
			review_status: 'waiting' | 'approved' | 'rejected';
			review_note: string;
			link_problem: string;
			image_url: string;
			video_url: string;
			phone_image_url: string;
			creative_type: 'image' | 'text' | 'native' | 'video' | 'network';
			size: string;
			media_id: number;
			phone_size: string;
			phone_media_id: number;
			headline: string;
			body: string;
			target_url: string;
			alt_text: string;
			paid_by: string;
			network_key: string;
			network_unit: string;
			weight: number;
		};
	};
	'advertising.update_ad_network': {
		method: 'POST';
		input: {
			network: string;
			account: string;
		};
		output: {
			networks: Array< {
				key: string;
				label: string;
				account: string;
				account_label: string;
				account_help: string;
				unit_label: string;
				unit_help: string;
			} >;
			ads_txt: {
				own_text: string;
				text: string;
				url: string;
				problems: Array< string >;
			};
		};
	};
	'advertising.update_ad_order': {
		method: 'POST';
		input: {
			order_id: number;
			version: number;
			starts_on?: string;
			ends_on?: string;
			discount_amount?: number;
			is_confirmed?: boolean;
			note?: string;
			lines?: Array< {
				id?: number;
				line_type:
					| 'campaign'
					| 'sponsored_article'
					| 'newsletter'
					| 'photocard'
					| 'notice'
					| 'other';
				label: string;
				campaign_id?: number;
				price_model?: 'fixed' | 'cpm' | 'cpc';
				quantity?: number;
				unit_amount: number;
			} >;
		};
		output: {
			id: number;
			version: number;
			order_number: string;
			advertiser_id: number;
			advertiser_name: string;
			sales_name: string;
			status: 'draft' | 'confirmed' | 'cancelled';
			starts_on: string | null;
			ends_on: string | null;
			currency: string;
			net_amount: number;
			discount_amount: number;
			tax_rate: number;
			tax_amount: number;
			total_amount: number;
			note: string;
			created_at: string;
			lines: Array< {
				id: number;
				line_type:
					| 'campaign'
					| 'sponsored_article'
					| 'newsletter'
					| 'photocard'
					| 'notice'
					| 'other';
				label: string;
				campaign_id: number;
				campaign_name: string;
				price_model: 'fixed' | 'cpm' | 'cpc';
				quantity: number;
				unit_amount: number;
				amount: number;
				billed_amount: number;
			} >;
			open_amount: number;
		};
	};
	'advertising.update_ad_slot': {
		method: 'POST';
		input: {
			slot_key: string;
			version?: number;
			name?: string;
			sizes?: {
				phone: Array< string >;
				tablet: Array< string >;
				desktop: Array< string >;
			};
			is_active?: boolean;
			is_exclusive?: boolean;
			rate_amount?: number;
			rate_model?: 'fixed' | 'cpm' | 'cpc';
		};
		output: {
			id: number;
			key: string;
			name: string;
			origin: 'theme' | 'plugin' | 'own';
			sizes: {
				phone: Array< string >;
				tablet: Array< string >;
				desktop: Array< string >;
			};
			largest: {
				phone: string;
				tablet: string;
				desktop: string;
			};
			is_active: boolean;
			is_exclusive: boolean;
			rate_amount: number;
			rate_model: 'fixed' | 'cpm' | 'cpc';
			version: number;
		};
	};
	'advertising.update_ads_txt': {
		method: 'POST';
		input: {
			text?: string;
		};
		output: {
			networks: Array< {
				key: string;
				label: string;
				account: string;
				account_label: string;
				account_help: string;
				unit_label: string;
				unit_help: string;
			} >;
			ads_txt: {
				own_text: string;
				text: string;
				url: string;
				problems: Array< string >;
			};
		};
	};
	'advertising.update_advertiser': {
		method: 'POST';
		input: {
			advertiser_id: number;
			version: number;
			name?: string;
			category?:
				| 'general'
				| 'food'
				| 'retail'
				| 'fashion'
				| 'vehicles'
				| 'property'
				| 'finance'
				| 'telecom'
				| 'technology'
				| 'health'
				| 'education'
				| 'travel'
				| 'culture'
				| 'jobs'
				| 'government'
				| 'politics'
				| 'charity'
				| 'alcohol'
				| 'gambling'
				| 'dating';
			contact_name?: string;
			email?: string;
			phone?: string;
			address?: string;
			tax_number?: string;
			sales_user_id?: number;
			is_active?: boolean;
			gets_report?: boolean;
		};
		output: {
			id: number;
			version: number;
			name: string;
			category:
				| 'general'
				| 'food'
				| 'retail'
				| 'fashion'
				| 'vehicles'
				| 'property'
				| 'finance'
				| 'telecom'
				| 'technology'
				| 'health'
				| 'education'
				| 'travel'
				| 'culture'
				| 'jobs'
				| 'government'
				| 'politics'
				| 'charity'
				| 'alcohol'
				| 'gambling'
				| 'dating';
			contact_name: string;
			email: string;
			phone: string;
			address: string;
			tax_number: string;
			sales_user_id: number;
			sales_name: string;
			is_active: boolean;
			gets_report: boolean;
		};
	};
	'advertising.update_campaign': {
		method: 'POST';
		input: {
			campaign_id: number;
			version: number;
			name?: string;
			advertiser_id?: number;
			priority_tier?: 'sponsorship' | 'standard' | 'network' | 'house';
			price_model?: 'fixed' | 'cpm' | 'cpc';
			unit_amount?: number;
			starts_at?: string;
			ends_at?: string;
			impression_goal?: number;
			click_goal?: number;
			budget_amount?: number;
			daily_limit?: number;
			is_even?: boolean;
			weight?: number;
			frequency_cap?: number;
			targeting?: {
				section_ids?: Array< number >;
				excluded_section_ids?: Array< number >;
				topic_ids?: Array< number >;
				excluded_topic_ids?: Array< number >;
				coverage_ids?: Array< number >;
				live_blog_ids?: Array< number >;
				pages?: Array<
					| 'front'
					| 'section'
					| 'topic'
					| 'author'
					| 'article'
					| 'live_blog'
					| 'coverage'
					| 'list'
				>;
				devices?: Array< 'phone' | 'tablet' | 'desktop' >;
				days?: Array< number >;
				hours?: Array< number >;
				languages?: Array< string >;
			};
			slot_keys?: Array< string >;
		};
		output: {
			id: number;
			version: number;
			status: 'draft' | 'running' | 'paused' | 'ended';
			is_waiting_for_start: boolean;
			stop_reason: string;
			advertiser_name: string;
			order_id: number;
			delivered_impressions: number;
			delivered_clicks: number;
			percent: number | null;
			creative_counts: {
				waiting: number;
				approved: number;
				rejected: number;
			};
			problems: Array< string >;
			ends_at: string | null;
			targeting: {
				section_ids: Array< number >;
				excluded_section_ids: Array< number >;
				topic_ids: Array< number >;
				excluded_topic_ids: Array< number >;
				coverage_ids: Array< number >;
				live_blog_ids: Array< number >;
				pages: Array<
					| 'front'
					| 'section'
					| 'topic'
					| 'author'
					| 'article'
					| 'live_blog'
					| 'coverage'
					| 'list'
				>;
				devices: Array< 'phone' | 'tablet' | 'desktop' >;
				days: Array< number >;
				hours: Array< number >;
				languages: Array< string >;
			};
			name: string;
			advertiser_id: number;
			priority_tier: 'sponsorship' | 'standard' | 'network' | 'house';
			price_model: 'fixed' | 'cpm' | 'cpc';
			unit_amount: number;
			starts_at: string;
			impression_goal: number;
			click_goal: number;
			budget_amount: number;
			daily_limit: number;
			is_even: boolean;
			weight: number;
			frequency_cap: number;
			slot_keys: Array< string >;
		};
	};
	'advertising.update_creative': {
		method: 'POST';
		input: {
			creative_id: number;
			version: number;
			creative_type?: 'image' | 'text' | 'native' | 'video' | 'network';
			size?: string;
			media_id?: number;
			phone_size?: string;
			phone_media_id?: number;
			headline?: string;
			body?: string;
			target_url?: string;
			alt_text?: string;
			paid_by?: string;
			network_key?: string;
			network_unit?: string;
			weight?: number;
		};
		output: {
			id: number;
			version: number;
			campaign_id: number;
			campaign_name: string;
			advertiser_name: string;
			review_status: 'waiting' | 'approved' | 'rejected';
			review_note: string;
			link_problem: string;
			image_url: string;
			video_url: string;
			phone_image_url: string;
			creative_type: 'image' | 'text' | 'native' | 'video' | 'network';
			size: string;
			media_id: number;
			phone_size: string;
			phone_media_id: number;
			headline: string;
			body: string;
			target_url: string;
			alt_text: string;
			paid_by: string;
			network_key: string;
			network_unit: string;
			weight: number;
		};
	};
	'ai.accept_suggestions': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			task: 'preparation' | 'seo_repair';
			values: {
				main_section_id?: number;
				topic_ids?: Array< number >;
				slug?: string;
				search_title?: string;
				search_description?: string;
				front_headline?: string;
				social_headline?: string;
				push_text?: string;
				ad_mode?: 'own_only';
				main_image_id?: number;
				photo_descriptions?: Array< {
					attachment_id: number;
					text: string;
				} >;
				key_points?: Array< string >;
				links?: Array< {
					article_id: number;
					words: string;
				} >;
			};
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'ai.ask_assistant': {
		method: 'POST';
		input: {
			question: string;
			turns?: Array< {
				role: 'user' | 'assistant';
				text: string;
			} >;
		};
		output: {
			text: string;
			changes: Array< {
				id: number;
				origin: string;
				origin_name: string;
				action: string;
				label: string;
				is_serious: boolean;
				preview: Array< {
					name: string;
					value: string;
				} >;
				reason: string;
				status:
					| 'waiting'
					| 'working'
					| 'done'
					| 'failed'
					| 'rejected'
					| 'expired';
				result: string;
				created_at: string;
				expires_at: string;
			} >;
		};
	};
	'ai.check_claims': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			claims: Array< {
				kind: 'claim' | 'missing' | 'one_sided' | 'legal' | 'headline';
				text: string;
				reason: string;
			} >;
		};
	};
	'ai.check_comments': {
		method: 'POST';
		input: {
			comment_ids: Array< number >;
		};
		output: {
			comments: Array< {
				comment_id: number;
				advice: 'publish' | 'look' | 'refuse';
				reason: string;
			} >;
		};
	};
	'ai.confirm_ai_claim': {
		method: 'POST';
		input: {
			article_id: number;
			number: number;
		};
		output: {
			open_count: number;
		};
	};
	'ai.confirm_change_request': {
		method: 'POST';
		input: {
			change_id: number;
		};
		output: {
			id: number;
			origin: string;
			origin_name: string;
			action: string;
			label: string;
			is_serious: boolean;
			preview: Array< {
				name: string;
				value: string;
			} >;
			reason: string;
			status:
				| 'waiting'
				| 'working'
				| 'done'
				| 'failed'
				| 'rejected'
				| 'expired';
			result: string;
			created_at: string;
			expires_at: string;
		};
	};
	'ai.connect_ai_provider': {
		method: 'POST';
		input: {
			provider: string;
			keys: Array< {
				name: string;
				value?: string;
			} >;
		};
		output: {
			is_connected: boolean;
		};
	};
	'ai.continue_ai_draft': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			status: string;
		};
	};
	'ai.describe_image': {
		method: 'POST';
		input: {
			attachment_id: number;
		};
		output: {
			alt_text: string;
			caption: string;
		};
	};
	'ai.disconnect_ai_provider': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			is_connected: boolean;
		};
	};
	'ai.get_ai_state': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			is_connected: boolean;
			tasks: Array< string >;
			can_search_web: boolean;
			can_transcribe: boolean;
			can_use_tools: boolean;
			article_cost: number | null;
		};
	};
	'ai.get_ai_usage': {
		method: 'GET';
		input: {
			month?: string;
		};
		output: {
			month: string;
			spent: number;
			limit: number;
			has_unknown_price: boolean;
			tasks: Array< {
				name: string;
				request_count: number;
				cost: number;
			} >;
			people: Array< {
				name: string;
				request_count: number;
				cost: number;
			} >;
			models: Array< {
				name: string;
				request_count: number;
				cost: number;
			} >;
		};
	};
	'ai.get_ai_work': {
		method: 'GET';
		input: {
			article_id: number;
		};
		output: {
			kind: string;
			status: 'none' | 'working' | 'failed' | 'finished';
			problem: string;
			steps: Array< {
				label: string;
				is_done: boolean;
			} >;
			sources: Array< {
				title: string;
				url: string;
				is_readable: boolean;
			} >;
			claims: Array< {
				number: number;
				text: string;
				reason: string;
				is_confirmed: boolean;
			} >;
			changes: Array< {
				id: number;
				label: string;
				fields: Array< string >;
				is_automatic: boolean;
				created_at: string;
			} >;
		};
	};
	'ai.get_archive_repair': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			article_count: number;
			cost: number | null;
			is_running: boolean;
			left_count: number;
		};
	};
	'ai.improve_text': {
		method: 'POST';
		input: {
			article_id: number;
			text: string;
			change:
				| 'correct'
				| 'shorter'
				| 'longer'
				| 'simpler'
				| 'house_style'
				| 'own';
			instruction?: string;
		};
		output: {
			text: string;
		};
	};
	'ai.list_ai_providers': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			providers: Array< {
				key: string;
				label: string;
				fields: Array< {
					name: string;
					label: string;
					help: string;
					is_secret: boolean;
					is_required: boolean;
					value: string;
				} >;
				quick_model: string;
				strong_model: string;
				can_search_web: boolean;
				can_transcribe: boolean;
				can_use_tools: boolean;
				has_known_price: boolean;
				is_connected: boolean;
				is_working: boolean;
			} >;
			tasks: Array< {
				key: string;
				label: string;
				automatic_text: string;
				level: string;
				is_strong: boolean;
			} >;
		};
	};
	'ai.list_change_requests': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			items: Array< {
				id: number;
				origin: string;
				origin_name: string;
				action: string;
				label: string;
				is_serious: boolean;
				preview: Array< {
					name: string;
					value: string;
				} >;
				reason: string;
				status:
					| 'waiting'
					| 'working'
					| 'done'
					| 'failed'
					| 'rejected'
					| 'expired';
				result: string;
				created_at: string;
				expires_at: string;
			} >;
		};
	};
	'ai.prepare_article': {
		method: 'POST';
		input: {
			article_id: number;
			task?: 'preparation' | 'seo_repair';
		};
		output: {
			values: {
				main_section_id?: number;
				topic_ids?: Array< number >;
				slug?: string;
				search_title?: string;
				search_description?: string;
				front_headline?: string;
				social_headline?: string;
				push_text?: string;
				ad_mode?: 'own_only';
				main_image_id?: number;
				photo_descriptions?: Array< {
					attachment_id: number;
					text: string;
				} >;
				key_points?: Array< string >;
				links?: Array< {
					article_id: number;
					words: string;
				} >;
			};
			new_topics: Array< string >;
			photo_words: string;
			photos: Array< {
				id: number;
				title: string;
				preview_url: string;
			} >;
			sensitive_reason: string;
			section_name: string;
			topic_names: Array< string >;
			link_titles: Array< string >;
		};
	};
	'ai.reject_change_request': {
		method: 'POST';
		input: {
			change_id: number;
		};
		output: {
			id: number;
			origin: string;
			origin_name: string;
			action: string;
			label: string;
			is_serious: boolean;
			preview: Array< {
				name: string;
				value: string;
			} >;
			reason: string;
			status:
				| 'waiting'
				| 'working'
				| 'done'
				| 'failed'
				| 'rejected'
				| 'expired';
			result: string;
			created_at: string;
			expires_at: string;
		};
	};
	'ai.start_archive_repair': {
		method: 'POST';
		input: {
			most_articles: number;
		};
		output: {
			article_count: number;
			cost: number | null;
			is_running: boolean;
			left_count: number;
		};
	};
	'ai.stop_archive_repair': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			article_count: number;
			cost: number | null;
			is_running: boolean;
			left_count: number;
		};
	};
	'ai.suggest_headlines': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			headlines: Array< string >;
		};
	};
	'ai.suggest_quotes': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			quotes: Array< {
				text: string;
				name: string;
				role: string;
			} >;
		};
	};
	'ai.summarize_article': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			summary: string;
			key_points: Array< string >;
		};
	};
	'ai.test_ai_provider': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			is_working: boolean;
		};
	};
	'ai.transcribe_media': {
		method: 'POST';
		input: {
			attachment_id: number;
		};
		output: {
			text: string;
		};
	};
	'ai.translate_article': {
		method: 'POST';
		input: {
			article_id: number;
			language: string;
		};
		output: {
			article_id: number;
		};
	};
	'ai.undo_ai_change': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			change_id: number;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'ai.write_article': {
		method: 'POST';
		input: {
			topic: string;
			instruction?: string;
			material?: string;
			sources?: Array< string >;
			file_ids?: Array< number >;
			section_id?: number;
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
			length?: number;
			language?: string;
			is_web_search_allowed?: boolean;
		};
		output: {
			article_id: number;
		};
	};
	'ai.write_newsletter_text': {
		method: 'POST';
		input: {
			article_ids?: Array< number >;
		};
		output: {
			subject: string;
			introduction: string;
		};
	};
	'ai.write_social_texts': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			social_headline: string;
			facebook: string;
			x: string;
			push_text: string;
			newsletter: string;
		};
	};
	'ai.write_standfirst': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			standfirst: string;
		};
	};
	'analytics.get_article_report': {
		method: 'GET';
		input: {
			article_id: number;
			from: string;
			until: string;
		};
		output: {
			headline: string;
			published_at: string | null;
			is_counting: boolean;
			is_estimate: boolean;
			total: {
				key: string;
				label: string;
				views: number;
				visits: number;
				average_seconds: number;
				average_depth: number;
				phone_percent: number;
			};
			days: Array< {
				key: string;
				label: string;
				views: number;
				visits: number;
				average_seconds: number;
				average_depth: number;
				phone_percent: number;
			} >;
			sources: Array< {
				key: string;
				label: string;
				views: number;
			} >;
		};
	};
	'analytics.get_newsroom_overview': {
		method: 'GET';
		input: {
			from: string;
			until: string;
		};
		output: {
			is_counting: boolean;
			is_estimate: boolean;
			now: number;
			total: {
				key: string;
				label: string;
				views: number;
				visits: number;
				average_seconds: number;
				average_depth: number;
				phone_percent: number;
			};
			before: {
				key: string;
				label: string;
				views: number;
				visits: number;
				average_seconds: number;
				average_depth: number;
				phone_percent: number;
			};
			days: Array< {
				key: string;
				label: string;
				views: number;
				visits: number;
				average_seconds: number;
				average_depth: number;
				phone_percent: number;
			} >;
			articles: Array< {
				key: string;
				label: string;
				views: number;
				visits: number;
				average_seconds: number;
				average_depth: number;
				phone_percent: number;
			} >;
			sections: Array< {
				key: string;
				label: string;
				views: number;
				visits: number;
				average_seconds: number;
				average_depth: number;
				phone_percent: number;
			} >;
			formats: Array< {
				key: string;
				label: string;
				views: number;
				visits: number;
				average_seconds: number;
				average_depth: number;
				phone_percent: number;
			} >;
			authors: Array< {
				key: string;
				label: string;
				views: number;
				visits: number;
				average_seconds: number;
				average_depth: number;
				phone_percent: number;
			} >;
			sources: Array< {
				key: string;
				label: string;
				views: number;
			} >;
			terms: Array< {
				term: string;
				searches: number;
			} >;
		};
	};
	'analytics.get_production_report': {
		method: 'GET';
		input: {
			from: string;
			until: string;
		};
		output: {
			articles: number;
			words: number;
			corrections: number;
			retractions: number;
			has_assignments: boolean;
			assigned: number;
			average_minutes: number;
			with_deadline: number;
			late: number;
			days: Array< {
				key: string;
				label: string;
				articles: number;
				words: number;
			} >;
			sections: Array< {
				key: string;
				label: string;
				articles: number;
				words: number;
			} >;
			desks: Array< {
				key: string;
				label: string;
				articles: number;
				words: number;
			} >;
			people: Array< {
				key: string;
				label: string;
				articles: number;
				words: number;
			} >;
		};
	};
	'analytics.list_most_read': {
		method: 'GET';
		input: {
			period?: 'hour' | 'day' | 'week';
			section_id?: number;
			limit?: number;
		};
		output: {
			is_counting: boolean;
			articles: Array< {
				id: number;
				headline: string;
				url: string;
				views: number;
			} >;
		};
	};
	'api.create_api_key': {
		method: 'POST';
		input: {
			name: string;
			permissions: Array< string >;
			section_ids?: Array< number >;
			allowed_addresses?: Array< string >;
			expires_at?: string | null;
		};
		output: {
			id: number;
			name: string;
			key_hint: string;
			owner_name: string;
			permissions: Array< string >;
			section_ids: Array< number >;
			allowed_addresses: Array< string >;
			state: 'active' | 'expired' | 'revoked';
			expires_at: string;
			last_used_at: string;
			created_at: string;
			secret: string;
		};
	};
	'api.create_webhook': {
		method: 'POST';
		input: {
			name: string;
			url: string;
			events: Array< string >;
			status?: 'active' | 'paused';
		};
		output: {
			id: number;
			version: number;
			name: string;
			url: string;
			events: Array< string >;
			status: 'active' | 'paused';
			failure_count: number;
			last_code: number;
			last_sent_at: string;
			secret: string;
		};
	};
	'api.delete_webhook': {
		method: 'POST';
		input: {
			webhook_id: number;
		};
		output: {
			webhook_id: number;
		};
	};
	'api.list_api_actions': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			items: Array< {
				name: string;
				label: string;
				description: string;
				module: string;
				method: string;
				path: string;
				permission: string;
				input: string;
				output: string;
			} >;
		};
	};
	'api.list_api_keys': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			keys: Array< {
				id: number;
				name: string;
				key_hint: string;
				owner_name: string;
				permissions: Array< string >;
				section_ids: Array< number >;
				allowed_addresses: Array< string >;
				state: 'active' | 'expired' | 'revoked';
				expires_at: string;
				last_used_at: string;
				created_at: string;
			} >;
			permissions: Array< {
				key: string;
				label: string;
			} >;
			address: string;
		};
	};
	'api.list_webhook_deliveries': {
		method: 'GET';
		input: {
			filter?: {
				webhook_id?: number;
				status?: 'waiting' | 'done' | 'failed';
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id: number;
				webhook_id: number;
				event: string;
				status: 'waiting' | 'done' | 'failed';
				attempt_count: number;
				response_code: number;
				problem: string;
				message: string;
				next_try_at: string;
				created_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'api.list_webhooks': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			webhooks: Array< {
				id: number;
				version: number;
				name: string;
				url: string;
				events: Array< string >;
				status: 'active' | 'paused';
				failure_count: number;
				last_code: number;
				last_sent_at: string;
			} >;
			events: Array< {
				key: string;
				label: string;
			} >;
		};
	};
	'api.renew_webhook_secret': {
		method: 'POST';
		input: {
			webhook_id: number;
		};
		output: {
			secret: string;
		};
	};
	'api.resend_webhook_delivery': {
		method: 'POST';
		input: {
			delivery_id: number;
		};
		output: {
			delivery_id: number;
		};
	};
	'api.revoke_api_key': {
		method: 'POST';
		input: {
			key_id: number;
		};
		output: {
			id: number;
			name: string;
			key_hint: string;
			owner_name: string;
			permissions: Array< string >;
			section_ids: Array< number >;
			allowed_addresses: Array< string >;
			state: 'active' | 'expired' | 'revoked';
			expires_at: string;
			last_used_at: string;
			created_at: string;
		};
	};
	'api.test_webhook': {
		method: 'POST';
		input: {
			webhook_id: number;
		};
		output: {
			is_ok: boolean;
			code: number;
			problem: string;
		};
	};
	'api.update_webhook': {
		method: 'POST';
		input: {
			webhook_id: number;
			version: number;
			name?: string;
			url?: string;
			events?: Array< string >;
			status?: 'active' | 'paused';
		};
		output: {
			id: number;
			version: number;
			name: string;
			url: string;
			events: Array< string >;
			status: 'active' | 'paused';
			failure_count: number;
			last_code: number;
			last_sent_at: string;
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
			sponsor_id?: number;
			ad_mode?: 'all' | 'own_only' | 'none';
			has_paid_links?: boolean;
			lead_media?: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids?: Array< number >;
			place_name?: string;
			kicker?: string;
			dateline?: string;
			language?: string;
			source_name?: string;
			front_headline?: string;
			social_headline?: string;
			label?: string;
			push_mode?: 'auto' | 'off';
			push_text?: string;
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
			sponsor_id?: number;
			ad_mode?: 'all' | 'own_only' | 'none';
			has_paid_links?: boolean;
			lead_media?: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids?: Array< number >;
			place_name?: string;
			kicker?: string;
			dateline?: string;
			language?: string;
			source_name?: string;
			front_headline?: string;
			social_headline?: string;
			label?: string;
			push_mode?: 'auto' | 'off';
			push_text?: string;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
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
			pages: Array< {
				key: string;
				base: string;
				url: string;
				conflict: string;
				suggestion: string;
			} >;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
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
				is_own?: boolean;
				needs_edit?: boolean;
				has_deadline?: boolean;
				is_late?: boolean;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.publish_article': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
			first_published_at?: string;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.publish_breaking_news': {
		method: 'POST';
		input: {
			headline: string;
			text: string;
			main_section_id?: number;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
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
			pages: Array< {
				key: string;
				base: string;
				url: string;
				conflict: string;
				suggestion: string;
			} >;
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
			sponsor_id?: number;
			ad_mode?: 'all' | 'own_only' | 'none';
			has_paid_links?: boolean;
			lead_media?: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids?: Array< number >;
			place_name?: string;
			kicker?: string;
			dateline?: string;
			language?: string;
			source_name?: string;
			front_headline?: string;
			social_headline?: string;
			label?: string;
			push_mode?: 'auto' | 'off';
			push_text?: string;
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
			sponsor_id: number;
			ad_mode: 'all' | 'own_only' | 'none';
			has_paid_links: boolean;
			lead_media: {
				kind?: 'video' | 'audio' | 'gallery';
				url?: string;
				attachment_id?: number;
				attachment_ids?: Array< number >;
				caption?: string;
				credit?: string;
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
				excerpt_rule?: '' | 'short' | 'none';
			};
			related_ids: Array< number >;
			place_name: string;
			kicker: string;
			dateline: string;
			language: string;
			source_name: string;
			front_headline: string;
			social_headline: string;
			label: string;
			push_mode: 'auto' | 'off';
			push_text: string;
			ai_use: 'none' | 'assisted' | 'written';
		};
	};
	'articles.update_page_address': {
		method: 'POST';
		input: {
			page: 'newsroom' | 'account';
			base: string;
		};
		output: {
			style: string;
			styles: Array< {
				key: string;
				example: string;
			} >;
			article_count: number;
			pages: Array< {
				key: string;
				base: string;
				url: string;
				conflict: string;
				suggestion: string;
			} >;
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
			photographer_answer: string;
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
			photographer_answer: string;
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
			photographer_answer: string;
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
			photographer_answer: string;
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
			photographer_answer: string;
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
			photographer_answer: string;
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
			photographer_answer: string;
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
				photographer_answer: string;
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
			photographer_answer: string;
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
			photographer_answer: string;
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
			desk_id?: number;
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
			desk_id: number;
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
			desk_id: number;
			links: Record< string, string >;
			is_public: boolean;
			article_count: number;
			version: number;
		};
	};
	'authors.get_old_authors': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			state: 'none' | 'running' | 'done';
			author_count: number;
			article_count: number;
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
				desk_id: number;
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
			desk_id: number;
			links: Record< string, string >;
			is_public: boolean;
			article_count: number;
			version: number;
		};
	};
	'authors.take_over_old_authors': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			state: 'none' | 'running' | 'done';
			author_count: number;
			article_count: number;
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
			desk_id?: number;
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
			desk_id: number;
			links: Record< string, string >;
			is_public: boolean;
			article_count: number;
			version: number;
		};
	};
	'automations.create_automation': {
		method: 'POST';
		input: {
			name: string;
			event?: string;
			schedule?: {
				days?: 'every_day' | 'weekdays' | 'once_a_week';
				weekday?: number;
				time?: string;
			};
			conditions?: Array< {
				field:
					| 'section'
					| 'topic'
					| 'author'
					| 'format'
					| 'language'
					| 'is_breaking'
					| 'is_written_by_ai'
					| 'stage';
				values: Array< string >;
			} >;
			steps: Array< {
				step: string;
				settings: Array< {
					name: string;
					value?: string;
				} >;
			} >;
			is_active?: boolean;
		};
		output: {
			id: number;
			version: number;
			name: string;
			event: string;
			schedule: {
				days?: 'every_day' | 'weekdays' | 'once_a_week';
				weekday?: number;
				time?: string;
			};
			conditions: Array< {
				field:
					| 'section'
					| 'topic'
					| 'author'
					| 'format'
					| 'language'
					| 'is_breaking'
					| 'is_written_by_ai'
					| 'stage';
				values: Array< string >;
			} >;
			steps: Array< {
				step: string;
				settings: Array< {
					name: string;
					value: string;
				} >;
			} >;
			is_active: boolean;
			owner_name: string;
			next_run_at: string;
			pause_reason: string;
		};
	};
	'automations.delete_automation': {
		method: 'POST';
		input: {
			automation_id: number;
		};
		output: {
			is_deleted: boolean;
		};
	};
	'automations.list_automation_runs': {
		method: 'GET';
		input: {
			filter?: {
				automation_id?: number;
				status?: 'waiting' | 'running' | 'done' | 'skipped' | 'failed';
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				automation_id: number;
				name: string;
				article_id: number;
				headline: string;
				status: string;
				created_at: string;
				results: Array< {
					label: string;
					status: string;
					message: string;
				} >;
			} >;
			next_cursor: string | null;
		};
	};
	'automations.list_automations': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			automations: Array< {
				id: number;
				version: number;
				name: string;
				event: string;
				schedule: {
					days?: 'every_day' | 'weekdays' | 'once_a_week';
					weekday?: number;
					time?: string;
				};
				conditions: Array< {
					field:
						| 'section'
						| 'topic'
						| 'author'
						| 'format'
						| 'language'
						| 'is_breaking'
						| 'is_written_by_ai'
						| 'stage';
					values: Array< string >;
				} >;
				steps: Array< {
					step: string;
					settings: Array< {
						name: string;
						value: string;
					} >;
				} >;
				is_active: boolean;
				owner_name: string;
				next_run_at: string;
				pause_reason: string;
			} >;
			people: Array< {
				id: number;
				name: string;
			} >;
			events: Array< {
				event: string;
				label: string;
				has_article: boolean;
			} >;
			steps: Array< {
				step: string;
				label: string;
				needs_article: boolean;
				fields: Array< {
					name: string;
					label: string;
					kind: 'text' | 'long_text' | 'choice' | 'person' | 'people';
					help: string;
					is_required: boolean;
					choices: Array< {
						value: string;
						label: string;
					} >;
				} >;
			} >;
		};
	};
	'automations.retry_automation_run': {
		method: 'POST';
		input: {
			run_id: number;
		};
		output: {
			is_waiting: boolean;
		};
	};
	'automations.test_automation': {
		method: 'GET';
		input: {
			automation_id: number;
			article_id?: number;
		};
		output: {
			is_met: boolean;
			steps: Array< {
				label: string;
				problem: string;
				settings: Array< {
					label: string;
					value: string;
				} >;
			} >;
		};
	};
	'automations.update_automation': {
		method: 'POST';
		input: {
			automation_id: number;
			version: number;
			name?: string;
			event?: string;
			schedule?: {
				days?: 'every_day' | 'weekdays' | 'once_a_week';
				weekday?: number;
				time?: string;
			};
			conditions?: Array< {
				field:
					| 'section'
					| 'topic'
					| 'author'
					| 'format'
					| 'language'
					| 'is_breaking'
					| 'is_written_by_ai'
					| 'stage';
				values: Array< string >;
			} >;
			steps?: Array< {
				step: string;
				settings: Array< {
					name: string;
					value?: string;
				} >;
			} >;
			is_active?: boolean;
		};
		output: {
			id: number;
			version: number;
			name: string;
			event: string;
			schedule: {
				days?: 'every_day' | 'weekdays' | 'once_a_week';
				weekday?: number;
				time?: string;
			};
			conditions: Array< {
				field:
					| 'section'
					| 'topic'
					| 'author'
					| 'format'
					| 'language'
					| 'is_breaking'
					| 'is_written_by_ai'
					| 'stage';
				values: Array< string >;
			} >;
			steps: Array< {
				step: string;
				settings: Array< {
					name: string;
					value: string;
				} >;
			} >;
			is_active: boolean;
			owner_name: string;
			next_run_at: string;
			pause_reason: string;
		};
	};
	'classifieds.approve_classified': {
		method: 'POST';
		input: {
			classified_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			category:
				| 'jobs'
				| 'property'
				| 'tenders'
				| 'notices'
				| 'obituaries'
				| 'other';
			title: string;
			body: string;
			contact: string;
			price_text: string;
			status: 'waiting' | 'published' | 'ended';
			starts_on: string;
			ends_on: string;
			is_sent_in: boolean;
			url: string;
			created_at: string;
		};
	};
	'classifieds.create_classified': {
		method: 'POST';
		input: {
			category:
				| 'jobs'
				| 'property'
				| 'tenders'
				| 'notices'
				| 'obituaries'
				| 'other';
			title: string;
			body: string;
			contact: string;
			price_text?: string;
			starts_on?: string;
			ends_on?: string;
		};
		output: {
			id: number;
			version: number;
			category:
				| 'jobs'
				| 'property'
				| 'tenders'
				| 'notices'
				| 'obituaries'
				| 'other';
			title: string;
			body: string;
			contact: string;
			price_text: string;
			status: 'waiting' | 'published' | 'ended';
			starts_on: string;
			ends_on: string;
			is_sent_in: boolean;
			url: string;
			created_at: string;
		};
	};
	'classifieds.end_classified': {
		method: 'POST';
		input: {
			classified_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			category:
				| 'jobs'
				| 'property'
				| 'tenders'
				| 'notices'
				| 'obituaries'
				| 'other';
			title: string;
			body: string;
			contact: string;
			price_text: string;
			status: 'waiting' | 'published' | 'ended';
			starts_on: string;
			ends_on: string;
			is_sent_in: boolean;
			url: string;
			created_at: string;
		};
	};
	'classifieds.list_classifieds': {
		method: 'GET';
		input: {
			filter?: {
				status?: 'waiting' | 'published' | 'ended';
				category?:
					| 'jobs'
					| 'property'
					| 'tenders'
					| 'notices'
					| 'obituaries'
					| 'other';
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
				category:
					| 'jobs'
					| 'property'
					| 'tenders'
					| 'notices'
					| 'obituaries'
					| 'other';
				title: string;
				body: string;
				contact: string;
				price_text: string;
				status: 'waiting' | 'published' | 'ended';
				starts_on: string;
				ends_on: string;
				is_sent_in: boolean;
				url: string;
				created_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'classifieds.submit_classified': {
		method: 'POST';
		input: {
			category:
				| 'jobs'
				| 'property'
				| 'tenders'
				| 'notices'
				| 'obituaries'
				| 'other';
			title: string;
			body: string;
			contact: string;
			price_text?: string;
			form_token: string;
			fax_number?: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'classifieds.update_classified': {
		method: 'POST';
		input: {
			classified_id: number;
			version: number;
			category?:
				| 'jobs'
				| 'property'
				| 'tenders'
				| 'notices'
				| 'obituaries'
				| 'other';
			title?: string;
			body?: string;
			contact?: string;
			price_text?: string;
			starts_on?: string;
			ends_on?: string;
		};
		output: {
			id: number;
			version: number;
			category:
				| 'jobs'
				| 'property'
				| 'tenders'
				| 'notices'
				| 'obituaries'
				| 'other';
			title: string;
			body: string;
			contact: string;
			price_text: string;
			status: 'waiting' | 'published' | 'ended';
			starts_on: string;
			ends_on: string;
			is_sent_in: boolean;
			url: string;
			created_at: string;
		};
	};
	'comments.approve_comment': {
		method: 'POST';
		input: {
			comment_id: number;
		};
		output: {
			id: number;
			state: string;
			text: string;
			author_name: string;
			author_email: string;
			is_reader: boolean;
			created_at: string;
			article_id: number;
			headline: string;
			url: string;
			answers_to: string;
			is_highlighted: boolean;
		};
	};
	'comments.edit_comment': {
		method: 'POST';
		input: {
			comment_id: number;
			text: string;
		};
		output: {
			id: number;
			state: string;
			text: string;
			author_name: string;
			author_email: string;
			is_reader: boolean;
			created_at: string;
			article_id: number;
			headline: string;
			url: string;
			answers_to: string;
			is_highlighted: boolean;
		};
	};
	'comments.get_comment_rules': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			is_open_at_first: boolean;
			needs_account: boolean;
			all_wait: boolean;
			first_one_waits: boolean;
			most_links: number;
			closes_after_days: number;
			waiting_words: string;
			blocked_words: string;
		};
	};
	'comments.highlight_comment': {
		method: 'POST';
		input: {
			comment_id: number;
			is_highlighted: boolean;
		};
		output: {
			id: number;
			state: string;
			text: string;
			author_name: string;
			author_email: string;
			is_reader: boolean;
			created_at: string;
			article_id: number;
			headline: string;
			url: string;
			answers_to: string;
			is_highlighted: boolean;
		};
	};
	'comments.list_comments': {
		method: 'GET';
		input: {
			filter?: {
				state?: 'waiting' | 'approved' | 'spam' | 'trash';
				article_id?: number;
				search?: string;
			};
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				state: string;
				text: string;
				author_name: string;
				author_email: string;
				is_reader: boolean;
				created_at: string;
				article_id: number;
				headline: string;
				url: string;
				answers_to: string;
				is_highlighted: boolean;
			} >;
			next_cursor: string | null;
		};
	};
	'comments.mark_comment_as_spam': {
		method: 'POST';
		input: {
			comment_id: number;
		};
		output: {
			id: number;
			state: string;
			text: string;
			author_name: string;
			author_email: string;
			is_reader: boolean;
			created_at: string;
			article_id: number;
			headline: string;
			url: string;
			answers_to: string;
			is_highlighted: boolean;
		};
	};
	'comments.reply_to_comment': {
		method: 'POST';
		input: {
			comment_id: number;
			text: string;
		};
		output: {
			id: number;
			state: string;
			text: string;
			author_name: string;
			author_email: string;
			is_reader: boolean;
			created_at: string;
			article_id: number;
			headline: string;
			url: string;
			answers_to: string;
			is_highlighted: boolean;
		};
	};
	'comments.trash_comment': {
		method: 'POST';
		input: {
			comment_id: number;
		};
		output: {
			id: number;
			state: string;
			text: string;
			author_name: string;
			author_email: string;
			is_reader: boolean;
			created_at: string;
			article_id: number;
			headline: string;
			url: string;
			answers_to: string;
			is_highlighted: boolean;
		};
	};
	'comments.update_comment_rules': {
		method: 'POST';
		input: {
			is_open_at_first: boolean;
			needs_account: boolean;
			all_wait: boolean;
			first_one_waits: boolean;
			most_links: number;
			closes_after_days: number;
			waiting_words?: string;
			blocked_words?: string;
		};
		output: {
			is_open_at_first: boolean;
			needs_account: boolean;
			all_wait: boolean;
			first_one_waits: boolean;
			most_links: number;
			closes_after_days: number;
			waiting_words: string;
			blocked_words: string;
		};
	};
	'content_import.accept_imported_item': {
		method: 'POST';
		input: {
			item_id: number;
		};
		output: {
			id: number;
			version: number;
			source_id: number;
			title: string;
			original_url: string;
			article_id: number;
			article_url: string;
			status:
				| 'received'
				| 'working'
				| 'writing'
				| 'draft'
				| 'idea'
				| 'waiting'
				| 'published'
				| 'skipped';
			wait_reason: string;
			created_at: string;
		};
	};
	'content_import.create_import_source': {
		method: 'POST';
		input: {
			source_type: 'app' | 'feed' | 'api' | 'file';
			name: string;
			url?: string;
			secret?: string;
			rules?: {
				section_id?: number;
				author_profile_id?: number;
				needed_words?: Array< string >;
				refused_words?: Array< string >;
				accepts_updates?: boolean;
				image_licence?:
					| ''
					| 'own'
					| 'agency'
					| 'permission'
					| 'press_photo'
					| 'creative_commons'
					| 'public_domain';
				label?: string;
				text_length?: 'full' | 'short';
				ai_step?:
					'none' | 'topics' | 'translation' | 'summary' | 'article';
				ai_instruction?: string;
				list_path?: string;
				paths?: {
					external_id?: string;
					headline?: string;
					body?: string;
					standfirst?: string;
					section?: string;
					topics?: string;
					original_url?: string;
					published_at?: string;
					image_url?: string;
					image_credit?: string;
				};
			};
			rights?: 'own' | 'licensed' | 'facts_only';
			result_mode?: 'draft' | 'approval' | 'publish';
			is_indexed_before_review?: boolean;
			hourly_limit?: number;
			daily_limit?: number;
			minutes_between?: number;
			status?: 'active' | 'paused';
		};
		output: {
			id: number;
			version: number;
			source_type: 'app' | 'feed' | 'api' | 'file';
			name: string;
			url: string;
			rules: {
				section_id?: number;
				author_profile_id?: number;
				needed_words?: Array< string >;
				refused_words?: Array< string >;
				accepts_updates?: boolean;
				image_licence?:
					| ''
					| 'own'
					| 'agency'
					| 'permission'
					| 'press_photo'
					| 'creative_commons'
					| 'public_domain';
				label?: string;
				text_length?: 'full' | 'short';
				ai_step?:
					'none' | 'topics' | 'translation' | 'summary' | 'article';
				ai_instruction?: string;
				list_path?: string;
				paths?: {
					external_id?: string;
					headline?: string;
					body?: string;
					standfirst?: string;
					section?: string;
					topics?: string;
					original_url?: string;
					published_at?: string;
					image_url?: string;
					image_credit?: string;
				};
			};
			rights: 'own' | 'licensed' | 'facts_only';
			result_mode: 'draft' | 'approval' | 'publish';
			is_indexed_before_review: boolean;
			hourly_limit: number;
			daily_limit: number;
			minutes_between: number;
			status: 'active' | 'paused';
			has_secret: boolean;
			is_trusted: boolean;
			trusted_by_name: string;
			last_run_at: string;
			next_run_at: string;
			last_problem: string;
			waiting_count: number;
			key: string;
		};
	};
	'content_import.delete_import_source': {
		method: 'POST';
		input: {
			source_id: number;
		};
		output: {
			source_id: number;
		};
	};
	'content_import.get_submitted_item': {
		method: 'GET';
		input: {
			item_id: number;
		};
		output: {
			id: number;
			version: number;
			source_id: number;
			title: string;
			original_url: string;
			article_id: number;
			article_url: string;
			status:
				| 'received'
				| 'working'
				| 'writing'
				| 'draft'
				| 'idea'
				| 'waiting'
				| 'published'
				| 'skipped';
			wait_reason: string;
			created_at: string;
		};
	};
	'content_import.list_import_sources': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			sources: Array< {
				id: number;
				version: number;
				source_type: 'app' | 'feed' | 'api' | 'file';
				name: string;
				url: string;
				rules: {
					section_id?: number;
					author_profile_id?: number;
					needed_words?: Array< string >;
					refused_words?: Array< string >;
					accepts_updates?: boolean;
					image_licence?:
						| ''
						| 'own'
						| 'agency'
						| 'permission'
						| 'press_photo'
						| 'creative_commons'
						| 'public_domain';
					label?: string;
					text_length?: 'full' | 'short';
					ai_step?:
						| 'none'
						| 'topics'
						| 'translation'
						| 'summary'
						| 'article';
					ai_instruction?: string;
					list_path?: string;
					paths?: {
						external_id?: string;
						headline?: string;
						body?: string;
						standfirst?: string;
						section?: string;
						topics?: string;
						original_url?: string;
						published_at?: string;
						image_url?: string;
						image_credit?: string;
					};
				};
				rights: 'own' | 'licensed' | 'facts_only';
				result_mode: 'draft' | 'approval' | 'publish';
				is_indexed_before_review: boolean;
				hourly_limit: number;
				daily_limit: number;
				minutes_between: number;
				status: 'active' | 'paused';
				has_secret: boolean;
				is_trusted: boolean;
				trusted_by_name: string;
				last_run_at: string;
				next_run_at: string;
				last_problem: string;
				waiting_count: number;
			} >;
		};
	};
	'content_import.list_imported_items': {
		method: 'GET';
		input: {
			filter?: {
				source_id?: number;
				status?:
					| 'received'
					| 'working'
					| 'writing'
					| 'draft'
					| 'idea'
					| 'waiting'
					| 'published'
					| 'skipped';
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
				source_id: number;
				title: string;
				original_url: string;
				article_id: number;
				article_url: string;
				status:
					| 'received'
					| 'working'
					| 'writing'
					| 'draft'
					| 'idea'
					| 'waiting'
					| 'published'
					| 'skipped';
				wait_reason: string;
				created_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'content_import.run_import_source': {
		method: 'POST';
		input: {
			source_id: number;
		};
		output: {
			new_count: number;
			problem: string;
		};
	};
	'content_import.skip_imported_item': {
		method: 'POST';
		input: {
			item_id: number;
		};
		output: {
			id: number;
			version: number;
			source_id: number;
			title: string;
			original_url: string;
			article_id: number;
			article_url: string;
			status:
				| 'received'
				| 'working'
				| 'writing'
				| 'draft'
				| 'idea'
				| 'waiting'
				| 'published'
				| 'skipped';
			wait_reason: string;
			created_at: string;
		};
	};
	'content_import.stop_automatic_publishing': {
		method: 'POST';
		input: {
			source_id?: number;
		};
		output: {
			stopped_count: number;
		};
	};
	'content_import.submit_item': {
		method: 'POST';
		input: {
			source_id?: number;
			external_id: string;
			headline?: string;
			body?: string;
			material?: string;
			instruction?: string;
			language?: string;
			standfirst?: string;
			section?: string | number;
			topics?: Array< string >;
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
			author_name?: string;
			original_url?: string;
			published_at?: string;
			image_url?: string;
			image_credit?: string;
			image_licence?:
				| ''
				| 'own'
				| 'agency'
				| 'permission'
				| 'press_photo'
				| 'creative_commons'
				| 'public_domain';
			source_urls?: Array< string >;
			is_ai_written?: boolean;
		};
		output: {
			id: number;
			version: number;
			source_id: number;
			title: string;
			original_url: string;
			article_id: number;
			article_url: string;
			status:
				| 'received'
				| 'working'
				| 'writing'
				| 'draft'
				| 'idea'
				| 'waiting'
				| 'published'
				| 'skipped';
			wait_reason: string;
			created_at: string;
		};
	};
	'content_import.trust_import_source': {
		method: 'POST';
		input: {
			source_id: number;
			version: number;
			is_trusted?: boolean;
		};
		output: {
			id: number;
			version: number;
			source_type: 'app' | 'feed' | 'api' | 'file';
			name: string;
			url: string;
			rules: {
				section_id?: number;
				author_profile_id?: number;
				needed_words?: Array< string >;
				refused_words?: Array< string >;
				accepts_updates?: boolean;
				image_licence?:
					| ''
					| 'own'
					| 'agency'
					| 'permission'
					| 'press_photo'
					| 'creative_commons'
					| 'public_domain';
				label?: string;
				text_length?: 'full' | 'short';
				ai_step?:
					'none' | 'topics' | 'translation' | 'summary' | 'article';
				ai_instruction?: string;
				list_path?: string;
				paths?: {
					external_id?: string;
					headline?: string;
					body?: string;
					standfirst?: string;
					section?: string;
					topics?: string;
					original_url?: string;
					published_at?: string;
					image_url?: string;
					image_credit?: string;
				};
			};
			rights: 'own' | 'licensed' | 'facts_only';
			result_mode: 'draft' | 'approval' | 'publish';
			is_indexed_before_review: boolean;
			hourly_limit: number;
			daily_limit: number;
			minutes_between: number;
			status: 'active' | 'paused';
			has_secret: boolean;
			is_trusted: boolean;
			trusted_by_name: string;
			last_run_at: string;
			next_run_at: string;
			last_problem: string;
			waiting_count: number;
		};
	};
	'content_import.update_import_source': {
		method: 'POST';
		input: {
			source_id: number;
			version: number;
			name?: string;
			url?: string;
			secret?: string;
			rules?: {
				section_id?: number;
				author_profile_id?: number;
				needed_words?: Array< string >;
				refused_words?: Array< string >;
				accepts_updates?: boolean;
				image_licence?:
					| ''
					| 'own'
					| 'agency'
					| 'permission'
					| 'press_photo'
					| 'creative_commons'
					| 'public_domain';
				label?: string;
				text_length?: 'full' | 'short';
				ai_step?:
					'none' | 'topics' | 'translation' | 'summary' | 'article';
				ai_instruction?: string;
				list_path?: string;
				paths?: {
					external_id?: string;
					headline?: string;
					body?: string;
					standfirst?: string;
					section?: string;
					topics?: string;
					original_url?: string;
					published_at?: string;
					image_url?: string;
					image_credit?: string;
				};
			};
			rights?: 'own' | 'licensed' | 'facts_only';
			result_mode?: 'draft' | 'approval' | 'publish';
			is_indexed_before_review?: boolean;
			hourly_limit?: number;
			daily_limit?: number;
			minutes_between?: number;
			status?: 'active' | 'paused';
		};
		output: {
			id: number;
			version: number;
			source_type: 'app' | 'feed' | 'api' | 'file';
			name: string;
			url: string;
			rules: {
				section_id?: number;
				author_profile_id?: number;
				needed_words?: Array< string >;
				refused_words?: Array< string >;
				accepts_updates?: boolean;
				image_licence?:
					| ''
					| 'own'
					| 'agency'
					| 'permission'
					| 'press_photo'
					| 'creative_commons'
					| 'public_domain';
				label?: string;
				text_length?: 'full' | 'short';
				ai_step?:
					'none' | 'topics' | 'translation' | 'summary' | 'article';
				ai_instruction?: string;
				list_path?: string;
				paths?: {
					external_id?: string;
					headline?: string;
					body?: string;
					standfirst?: string;
					section?: string;
					topics?: string;
					original_url?: string;
					published_at?: string;
					image_url?: string;
					image_credit?: string;
				};
			};
			rights: 'own' | 'licensed' | 'facts_only';
			result_mode: 'draft' | 'approval' | 'publish';
			is_indexed_before_review: boolean;
			hourly_limit: number;
			daily_limit: number;
			minutes_between: number;
			status: 'active' | 'paused';
			has_secret: boolean;
			is_trusted: boolean;
			trusted_by_name: string;
			last_run_at: string;
			next_run_at: string;
			last_problem: string;
			waiting_count: number;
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
			timeline: Array< {
				moment: string;
				text: string;
			} >;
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
			timeline?: Array< {
				moment: string;
				text: string;
			} >;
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
			timeline: Array< {
				moment: string;
				text: string;
			} >;
			articles: Array< {
				id: number;
				headline: string;
				status: string;
			} >;
		};
	};
	'coverage.get_article_coverage': {
		method: 'GET';
		input: {
			article_id: number;
		};
		output: {
			packages: Array< {
				id: number;
				title: string;
				status: 'draft' | 'published' | 'archived';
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
			timeline: Array< {
				moment: string;
				text: string;
			} >;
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
				timeline: Array< {
					moment: string;
					text: string;
				} >;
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
			timeline: Array< {
				moment: string;
				text: string;
			} >;
			articles: Array< {
				id: number;
				headline: string;
				status: string;
			} >;
		};
	};
	'coverage.update_article_coverage': {
		method: 'POST';
		input: {
			article_id: number;
			coverage_ids: Array< number >;
		};
		output: {
			packages: Array< {
				id: number;
				title: string;
				status: 'draft' | 'published' | 'archived';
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
			timeline?: Array< {
				moment: string;
				text: string;
			} >;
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
			timeline: Array< {
				moment: string;
				text: string;
			} >;
			articles: Array< {
				id: number;
				headline: string;
				status: string;
			} >;
		};
	};
	'epaper.create_epaper_edition': {
		method: 'POST';
		input: {
			edition_on: string;
			edition_name?: string;
			file_id?: number;
			pages?: Array< {
				page_id?: number;
				image_id?: number;
				title?: string;
			} >;
		};
		output: {
			id: number;
			version: number;
			edition_on: string;
			edition_name: string;
			title: string;
			url: string;
			status: 'draft' | 'published';
			file_id: number;
			file_name: string;
			pdf_state: 'none' | 'waiting' | 'finished' | 'failed';
			problem: string;
			cover_url: string;
			page_count: number;
			pages: Array< {
				page_id: number;
				image_id: number;
				title: string;
				preview_url: string;
			} >;
		};
	};
	'epaper.delete_epaper_edition': {
		method: 'POST';
		input: {
			edition_id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'epaper.get_epaper_edition': {
		method: 'GET';
		input: {
			edition_id: number;
		};
		output: {
			id: number;
			version: number;
			edition_on: string;
			edition_name: string;
			title: string;
			url: string;
			status: 'draft' | 'published';
			file_id: number;
			file_name: string;
			pdf_state: 'none' | 'waiting' | 'finished' | 'failed';
			problem: string;
			cover_url: string;
			page_count: number;
			pages: Array< {
				page_id: number;
				image_id: number;
				title: string;
				preview_url: string;
			} >;
		};
	};
	'epaper.list_epaper_editions': {
		method: 'GET';
		input: {
			filter?: {
				status?: 'draft' | 'published';
			};
			sort?: '-edition_on';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id: number;
				version: number;
				edition_on: string;
				edition_name: string;
				title: string;
				url: string;
				status: 'draft' | 'published';
				file_id: number;
				file_name: string;
				pdf_state: 'none' | 'waiting' | 'finished' | 'failed';
				problem: string;
				cover_url: string;
				page_count: number;
			} >;
			next_cursor: string | null;
		};
	};
	'epaper.publish_epaper_edition': {
		method: 'POST';
		input: {
			edition_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			edition_on: string;
			edition_name: string;
			title: string;
			url: string;
			status: 'draft' | 'published';
			file_id: number;
			file_name: string;
			pdf_state: 'none' | 'waiting' | 'finished' | 'failed';
			problem: string;
			cover_url: string;
			page_count: number;
			pages: Array< {
				page_id: number;
				image_id: number;
				title: string;
				preview_url: string;
			} >;
		};
	};
	'epaper.unpublish_epaper_edition': {
		method: 'POST';
		input: {
			edition_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			edition_on: string;
			edition_name: string;
			title: string;
			url: string;
			status: 'draft' | 'published';
			file_id: number;
			file_name: string;
			pdf_state: 'none' | 'waiting' | 'finished' | 'failed';
			problem: string;
			cover_url: string;
			page_count: number;
			pages: Array< {
				page_id: number;
				image_id: number;
				title: string;
				preview_url: string;
			} >;
		};
	};
	'epaper.update_epaper_edition': {
		method: 'POST';
		input: {
			edition_id: number;
			version: number;
			edition_on?: string;
			edition_name?: string;
			file_id?: number;
			pages?: Array< {
				page_id?: number;
				image_id?: number;
				title?: string;
			} >;
		};
		output: {
			id: number;
			version: number;
			edition_on: string;
			edition_name: string;
			title: string;
			url: string;
			status: 'draft' | 'published';
			file_id: number;
			file_name: string;
			pdf_state: 'none' | 'waiting' | 'finished' | 'failed';
			problem: string;
			cover_url: string;
			page_count: number;
			pages: Array< {
				page_id: number;
				image_id: number;
				title: string;
				preview_url: string;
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
				status?:
					| 'publish'
					| 'draft'
					| 'private'
					| 'future'
					| 'pending'
					| 'trash';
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
	'front_page.restore_page': {
		method: 'POST';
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
	'image_optimization.get_image_work': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			state: 'new' | 'running' | 'paused' | 'finished';
			is_possible: boolean;
			total_count: number;
			checked_count: number;
			optimized_count: number;
			skipped_count: number;
		};
	};
	'image_optimization.pause_image_work': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			state: 'new' | 'running' | 'paused' | 'finished';
			is_possible: boolean;
			total_count: number;
			checked_count: number;
			optimized_count: number;
			skipped_count: number;
		};
	};
	'image_optimization.start_image_work': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			state: 'new' | 'running' | 'paused' | 'finished';
			is_possible: boolean;
			total_count: number;
			checked_count: number;
			optimized_count: number;
			skipped_count: number;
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
				video_url: string;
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
			video_url: string;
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
			video_url?: string;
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
			video_url: string;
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
			video_url: string;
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
			video_url?: string;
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
			video_url: string;
			author_name: string;
			is_key_moment: boolean;
			is_pinned: boolean;
			published_at: string;
			updated_at: string;
		};
	};
	'mcp.allow_app': {
		method: 'POST';
		input: {
			request_id: string;
			may_save_drafts?: boolean;
			may_publish?: boolean;
		};
		output: {
			return_url: string;
		};
	};
	'mcp.end_mcp_connection': {
		method: 'POST';
		input: {
			connection_id: number;
		};
		output: {
			is_ended: boolean;
		};
	};
	'mcp.get_app_request': {
		method: 'GET';
		input: {
			request_id: string;
		};
		output: {
			name: string;
			host: string;
			return_host: string;
			is_known_website: boolean;
			can_allow_publishing: boolean;
			refuse_url: string;
		};
	};
	'mcp.list_mcp_connections': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			connections: Array< {
				id: number;
				name: string;
				host: string;
				may_save_drafts: boolean;
				may_publish: boolean;
				created_at: string;
				last_used_at: string;
				expires_at: string;
			} >;
			address: string;
			can_connect: boolean;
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
				ids?: Array< number >;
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
				attachment_id?: number;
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
	'news_tips.assign_news_tip': {
		method: 'POST';
		input: {
			tip_id: number;
			version: number;
			user_id: number;
		};
		output: {
			id: number;
			version: number;
			subject: string;
			status: 'new' | 'open' | 'used';
			assigned_to: number;
			assigned_name: string;
			assignment_id: number;
			file_count: number;
			created_at: string;
			text: string;
			contact: string;
			files: Array< {
				name: string;
				size: number;
			} >;
		};
	};
	'news_tips.delete_news_tip': {
		method: 'POST';
		input: {
			tip_id: number;
		};
		output: {
			is_deleted: boolean;
		};
	};
	'news_tips.get_news_tip': {
		method: 'GET';
		input: {
			tip_id: number;
		};
		output: {
			id: number;
			version: number;
			subject: string;
			status: 'new' | 'open' | 'used';
			assigned_to: number;
			assigned_name: string;
			assignment_id: number;
			file_count: number;
			created_at: string;
			text: string;
			contact: string;
			files: Array< {
				name: string;
				size: number;
			} >;
		};
	};
	'news_tips.get_news_tip_file': {
		method: 'GET';
		input: {
			tip_id: number;
			number?: number;
		};
		output: {
			name: string;
			content: string;
		};
	};
	'news_tips.list_news_tips': {
		method: 'GET';
		input: {
			filter?: {
				status?: 'new' | 'open' | 'used';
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
				subject: string;
				status: 'new' | 'open' | 'used';
				assigned_to: number;
				assigned_name: string;
				assignment_id: number;
				file_count: number;
				created_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'news_tips.submit_news_tip': {
		method: 'POST';
		input: {
			subject: string;
			text: string;
			contact?: string;
			files?: Array< {
				name: string;
				content: string;
			} >;
			form_token: string;
			fax_number?: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'news_tips.turn_tip_into_assignment': {
		method: 'POST';
		input: {
			tip_id: number;
			version: number;
			title: string;
			brief?: string;
			assignee_id: number;
		};
		output: {
			id: number;
			version: number;
			subject: string;
			status: 'new' | 'open' | 'used';
			assigned_to: number;
			assigned_name: string;
			assignment_id: number;
			file_count: number;
			created_at: string;
			text: string;
			contact: string;
			files: Array< {
				name: string;
				size: number;
			} >;
		};
	};
	'newsletters.confirm_subscription': {
		method: 'POST';
		input: {
			token: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'newsletters.create_newsletter': {
		method: 'POST';
		input: {
			name: string;
			description?: string;
			design?: 'pictures' | 'headlines';
			is_scheduled?: boolean;
			schedule?: {
				days?: 'every_day' | 'weekdays' | 'once_a_week';
				weekday?: number;
				time?: string;
			};
			fill_rule?: {
				source?: 'newest' | 'most_read';
				section_ids?: Array< number >;
				count?: number;
			};
			is_automatic?: boolean;
			counts_opens?: boolean;
			is_active?: boolean;
		};
		output: {
			id: number;
			version: number;
			name: string;
			description: string;
			design: 'pictures' | 'headlines';
			is_scheduled: boolean;
			schedule: {
				days?: 'every_day' | 'weekdays' | 'once_a_week';
				weekday?: number;
				time?: string;
			};
			fill_rule: {
				source?: 'newest' | 'most_read';
				section_ids?: Array< number >;
				count?: number;
			};
			is_automatic: boolean;
			counts_opens: boolean;
			is_active: boolean;
			next_issue_at: string;
			subscriber_count: number;
		};
	};
	'newsletters.create_newsletter_issue': {
		method: 'POST';
		input: {
			newsletter_id: number;
			subject?: string;
			introduction?: string;
			article_ids?: Array< number >;
		};
		output: {
			id: number;
			version: number;
			newsletter_id: number;
			newsletter_name: string;
			subject: string;
			introduction: string;
			articles: Array< {
				id: number;
				headline: string;
			} >;
			status: 'draft' | 'scheduled' | 'sending' | 'sent' | 'stopped';
			send_at: string;
			finished_at: string;
			total_count: number;
			sent_count: number;
			failed_count: number;
			open_count: number;
			click_count: number;
			counts_opens: boolean;
			problem: string;
			url: string;
		};
	};
	'newsletters.delete_newsletter': {
		method: 'POST';
		input: {
			newsletter_id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'newsletters.delete_newsletter_issue': {
		method: 'POST';
		input: {
			issue_id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'newsletters.delete_subscriber': {
		method: 'POST';
		input: {
			subscriber_id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'newsletters.end_subscription': {
		method: 'POST';
		input: {
			token: string;
			is_everything?: boolean;
		};
		output: {
			is_done: boolean;
		};
	};
	'newsletters.export_subscribers': {
		method: 'POST';
		input: {
			filter?: {
				search?: string;
				status?: 'unconfirmed' | 'active' | 'left' | 'stopped';
				newsletter_id?: number;
			};
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				email: string;
				name: string;
				status: 'unconfirmed' | 'active' | 'left' | 'stopped';
				created_at: string;
				confirmed_at: string;
				consent_text: string;
				newsletter_ids: Array< number >;
			} >;
			next_cursor: string | null;
		};
	};
	'newsletters.get_issue_report': {
		method: 'GET';
		input: {
			issue_id: number;
		};
		output: {
			status: 'draft' | 'scheduled' | 'sending' | 'sent' | 'stopped';
			total_count: number;
			sent_count: number;
			failed_count: number;
			open_count: number;
			click_count: number;
		};
	};
	'newsletters.get_newsletter_issue': {
		method: 'GET';
		input: {
			issue_id: number;
		};
		output: {
			id: number;
			version: number;
			newsletter_id: number;
			newsletter_name: string;
			subject: string;
			introduction: string;
			articles: Array< {
				id: number;
				headline: string;
			} >;
			status: 'draft' | 'scheduled' | 'sending' | 'sent' | 'stopped';
			send_at: string;
			finished_at: string;
			total_count: number;
			sent_count: number;
			failed_count: number;
			open_count: number;
			click_count: number;
			counts_opens: boolean;
			problem: string;
			url: string;
			html: string;
			subscriber_count: number;
			needs_service: boolean;
		};
	};
	'newsletters.import_subscribers': {
		method: 'POST';
		input: {
			people: Array< {
				email?: string;
				name?: string;
			} >;
			newsletter_ids: Array< number >;
			consent_text: string;
		};
		output: {
			added_count: number;
			skipped_count: number;
			wrong: Array< string >;
		};
	};
	'newsletters.list_newsletter_issues': {
		method: 'GET';
		input: {
			filter?: {
				newsletter_id?: number;
				status?: 'draft' | 'scheduled' | 'sending' | 'sent' | 'stopped';
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				version: number;
				newsletter_id: number;
				newsletter_name: string;
				subject: string;
				introduction: string;
				articles: Array< {
					id: number;
					headline: string;
				} >;
				status: 'draft' | 'scheduled' | 'sending' | 'sent' | 'stopped';
				send_at: string;
				finished_at: string;
				total_count: number;
				sent_count: number;
				failed_count: number;
				open_count: number;
				click_count: number;
				counts_opens: boolean;
				problem: string;
				url: string;
			} >;
			next_cursor: string | null;
		};
	};
	'newsletters.list_newsletters': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			newsletters: Array< {
				id: number;
				version: number;
				name: string;
				description: string;
				design: 'pictures' | 'headlines';
				is_scheduled: boolean;
				schedule: {
					days?: 'every_day' | 'weekdays' | 'once_a_week';
					weekday?: number;
					time?: string;
				};
				fill_rule: {
					source?: 'newest' | 'most_read';
					section_ids?: Array< number >;
					count?: number;
				};
				is_automatic: boolean;
				counts_opens: boolean;
				is_active: boolean;
				next_issue_at: string;
				subscriber_count: number;
			} >;
			page_url: string;
			unconfirmed_count: number;
		};
	};
	'newsletters.list_subscribers': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
				status?: 'unconfirmed' | 'active' | 'left' | 'stopped';
				newsletter_id?: number;
			};
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				email: string;
				name: string;
				status: 'unconfirmed' | 'active' | 'left' | 'stopped';
				created_at: string;
				confirmed_at: string;
				consent_text: string;
				newsletter_ids: Array< number >;
			} >;
			next_cursor: string | null;
		};
	};
	'newsletters.send_newsletter_issue': {
		method: 'POST';
		input: {
			issue_id: number;
			version: number;
			send_at?: string;
		};
		output: {
			id: number;
			version: number;
			newsletter_id: number;
			newsletter_name: string;
			subject: string;
			introduction: string;
			articles: Array< {
				id: number;
				headline: string;
			} >;
			status: 'draft' | 'scheduled' | 'sending' | 'sent' | 'stopped';
			send_at: string;
			finished_at: string;
			total_count: number;
			sent_count: number;
			failed_count: number;
			open_count: number;
			click_count: number;
			counts_opens: boolean;
			problem: string;
			url: string;
		};
	};
	'newsletters.send_test_issue': {
		method: 'POST';
		input: {
			issue_id: number;
		};
		output: {
			recipient: string;
		};
	};
	'newsletters.stop_newsletter_issue': {
		method: 'POST';
		input: {
			issue_id: number;
		};
		output: {
			id: number;
			version: number;
			newsletter_id: number;
			newsletter_name: string;
			subject: string;
			introduction: string;
			articles: Array< {
				id: number;
				headline: string;
			} >;
			status: 'draft' | 'scheduled' | 'sending' | 'sent' | 'stopped';
			send_at: string;
			finished_at: string;
			total_count: number;
			sent_count: number;
			failed_count: number;
			open_count: number;
			click_count: number;
			counts_opens: boolean;
			problem: string;
			url: string;
		};
	};
	'newsletters.subscribe_to_newsletter': {
		method: 'POST';
		input: {
			newsletter_ids: Array< number >;
			email: string;
			has_agreed?: boolean;
			form_token: string;
			fax_number?: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'newsletters.update_newsletter': {
		method: 'POST';
		input: {
			newsletter_id: number;
			version: number;
			name?: string;
			description?: string;
			design?: 'pictures' | 'headlines';
			is_scheduled?: boolean;
			schedule?: {
				days?: 'every_day' | 'weekdays' | 'once_a_week';
				weekday?: number;
				time?: string;
			};
			fill_rule?: {
				source?: 'newest' | 'most_read';
				section_ids?: Array< number >;
				count?: number;
			};
			is_automatic?: boolean;
			counts_opens?: boolean;
			is_active?: boolean;
		};
		output: {
			id: number;
			version: number;
			name: string;
			description: string;
			design: 'pictures' | 'headlines';
			is_scheduled: boolean;
			schedule: {
				days?: 'every_day' | 'weekdays' | 'once_a_week';
				weekday?: number;
				time?: string;
			};
			fill_rule: {
				source?: 'newest' | 'most_read';
				section_ids?: Array< number >;
				count?: number;
			};
			is_automatic: boolean;
			counts_opens: boolean;
			is_active: boolean;
			next_issue_at: string;
			subscriber_count: number;
		};
	};
	'newsletters.update_newsletter_issue': {
		method: 'POST';
		input: {
			issue_id: number;
			version: number;
			subject?: string;
			introduction?: string;
			article_ids?: Array< number >;
		};
		output: {
			id: number;
			version: number;
			newsletter_id: number;
			newsletter_name: string;
			subject: string;
			introduction: string;
			articles: Array< {
				id: number;
				headline: string;
			} >;
			status: 'draft' | 'scheduled' | 'sending' | 'sent' | 'stopped';
			send_at: string;
			finished_at: string;
			total_count: number;
			sent_count: number;
			failed_count: number;
			open_count: number;
			click_count: number;
			counts_opens: boolean;
			problem: string;
			url: string;
		};
	};
	'newsletters.update_own_subscriptions': {
		method: 'POST';
		input: {
			newsletter_ids?: Array< number >;
		};
		output: {
			is_done: boolean;
		};
	};
	'photocards.create_photocard': {
		method: 'POST';
		input: {
			article_id: number;
			template_key?: string;
			sizes?: Array< 'square' | 'portrait' | 'story' | 'wide' >;
			fields?: {
				headline?: string;
				marked_words?: string;
				label?: string;
				photo_id?: number;
				second_photo_id?: number;
				portrait_id?: number;
				person_name?: string;
				person_role?: string;
				number?: string;
				text?: string;
				sponsor?: string;
				article_ids?: Array< number >;
			};
		};
		output: {
			photocards: Array< {
				id: number;
				version: number;
				article_id: number;
				headline: string;
				article_url: string;
				template_key: string;
				size: 'square' | 'portrait' | 'story' | 'wide';
				width: number;
				height: number;
				fields: {
					headline?: string;
					marked_words?: string;
					label?: string;
					photo_id?: number;
					second_photo_id?: number;
					portrait_id?: number;
					person_name?: string;
					person_role?: string;
					number?: string;
					text?: string;
					sponsor?: string;
					article_ids?: Array< number >;
				};
				pictures: {
					photo_id: string;
					second_photo_id: string;
					portrait_id: string;
				};
				status: 'waiting' | 'ready' | 'outdated' | 'failed';
				problem: string;
				is_automatic: boolean;
				url: string;
				updated_at: string;
			} >;
		};
	};
	'photocards.create_photocard_template': {
		method: 'POST';
		input: {
			name: string;
			design:
				| 'standard'
				| 'breaking'
				| 'quote'
				| 'opinion'
				| 'two_photos'
				| 'number'
				| 'live'
				| 'coverage'
				| 'no_photo'
				| 'top_stories';
			settings: {
				color?: string;
				corner?: 'date' | 'address' | 'text' | 'none';
				corner_text?: string;
				logo_place?: 'start' | 'end';
				text_place?: 'below' | 'above';
				ground?: string;
				shows_label?: boolean;
				shows_credit?: boolean;
				has_frame?: boolean;
			};
		};
		output: {
			template_key: string;
			version: number;
			name: string;
			design:
				| 'standard'
				| 'breaking'
				| 'quote'
				| 'opinion'
				| 'two_photos'
				| 'number'
				| 'live'
				| 'coverage'
				| 'no_photo'
				| 'top_stories';
			is_active: boolean;
			is_own: boolean;
			settings: {
				color: string;
				corner: 'date' | 'address' | 'text' | 'none';
				corner_text: string;
				logo_place: 'start' | 'end';
				text_place: 'below' | 'above';
				ground: string;
				shows_label: boolean;
				shows_credit: boolean;
				has_frame: boolean;
			};
		};
	};
	'photocards.create_top_stories_cards': {
		method: 'POST';
		input: {
			article_ids: Array< number >;
			headline?: string;
			size?: 'square' | 'portrait' | 'story' | 'wide';
			with_articles?: boolean;
		};
		output: {
			photocards: Array< {
				id: number;
				version: number;
				article_id: number;
				headline: string;
				article_url: string;
				template_key: string;
				size: 'square' | 'portrait' | 'story' | 'wide';
				width: number;
				height: number;
				fields: {
					headline?: string;
					marked_words?: string;
					label?: string;
					photo_id?: number;
					second_photo_id?: number;
					portrait_id?: number;
					person_name?: string;
					person_role?: string;
					number?: string;
					text?: string;
					sponsor?: string;
					article_ids?: Array< number >;
				};
				pictures: {
					photo_id: string;
					second_photo_id: string;
					portrait_id: string;
				};
				status: 'waiting' | 'ready' | 'outdated' | 'failed';
				problem: string;
				is_automatic: boolean;
				url: string;
				updated_at: string;
			} >;
		};
	};
	'photocards.delete_photocard': {
		method: 'POST';
		input: {
			photocard_id: number;
		};
		output: {
			is_deleted: boolean;
		};
	};
	'photocards.get_photocard': {
		method: 'GET';
		input: {
			photocard_id: number;
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			headline: string;
			article_url: string;
			template_key: string;
			size: 'square' | 'portrait' | 'story' | 'wide';
			width: number;
			height: number;
			fields: {
				headline?: string;
				marked_words?: string;
				label?: string;
				photo_id?: number;
				second_photo_id?: number;
				portrait_id?: number;
				person_name?: string;
				person_role?: string;
				number?: string;
				text?: string;
				sponsor?: string;
				article_ids?: Array< number >;
			};
			pictures: {
				photo_id: string;
				second_photo_id: string;
				portrait_id: string;
			};
			status: 'waiting' | 'ready' | 'outdated' | 'failed';
			problem: string;
			is_automatic: boolean;
			url: string;
			updated_at: string;
		};
	};
	'photocards.list_photocard_templates': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			templates: Array< {
				template_key: string;
				version: number;
				name: string;
				design:
					| 'standard'
					| 'breaking'
					| 'quote'
					| 'opinion'
					| 'two_photos'
					| 'number'
					| 'live'
					| 'coverage'
					| 'no_photo'
					| 'top_stories';
				is_active: boolean;
				is_own: boolean;
				settings: {
					color: string;
					corner: 'date' | 'address' | 'text' | 'none';
					corner_text: string;
					logo_place: 'start' | 'end';
					text_place: 'below' | 'above';
					ground: string;
					shows_label: boolean;
					shows_credit: boolean;
					has_frame: boolean;
				};
			} >;
		};
	};
	'photocards.list_photocards': {
		method: 'GET';
		input: {
			filter?: {
				article_id?: number;
				status?: 'waiting' | 'ready' | 'outdated' | 'failed';
				size?: 'square' | 'portrait' | 'story' | 'wide';
				template_key?: string;
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				version: number;
				article_id: number;
				headline: string;
				article_url: string;
				template_key: string;
				size: 'square' | 'portrait' | 'story' | 'wide';
				width: number;
				height: number;
				fields: {
					headline?: string;
					marked_words?: string;
					label?: string;
					photo_id?: number;
					second_photo_id?: number;
					portrait_id?: number;
					person_name?: string;
					person_role?: string;
					number?: string;
					text?: string;
					sponsor?: string;
					article_ids?: Array< number >;
				};
				pictures: {
					photo_id: string;
					second_photo_id: string;
					portrait_id: string;
				};
				status: 'waiting' | 'ready' | 'outdated' | 'failed';
				problem: string;
				is_automatic: boolean;
				url: string;
				updated_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'photocards.preview_photocard': {
		method: 'GET';
		input: {
			article_id?: number;
			template_key?: string;
			size?: 'square' | 'portrait' | 'story' | 'wide';
			fields?: {
				headline?: string;
				marked_words?: string;
				label?: string;
				photo_id?: number;
				second_photo_id?: number;
				portrait_id?: number;
				person_name?: string;
				person_role?: string;
				number?: string;
				text?: string;
				sponsor?: string;
				article_ids?: Array< number >;
			};
			settings?: {
				color?: string;
				corner?: 'date' | 'address' | 'text' | 'none';
				corner_text?: string;
				logo_place?: 'start' | 'end';
				text_place?: 'below' | 'above';
				ground?: string;
				shows_label?: boolean;
				shows_credit?: boolean;
				has_frame?: boolean;
			};
		};
		output: {
			image: string;
			problem: string;
		};
	};
	'photocards.update_photocard': {
		method: 'POST';
		input: {
			photocard_id: number;
			version: number;
			template_key?: string;
			fields?: {
				headline?: string;
				marked_words?: string;
				label?: string;
				photo_id?: number;
				second_photo_id?: number;
				portrait_id?: number;
				person_name?: string;
				person_role?: string;
				number?: string;
				text?: string;
				sponsor?: string;
				article_ids?: Array< number >;
			};
		};
		output: {
			id: number;
			version: number;
			article_id: number;
			headline: string;
			article_url: string;
			template_key: string;
			size: 'square' | 'portrait' | 'story' | 'wide';
			width: number;
			height: number;
			fields: {
				headline?: string;
				marked_words?: string;
				label?: string;
				photo_id?: number;
				second_photo_id?: number;
				portrait_id?: number;
				person_name?: string;
				person_role?: string;
				number?: string;
				text?: string;
				sponsor?: string;
				article_ids?: Array< number >;
			};
			pictures: {
				photo_id: string;
				second_photo_id: string;
				portrait_id: string;
			};
			status: 'waiting' | 'ready' | 'outdated' | 'failed';
			problem: string;
			is_automatic: boolean;
			url: string;
			updated_at: string;
		};
	};
	'photocards.update_photocard_template': {
		method: 'POST';
		input: {
			template_key: string;
			version?: number;
			name?: string;
			settings?: {
				color?: string;
				corner?: 'date' | 'address' | 'text' | 'none';
				corner_text?: string;
				logo_place?: 'start' | 'end';
				text_place?: 'below' | 'above';
				ground?: string;
				shows_label?: boolean;
				shows_credit?: boolean;
				has_frame?: boolean;
			};
			is_active?: boolean;
		};
		output: {
			template_key: string;
			version: number;
			name: string;
			design:
				| 'standard'
				| 'breaking'
				| 'quote'
				| 'opinion'
				| 'two_photos'
				| 'number'
				| 'live'
				| 'coverage'
				| 'no_photo'
				| 'top_stories';
			is_active: boolean;
			is_own: boolean;
			settings: {
				color: string;
				corner: 'date' | 'address' | 'text' | 'none';
				corner_text: string;
				logo_place: 'start' | 'end';
				text_place: 'below' | 'above';
				ground: string;
				shows_label: boolean;
				shows_credit: boolean;
				has_frame: boolean;
			};
		};
	};
	'platform.activate_email_provider': {
		method: 'POST';
		input: {
			role: 'main' | 'reserve' | 'newsletter';
			provider?: string;
		};
		output: {
			is_done: boolean;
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
			pictures: Array< {
				work: 'smaller' | 'late';
				by: Array< string >;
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
	'platform.close_next_steps': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			are_next_steps_closed: boolean;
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
			pictures: Array< {
				work: 'smaller' | 'late';
				by: Array< string >;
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
	'platform.connect_email_provider': {
		method: 'POST';
		input: {
			provider: string;
			keys: Array< {
				name: string;
				value?: string;
			} >;
		};
		output: {
			sign_in_url: string;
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
			pictures: Array< {
				work: 'smaller' | 'late';
				by: Array< string >;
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
	'platform.disconnect_email_provider': {
		method: 'POST';
		input: {
			provider: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'platform.export_audit_log': {
		method: 'POST';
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
			before_id?: number;
		};
		output: {
			items: Array< {
				id?: number;
				actor_id?: number;
				surface_id?: number;
				record_id?: number;
				revision_id?: number;
				line_count?: number;
				entry_group?: string;
				actor_name?: string;
				surface?: string;
				surface_name?: string;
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
			next_before_id: number;
		};
	};
	'platform.finish_email_sign_in': {
		method: 'POST';
		input: {
			state: string;
			code: string;
		};
		output: {
			label: string;
		};
	};
	'platform.finish_setup': {
		method: 'POST';
		input: {
			has_pages?: boolean;
		};
		output: {
			steps: Array< {
				key: string;
				state: 'open' | 'done' | 'skipped';
			} >;
			is_finished: boolean;
			has_articles: boolean;
			kind: string;
			kinds: Array< {
				key: string;
				formats: Array< string >;
				sections: Array< string >;
				look: Record< string, string >;
			} >;
			country: string;
			time_zone: string;
			countries: Array< {
				code: string;
				currency: string;
				time_zones: Array< string >;
			} >;
			language: string;
			languages: Array< string >;
			is_our_theme: boolean;
			themes_url: string;
			next_steps: Array< {
				key: string;
				label: string;
				path: string;
				is_done: boolean;
			} >;
			are_next_steps_closed: boolean;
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
			pictures: Array< {
				work: 'smaller' | 'late';
				by: Array< string >;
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
			is_data_deleted: boolean;
		};
	};
	'platform.get_encryption_key': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			is_in_config_file: boolean;
			is_being_replaced: boolean;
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
			jobs: Array< {
				id: number;
				label: string;
				failed_at: string;
				reference: string;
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
	'platform.get_regional_settings': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			language: string;
			time_zone: string;
			date_format: string;
			time_format: string;
			first_day_of_week: number;
			languages: Array< string >;
			time_zones: Array< string >;
			date_formats: Array< {
				value: string;
				example: string;
			} >;
			time_formats: Array< {
				value: string;
				example: string;
			} >;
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
	'platform.get_setup_progress': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			steps: Array< {
				key: string;
				state: 'open' | 'done' | 'skipped';
			} >;
			is_finished: boolean;
			has_articles: boolean;
			kind: string;
			kinds: Array< {
				key: string;
				formats: Array< string >;
				sections: Array< string >;
				look: Record< string, string >;
			} >;
			country: string;
			time_zone: string;
			countries: Array< {
				code: string;
				currency: string;
				time_zones: Array< string >;
			} >;
			language: string;
			languages: Array< string >;
			is_our_theme: boolean;
			themes_url: string;
			next_steps: Array< {
				key: string;
				label: string;
				path: string;
				is_done: boolean;
			} >;
			are_next_steps_closed: boolean;
		};
	};
	'platform.get_updates': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			version: string;
			session_seconds: number;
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
				line_count?: number;
				entry_group?: string;
				actor_name?: string;
				surface?: string;
				surface_name?: string;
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
	'platform.list_audited_actions': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			actions: Array< {
				key: string;
				label: string;
			} >;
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
	'platform.list_email_providers': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			providers: Array< {
				key: string;
				label: string;
				fields: Array< {
					name: string;
					label: string;
					help: string;
					is_secret: boolean;
					is_required: boolean;
					value: string;
				} >;
				is_sign_in: boolean;
				is_connected: boolean;
				is_tested: boolean;
				is_working: boolean;
				event_help: string;
				event_url: string;
			} >;
			main: string;
			reserve: string;
			newsletter: string;
			return_url: string;
			needs_server_test: boolean;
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
	'platform.list_modules': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			modules: Array< {
				module: string;
				label: string;
				description: string;
				is_enabled: boolean;
				needs: Array< string >;
			} >;
		};
	};
	'platform.list_notification_types': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			types: Array< {
				type: string;
				label: string;
				is_required: boolean;
				push: boolean;
				email: boolean;
				roles: Array< string >;
			} >;
			roles: Array< {
				key: string;
				label: string;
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
				line_count?: number;
				entry_group?: string;
				actor_name?: string;
				surface?: string;
				surface_name?: string;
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
	'platform.preview_email': {
		method: 'GET';
		input: {
			email?: string;
		};
		output: {
			emails: Array< {
				key: string;
				label: string;
			} >;
			page: string;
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
	'platform.record_export': {
		method: 'POST';
		input: {
			name: string;
			line_count: number;
		};
		output: {
			is_recorded: boolean;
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
	'platform.replace_encryption_key': {
		method: 'POST';
		input: Record< string, never >;
		output: {
			is_being_replaced: boolean;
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
	'platform.restart_job': {
		method: 'POST';
		input: {
			job_id: number;
		};
		output: {
			job_id: number;
		};
	};
	'platform.save_setup_step': {
		method: 'POST';
		input: {
			step:
				| 'publication'
				| 'kind'
				| 'sections'
				| 'team'
				| 'look'
				| 'ai'
				| 'search'
				| 'speed';
			is_skipped?: boolean;
			kind?: 'daily' | 'local' | 'magazine' | 'own';
			country?: string;
			time_zone?: string;
			language?: string;
		};
		output: {
			steps: Array< {
				key: string;
				state: 'open' | 'done' | 'skipped';
			} >;
			is_finished: boolean;
			has_articles: boolean;
			kind: string;
			kinds: Array< {
				key: string;
				formats: Array< string >;
				sections: Array< string >;
				look: Record< string, string >;
			} >;
			country: string;
			time_zone: string;
			countries: Array< {
				code: string;
				currency: string;
				time_zones: Array< string >;
			} >;
			language: string;
			languages: Array< string >;
			is_our_theme: boolean;
			themes_url: string;
			next_steps: Array< {
				key: string;
				label: string;
				path: string;
				is_done: boolean;
			} >;
			are_next_steps_closed: boolean;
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
	'platform.send_contact_message': {
		method: 'POST';
		input: {
			subject: 'question' | 'mistake' | 'advertising' | 'privacy';
			name: string;
			email: string;
			text: string;
			form_token: string;
			fax_number?: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'platform.send_test_email': {
		method: 'POST';
		input: {
			provider?: string;
		};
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
	'platform.set_uninstall_choice': {
		method: 'POST';
		input: {
			is_data_deleted: boolean;
			typed_name?: string;
		};
		output: {
			is_data_deleted: boolean;
		};
	};
	'platform.start_public_form': {
		method: 'GET';
		input: {
			form: string;
		};
		output: {
			form_token: string;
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
			is_data_deleted: boolean;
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
	'platform.update_regional_settings': {
		method: 'POST';
		input: {
			language?: 'en_US' | 'bn_BD';
			time_zone?: string;
			date_format?:
				'j F Y' | 'F j, Y' | 'Y-m-d' | 'd/m/Y' | 'm/d/Y' | 'd.m.Y';
			time_format?: 'H:i' | 'g:i a' | 'g:i A';
			first_day_of_week?: number;
		};
		output: {
			language: string;
			time_zone: string;
			date_format: string;
			time_format: string;
			first_day_of_week: number;
			languages: Array< string >;
			time_zones: Array< string >;
			date_formats: Array< {
				value: string;
				example: string;
			} >;
			time_formats: Array< {
				value: string;
				example: string;
			} >;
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
	'polls.archive_poll': {
		method: 'POST';
		input: {
			poll_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			question: string;
			status: 'draft' | 'published' | 'archived';
			is_open: boolean;
			ends_at: string | null;
			published_at: string | null;
			vote_count: number;
			options: Array< {
				id: number;
				text: string;
				vote_count: number;
				percent: number;
			} >;
		};
	};
	'polls.create_poll': {
		method: 'POST';
		input: {
			question: string;
			answers: Array< string >;
			ends_at?: string | null;
		};
		output: {
			id: number;
			version: number;
			question: string;
			status: 'draft' | 'published' | 'archived';
			is_open: boolean;
			ends_at: string | null;
			published_at: string | null;
			vote_count: number;
			options: Array< {
				id: number;
				text: string;
				vote_count: number;
				percent: number;
			} >;
		};
	};
	'polls.get_poll': {
		method: 'GET';
		input: {
			poll_id: number;
		};
		output: {
			id: number;
			version: number;
			question: string;
			status: 'draft' | 'published' | 'archived';
			is_open: boolean;
			ends_at: string | null;
			published_at: string | null;
			vote_count: number;
			options: Array< {
				id: number;
				text: string;
				vote_count: number;
				percent: number;
			} >;
		};
	};
	'polls.get_poll_result': {
		method: 'GET';
		input: {
			poll_id: number;
		};
		output: {
			is_open: boolean;
			vote_count: number;
			options: Array< {
				id: number;
				text: string;
				vote_count: number;
				percent: number;
			} >;
		};
	};
	'polls.list_polls': {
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
				question: string;
				status: 'draft' | 'published' | 'archived';
				is_open: boolean;
				ends_at: string | null;
				published_at: string | null;
				vote_count: number;
				options: Array< {
					id: number;
					text: string;
					vote_count: number;
					percent: number;
				} >;
			} >;
			next_cursor: string | null;
		};
	};
	'polls.publish_poll': {
		method: 'POST';
		input: {
			poll_id: number;
			version: number;
		};
		output: {
			id: number;
			version: number;
			question: string;
			status: 'draft' | 'published' | 'archived';
			is_open: boolean;
			ends_at: string | null;
			published_at: string | null;
			vote_count: number;
			options: Array< {
				id: number;
				text: string;
				vote_count: number;
				percent: number;
			} >;
		};
	};
	'polls.update_poll': {
		method: 'POST';
		input: {
			poll_id: number;
			version: number;
			question: string;
			answers: Array< string >;
			ends_at?: string | null;
		};
		output: {
			id: number;
			version: number;
			question: string;
			status: 'draft' | 'published' | 'archived';
			is_open: boolean;
			ends_at: string | null;
			published_at: string | null;
			vote_count: number;
			options: Array< {
				id: number;
				text: string;
				vote_count: number;
				percent: number;
			} >;
		};
	};
	'polls.vote_in_poll': {
		method: 'POST';
		input: {
			poll_id: number;
			option_id: number;
		};
		output: {
			is_open: boolean;
			vote_count: number;
			options: Array< {
				id: number;
				text: string;
				vote_count: number;
				percent: number;
			} >;
		};
	};
	'readers.change_own_email': {
		method: 'POST';
		input: {
			email: string;
			password: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.confirm_email': {
		method: 'POST';
		input: {
			token: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.delete_own_reader_account': {
		method: 'POST';
		input: {
			password: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.delete_reader': {
		method: 'POST';
		input: {
			user_id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.follow_item': {
		method: 'POST';
		input: {
			type: 'section' | 'topic' | 'author';
			id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.get_own_reader_account': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			name: string;
			email: string;
			created_at: string;
			saved: Array< string >;
			follows: Array< string >;
			comments: Array< {
				created_at: string;
				article: string;
				text: string;
			} >;
		};
	};
	'readers.get_reader_numbers': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			active: number;
			new_in_30_days: number;
			is_registration_open: boolean;
			account_url: string;
			settings_url: string;
		};
	};
	'readers.list_followed_articles': {
		method: 'GET';
		input: {
			page?: number;
		};
		output: {
			articles: Array< {
				id: number;
				headline: string;
				url: string;
				published_at: string;
			} >;
			has_more: boolean;
		};
	};
	'readers.list_readers': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
				status?: 'active' | 'unconfirmed' | 'suspended';
			};
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				name: string;
				email: string;
				status: string;
				created_at: string;
				last_visit_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'readers.list_saved_articles': {
		method: 'GET';
		input: {
			page?: number;
		};
		output: {
			articles: Array< {
				id: number;
				headline: string;
				url: string;
				published_at: string;
			} >;
			has_more: boolean;
		};
	};
	'readers.reactivate_reader': {
		method: 'POST';
		input: {
			user_id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.register_reader': {
		method: 'POST';
		input: {
			name: string;
			email: string;
			form_token: string;
			fax_number?: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.save_article': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.suspend_reader': {
		method: 'POST';
		input: {
			user_id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.unfollow_item': {
		method: 'POST';
		input: {
			type: 'section' | 'topic' | 'author';
			id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.unsave_article': {
		method: 'POST';
		input: {
			article_id: number;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.update_own_message_choice': {
		method: 'POST';
		input: {
			has_email: boolean;
		};
		output: {
			is_done: boolean;
		};
	};
	'readers.update_own_reader_account': {
		method: 'POST';
		input: {
			name: string;
		};
		output: {
			is_done: boolean;
		};
	};
	'seo.check_article_seo': {
		method: 'GET';
		input: {
			article_id: number;
		};
		output: {
			title: string;
			description: string;
			url: string;
			image_url: string;
			version: number;
			problems: Array< {
				key: string;
				label: string;
				text: string;
				repaired_by: string;
			} >;
		};
	};
	'seo.create_partner_feed': {
		method: 'POST';
		input: {
			name: string;
			section_id?: number;
			has_full_text?: boolean;
		};
		output: {
			id: number;
			url: string;
		};
	};
	'seo.create_redirect': {
		method: 'POST';
		input: {
			path: string;
			target?: string;
			status_code?: '301' | '302' | '410';
		};
		output: {
			id: number;
			path: string;
			target: string;
			status_code: number;
			hit_count: number;
			last_hit_at: string | null;
			is_own: boolean;
		};
	};
	'seo.delete_partner_feed': {
		method: 'POST';
		input: {
			feed_id: number;
		};
		output: {
			id: number;
		};
	};
	'seo.delete_redirect': {
		method: 'POST';
		input: {
			redirect_id: number;
		};
		output: {
			id: number;
		};
	};
	'seo.get_search_health': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			problems: Array< string >;
			other_plugin: string;
			news: Array< {
				key: string;
				label: string;
				is_ok: boolean;
				help: string;
				path: string;
			} >;
			checks: Array< {
				key: string;
				label: string;
				repaired_by: string;
				article_count: number;
			} >;
			redirect_count: number;
			missing_count: number;
			topics: {
				all_count: number;
				empty_count: number;
				small_count: number;
			};
			sitemap_url: string;
			news_url: string;
		};
	};
	'seo.list_missing_addresses': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
			};
			sort?: '-hit_count' | '-created_at';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id: number;
				path: string;
				target: string;
				status_code: number;
				hit_count: number;
				last_hit_at: string | null;
				is_own: boolean;
			} >;
			next_cursor: string | null;
		};
	};
	'seo.list_partner_feeds': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			feeds: Array< {
				id: number;
				name: string;
				section_id: number;
				has_full_text: boolean;
				last_used_on: string | null;
			} >;
		};
	};
	'seo.list_redirects': {
		method: 'GET';
		input: {
			filter?: {
				search?: string;
			};
			sort?: '-created_at' | '-hit_count';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id: number;
				path: string;
				target: string;
				status_code: number;
				hit_count: number;
				last_hit_at: string | null;
				is_own: boolean;
			} >;
			next_cursor: string | null;
		};
	};
	'seo.list_robots': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			robots: Array< {
				name: string;
				purpose: string;
				owner: string;
				url: string;
				may_ignore: boolean;
			} >;
		};
	};
	'seo.list_search_problems': {
		method: 'GET';
		input: {
			filter?: {
				check?: string;
			};
			sort?: '-article';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id: number;
				article_id: number;
				headline: string;
				check: string;
				found_at: string;
			} >;
			next_cursor: string | null;
		};
	};
	'seo.repair_article_seo': {
		method: 'POST';
		input: {
			article_id: number;
			version: number;
		};
		output: {
			title: string;
			description: string;
			url: string;
			image_url: string;
			version: number;
			problems: Array< {
				key: string;
				label: string;
				text: string;
				repaired_by: string;
			} >;
		};
	};
	'social_publishing.cancel_social_post': {
		method: 'POST';
		input: {
			social_post_id: number;
		};
		output: {
			id: number;
			article_id: number;
			headline: string;
			account_id: number;
			network: string;
			label: string;
			account_name: string;
			text: string;
			image: string;
			status:
				| 'waiting'
				| 'sending'
				| 'sent'
				| 'failed'
				| 'canceled'
				| 'removed';
			send_at: string;
			sent_at: string;
			is_outdated: boolean;
			url: string;
			visit_count: number;
			problem: string;
		};
	};
	'social_publishing.connect_account': {
		method: 'POST';
		input: {
			network: string;
			account_id?: number;
			keys: Array< {
				name: string;
				value: string;
			} >;
		};
		output: {
			sign_in_url: string;
			name: string;
		};
	};
	'social_publishing.disconnect_account': {
		method: 'POST';
		input: {
			account_id: number;
		};
		output: {
			is_disconnected: boolean;
		};
	};
	'social_publishing.finish_account_sign_in': {
		method: 'POST';
		input: {
			state: string;
			code: string;
		};
		output: {
			id: number;
			version: number;
			network: string;
			label: string;
			name: string;
			is_working: boolean;
			expires_at: string;
			text_limit: number;
			options: {
				is_automatic: boolean;
				section_ids: Array< number >;
				text: string;
				image: 'card' | 'photo' | 'link';
			};
		};
	};
	'social_publishing.list_connected_accounts': {
		method: 'GET';
		input: Record< string, never >;
		output: {
			accounts: Array< {
				id: number;
				version: number;
				network: string;
				label: string;
				name: string;
				is_working: boolean;
				expires_at: string;
				text_limit: number;
				options: {
					is_automatic: boolean;
					section_ids: Array< number >;
					text: string;
					image: 'card' | 'photo' | 'link';
				};
			} >;
			return_address: string;
			networks: Array< {
				key: string;
				label: string;
				has_sign_in: boolean;
				fields: Array< {
					name: string;
					label: string;
					help: string;
					is_secret: boolean;
				} >;
			} >;
		};
	};
	'social_publishing.list_social_posts': {
		method: 'GET';
		input: {
			filter?: {
				article_id?: number;
				account_id?: number;
				network?: string;
				status?:
					| 'waiting'
					| 'sending'
					| 'sent'
					| 'failed'
					| 'canceled'
					| 'removed';
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
		};
		output: {
			items: Array< {
				id: number;
				article_id: number;
				headline: string;
				account_id: number;
				network: string;
				label: string;
				account_name: string;
				text: string;
				image: string;
				status:
					| 'waiting'
					| 'sending'
					| 'sent'
					| 'failed'
					| 'canceled'
					| 'removed';
				send_at: string;
				sent_at: string;
				is_outdated: boolean;
				url: string;
				visit_count: number;
				problem: string;
			} >;
			next_cursor: string | null;
		};
	};
	'social_publishing.preview_social_post': {
		method: 'GET';
		input: {
			article_id: number;
			account_id: number;
			text?: string;
			image?: '' | 'card' | 'photo' | 'link';
		};
		output: {
			text: string;
			title: string;
			website: string;
			image_url: string;
			is_link: boolean;
			letters_count: number;
		};
	};
	'social_publishing.publish_social_post': {
		method: 'POST';
		input: {
			article_id: number;
			account_id: number;
			text?: string;
			image?: '' | 'card' | 'photo' | 'link';
			photocard_id?: number;
		};
		output: {
			id: number;
			article_id: number;
			headline: string;
			account_id: number;
			network: string;
			label: string;
			account_name: string;
			text: string;
			image: string;
			status:
				| 'waiting'
				| 'sending'
				| 'sent'
				| 'failed'
				| 'canceled'
				| 'removed';
			send_at: string;
			sent_at: string;
			is_outdated: boolean;
			url: string;
			visit_count: number;
			problem: string;
		};
	};
	'social_publishing.retry_social_post': {
		method: 'POST';
		input: {
			social_post_id: number;
		};
		output: {
			id: number;
			article_id: number;
			headline: string;
			account_id: number;
			network: string;
			label: string;
			account_name: string;
			text: string;
			image: string;
			status:
				| 'waiting'
				| 'sending'
				| 'sent'
				| 'failed'
				| 'canceled'
				| 'removed';
			send_at: string;
			sent_at: string;
			is_outdated: boolean;
			url: string;
			visit_count: number;
			problem: string;
		};
	};
	'social_publishing.schedule_social_post': {
		method: 'POST';
		input: {
			article_id: number;
			account_id: number;
			send_at?: string | null;
			text?: string;
			image?: '' | 'card' | 'photo' | 'link';
			photocard_id?: number;
		};
		output: {
			id: number;
			article_id: number;
			headline: string;
			account_id: number;
			network: string;
			label: string;
			account_name: string;
			text: string;
			image: string;
			status:
				| 'waiting'
				| 'sending'
				| 'sent'
				| 'failed'
				| 'canceled'
				| 'removed';
			send_at: string;
			sent_at: string;
			is_outdated: boolean;
			url: string;
			visit_count: number;
			problem: string;
		};
	};
	'social_publishing.update_connected_account': {
		method: 'POST';
		input: {
			account_id: number;
			options: {
				is_automatic?: boolean;
				section_ids?: Array< number >;
				text?: string;
				image?: 'card' | 'photo' | 'link';
			};
		};
		output: {
			id: number;
			version: number;
			network: string;
			label: string;
			name: string;
			is_working: boolean;
			expires_at: string;
			text_limit: number;
			options: {
				is_automatic: boolean;
				section_ids: Array< number >;
				text: string;
				image: 'card' | 'photo' | 'link';
			};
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
			sort?: 'name' | 'article_count' | '-article_count';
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
	'web_push.get_push_audience': {
		method: 'GET';
		input: {
			article_id?: number;
		};
		output: {
			everyone: number;
			breaking: number;
			followers: number;
			breaking_today: number;
			is_quiet: boolean;
			sends_articles: boolean;
		};
	};
	'web_push.list_push_messages': {
		method: 'GET';
		input: {
			filter?: {
				audience?: 'breaking' | 'followers' | 'everyone';
			};
			sort?: '-id';
			limit?: number;
			cursor?: string;
			fields?: Array< string >;
		};
		output: {
			items: Array< {
				id: number;
				article_id: number;
				title: string;
				text: string;
				url: string;
				audience: 'breaking' | 'followers' | 'everyone';
				status: 'sending' | 'sent' | 'stopped';
				created_at: string;
				sent_count: number;
				click_count: number;
				problem: string;
			} >;
			next_cursor: string | null;
		};
	};
	'web_push.send_push_message': {
		method: 'POST';
		input: {
			audience: 'breaking' | 'followers' | 'everyone';
			article_id?: number;
			title?: string;
			text?: string;
			url?: string;
		};
		output: {
			id: number;
			article_id: number;
			title: string;
			text: string;
			url: string;
			audience: 'breaking' | 'followers' | 'everyone';
			status: 'sending' | 'sent' | 'stopped';
			created_at: string;
			sent_count: number;
			click_count: number;
			problem: string;
		};
	};
	'web_push.subscribe_to_push': {
		method: 'POST';
		input: {
			endpoint: string;
			key: string;
			secret: string;
			wants_breaking?: boolean;
			topics: Array< {
				type: 'section' | 'topic' | 'author';
				id: number;
			} >;
		};
		output: {
			is_done: boolean;
		};
	};
	'web_push.unsubscribe_from_push': {
		method: 'POST';
		input: {
			endpoint: string;
		};
		output: {
			is_done: boolean;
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
						story_formats?: Array<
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
							| 'sponsored'
						>;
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
					story_formats?: Array<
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
						| 'sponsored'
					>;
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
						story_formats?: Array<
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
							| 'sponsored'
						>;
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
