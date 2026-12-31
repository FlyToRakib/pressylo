# Phases: names, fields and reports

> Each phase of [the plan](pressylo.md) (Section 26) begins with its exact names, fields and screens, and ends with a report. Decisions that wait for the owner are in [open-points.md](open-points.md).

## Phase 0: Foundation

**Built:** project setup, checks on GitHub for names, secrets, authors, code style, types and tests, ready zips of plugin and theme, and the difficult proofs below. The clickable design of the theme is in `design/`.

| Proof | Result |
|---|---|
| **P1** Block editor in our page | **Passed.** Chromium and WebKit, WordPress 7.0 and newest: opens in 1.1–2.9 s, article saved without loss, works at 390 px width, no message of the security policy |
| **P2** One million articles | **Passed for all lists.** 5.4 GB of data with only 128 MB of memory for the database. 95% of the requests: MySQL 8.4 at most 15 ms, MariaDB 11.4 at most 45 ms, with 20,000 rows read at most. **Not within 50 ms:** a search for a word that is in about 3,000 of the million articles: 300–850 ms |
| **P5** Traffic | **Holds in a simulation** with 1, 2 and 3 processor cores: 1,400 cached pages and 1,500 live blog files a second, 95% of the answers in 4–6 ms. Counting: about 285, 300–430 and 500 messages a second. Not measured on real hosting yet |
| **P8** Photocards in Bangla | **Passed for speed and letters:** 0.05–0.22 s, 6–8 MB, 0 wrong of 21,373 letter combinations. The five templates still need the approval of the owner |
| **P3** AI services | Waits for test keys of the owner. Done in Phase 12 at the latest |
| **P4** Ads with cache plugins | **Passed** in Phase 8 with LiteSpeed Cache, WP Super Cache and W3 Total Cache: pages come from the cache, ads change and are counted |
| **P6** Speed of public pages | Done in Phases 6 and 7, with the real theme |
| **P7** Doors of WordPress | **Passed** in Phase 4, with the real rights for articles |

For comparison, WordPress alone with the same million articles needs 0.2–1.6 s for a front page with page numbers, 3–10 s for a large section, and 19–130 s for a search. So the public lists and the search of Pressylo do not use WordPress's own queries.

## Phase 1: Core engine

**Built:** modules, extension points, actions with REST form and WordPress Abilities, checked input, transactions, repeated requests, audit log with its times, settings, jobs, encryption, limits, Health, commands for WP-CLI, clean removal.

| Kind | Names |
|---|---|
| **Actions** | `platform.get_settings`, `update_settings`, `set_module_state`, `get_data_retention`, `update_data_retention`, `list_audit_log_entries`, `list_record_history`, `get_health` |
| **Tables** | `database_migrations`, `idempotency_keys`, `rate_limits`, `audit_log_entries`, `background_jobs` |
| **Permissions** | `manage_settings`, `view_audit_log`, `view_health` |

**Tests:** 285 unit tests and 35 tests inside a real WordPress, all green.

## Phase 2: Accounts and access

**Built:** sign-in with password or passkey, second step by app, email or recovery code, also on `wp-login.php`, second look before dangerous things, sessions, 16 roles, own roles, limits to sections and desks, end dates, staff accounts with invitation and suspension.

| Kind | Names |
|---|---|
| **Actions, own account** | `accounts.get_own_account`, `update_own_account`, `change_own_password`, `confirm_identity`, `add_second_step`, `confirm_second_step`, `remove_second_step`, `create_recovery_codes`, `start_passkey`, `add_passkey`, `rename_passkey`, `remove_passkey`, `list_own_sessions`, `end_own_session`, `end_other_sessions` |
| **Actions, staff** | `accounts.list_staff_accounts`, `create_staff_account`, `update_staff_account`, `invite_staff`, `suspend_staff_account`, `reactivate_staff_account`, `reset_second_step` |
| **Actions, roles** | `access.list_roles`, `create_role`, `update_role`, `delete_role`, `assign_role` |
| **Routes without sign-in** | `POST pressylo/v1/sign-in`, `/sign-in/email-code`, `/sign-in/second-step`, `/sign-in/passkey-challenge`, `/sign-in/passkey`, `/sign-in/password-reset` |
| **Tables** | `access_scopes`, `two_factor_methods`, `passkeys`, `access_tokens` |
| **Permissions** | `access_newsroom`, `manage_people`, `manage_roles` |
| **Settings** | Section `security`: `second_step_for` (`important`, `all_staff`, `nobody`), `session_hours` 12, `remember_days` 14, `idle_hours` 72, `password_length` 12 |
| **Events** | `account_suspended`, `account_role_changed`, `account_security_changed`, `account_locked` |

**Tests:** 288 unit tests, 63 tests inside a real WordPress, and sign-in over HTTP, all green.

## Phase 3: Newsroom app

**Built:** the Newsroom under its own address with sign-in pages, menu, search with commands, notifications in the Newsroom, by push and by email, brand, emails, and the screens for people, roles, settings, audit log and health. Light and dark, computer and phone.

| Kind | Names |
|---|---|
| **Screens** | `/`, `/login`, `/login/forgot-password`, `/login/new-password`, `/login/session-expired`, `/people`, `/people/{id}`, `/roles`, `/audit-log`, `/health`, `/notifications`, `/help`, `/my-account`, `/my-account/security`, `/my-account/notifications`, `/settings`, `/settings/{group}` |
| **Settings pages** | `brand`, `email`, `email-log`, `message-texts`, `notifications`, `security`, `data-retention` |
| **Actions, Newsroom** | `platform.get_updates`, `search_records`, `update_own_preferences`, `list_saved_views`, `save_view`, `delete_saved_view`, `confirm_site_address`, `accounts.get_staff_account` |
| **Actions, brand** | `platform.get_brand`, `update_brand` |
| **Actions, notifications** | `platform.list_notifications`, `mark_notifications_read`, `get_notification_preferences`, `update_notification_preferences`, `add_staff_device`, `remove_staff_device` |
| **Actions, emails** | `platform.list_message_templates`, `update_message_template`, `preview_message_template`, `send_test_email`, `check_email_domain`, `list_email_log_entries`, `resend_email` |
| **Settings** | `email`: `sender_name`, `from_address`, `reply_address`, `sending_method` (`wordpress`, `smtp`), `smtp_host`, `smtp_port`, `smtp_encryption`, `smtp_username`, `smtp_password`, `is_for_all_emails`, `emails_per_minute` · `notifications`: `quiet_from`, `quiet_to`, `summary_hour`, `start_channels` |
| **Events** | `account_device_added`, `role_changed` |

**Tests:** 68 tests of pages in a real browser (light, dark, phone) without a problem for people with disabilities, and 6 pieces of work from the first click to the saved result, all green.

**Later, with its part:** email services with their own interface and `export_audit_log` with the other exports (Phase 10), "Approve" on a push message (Phase 5), the list of modules (with the first one that can be switched off).

## Phase 4: Articles and media

**Built:** articles with block editor, saving by itself, conflicts, locks, versions, publishing now or later, embargo, end dates, links for drafts, media library with credits, licences and focal points, sections, topics, desks and authors. The rules hold on every way into WordPress.

| Kind | Names |
|---|---|
| **Screens** | `/articles`, `/articles/{id}`, `/articles/{id}/history`, `/media`, `/sections`, `/topics`, `/desks`, `/authors` |
| **Actions, articles** | `articles.list_articles`, `get_article`, `create_article`, `update_article`, `autosave_article`, `duplicate_article`, `lock_article`, `release_article_lock`, `list_revisions`, `compare_revisions`, `restore_revision`, `publish_article`, `schedule_article`, `unpublish_article`, `mark_article_as_reviewed`, `list_preview_links`, `create_preview_link`, `revoke_preview_link`, `trash_article`, `restore_article`, `delete_article` |
| **Actions, media** | `media_library.list_media`, `list_media_collections`, `get_media_uses`, `update_media`, `crop_media`, `replace_media`, `delete_media` |
| **Actions, order** | `taxonomy.list_sections`, `create_section`, `update_section`, `delete_section`, `list_topics`, `create_topic`, `update_topic`, `merge_topics`, `delete_topic`, `list_desks`, `create_desk`, `update_desk`, `delete_desk` |
| **Actions, authors** | `authors.list_author_profiles`, `get_author_profile`, `create_author_profile`, `update_author_profile`, `merge_author_profiles` |
| **Tables** | `article_details`, `article_terms`, `article_search`, `preview_links`, `media_details`, `media_uses`, `author_profiles`, `article_bylines`, `desks`, `desk_members` |
| **Permissions** | `create_articles`, `edit_own_articles`, `edit_articles`, `edit_published_articles`, `publish_articles`, `publish_breaking_news`, `unpublish_articles`, `delete_articles`, `set_embargo`, `share_previews`, `upload_media`, `manage_media`, `manage_sections`, `manage_topics`, `manage_desks`, `manage_authors` |
| **Events** | `article_created`, `article_updated`, `article_scheduled`, `article_published`, `article_unpublished`, `section_created`, `section_updated`, `section_deleted`, `topic_created`, `topic_updated`, `topic_deleted`, `author_profile_updated`, `author_profile_merged`, `media_updated`, `media_licence_ending` |

**Proof P7, doors of WordPress: passed.** The editor of wp-admin, quick edit, the REST API, XML-RPC and direct calls cannot publish, move or delete what the Newsroom would refuse, and nobody gets around an embargo.

**Tests:** 123 tests inside a real WordPress, 92 tests of pages in a real browser and 8 pieces of work, all green.

## Phase 5: Workflow

**Built:** four workflows for all or for single sections, approvals, checklists, sending back with a reason, putting aside, comments of colleagues with mentions, suggested changes for published articles, the board, the Inbox, pitches, assignments, the calendar, corrections and retractions, and all messages about them. The approvals hold on every way into WordPress.

| Kind | Names |
|---|---|
| **Screens** | `/inbox`, `/calendar`, `/articles/board`, `/articles/{id}/changes/{id}`, `/assignments`, `/pitches`, `/corrections`, `/settings/workflow` |
| **Actions, workflow** | `workflow.list_inbox_items`, `get_workflow_board`, `get_article_progress`, `send_to_stage`, `return_article`, `spike_article`, `check_checklist_item`, `list_editorial_comments`, `create_editorial_comment`, `resolve_editorial_comment`, `get_pending_edit`, `submit_pending_edit`, `approve_pending_edit`, `reject_pending_edit`, `list_workflows`, `update_workflow` |
| **Actions, assignments** | `assignments.list_assignments`, `submit_pitch`, `accept_pitch`, `decline_pitch`, `create_assignment`, `update_assignment`, `accept_assignment`, `decline_assignment`, `complete_assignment`, `cancel_assignment`, `get_calendar`, `move_calendar_item` |
| **Actions, other** | `articles.list_corrections`, `publish_correction`, `retract_article`, `accounts.list_colleagues` |
| **Tables** | `stage_changes`, `checklist_items`, `editorial_comments`, `pending_edits`, `assignments`, `corrections` |
| **Permissions** | `approve_section_edit`, `approve_copy_edit`, `approve_fact_check`, `approve_legal_review`, `spike_articles`, `manage_workflows`, `submit_pitches`, `manage_assignments`, `manage_corrections` |
| **Events** | `article_stage_changed`, `approval_waited_too_long`, `deadline_approached`, `deadline_missed`, `publishing_failed`, `breaking_news_published`, `editorial_comment_created`, `pending_edit_submitted`, `pending_edit_decided`, `pitch_submitted`, `pitch_decided`, `assignment_created`, `assignment_updated`, `assignment_answered`, `assignment_completed`, `correction_published`, `article_retracted` |
| **For add-ons** | `InboxSource` puts own work into the Inbox. Filters `pressylo_publishing_problems` and `pressylo_needs_review_after_publishing` have a say when something is published |

**Tests:** 139 tests inside a real WordPress, 119 tests of pages in a real browser and 11 pieces of work, one of them with two people from the idea to the correction, all green.

## Phase 6: Theme contract and base theme

**Built, plugin:** the functions for themes, short addresses with section, number and words, lists for readers, the page "Latest", imprint and profiles, the date line with a second calendar, the look of the theme in the Newsroom with a live preview, and a sample newspaper of 40 articles that one click adds and removes.

**Built, theme:** front page `modern` with all eight block looks, section, topic, author, date, search, article, page, error page and "Latest", large menu, four ready styles, light and dark, Bangla and right-to-left, and the same website without the plugin.

| Kind | Names |
|---|---|
| **Screens** | `/settings/appearance`, `/settings/sample-newspaper`, `/settings/publication`, `/settings/addresses`. Public: `/latest`, `/latest/{format}` |
| **Actions** | `front_page.get_appearance`, `update_appearance`, `get_sample_newspaper`, `add_sample_newspaper`, `remove_sample_newspaper`, `articles.get_address_settings`, `update_address_settings`, `platform.list_website_pages` |
| **Settings** | `publication`: imprint, pages, profiles, `second_calendar` (`none`, `bangla`, `hijri`), `hijri_shift` · address style `section_number_words`, `section_number`, `own_script`, `wordpress` |
| **Permission** | `manage_appearance` |
| **Functions for themes** | `pressylo_get_article`, `prime_articles`, `get_byline`, `get_article_outline`, `get_lead_media`, `get_corrections`, `get_share_links`, `get_related_articles`, `get_latest_articles`, `get_most_read`, `get_front_page`, `get_trending_topics`, `get_author`, `get_breadcrumbs`, `get_image_credit`, `get_publication`, `get_brand`, `get_date_line`, `get_page`, `get_page_url` |
| **Filters** | `pressylo_share_services`, `pressylo_most_read`, `pressylo_daily_support` |

**Tests:** 151 tests inside a real WordPress, 307 small tests, 131 tests of Newsroom pages, 11 pieces of work and 182 tests of the website in light, dark, on phones and tablets: theme and plugin together, each alone, and in Bangla. All green.

## Phase 7: Front page and publishing

**Built, Newsroom:** planner of the front page and of section pages with drafts, preview, publishing at a time and earlier versions, breaking bar, live blogs, special coverage, pages, menus, and the screen "Speed" with cache plugins and Cloudflare.

**Built, website:** the layouts `broadsheet`, `magazine` and `local`, breaking bar, live blogs that follow by themselves, pages of special coverage, public corrections, twelve news blocks for every theme, and a tested child theme.

| Kind | Names |
|---|---|
| **Screens** | `/front-page`, `/breaking`, `/live-blogs`, `/live-blogs/{id}`, `/coverage`, `/coverage/{id}`, `/pages`, `/pages/{id}`, `/menus`, `/speed`. Public: `/coverage`, `/coverage/{slug}`, `/corrections` |
| **Actions, front page** | `front_page.get_front_page`, `save_front_page_draft`, `discard_front_page_draft`, `publish_front_page`, `list_front_page_versions`, `restore_front_page_version`, `get_breaking_bar`, `update_breaking_bar`, `list_pages`, `get_page`, `create_page`, `update_page`, `publish_page`, `trash_page`, `list_menus`, `update_menu` |
| **Actions, live and coverage** | `live_blogs.start_live_blog`, `end_live_blog`, `list_live_updates`, `publish_live_update`, `update_live_update`, `pin_live_update`, `remove_live_update` · `coverage.list_coverage_packages`, `get_coverage_package`, `create_coverage_package`, `update_coverage_package`, `publish_coverage_package`, `archive_coverage_package` |
| **Actions, speed** | `platform.get_cache_status`, `test_site_cache`, `clear_site_cache`, `connect_cdn`, `disconnect_cdn` |
| **Tables** | `front_page_versions`, `front_page_placements`, `live_blogs`, `live_updates`, `coverage_packages`, `coverage_articles`, `connected_accounts` |
| **Permissions** | `manage_front_page`, `manage_breaking_bar`, `manage_pages`, `manage_menus`, `manage_live_blogs`, `manage_coverage`, `manage_cache` |
| **Events** | `front_page_published`, `appearance_updated`, `breaking_bar_updated`, `page_published`, `page_updated`, `menu_updated`, `live_blog_started`, `live_blog_ended`, `live_update_published`, `live_update_changed`, `live_update_removed`, `coverage_updated` |
| **Blocks** | `pressylo/key-points`, `fact-box`, `speaker-quote`, `timeline`, `before-after`, `related-story`, `article-list`, `live-updates`, `author-list`, `breaking-bar`, `byline`, `correction` |
| **Functions for themes** | `pressylo_get_section_page`, `get_live_updates`, `get_coverage`, `get_article_series`, `get_breaking_items`, `get_authors` |
| **Hooks and filters** | `pressylo_purge_urls`, `pressylo_register_page_cache_providers`, `pressylo_register_cdn_providers`, `pressylo_article_addresses`, `pressylo_page_zones`, `pressylo_article_series`, `pressylo_running_live_blogs` |

**A rule that came out of the tests:** an action that changes a record never fills missing fields with something empty (`InputFields::make_optional()`). What is not sent stays as it is.

**Tests:** 185 tests inside a real WordPress, 307 small tests, 161 tests of Newsroom pages, 16 pieces of work and 260 tests of the website, all green.

## Phase 8: Advertising

**Built, Newsroom:** advertisers, orders, campaigns with goals and targets, ads with approval, places, free places by day, invoices with payments and credit notes, reports with CSV, ad networks with `ads.txt`, and rules. A sponsored article names its sponsor.

**Built, website:** 14 places in the theme, own places by block, ads chosen in the browser so that pages stay in the cache, ads between paragraphs, sponsor line, and Google AdSense and Ad Manager through a public registry. Own counting without cookies, switched off until the owner agrees.

| Kind | Names |
|---|---|
| **Screens** | `/ads`, `/ads/campaigns`, `/ads/campaigns/{id}`, `/ads/creatives`, `/ads/orders`, `/ads/orders/{id}`, `/ads/invoices`, `/ads/invoices/{id}`, `/ads/advertisers`, `/ads/availability`, `/ads/reports`, `/ads/slots`, `/ads/networks`, `/ads/rules`, `/settings/counting` |
| **Actions, sales** | `advertising.list_advertisers`, `create_advertiser`, `update_advertiser`, `list_sponsors`, `list_ad_orders`, `get_ad_order`, `create_ad_order`, `update_ad_order`, `cancel_ad_order`, `list_invoices`, `get_invoice`, `issue_invoice`, `send_invoice`, `cancel_invoice`, `credit_invoice`, `record_ad_payment` |
| **Actions, delivery** | `advertising.list_campaigns`, `get_campaign`, `create_campaign`, `update_campaign`, `start_campaign`, `pause_campaign`, `end_campaign`, `list_creatives`, `submit_creative`, `update_creative`, `approve_creative`, `reject_creative`, `list_ad_slots`, `create_ad_slot`, `update_ad_slot`, `get_ad_availability` |
| **Actions, networks and reports** | `advertising.get_ad_networks`, `update_ad_network`, `update_ads_txt`, `get_ad_report`, `get_ad_income` |
| **Tables** | `advertisers`, `ad_orders`, `ad_order_lines`, `ad_campaigns`, `ad_creatives`, `ad_slots`, `ad_campaign_slots`, `ad_daily_stats`, `ad_invoices`, `ad_payments`, `metric_events` |
| **Permissions** | `view_own_campaigns`, `manage_own_orders`, `manage_campaigns`, `approve_creatives`, `manage_ad_slots`, `manage_ad_networks`, `manage_advertisers`, `manage_ad_money`, `view_ad_reports` |
| **Block** | `pressylo/ad-slot` |
| **Hooks** | `pressylo_ad_slot`, `pressylo_register_ad_networks`, `pressylo_visits_counted` |

**Later:** classifieds in Phase 13, the place in the newsletter in Phase 10.

**Tests:** 196 tests inside a real WordPress, 307 small tests, 200 tests of Newsroom pages, 17 pieces of work and 280 tests of the website, all green.

## Phase 9: Search, AI search and analytics

**Built, search:** titles, descriptions, social cards and data for search engines from what an article already has, news sitemap, sitemaps of authors and special coverage, IndexNow, `robots.txt` with a choice for each AI service, `llms.txt`, feeds for partners, old addresses with their targets, 13 checks with repair by rule, and the list "Ready for Google News". Pressylo steps back when another SEO plugin is on.

**Built, analytics:** own counting without cookies and without names, most read, reports about the newspaper, an article and the work of the newsroom, a weekly report, and Google Analytics after consent.

| Kind | Names |
|---|---|
| **Screens** | `/search-health`, `/search-health/articles`, `/redirects`, `/redirects/missing`, `/analytics`, `/analytics/articles/{id}`, `/analytics/production`, `/settings/search`, `/settings/robots`, `/settings/feeds`, `/settings/counting` |
| **Actions, search** | `seo.check_article_seo`, `repair_article_seo`, `get_search_health`, `list_search_problems`, `list_redirects`, `list_missing_addresses`, `create_redirect`, `delete_redirect`, `list_robots`, `list_partner_feeds`, `create_partner_feed`, `delete_partner_feed` |
| **Actions, analytics** | `analytics.get_newsroom_overview`, `get_article_report`, `list_most_read`, `get_production_report` |
| **Tables** | `redirects`, `search_problems`, `partner_feeds`, `article_daily_stats`, `referrer_daily_stats`, `recent_views`, `search_terms` |
| **Permissions** | `edit_seo`, `manage_redirects`, `manage_search_access`, `view_analytics`, `view_staff_analytics` |
| **Event** | `week_ended` |
| **Filters** | `pressylo_page_data`, `pressylo_article_data`, `pressylo_search_checks`, `pressylo_sitemaps`, `pressylo_may_count_visit`, `pressylo_most_read` |

**Tests:** 219 tests inside a real WordPress, 307 small tests, 233 tests of Newsroom pages, 19 pieces of work and 280 tests of the website, all green.

**Later:** numbers of newsletters, push messages and social posts in Phase 10. Repair with AI and for the whole archive in Phase 12.

## Phase 10: Audience

**Built:** automations with a history of each run, photocards in ten designs with correct Bangla letters, social networks (Facebook, X, Telegram, LinkedIn), reader accounts with saved articles and followed topics, comments, newsletters with confirmation by email, eight email services with a log, push messages for readers, confidential news tips, polls and a contact form.

| Kind | Names |
|---|---|
| **Screens** | `/automations`, `/automations/runs`, `/social`, `/reader-accounts`, `/comments`, `/newsletters`, `/newsletters/issues/{id}`, `/subscribers`, `/push`, `/tips`, `/polls`, `/settings/photocards`, `/settings/social`, `/settings/readers`, `/settings/comments`, `/settings/push`, `/settings/email`, `/settings/email-log` |
| **Actions** | `automations.*` (7), `social_publishing.*` (10), `readers.*` (18), `comments.*` (9), `newsletters.*` (21), `web_push.*` (5), `news_tips.*` (7), `polls.*` (7), `platform.connect_email_provider` and 8 more for email. All names stand on the screen "What programs can do" |
| **Tables** | `automations`, `automation_runs`, `social_posts`, `readers`, `saved_articles`, `reader_follows`, `newsletters`, `newsletter_issues`, `subscribers`, `polls`, `news_tips`, `push_messages`, `push_subscriptions`, `push_subscription_topics` |
| **Permissions** | `manage_automations`, `create_photocards`, `manage_photocard_templates`, `publish_social`, `manage_readers`, `moderate_comments`, `manage_newsletters`, `send_newsletters`, `view_subscribers`, `manage_push`, `view_news_tips`, `manage_polls` |
| **Events** | `reader_registered`, `news_tip_received` |
| **Filters** | `pressylo_social_card`, `pressylo_newsletter_ad`, `pressylo_push_services`, `pressylo_prints_web_app_manifest`, `pressylo_reader_home` |
| **Hooks** | `pressylo_register_social_networks`, `pressylo_register_email_providers`, `pressylo_account_panel`, `pressylo_newsletter_panel`, `pressylo_reader_messages_panel`, `pressylo_push_button`, `pressylo_tips_panel` |

**Tests:** together with Phase 11.

**Later:** real accounts of social networks, email services and phones (open points 15 to 17 and 21).

## Phase 11: API, webhooks and import

**Built:** keys for programs with chosen rights, sections, addresses and an end, a list of everything programs can do, signed webhooks with repeats and a log, webhooks as a step of an automation, and the import of articles from apps, feeds, outside APIs and tables. Imported articles are drafts. A source can be allowed to publish by itself, after seven checks.

| Kind | Names |
|---|---|
| **Screens** | `/api`, `/api/documentation`, `/api/webhooks/{id}`, `/imports`, `/imports/{id}`, `/imports/items` |
| **Actions, API** | `api.list_api_keys`, `create_api_key`, `revoke_api_key`, `list_api_actions`, `list_webhooks`, `create_webhook`, `update_webhook`, `renew_webhook_secret`, `delete_webhook`, `test_webhook`, `list_webhook_deliveries`, `resend_webhook_delivery` |
| **Actions, import** | `content_import.list_import_sources`, `create_import_source`, `update_import_source`, `run_import_source`, `trust_import_source`, `stop_automatic_publishing`, `delete_import_source`, `submit_item`, `get_submitted_item`, `list_imported_items`, `accept_imported_item`, `skip_imported_item` |
| **Tables** | `api_keys`, `webhooks`, `webhook_deliveries`, `import_sources`, `imported_items` |
| **Permissions** | `manage_api`, `manage_imports`, `trust_import_sources`, `submit_items` |
| **Filters** | `pressylo_ai_text_problem`, `pressylo_sensitive_words` |

**Tests of Phases 10 and 11:** 304 tests inside a real WordPress, 308 small tests, 353 tests of Newsroom pages, 20 pieces of work and 332 tests of the website, all green.

**Later:** apps with a message of their own form (open point 24), lists of sensitive words (open point 25).

## Phase 12: AI and MCP

**Built:** AI as help in the editor, as the writer of whole drafts from given sources, as repair of descriptions and search data, and as an assistant that answers questions and prepares changes. Every task has three levels: off, suggest, automatic. AI apps such as Claude and ChatGPT connect to the newspaper with the rights of one person. Own photos can get a watermark.

| Kind | Names |
|---|---|
| **Screens** | `/assistant`, `/assistant/changes`, `/settings/ai`, `/my-account/ai-apps`, the panel "AI" in the editor |
| **Actions** | `ai.*` (30), `mcp.get_app_request`, `allow_app`, `list_mcp_connections`, `end_mcp_connection`. All names stand on the screen "What programs can do" |
| **Tables** | `ai_usage`, `ai_changes`, `ai_drafts`, `change_requests`, `mcp_connections` |
| **Permissions** | `use_ai`, `manage_ai`, `allow_automatic_publishing`, `connect_ai_apps` |
| **Services** | Anthropic, OpenAI, Google, Azure OpenAI, every service with the form of OpenAI, the AI connection of WordPress |

**Tests:** together with Phase 13.

**Later:** real keys and a public address (open points 2, 26 to 29).

## Phase 13: Extra modules

**Built:** the e-paper with a reader for its pages, classifieds that readers can send in, the setup in nine steps, the next steps on Home, taking over authors from Co-Authors Plus and PublishPress, and the choice what happens to the data when the plugin is deleted.

| Kind | Names |
|---|---|
| **Screens** | `/setup`, `/epaper`, `/epaper/{id}`, `/classifieds`, the next steps on Home |
| **Pages** | `/e-paper/`, `/e-paper/{date}/`, `/classifieds/`, `/classifieds/{kind}/`, `/classifieds/new/` |
| **Actions** | `epaper.*` (7), `classifieds.*` (6), `platform.get_setup_progress`, `save_setup_step`, `finish_setup`, `close_next_steps`, `set_uninstall_choice`, `authors.get_old_authors`, `take_over_old_authors` |
| **Tables** | `epaper_editions`, `epaper_pages`, `classifieds` |
| **Permissions** | `manage_epaper`, `manage_classifieds` |

**Tests of Phases 12 and 13:** 357 tests inside a real WordPress, 308 small tests, 410 tests of Newsroom pages, 25 pieces of work and 377 tests of the website, all green.

## Phase 14: Release preparation

**Built:** everything between the finished product and WordPress.org: the full test in `release-check.yml`, the release with one click in `release.yml`, both readme files, icon and banner in `docs/brand/wordpress/`, pictures in `tools/release/wordpress-org/`, and the [compliance report](compliance-reports/0.1.0.md).

| Found by the full test | Repair |
|---|---|
| The second page of every section said "not found" | `SiteAddresses` tells a number of a page from the number of an article |
| Feeds broke off with an error | The default of a setting asked itself |
| With a million articles, pages took up to 71 s | The day of publication has an index, lists are read from it, counting stops at 10,000. Now under 0.3 s |
| PHP 8.6 complained about the name of a constant | It has another name |
| Whoever typed at once on a new page of the Newsroom lost the place after 150 ms | The headline takes the focus only when nobody is in a field |

**Tests of the complete product:** 360 tests inside a real WordPress, 308 small tests, 410 tests of Newsroom pages, 25 pieces of work and 377 tests of the website, all green, also in Firefox and Safari: [full test 52896570913](https://github.com/FlyToRakib/pressylo/actions/runs/52896570913).

**Later:** what only the owner or a person can do: [open points](open-points.md) 30 to 41.

## After the phases: all gaps closed

**Built:** every point of the [gap list](gap-list.md) in order of importance, with the decisions of 31 December 2026 in the [open points](open-points.md). Version 1.0.0.

| New in the full test | What it measures |
|---|---|
| Load | 10,000 readers at once on servers with one, two and three processor cores, with the finished zips. Three cores carried them in all three final runs, also at a peak. Two cores carry 7,500 to 10,000, depending on the machine, one core about 6,000. Pages and live blogs stay under 0.1 s on all of them, also with more readers: only the counting of visits becomes slow and then loses some |
| Very large, people | 200,000 readers, 100,000 subscribers, 100,000 devices, 500 people of the staff, 1,000 campaigns, 10 million entries of the audit log |
| Going back | One version back and forward again, nothing is lost |
| OpenLiteSpeed | The real server with its own cache plugin |
| Phone | All pieces of work in the Newsroom once more on a phone |
| Speed | Also largest content, shift and time until an answer to a tap |

| Found by it | Repair |
|---|---|
| With 200,000 readers, finding a colleague took 2 s | `StaffIds` keeps the short list of the staff: 1 ms |
| With a million articles, publishing in a large section took 1 s | Large sections are counted in the background: 35 ms |
| A search between two days showed other days in the first minutes after installing | Only our own index answers such a search |
| On a phone, light or dark could only be changed through the search | It is also in "My account" |
| The history of photocards and live blogs showed headlines of other sections | Only who sees the article sees it. Found by reading all new code again |
| A person could change an imported article while AI worked on it, and it went online under the trust of the source | It waits for a person then |
| Two readers who renewed the same prepared list in the same instant could block each other in the database, and one saw an error page | A single query runs again after such a block, as whole transactions did already |
| Whoever left an article very quickly could leave it locked for minutes | Taking and giving back the lock never overtake each other |

**Tests of the complete product:** 430 tests inside a real WordPress, 308 small tests, 416 tests of Newsroom pages, 27 pieces of work, 27 of them also on a phone, and 459 tests of the website, all green, also in Firefox and Safari: [full test 52946930726](https://github.com/FlyToRakib/pressylo/actions/runs/52946930726). Its load test was repeated three times after a repair of the test itself. All rules of WordPress.org stand in the [compliance report](compliance-reports/1.0.0.md).
