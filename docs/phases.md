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
| **P4** Ads with cache plugins | Done in Phase 8, with the real delivery |
| **P6** Speed of public pages | Done in Phases 6 and 7, with the real theme |
| **P7** Doors of WordPress | Done in Phase 4, with the real rights for articles |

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

**Later, with its part:** email services with their own interface (Phase 10), "Approve" on a push message (Phase 5), the list of modules (with the first one that can be switched off).
