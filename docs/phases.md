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

The screens for all of this come with the Newsroom app in Phase 3.
