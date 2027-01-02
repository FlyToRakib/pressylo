# Pressylo Plugin: Architecture

> **Status:** version 19, 30 December 2026. New: results of Phases 0 to 2 (§5, §6.5, §8, §9, §26.1, §31). Names and fields of finished phases are in [phases.md](phases.md).
> **What** Pressylo does is in [pressylo.md](pressylo.md). This document says **how the plugin is built**. The theme is in [theme-architecture.md](theme-architecture.md).
> "Plan §" means a section of pressylo.md. "§" alone means a section of this document.

## Contents

**Base:** 1. Rules · 2. Folders · 3. Start-up and requests · 4. Modules · 5. Actions
**Content and people:** 6. Articles inside WordPress · 7. Access · 8. Sign-in and accounts · 9. Database
**Newsroom:** 10. Action catalogue · 11. Newsroom app
**Features:** 12. Workflow and publishing · 13. Front page and live blogs · 14. Advertising · 15. Audience and photocards · 16. Search and AI search · 17. Analytics · 18. AI · 19. API, webhooks, import · 20. MCP · 21. Email, notifications, audit log
**Theme:** 22. Theme contract
**Engine room:** 23. Jobs and events · 24. Caching · 25. Settings and files · 26. Security · 27. Outside services · 28. Lifecycle · 29. Tests, build, release
**Delivery:** 30. Reuse of proven code · 31. Phases and open proofs

---

## 1. Rules

1. **WordPress content stays WordPress content.** Articles, pages, sections, topics, media, comments and users are never copied into our tables.
2. **One action, every door.** The Newsroom, API, MCP, AI and WP-CLI call the same action.
3. **Core is also a door.** wp-admin, `wp/v2` and other plugins can change posts. So publishing rules are enforced in WordPress hooks too (§6.3).
4. **The reader never pays for the newsroom.** A public page loads no Newsroom code and stays the same for every reader, so it can be cached.
5. **Nothing leaves the site by itself.** No outside request without a setting that somebody switched on.
6. **Least code.** No ORM, event sourcing, dependency-injection library or second way of doing one thing.

---

## 2. Folders

```
plugin/
├── pressylo.php              Header, constants, requirements, start
├── uninstall.php  readme.txt  license.txt
├── config/                   Default roles, workflow templates, ad sizes, blocks per format
├── src/
│   ├── Core/                 Plugin, Container, Module, ModuleRegistry, Requirements, Lifecycle
│   ├── Extension/            Public registries and their definitions
│   ├── Platform/
│   │   ├── Actions/          Action, ActionRunner, InputValidator, AbilityRegistrar
│   │   ├── Access/           Policy, Actor, Scope, RoleRepository, CapabilityFilter
│   │   ├── Auth/             SignIn, TwoFactorCheck, passkeys, sessions, limits
│   │   ├── Accounts/         Staff accounts, invitations, suspension
│   │   ├── Data/             Database, Repository, Migration, ListQuery
│   │   ├── Rest/  Http/  Jobs/  Cache/  Crypto/  Files/  Audit/
│   │   ├── Mail/  Notifications/  Push/
│   │   ├── Newsroom/         The /newsroom page, start data, assets
│   │   ├── Setup/            Setup wizard and "next steps" (§28.1)
│   │   ├── Settings/  Search/  Health/  Privacy/  Admin/
│   ├── Modules/              One folder per module (§4)
│   └── Theme/                Public functions for themes, template loader, blocks
├── app/
│   ├── packages/data/        Client, query cache, session, waiting work
│   ├── packages/ui/          Design system
│   ├── packages/app/         List page, form, dialogs, registries
│   ├── shell/                Frame, sidebar, top bar, command palette
│   ├── modules/              Screens, same names as in PHP
│   ├── editor/               Article editor, loaded alone
│   └── sign-in/              Small bundle for sign-in pages
├── public/                   Small scripts for the website: ads, counting, live blog, reader
├── blocks/                   News blocks
├── lib/text/                 Text engine: fonts, shaping, line breaking, drawing
├── templates/                Newsroom page, emails, default website parts
├── languages/  tests/
└── build/                    Made by the build, never edited
```

**Inside a module**

```
Modules/Advertising/
├── AdvertisingModule.php     What the module registers. No business logic
├── Actions/                  One class per operation
├── Services/                 Rules and calculations. No SQL, no HTTP
├── Repositories/             All SQL
└── Schema/                   Migrations
```

---

## 3. Start-up and requests

### 3.1 Start-up

1. `pressylo.php` defines `PRESSYLO_VERSION`, `PRESSYLO_FILE` and `PRESSYLO_EXTENSION_API`, then checks WordPress, PHP, database and PHP extensions. If something is missing, it shows a notice and stops.
2. The container is made. A service is built only when it is first used.
3. Modules are registered, then `do_action( 'pressylo_register_modules', $registry )`.
4. Only active modules start.
5. `do_action( 'pressylo_loaded' )`.

A module that fails to start is switched off with a notice. The others keep running.

### 3.2 What is loaded when

| Request | Loaded |
|---|---|
| **Public page** | Theme functions, visibility rules, SEO output, ad slots. Target: under 2 ms and no query without a use |
| **`/newsroom`** | Newsroom page only. The theme does not run |
| **`/account`** | Reader module, inside the theme |
| **REST `pressylo/v1`** | Router and the one action that is asked for |
| **wp-admin** | Welcome, Status, publishing rules, link "Open in Newsroom" |
| **Job** | The one job |

A stored map tells which class belongs to which route, so a request never builds all actions. Building all of them would cost about 45 ms on every request, as measured in an earlier plugin.

### 3.3 Addresses

| Address | Use |
|---|---|
| `/newsroom/…` | Newsroom app |
| `/account/…` | Reader area |
| `/news-sitemap.xml`, `/news-sitemap-2.xml` | News sitemap |
| `/ads.txt`, `/llms.txt` | Only if switched on and no real file exists |
| `/{key}.txt` | IndexNow key, only while IndexNow is on |
| `/preview/{token}` | Article preview for people without account |
| `/latest/`, `/latest/{format}/` | All newest articles, or only one story format |
| `/newsletters/` | Sign-up, confirmation, leaving, reading an issue in the browser |
| `/corrections/`, `/coverage/{slug}/`, `/e-paper/{date}/`, `/classifieds/…`, `/tips/` | Pages of active modules |

Addresses of articles, sections and topics are in §16.10. All in this table are rewrite rules. Before one is registered, it is checked against existing pages, posts and rules. A conflict is reported in Health, and the existing page wins. Each address can be changed.

---

## 4. Modules

| Module (code name) | Needs | Off at first | Contains |
|---|---|---|---|
| `Articles` | – | Always on | Fields, formats, versions, preview, corrections |
| `Workflow` | Articles | Always on | Stages, checklists, comments, suggested changes, Inbox |
| `Assignments` | Articles | Always on | Pitches, assignments, calendar |
| `Taxonomy` | – | Always on | Sections, topics, desks |
| `Authors` | – | Always on | Profiles, bylines |
| `MediaLibrary` | – | Always on | Credits, rights, collections, uses |
| `ImageOptimization` | MediaLibrary | | WebP files for new and existing pictures, smaller photos before the upload |
| `FrontPage` | Articles | | Zones, breaking bar, menus, pages, `/latest/` |
| `LiveBlogs` | Articles | | Live updates |
| `Coverage` | Articles | | Special coverage |
| `EPaper` | – | Yes | Editions |
| `Polls` | – | Yes | Polls |
| `Advertising` | – | | Slots to invoices |
| `Classifieds` | – | Yes | Notices |
| `Readers` | – | Yes | Reader accounts |
| `Comments` | – | | Moderation |
| `Newsletters` | – | Yes | Lists, issues, subscribers |
| `WebPush` | – | Yes | Push for readers. Push for staff belongs to the fixed base and does not need it |
| `Photocards` | Articles, MediaLibrary | | Templates and automatic cards |
| `SocialPublishing` | Articles | Yes | Social posts |
| `NewsTips` | – | Yes | Tips |
| `Seo` | Articles | | Everything of §16 |
| `Analytics` | Articles | | Counting and reports |
| `Ai` | – | Yes | Providers, writing tools, assistant |
| `Api` | – | Yes | Keys, webhooks |
| `Mcp` | – | Yes | AI apps |
| `ContentImport` | Articles | Yes | Sources and items |

Switching a module off keeps its data. Tables are made when a module is first switched on.

`Accounts`, `Access` and `Platform` in the action catalogue (§10) are not modules. They are the fixed base and cannot be switched off.

### 4.1 Names

Names follow the news industry, WordPress's coding standards, and PSR-4 for namespaces. **Each kind of name has exactly one form:**

| Kind | Form | Example |
|---|---|---|
| Namespace, class | `Pressylo\Modules\{Module}\{Noun}` | `Pressylo\Modules\Coverage\CoveragePackage` |
| Action | `{module}.{verb}_{noun}` | `articles.publish_article` |
| REST | `pressylo/v1/{module}/{verb}-{noun}` | `pressylo/v1/articles/publish-article` |
| Ability | `pressylo/{verb}-{noun}` | `pressylo/publish-article` |
| Permission | `{verb}_{noun}`, saved with prefix | `pressylo_manage_sections` |
| Table | `{prefix}pressylo_{plural}` | `wp_pressylo_live_updates` |
| Option | `pressylo_{module}_settings` | `pressylo_advertising_settings` |
| Event hook | `pressylo_{noun}_{past tense}` | `pressylo_article_published` |
| Theme function | `pressylo_get_{noun}` | `pressylo_get_byline` |
| Block | `pressylo/{noun}` | `pressylo/key-points` |
| CSS class | `pressylo-{noun}` | `pressylo-ad-slot` |
| Button | Verb and noun | "Publish article" |

**Menu and code.** Where the short menu word differs from the module, only this list is valid:

| In the menu | Module | REST |
|---|---|---|
| Sections, Topics, Desks | `Taxonomy` | `taxonomy` |
| Media | `MediaLibrary` | `media-library` |
| Front page, Breaking news, Pages, Menus | `FrontPage` | `front-page` |
| Special coverage | `Coverage` | `coverage` |
| E-paper | `EPaper` | `e-paper` |
| Push | `WebPush` | `web-push` |
| Social | `SocialPublishing` | `social-publishing` |
| Overview, Orders, Campaigns, Creatives, Ad slots, Advertisers, Invoices | `Advertising` | `advertising` |
| Pitches, Assignments, Calendar | `Assignments` | `assignments` |
| Search health | `Seo` | `seo` |

All other modules have the same name everywhere. `names-and-secrets` (§29.1) checks forms, prefixes and this list for each finished part.

---

## 5. Actions

### 5.1 Description

| Part | Meaning |
|---|---|
| `name` | `articles.publish_article` |
| `input`, `output` | JSON Schema. Unknown fields are refused |
| `permission` | A capability, and how to find the record's scope |
| `effect` | `read`, `write`, `destructive` |
| `needs_confirmation` | AI and MCP only prepare it, a person confirms (§20) |
| `needs_step_up` | Second step now: permanent deletion, roles, keys, cancelling an invoice |
| `is_interactive_only` | Only in the signed-in Newsroom |
| `audit_group` | `editorial`, `administration`, `money` or `security` (§21.2). Required for every write, unless `is_audited` is `false` |

### 5.2 Order of every call

```
who is asking → rate limit → permission → second step → validate
→ step-up → transaction( run with scope + audit entry ) → events → answer
```

- Emails, webhooks and jobs start only after the transaction is saved.
- WordPress's own hooks (`save_post`, `transition_post_status`) run **inside** the transaction. So our listeners on them only collect work and never contact anything outside.
- **Two people editing:** records carry `lock_version`. A save with an old version is refused and shows a comparison. Forms with a button "Save" stay open when somebody else saves: what was typed stays, and a button shows the new version (`FormOfVersion` in `packages/app`).
- **Repeated requests:** creating, publishing, sending and money accept an idempotency key.
- **Locks for money and sold slots:** the row is locked first, always in the same order. An action does this in `Action::lock()`, which runs at the start of the transaction, before anything is read.

### 5.3 REST form

`POST /wp-json/pressylo/v1/{module}/{operation}` for writes, `GET` for reads. Example: `POST pressylo/v1/articles/publish-article`. Lists share one format: `filter`, `sort`, `cursor`, `limit` (100 at most) and `fields`.

Errors are the same everywhere: `code`, `message`, `field_errors`, `reference`. Never SQL, paths or traces.

Actions are registered as WordPress Abilities (`pressylo/publish-article`), only on requests that need them, and are **not** marked public for the standard MCP server.

---

## 6. Articles inside WordPress

### 6.1 Mapping

| Pressylo | WordPress |
|---|---|
| Headline, body, standfirst | `post_title`, `post_content`, `post_excerpt` |
| State | `draft`, `pending`, `future`, `publish`, `private`, `trash` |
| Main image | Featured image |
| First staff author of the byline | `post_author` |
| Everything else | One row in `article_details`, made by `save_post` for every post |

**Settings of a section or topic** (workflow, ads, excerpt rule, layout, sponsor) lie in WordPress's term meta. They are always read with the term, never searched.

**Name, logo, icon, language and time zone** are WordPress's own options. `update_settings` changes those, and we keep no copy. The other parts of the brand lie in the option `pressylo_brand` (§11.6).

Posts that existed before Pressylo get their row from a background job. Until then, default values apply, so nothing is missing.

### 6.2 Stage and state

| Stage | Post status |
|---|---|
| `writing`, `returned` | `draft` |
| `section_edit`, `copy_edit`, `fact_check`, `legal_review`, `ready` | `pending` |
| `scheduled` | `future` |
| `published` | `publish` |
| `spiked` | `draft`, hidden from normal lists |

If another plugin or wp-admin changes the status, the stage follows. The post status always wins, so both can never contradict each other for long.

### 6.3 Rules that also hold in core

| Hook | Enforces |
|---|---|
| `map_meta_cap` | Edit, delete and publish one post only inside the person's scope |
| `user_has_cap` | Adds Pressylo permissions from the role (§7.1) |
| `wp_insert_post_data` | A signed-in person without the right to publish this article: status becomes `pending`. An article under embargo cannot become public, whoever asks |
| `rest_pre_insert_post` | The same, with a readable error |
| `pre_trash_post`, `pre_delete_post` | Published articles are deleted only by people with that right |
| `transition_post_status` | Collects events: published, updated, unpublished |

Calls without a signed-in person, such as WordPress's own scheduled publishing or other plugins, are allowed except for embargo. **Proof P7** tests every door: Newsroom, wp-admin, quick edit, bulk edit, `wp/v2`, XML-RPC and WP-CLI.

### 6.4 Visibility

One class, `ArticleVisibility`, answers "may this person or the public see this article?". It is used by theme functions, REST, feeds, sitemap, search, related lists, newsletters, push, social, AI, MCP and webhooks. Each of these has a test with a draft, an embargoed, a retracted and an expired article.

### 6.5 Editor

- WordPress's `@wordpress/block-editor` inside our screen, with core blocks and news blocks, loaded only there. WordPress documents this use of the package.
- Saves the same block text as wp-admin. Editing in both places works and uses WordPress's own post lock.
- Drafts save every few seconds after a change. Published articles save as a WordPress autosave until somebody presses Update.
- **Proof P1 is passed.** The editor shows its text in an inner frame with its own styles, so this one screen needs a little more in its security policy (§26.1). It never allows foreign scripts.

---

## 7. Access

### 7.1 Where rights are stored

| Part | Where | Why |
|---|---|---|
| WordPress role `pressylo_reporter`… | WordPress roles, **only with the core rights it needs** | Core understands it, everything stays compatible |
| Pressylo permissions of each role | Option `pressylo_roles`, not autoloaded, in the object cache | WordPress loads all roles on every page. More than 70 permissions for each role there would slow the public site |
| Scope and end date | Table `access_scopes` | Per person |

`current_user_can( 'pressylo_manage_campaigns' )` works everywhere, through the `user_has_cap` filter. WordPress administrators have every permission.

### 7.2 Permissions

Each is a capability with the prefix `pressylo_`.

| Group | Permissions |
|---|---|
| **General** | `access_newsroom` |
| **Articles** | `create_articles`, `edit_own_articles`, `edit_articles`, `edit_published_articles`, `publish_articles`, `publish_breaking_news`, `unpublish_articles`, `delete_articles`, `manage_corrections`, `share_previews`, `set_embargo` |
| **Workflow** | `submit_pitches`, `manage_assignments`, `approve_section_edit`, `approve_copy_edit`, `approve_fact_check`, `approve_legal_review`, `spike_articles`, `manage_workflows` |
| **Site** | `manage_front_page`, `manage_breaking_bar`, `manage_live_blogs`, `manage_coverage`, `manage_pages`, `manage_menus`, `manage_sections`, `manage_topics`, `manage_epaper`, `manage_polls`, `manage_appearance` |
| **Library** | `upload_media`, `manage_media`, `manage_authors` |
| **Audience** | `moderate_comments`, `manage_newsletters`, `send_newsletters`, `view_subscribers`, `manage_push`, `publish_social`, `create_photocards`, `manage_photocard_templates`, `view_news_tips`, `manage_readers` |
| **Advertising** | `view_own_campaigns`, `manage_own_orders`, `manage_campaigns`, `approve_creatives`, `manage_ad_slots`, `manage_ad_networks`, `manage_advertisers`, `manage_ad_money`, `view_ad_reports`, `manage_classifieds` |
| **Growth** | `edit_seo`, `manage_redirects`, `manage_search_access`, `view_analytics`, `view_staff_analytics` |
| **Automation** | `manage_automations`, `use_ai`, `manage_ai`, `manage_imports`, `trust_import_sources`, `submit_items`, `allow_automatic_publishing`, `manage_api`, `connect_ai_apps`, `publish_through_ai_apps` |
| **Administration** | `manage_people`, `manage_roles`, `manage_desks`, `manage_settings`, `manage_cache`, `view_audit_log`, `export_data`, `view_health` |

### 7.3 Default roles and core rights

| Role (key) | Core rights | Scope at first |
|---|---|---|
| Owner (`owner`) | All rights for posts, pages, categories, comments, uploads | All |
| Newsroom Administrator (`newsroom_admin`) | As Owner | All |
| Editor-in-Chief (`editor_in_chief`) | As Owner, without settings. Sees the editorial part of the audit log | All |
| Managing Editor (`managing_editor`) | Edit, publish and delete others' posts | All |
| Section Editor (`section_editor`) | As Managing Editor | Chosen sections |
| Copy Editor (`copy_editor`) | Edit others' posts | All |
| Fact-Checker (`fact_checker`) | Read | All |
| Reporter (`reporter`) | Edit and delete own unpublished posts, upload | Own |
| Contributor (`contributor`) | Edit own unpublished posts, upload | Own assignments |
| Photo Editor (`photo_editor`) | Upload, edit others' media | All |
| Audience Editor (`audience_editor`) | Read | All |
| Community Moderator (`community_moderator`) | Moderate comments | All |
| Advertising Manager (`advertising_manager`) | Upload. Sees the money part of the audit log | All |
| Advertising Sales (`advertising_sales`) | Upload | Own clients |
| Advertiser (`advertiser`) | `read` | Own company |
| Reader (`reader`) | `read` | Own account |

**Parts of an article:** `edit_seo` alone changes the words for search engines, the address and the social headline, `manage_media` alone the series of pictures (`ArticleAccess::can_change()`). Both wait while somebody has the article open.

No Pressylo role gets `manage_options`, `unfiltered_html`, `edit_users`, `install_plugins`, `edit_theme_options` or similar. The Newsroom changes menus and theme settings through actions with their own permission instead.

### 7.4 Decision

`Policy::can( Actor $actor, string $permission, ?RecordScope $record )`:
1. Is the account active and the role not expired?
2. Does one of the roles have the permission?
3. Does the record lie in the scope of **that** role: all, desk, sections, own?

**Lists:** every repository read needs a scope object. A list without one does not pass static analysis. Records outside answer "not found".

### 7.5 Custom roles

Stored like default roles with the key `custom_{name}`. The editor shows permissions by module, needs step-up, and refuses: rights the editor does not have, WordPress administration rights, removing the last Owner, and changes to one's own role. `delete_role` needs another role for the people who still have it, and that role follows the same limits.

---

## 8. Sign-in and accounts

### 8.1 Sign-in

The order of the checks is fixed:

1. `POST pressylo/v1/sign-in`: count attempts per account and per address. Too many: wait.
2. `wp_authenticate()` checks the password. Core's `authenticate` filter runs, so limit and security plugins can refuse. An unknown name takes as long as a known one.
3. Account suspended or expired: same message as a wrong password.
4. Second step, if the role needs it or the person has set it up.
5. Only now `wp_set_auth_cookie()`, then `wp_login`. A failure fires `wp_login_failed`.

**Passkeys** use our own small verifier and also pass the `authenticate` filter before a session starts. `wp-login.php` asks for the second step too, so it is not a way around.

### 8.2 Staff

| Step | How |
|---|---|
| Create | Action with `manage_people`, interactive only, `wp_insert_user()`, role chosen, not above one's own |
| Invite | Email with WordPress's password-reset key. It lets the person set a password. Then they sign in |
| Suspend | Sessions and keys end at once. Articles stay. Open assignments are listed for handover |
| Leave | Author profile stays public or is hidden, as chosen |

### 8.3 Readers

| Step | How |
|---|---|
| Register | Module on **and** WordPress "Anyone can register" on. Otherwise the route does not exist. Then `register_new_user()`, after WordPress's own `registration_errors` filter and our limits |
| Role | For this one call the default role is forced to `reader`. It is never read from the request |
| Username | Random, and so is the public address name, so no email or real name leaks |
| Confirm | WordPress's email with the link to set a password |
| Sign-in | §8.1, returning to `/account` or the article |
| Not confirmed | Deleted after 7 days, only if it has the Reader role alone and no content |
| Delete | Confirmed with password. Personal data is removed. Comments as set |

**In the page:** a cookie without personal content tells the script that a reader is signed in. The script then asks once for name, saved and followed items. The HTML stays the same for all.

---

## 9. Database

### 9.1 Rules for every table

- Name `{prefix}pressylo_{plural}`, InnoDB, `$wpdb->get_charset_collate()`, made with `dbDelta()`.
- `id` BIGINT UNSIGNED unless a natural key is given. `created_at`, `updated_at`, and `created_by` and `lock_version` where people edit.
- `*_at` in UTC, as `DATETIME`, never `TIMESTAMP`, because that ends in the year 2038. `*_on` for days (`DATE`), `*_amount` BIGINT in the smallest unit, `is_*` for yes/no.
- States are short text checked by a PHP enum.
- `*_encrypted` for secrets, `*_hash` for lookup.
- "U" means unique. No database foreign keys, because `dbDelta()` does not support them. A nightly check finds orphans.

### 9.2 Editorial

| Table | Main columns | Keys |
|---|---|---|
| `article_details` | `id` (number of the post), `stage`, `story_format`, `main_section_id`, `desk_id`, `post_status` and `published_at` (copies for lists), `review_limits` (limits until a person has read it, §20), `author_id`, `priority`, `due_at`, `embargo_until`, `expires_at`, `expiry_action` (unlist, unpublish), `is_breaking`, `is_exclusive`, `is_sponsored`, `sponsor_id`, `ad_mode` (all, own_only, none), `has_paid_links`, `lead_media`, `format_fields`, `search_settings`, `related_ids`, `place_name`, `kicker`, `dateline`, `source_name`, `front_headline`, `social_headline`, `label`, `word_count`, `push_mode` (auto, off), `ai_use` (none, assisted, written), `ai_fields`, `needs_review`, `reviewed_by`, `reviewed_at`, `updated_public_at`, `retracted_at`, `lock_version` | Primary `id` · (`stage`, `due_at`) · (`post_status`, `published_at`, `id`) · (`main_section_id`, `post_status`, `published_at`, `id`) · (`author_id`, `stage`, `published_at`, `id`) · (`updated_at`, `id`) · (`needs_review`, `published_at`) · (`embargo_until`) · (`expires_at`) |
| `article_terms` | Copy for public lists of sections and topics: `term_id`, `published_at`, `article_id`. Only published articles | Primary (`term_id`, `published_at`, `article_id`) · `article_id` |
| `article_search` | `article_id`, `published_at`, `search_text` (title, short text, content, names). Only published articles | Primary `article_id` · (`published_at`, `article_id`) · FULLTEXT `search_text` |
| `media_details` | `attachment_id`, `media_type`, `uploaded_by`, `search_text`, `credit`, `source_name`, `licence`, `licence_ends_on`, `focal_x`, `focal_y` | U `attachment_id` · (`licence_ends_on`) |
| `media_uses` | `attachment_id`, `article_id` | Primary (`attachment_id`, `article_id`) · `article_id` |
| `article_bylines` | `article_id`, `author_profile_id`, `credit_role`, `position` | U (`article_id`, `author_profile_id`, `credit_role`) · (`author_profile_id`, `article_id`) |
| `author_profiles` | `user_id` or NULL, `display_name`, `slug`, `job_title`, `biography`, `expertise`, `photo_id`, `desk_id`, `links`, `is_public` | U `slug` · U `user_id` |
| `desks` | `name`, `lead_user_id`, `section_ids` | – |
| `desk_members` | `desk_id`, `user_id` | U (`desk_id`, `user_id`) |
| `assignments` | `title`, `brief`, `section_id`, `desk_id`, `assignee_id`, `photographer_id`, `article_id`, `status` (pitched, refused, offered, accepted, declined, completed, cancelled), `due_at`, `length_words`, `place_name`, `attachment_ids`, `decision_reason` | (`assignee_id`, `status`) · (`photographer_id`, `status`) · (`section_id`, `status`) · (`desk_id`, `status`) · `article_id` · `due_at` |
| `editorial_comments` | `article_id`, `parent_id`, `quote` (the words it is about), `body`, `mentioned_ids`, `resolved_at`, `resolved_by` | (`article_id`, `id`) |
| `checklist_items` | `article_id`, `item_key`, `checked_by`, `checked_at` | U (`article_id`, `item_key`) |
| `stage_changes` | `article_id`, `from_stage`, `to_stage`, `user_id`, `reason` | (`article_id`, `id`) · (`to_stage`, `created_at`) |
| `pending_edits` | `article_id`, `changes` (headline, standfirst, content), `note`, `base_version`, `status`, `decided_by`, `decision_reason` | (`article_id`, `status`) · (`status`, `id`) |
| `preview_links` | `article_id`, `token_hash`, `expires_at`, `revoked_at` | U `token_hash` · `article_id` |

- `lead_media` (video, audio or gallery), `format_fields` (rating, claim and verdict, person) and `search_settings` (own title, description, index rule, excerpt rule, original address) are JSON. They are read only with their article, and no list filters by them.
- **Search:** first the newest 5,000 articles, then the newest 20,000, and only when there are still too few hits the full-text index over all. So frequent words, which are slow in every full-text index, never reach it. A word with fewer than 25 hits in the newest 5,000 is rare and goes to the index at once. 200 hits are enough. In between, a word in about 3,000 of a million articles took 0.3–0.85 s (P2), so results are kept in the cache and searches are limited per visitor.
- **Counting** stops at 10,000 articles. Readers only see "Older" and "Newer", and older pages still open by their address. The largest sections come from the numbers that WordPress keeps.
- **What WordPress itself does slowly** gets a short answer: the date of the last change for feeds comes from `article_details`, and the months of the block "Archives" are remembered until an article of a new month comes, at most for a day.
- `media_uses` is filled when an article is saved. It answers "where is this picture used?", and warns before a licence ends or a file is deleted. Collections are a private WordPress taxonomy, `pressylo_collection`.

### 9.3 Publishing

| Table | Main columns | Keys |
|---|---|---|
| `front_page_versions` | `page_key` (front or section id, with the language on multilingual sites), `layout_key`, `zone_settings` (JSON: order, hidden, name, section, look, number), `status` (draft, scheduled, live, old), `goes_live_at`, `published_by` | (`page_key`, `status`, `goes_live_at`) |
| `front_page_placements` | `version_id`, `zone_key`, `position`, `article_id`, `fill_mode`, `fill_rule`, `pinned_until`, `headline` | (`version_id`, `zone_key`, `position`) · `article_id` |
| `coverage_packages` | `title`, `slug`, `introduction`, `cover_id`, `status`, `live_article_id`, `timeline` | U `slug` |
| `coverage_articles` | `package_id`, `article_id`, `position` | U (`package_id`, `article_id`) · `article_id` |
| `live_updates` | `article_id`, `headline`, `body`, `author_profile_id`, `is_key_moment`, `is_pinned`, `published_at`, `deleted_at` | (`article_id`, `published_at`, `id`) |
| `corrections` | `article_id`, `correction_type`, `body`, `published_at`, `approved_by` | (`article_id`, `published_at`) · `published_at` |
| `epaper_editions` | `edition_on`, `edition_name`, `file_id` (the PDF), `pdf_state`, `problem`, `status`, `published_at`. The first page is the cover | U (`edition_on`, `edition_name`) |
| `epaper_pages` | `edition_id`, `page_number`, `image_id` (own picture) or `file_name` (made from the PDF), `width`, `height`, `title` | U (`edition_id`, `page_number`) |
| `polls`, `poll_options` | `question`, `status`, `ends_at`, `published_at`; `answer`, `position`, `vote_count` | (`status`, `published_at`) · `poll_id` |
| `poll_votes` | `poll_id`, `voter_hash`, `voted_on`. Which answer was chosen is not kept | Primary (`poll_id`, `voter_hash`) · `voted_on` |

### 9.4 Advertising

| Table | Main columns | Keys |
|---|---|---|
| `advertisers` | `name`, `category`, `contact_name`, `email`, `phone`, `address`, `tax_number`, `sales_user_id`, `is_active`, `gets_report` | (`sales_user_id`, `is_active`) · `is_active` · `name` |
| `ad_orders` | `order_number`, `advertiser_id`, `sales_user_id`, `status`, `starts_on`, `ends_on`, `currency`, `net_amount`, `discount_amount`, `tax_rate`, `tax_amount`, `total_amount`, `note` | `order_number` · (`advertiser_id`, `status`) · (`sales_user_id`, `status`) · `status` |
| `ad_order_lines` | `order_id`, `position`, `line_type` (campaign, sponsored_article, photocard_sponsor, notice, other), `label`, `campaign_id`, `price_model`, `quantity`, `unit_amount`, `amount` | (`order_id`, `position`) · `campaign_id` |
| `ad_campaigns` | `name`, `advertiser_id` and `order_id` (0 for networks and house ads), `sales_user_id`, `status`, `priority_tier`, `price_model`, `unit_amount`, `starts_at`, `ends_at`, `impression_goal`, `click_goal`, `budget_amount`, `daily_limit`, `is_even`, `weight`, `present_weight`, `frequency_cap`, `targeting`, `delivered_impressions`, `delivered_clicks`, `stopped_at`, `stop_reason` | (`status`, `starts_at`) · (`advertiser_id`, `status`) · `order_id` · (`sales_user_id`, `status`) · `stopped_at` · `name` |
| `ad_creatives` | `campaign_id`, `advertiser_id`, `sales_user_id`, `creative_type`, `size`, `media_id`, `phone_size`, `phone_media_id`, `headline`, `body`, `target_url`, `alt_text`, `paid_by`, `network_key`, `network_unit`, `weight`, `review_status`, `review_note`, `link_problem` | (`campaign_id`, `review_status`) · `review_status` · `advertiser_id` · `sales_user_id` · `media_id` · `phone_media_id` |
| `ad_slots` | `slot_key`, `name`, `is_own`, `sizes` for phone, tablet and desktop, `is_active`, `is_exclusive`, `rate_amount`, `rate_model`. Only own places and changed ones have a row. All others come from the theme | U `slot_key` |
| `ad_campaign_slots` | `campaign_id`, `slot_key` | Primary (`campaign_id`, `slot_key`) · `slot_key` |
| `ad_daily_stats` | `campaign_id`, `stat_on`, `creative_id`, `slot_key`, `device`, `loaded_count`, `viewable_count`, `click_count` | Primary (`campaign_id`, `stat_on`, `creative_id`, `slot_key`, `device`) · (`stat_on`, `slot_key`) |
| `ad_invoices` | `sequence`, `invoice_number`, `order_id`, `advertiser_id`, `sales_user_id`, `credits_invoice_id`, `status`, `parties` and `invoice_lines` (copies), amounts, `tax_name`, `tax_rate`, `paid_amount`, `credited_amount`, `issued_on`, `due_on`, `sent_at`, `note` | U `sequence` · `invoice_number` · `order_id` · (`advertiser_id`, `status`) · (`sales_user_id`, `status`) · (`status`, `due_on`) · `issued_on` |
| `ad_payments` | `invoice_id`, `paid_on`, `amount`, `method`, `reference` | `invoice_id` |
| `classifieds` | `category`, `title`, `body`, `contact`, `price_text`, `status`, `starts_on`, `ends_on` | (`status`, `category`, `ends_on`) |

### 9.5 Audience

| Table | Main columns | Keys |
|---|---|---|
| `newsletters` | `name`, `slug`, `description`, `design`, `is_scheduled`, `schedule`, `fill_rule`, `is_automatic`, `counts_opens`, `is_active`, `next_issue_at` | U `slug` · (`is_active`, `next_issue_at';`) |
| `newsletter_issues` | `newsletter_id`, `subject`, `introduction`, `article_ids`, `status`, `send_at`, `started_at`, `finished_at`, `html`, `plain_text`, `total_count`, `sent_count`, `failed_count`, `open_count`, `click_count`, `last_subscriber_id`, `retry_count`, `retry_at`, `ad_id`, `problem` | (`newsletter_id`, `status`, `send_at`) · (`status`, `send_at';`) |
| `subscribers` | `email`, `email_hash`, `user_id`, `name`, `language`, `status`, `confirmed_at`, `consent_text` | U `email_hash` · U `user_id` · `status` |
| `subscriptions` | `newsletter_id`, `subscriber_id`, `status`, `waiting_issue_id`, `changed_at` | Primary (`newsletter_id`, `subscriber_id`) · (`newsletter_id`, `status`, `subscriber_id`) |
| `saved_articles` | `user_id`, `article_id`, `created_at` | Primary (`user_id`, `article_id`) |
| `readers` | `user_id`, `status`, `last_visit_at` | Primary `user_id` · (`status`, `created_at`) |
| `reader_follows` | `user_id`, `followed_type`, `followed_id` | Primary (`user_id`, `followed_type`, `followed_id`) |
| `push_subscriptions` | `user_id` or NULL, `session_id` (a device of the staff ends with its session), `endpoint_hash`, `endpoint`, `keys_encrypted`, `audience` (staff, reader), `wants_breaking`, `language`, `sent_on`, `sent_count` (of that day), `last_seen_at`. Made with the fixed base | U `endpoint_hash` · `user_id` · (`audience`, `wants_breaking`, `id`) |
| `push_subscription_topics` | `subscription_id`, `followed_type` (section, topic, author), `followed_id` | Primary (`followed_type`, `followed_id`, `subscription_id`) · `subscription_id` |
| `push_messages` | `article_id`, `title`, `body`, `target_url`, `audience`, `status`, `finished_at`, `sent_count`, `click_count`, `last_subscription_id`, `problem`. `audience`: breaking, followers, everyone | U (`article_id`, `audience`) · (`status`, `id';`) |
| `photocard_templates` | `template_key`, `name`, `design`, `settings`, `is_active` | U `template_key';` |
| `photocards` | `article_id`, `template_key`, `size`, `fields`, `source_hash`, `file_name`, `status`, `problem`, `is_automatic`, `is_edited`. `file_name`: the picture lies in the uploads folder, not in the media library | (`article_id`, `size`) · (`status`, `id`) · `created_at';` |
| `social_posts` | `article_id`, `account_id`, `network`, `text`, `image`, `photocard_id`, `status`, `send_at`, `attempts`, `sent_at`, `sent_headline`, `is_outdated`, `remote_id`, `remote_url`, `problem` | U (`article_id`, `account_id`) · (`status`, `send_at';`) |
| `news_tips` | `subject_encrypted`, `body_encrypted`, `contact_encrypted`, `files_encrypted`, `file_count`, `status`, `assigned_to`, `assignment_id` | (`status`, `created_at';`) |

### 9.6 Growth and automation

| Table | Main columns | Keys |
|---|---|---|
| `metric_events` | `received_at`, `payload`, `visitor_day_hash` | `id` only: written fast, read in order |
| `article_daily_stats` | `stat_on`, `article_id`, `view_count`, `visit_count` (visits that began here), `read_seconds`, `scroll_sum`, `phone_count` | Primary (`stat_on`, `article_id`) · (`article_id`, `stat_on`) |
| `referrer_daily_stats` | `stat_on`, `article_id`, `source`, `view_count` | Primary (`stat_on`, `article_id`, `source`) |
| `recent_views` | `viewed_at` in steps of five minutes, `article_id`, `view_count`. Kept 25 hours | Primary (`viewed_at`, `article_id`) |
| `search_terms` | `stat_on`, `term`, `search_count`. Shown from 3 searches on, kept 180 days | Primary (`stat_on`, `term`) |
| `redirects` | `path_hash`, `path`, `target`, `status_code`, `hit_count`, `is_missing` | U `path_hash` |
| `checked_links` | `address_hash`, `address`, `failed_count`, `checked_at`. Links in articles that were tried; broken after two failures | U `address_hash` · `checked_at` |
| `search_problems` | `article_id`, `check_key`, `found_at` | U (`article_id`, `check_key`) · (`check_key`, `article_id`) |
| `partner_feeds` | `name`, `key_hash`, `section_id`, `has_full_text`, `last_used_on` | U `key_hash` |
| `ai_usage` | `used_on`, `user_id`, `feature`, `provider`, `model`, `input_count`, `output_count`, `request_count`, `cost_micro` | U (`used_on`, `user_id`, `feature`, `model`) |
| `ai_changes` | `article_id`, `task`, `old_values`, `new_values`, `is_automatic`, `undone_at`. So each change of AI can be taken back | `article_id` · `created_at` |
| `ai_drafts` | `article_id`, `kind` (article, translation), `input`, `work` (finished steps), `claims`, `open_count`, `step`, `status`, `problem` | U `article_id` · `status` |
| `api_keys` | `name`, `key_hash`, `key_hint`, `user_id`, `permissions`, `section_ids`, `allowed_addresses`, `expires_at`, `last_used_at`, `revoked_at` | U `key_hash` · `user_id';` |
| `webhooks` | `name`, `url`, `events`, `secret_encrypted`, `old_secret_encrypted`, `old_secret_until`, `status`, `failure_count`, `last_code`, `last_sent_at`. The old secret is valid for one more day | – |
| `webhook_deliveries` | `webhook_id`, `event`, `delivery_key`, `payload`, `status`, `attempt_count`, `next_try_at`, `response_code`, `problem` | (`status`, `next_try_at`) · (`webhook_id`, `id`) · `created_at';` |
| `mcp_connections` | `user_id`, `client_id`, `client_name`, `client_host`, `redirect_uri`, `may_save_drafts`, `may_publish`, `code_hash`, `code_challenge`, `token_hash`, `token_expires_at`, `refresh_hash`, `old_refresh_hash`, `refreshed_at`, `expires_at`, `last_used_at`, `revoked_at` | U `code_hash` · U `token_hash` · U `refresh_hash` · `old_refresh_hash` · `user_id` |
| `change_requests` | `user_id`, `origin` (assistant, app), `origin_name`, `action`, `input`, `preview`, `reason`, `status`, `result`, `expires_at` | (`user_id`, `status`) · `created_at` |
| `connected_accounts` | `service`, `name`, `credentials_encrypted`, `status`, `expires_at` | (`service`, `status`) |
| `import_sources` | `name`, `source_type`, `url`, `secret_encrypted`, `api_key_id`, `rules`, `rights`, `result_mode`, `is_indexed_before_review`, `is_trusted`, `trusted_by`, `hourly_limit`, `daily_limit`, `minutes_between`, `next_run_at`, `last_run_at`, `last_problem`, `failure_count`, `status` | (`status`, `next_run_at`) · `api_key_id';` |
| `imported_items` | `source_id`, `item_hash`, `title`, `original_url`, `url_hash`, `payload`, `article_id`, `article_version`, `status`, `wait_reason`, `published_at`. States: received, working, draft, idea, waiting, published, skipped | U (`source_id`, `item_hash`) · (`status`, `id`) · (`source_id`, `published_at`) · (`source_id`, `created_at`) · `article_id` · `url_hash` · `created_at';` |
| `automations` | `name`, `trigger_event`, `schedule`, `conditions`, `steps`, `is_active`, `user_id`, `next_run_at`, `pause_reason` | (`is_active`, `next_run_at';`) |
| `automation_runs` | `automation_id`, `event_key`, `event`, `article_id`, `status`, `results`. Kept 90 days | U (`automation_id`, `event_key`) · (`status`, `id`) · `created_at';` |

### 9.7 Platform

| Table | Main columns | Keys |
|---|---|---|
| `audit_log_entries` | `entry_group` (editorial, administration, money, security), `actor_id`, `actor_name`, `surface` (newsroom, wp_admin, api, mcp, ai, automation, import, system), `surface_id` (key, connection or automation), `address`, `action`, `record_type`, `record_id`, `record_label`, `changes` (JSON), `revision_id`, `reason`, `request_id`, `line_count` (lines of the same action, only in the first of them; the others have 0), `created_at`. Only additions | (`record_type`, `record_id`, `id`) · (`actor_id`, `id`) · (`action`, `id`) · (`entry_group`, `created_at`) · `created_at` · `request_id` |
| `notifications` | `user_id`, `type`, `event_key`, `record_type`, `record_id`, `content` (JSON: names and title, no finished text), `group_key`, `push_after`, `email_after`, `read_at`, `closed_at`, `created_at` | U (`user_id`, `event_key`) · (`user_id`, `read_at`, `id`) · (`record_type`, `record_id`) · `push_after` · `email_after` · `created_at` |
| `notification_preferences` | `user_id`, `type`, `channel`, `is_on`. Only what differs from the start value of the role | U (`user_id`, `type`, `channel`) |
| `message_templates` | `type`, `channel`, `language`, `subject`, `body` | U (`type`, `channel`, `language`) |
| `email_log_entries` | `user_id`, `recipient_encrypted`, `recipient_hash`, `subject`, `content_encrypted` until it is sent, `type`, `provider`, `record_type`, `record_id`, `status`, `priority`, `attempts`, `error`, `send_after`, `claim`, `claimed_until`, `sent_at` | (`status`, `priority`, `id`) · `recipient_hash` · (`record_type`, `record_id`) |
| `email_suppressions` | `address_hash`, `reason` (bounce, complaint, left), `created_at` | U (`address_hash`, `reason`) |
| `access_scopes` | `user_id`, `role_key`, `scope_type`, `scope_id`, `ends_at` | U (`user_id`, `role_key`, `scope_type`, `scope_id`) · (`scope_type`, `scope_id`) |
| `two_factor_methods` | `user_id`, `method_type`, `secret_encrypted`, `code_hash` for recovery codes, `last_time_step`, so a code works once | (`user_id`, `method_type`) |
| `passkeys` | `user_id`, `credential_id_hash`, `credential_id`, `public_key`, `algorithm`, `signature_counter`, `name`, `last_used_at` | U `credential_id_hash` · `user_id` |
| `access_tokens` | Codes by email, sign-ins that wait for the second step, passkey challenges: `purpose`, `token_hash`, `subject_type`, `subject_id`, `details_encrypted`, `expires_at`, `used_at` | U `token_hash` · (`purpose`, `subject_type`, `subject_id`) · `expires_at` |
| `rate_limits` | `bucket_hash`, `hit_count`, `resets_at` | Primary `bucket_hash` · `resets_at` |
| `idempotency_keys` | A repeated request gets the first answer again: `key_hash`, `request_hash`, `result_encrypted`, `expires_at` (7 days) | U `key_hash` · `expires_at` |
| `background_jobs` | State of long work: `job_type`, `arguments`, `position`, `done_count`, `total_count`, `status`, `priority`, `attempt_count`, `run_after`, `claim`, `claimed_until`, `error_reference` | (`status`, `run_after`) · (`job_type`, `status`) |
| `saved_views` | `user_id`, `screen`, `name`, `filters`, `is_shared` | (`user_id`, `screen`) |
| `database_migrations` | `migration_key`, `applied_at` | U `migration_key` |

The audit log has no hashes and no chain of seals: against someone with access to the database they would not help, and in the Newsroom no entry can be changed (§21.2).

### 9.8 Growth

| Table | After 10 years, large paper | Measure |
|---|---|---|
| `article_details` | 1 million | Index for every list |
| `article_daily_stats` | Could be hundreds of millions | Rows only for days with views. After 13 months, days are joined into months |
| `ad_daily_stats` | About 20 million | Same |
| `metric_events` | Always small | Emptied every minute |
| `audit_log_entries` | 10 million | About 10,000 entries a day, 1 to 10 years by group (§21.2) |
| `notifications` | Under 5 million | 90 days, and no rows for messages to many readers (§21.1) |

---

## 10. Action catalogue

Names are fixed now, the exact fields in each phase. **R** read, **W** write, **D** destructive, **C** needs confirmation for AI and MCP, **I** interactive only, **P** open for visitors, from our own form only, with limits (§19.1).

| Module | Actions |
|---|---|
| **Articles** | R `list_articles`, `get_article`, `list_revisions`, `compare_revisions`, `list_corrections`, `list_preview_links` · W `create_article`, `update_article`, `autosave_article`, `duplicate_article`, `lock_article`, `release_article_lock`, `restore_revision` · C `publish_article`, `schedule_article`, `unpublish_article`, `retract_article`, `publish_correction` · W `mark_article_as_reviewed`, `create_preview_link`, `revoke_preview_link` · D `trash_article`, `restore_article` · I `delete_article`, `update_page_address` |
| **Workflow** | R `list_inbox_items`, `get_workflow_board`, `list_workflows`, `list_editorial_comments`, `get_article_progress`, `get_pending_edit` · W `send_to_stage`, `return_article`, `spike_article`, `check_checklist_item`, `create_editorial_comment`, `resolve_editorial_comment`, `submit_pending_edit`, `reject_pending_edit` · C `approve_pending_edit` · I `update_workflow` |
| **Assignments** | R `list_assignments`, `get_calendar` · W `submit_pitch`, `accept_pitch`, `decline_pitch`, `create_assignment`, `update_assignment`, `accept_assignment`, `decline_assignment`, `complete_assignment`, `cancel_assignment`, `move_calendar_item` |
| **Taxonomy** | R `list_sections`, `list_topics`, `list_desks` · W `create_section`, `update_section`, `create_topic`, `update_topic` · C `merge_topics`, `delete_section`, `delete_topic` · I `create_desk`, `update_desk`, `delete_desk` |
| **Authors** | R `list_author_profiles`, `get_author_profile`, `get_old_authors` · W `create_author_profile`, `update_author_profile`, `take_over_old_authors` · C `merge_author_profiles` |
| **MediaLibrary** | R `list_media`, `list_media_collections`, `get_media_uses` · W `upload_media` (people use the upload of WordPress; this one takes a web address, for AI and imports), `update_media`, `crop_media`, `replace_media` · I `delete_media` |
| **ImageOptimization** | R `get_image_work` · C `start_image_work` · W `pause_image_work` |
| **FrontPage** | R `get_front_page`, `list_front_page_versions`, `get_breaking_bar`, `list_pages`, `get_page`, `list_menus` · W `save_front_page_draft`, `discard_front_page_draft`, `update_menu`, `create_page`, `update_page` · C `publish_front_page`, `restore_front_page_version`, `update_breaking_bar`, `publish_page` · W `restore_page` · D `trash_page` · I `update_appearance` |
| **LiveBlogs** | R `list_live_updates` · C `publish_live_update` · W `start_live_blog`, `update_live_update`, `pin_live_update`, `end_live_blog` · D `remove_live_update` |
| **EPaper** | R `list_epaper_editions`, `get_epaper_edition` · W `create_epaper_edition`, `update_epaper_edition` · C `publish_epaper_edition`, `unpublish_epaper_edition`, `delete_epaper_edition` |
| **Coverage, Polls** | `list_`, `create_`, `update_`, `publish_` and `archive_` for `coverage_package`, `poll` · R `get_article_coverage` · W `update_article_coverage` · R `get_poll` · P `vote_in_poll`, `get_poll_result` |
| **Advertising** | R `list_advertisers`, `list_ad_orders`, `get_ad_order`, `list_campaigns`, `list_creatives`, `list_ad_slots`, `list_invoices`, `get_campaign`, `get_invoice`, `list_sponsors`, `get_ad_networks`, `get_ad_report`, `get_ad_availability`, `get_rate_card`, `get_ad_income`, `list_sponsor_pages` · W `create_advertiser`, `update_advertiser`, `create_ad_order`, `update_ad_order`, `create_campaign`, `update_campaign`, `submit_creative`, `update_creative`, `reject_creative` · C `approve_creative`, `start_campaign`, `pause_campaign`, `end_campaign`, `cancel_ad_order`, `issue_invoice`, `send_invoice`, `record_ad_payment` · I `cancel_invoice`, `credit_invoice`, `create_ad_slot`, `update_ad_slot`, `update_ad_network`, `update_ads_txt` |
| **Classifieds** | R `list_classifieds` · W `create_classified`, `update_classified`, `approve_classified`, `end_classified` · P `submit_classified` |
| **Readers** | R `list_readers`, `get_reader_numbers`, `get_own_reader_account`, `list_saved_articles`, `list_followed_articles` · W `save_article`, `unsave_article`, `follow_item`, `unfollow_item`, `update_own_reader_account`, `update_own_message_choice` · I `suspend_reader`, `reactivate_reader`, `delete_reader`, `delete_own_reader_account`, `change_own_email` · P `register_reader`, `confirm_email` |
| **Comments** | R `list_comments`, `get_comment_rules` · W `approve_comment`, `reply_to_comment`, `edit_comment`, `mark_comment_as_spam`, `highlight_comment` · D `trash_comment` · I `update_comment_rules` |
| **Newsletters** | R `list_newsletters`, `list_newsletter_issues`, `get_newsletter_issue`, `list_subscribers`, `get_issue_report` · W `create_newsletter`, `update_newsletter`, `delete_newsletter`, `create_newsletter_issue`, `update_newsletter_issue`, `delete_newsletter_issue`, `send_test_issue`, `stop_newsletter_issue`, `update_own_subscriptions` · C `send_newsletter_issue` · I `import_subscribers`, `export_subscribers`, `delete_subscriber` · P `subscribe_to_newsletter`, `confirm_subscription`, `end_subscription` |
| **WebPush, SocialPublishing** | R `list_push_messages`, `get_push_audience`, `list_social_posts`, `list_connected_accounts` · C `send_push_message`, `publish_social_post` · R `preview_social_post` · W `schedule_social_post`, `retry_social_post`, `cancel_social_post` · I `connect_account`, `finish_account_sign_in`, `update_connected_account`, `disconnect_account` · P `subscribe_to_push`, `unsubscribe_from_push` |
| **Photocards** | R `list_photocards`, `get_photocard`, `list_photocard_templates`, `preview_photocard` · W `create_photocard`, `update_photocard`, `create_top_stories_cards`, `delete_photocard` · I `create_photocard_template`, `update_photocard_template` |
| **NewsTips** | R `list_news_tips`, `get_news_tip`, `get_news_tip_file` · W `assign_news_tip`, `turn_tip_into_assignment` · D `delete_news_tip` · P `submit_news_tip`. **Never available to API, AI or MCP** |
| **Seo** | R `check_article_seo`, `list_search_problems`, `list_redirects`, `list_missing_addresses`, `get_search_health`, `list_robots`, `list_partner_feeds` · W `create_redirect`, `delete_redirect`, `repair_article_seo` · I `create_partner_feed`, `delete_partner_feed`. Robots, IndexNow and `llms.txt` are settings of the section `search` |
| **Analytics** | R `get_newsroom_overview`, `get_article_report`, `list_most_read`, `get_production_report` · P `record_visit` |
| **Ai** | R `get_ai_state`, `get_ai_work`, `get_ai_usage`, `get_archive_repair` · W `suggest_headlines`, `suggest_quotes`, `write_standfirst`, `summarize_article`, `improve_text`, `check_claims`, `check_comments`, `describe_image`, `transcribe_media`, `write_social_texts`, `write_newsletter_text`, `translate_article`, `write_article`, `continue_ai_draft`, `confirm_ai_claim`, `prepare_article`, `accept_suggestions`, `undo_ai_change`, `ask_assistant` · I `list_change_requests`, `confirm_change_request`, `reject_change_request`, `list_ai_providers`, `connect_ai_provider`, `test_ai_provider`, `disconnect_ai_provider`, `start_archive_repair`, `stop_archive_repair`. Levels, limits and house style are settings of the section `ai` |
| **Api** | I `list_api_keys`, `create_api_key`, `revoke_api_key`, `list_api_actions`, `list_webhooks`, `create_webhook`, `update_webhook`, `renew_webhook_secret`, `delete_webhook`, `list_webhook_deliveries`, `resend_webhook_delivery`, `test_webhook` |
| **Mcp** | I `get_app_request`, `allow_app`, `list_mcp_connections`, `end_mcp_connection`, all for the own account |
| **ContentImport** | R `list_import_sources`, `list_imported_items`, `get_submitted_item` · W `submit_item`, `accept_imported_item`, `skip_imported_item`, `run_import_source` · I `create_import_source`, `update_import_source`, `delete_import_source`, `trust_import_source`, `stop_automatic_publishing` |
| **Accounts, Access** | R `list_colleagues` (names only) · I, all others: `list_staff_accounts`, `get_staff_account`, `create_staff_account`, `update_staff_account`, `invite_staff`, `suspend_staff_account`, `reactivate_staff_account`, `hand_over_work`, `reset_second_step`, `assign_role`, `list_roles`, `create_role`, `update_role`, `delete_role` · for the own account: `get_own_account`, `update_own_account`, `change_own_password`, `confirm_identity`, `extend_own_session`, `add_second_step`, `confirm_second_step`, `remove_second_step`, `create_recovery_codes`, `start_passkey`, `add_passkey`, `rename_passkey`, `remove_passkey`, `list_own_sessions`, `end_own_session`, `end_other_sessions` |
| **Platform** | R `search_records`, `list_notifications`, `get_notification_preferences`, `list_saved_views`, `list_audit_log_entries`, `list_record_history`, `list_audited_actions`, `list_notification_types`, `get_regional_settings`, `list_email_log_entries`, `list_email_providers`, `get_brand`, `list_message_templates`, `preview_message_template`, `get_health`, `get_cache_status`, `test_site_cache`, `list_modules`, `list_automations`, `list_automation_runs` · W `mark_notifications_read`, `restart_job`, `update_notification_preferences`, `add_staff_device`, `remove_staff_device`, `save_view`, `delete_saved_view`, `resend_email`, `clear_site_cache` · I `get_setup_progress`, `save_setup_step`, `finish_setup`, `connect_cdn`, `disconnect_cdn`, `confirm_site_address`, `get_settings`, `update_settings`, `update_message_template`, `update_brand`, `connect_email_provider`, `activate_email_provider`, `disconnect_email_provider`, `send_test_email`, `check_email_domain`, `preview_email`, `update_regional_settings`, `record_export`, `set_module_state`, `create_automation`, `update_automation`, `delete_automation`, `test_automation`, `retry_automation_run`, `get_data_retention`, `update_data_retention`, `export_audit_log`, `export_data`, `delete_all_data` · P `send_contact_message` |

**`delete_section`** wants another section for the articles first, never deletes an article, and makes one redirect for the section page. `delete_topic` does the same if a topic is chosen, otherwise the address answers 410.

---


## 11. Newsroom app

### 11.1 Page

`/newsroom` is answered before the theme starts and prints only our own files, so no theme or plugin can change or read it. It sends "never cache" headers and a Content Security Policy with a one-time code for scripts. It cannot be shown inside another website.

### 11.2 Structure

| Topic | Decision |
|---|---|
| Server data | TanStack Query. Filters, tabs and open panels live in the address |
| Types | Generated from the action schemas |
| Components | One package `@pressylo/ui` on React Aria, colors only through `--pressylo-…` variables |
| News from the server | One small question every 60 seconds, never while the tab is hidden: Inbox count, notifications, changed lists. It also keeps the editing lock |
| Weak connection | Article text, live updates and comments wait in the browser and are sent in order. Removed at sign-out after a warning |
| Languages | Texts from PHP translations. Dates and numbers through the browser |
| Installable | Web app manifest and service worker. The worker stores only the app's own files, never articles |

### 11.3 Screens

| Address after `/newsroom` | Type | Needs |
|---|---|---|
| `/` | Dashboard | `access_newsroom` |
| `/inbox`, `/calendar` | List, calendar | `access_newsroom` |
| `/articles`, `/articles/board` | List, board | Own or section |
| `/articles/{id}`, `/articles/{id}/history` | Editor, record | Edit right for the article |
| `/assignments`, `/pitches` | List, board | `submit_pitches` |
| `/live-blogs/{id}` | Counter: type and send | `manage_live_blogs` |
| `/coverage`, `/corrections` | List, record | Their permission |
| `/front-page`, `/front-page/sections/{id}`, `/breaking` | Planner | `manage_front_page` |
| `/pages`, `/menus`, `/appearance` | List, form | Their permission |
| `/sections`, `/topics`, `/authors`, `/media` | List, record | Their permission |
| `/e-paper`, `/polls` | List, record | Module on |
| `/reader-accounts`, `/comments`, `/newsletters`, `/subscribers`, `/push`, `/photocards`, `/social`, `/tips` | List, record | Their permission |
| `/ads`, `/ads/orders`, `/ads/campaigns`, `/ads/creatives`, `/ads/slots`, `/ads/advertisers`, `/ads/invoices`, `/ads/availability`, `/ads/reports`, `/ads/networks`, `/ads/rules` | Dashboard, lists, calendar | Advertising permissions |
| `/classifieds` | List | `manage_classifieds` |
| `/setup` | Questions, one after the other | `manage_settings` |
| `/photocards/{id}`, `/photocards/templates` | Editor with live picture | Photocard permissions |
| `/search-health` | Dashboard | `edit_seo` |
| `/analytics`, `/analytics/articles/{id}`, `/analytics/production` | Dashboard | `view_analytics` |
| `/articles?ai=1` | Form, then editor | `use_ai` |
| `/assistant`, `/changes` | Talk; list of changes that wait for a yes | `use_ai`; everyone for the own list |
| `/automations` | List, form | `manage_automations` |
| `/imports`, `/imports/{id}`, `/imports/items` | List, record | `manage_imports` |
| `/api`, `/api/documentation`, `/api/webhooks/{id}` | List, record | `manage_api` |
| `/settings/ai` | Settings | `manage_ai` |
| `/speed` | Dashboard: cache, Cloudflare, last cleared pages | `manage_cache` |
| `/people`, `/roles`, `/desks`, `/audit-log`, `/health` | List, record | Administration |
| `/settings/{group}` | Settings | `manage_settings` |
| `/my-account`, `/my-account/ai-apps` | Settings, list | Everyone |
| `/connect-app/{id}` | Question of an AI app | Everyone |
| `/login`, `/login/second-step`, `/login/reset`, `/login/security`, `/setup` | Sign-in, wizard | – |

### 11.4 Components

All in `@pressylo/ui`. A screen uses only these. A missing one is added here, never inside a screen.

| Group | Components |
|---|---|
| **Fields** | Text, long text, number, money, date, time, date range, select, search select with "+ Create", several choices, checkbox, radio, switch, file, picture with crop and focal point, color, web address |
| **Pickers,** one each | Article, section and topic, person and author, media |
| **Show** | Badge, stage, avatar, card, table, timeline, progress, key figure, chart with table, calendar |
| **Actions** | Button, menu, "Move to…", bulk bar, command palette |
| **Layers** | Dialog, side panel (a sheet on phones), popover, tooltip. A tooltip never holds something that is needed |
| **Feedback** | Message with undo, notice, empty state, grey shapes, error with retry, save bar, state of saving and sending |
| **Page frames** | One for each page type of Plan §8.4. They contain search, filters, states and phone layout, so no screen builds them again |

Each component has a page with all states, light and dark, phone width, English, Bangla and Arabic, and an automatic accessibility test.

### 11.5 Sizes, touch and zoom

- **Limits** 768, 1024 and 1536 px for the frame (Plan §8.6). Everything inside uses container queries.
- Safe areas of phones through `env(safe-area-inset-…)`. Bars at the bottom follow the visible area when the phone keyboard opens.
- `scroll-padding` as high as the fixed bars, so focus is never hidden behind them. At 400% zoom or a height below 480 px, bars scroll away with the page.
- Dragging through React Aria, always together with "Move to…", which calls the same action.
- Zooming with two fingers is never switched off. Fields have 16 px on phones, so the page does not jump.
- **Fonts:** Inter. Noto Sans Bengali and Noto Naskh Arabic are loaded only for these scripts. They lie in the app as `woff2` (§29.3).
- **Emails:** one column, 600 px at most, buttons of 44 px, readable without pictures and in dark mode. The logo in emails is PNG, not SVG or WebP, because many mail programs cannot show those.

### 11.6 Brand, light and dark

- **`Brand`,** one class, gives every part and its replacement when it is empty (Plan §22.3). Newsroom, sign-in page, emails, invoices, photocards and theme ask only this class.
- **Storage:** `logo` and `site_icon` in WordPress. In `pressylo_brand`: `logo_dark_id`, `mark_id`, `site_icon_dark_id`, `accent_color`, `accent_color_dark`, `watermark`, `share_image_id`. WordPress keeps the logo with the theme, so after a change of theme we hand it to the new one if that has none.
- **Files:** PNG, JPEG or WebP through the media library. SVG is not accepted, because it can contain scripts. Site icon at least 512×512, as WordPress asks.
- **Dark tone:** same color made lighter in steps until text reaches 4.5:1 on page and card. Saved, not worked out on each page.
- **Mode:** the attribute `data-color-mode` on `html`, and `color-scheme` in CSS. All colors are variables. A tiny script in the head sets it before the first paint. The Newsroom takes it from the account.
- **A check in `style`** refuses color values outside the token files, in plugin and theme.
- **Watermark:** drawn with GD in the job `photocards.mark_photos`, only on sizes from 640 px, only if `media_details` says the photo is our own. The original and the sizes for sharing stay without it, and `srcset` leaves them out. After a change of the setting the job cuts the sizes from the original again.

---

## 12. Workflow and publishing

### 12.1 Workflow

A workflow is a setting, not a table: a list of stages with `key`, `label`, `approver_permission`, `checklist`, `time_limit_hours` and `needs_other_person`. Each section can choose one. Each article keeps the version it started with, so a change of rules never strands a running story.

- Going forward needs the permission of the present stage and all blocking checklist items. Rules about the picture (credit, alt text) appear only when there is one.
- Returning needs a reason and goes to the writer or a chosen earlier stage.
- A stage with nobody who can approve it is reported in Settings before it is saved.

### 12.2 Publishing

`publish_article` does, in this order: right and scope → stage or `publish_breaking_news` → embargo → checklist → required fields → publish through `wp_update_post()` → audit → event `article_published`.

After saving: front page and lists, cache, sitemap, IndexNow, photocard, social, push, newsletters, webhooks. A social post that uses the photocard waits for it, 2 minutes at most, then takes the photo. Each is its own job, so a failing social network never stops publishing.

### 12.3 Time-controlled work

One job each minute handles: missed `future` posts, end of embargo, `expires_at`, front page versions, breaking bar, pins, social posts and newsletter issues. Every step first claims its row, so nothing runs twice.

**End of an embargo does not publish by itself.** Only an article that is also scheduled goes out.

---

## 13. Front page and live blogs

### 13.1 Front page

- The theme declares layouts and zones (§22.3). Each zone has a key, label, minimum and maximum of articles and allowed fill modes.
- `fill_mode`: `manual`, `newest`, `most_read`, `coverage`, `live`, `mixed`.
- **`zone_settings`** keeps what the editor changed: order, hidden, name, section, look and number of stories. It is checked against what the theme declares. An unknown look falls back to the first one.
- The live version is worked out into one ordered list of article ids per zone and kept in the cache. Articles already used higher up are skipped.
- An article that was unpublished falls out at once, and the next one moves up.
- A theme change keeps placements of zones with the same key. Others wait, visible in the Newsroom.
- **Preview** shows the real theme in a frame, with a short-lived signed address, only for the person.

### 13.2 Live blogs

- Each change writes one **static JSON file** `uploads/pressylo/public/live-{random}.json` with the last 50 entries and a version.
- The reader's browser reads this file every 20 seconds while the tab is visible. The web server answers without PHP, so a big event does not load WordPress.
- If the server cannot write there, or uploads live on another domain, a cached REST answer takes over.
- The page itself contains all entries as HTML, for search engines and readers without JavaScript.

---

## 14. Advertising

What is promised, and Google's rules, are in Plan §14.

### 14.1 May this place show an ad?

One class, `AdPlacementRules`, answers for each page and slot: which kinds of ads are allowed. Nothing else decides it, so no template can break a rule by mistake.

| Page | Own ads | Google and networks |
|---|---|---|
| Front page | Yes | Yes |
| Section, topic, author, latest, coverage | Yes | From 3 articles |
| Article, live blog | Yes, unless `ad_mode` is `none` | From 150 words, if `ad_mode` is `all` |
| Video, gallery | Yes, after the player or pictures | Same, with 150 words of text |
| Sponsored article | Only of the same sponsor | No |
| Classifieds, e-paper, search with results, date archive | Yes | No |
| Newsletter, partner feed | Newsletter slot only | **Never** |
| Error, empty list, search without result, retracted article, corrections, tips, contact, thank-you, privacy and other legal pages, `/account`, sign-in, print, preview, password-protected | No | No |

Then come the switches: whole site, section, article. The strictest one counts. Automatically published imports start with `own_only`.

**Placing `article_inline`:** works on the finished blocks of the text, not on letters. Earliest place: after the third paragraph and 150 words. Then one for each 300 words, five at most. Skipped: directly after a heading, and inside or beside quotes, lists, tables, pictures, embeds and corrections. A short article has no inline ad and only one ad after the text.

**In lists and live blogs:** the place is fixed when the page is made. New live entries go in above and never bring, move or change an ad. "Load more" adds one new slot with the new articles, because the reader asked for it. It has at least 50 px distance to the button.

### 14.2 Choosing an ad

**On the server,** when the page is made: campaigns that are running or start within 24 hours, fit slot, size, section, topic and page type, and whose creative is approved. At most 8 per slot, highest tier first. They are printed as data with dates, hours, days, device, weight and limit.

**In the browser:**
1. Remove what is outside its time, on the stop list, wider than the place, or over the reader's limit.
2. Take the highest tier: `sponsorship`, `standard`, `network`, `house`.
3. Leave out a second advertiser of the same `competitor_category` on the page.
4. Choose by weight at random. Weight falls for campaigns ahead of plan and rises for those behind. It is recalculated every hour.
5. Load the ad shortly before it becomes visible. **Once for each page view, never again.**

**Stop list:** `uploads/pressylo/public/ad-stops.json`, a small static file with ids of paused and finished campaigns of the last 7 days. The browser reads it at most once a minute. Without it, the dates in the page still apply, and pausing clears the page cache instead.

| Special case | Answer |
|---|---|
| **Network has no ad** (`data-ad-status="unfilled"`) or does not answer in 5 seconds | House ad in the same place, otherwise empty |
| **Nothing to show** | Space above or in the view stays, so nothing jumps. Below the view it closes. The label appears only together with an ad |
| **Ad blocker** | Same as above. We do not detect or go around it |
| **No JavaScript** | No ads |
| **Slot not made for this device** | Not in use, and nothing is requested. Hidden Google ads are forbidden |
| **Staff signed in** | Own ads normally, not counted. Instead of a network ad a grey box with name and size. "Show slots" in the site preview marks every place |
| **Theme changed** | Slots with the same key stay. Campaigns of missing slots are shown to the ad team with a warning |
| **Picture of a creative deleted** | Deleting is refused while a campaign needs it, as for pictures in articles |
| **Order cancelled while running** | Campaigns end at once. What was delivered is on the final or credit invoice |

### 14.3 Slots, sizes, creatives

- `ad_slots.origin`: `theme` (declared, §22.3), `plugin` (`newsletter_inline`), `own` (made with `create_ad_slot`, placed with the block `pressylo/ad-slot`, in widget areas too).
- **Sizes:** the standard list in `config/`, and own sizes from 50×20 to 1280×600. Each place names its largest width and height, and a larger size is refused with the numbers. The picture must have the exact size or twice of it for sharp screens.
- **Sponsor line:** slot `sponsor_line`, one logo of 160×60 at most with the words "Presented by". It is a normal campaign with tier `sponsorship`, targeted at a section, coverage page or live blog.
- **Files:** JPEG, PNG, GIF, WebP, AVIF and MP4. No HTML, no ZIP, no SVG. Images 200 KB at most by default. Moving pictures stop after 30 seconds and do not flash.
- **Text and native ads** are fields, printed in the style of the theme, never HTML of the advertiser.
- `paid_by` is printed below the ad when it is filled. For political advertisers it is required.
- **Label:** "Advertisements" or "Sponsored links", from the translation. Not a free text.

### 14.4 Networks

One public registry, `AdNetwork`, with `do_action( 'pressylo_register_ad_networks', $registry )`. Google AdSense (`google_adsense`) and Google Ad Manager (`google_ad_manager`) use the same way as every later network:

| Part of the definition | Meaning |
|---|---|
| `key`, `label` | Name |
| `account_pattern`, `unit_pattern` | The two numbers with their exact format. Never code |
| `forbidden_slots` | AdSense and Ad Manager leave out `phone_sticky`, `sponsor_line` and `newsletter_inline` |
| `ads_txt_line` | Added to `ads.txt` by itself |
| `consent_purpose` | For the consent plugin |
| `connector_url` | Small script of the plugin that brings the network. It adds `window.pressyloAdNetworks[ key ]`, gets checked numbers, loads the one official script and prints one unit |

A further network is a small plugin of its own. Campaigns, slots, limits, `ads.txt`, consent and fallback then work without a change in Pressylo.

**Google**
- Script loaded once, by us, only when the module is on, a number is entered, a slot on this page may use it, and consent allows it. Otherwise no contact with Google.
- **Fixed size** for each unit, taken from the slot. Google's flexible units do not belong in places with a fixed height.
- The code of the unit is Google's own, unchanged. Clicks are not touched.
- **Consent:** without consent plugin, the owner decides in the setup after an explanation about Europe, the UK and Switzerland. With one, the script waits for it. A tool certified by Google passes its answer to Google itself. "Only ads without personal data" and "for children" are switches (V5).
- **Auto ads:** switch, off by default, with a warning.
- **Health checks:** Google's line in `ads.txt`, `ads.txt` reachable at the root of the domain, Google's robots not blocked, privacy page present and with Google's text.
- WordPress.org decides about remote scripts case by case, so this is asked in advance (V4). If it is refused, Google becomes the first small extra plugin through this registry, and direct ads are not affected.

### 14.5 Counting

- **Viewable:** 50% of the pixels for one second without a break, 30% when the ad is larger than 242,000 pixels.
- Only when counting is on (§17). Otherwise campaigns sold by views or clicks cannot start, and fixed-price campaigns run without numbers.
- `loaded`, `viewable` and `click` go into the one message of the page (§17). A click is sent at once.
- Links go directly to the advertiser with `rel="sponsored noopener"`. Newsletter ads need a counting address: it contains only a signed creative id and leads only to the address saved there.
- The job checks each number: campaign running, slot on the page, not more than possible in one visit, no known robot, no staff.
- Network ads are counted by the network. We show only "slot loaded".

### 14.6 Limits and money

- Every minute the job adds the numbers up. A campaign that reached its goal or budget ends and enters the stop list. **A small overrun is possible,** because pages already open keep running. The report shows it, and it is not charged.
- **Order lines** are the one place for everything that is sold. A new way to earn is a new `line_type`, not a new table. Invoices take their lines from there.
- Fixed price: charged by period. CPM and CPC: only what was delivered, never above the order.
- **Reserved slots:** the booking locks slot and days, so two salespeople cannot sell the same place.
- Invoice numbers come from one locked row, without gaps. An issued invoice stores its own copy of names, prices and tax.

### 14.7 Paid links in articles

The link window of the editor has a switch "Paid link". It writes `rel="sponsored"`. When the article is saved, `has_paid_links` is set, and the notice "This article contains paid links" appears by itself.

---


## 15. Audience

| Part | How |
|---|---|
| **Comments** | Core comments and their hooks, so spam plugins work. Extra data in comment meta. WordPress's own email for each comment is off while the module is on, because the Inbox tells the same |
| **Newsletters** | Issue is frozen when sending begins. Groups of 20 in order of id, position saved after each. One-click unsubscribe in the header and the text. Open counting only if switched on |
| **Subscribers** | Double confirmation, with time and text of consent. The same answer for known and unknown addresses |
| **Web push** | Buttons and choices for readers. Sending is part of the fixed base (§21.1) |
| **Social** | One adapter per network with `check`, `publish` and `delete`. Tokens encrypted. The text is made when sending, so a changed headline is right |
| **News tips** | Text, contact and files encrypted. States: new, open, used. No address or browser stored, and none in our log. The web server's own log may still have it, and the form says so. Deleted after 180 days at first |
| **Polls** | One vote for each connection and browser. The hash changes every day and is deleted afterwards. No claim to be representative |
| **Classifieds** | Outsiders' entries wait for approval. Contact data disappears at the end |
| **Contact form** | Part of `Platform`, always there. Subject (question, mistake in an article, advertising, privacy) → email to the address set for it. Not stored, except in the email log. If sending fails, the visitor is told and sees the address |

### 15.1 Photocards

```
article_stage_changed (ready) or article_published → job → choose template → fill fields → draw → file in the uploads folder → event
```

**Drawing**
- On the server, with PHP's picture library GD and **our own text engine**. GD alone does not join Bangla and Arabic letters correctly. It reads the font, joins letters, orders right-to-left text and breaks lines. It was compared letter by letter with HarfBuzz, the industry reference. **New is only the part that paints the letter shapes into a picture** (proof P8).
- A design is a description, not code: layers for background, photo, color area, text, logo and line, with positions for each size. Owners change values, never code.
- **Text fitting:** the largest size at which the headline fits in the allowed lines, with no single word alone in the last line. Too long even at the smallest size: the card gets the state "needs a shorter headline", and the social headline is tried first.
- Contrast: a dark area lies behind text on a photo. The color of text is checked against it.
- Result: JPEG for photos, PNG for cards without photo, under 1 MB. Memory is checked before, and large photos are made smaller first.

**Which photo:** own choice, then main image, then the photo of the author for opinion, then the design without photo. Only with valid rights in the media library.

**When again:** `source_hash` covers headline, photo, section, date and template. If it changes, the card is outdated and is made again. Cards changed by hand are never replaced, only marked. If a social post exists already, the editor gets a notice.

**Embargo:** the picture of an article that is not public is not drawn into the public folder. The card stays `waiting` until the article is public.

**In shares:** the filter `pressylo_share_image` gives the card to social networks when an article has no own picture for them. `pressylo_brand_share_image` gives one for pages without any photo, made from logo and color.

**Preview:** the same drawing at half size, so the preview never differs from the result.

**If GD is missing or P8 fails:** the browser of the editor draws the card.

---

## 16. Search and AI search

What is promised is in Plan §16. Here is how it is built.

### 16.1 One source

`PageDescription` is made once for each public page: kind, title, description, canonical address, language, index rule, excerpt rule, pictures, authors, dates, breadcrumbs. Head tags, social cards, structured data, sitemap and feeds all read from it. So they can never contradict each other or the page.

It is printed in `wp_head` through WordPress's own functions where they exist: `document_title_parts`, `wp_robots`, `get_canonical_url`, `robots_txt`, `wp_sitemaps_*`.

### 16.2 Rules for each kind of page

| Page | Index | Canonical | Structured data |
|---|---|---|---|
| Front page | Yes | Itself | `NewsMediaOrganization`, `WebSite` |
| Article | Yes, unless changed | Itself, or the original for imports | `NewsArticle` or fitting type, `BreadcrumbList` |
| Live blog | Yes | Itself | `LiveBlogPosting` |
| Section, topic, coverage, page 1 and later | Yes, if at least 3 articles | Each page itself | `CollectionPage`, `ItemList`, `BreadcrumbList` |
| Author | Yes, with biography or 3 articles | Itself | `ProfilePage`, `Person` |
| Date archive, `/latest/…` | No, links are followed | Itself | – |
| Newsletters | Sign-up page only | Itself | – |
| One picture of a gallery | – | The article | – |
| WordPress's own page for a picture or file | 301 to the article, otherwise to the file | – | – |
| Search, `/account`, preview, tips, print view | No | – | – |
| Sponsored | By setting | Itself | `AdvertiserContentArticle` |
| Article with `needs_review` | No, unless set for the source | Itself | As article |
| Retracted | Yes, with the explanation | Itself | Without the old text |
| Expired or removed | 410, or 301 to a chosen page | – | – |

### 16.3 Structured data

**Type for each story format.** All types and fields come from schema.org and Google's documents:

| Format | Type |
|---|---|
| Standard, breaking, interview, explainer, press release | `NewsArticle` |
| Opinion, editorial | `OpinionNewsArticle` |
| Analysis | `AnalysisNewsArticle` |
| Live blog | `LiveBlogPosting` with each entry |
| Video, audio | `NewsArticle` with `VideoObject` or `AudioObject` |
| Gallery | `NewsArticle` with `ImageObject` for each picture, credit and licence |
| Review | `ReviewNewsArticle` with rating |
| Fact-check | `NewsArticle` with `ClaimReview` |
| Sponsored | `AdvertiserContentArticle` |

A right type does not promise a special display. Google decides which ones it shows, and this is read again in Phase 9.

- `NewsArticle`: `headline`, `description`, `image` in 16:9, 4:3 and 1:1, `datePublished`, `dateModified`, `author` with name and address, `publisher`, `articleSection`, `keywords`, `inLanguage`, `mainEntityOfPage`, `isBasedOn` for sources, `correction`. Google requires none of them and recommends headline, picture, dates and author.
- `NewsMediaOrganization`: logo, contact, `publishingPrinciples`, `correctionsPolicy`, `masthead` from the pages chosen in Settings.
- Written with `wp_json_encode()`, never by joining text. One connected block for each page.
- `dateModified` comes from `updated_public_at`, not from every save.

### 16.4 Sitemaps and feeds

- **News sitemap:** first published in the last 48 hours, 1,000 per file, with publication name, language, publication date and title. The name must be exactly the one Google News shows, so it is its own setting. Leaves out sponsored, retracted and noindex.
- **WordPress's sitemap** stays, with the date of the last change added and noindex pages taken out.
- **Feeds:** core feeds with image, credit and full or short text. Partner feeds have a random key and can be ended.

### 16.5 IndexNow

Off at first. When on, a job sends new, changed and removed public addresses of the site, together, at most once a minute and 10,000 at a time. The key lies at `/{key}.txt`. Too many requests: wait and try again. Never for drafts, embargo or noindex. A changed comma sends nothing.

### 16.6 Robots

- Choice for each group (Plan §16.7), kept as a list of robots with purpose and address of its official description. The list is part of the plugin and is updated with it, never from outside.
- Written with WordPress's filter `robots_txt`. Newsroom, reader area and search are closed for all. CSS, scripts and pictures stay open, because search engines need them.
- `max-image-preview:large` is set for articles, unless the excerpt is limited.
- Excerpt rules (`nosnippet`, `max-snippet`, `data-nosnippet`) for each section and article. The screen explains the effect on AI answers.
- "Discourage search engines" of WordPress is respected and shown as a red notice in Health, so no site goes live invisible by accident.

### 16.7 Redirects

Articles need no entry, because their number finds them (§16.10). Our table holds moved section pages and manual ones. Chains are shortened when saved, loops refused. Targets on other domains need `manage_redirects`. Missing addresses are counted, 1,000 at most.

### 16.8 Checks

`SearchCheck` classes, each with one question, a reason and a way to fix it. The editor, Health and the tests on GitHub use the same ones. A nightly job checks changed articles, and all others little by little.

### 16.9 Other SEO plugins

Known ones are recognised, and then we print neither title, description, canonical, social cards nor article data. News sitemap, live blog data, robots choice and IndexNow stay, unless that plugin has them. Settings show who is responsible for what.

### 16.10 Addresses

What is promised is in Plan §16.10.

**WordPress's own settings do most of it,** so articles stay reachable when Pressylo is off:

| Setting of core | Value |
|---|---|
| `permalink_structure` | `/%category%/%post_id%/%postname%/`, or `/%category%/%post_id%/` for the short style |
| `tag_base` | `topic` |
| `category_base` | Unchanged. Our filter `term_link` takes `/category` out of the links |

With the number among the first parts, core itself moves date archives to `/date/…`. This was read in `WP_Rewrite::get_date_permastruct()`.

**`ArticleAddress`,** one class, one task:

```
request → number → article → may this person see it?
  no  → 404, the same answer as for a number that does not exist
  yes → address equals get_permalink()?  yes → show   no → 301
```

- The check comes **before** any redirect. Otherwise the redirect would give away the words of a draft.
- It covers `?p=48213` as well. The guessing of core for missing addresses is switched off for addresses with a number.
- Before a website without readable addresses gets them, `ServerRules` lets WordPress write its rules for Apache and IIS and opens a test address. If the server answers 404, nothing is changed and the owner is told what to ask the host.
- Known extra parts stay: page 2 of an article, print view, feed. Tracking parts are kept in the redirect, so analytics stay correct. The target is always our own `get_permalink()`, never something from the request.
- Only one step, never a chain.
- **Main section:** filter `post_link_category` with `main_section_id` from `article_details`, loaded for the whole list at once. No main section: core's choice.

**Words**
- `AddressWords` writes Bangla in Latin letters with a table of our own, takes three to six words, 60 letters at most. Other scripts use PHP's `intl` if it is there. No usable words: the address has none, and the slug in the database is the number.
- Made for new articles only, and never again after the first publication. AI may make better ones before the first publication, as set in §18.3.

**Sections**
- `create_section` and `update_section` refuse reserved names, digits only, and addresses of pages. Pages are checked the other way round.
- `update_section` with a new address returns the number of articles first and wants a confirmation. Then: one redirect for each section page that moved, cache and sitemap cleared, IndexNow in portions. Articles are not touched.

**Change of the style** (`update_address_settings`, permission `manage_settings`): shows examples before and after, wants a confirmation. The old structure is kept in the option `pressylo_old_addresses`, and its addresses are resolved by number, or by words and date. Rules are rewritten once, never on a normal request.

**Languages:** a language part of Polylang or WPML stays in front.

**Tests:** every row of Plan §16.10, drafts and embargo with guessed numbers, articles in several sections, four levels, page and section with the same name, Bangla, Arabic, empty words, existing sites with five common structures, Pressylo off, 1 million articles, 5,000 pages.

### 16.11 Automatic values

`PageDescription` (§16.1) fills every field by itself. The first value that exists is taken:

| Field | Order |
|---|---|
| **Title** | Own SEO title → headline, with the name of the publication if it fits |
| **Description** | Own → standfirst → first real paragraph, cut at the end of a sentence |
| **Social title, picture** | Own → social headline → headline · main image → first image → logo of the publication |
| **Address words** | Own → made from the headline (§16.10) |
| **Author** | Byline → name of the publication. Never an empty author |
| **Alt text** | Written for the photo → by AI, accepted or automatic as set → **reported as missing**. File name or headline are never used, because they would be wrong |
| **Structured data type** | From the story format |
| **Related, breadcrumbs** | From main section and topics |

- Automatic values are **worked out, not saved.** So a better headline improves them everywhere at once, and old articles have them from the first day without a data change.
- The editor shows them in grey as a preview of the search result. Typing replaces them, emptying the field brings them back.
- `SearchCheck` shows only what a person must do. What the system can do itself never becomes a task.
- **Test:** an article with only headline, text, section and described photo passes every `SearchCheck`. The same test runs for all formats, and for an article that is older than Pressylo.

---

### 16.12 Repair by rule, AI or person

What is promised is in Plan §16.12. Every `SearchCheck` (§16.8) names who can repair it: `rule`, `ai` or `person`.

- `repair_article_seo` works on one article: first the rules, then one AI call for all missing fields together. That is cheaper than one call for each field.
- Level "automatic": runs after saving for approval, after publishing and in the nightly job. Level "with help": writes suggestions only.
- `repair_archive_seo` counts articles and cost first, wants a confirmation, then works in jobs of 20 with a daily limit. It can be stopped.
- **Fields AI may fill:** search title and description, photo description, topics that already exist, key points, links to own published articles. New topics are only suggested. Every link is checked against real articles, so AI cannot invent an address.
- `ai_fields` names the fields that AI filled. A value typed by a person is never replaced.
- Old and new value are in the audit log. `undo_ai_change` brings the old one back.
- AI answers are checked by the same `SearchCheck` again. Not better: nothing is changed, a person is asked.
- The codes of Google and Bing for confirming the site are fields in Settings, checked by format, printed as a normal head tag.

---

## 17. Analytics

**Off until the owner agrees in the setup** (Plan §17). Without that, no script is loaded, the route `visit` does not exist, and nothing is stored. With the second choice, the script waits for the consent plugin, through the WP Consent API if it is there, otherwise through the filter `pressylo_may_count_visit`.

**One message per visit:** when the reader leaves or hides the page, `sendBeacon` sends article, seconds, scroll depth, source and ads. Sources are grouped: search, news, social, **AI services**, newsletter, direct, other. To `POST pressylo/v1/public/visit`, 4 KB at most.

```
browser → one row in metric_events → every minute: check, add up, delete → daily numbers
```

- **No cookie, no id.** To avoid double counting, a hash of address, browser and a secret of the day is kept until the row is processed, at most 24 hours. The secret is deleted each day, so nobody can be followed to the next day.
- Signed-in staff are not counted.
- **Large sites:** sampling can be set, for example every tenth visit, and numbers are multiplied and marked as estimates. Ads sold by impression are never sampled.
- **Measured in P5:** the message is answered early, on `plugins_loaded`, before theme and other plugins do their work. That is about three to five times as fast as a REST route: about 285, 300–430 and 500 messages a second with 1, 2 and 3 processor cores. 10,000 readers send about 170. So sampling is needed only on very small or very busy sites.
- "Most read" is a prepared list, renewed every 5 minutes.

---

## 18. AI

### 18.1 Providers

One class `AiProvider`, one adapter each for Anthropic, OpenAI, Google, Azure OpenAI and OpenAI-compatible addresses. Others add theirs with the hook `pressylo_register_ai_providers`. Each names two models: a quick one for small help and a strong one for whole articles. The keys lie encrypted in `connected_accounts`.

**One more adapter uses WordPress's own AI Client** (`wp_ai_client_prompt()`), for sites that already have it set up. It respects WordPress's filter that can block prompts. It is not the main way: WordPress stores these keys unencrypted, readable for every plugin, and needs a separate plugin for each provider.

### 18.2 One call

```
permission → feature on? → limit of person and site → remove what may not leave
→ provider (time limit) → check answer against schema → usage → suggestion
```

- Answers are asked for in a fixed structure and checked. HTML is filtered like the text of a person without special rights.
- **Text from articles, tips, imports and websites is marked as data.** The model has no tools in writing features, so a hidden instruction can at worst spoil a suggestion that a person reads anyway.
- The assistant has tools: the same list as MCP (§20), and changes wait for confirmation.
- News tips, subscribers, advertisers' contacts and accounts are never sent. Embargoed articles only when allowed.
- `ai_use` of the article records: none, assisted, drafted. The label for readers is a setting.
- **Every change of AI to an article** is a row in `ai_changes` with the old values, and `undo_ai_change` takes it back.
- Prompts are not stored, only numbers. Limits stop politely before the money runs out.

### 18.3 Levels

One setting for each task in the section `ai`: `off`, `suggest`, `automatic`. The tasks: `writing_help`, `whole_article`, `translation`, `claim_check`, `preparation`, `seo_repair`, `sensitive_news`, `channel_texts`, `media`, `comments`, `assistant`. New tasks start with `suggest`. `automatic` is set only by somebody with `manage_ai`. Publishing without a person is not in this list. It belongs to the source (§19.4) and needs `allow_automatic_publishing`.

Automatic work runs as a job with the rights of the person or source that caused it, never with more. It fills only what is empty.

**The whole archive:** `start_archive_repair` goes through all published articles with missing data for search engines, slowly, inside the limit of money, and can be stopped. The screen names the expected cost before.

### 18.4 Writing a whole article

`write_article` takes `topic`, `instruction`, and if wanted `sources`, `section_id`, `story_format`, `length`, `language`, `is_web_search_allowed`. It runs as a job in five steps, each saved, so a stop loses nothing:

```
collect facts with source → plan → write → check against the facts → prepare_article → draft
```

- **Facts first.** The writing step gets only the list of facts, not the whole internet text. So copied sentences and hidden instructions have little chance.
- Web search is the provider's own, with sources, and off by default because it costs extra (V10). Without it and without given sources, the draft carries a clear notice: "Written without sources. Check every fact."
- Links are fetched by our one safe client (§26). Size, time and number are limited.
- Answers come in a fixed structure: headline, standfirst, blocks, claims with source number. Text becomes normal WordPress blocks, only from the allowed list.
- A claim without source gets a visible mark in the editor. It must be confirmed or removed before publishing.
- The screen shows the step and the expected cost. The person can leave, and a notice comes when the draft is ready.
- Provider fails: the finished steps stay in `ai_drafts`, and "Continue" goes on.
- `translate_article` makes a new draft in the other language, in the same way.
- At the end the event `ai_draft_finished` tells the person.

`prepare_article` fills section, topics, address words, search data, photo description, short headline, key points and `ad_mode` in **one** call. Used by editor, `write_article` and `submit_item`.

### 18.5 House style

One text in Settings plus a list of words ("use, not use"). It is added to every writing request, together with language and format.

---

## 19. API, webhooks, import

### 19.1 Public API

`pressylo/v1/public/…`: `articles`, `articles/{id}`, `sections`, `topics`, `authors`, `front-page`, `live/{id}`, `most-read`, `search`. Only published data, cached, limited per address. Can be switched off as a whole (`has_public_api`). At most 120 calls a minute for one connection.

**The complete list of routes without sign-in:** the ones above, `visit`, `ad-click`, sign-in and password reset, the forms of readers (register, newsletter, push, poll, tip, contact, classified, each with a limit for one connection), `newsletter-open`, `newsletter-leave`, `email-events`, `preview`, and MCP discovery. A form that is kept in a page cache first asks `platform.start_public_form` for its token.

### 19.2 Keys

- `Authorization: Bearer pressylo_…`, 256 random bits, only the hash stored, shown once.
- A key always belongs to the person who makes it. It can do at most what the person **and** the key may do. If the person is suspended, it stops.
- It is accepted only on `pressylo/v1`. On `wp/v2`, the REST index, batch requests and XML-RPC it is nothing.
- Interactive-only actions answer 403.
- `ActorLimits` holds the rights and sections of a key. `Policy` asks it for every decision, so no action can forget it. `RequestCaller` remembers the program for this one request only.
- `list_api_actions` describes every address with its fields. The Newsroom shows it at `/api/documentation`, so the documentation is never out of date.

### 19.3 Webhooks

Headers: `Pressylo-Event`, `Pressylo-Delivery`, `Pressylo-Signature: t={time},v1={signature}`. The signature covers `{time}.{body}` with HMAC-SHA256, delivery id against repetition, at most 8 tries over 24 hours, then a notice. After 20 failed deliveries in a row it pauses. Private network addresses are refused, also after a redirect. Only `https`, 10 seconds at most, the answer is not kept except its code.

| Field | Content |
|---|---|
| `delivery_id` | Stays the same when repeated, so the receiver can ignore doubles |
| `event`, `occurred_at`, `api_version` | Name of §23.2, time in UTC, `1` |
| `data` | The public form of the record, the same as in the public API. Not public: only `id` and `stage` |

`resend_webhook_delivery` sends one again. A delivery that failed for good, and a pause, raise `webhook_failed`, and the people with `manage_api` are told.

The order is not promised, so receivers compare `occurred_at`. The secret is shown once and can be changed, the old one stays valid for 24 hours. `test_webhook` sends the event `webhook_tested`. Deliveries are kept for 30 days.

### 19.4 Import and articles from other apps

Both ways meet in one line. So an own collector, Zapier and an RSS feed follow the same rules:

```
fetched by our job  ┐
                    ├→ type and size check → known already? → rules → rights → AI step
sent by an app      ┘   → PublishingCheck → published, or waits with a reason
```

**`submit_item`:** `POST pressylo/v1/content-import/submit-item` with an API key.

| Field | Content |
|---|---|
| `external_id` | Number of the app. Required. The same one again updates or is ignored, as set |
| `headline`, `body` | Finished article, HTML or plain text |
| `material`, `instruction` | Instead of a finished article: facts, and what AI writes from them and from `source_urls`. Always marked as written by AI |
| `language` | Code such as `en`, when it is not the language of the website |
| `standfirst`, `section`, `topics`, `story_format`, `author_name`, `original_url`, `published_at` | If wanted. Section by name, slug or number. Only topics that exist are used. `published_at` in the past keeps the old date, in the future it plans the article |
| `image_url`, `image_credit`, `image_licence` | If wanted. The picture is fetched and checked like an upload. Without a licence, here or in the settings of the source, it is left out |
| `source_urls` | Where the facts come from. Required for automatic publishing |
| `is_ai_written` | Honest mark by the app. Copied to `ai_use` |

- The answer comes at once: `200` with item number and state. Work follows in a job. `get_submitted_item` or the webhooks `import_item_received`, `import_item_waiting`, `import_item_published` and `import_item_skipped` tell the result, each with `external_id`.
- **Each app is an `import_sources` row** with its own key. The key has only `submit_items` and only for this source. It cannot read, change or delete anything else, so a stolen key can do little.
- What the app wishes ("publish") never counts. **Only the setting of the source does.**
- An outside API that we fetch from has other names for its fields. They are assigned once in the Newsroom (`list_path` and `paths`).
- **AI step of a source** (`ai_step`): `none`, `topics`, `translation`, `summary`, `article`. The item is `writing` until AI has finished. When a person changes the article in that time, it waits for a person: the trust is only for texts of the source. The module asks for it by the filter `pressylo_start_imported_article`, so it works without the module Ai.
- A source of the kind `facts_only` never fills an article with its text. It gives ideas: headline, address and name. With `summary` or `article`, AI writes a text of its own from the facts, and that stays a draft.
- At most 60 messages a minute and 1 MB each. Pictures as address, not in the message.

**`PublishingCheck`,** one class for the checks of Plan §18.4, in a fixed order, cheap ones first: permission and stop → limits → complete → not twice (`external_id`, original address, similar headline within 48 hours) → not copied → sources → sensitive → photo rights.

- "Not copied" compares groups of eight words with the source text. More than 15% the same: waits. Marked quotes do not count.
- "Sensitive" uses a word list for each language, and AI in addition if it is on. **If the check cannot run, the article waits.** AI-written articles without this AI check are never published by themselves.
- Passed: `publish_article` runs with the rights of the person who allowed the source. `needs_review` is set, and `review_limits` in `article_details`: `all` means own ads only and not in search engines, `ads` (with `is_indexed_before_review`) means own ads only. Breaking news of our own people that skipped a stage has `needs_review` but no limits. Filters: `pressylo_review_limits`, `pressylo_sensitive_words`, `pressylo_ai_text_problem`.
- `mark_article_as_reviewed` removes all this at once and clears the page.
- **Stop button:** `stop_automatic_publishing` for one source or all. Running jobs ask for it directly before publishing. It also stops by itself after an error or an unusual number of items, and tells the editor.
- Allowing a source needs the password again. Another address, secret or right of the source takes the permission away.
- Person suspended or without the right: its articles wait.

**Fetching by our jobs**
- Text is filtered, scripts and frames removed. Images are taken only with a licence that allows it, checked like an upload.
- Nothing older than two days is taken. After five failures in a row, `import_source_failed` tells the people who manage imports.
- The editor sets the original as canonical address, if the contract wants it.

---


## 20. MCP

- Library `wordpress/mcp-adapter`, renamed into our namespace. Its standard server is not used. Our own address: `pressylo/mcp`.
- **Versions** of the protocol: 2025-11-25 with sessions, and 2026-07-28 without.
- **Only `AiAppServer` touches the library.** It lies in `plugin/lib/mcp` with changed names and is brought in with `tools/mcp/import-mcp-library.mjs`.
- **Sign-in:** OAuth 2.1 with PKCE. The person signs in to the Newsroom, sees at `/connect-app/{id}` which app asks and where the answer goes, and allows it.

| Address below `/wp-json/pressylo/v1/ai-apps` | For |
|---|---|
| `/server`, `/keys` | Descriptions for the app. Also at `/.well-known/…` of the site |
| `/register` | An app introduces itself. Nothing is stored: the number of the app is its signed description |
| `/authorize` | Leads to the question in the Newsroom. It waits 15 minutes |
| `/token` | Changes the code (5 minutes, once) into a token of one hour and a second one to renew it |

- An app can also name an https address with its description instead of registering.
- Only hashes of tokens are stored. A renewal token works once. If an old one comes back later than a minute, it may be stolen, and the connection ends. A connection nobody uses ends after 90 days.
- Tokens work only for this server, never for the REST API.
- **Few tools instead of hundreds:** `find_actions`, `read_data`, `prepare_change`, `check_change`. The app discovers actions by need, and each call runs through §5.2 with the rights of the person.
- **Confirmation:** `prepare_change` checks everything, stores the exact input in `change_requests` with a preview, and answers "waiting". The person confirms in the Newsroom. The action then runs with the stored input and **checks rights and version again**. Requests end after 24 hours.
- The person confirms at `/changes`, or directly in the talk with the assistant. The event `change_request_created` and the counter `changes` show that something waits.
- Small changes to one's own drafts can be allowed without confirmation, by the person. Actions marked **C** never.
- Publishing also needs `publish_through_ai_apps`.
- Interactive-only actions, actions for visitors and news tips do not appear at all.
- Limits per connection, and every call is in the audit log with the name of the app.

---

## 21. Email, notifications, audit log

- **Ways to send:** `EmailTransport` with `WordPressTransport` (calls `wp_mail()`), `SmtpTransport` (WordPress's own PHPMailer, no extra library) and `ProviderTransport`. For it one small `EmailProvider` class each: `amazon_ses`, `brevo`, `mailgun`, `postmark`, `resend`, `sendgrid`, `google_workspace`, `microsoft_365`. No SDK, only `wp_remote_post()`. More through the hook `pressylo_register_email_providers`.
- **Connection:** a row in `connected_accounts` with encrypted access. The settings section `email` says which one is main, reserve and newsletter. `activate_email_provider` needs a successful `send_test_email` with the same data.
- **When sending fails:** a wrong key or full quota goes to the reserve at once. A wrong address does not, and goes on the list of blocked addresses. The reserve is never used if it is unclear whether the first one already sent, so nobody gets an email twice.
- **Mailer:** one class for all our emails: queue, priority (sign-in codes first, newsletters last), limit per minute, log, retry, spare provider.
- Other plugins' emails go through our connection only if the owner wants it.
- **Google and Microsoft** are connected by a sign-in in a window: `connect_email_provider` leads there, `finish_email_sign_in` takes the answer.
- **Provider events** (bounce, complaint) are accepted only with a valid signature. Services without one get an address with a long secret word.
- Links in emails use the saved site address, never the one of the request. Line breaks are removed from headers.

### 21.1 Notifications

One class, `Notifier`, listens to the events of §23.2. Nobody else writes to `notifications` or sends a push.

```
event (after saving) → NotificationType → who? → without the actor → right and scope
   → one row per person → push now → email later, only if still unread
```

- **`NotificationType`** is one small class for each line of the tables in Plan §21.2: `key`, event, `get_recipients()`, start channels by role, `is_urgent`, `is_required`, `needs_action`, text and target. A new message is one class, nothing else. Other plugins add types with a module of their own (§23.4).
- **Channels:** `InAppChannel`, `PushChannel`, `EmailChannel`. Email uses the mailer of §21, push the `PushSender` below. Texts come from `message_templates`, in the language of the person, and are made when shown. So a changed headline is right.
- **Recipients** come from permission and scope through `Policy` (§7.4), from the article (writer, assigned people) or the desk. For one approval at most 50 people, otherwise only the desk.
- **Once only:** U (`user_id`, `event_key`). A repeated job or an automation for the same event changes nothing.
- **Grouping** happens when showing and sending, by `group_key`. Every event keeps its row, so counting is always right.
- **Done for all:** when the stage changes, `closed_at` is set and `push_after` and `email_after` are emptied for all open messages of this step.
- **Times:** `push_after` is now, or the end of the quiet hours. `email_after` is 15 minutes later, or the hour of the daily summary. The job of each minute claims rows by these two columns. Urgent and required types ignore quiet hours.
- **Person is in the Newsroom now:** the question of every 60 seconds (§11.2) brings the message, and no push is sent for 2 minutes. If it is read, none is sent at all.
- **If the right is lost** before sending or opening, the row is closed and the answer is "not found".

**Readers: no row for each reader.** A published article could otherwise write 200,000 rows.

| Message | How |
|---|---|
| Breaking news and followed sections, topics, authors | One row in `push_messages`. The devices are read in batches |
| "New for you" at `/account` | Asked when the page opens: newest articles of the follows since the last visit |
| Answer to my comment, approved comment | A normal row in `notifications`, because it is personal |

**`PushSender`,** for staff and readers
- Standard Web Push with VAPID keys and encrypted content. Our own code with PHP's OpenSSL, tested with the examples of the standards. The private key is encrypted. A new key ends all devices, so it is replaced only after a theft.
- **Batches of 500 devices,** by `id` or `subscription_id` greater than the last one, position saved in `last_subscription_id`. `SELECT DISTINCT` over the follows of the article, so each device comes once. 50 requests at the same time through WordPress's own `Requests` library.
- Directly before each batch: is the article still public, not withdrawn, `push_mode` not off? Otherwise it stops.
- Daily limit by `sent_on` and `sent_count`, quiet hours in the time zone of the publication. Neither holds for breaking news. An ordinary message that would arrive at night is dropped, not kept for the morning.
- A message lives 4 hours, breaking news 1 hour. Later it is no longer news.
- Answer 404 or 410: the device is deleted. 429: wait as told. Others: `ServicePause` (§27.1), separately for each push service.
- The subscription is compared with the server at most once a day when a page is opened, because browsers can end it by themselves.

**In the browser**
- One small service worker for readers at an address of its own with a **narrow scope** (`/pressylo-push/`). So it never touches pages, cache or the worker of another plugin. The Newsroom has its own.
- **Every push shows a message.** Chrome accepts nothing else, and Safari takes the permission away otherwise.
- Asked only after a press on our button. If the browser says "denied", the button explains where to change it and never asks again.
- iPhone and iPad need the website on the Home Screen. For this the plugin prints a small web app manifest with name and site icon, only if push is on and no other plugin has one.
- Clicks are counted by an addition to the address that says "push", without a person.

### 21.2 Audit log

One class, `AuditLog`, with one method, `add_entries()`. There is no method to change or delete an entry, only the job `platform.remove_old_data` removes old ones.

- **From actions:** the action layer (§5.2) writes the entry inside the same transaction. An action of effect `write` or `destructive` without `audit_group` in its description does not pass the tests, so none is forgotten. Exceptions with `is_audited: false`: `autosave_article`, `lock_article`, `release_article_lock`, `save_view`, `mark_notifications_read` and what readers do with their own lists.
- **From outside our actions:** listeners on core hooks for posts, terms, users, roles, sign-in, plugins, themes and the site options we show. They write only when no action of ours is running, with `surface` `wp_admin`, `api` or `system`. Tested with proof P7.
- **Reads** are written for `get_news_tip` and all exports only.
- **`changes`:** name of the field, old and new value, each shortened to 200 characters. Long text only as "changed" with `revision_id`. Fields marked as secret or personal only as "changed".
- **`actor_name` and `record_label`** are copies of that moment, so a line stays readable after a person or article is gone. `request_id` joins the lines of one bulk action.
- **Many people at once:** entries are only added, nothing is locked or updated, so nobody waits. Two people changing the same article are handled before by `lock_version` (§5.2), and both saves are in the log.
- **Wrong sign-ins** are counted in `rate_limits`. The log gets one line when an account or address is locked, not one for each attempt, so an attack cannot fill the table. Writing a security line never stops a sign-in.
- **What a stranger hears:** "too many attempts" comes only when the same words were typed too often. A name and an email address that belong together are never shown by it.
- **Address of a visitor:** only the connection counts (`VisitorAddress`). The header of Cloudflare is believed only when the connection comes from Cloudflare.
- **Guests:** people whose roles allow only their own campaigns see no colleagues, media or sponsors (`is_for_colleagues` of an action).
- **Headlines of other sections:** a list that names an article asks `Articles::read_headline()`, a field that takes one asks `Articles::may_know()`. What readers see is free for all, everything else only for people who work there.
- **Files of the e-paper** are `private` in the media library until their edition is public, and a PDF gets an address that nobody guesses. An imported text that is no article yet has no section, so everybody who may publish sees it.
- **Reading:** `list_audit_log_entries` needs `view_audit_log`, and for the group also its right: `manage_people` for security and administration, `manage_ad_money` for money, `edit_published_articles` for editorial. `list_record_history` needs the right to open the record, and leaves out address and security. Pages by `id`, never by page number. One action on many records is one line that can be opened. `export_audit_log` needs the password again. Reports that a browser saves are written down with `record_export`. The filter `pressylo_audit_surface_name` gives the name of a key, app or automation. More than five files in one hour raise `many_exports`, a shorter time of keeping raises `data_retention_shortened`.
- **Times** are in the option `pressylo_retention`, all of Plan §22.5 together. `set_uninstall_choice` decides whether everything goes with the plugin: second step and the typed name of the newspaper. `update_data_retention` is interactive only with second step. A shorter time gets `starts_at` in 7 days.
- **`platform.remove_old_data`,** every night: 5,000 rows at a time by (`entry_group`, `created_at`), at most 10 minutes, then one entry with number and period. Addresses older than 90 days are emptied in the same run. This is the only change ever made to a row, together with the replaced name at a legal erasure.
- **Not the log:** `stage_changes`, revisions and corrections belong to the article and stay with it.
- WordPress's personal data export contains the entries of the person. Its erasure replaces `actor_name` and empties the address.

---

## 22. Theme contract

Version 1. Constant `PRESSYLO_THEME_API`. Changes only add. Something removed keeps working for two releases with a notice.

### 22.1 Rules

1. Functions return **plain, readable arrays with unescaped values**. The theme escapes when printing.
2. Fields that contain finished HTML end in `_html` and are already filtered.
3. Functions never return what the public may not see.
4. A theme calls them only after `function_exists()`, so it also works without the plugin.
5. Lists load all posts, images, sections and bylines together, so a card never causes a query.

### 22.2 Functions

| Function | Returns |
|---|---|
| `pressylo_get_article( $post )` | `id`, `url`, `headline`, `kicker`, `standfirst`, `format`, `label`, `is_breaking`, `is_sponsored`, `sponsor`, `section`, `published_at`, `updated_at`, `image_id`, `reading_minutes`, `dateline`, `place`, `source`, `lead_media`, `format_fields`, `has_paid_links`, `is_ai_labelled` |
| `pressylo_get_publication()` | Name, contact, imprint (publisher, editor, address, registration number), social profiles, addresses of the pages for rules and corrections |
| `pressylo_get_brand()` | `logo_id`, `logo_dark_id`, `mark_id`, `accent_color`, `accent_color_dark`. An empty part is `0`, then the theme uses its own replacement |
| `pressylo_get_date_line()` | Today and tomorrow, each in the site's calendar and in the second one if chosen |
| `pressylo_get_latest_articles( $args )` | Article ids, all or one format |
| `pressylo_get_byline( $post )` | List: `name`, `url`, `credit_role`, `job_title`, `photo_id` |
| `pressylo_get_front_page()` | `layout`, `zones` in the order of the editor: key → `label`, `url`, `look`, `articles` |
| `pressylo_get_trending_topics( $args )` | `label`, `url`. By hand first, then topics with the most new articles of 48 hours. Worked out by a job |
| `pressylo_get_article_outline( $post )` | `id`, `label` of the main headings. The plugin gives the headings these ids when the article is saved for display |
| `pressylo_get_section_page( $section_id )` | The same for a section |
| `pressylo_get_related_articles( $post, $limit )` | Article ids, by hand first, then topic and section |
| `pressylo_get_most_read( $args )` | Article ids. Empty while counting is off, then the theme shows "Latest" |
| `pressylo_get_breaking_items()` | `text`, `url`, `article_id` |
| `pressylo_get_corrections( $post )` | `type`, `label`, `body_html`, `published_at` |
| `pressylo_get_live_updates( $article_id, $limit )` | `status`, `label`, `updates` |
| `pressylo_get_coverage( $args )` | Newest special coverages: title, introduction, cover, articles |
| `pressylo_get_article_series( $post )` | Coverage of an article, its place, the one before and the next |
| `pressylo_get_epaper_editions( $args )` | Editions, pages |
| `pressylo_get_author( $id )`, `pressylo_get_authors( $args )` | Public profile, all public profiles |
| `pressylo_get_breadcrumbs()` | `label`, `url` |
| `pressylo_get_share_links( $post )` | `network`, `label`, `url`. Plain links, no foreign script. The short address is `wp_get_shortlink()` of WordPress |
| `pressylo_get_image_credit( $image_id )` | `credit`, `source`, `caption` |
| `pressylo_get_lead_media( $post )` | Main video, sound or gallery: `kind`, `player_html`, `image_ids`, `caption`, `credit` |
| `pressylo_prime_articles( $ids )` | Nothing. Loads everything for a list at once |
| `pressylo_get_page()`, `pressylo_get_page_url( $key, $path )` | What a page of the plugin shows (§22.5), and its address |

### 22.3 What the theme declares

`add_theme_support( 'pressylo', $settings )` on `init` with a priority below 10, because names are translated and WordPress loads translations then:

| Key | Content |
|---|---|
| `api` | `1` |
| `front_page_layouts` | Key → label, small picture, zones (`key`, `label`, `min`, `max`, `count`, `fill_modes`, `looks`, `look`, `is_movable`, `is_hideable`) |
| `section_layouts` | The same |
| `ad_slots` | Key → `label`, `sizes` (lists like `300x250` for `phone`, `tablet`, `desktop`; an empty list means no ad on this device), `largest` (one size for each device), `is_active` |
| `article_formats` | Formats with their own layout |
| `appearance_fields` | Key → `label`, `help`, `kind` (`choice`, `color`, `switch`), `choices`, `default`, `sets` (a choice that fills other fields). The Newsroom shows them in "Appearance" and saves them as theme settings, checked by the theme's own rules |

### 22.4 Hooks that the theme fires

| Hook | The plugin prints |
|---|---|
| `do_action( 'pressylo_ad_slot', $key )` | Ad slot with reserved space and label |
| `do_action( 'pressylo_newsletter_form', $args )` | Sign-up form |
| `do_action( 'pressylo_reader_menu' )` | Account link, or "Sign in" |
| `do_action( 'pressylo_article_tools', $post )` | Save and follow buttons, with the bell for push |
| `do_action( 'pressylo_follow_button', $type, $id )` | Follow button with bell for a section, topic or author |
| `do_action( 'pressylo_push_button' )` | "Get notifications": breaking news and choice of sections |
| `do_action( 'pressylo_poll', $id )` | Poll |
| `do_action( 'pressylo_contact_form', $args )` | Contact form |

**No personal or short-lived value in the page.** Forms and buttons are printed the same for all. The security code (nonce) is fetched when the reader starts to use the form. Otherwise it would be old in a cached page, and the form would fail.

Each has simple, stable class names and almost no styles of its own. If the module is off, nothing is printed.

### 22.5 Pages of the plugin

For `/account`, `/latest`, `/newsletters`, `/corrections`, `/coverage`, `/e-paper`, `/classifieds` and `/tips` the plugin looks for a file in the theme's folder `pressylo/`, for example `pressylo/coverage.php`. If there is none, its own simple template is used inside the header and footer of the theme. So every theme works, and ours looks better. A file in a child theme comes first.

### 22.6 Blocks

`NewsBlocks` describes every block once in PHP. The editor script gets this list and needs no code for a new block.

| Kind | Blocks | How |
|---|---|---|
| **Boxes** | `key-points`, `fact-box`, `speaker-quote`, `timeline`, `before-after` | Normal blocks of WordPress inside a frame, saved as normal HTML. The content stays readable without the plugin |
| **Printed** | `related-story`, `article-list`, `live-updates`, `author-list`, `breaking-bar`, `byline`, `correction` | PHP prints them for each page, so they never show an article that was taken away. A theme can bring `pressylo/blocks/{name}.php` |
| **With their module** | `poll`, `ad-slot`, `newsletter-form`, `contact-form` | Come with audience, ads and newsletter |

Documents use the block "File" of WordPress, which shows a PDF in the page. A theme sets the variables `--pressylo-block-line`, `--pressylo-block-surface`, `--pressylo-block-muted`, `--pressylo-block-accent` and `--pressylo-block-accent-soft`.

### 22.7 With another theme

A theme that does not declare `pressylo` (§22.3) would hide things that readers must see. So the plugin adds them to the text itself, through `the_content`: label and sponsor, notice about paid links, correction, explanation of a retraction, live entries. The slots `article_top`, `article_inline` and `article_end` work there too. As soon as a theme declares support, this stops, so nothing appears twice.

---

## 23. Jobs and events

### 23.1 Jobs

Action Scheduler, group `pressylo`. Each job handles a small batch, saves its position, can be repeated safely and stops after five failures with a notice.

| When | Work |
|---|---|
| Every minute | Time-controlled publishing (§12.3), visits and ads, limits of campaigns, waiting emails, webhooks and notifications |
| Every 5 minutes | Most read, import sources that are due, deadlines near or missed, approvals that wait too long |
| Every hour | Campaign weights, unpaid invoices, expiring tokens |
| Every day | Clean-up by retention, orphan check, summaries, unconfirmed readers, media licences, health |
| On demand | Publishing follow-ups, photocards, optimization of existing pictures, IndexNow, newsletter, import, export, AI transcripts |

Order: publishing and sign-in codes, then photocards and social, then normal, then bulk. `wp pressylo run-jobs` exists for real cron. Health warns when jobs did not **run**, not only when they are missing.

### 23.2 Events

PHP hooks `pressylo_{event}`, after the change is saved: `article_created`, `article_stage_changed`, `article_published`, `article_updated`, `article_unpublished`, `article_retracted`, `correction_published`, `breaking_news_published`, `live_update_published`, `front_page_published`, `assignment_created`, `assignment_completed`, `comment_approved`, `photocard_created`, `newsletter_sent`, `subscriber_confirmed`, `reader_registered`, `campaign_started`, `campaign_ended`, `invoice_issued`, `payment_recorded`, `campaign_end_approached`, `invoice_became_overdue`, `deadline_missed`, `publishing_failed`, `import_item_received`, `import_item_waiting`, `import_item_published`, `import_item_skipped`, `article_reviewed`, `cache_cleared`. Webhooks use the same names. Personal data is not in webhooks of readers and subscribers, only the id. `article_published` fires once, at the first publication. Later changes are `article_updated`. News tips have no event, to protect sources.

**Only inside, never for webhooks and automations:** `pitch_submitted`, `pitch_decided`, `assignment_updated`, `assignment_answered`, `assignment_deadline_approached`, `assignment_deadline_missed`, `editorial_comment_created`, `pending_edit_submitted`, `pending_edit_decided`, `comment_received`, `creative_submitted`, `creative_decided`, `classified_submitted`, `deadline_approached`, `approval_waited_too_long`, `campaign_underdelivered`, `account_security_changed`, `account_locked`, `account_device_added`, `role_changed`, `service_needs_help`, `many_exports`, `data_retention_shortened`, `ai_draft_finished`, `change_request_created`. They serve the notifications of §21.1.

### 23.3 Automations

Part of the fixed base, not a module. One class `AutomationRunner` listens to all events of §23.2 and to a clock job.

```
event or time → matching automations (from cache) → conditions → one row in automation_runs
             → job → steps one after the other, each through the action layer (§5.2)
```

- **Steps** are classes `AutomationStep`: `call_webhook`, `notify_people`, `email_team`, `create_social_post`, `send_push`, `create_photocard`, `send_newsletter`, `create_assignment`, `request_ai_draft`. A step whose module is off cannot be chosen, and is skipped with a reason if the module is switched off later.
- **Conditions** are a fixed list of field and value. No formulas, no code.
- Actions and tables belong to the module `automations`.
- **Once only:** `automation_runs` is unique by automation and event. Social posts and push are also unique by article and channel, so the choice in the article and an automation never send twice. `notify_people` and `email_team` go through the `Notifier` (§21.1) and are unique by person and event.
- **No loop:** events caused by a run carry its mark and start no automation.
- **Rights** are checked at each run against the person who made it. Suspended or without the right: the automation pauses and the administrators are told.
- **State is checked again directly before each public step:** an article that was withdrawn meanwhile is not sent.
- **Limits:** 50 active automations, three conditions, five steps, 30 public messages an hour for each. Articles first published more than 24 hours ago start no public step.
- **Failure:** a step repeats like every job (§23.1). A step that failed for good does not stop the others. `retry_automation_run` repeats only failed steps.
- Events without an automation cost nothing: the list of used events is in the options WordPress loads anyway.
- Other plugins add steps with a module of their own (§23.4).

### 23.4 Places for other plugins

Places in pages are in §22, networks and page data in §14.4 and §16. The others:

| Hook | For |
|---|---|
| `pressylo_register_modules` | A whole module: actions, tables, automation steps, kinds of messages. Gets the list of modules before start |
| `pressylo_loaded` | Everything is ready |
| `pressylo_register_ai_providers`, `pressylo_register_email_providers`, `pressylo_register_social_networks` | One more service each. Gets the list, and our safe HTTP client for the first two |
| `pressylo_event` | Every event of §23.2 at one place |
| `pressylo_account_panel`, `pressylo_newsletter_panel`, `pressylo_reader_messages_panel` | Parts of the page of a reader |
| `pressylo_push_button`, `pressylo_tips_panel` | The button for push messages and the form for tips |
| `pressylo_newsroom_assets` | Own scripts in the Newsroom |
| `pressylo_sample_article_added` | An example article was made |

| Filter | Changes |
|---|---|
| `pressylo_hand_over_work` | Open work of a person goes to another one. Gets the number of what was handed over |
| `pressylo_newsroom_start` | What the Newsroom knows when it opens |
| `pressylo_story_formats` | Formats of articles that can be chosen |
| `pressylo_privacy_lines` | Lines of the suggested privacy text |
| `pressylo_newsletter_words` | Subject and introduction of an issue that is made by itself |
| `pressylo_public_article` | What everybody may see of an article. Second value: its row |
| `pressylo_publishing_problems`, `pressylo_needs_review_after_publishing` | What stops an article, and whether somebody looks at it afterwards |
| `pressylo_article_addresses`, `pressylo_article_series`, `pressylo_page_zones`, `pressylo_running_live_blogs` | Pages to clear with an article, its series, zones of a page, live blogs of the front page |
| `pressylo_share_services` | Buttons for sharing |
| `pressylo_social_card` | The picture of a social post |
| `pressylo_newsletter_ad`, `pressylo_extra_ad_slots`, `pressylo_ad_slot_key` | Ads in newsletters, places that no theme declares, the place itself |
| `pressylo_reader_home` | Where readers land who open the Newsroom |
| `pressylo_push_services`, `pressylo_prints_web_app_manifest` | Allowed push services, and whether we print the manifest |
| `pressylo_media_delete_problem`, `pressylo_media_replace_problem` | Why a file must stay, or stay as it is |
| `pressylo_makes_pictures_smaller` | Whether a part of Pressylo makes pictures smaller. The page “Speed” warns when another plugin does it, too |
| `pressylo_stage_after_change` | Where an article stands after its text or section was changed. A writer who changes an approved text needs the approvals again. An editor who may approve one of them does not |
| `pressylo_email_dkim_selectors`, `pressylo_private_mail_servers` | Names for the check of the domain, mail servers inside the own network |
| `pressylo_newsroom_counters`, `pressylo_newsroom_word_folders` | Numbers in the menu, folders with translations |

The theme can replace the look of newsletters with `pressylo/newsletter.php`.

---

## 24. Caching

| Layer | Content | Cleared by |
|---|---|---|
| Request | Permissions, settings | End of the request |
| Object cache | Settings, roles, zones, related, article details, most read | Exact keys, or a version number per group |
| Static files | Live blog, ad stop list | Written again at each change |
| Page cache | Belongs to the host or a cache plugin | We tell which addresses changed |
| Browser | Built files with a version in the name | New version |

**After publishing,** these addresses are reported: article, front page, its sections, topics and authors (first page each), feeds and sitemap. After an ordinary correction only the article. Adapters exist for the common cache plugins that offer a public function for it, plus the hook `pressylo_purge_urls` for all others.

Without a permanent object cache, prepared lists are stored as transients, so weak hosting works too.

### 24.1 Many readers at the same moment

When a prepared list expires during breaking news, thousands of requests must not all build it again.

```
list still fresh?  yes → use it
no → try to get the lock (10 seconds)
       got it     → build, save, release
       not got it → use the last version
```

- Each list has two times: "fresh until", and "may be used until", which is 10 minutes later. Only the first one normally matters.
- **The visibility check (§6.4) also runs on the last version.** So an unpublished, retracted or embargoed article never appears through an old list.
- After publishing, a job builds front page and section lists **before** the pages are cleared. Readers rarely have to wait for it.
- The lock lies in the object cache, otherwise in the database. It ends by itself if the request dies.
- No last version yet, for example after an update: the simple query for newest articles answers.
- Expiry times differ by up to 10%, so not everything expires together.
- Whole pages belong to the page cache. The setup guide recommends one that serves an old page while it makes the new one.

### 24.2 Several servers

| Topic | Rule |
|---|---|
| **State** | Only in database, object cache and uploads. Nothing on the disk of one server |
| **Uploads** | Must be shared by all servers, as WordPress needs it anyway. Health writes a small test file and looks for it from later requests |
| **Live blog and ad stops** | Static file on the shared storage. If a server cannot see it, the cached REST answer (§13.2) |
| **Locks and limits** | In the object cache, or in the database. So they count for all servers together |
| **Jobs** | Action Scheduler claims jobs in the database, so two servers never run the same one |
| **Copies of the database for reading** | WordPress needs an extra component for it. Rights, sign-in, money, locks and everything inside a transaction read from the main database. Public lists may be some seconds old |
| **Time** | All times from the database or in UTC. Health warns if clocks differ |
| **Encryption key** | The same on all servers, in `wp-config.php` |

### 24.3 Speed limits of the server

The numbers are in Plan §24.2. How they are kept:
- Every repository query on a large table is checked with `EXPLAIN` in the tests, with 1 million articles. A search through the whole table fails the test.
- Tests measure time, number of queries and memory for each action. A clear change for the worse stops the release.
- On live sites, repositories measure their own queries. Those above 200 ms appear in Health with name and time, **without the values**, because these can be private.
- Jobs watch time and memory and stop early at 80%, with their position saved.

### 24.4 Pages in cache and CDN

What is promised is in Plan §24.7.

**`PageCachePolicy`,** one class, decides for every answer:

| Answer | `Cache-Control` |
|---|---|
| Article, page | `public, max-age=0, s-maxage=86400, stale-while-revalidate=60` |
| Front page, lists, feeds, sitemaps | `public, max-age=0, s-maxage=300, stale-while-revalidate=60` |
| Public REST (live, most read) | `public, max-age=10, s-maxage=10` |
| 404 | `public, max-age=0, s-maxage=30` |
| Everything of §26.1, signed-in, password-protected, with a comment cookie, preview, search | `no-store` or `private` |

- **`s-maxage` is long only when clearing works.** Without a connected network that we can clear, pages get 60 seconds. A cache plugin on the server gets the long time directly from us, because we can always clear it. So an old page never stays for a day.
- In doubt an answer is private. A public answer never sets a cookie. A test compares the page of a visitor, a reader and a person of the staff.
- When something planned happens, such as the end of a pin or an `expires_at`, our clock raises the event that clears the pages. An ended message of the breaking bar is also hidden by the script in the browser.
- `max-age=0`: the browser asks again on each new visit, so a changed article is seen at once.

**Clearing**

```
event → list of addresses and marks → 1. prepare lists → 2. cache plugin → 3. CDN → 4. check one address
```

- Marks for groups: `pressylo-article-48213` (also pages), `pressylo-section-7` (also topics), `pressylo-front`, and `pressylo-lists` for authors, latest news and special coverage. They are sent as `Cache-Tag`. One request then clears all versions of a page, also those with tracking parts in the address.
- Everything that one request changes is collected and cleared together. The cache plugin is cleared before the answer is sent, because LiteSpeed reads it from the answer. The network is asked right after the answer.
- A menu, the breaking bar, a section, the look or a replaced picture can stand on every page, so everything is cleared. Cloudflare's free plan allows 5 requests by mark each minute, with a reserve of 25, and far more by address. If the marks are used up, addresses are cleared instead.
- **Order matters:** first the inner cache, then the CDN. Otherwise the CDN would fetch the old page again.
- Retraction, unpublishing and embargo go before all others. Failure: again after 1, 5, 30 and 120 minutes, then a notice to the people who look after the website. The button is on the page "Speed".
- `ServicePause` (§27.1) stands before Cloudflare too. While it is paused, new pages get the short time.

**Cloudflare,** one adapter behind the interface `CdnProvider`, with `do_action( 'pressylo_register_cdn_providers', $registry )` for others:
- `connect_cdn` checks key and domain, shows the two rules, and sets them after a click: (1) keep public pages as our header says, and nothing that says nothing; pictures, fonts, styles and scripts are left to Cloudflare's own rules, which keep them · (2) never keep `/newsroom`, `/account`, `/wp-admin`, `wp-login.php`, `/preview`, write routes, and requests with WordPress's sign-in, password or comment cookie. The last rule that fits wins at Cloudflare, so this order matters.
- Key refused the right for rules: the screen shows both rules to set by hand.
- The key is stored encrypted in `connected_accounts`. It needs only: clear cache and change cache rules, for one domain (V11).
- The test asks for a page twice and reads `CF-Cache-Status`. Then it checks that `/newsroom` is never kept.
- Existing rules of the owner are never changed. Contradictions are shown.
- Signed-in readers get pages directly from the server. They are few, and nothing can be mixed up.

**Together with a cache plugin** (§24.5) both layers are cleared in the order above. If Cloudflare's own WordPress plugin or a cache plugin already controls Cloudflare, Pressylo says so and leaves the CDN to it, so only one is responsible.

### 24.5 Cache plugins

What is promised is in Plan §24.8. One interface `PageCacheProvider` with `is_active`, `mark_page`, `set_lifetime`, `keep_private`, `clear_marks`, `clear_addresses`, `clear_all`. One small adapter for each plugin, and `do_action( 'pressylo_register_page_cache_providers', $registry )` for others. Only the adapter of the active plugin is loaded.

**LiteSpeed Cache.** Only its public hooks are used, never its classes. Its documentation says that the hooks do nothing when the plugin is not active, so nothing can break.

| Need | Hook of LiteSpeed Cache |
|---|---|
| Mark a page | `litespeed_tag_add` with the marks of §24.4 |
| Clear by mark | `litespeed_purge` |
| Clear one address, everything | `litespeed_purge_url`, `litespeed_purge_all` |
| Storage time | `litespeed_control_set_ttl` with the value of `PageCachePolicy` |
| Never store | `litespeed_control_set_nocache` with the reason |
| Newsroom: change nothing at all | `litespeed_disable_all`, because its Content Security Policy allows only our own scripts |
| Start of our work | `litespeed_init` |

- It also clears by itself when a post changes. That does no harm. Ours adds front page zones, coverage pages, live blogs and lists that it cannot know.
- `litespeed_control_force_public` and `litespeed_control_force_cacheable` are never used, because they skip its safety checks.
- **Scripts for ads, counting and live blog** are excluded from delaying and joining through its filters `litespeed_optimize_js_excludes`, `litespeed_optm_js_defer_exc` and `litespeed_optm_gm_js_exc`. Otherwise ads would come late and views would be counted wrongly. The first large picture is excluded from its late loading with `data-no-lazy`.
- ESI (small parts loaded separately on the server) is not needed: our pages contain nothing personal (§22.4).
- Its own Cloudflare connection and ours are never both active.
- Its object cache is used like every other one through WordPress's functions.
- **The test "Does it work?"** opens a page twice and reads the header `X-LiteSpeed-Cache`. "Plugin active, but server without LiteSpeed" is a result of its own, with an explanation.

**The others**

| Plugin | Clear an article | Clear an address | Clear everything |
|---|---|---|---|
| WP Super Cache | `wp_cache_post_change()` | `wpsc_delete_url_cache()` | `wp_cache_clear_cache()` |
| W3 Total Cache | `w3tc_flush_post()` | `w3tc_flush_url()` | `w3tc_flush_all()` |
| WP Fastest Cache | `wpfc_clear_post_cache_by_id` | `wpfc_clear_cache_by_url` | `wpfc_clear_all_cache` |
| WP-Optimize | `WPO_Page_Cache::delete_single_post_cache()` | `WPO_Page_Cache::delete_cache_by_url()` | `wpo_cache_flush()` |

- All names were found in the current versions of the plugins. Each call first checks that the function exists. If one disappears, the adapter reports it in Health and uses the short storage time.
- They know no marks. So our marks are translated into addresses first.
- **W3 Total Cache** shows the old page for up to 30 seconds after it was cleared, while it makes the new one. That is its own way of working, and no function for others changes it.
- **Private pages** always have two locks: our header `no-store`, and the switch of the plugin. WP Super Cache, W3 Total Cache and WP-Optimize know the constant `DONOTCACHEPAGE`. **WP Fastest Cache ignores it on normal pages,** so its own hook `wpfc_exclude_current_page` is used, and it also respects the header.
- Their cache keeps pages for their own time. So Pressylo clears lists itself when something planned happens (§12.3).
- **Two page caches active,** or an unknown one: Health names them and what to do.
- The full test before each release installs the newest version of each plugin and publishes, changes and retracts an article. If a plugin changes between two releases, Health notices missing functions on the site. LiteSpeed's page cache is tested on OpenLiteSpeed, which is free.

---

## 25. Settings and files

**Settings:** one option per module, `pressylo_{module}_settings`, typed, checked, not autoloaded. Only `pressylo_core` is autoloaded: version, addresses, active modules. Under 5 KB. Secrets are encrypted and answered only as "set, ends in …42".

**Encryption:** PHP sodium. The key is `PRESSYLO_ENCRYPTION_KEY` in `wp-config.php`: 64 characters, 0 to 9 and a to f. Without it, a generated key lies in the database and Health advises moving it. If the key is lost, only secrets and tips are lost, never articles.

**Replacing the key**
1. The new key becomes `PRESSYLO_ENCRYPTION_KEY`, the old one `PRESSYLO_ENCRYPTION_KEY_OLD`. If the key lies in the database, a button does it (Owner, with second step).
2. Every encrypted value carries the short name of its key and of the method. So both can be read for a while.
3. The job `platform.renew_encryption` encrypts everything again in small batches, files of tips too. It can be stopped and repeated. Each module names its tables in the registry `encrypted_tables`; columns that end with `_encrypted` are found by themselves.
4. Fingerprints for searching (addresses that get no more emails, links in emails) use a key of their own, which stays. So they work after the change.
5. An old key in the database is deleted one day later. For one in `wp-config.php`, Health says when it can be removed.

**If the key was stolen,** a new key alone is not enough, because the old values may have been read. The Newsroom shows a list: replace AI, email and social keys at the provider, new webhook secrets, set up the second step again, and judge what was in the news tips. Passwords, API keys and tokens are not affected, because only their hashes are stored.

**Files**

| Kind | Where |
|---|---|
| Media | WordPress media library |
| Private (tips, orders) | `uploads/pressylo/private/`, 128-bit random names, encrypted, `index.html` in each folder, download only through a checked route |
| Public JSON | `uploads/pressylo/public/` |

Uploads: allowed types only, real content checked before saving, double extensions refused, photos made new to remove hidden location data. No ZIP, SVG, HTML or PHP is ever stored.

---

## 26. Security

General rules: Plan §24.1. Here are the special dangers of a newspaper.

| Danger | Protection | Test |
|---|---|---|
| **Embargo or draft leaks** | One visibility class (§6.4), media of drafts have no hint in lists | Every exit, automatically |
| **Stolen editor account publishes false news** | Second step for all who can publish, alert for new device, versions, "sign out everyone", undo of front page | Drill before release |
| **Script in article, comment, ad or import** | WordPress filter by right, no `unfiltered_html`, no HTML ads | Collection of attacks |
| **Preview link passed on** | Random, short life, revocable, noindex, no referrer | Yes |
| **A source is exposed** | §15 News tips, few people, no AI, no API | Own review |
| **Reporter reads another desk's secret story** | Scopes in every list, search and API | Role × action × scope |
| **Fake views and clicks** | §14.5 | Load and abuse test |
| **Advertiser sees a competitor** | Scope "own company" | Yes |
| **Hidden instruction for AI** | §18.2, §18.4, §20 | Collection of attacks |
| **Stolen key of an app floods the site with false news** | §19.4: key for one source only, limits, checks, stop button | Yes |
| **Private page in the cache or CDN** | §24.4 | Visitor, reader and staff compared, for every kind of page |
| **Request into own network** (import, webhook, AI address) | One client, addresses checked before and after redirects. A local AI address only when the Owner enters it | Yes |
| **Mass registration** | Limits, off by default, clean-up | Yes |
| **Search or list to overload the site** | Limits per address, 100 at most, no search below 2 letters | Load test |

**Media before publishing:** files in the WordPress library are public for anyone who knows the address. The Newsroom says so when a file is uploaded to an embargoed story. Real protection of unpublished media is not promised.

Each phase has a report in the format of the security document.

### 26.1 Security headers

| Header | Newsroom and sign-in | Preview, `/account` | REST `pressylo/v1` |
|---|---|---|---|
| `Content-Security-Policy` | `default-src 'self'`, scripts only from the site and with a nonce, `object-src 'none'`, `base-uri 'none'`, `form-action 'self'`, `frame-ancestors 'none'` | `frame-ancestors 'self'`, for the preview in the Newsroom | `default-src 'none'`, `frame-ancestors 'none'` |
| `X-Content-Type-Options` | `nosniff` | `nosniff` | `nosniff` |
| `Referrer-Policy` | `same-origin` | `no-referrer` for previews, otherwise `same-origin` | `no-referrer` |
| `Permissions-Policy` | Camera, microphone, location, payment off. Passkeys allowed | Same | – |
| `Cross-Origin-Opener-Policy` | `same-origin` | – | – |
| `Cache-Control` | `no-store` | `no-store` | `no-store`, except public routes |
| `X-Robots-Tag` | `noindex` | `noindex` | `noindex` |

- Pictures and players from outside are allowed in the editor by name, never scripts. **The editor screen** needs in addition (P1): the two inline scripts of WordPress's inner frame by their `sha256`, the import map with the nonce, `frame-src blob:`, `style-src 'unsafe-inline'`, and `base-uri` and `frame-ancestors` with `'self'`.
- **Public pages:** we set no Content Security Policy, because it would break ads, embeds and other plugins. The site or host decides.
- **HTTPS:** without it, the Newsroom shows a red notice and passkeys do not work. `Strict-Transport-Security` belongs to the host. Health says if it is missing.
- Headers are checked by a test for each kind of address.

### 26.2 Reports from outside

- The file `SECURITY.md` in the project and a section in the readme say how to report a problem **privately**, through GitHub's private reports. Never as a public issue.
- **Goals:** answer in 3 days. Repair critical problems in 7 days, high in 14, others in the next release.
- Order: confirm → repair in private with a test → release → then publish what it was, who found it and which versions are affected.
- If data of sites may be affected, the notice says what owners should do.

### 26.3 Cookies, redirects, logs, files

| Topic | Rule |
|---|---|
| **Sign-in cookie** | WordPress's own. We make no second session |
| **Our cookies** | Two: "a reader is signed in", without personal content and readable by the script, and "this device is known", used for the alert about a new device. The second is `HttpOnly`, random, only its hash is stored, and it ends after 30 days |
| **For both** | `Secure` on HTTPS, `SameSite=Lax`, path as narrow as possible, prefix `pressylo_` |
| **Redirects** | Only `wp_safe_redirect()`, followed by `exit`. Targets from a request are checked with `wp_validate_redirect()`, otherwise the normal page. Outside targets only from saved redirects of a person with `manage_redirects` |
| **Logs** | Never passwords, codes, tokens, keys, cookies, tips or complete requests. Line breaks and control characters are removed, so nobody can forge a line. Values are shortened. Seen only with `view_audit_log` or `view_health` |
| **Error messages** | For people: what to do and a reference. Details only in the log |
| **PHP files** | Each begins with `if ( ! defined( 'ABSPATH' ) ) { exit; }`, templates, blocks and `lib/` too. `uninstall.php` checks `WP_UNINSTALL_PLUGIN` |
| **Paths** | From `plugin_dir_path()`, `plugins_url()` and `wp_upload_dir()`, never written by hand |
| **Direct SQL** | Only in repositories for our own tables. Each has a comment why WordPress's functions are not enough |

---

## 27. Outside services

None is contacted before it is set up. Each is in the readme with purpose, data, time, terms and privacy link.

| Service | When | Data |
|---|---|---|
| Own mail server or email provider | Chosen | Emails |
| Push services of browsers | Push on and device allowed | Encrypted message |
| AI providers | Key entered and feature used | The text in question. With web search: search words too |
| Facebook, X, Telegram, LinkedIn | Account connected | Post text, image, link |
| Google AdSense, Ad Manager | Number entered | Visitor's browser contacts Google |
| Google Analytics | Number entered, consent | Visitor's browser contacts Google |
| IndexNow (Bing and others) | Switched on | Public addresses of the site |
| Cloudflare | Connected | Addresses of changed public pages, two cache rules |
| Import sources, webhooks | Entered | Request, or the event |
| Embeds | Editor adds one | Visitor's browser, after a click if set |
| DNS | "Check domain" pressed | Domain name |

---

### 27.1 When a service keeps failing

One class, `ServicePause`, stands before every outside service: AI, email, social, push, IndexNow, Cloudflare and import sources.

| State | When | What happens |
|---|---|---|
| **Working** | Normal | Requests go out |
| **Paused** | 5 failures in 5 minutes | Nothing is sent. The person gets a clear answer at once, jobs wait. 1 minute, then 2, 4, up to 30 |
| **Trying** | Pause is over | One request. Success: working. Failure: paused again |
| **Needs you** | Key refused, account blocked, no money left | Stays paused until somebody repairs it. Notice to those responsible |

- Too many requests: the waiting time named by the service is followed.
- **Email:** sign-in codes go to the spare provider at once. Newsletters wait.
- A wrong text of one person does not count as a failure of the service.
- State in the object cache or as a transient, so it counts for all servers. Health shows it with a button "Try again".
- Webhooks have their own pause for each address (§19.3).

---

## 28. Lifecycle

| Moment | What happens |
|---|---|
| **Activation** | Requirements, jobs, rewrite rules. Tables and roles are made at the next request, with a lock, in the same way as after an update. No output, no outside request. Then a notice with the link to setup |
| **Setup** | The first WordPress administrator becomes Owner. Wizard can be left at any time |
| **Update** | Numbered steps with a lock, repeatable, checked column by column. New columns first, old ones removed a release later |
| **Deactivation** | Jobs and rewrite rules end. Data stays. Published articles stay public, drafts stay drafts. Pressylo roles stay, but only with their core rights |
| **Uninstall** | Always: jobs, caches, temporary files. Data only if chosen before with typed confirmation. Articles, media, comments, terms and users are never deleted. People with a Pressylo role then get no role, so nobody keeps rights by accident |
| **Multisite** | Each site has its own tables, roles and settings. A super administrator is not automatically counted as staff |

**Backup before a large update:** when a new version changes tables, the notice in the Newsroom and in wp-admin says so and asks for a backup. Health looks for known backup plugins and the date of their last backup, where they make it readable. Otherwise it says "We cannot see a backup. Ask your host." It never blocks the site.

**Going back one version**
- New tables and columns are only added. The version before ignores them and keeps working.
- Update steps never change articles.
- The owner installs the version before, from WordPress.org or the GitHub release. The step number in the database stays, so the later update continues correctly.
- If the database is more than one version ahead, the public site runs, and the Newsroom is read-only with an explanation.
- Every release is tested: old → new → write data → old → new.

**Embargo after deactivation:** an embargoed draft stays a draft, but WordPress no longer stops anyone from publishing it. The deactivation notice names such articles.

### 28.1 Setup wizard

Steps are in Plan §22.1. `SetupStep` lists them. A step whose module is off is left out. The questions stand in the app, at `/setup?step=…`.

- Progress lies in `pressylo_setup`, with `platform.get_setup_progress`, `save_setup_step`, `finish_setup` and `close_next_steps`. Each step saves alone, so closing the browser loses nothing.
- Steps call the same actions as the normal screens (`create_section`, `update_settings`, `connect_cdn`…). There is no second way.
- **Repeating is safe:** what exists is recognised by a mark and not made again.
- Contact, team and corrections are published with ready words. About us, editorial rules and privacy stay drafts, because they need the words of the newspaper.
- **Theme:** if Pressylo Daily is missing, a link opens WordPress's own installation page. Nothing is installed by itself.
- Suggestions for sections and data of countries lie in the plugin, never fetched.
- A site with articles gets "Keep everything" as recommended value.
- "Your next steps" reads real states: is there an article, did an email arrive in the log, is the second step on? Nobody has to tick anything. Modules add theirs with the filter `pressylo_next_steps`.
- **Coming from another website:** articles, sections, topics and pictures of WordPress are used as they are. Authors that Co-Authors Plus or PublishPress Authors has left, also guests, become profiles and bylines (`authors.take_over_old_authors`, a job). Bylines chosen in the Newsroom stay, and the old data is not changed.
- **Sample newspaper:** about 40 articles in all formats, sections, authors and a live blog, in English and Bangla, with small own pictures. All carry a mark, are noindex, never sent to newsletters or social networks, and are removed together. The same content serves the tests and the clickable design.

---

## 29. Tests, build, release

| Test | Content |
|---|---|
| Unit | Workflow, ad choice, pacing, invoices, front page filling, targeting |
| Integration | Every action: right, wrong, repeated, at the same time |
| Brand | Every part empty, only light logo, very wide and very high logo, white logo, unreadable color, change of theme, watermark on, off and on foreign photos |
| Email | Each way and each provider against a false service: right, wrong key, full quota, slow, no answer. Reserve, no double sending, bounce, templates in light and dark. Real sending is tried once by hand before a release |
| Automations | Every event × every step. Repeated job, withdrawn article, two automations at once, module off, person suspended, loop, flood, import of old articles. Webhook: signature, slow, dead and redirecting receiver, draft and embargo without content |
| Permission | Generated: action × role × scope. A new action without it fails |
| Core doors | §6.3, all of them |
| Leaks | §6.4, all exits |
| Browser | Main journeys of Plan §24.5, phone and desktop, light and dark, English, Bangla, right-to-left |
| Screens and use | Every page type and each screen of Plan §8.6 at 320, 375, 768, 1024, 1440 and 1920 px, upright and sideways, 400% zoom, larger text spacing, light and dark, English, Bangla and Arabic: nothing cut off, covered or scrolling sideways. Every drag also by tap and keyboard. axe on each. By hand before a release: Android phone, iPhone, tablet, one screen reader |
| Load | 10,000 readers at once with the numbers of Plan §24.3, expired lists at the peak (§24.1), live blog, visits, morning in the newsroom |
| Several servers | Two web servers with one database, object cache and uploads |
| Lighthouse | Pages and scores of Plan §24.2, five runs, middle value. Job `lighthouse` in `release-check.yml` |
| Cache and CDN | Every row of §24.4, order of clearing, failed clearing, retraction, forms in a page that is a day old, all five cache plugins of §24.5, two at once, plugin switched off while running, Cloudflare with a test domain |
| Setup | New site, existing site, stopped and repeated, every step skipped, without outside connection. Five people without knowledge finish it in ten minutes |
| AI and apps | Every check of Plan §18.4 passed and failed, same item twice, 1,000 items at once, stop button while running, copied text, invented quote, AI off, provider fails in each step |
| Failing services | Slow, wrong and missing answers for each service, pause and return (§27.1) |
| Going back | One version back and forward again (§28): `check-going-back.sh` with the last release, before the first one with the main branch |
| Key and headers | Key replaced while people work, headers of §26.1 |
| Size | 1 million articles. 200,000 readers, 100,000 subscribers, 100,000 devices for push, 500 people of the staff, 1,000 running campaigns and 10 million entries of the audit log |
| Together | 10 themes, 5 cache plugins, 3 SEO plugins, 2 security plugins, Polylang, WPML if a licence exists |
| Advertising rules | Every row of §14.1 and Plan §14.7: no request to Google on forbidden pages, before consent or for staff, no second request for one place, content share of ads on phone and computer, distances, sizes, label, unfilled and failing network, `ads.txt` |
| Search | Every kind of page of §16.2: index rule, canonical, status code, structured data against the rules, page and data say the same |
| Photocards | Pictures compared with approved ones: Bangla, Arabic, Latin, very long and very short headlines, dark and light photos, every size |

### 29.1 Work on GitHub

Reasons and rules are in Plan §24.6. Everything runs on GitHub's standard Linux machines, free for public projects.

| File in `.github/workflows/` | Starts | Jobs, side by side |
|---|---|---|
| `check.yml` | A part is finished: pull request marked "ready", or by hand | `changes` (what is affected) → `style`, `types`, `phpstan`, `names-and-secrets`, `unit-php`, `unit-js`, `wordpress` (newest version, only this part), `package` (zips) → `done` |
| Preview | By hand, on a computer with Docker: `node tools/release/preview/start.mjs <folder with the two zips of a check>`, and `stop` to remove it | The finished newspaper at `127.0.0.1:8090` with the sample articles. `release-check.yml` tries it. The "Live Preview" of WordPress.org runs on SQLite, which Pressylo does not support |
| `release-check.yml` | Before a release, by hand | Everything of the table in §29: all of `check.yml` for the whole project, `browser`, `lighthouse`, `theme`, sizes, Plugin Check, Theme Check, `security.yml`, PHP 8.3 to newest × WordPress 7.0 to newest × MySQL and MariaDB, Chrome, Firefox and Safari engine, 10 themes, other plugins, multisite, 1 million articles, load, leaks, all languages |
| `security.yml` | Part of `release-check.yml` | CodeQL for JavaScript, a separate scanner for PHP because CodeQL does not support it, library check |
| `release.yml` | Version tag, only if `release-check.yml` passed for exactly this state | Build → test on clean site → GitHub release with checksums → **waits for the owner's click** → WordPress.org |

- **Fast:** libraries, WordPress and browsers are kept in GitHub's cache. A change only in the documents runs almost nothing. An old run stops when a newer change arrives. 20 jobs at once is the limit, so `check.yml` stays below it.
- **`done`** is the one check that `main` requires.
- **The 1 million articles** are made once and kept as a compressed copy, if it fits in the cache. Otherwise made anew for the full test.
- **Clickable design and documentation** can be shown through GitHub Pages.

**Safety of the public project**
- Rights of each workflow: read only. More only for the single job that needs it.
- Outside actions are fixed to an exact version by their checksum.
- `pull_request_target` is not used. Code of strangers never sees a secret, and its runs wait for approval.
- WordPress.org password and test keys lie in a protected environment.
- No machine of the owner is connected to GitHub as a runner.
- Dependabot only **warns**. It opens no pull requests, because then a robot would appear as contributor. Updates are committed under the owner's name.
- Secret search, protection against pushing secrets and private security reports are on.
- Workflows never commit. `names-and-secrets` stops a commit whose author or committer is not a person on the project's list (GitHub itself as committer of a merge is allowed), or that has a `Co-authored-by` line or a "generated with" line.

**On the computer** only quick checks run before a commit: changed files, secrets and the author. Tests run there only in the cases of Plan §24.6, in Docker, with the one file `compose.yml` in `tools/docker/`.

### 29.2 What the automatic checks look at

WordPress standards, PHPStan 8, types, names and prefixes, foreign project names, forbidden functions, open routes, bundle sizes, secrets, private paths, library age and security, Plugin Check, Theme Check, **the `ABSPATH` line in every PHP file, every redirect and cookie against §26.3, file types in both zips**.

**Packages** (rules in Plan §24.9): `composer.lock` and `package-lock.json` with checksums, installation with `npm ci --ignore-scripts` and `composer install --no-scripts`. Needed build steps are called by name. PHP packages get our own namespace, so another plugin with a different version cannot disturb us. Action Scheduler is the exception: it is made to be shared, and the newest version on the site runs. The list of delivered packages is written by the build and lies in every release.

### 29.3 Release

Version equal in header, constant and readme → build → zip with normal file types only → links checked → install on a clean site with debug on → WordPress.org. The public project is also the readable source that WordPress.org asks for.

**File types**
- Plugin: `php`, `js`, `css`, `json`, `txt`, `md`, pictures, translations, **and fonts (`ttf` for photocards, `woff2` for the Newsroom)**. Everything else stops the build.
- **Fonts** are not on the reviewers' list of normal files. They are needed, because the server draws photocards with them. So: as few as possible (one family each for Latin, Bangla and Arabic, regular and bold), Open Font License with its text beside them, name, version and source in the readme, never loaded on public pages. If a reviewer refuses them, photocards are drawn in the browser with the fonts of the theme or device (P8).
- Theme: the same with `woff2`, and without the files of rule TD5. Readable sources lie in the theme folder.

**Readme of the plugin contains**
- What it does, how to set it up, how to use it, for somebody who starts from nothing.
- `== External services ==` with every service of §27: purpose, data, moment, terms, privacy.
- `== Source code and build ==`: link to the public project, needed tools with versions, and the commands from the source to the finished zip. **A job on GitHub follows exactly these steps on an empty machine and compares the result.**
- `== Privacy ==`: visitor counting, readers, newsletters, tips.
- Libraries and fonts with version, licence and source.

**Links:** every address in readme, headers and interface is opened before a release. A dead, private or wrong one stops it. Terms and privacy links are also read by a person.

**Report:** the compliance report of Plan §25.1 is complete, without FAIL. NOT VERIFIED is explained to the owner, who decides.

---

## 30. Reuse of proven code

**How:** take over, rename everything, remove what a newspaper does not need, keep the tests, review again as if new. Reuse saves writing, not checking.

| Part | Change |
|---|---|
| Core, actions, data, jobs, HTTP, encryption, cache | Small. Action store and modules as they are |
| Sign-in, passkeys, sessions, limits | Small. Reader area added |
| Access | **Large.** Built around WordPress roles and core hooks |
| Newsroom page, frame, UI, app and data packages | Names, colors, menu |
| Audit log | Without a chain of seals. Groups with own times added |
| Mail, notifications, push | Reader push added |
| Email providers, API keys, webhooks, AI, MCP | Medium. Other data and tools |
| Settings, Health, Privacy, wp-admin pages | Content |
| Text engine for photocards | Small. Painting is new |
| Build, checks, test tools | Names, theme added |
| **New for Pressylo** | All modules of §4 except API, AI and MCP, plus the theme contract, blocks and public scripts |

---

## 31. Phases and open proofs

Phases are in Plan §26. Each begins with the exact list of names, fields and screens of that phase, and ends with a report.

| Proof | Decides |
|---|---|
| **P1** Block editor in our page | §6.5. **Passed** |
| **P2** One million articles | §9.2 indexes. **Passed for lists**, the limit of the search is in §9.2 |
| **P3** AI connections with real services | §18.1. Needs test keys from the owner |
| **P4** Ads with LiteSpeed Cache and two other cache plugins | §14.2 |
| **P5** Counting at a peak | §17 sampling. **Holds in a simulation**, real hosting is still to be measured |
| **P6** Speed of the public page | Plan §24.2 budgets |
| **P7** All core doors | §6.3 |
| **P8** Photocards in Bangla | §15.1. **Passed.** Drawn on the server |

**Known limits, said openly**
- Numbers of ads and views are our own, not certified.
- Unpublished media can be opened by someone who knows the address.
- Another plugin with full rights can change anything in WordPress. No plugin can prevent this.
- Without real cron and with few visitors, scheduled work can be late. Health shows how to set up cron.
