# Pressylo: Project Plan

> **Status:** version 21, 30 December 2026. **Approved by the owner**, with all decisions of Section 27. New in version 4: search and AI search in depth (Section 16), photocards (Section 15.1), work on GitHub (Section 24.6). New in version 5: addresses (Section 16.10). New in version 6: nine additions for security, speed, scale and stability (Section 24), automatic SEO (Section 16.11). New in version 7: eight compliance additions (Section 25) and a file with the official theme rules. New in version 8: full check of plugin and theme together (Section 5.4), advertising with Google's rules and every way to earn (Section 14). New in version 9: screen sizes, touch, zoom and rules of use for every screen (Sections 8.4 to 8.8). New in version 10: AI from help to fully automatic (Section 18), publishing from other apps (Section 19.3), AI repairs SEO (Section 16.12), Google News (Section 16.5), setup wizard (Section 22.1), cache and Cloudflare (Section 24.7). New in version 11: native support for LiteSpeed Cache and four more cache plugins (Section 24.8). New in version 12: full tests only before a release (Section 24.6). New in version 13: rules for a long life and safe packages (Section 24.9). New in version 14: PHP 8.3 as minimum (D6). New in version 15: complete modern newspaper theme, ready after installation (Section 23), Docker only where GitHub cannot test, authors of commits (Section 24.6). New in version 16: automations for every event (Section 19.4), webhooks in detail (Section 19.2). New in version 17: brand (Section 22.3), light and dark everywhere (Section 8.9), email providers in detail (Section 21.1). New in version 18: child themes for developers (Section 23.6) and a [developer guide](developer-guide.md). New in version 20: notifications for staff and readers in one system (Section 21.2), audit log and how long data is kept (Sections 22.4 and 22.5).
> **This file is the project blueprint:** the single source of truth for what Pressylo is and what it contains.
> **How it is built** is in [plugin-architecture.md](plugin-architecture.md) and [theme-architecture.md](theme-architecture.md). This plan says what is built. If they differ on a technical detail, the architecture documents apply.

**Words used here.** "Must" is a rule. "Recommended" was a proposal; all of them are now approved (Section 27). Facts that still need checking in Section 28.

## Contents

**Goal:** 1. Goal · 2. Core rules · 3. Scope · 4. Names
**Structure:** 5. Plugin and theme · 6. Architecture · 7. Data
**People:** 8. Newsroom control panel · 9. Sign-in and accounts · 10. Roles and permissions
**Features:** 11. Editorial workflow · 12. Content · 13. Front page and site control · 14. Advertising · 15. Audience, distribution, photocards · 16. Search and AI search · 17. Analytics · 18. AI · 19. API, webhooks and automatic publishing · 20. MCP · 21. Email and notifications · 22. Settings, platform tools, brand, audit log
**Presentation:** 23. Theme
**Quality:** 24. Security, performance, scale, stability · 25. Compliance
**Delivery:** 26. Phases · 27. Decisions for the owner · 28. Facts to verify

---

## 1. Goal

**Pressylo is a complete, free publishing system for newspapers and news sites on WordPress.** A newsroom can plan, write, edit, approve, publish, distribute and earn from news without opening wp-admin.

It is two products, both free and both for WordPress.org:

| Product | Job | In one sentence |
|---|---|---|
| **Plugin: the engine** | Data, rules, control | Everything the newsroom does, in a front-end control panel |
| **Theme: the presenter** | Public website | Everything the reader sees, fast and well designed |

- **There is no Pro version.** Nothing is locked, limited, badged or trial. There is no licence code and no upsell.
- **Users:** one-person news sites, local papers, magazines, and national newspapers with many desks.
- **Every country and language**, including right-to-left. English and Bangla are complete at release.

**It is finished when** a newspaper can run a full day in Pressylo: morning plan, assignments, breaking news, edits, approvals, front page, ads, newsletter, corrections and the evening report.

---

## 2. Core rules

### 2.1 The four priorities

None may be given up. A solution that harms one is redesigned.

1. **Security.** Security first at every level. Every rule of the security document applies.
2. **Performance.** Measured budgets for database, API, control panel and public site (Section 24.2).
3. **Scalability.** Growing users, content and traffic without a redesign (Section 24.3).
4. **Stability.** No lost story, no broken site, tested failure handling (Section 24.4).

### 2.2 Complete, but not over-engineered

- The least code that fully solves the problem. No layer or option without a real use today.
- One way to do each thing: one list pattern, one form pattern, one mailer, one job runner, one permission check.
- Use WordPress first. A custom part is built only where WordPress has none.

### 2.3 Must-haves

- **AI, API and MCP** are core features, not extras (Sections 18 to 20).
- **Less manual work:** everything can be done by hand, and everything that is routine can be done by AI. The owner chooses for each task.
- **Easy start:** a new user is ready in about ten minutes (Section 22.1).
- **Search and AI search:** every public page is built to be found, understood and quoted by search engines and AI search (Section 16).
- **Automatic photocards** for social media (Section 15.1).
- **Fast development:** tests and builds run on GitHub, not on the owner's computer (Section 24.6).
- **Industry-standard names** for every feature, module, role and field (Section 4).
- **Full WordPress compliance** for plugin and theme, following [docs/wordpress-compliance](wordpress-compliance/) (Section 25).
- **Core brand color `#B80000`** (Section 8.5).

### 2.4 Where the experience comes from

The owner has already built a large WordPress plugin with a control panel of its own. Its proven solutions are used here: action layer, sign-in security, app frame, design system, mailer with log, jobs, health checks and tools. All rules that matter are written out in these documents, so nobody needs another source.

**Chosen for a newspaper**

| Decision | Why |
|---|---|
| **Articles, pages, sections, topics, media and comments stay WordPress content.** Own tables only for what WordPress lacks | The theme, search engines, feeds, other plugins and exports work normally. Content survives if Pressylo is removed |
| WordPress roles and capabilities, plus section scopes | Core protects posts with capabilities, so the same rule holds in every entry point |
| The WordPress block editor inside our app | Stories stay standard blocks with no loss (proof P1) |
| One free product with everything | Owner's decision |
| No backup function | Hosts and backup plugins do it |
| Own text engine for photocards | It writes Bangla and Arabic correctly in plain PHP |
| Tests on GitHub | Public project, free machines, faster |

> **Decided by the owner:** own earlier code may be adapted and becomes public under the GPL. **Every name is Pressylo's:** classes, prefixes, tables, routes, hooks, texts and design tokens. A check before each commit refuses foreign project names. Licence and selling code is never taken over.

---

## 3. Scope

### 3.1 Module catalogue

Modules can be switched on and off, except those that are always on. The front page with breaking news is always on, and corrections belong to the articles. A module that is off loads no hooks, routes or queries.

| Group | Modules | Default |
|---|---|---|
| **Platform** (always on) | Accounts, Access, Settings, Notifications, Email, Audit log, Search, Health, Jobs | On |
| **Editorial** (always on) | Articles, Workflow, Assignments, Editorial calendar, Media, Sections and topics, Authors | On |
| **Media** | Image optimization | On |
| **Publishing** | Front page, Breaking news, Live blogs, Corrections, Special coverage, E-paper, Polls | On, except E-paper and Polls |
| **Revenue** | Advertising, Sponsored content, Classifieds and notices | On, except Classifieds |
| **Audience** | Reader accounts, Comments, Newsletters, Web push, Photocards, Social publishing, News tips | Comments and Photocards on, others off |
| **Growth** | SEO, Analytics, Feeds and syndication | On, except visitor counting: it starts only when the owner agrees in the setup |
| **Automation** | AI, API and webhooks, MCP, Content import | Off until set up |

### 3.2 After version 1.0

Useful for some publishers, but large or risky. The architecture leaves room for them.

| Later | Reason |
|---|---|
| Paywall, paid subscriptions, donations | Need payment gateways, each with its own security review. Reader accounts, their base, are in 1.0 |
| Advertiser self-service purchase with online payment | Same reason. In 1.0 the ad team enters orders and records payments |
| Print layout export (InDesign), mobile apps | Separate products |
| Pictures made by AI | Risky for the trust in news. Google wants them marked inside the file |
| Collecting news from other websites (scraper) | A separate program of the owner. Pressylo receives its results (Section 19.3) |

### 3.3 Not planned

| Not built | Instead |
|---|---|
| Own page cache, image CDN, backup | Good plugins and hosts exist. Pressylo controls them and connects Cloudflare (Section 24.7) |
| Consent banner (CMP) | Works with consent plugins. Ad networks have their own rules for certified banners |
| Own ad exchange or real-time bidding | Connect Google Ad Manager or AdSense |
| Translation plugin | Works with Polylang and WPML. Front page and breaking news can then differ for each language |
| Weather, prayer times, sports scores, exchange rates | Need outside services. Their plugins fit into the widget areas of the theme |
| AMP version | Google no longer needs it. The normal pages are fast |
| Pop-up ads, ads before the page, sound by itself | Forbidden by Google's rules or the Better Ads Standards (Section 14.7) |
| Accounting | Ad invoices and payments only, with CSV export |

---

## 4. Names

### 4.1 Name of the project

**Decided by the owner: Pressylo. Final.** It is the name, the slug and the prefix of everything. The owner sees no conflict with WordPress, and a web search found no other product with this name.

**For the submission:** WordPress.org makes its own decision in the review. If a reviewer asks, the answer is that "press" means the news press and the name does not suggest a link to WordPress. The slug can never change after approval.

### 4.2 Name of the control panel

**Decided: "Newsroom", at `/newsroom`.** It is the industry's own word, everyone in a newspaper understands it, and it says more than "portal".

| Address | Purpose |
|---|---|
| `/newsroom` | The control panel |
| `/newsroom/login` | Sign-in, password reset, second step |
| `/newsroom/…` | Every screen has its own address |
| `/account` | Separate small area for readers (Section 9.3). Readers never enter the Newsroom |

Both addresses can be changed in Settings, under Addresses. The old one leads to the new one. Pressylo never replaces an existing page: if `/newsroom` or `/account` is taken, setup asks for another one.

### 4.3 Identity

| Value | Plugin | Theme |
|---|---|---|
| Name | Pressylo | Pressylo Daily |
| Author | Degird | Degird |
| Slug and text domain | `pressylo` | `pressylo-daily` |
| Prefix | `pressylo_`, `Pressylo\` | `pressylo_daily_` |
| REST namespace | `pressylo/v1` | None |
| Licence | GPL-3.0-or-later | GPL-2.0-or-later |
| Folder in this project | `plugin/` | `theme/` |

- The theme has its own slug, so prefixes, translations and updates can never clash with the plugin.
- The plugin is GPL-3.0 because the job library, Action Scheduler, is GPL-3.0-or-later.
- Folder names are only ours. The build makes zips with the folders `pressylo` and `pressylo-daily`.

### 4.4 Naming rules

1. **One concept, one name** in the interface, PHP, database, REST, hooks and documents.
2. **Words of the news industry**, and WordPress terms where WordPress has one.
3. **Say exactly what it is.** Not allowed: `data2`, `tmp`, `misc`, `helper`, `manager`, `util`, unexplained short forms.
4. **Form:** nouns for classes and tables, verbs for functions, questions for yes/no (`is_breaking`), past tense for events (`article_published`).
5. **Always the full prefix.** Before each phase all new names are listed and checked.
6. **The same rules for every module, screen, control, action, table and hook.** The complete name list is in the plugin architecture, Section 4.1. The check of each finished part stops a wrong name.

The forbidden words of rule 3 are for code. Job titles of the industry, such as Advertising Manager, are correct.

### 4.5 Glossary

| Name | Meaning | In WordPress |
|---|---|---|
| **Article** | One story | `post` |
| **Section** | Politics, Sports, Business… | `category` |
| **Topic** | A subject, person or place | `post_tag` |
| **Desk** | The team responsible for one or more sections | Pressylo |
| **Assignment** | A story someone is asked to cover | Pressylo |
| **Pitch** | A story idea offered by a reporter | Pressylo |
| **Stage** | Where an article is in the workflow | Pressylo |
| **Story format** | Standard, live blog, video, opinion… | Pressylo |
| **Headline, kicker, standfirst** | Title, small line above it, summary below it | Title, Pressylo, excerpt |
| **Byline** | Who is credited | Pressylo, with `post_author` |
| **Dateline** | Place of reporting | Pressylo |
| **Embargo** | Must not be public before this time | Pressylo |
| **Correction** | A published note about a fixed mistake | Pressylo |
| **Photocard** | A picture with headline, photo and logo for social media | Pressylo, as a file of the newspaper |
| **Spike** | Stop a story without deleting it | Pressylo |
| **Special coverage** | A package of articles on one event | Pressylo |
| **Reader** | A visitor with a free account | `users`, role Reader |
| **Ad slot** | A place on the site for an ad | Pressylo |
| **Advertiser, ad order, campaign, creative** | Client, sale, delivery plan, the ad itself | Pressylo |

---

## 5. Plugin and theme

### 5.1 The boundary

| The plugin owns | The theme owns |
|---|---|
| All data and settings of the newsroom | Page templates and layout |
| Roles, permissions, sign-in, control panel | Typography, colors, spacing, dark mode |
| Which article is in which place | How that place looks |
| Which ad is shown, and counting it | Where slots are, and space reserved for them |
| SEO data, structured data, news sitemap, feeds | Semantic HTML and accessibility |
| Blocks, post types, shortcodes, AI, API, MCP | Menus, header, footer, widgets, print style |

**This is also a WordPress.org rule.** Themes may not contain post types, roles, blocks, shortcodes, SEO options or analytics. Your split fits the rules exactly.

### 5.2 How the theme gets its data

"The theme calls the API" means **PHP functions on the server**, not REST calls from the reader's browser.

```
Reader → page cache → theme template → Pressylo public functions → object cache → database
```

- A page that builds itself in the browser through REST is slower, worse for search engines and breaks without JavaScript.
- REST is used in the public site only for things that change after the page is loaded: live blog updates, poll votes, "load more" and counting.

**The contract**
- The plugin offers a small, documented set of functions, such as `pressylo_get_front_page()`, `pressylo_get_byline()` and `pressylo_get_related_articles()`. They return clean data, never finished HTML.
- The theme tells the plugin what it supports: front page zones, article layouts and ad slots. The Newsroom then shows exactly these.
- Ads are placed with one hook: `do_action( 'pressylo_ad_slot', 'article_top' )`. Without the plugin it does nothing.
- The contract has a version number. Old functions keep working for at least two releases.

### 5.3 Independence

- **Theme without plugin:** a complete, attractive news theme with normal WordPress posts. It may recommend the plugin once, in a notice that can be closed. It never installs it by itself.
- **Plugin without our theme:** works with any theme. Blocks supply bylines, breaking news, live blogs, ad slots and article lists.
- **Other developers** can build a theme on the same contract.
- **With another theme** corrections, retractions, "Sponsored" labels and live entries still appear, because the plugin then adds them to the text itself.

### 5.4 The whole newspaper, from start to finish

Each row was checked in both architecture documents.

| Step | Plugin (engine) | Theme (presenter) |
|---|---|---|
| **1. Start** | Setup: publication, team, sections, addresses, pages, people | Ready look, page patterns |
| **2. Plan** | Pitches, assignments, calendar | – |
| **3. Write and check** | Editor, media with rights, workflow, AI help | – |
| **4. Publish** | Now, planned, embargo, breaking, imported | Article in the layout of its format |
| **5. Front page** | Which story is where | Three layouts with zones |
| **6. Every category** | Sections without limit, topics, authors, dates, latest, videos, galleries | One page design for each |
| **7. Special pages** | Live blog, coverage, corrections, e-paper, classifieds, tips, newsletters, reader area | A template for each |
| **8. Be found** | Data, sitemaps, addresses, redirects | Clean and fast HTML |
| **9. Spread** | Photocards, social, push, newsletters, feeds | Share buttons, sign-up boxes |
| **10. Earn** | Ads, sponsors, networks, invoices | Fixed places with reserved space |
| **11. Correct** | Correction, update, retraction | Shown above the text |
| **12. Learn** | Views, income, production, weekly report | – |
| **13. Maintain** | Health, updates, roles, audit log, privacy | – |

**Where settings live:** everything about news, people, ads, search and services is in the plugin. The theme has only its look (six settings), and even these can be changed in the Newsroom.

---

## 6. Architecture

### 6.1 Overview

```
Newsroom app (/newsroom)     Theme and blocks     API · MCP · WP-CLI
          │                         │                    │
          ▼                         ▼                    ▼
┌──────────────────────────── Pressylo plugin ────────────────────────────┐
│ Actions: who → rate limit → permission → validate → run → audit → event │
│ Services: rules and calculations                                        │
│ Repositories: every query, always limited to what the person may see    │
└────────┬───────────────────────────────┬────────────────────────────────┘
         ▼                               ▼
 WordPress content                Pressylo tables, jobs, mail
```

**One rule, written once.** The app, API, MCP, AI and command line all call the same action, so none can skip a permission.

### 6.2 The action layer

Every operation is one class, for example `articles.publish_article`. It declares:

| Part | Purpose |
|---|---|
| Name | `module.verb_noun` |
| Input and output schema | Validation, TypeScript types and AI tool description from one source |
| Permission | The capability and how to find the record |
| Effect | Read, write or destructive |
| Confirmation | AI and MCP must show a preview first |
| Interactive only | Never available to API keys, MCP or automations |

- **Interactive only:** accounts, roles, permissions, passwords, security, permanent deletion, API keys. WordPress.org treats these as remote administration.
- Actions are registered as WordPress Abilities, which MCP uses.

**Core is a door too.** Articles are normal posts, so wp-admin, `wp/v2` and other plugins can also change them. The rules for publishing, section scope and embargo are therefore enforced in WordPress capability checks and save hooks, not only in our actions.

### 6.3 Technology

Already proven together in a large plugin of the owner. Exact versions are pinned in Phase 0.

| Layer | Choice |
|---|---|
| WordPress | 7.0 minimum, tested to the latest |
| PHP | 8.3 minimum, 8.4 or newer recommended (D6) |
| Database | MySQL 5.7+ or MariaDB 10.3+, InnoDB |
| Back end | Plain PHP, PSR-4, no framework |
| Newsroom app | React from WordPress, TypeScript, TanStack Router and Query, React Aria Components, React Hook Form |
| Editor | WordPress block editor packages from core |
| Style | Tailwind at build time, CSS variables. Never in wp-admin |
| Icons, font | Lucide, Inter. All local |
| Jobs | Action Scheduler |
| Theme | PHP templates, `theme.json`, plain CSS, minimal JavaScript, no framework |
| Build and tests | `@wordpress/scripts`, PHPUnit, Jest, Playwright, axe |

**Libraries:** only when building it ourselves is large or risky, the library is maintained (a release in the last 12 months), its licence fits, and it has no known open security problem. The list and the rules are in Section 24.9.

### 6.4 Folders

```
pressylo/
├── docs/                 This plan, later architecture, compliance rules
├── plugin/
│   ├── pressylo.php  uninstall.php  readme.txt
│   ├── src/
│   │   ├── Core/         Start-up, modules, requirements, lifecycle
│   │   ├── Platform/     Actions, Access, Auth, Audit, Mail, Jobs, Http, Rest…
│   │   ├── Modules/      Articles, Workflow, Advertising, Newsletters…
│   │   └── Theme/        The public functions for themes
│   ├── app/              Newsroom app: packages, shell, modules, sign-in
│   ├── blocks/           Blocks for any theme
│   ├── templates/        App page, emails
│   ├── languages/  tests/
├── theme/
│   ├── style.css  theme.json  functions.php  readme.txt  screenshot.png
│   ├── templates and template-parts/  patterns/  assets/  inc/  languages/
├── .github/workflows/    Tests, builds, previews, releases (Section 24.6)
├── SECURITY.md           How to report a security problem privately
├── tools/                Build, checks, packaging, sample data
└── tests/e2e/            Plugin alone, theme alone, both together
```

### 6.5 Extension points

Documented hooks and registries for modules, actions, story formats, notification types, email providers, AI features, ad networks, social networks and front page zones. Another source of news sends its items with the action `content_import.submit_item`. Only real points, no speculative ones.

---

## 7. Data

### 7.1 What stays in WordPress

| Data | Where |
|---|---|
| Article text, title, standfirst, status, date, revisions | `post` and core revisions |
| Static pages | `page` |
| Sections, topics | `category`, `post_tag` |
| Images, video, audio, PDF | Media library |
| Comments | Core comments |
| Staff and reader accounts | `users`, with WordPress roles |

**Workflow stages are not WordPress post statuses.** The status stays `draft`, `pending`, `future`, `publish` or `private`. The stage is stored beside it. If Pressylo is switched off, no article disappears or becomes public by accident.

### 7.2 Pressylo tables

All begin with `{prefix}pressylo_`. Columns are fixed in the plugin architecture.

| Group | Tables |
|---|---|
| **Editorial** | `article_details` (one row per article: stage, desk, main section, format, priority, due time, embargo, breaking), `article_bylines`, `author_profiles`, `desks`, `desk_members`, `assignments`, `editorial_comments`, `checklist_items`, `stage_changes`, `pending_edits`, `preview_links` |
| **Publishing** | `front_page_versions`, `front_page_placements`, `coverage_packages`, `coverage_articles`, `live_updates`, `corrections`, `epaper_editions`, `epaper_pages`, `polls`, `poll_options`, `poll_votes` |
| **Media** | `media_details`, `media_uses` |
| **Advertising** | `advertisers`, `ad_orders`, `ad_order_lines`, `ad_campaigns`, `ad_creatives`, `ad_slots`, `ad_campaign_slots`, `ad_daily_stats`, `ad_invoices`, `ad_payments`, `classifieds` |
| **Audience** | `newsletters`, `newsletter_issues`, `subscribers`, `subscriptions`, `saved_articles`, `reader_follows`, `push_subscriptions`, `push_subscription_topics`, `push_messages`, `photocard_templates`, `photocards`, `social_posts`, `news_tips` |
| **Growth** | `metric_events` (short-lived buffer), `article_daily_stats`, `referrer_daily_stats`, `redirects` |
| **Automation** | `ai_usage`, `api_keys`, `webhooks`, `webhook_deliveries`, `mcp_connections`, `change_requests`, `connected_accounts`, `import_sources`, `imported_items` |
| **Platform** | `automations`, `automation_runs`, `audit_log_entries`, `notifications`, `notification_preferences`, `email_log_entries`, `email_suppressions`, `access_scopes`, `two_factor_methods`, `passkeys`, `access_tokens`, `rate_limits`, `idempotency_keys`, `background_jobs`, `message_templates`, `saved_views`, `database_migrations` |

A table is created only when its module is first switched on.

### 7.3 Rules

- Dates in UTC. Money as whole numbers in the smallest unit, with currency.
- Every index belongs to a named query. JSON is never used for something a list filters by.
- Uniqueness is enforced by the database, not only by code.
- `article_details` exists so that the busiest lists never search post meta.
- **Uninstall keeps all data by default.** Full deletion is a separate choice in Settings with typed confirmation. Articles and media are never deleted by uninstalling.

---

## 8. Newsroom control panel

### 8.1 Principles

Modern web app, not a WordPress screen. Three clicks or fewer for daily tasks. Never ask for what the system knows. One pattern for one job. Phone first for reporters, keyboard first for editors. Plain words. Undo instead of "Are you sure?".

### 8.2 Layout

One frame for all screens:

- **Sidebar:** publication logo and name, folding groups, collapse at the bottom. Settings are in the group Administration and in the profile menu. Items can be reordered, pinned and hidden.
- **Top bar:** search (Ctrl K), "+ New", help, notifications, light or dark, profile.
- **Phone:** sidebar becomes a drawer, five items at the bottom.
- **Added for newsrooms:** a "View site" button and a visible **"Breaking"** action for people who may use it.

### 8.3 Menu

Everyone sees only what their role allows.

| Group | Items |
|---|---|
| **Overview** | Home · Inbox · Calendar · Analytics |
| **Editorial** | Articles · Assignments · Pitches · Live blogs · Special coverage · Corrections |
| **Site** | Front page · Breaking news · Pages · Menus · Sections · Topics · E-paper · Polls |
| **Library** | Media · Authors |
| **Audience** | Readers · Comments · Newsletters · Subscribers · Push · Photocards · Social · News tips |
| **Advertising** | Overview · Orders · Campaigns · Creatives · Ad slots · Advertisers · Invoices · Classifieds · Reports |
| **Automation** | Automations · Write with AI · AI · Content import · API and webhooks · MCP |
| **Administration** | People · Roles · Desks · Audit log · Settings · Speed · Health |

| Phone bar for | Items |
|---|---|
| Reporter | Home · My articles · New · Inbox · More |
| Editor | Home · Articles · Front page · Inbox · More |
| Ad manager | Home · Campaigns · Reports · Inbox · More |
| Advertiser | Home · Campaigns · Invoices · More |

### 8.4 Page types and main screens

Every screen is one of these types. A new type needs a written reason.

| Type | Used for | Always has |
|---|---|---|
| **List** | Articles, orders, readers… | Search, filters, saved views, sort, bulk actions, "+ New" |
| **Record** | One campaign, one person… | Header with actions, tabs, history |
| **Form** | Create and edit | Few fields first, "More fields", error beside the field, draft kept |
| **Editor** | Article, photocard | Large work area, details panel, state of saving |
| **Counter** | Live blog | One field, one main button, result on the same screen |
| **Board, calendar** | Workflow, plan, ad availability | Columns or days, moving by drag, menu or keyboard |
| **Planner** | Front page | The real layout, with a list view beside it |
| **Dashboard** | Home, analytics, search health | Key figures, each with a link to its list |
| **Settings, wizard** | Settings, setup | Sections, save bar. Steps that can be left and resumed |
| **Sign-in** | Login, second step, reset | Logo of the publication, one task |

| Screen | What makes it good |
|---|---|
| **Home** | Different for each role. Reporter: my deadlines and returned articles. Editor: what waits for me, today's plan, late stories. Owner: published today, views in the last 30 minutes, ad income, problems |
| **Articles** | Saved views (Mine, Needs edit, Scheduled, Published today). Filters by section, desk, stage, author, date. Bulk actions with undo |
| **Workflow board** | Columns are stages. Drag, or the same by keyboard. Red when late |
| **Article editor** | Clean writing area in the middle, details panel on the right: workflow, sections, image, SEO, AI, comments, history. One main button that says the next step |
| **Calendar** | Day, week and month, with scheduled and due stories. Drag to reschedule |
| **Front page** | Picture of the real layout, drag stories into zones, preview on phone and desktop, publish all changes at once |
| **Live blog desk** | Type and press Enter. Pin, edit, mark as key moment |
| **Ad calendar** | Slots down, days across: sold, free and overbooked |

**Every screen has all states:** loading, empty with next step, no result, error with retry, no permission, read-only, saving and saved, offline, changed by someone else, very long text, hundreds of rows.

### 8.5 Design tokens

Around the brand color of Pressylo.

| Token | Light | Dark |
|---|---|---|
| Brand, main buttons | `#B80000` with white text (contrast 6.9:1) | `#B80000` with white text |
| Brand hover | `#930000` | `#930000` |
| Links and active items | `#B80000` | `#FF8A80` (7.9:1 on the page) |
| Soft background | `#FDF0F0` | `#3B1719` |
| Page, card | `#F7F8FA`, `#FFFFFF` | `#15171C`, `#1E2128` |
| Text, secondary text | `#0F172A`, `#475569` | `#F1F5F9`, `#A9B4C4` |
| Success, warning, information | `#166534`, `#92400E`, `#0369A1` | `#86EFAC`, `#FCD34D`, `#7DD3FC` |
| Error, deleting | `#9F1239` | `#FDA4AF` |
| Dividing line, only decoration | `#E2E8F0` | `#343A46` |
| **Border of fields and switches** | `#7C8798` (3.4:1) | `#7D8899` (4.4:1) |
| **Focus ring,** 2 px with a gap of 2 px | `#B80000` | `#FF8A80` |

- All pairs were calculated: every text has at least 4.5:1 and every border of a control at least 3:1, on page and card. The prototype may change a tone, never go below these limits.
- `#B80000` as text on the dark page has a contrast of only 2.6:1, so dark mode uses the lighter red for text.
- **The brand is red, and red usually means danger.** So a main button is filled red, while a deleting button is outlined, has a trash icon and names what it deletes. Errors always have an icon and words. Color alone never carries meaning.
- The publication can choose its own accent color. Contrast is checked.
- Corners 4, 8 and 12 px. Spacing in steps of 4 px. Text 14 px, 16 px in phone fields. Motion 150 ms, off when the person prefers less.

### 8.6 Fully responsive

**Every screen works fully at every size. No feature is only for computers.** The same rule holds for the website, sign-in, reader area, emails and our pages in wp-admin.

| Screen | Width | Newsroom |
|---|---|---|
| **Phone** | 320 to 767 px | One column, bottom bar, menu as a drawer, panels fill the screen, main button near the thumb |
| **Tablet** | 768 to 1023 px | Menu as icons, one or two columns, details panel over the page |
| **Computer** | 1024 to 1535 px | Open menu, details panel beside the page |
| **Wide screen** | 1536 px and more | More columns and rows. Lines of text never become too long |

- **No sideways scrolling of the page.** Lists become short cards on phones. Only real grids, such as the ad calendar, scroll inside their own area, with the first column fixed.
- **Parts adapt to the space they have,** not only to the screen. So the same card works in a page and in a panel.
- **Upright and sideways** both work, and nothing is locked. Notch and phone keyboard never cover a field or button.
- **Touch, mouse, pen and keyboard** all work. Nothing depends on hovering.
- **Everything that can be dragged can also be moved without dragging:** a menu "Move to…" by tap or click, and the keyboard.
- **Browsers:** the last two versions of Chrome, Edge, Firefox and Safari, on Android and iPhone too.

**The difficult screens on a phone**

| Screen | On a phone |
|---|---|
| **Article editor** | Text fills the screen, tools above the phone keyboard, details open as a sheet, the main button stays visible |
| **Front page** | List of zones. Open one, move stories up or down, replace, pin, preview, publish |
| **Workflow board** | One stage at a time, switch by tabs. "Move to…" on each card |
| **Calendar** | List of the day, with a small month above it |
| **Ad calendar** | One slot at a time with its days, or the grid in its own area |
| **Roles and permissions** | One group at a time, not the whole table |
| **Analytics** | One chart below the other. Each chart also as a table |

### 8.7 wp-admin

Only a small entry: **Welcome**, **Status** and **Open Newsroom**, in plain WordPress style. wp-admin stays fully usable for administrators. Sending newsroom staff from wp-admin to the Newsroom is a setting, never for administrators.

### 8.8 Rules of use and accessibility

The measure is **WCAG 2.2 AA**, the international standard. Its new points were read on 30 December 2026.

| Topic | Rule |
|---|---|
| **Keyboard** | Everything works with it, in a sensible order. Focus is always visible and **never hidden behind a fixed bar** |
| **Zoom** | Text to 200%, the whole page to **400%** without sideways scrolling |
| **Touch areas** | 44 px for normal buttons, never below 24 px |
| **Forms** | Label always visible above the field, never only grey text inside. Right phone keyboard for email, number and date. Browser may fill in known data |
| **Errors** | Beside the field and in one summary on top. Say what happened and what to do. What was typed stays |
| **Never ask twice** | What was entered once in a process is filled in or offered |
| **Sign-in** | Pasting and password managers work. No puzzle. The code field accepts the code by paste or from the phone |
| **End of session** | Warning before it, with "Stay signed in". Text is kept and is there after signing in again |
| **Saving** | Articles and front page drafts save by themselves. Settings have a save bar. Leaving with unsaved changes warns |
| **Undo** | For normal actions. Permanent ones show number and example and need a typed word |
| **Links** | Every screen, tab and filter has an address, so Back, bookmarks and sharing work |
| **Waiting** | Answer to a tap within 0.1 s. Grey shapes while loading, progress for long work. A button cannot be pressed twice by accident |
| **Help** | "?" at the same place on every screen, short help under difficult fields, short tour for each role |
| **Screen reader** | Names for all controls, changes are announced politely, charts have a table |
| **Languages** | Texts may be 40% longer than in English. Bangla and Arabic have fitting fonts and line heights. Right-to-left mirrors the layout |
| **Weak connection** | Text is kept on the device and sent when the connection returns. If someone else changed the article, both versions are shown |

**Tested with people:** in Phase 0 with the clickable design, and before release with the real product, at least five people of a newsroom do these tasks without help:

| Task | Goal |
|---|---|
| Publish breaking news from a phone | 60 s |
| Write and send an article for approval | Without a question |
| Approve or return an article from the Inbox | 15 s |
| Replace the lead story on a phone | 30 s |
| Add a live entry | 10 s |
| Start a banner campaign | 3 min |

A task that more than one person cannot finish alone is designed again.

---

### 8.9 Light and dark everywhere

| Place | Behaviour | Who chooses |
|---|---|---|
| **Website, reader account** | By device at first, with a switch in the header | The owner sets: by device with switch, always light, always dark. The reader's choice stays in the browser |
| **Newsroom, sign-in page** | By device at first. Light, dark or by device in the top bar | Each person, saved in the account. Before sign-in: the device |
| **Editor** | The writing area follows the Newsroom. The preview shows the website in both | – |
| **Emails** | Light, with colors and logo that also stay readable where the mail program darkens them | The mail program |
| **Pages in wp-admin** | Like WordPress itself | WordPress |
| **Print, invoices, e-paper pages, photocards** | Always their own fixed colors | – |

**Rules**
- **One list of colors** for light and one for dark. No screen and no template has a color of its own, so nothing can be forgotten.
- No white flash when a dark page opens. The browser's own bars, fields and scroll bars change too.
- Photos stay as they are. Logos, drawings and graphics with a transparent background get their dark version or a light area behind them.
- Ads stand on a light area, because most are made for white. Their colors are never changed.
- Colors inside articles come from the color list, so a colored box stays readable in both.
- Charts have their own colors for light and dark, and never tell something by color alone.
- In dark mode, higher areas are lighter instead of having a shadow.
- Every screen and template is tested in both, with the contrast limits of Section 8.5.

---

## 9. Sign-in and accounts

### 9.1 Sign-in

| Part | Rule |
|---|---|
| Page | `/newsroom/login`, with the publication's logo. `wp-login.php` keeps working |
| Methods | Password, or passkey |
| Second step | Authenticator app, email code, recovery codes. Required by default for owner, administrators and everyone who can publish or manage money |
| Through WordPress | Core checks the password. The `authenticate` filter, `wp_login` and `wp_login_failed` always run, so security plugins keep working |
| Protection | Limits per account and address, growing delays, lockout, alerts, the same message for wrong name or password |
| Reset | WordPress's own reset process |
| Sessions | Device list, sign out everywhere, idle limit |
| **Never** | Magic links, or an invitation that signs someone in. WordPress.org rejects both |

### 9.2 Staff accounts

- **Only a signed-in person with permission creates staff accounts.** Nobody can register as staff.
- An invitation lets the person set a password. Then they sign in normally.
- Leaving staff are **suspended**, not deleted. Their articles and bylines stay, and open work is handed over.
- Guest authors need no account, only an author profile.
- Access can have an end date, for example for freelancers.

### 9.3 Reader accounts

**Decided by the owner: part of 1.0.** A free account for visitors, in a small area at `/account` in the look of the theme.

| Readers can | Detail |
|---|---|
| **Save articles** | Read later, on every device |
| **Follow** | Sections, topics and authors, with a personal "For you" list of the newest articles |
| **Choose messages** | Newsletters and push topics in one place |
| **Comment** | With their name, and see their own comments and replies |
| **Manage the account** | Name, photo, email, password, passkey, second step, devices |
| **Own their data** | Download it, or delete the account. Comments are then deleted or made anonymous, as the publication has set |

**Rules**
- **Off by default.** The owner switches it on, together with WordPress's own setting "Anyone can register".
- **Registration runs through WordPress's own function.** Our code checks first that registration is open, because the function itself does not. WordPress sends a link to set a password, which also proves the email address. Then the reader signs in normally. The link never signs anyone in.
- The account always gets the role **Reader**, which can only read and manage itself. No Newsroom, no wp-admin, no admin bar. The role can never be chosen or sent by the visitor.
- Protection: rate limit, hidden field, minimum fill time, blocked addresses, the same answer whether an email exists or not. Unconfirmed accounts are deleted after 7 days.
- A reader who becomes staff is given a role by a permitted person.
- **Reading never needs an account** in 1.0. Newsletters and comments also work without one.
- **Speed:** public pages stay the same for everyone and stay cached. Saved and followed marks are loaded afterwards with one small request, only for signed-in readers.
- Only necessary data is stored. No reading history, unless the reader switches it on.
- Accounts are never created or changed through API keys, MCP, AI or automations.
- Sign-in with Google or Facebook is not in 1.0.

**Risk:** the compliance file (rule S2) wants accounts created only by a signed-in person with permission. This is a deliberate exception for readers only. Using WordPress's own registration, off by default and with the lowest role, keeps it defensible. It gets its own security review and an explanation for the reviewers.

---

## 10. Roles and permissions

### 10.1 Default roles

| Role | Can do |
|---|---|
| **Owner / Publisher** | Everything |
| **Newsroom Administrator** | People, settings, integrations. No ad money by default |
| **Editor-in-Chief** | All content, workflow rules, front page, corrections, publishing |
| **Managing Editor** | Plan, assign, edit and publish in all sections |
| **Section Editor** | Assign, edit and publish in own sections |
| **Copy Editor** | Edit text, headline and style. Move to the next stage |
| **Fact-Checker** | Read, comment, approve or return |
| **Reporter** | Pitch, write and send own articles |
| **Contributor** | As Reporter, only own assignments. For freelancers |
| **Photo Editor** | Media library, credits, galleries |
| **Audience Editor** | Newsletters, push, photocards, social, SEO fields, analytics |
| **Community Moderator** | Comments and news tips |
| **Advertising Manager** | All advertising, prices, invoices, reports |
| **Advertising Sales** | Own advertisers, orders and campaigns |
| **Advertiser** | Outside client: own campaigns, reports and invoices, read-only, and sending a creative for approval |
| **Reader** | Own account at `/account` only (Section 9.3). No Newsroom |

WordPress's own Administrator always has full access, so nobody is locked out.

### 10.2 Custom roles

Create, copy, rename and edit roles with a permission table grouped by module. Limits:
- Nobody can give a permission they do not have.
- WordPress administration rights (plugins, themes, users, code) cannot be put in a newsroom role.
- The last Owner cannot be removed.
- A role that people still have is deleted only after another role is chosen for them. So nobody loses access by accident.
- Every change is in the audit log (Section 22.4) and applies at once.

### 10.3 Scopes

A role says **what**. A scope says **where**: all, own desk, chosen sections, or own work. An editor can be Section Editor for Sports only.

### 10.4 Important permissions

| Permission | Why separate |
|---|---|
| Publish | Not everyone who edits may publish |
| Publish breaking news | Skips stages |
| Change a published article | Otherwise the change waits for approval |
| Unpublish or retract | Legal and trust effect |
| Manage front page | A public decision |
| View confidential tips | Protects sources |
| Manage ad money | Separate from ad delivery |
| Manage ad network codes | Affects every reader |
| Use AI, manage AI | Cost and data |
| Export data | Personal data |

A record someone may not see answers "not found".

---

## 11. Editorial workflow

### 11.1 Stages

```
Pitch → Assigned → Writing → Section edit → Copy edit → Ready → Scheduled → Published
                      ▲           │             │
                      └─ Returned with a reason ┘        any stage → Spiked
```

- **Optional stages:** fact-check, legal review, photo review.
- **Templates to start with:** *Simple* (write, approve, publish), *Standard* (above), *Strict* (with fact-check and legal). Each section can use its own.
- **A one-person site** chooses "No approval" and never sees stages.
- A stage has: who may move it on, checklist, time limit, who is told (Section 21.2). The four-eyes rule, "the writer cannot approve", is a switch.

### 11.2 Features

| Feature | Detail |
|---|---|
| **Pitches** | Idea, section, reason. Accept makes it an assignment, decline needs a reason |
| **Assignments** | Reporter, photographer, brief, place, length, deadline, files. Accept or decline |
| **Editorial comments** | On the article or a paragraph, with mentions. Never public |
| **Checklist** | Per workflow, which is chosen for a section, and per format, for example photo credit, two sources, alt text. Can block publishing |
| **Editing lock** | One person writes. Others see who, and may take over. Nothing is lost |
| **Autosave and versions** | Compare and restore any version |
| **Changes to published articles** | Without the right to publish, the change waits for approval while the public version stays |
| **Deadlines** | Reminder before, alert when late |
| **Inbox** | Everything that waits for me, approve or return in one tap |
| **History** | Who moved, changed and approved what, and when |

### 11.3 Publishing controls

| Control | Detail |
|---|---|
| **Schedule** | In the publication's time zone. A check every minute publishes anything WordPress missed |
| **Embargo** | Cannot be published, previewed publicly, syndicated or sent before the time |
| **Breaking news** | Fast path: headline, one paragraph, publish. Marked for editing afterwards |
| **Preview link** | For someone without account: random, expires, can be revoked, not indexed |
| **Expiry** | Unpublish or remove from lists on a date |
| **Update** | "Updated" time only when an editor says the change matters |
| **Correction** | Text, date and type (correction, clarification, editor's note). Shown on the article and on a corrections page |
| **Retraction** | The article is replaced by an explanation. The address stays |

---

## 12. Content

### 12.1 Article fields

| Group | Fields |
|---|---|
| **Text** | Headline, kicker, standfirst, body |
| **Alternative headlines** | Front page, search, social |
| **Credit** | One or more bylines with role (reporter, photographer, translator), dateline, source or agency |
| **Place** | Main section, more sections, topics, special coverage, location |
| **Media** | Main image, video, audio or gallery, with caption, credit and alt text |
| **By format** | Rating for a review, claim and verdict for a fact-check, person for an interview |
| **Labels** | Breaking, exclusive, opinion, sponsored, contains paid links, AI-assisted |
| **Control** | Priority, embargo, expiry, comments on or off, ads: all, only our own, or none |
| **Related** | Chosen by hand, otherwise automatic |

### 12.2 Story formats

Standard · Breaking · Live blog · Video · Audio · Photo gallery · Opinion · Editorial · Analysis · Interview · Review · Explainer · Fact-check · Press release · Sponsored.

A format sets the suitable fields, checklist, theme layout and structured data.

### 12.3 Blocks

News blocks for the editor, usable in any theme: key points, fact box, pull quote with speaker, timeline, related story, live updates, before and after image, poll, correction, article list, ad slot. Everything else is a core block, also documents: the file block shows a PDF inside the page.

Outside embeds (YouTube, X, Facebook) load only when the reader clicks, if the publication chooses that.

### 12.4 Live blogs

Short entries with time, author, media and "key moment". Pin, edit, delete. Readers get new entries without reloading. States: upcoming, live, ended. After the end it becomes a normal static page.

### 12.5 Media

Folders by collection, credit and licence with expiry date, **credit required before publishing** (a rule of the checklist, for the main picture), focal point, crop shapes for the theme, bulk edit, search by caption and credit, find where a picture is used, replace a file everywhere. WebP and AVIF files are accepted. Light files come from the module Image optimization (§12.5.1). Hidden location data is removed from uploads, which protects sources.

#### 12.5.1 Image optimization

An own module, on from the start. Nobody has to set anything. It uses the tools of browser and server, no library and no outside service.

| Setting | At first | What it does |
|---|---|---|
| **Optimize every new image** | On | WordPress cuts the sizes of JPEG and PNG pictures for the website as WebP, in the same step in which it makes them smaller. It counts for every upload: Newsroom, media library of WordPress, imports |
| **Make large JPG photos smaller before the upload** | On | The browser sends at most 2560 pixels. Uploads in wp-admin are not changed before |
| **Quality** | Balanced | Smaller (74), balanced (82) or best (90) |
| **Existing images** | Not started | A person starts and pauses it. Runs in the background, one picture after the other, the newest first |

- The picture itself and the sizes for emails, networks and search engines keep their format, and so do logos and icons in all sizes. GIF is not changed.
- **Existing pictures** are changed all or nothing: WordPress hears of the new files when all of them are made. The old files stay, because published articles name them. These articles use the light files at once through `srcset`, and their text is not changed. Old files are deleted together with the picture.
- A picture that is missing, broken, too large for the memory or has the same name as another one stays as it was and is counted. One that stopped the server twice is left out.
- **Module off:** new uploads work as in WordPress. Light files that exist stay in use.

### 12.6 Authors

Photo, biography, position, desk, contact and social links, expertise. Linked to an account or a guest. Public author page. Merging two profiles keeps all articles.

### 12.7 Special coverage

Elections, budget, tournaments: title, introduction, cover, ordered articles, live blog and timeline. Own page and front page zone.

### 12.8 E-paper

For papers with a print edition. One edition per date with pages as images or a PDF, reader with page view, zoom and download, archive by calendar. Linking areas of a page to articles comes later.

### 12.9 Classifieds and notices

Job, property, tender, public notice, obituary. Entered by staff, with category, price, contact and automatic expiry. Outsiders send through a form, and staff approve.

---

## 13. Front page and site control

- **Zones come from the theme:** lead story, top stories, section rows, opinion, video, most read, special coverage.
- **A zone is filled** by hand, automatically (newest in a section, most read) or mixed: pinned stories first, then automatic.
- A story is not repeated in another zone unless allowed.
- **Pin with an end time.** Expired pins leave by themselves.
- **Changes are prepared as a draft** and published together, now or scheduled. Undo restores the last version.
- **Section pages** have the same tool.
- **Breaking news bar:** text, link, end time, one or several items.
- **Live preview** at phone and desktop size, with the real theme.
- **Automatic fallback:** a zone nobody fills is never empty.
- **Menus and pages** can be edited in the Newsroom. They are normal WordPress menus and pages.

---

## 14. Advertising

The main income of most newspapers, so it is a full module, not an add-on. It works in the whole site: front page, sections, articles, lists, live blogs, newsletters.

### 14.1 Structure

```
Advertiser → Ad order (sale) → Order lines → Campaign (delivery) → Creative (the ad) → Ad slot (place)
```

Google and other networks, and the paper's own ads, are campaigns without an order.

### 14.2 Ways to earn

One order can contain several of them, and one invoice covers all.

| Way | How it is sold and shown |
|---|---|
| **Banner, text, native and video ads** | Campaign in ad slots |
| **Google AdSense, Google Ad Manager** | Fills what is not sold directly |
| **Other ad networks** | Small extra plugin through our extension point. Pressylo's core does not change |
| **Sponsor of a section, coverage page or live blog** | "Presented by" with logo, in its own small slot |
| **Sponsored article** | Written or supplied article, clearly labelled |
| **Newsletter ad** | Campaign in the newsletter slot |
| **Photocard sponsor** | Labelled line on the card |
| **Paid classifieds and notices** | Order line with the price of the notice |
| **Paid links in articles** (affiliate) | Marked as paid link in the editor. The link gets `rel="sponsored"`, and the article shows a notice by itself |
| **Anything else,** such as a print ad or event | Free order line, so it is on the same invoice |
| **Subscriptions, donations** | After 1.0 (Section 3.2). Orders and invoices are already built so that they fit |

### 14.3 Ad slots and sizes

- **Slots of the theme:** header, below header, front page 1 to 3, beside the lead, section top, sponsor line, between list items, article top, in the article, article end, article side, phone bottom.
- **Slot of the plugin:** newsletter.
- **Own slots:** the ad team creates a slot, and puts it anywhere with the block "Ad slot": in a page, an article or a widget area. No code.
- **Standard sizes:** 970×250, 970×90, 728×90, 300×600, 300×250, 336×280, 160×600, 320×100, 320×50, 300×50.
- **Own sizes:** any width and height that fits the place, for example 600×200. The Newsroom shows the largest possible size and refuses a larger one.
- Each slot has sizes for phone, tablet and desktop. A size that is wider than the screen is never chosen.
- The space is reserved before loading, so the page does not jump.

**In articles**
- The first ad comes after the third paragraph and at least 150 words. Then one for every 300 words, five at most. All three numbers can be changed inside the limits of Section 14.7.
- Never between a heading and its text, inside a quote, list or table, or beside a picture that belongs to the story.
- Each article: all ads, **only our own ads** (for accidents, death, war and other sensitive news), or none. The same choice exists for each section.

### 14.4 Creatives

| Type | Detail | Where |
|---|---|---|
| **Image** | With a second version for phones, link, alt text. JPEG, PNG, GIF, WebP, AVIF | Every slot |
| **Text** | Headline, one or two lines, link | Every slot and newsletters |
| **Native** | Image, headline, text in the theme's style, labelled | Lists, articles, front page |
| **Video** | Own file, without sound, starts by click | Articles, side |
| **Ad network** | By account and unit number | Every slot that the rules of the network allow |

- Every ad can name who paid for it. Needed for political ads in many countries.
- The publication can refuse kinds of advertisers, for example gambling.
- **No free field for foreign JavaScript, and no HTML or ZIP banner.** It would let one stolen account attack every reader, and WordPress.org may refuse it (V4). Networks are connected by their numbers, and the plugin loads their official script. An advertiser who only has an HTML banner or a tag is served through Google Ad Manager, which is made for that.

### 14.5 Campaigns

| Part | Options |
|---|---|
| **Price model** | Fixed price per period, per 1,000 impressions (CPM), per click (CPC) |
| **Goal and limit** | Dates, impressions, clicks, budget, daily limit, even or fast delivery |
| **Priority** | Sponsorship → standard → network → house ads |
| **Targeting** | Section, topic, page type, device, language, day and hour. Exclude sections or topics. No profiles of readers |
| **Rotation** | Equal or weighted, several creatives |
| **Frequency** | Maximum per reader and day, stored only in the browser and only with consent where required |
| **Exclusivity** | A slot for one advertiser, or no competitor on the same page |
| **Availability** | Calendar of free and sold slots. Warning when overbooked |
| **Approval** | Draft → review → approved → running → paused → ended. The link is checked |
| **Delivered too little** | The ad team is told early, and can extend the campaign or give a credit |

### 14.6 Delivery and counting

1. The server prints the slot with the few campaigns that fit this page, with their dates.
2. A small script in the browser picks one by priority, time, weight and frequency. So a cached page stays fast and rotation still works.
3. Paused and finished campaigns are in one tiny static file that the browser reads. It needs no PHP, and the page cache of the whole site does not have to be cleared.
4. **Nothing sold, or the network has no ad:** the next one in the order is shown, at last a house ad. If there is none, the place stays empty without a label.

- **Impression:** counted when half of the ad was visible for one second without a break. For very large ads (more than 242,000 pixels, such as 970×250) 30% is enough. This is the IAB definition as Google Ad Manager quotes it. Loaded and visible are separate numbers.
- **Click:** the ad links directly to the advertiser and the click is reported beside it. There is no forwarding address that could be misused for foreign links.
- Known robots, staff and repeated clicks are left out.
- **Honest limit:** these are our own numbers, not certified by an audit body. Very large sites should deliver through Google Ad Manager. Pressylo then manages slots, orders and invoices.
- Money from Google is seen in the Google account. Pressylo does not guess it.

### 14.7 Rules of Google and of good advertising

Read in Google's official AdSense pages and the Better Ads Standards on 30 December 2026. Pressylo keeps the technical rules by itself:

| Rule | How Pressylo keeps it |
|---|---|
| **Label** only "Advertisements" or "Sponsored links" | Fixed choice of these two, translated. No free text |
| **No ads on empty or low-value pages,** error and thank-you pages, pages being built | Fixed list of pages without ads. Lists need 3 articles, articles 150 words |
| **Not more ads than content** | Phones 30% of the content height at most, computers 50%. Tested for each template |
| **No refreshing by itself** | An ad is asked for once for each page view. New live entries never bring or change an ad |
| **No mistaken clicks** | Distance to menus, "Next", players, gallery arrows and download links. No ad looks like an article card without its label |
| **Sticky ads:** only on computers, 300 px wide at most, one at a time | Google never fills our phone bottom slot. That slot is for own ads. Who wants it from Google switches on Google's own anchor ad |
| **No Google ads in emails,** pop-ups or apps | Newsletters, feeds, API and the Newsroom get only own ads or none |
| **Nobody clicks own ads** | Signed-in staff see a grey box with the name of the slot instead of a Google ad |
| **Links of Google ads** are not changed or opened in a new window by us | We never touch them |
| **`ads.txt`** must name the account | The line for AdSense is added by itself when the account number is entered. The line for Ad Manager is typed in once. Health checks it |
| **Google must be able to read the page** | Health warns if robots rules block it |
| **Consent** in Europe, the UK and Switzerland: personalised ads need a consent tool certified by Google | Setup explains it and links Google's list. Without consent the script is not loaded |
| **Privacy policy** must explain Google's cookies | Ready text for WordPress's privacy guide |
| **Automatic articles** without a person's check should have no ads | They have "only our own ads" until a person has reviewed them (Section 18.4) |

- **Auto ads** (Google places ads itself) are a switch, off by default. The screen warns: Google then decides about places, and our limits on number and layout cannot be promised.
- **Not possible for any software:** the approval of the site, the content rules (for example violence, hate, copied texts) and real visitors. These belong to the publication. **Nobody can promise that Google accepts a site.**
- Google can change its rules. They are read again in Phase 8 and before each large release.

### 14.8 Money

- Rate card: price per slot and model, and for sponsored articles, notices and photocards, with discounts.
- Order with number, lines, period, price, tax and status.
- Invoices with number, printable page and email. Payments are recorded by hand: cash, bank, mobile payment, partial.
- Issued invoices are never changed or deleted, only cancelled or credited.
- Report: income by advertiser, way to earn, slot, period and salesperson. Unpaid and overdue. CSV export.

### 14.9 Reports

Impressions, visible rate, clicks, click rate, income, delivery against goal. By campaign, creative, slot, device and day. The advertiser sees only their own and can receive them monthly by email.

### 14.10 Trust

- `ads.txt` editor with syntax check. A real file on the server always wins. The file must lie at the root of the domain: if WordPress is in a subfolder, Health says what to do.
- Sponsored content is labelled in the article, in lists, in feeds and in structured data, and its links use `rel="sponsored"`.
- Ad networks load only after consent where the publication requires it, through the WordPress Consent API.
- Ads can be switched off per article, section or for the whole site with one switch.
- No tricks against ad blockers.

---


## 15. Audience and distribution

| Module | Features |
|---|---|
| **Reader accounts** | Save, follow, message choices, own data (Section 9.3). In the Newsroom: list, search, suspend and delete readers, growth numbers |
| **Comments** | WordPress comments with a fast moderation screen: approve, reply, edit, spam, block words and addresses, close after days, close per article. Editor's choice. AI may suggest, a person decides |
| **Newsletters** | Several lists (daily, breaking, sports). Automatic digest or made by hand. Template with article picker and ad slot. Test, schedule, results. **Confirmation by email required**, one-click unsubscribe, bounces removed |
| **Web push** | Readers choose breaking news, sections, topics and authors, with or without an account. Sent automatically when publishing, or by hand. Limits and rules in Section 21.2. Encrypted, no outside company except the browser's own push service |
| **Social publishing** | Facebook Page, X, Telegram, LinkedIn. Own text and image per network, now or scheduled, preview, state and retry. The publication connects its own accounts. Others through webhooks |
| **News tips** | Public form with files. Handled by few people, assigned or turned into an assignment. The address of the sender is not stored, and tips can be anonymous. The form says honestly that it is not a fully protected channel |
| **Polls** | One question, one vote per browser, end date. Result states that it is not representative |
| **Contact form** | Question, report a mistake in an article, advertise with us, privacy. Each subject goes by email to the right team |

**Public forms:** rate limit, hidden field, minimum fill time. No outside captcha by default.

### 15.1 Photocards

A photocard is a ready picture for Facebook, Instagram, WhatsApp, X and Telegram: photo, headline, date and logo. **Pressylo makes it by itself for each article.**

| Topic | Detail |
|---|---|
| **Automatic** | Made when an article is ready or published, also for scheduled, imported and API articles. For all articles, or only chosen sections and formats |
| **Without a designer** | Headline, photo, section, date, author and logo come from the article. The headline shrinks and breaks well. The photo is cut around its focal point |
| **Templates** | Standard · Breaking · Quote with portrait · Opinion · Two photos · Number of the day · Live · Special coverage · Without photo · Today's top stories (several cards) |
| **Sizes** | Square 1080×1080, portrait 1080×1350, story 1080×1920, wide 1200×630 |
| **Brand** | Logo, colors and web address come from the publication. Last line and background are set for each template. The font is fixed, because each further one would add more than 1 MB |
| **Template settings** | Colors, position of text and logo, frame, date, section label. Simple choices with preview, no full design program |
| **Edit one card** | Shorter headline, colored words, other photo, other template. The article does not change |
| **AI** | Suggests a short headline or the best quote. A person decides |
| **Use** | Download, copy the text for the post, or publish with Social publishing, now or later |
| **Languages** | Bangla, Arabic and Latin letters are drawn correctly, right-to-left too |
| **Sponsor** | A labelled sponsor line, if the card is part of an ad order |

**Rules**
- **Only pictures with the right to use them.** A photo with an expired or missing licence is not used, and its credit is printed when required.
- Nothing before the embargo or the publication. A card made in advance has a mark "Not published" until then.
- When the headline changes, the card is made again. If it was already posted, the editor is told, because the old post cannot change by itself. After a correction or retraction the editor is told too.
- The card is made on the publication's own server. No outside service.
- The search and sharing picture of the article stays the clean photo. Using the card there is a setting, because search engines prefer pictures without a logo layout.

---

## 16. Search and AI search

**Goal:** every public page is easy to find, understand and quote, for search engines and for AI search such as Google AI Overviews, ChatGPT, Claude and Perplexity.

**Honest limit:** nobody can promise a rank or a place in AI answers. We can fulfil every technical condition, prevent mistakes and make good journalism easy to understand.

**Main rule: automatic first.** Plugin and theme do the technical SEO work. The newsroom only writes good articles (Section 16.11).

### 16.1 What the search companies say

Read in their official documents on 30 December 2026.

- **Google:** AI search follows the same rules as normal search. A page must be indexed and allowed to show a text excerpt. No special file, markup or AI version of the text is needed.
- **So good SEO is the base of AI search,** and we do not build tricks beside it.
- OpenAI, Anthropic and Perplexity use **separate robots** for search and for a user's request. OpenAI and Anthropic also have one for training. They can be allowed or refused one by one.
- Many pages made by AI or copied without added value can break Google's spam rules.

### 16.2 Who does what

| Plugin | Theme |
|---|---|
| Structured data, titles, descriptions, canonical address | Clean, meaningful HTML with one main heading and correct order |
| News sitemap, feeds, robots rules, IndexNow | Complete text in the HTML without JavaScript |
| Redirects, status codes, noindex | Real links to sections, topics, authors and older pages |
| Checks in the editor, Health | Speed, phone layout, no jumps |
| Author, publisher and correction data | Shows author, dates, sources and corrections visibly |

Data for machines always says the same as the visible page.

### 16.3 Every page

| Part | Rule |
|---|---|
| **Title and description** | Good automatic values, own ones possible |
| **Address** | Section, number, short words (Section 16.10) |
| **Canonical** | One address for each content. Print view, filters and tracking parts of an address do not count as pages |
| **Status codes** | Moved: 301. Removed for ever: 410. Not found: a real 404 |
| **Redirects** | Automatic when an address changes. List of broken addresses |
| **Index only what helps** | Search results, empty topics, thin archives, previews, reader area: noindex |
| **Languages** | Language of the page is marked. With Polylang or WPML the versions are linked |
| **Links** | Related stories, topics, coverage pages and breadcrumbs, so no article is left alone |
| **Archive** | Every article can be reached by links, also after years |

### 16.4 Structured data

| Page | Type |
|---|---|
| Article | `NewsArticle`, with author, dates, pictures in three shapes, publisher, section |
| Opinion, review, live blog, video, audio | The fitting type |
| Author | `ProfilePage` and `Person` with position, expertise, links |
| Publication | `NewsMediaOrganization` with logo, contact, team, editorial rules, correction rules |
| Lists | `BreadcrumbList`, `ItemList` |
| Corrections | Correction with date in the article |

### 16.5 News and Discover

**Google News needs no application and no special feed.** Google says that publishers are considered automatically for Top stories and the News tab, if they follow its rules. Nobody can promise to be shown. So Pressylo has a check **"Ready for Google News"** in Search health:

| Google wants | Pressylo |
|---|---|
| Clear dates and names of authors | Automatic on every article |
| Information about authors, publication, publisher | Author pages, imprint, pages made by the setup |
| Contact | Contact page made by the setup |
| Not more advertising than content, sponsored content named | Section 14.7 |
| Original and honest content | People. AI articles: Section 18.4 |

- **Search Console and Bing:** the confirmation code is entered once in Settings, under Search. Home reminds of it. Results in Google News are seen in Search Console.
- **Feeds for partners** such as news apps: full or short text with picture and credit, one address for each partner.
- **News sitemap:** articles of the last two days, up to 1,000 per file.
- **Pictures** at least 1200 px wide, 16:9, with permission for large previews. The editor is warned when a picture is too small.
- **First publication and update** are separate and honest. A new date only for a real change.
- **IndexNow** tells Bing and other participating engines about new, changed and removed pages. It is off until the owner switches it on.
- Feeds for sections, topics and authors.

### 16.6 AI search

What helps a machine to understand and quote correctly is also good for readers:

- **Answer first:** standfirst and first paragraph say what happened. Block "Key points".
- **Clear facts:** who, where and when in words and dates, not only "yesterday".
- **Sources and quotes** with name, position and link.
- **Who wrote it:** author page with experience, publication page with rules and contact.
- **Topic and coverage pages** with a short explanation, kept current.
- **Corrections** visible and in the data, so wrong facts are not repeated.
- **Fact-checks and explainers** with question, answer and evidence.

### 16.7 Control of robots

The owner decides in simple words, and can change each robot. Nothing is blocked until the choice is made in setup.

| Group | Examples | Suggested |
|---|---|---|
| **Search engines** | Googlebot, Bingbot | Allow |
| **AI search** | OAI-SearchBot, Claude-SearchBot, PerplexityBot | Allow, to be found and linked |
| **Request of a user** | ChatGPT-User, Claude-User, Perplexity-User | Allow. OpenAI and Perplexity say these may not follow robots rules |
| **AI training** | GPTBot, ClaudeBot, Google-Extended | The owner's decision. Blocking them does not remove the site from search |

- Written into the `robots.txt` of WordPress. A real file on the server wins, and Health says so.
- For single articles and sections: no excerpt, short excerpt, or not indexed. **A page without excerpt also disappears from Google's AI answers.** The editor sees this warning.
- Google has its own switch for AI answers in Search Console. The setup guide explains it.
- **robots.txt is a request, not a lock.** Who ignores it must be stopped by the host or firewall.
- `llms.txt` is only a proposal, and Google ignores it. It is available, off by default, without promise.

### 16.8 Protection of quality

- Imported copies point to the original, or are not indexed.
- Articles published by AI without a person pass fixed checks and are not indexed until somebody has looked at them, unless the owner decides otherwise (Section 18.4).
- Sponsored articles are labelled, their links marked, and they can be kept out of the index.
- Too many new topics or almost empty topics are reported.

### 16.9 Checks

**In the editor:** a short list with reasons, before publishing. Title length, standfirst, picture size, alt text, author, section, links to older stories, date words, noindex. **No points and no keyword counting.**

**In Health:** site hidden from search engines, sitemap reachable, robots rules, broken links, pages without title, picture or author, double titles, structured data errors, slow templates.

**In Analytics:** visits from search, news, Discover, social and **AI services** such as ChatGPT and Perplexity, as far as the browser tells it.

**If Yoast, Rank Math or another SEO plugin is active,** Pressylo leaves the shared parts to it and adds only what is missing, so nothing is printed twice.

### 16.10 Addresses

**Decided by the owner: section + number + short words.**

```
yoursite.com/country/dhaka/48213/gopalganj-mosjide-miking/
             section subsection number  short words
```

| Page | Address |
|---|---|
| **Article,** every format | `/country/dhaka/48213/gopalganj-mosjide-miking/` |
| **Section, subsection** | `/country/`, `/country/dhaka/` |
| **Next page of a list** | `/country/dhaka/page/2/` |
| **Topic** | `/topic/election/` |
| **Author** | `/author/rahim-uddin/` |
| **Archive by date** | `/date/2026/12/30/` |
| **Newest articles, all videos** | `/latest/`, `/latest/video/` |
| **Special coverage** | `/coverage/election-2026/` |
| **Newsletters** | `/newsletters/` |
| **E-paper** | `/e-paper/2026-12-30/` |
| **Page** | `/about/` |
| **Reader area, control panel** | `/account/`, `/newsroom/` |

**Articles**
1. **The number finds the article.** It is the WordPress number, so it is unique without extra work.
2. **One address is the main one.** All others with the same number forward to it for ever (301): without words, with wrong words, with an old or wrong section.
3. **The main section decides,** when an article is in several sections.
4. **Words:** three to six, in Latin letters. Bangla is written in Latin letters, not translated. Pressylo suggests them, the editor can change them. Without words the address is section and number.
5. **After publishing the words stay,** also when the headline changes. Only an editor changes them on purpose.
6. **The number is not a secret and needs none.** Permissions protect unpublished articles. A guessed number of a draft, planned or embargoed article gives "Not found" and tells neither headline nor section. Preview links are different: they use a long random code.

**Sections**
- The word is **section**, as in newspapers and in the data standard schema.org (`articleSection`). In WordPress it is the category.
- Sections can lie inside each other without limit. Two or three levels are recommended. From the fourth on, the Newsroom gives a hint about long addresses.
- No `/category/` in the address.
- A section cannot have a reserved name (`newsroom`, `account`, `topic`, `author`, `date`, `latest`, `page` and every other address of Pressylo), only digits, or the address of an existing page.
- **Every article has a section.** WordPress's "Uncategorized" gets a proper name in the setup, for example "News".
- **A section with articles is deleted** only after another section is chosen for them. Old addresses forward.
- When a section is renamed or moved, the Newsroom first shows how many addresses change. Old ones forward.

**Choices in Settings:** section, number and words (default) · section and number · words in the site's own script, for example Bangla. Bangla letters become long codes when shared, and WordPress stores only about 22 of them.

**Existing sites keep their addresses.** Setup changes nothing without a clear yes. After a change old addresses forward to the new ones.

### 16.11 Automatic SEO

**An article with headline, text, section and a photo with a description fulfils all our technical SEO rules without any further work.** Every automatic value can be changed, none has to be.

| Work | Who |
|---|---|
| Page title, description, address words | **Automatic,** from headline, standfirst or first paragraph |
| Canonical, index rules, robots rules | **Automatic** |
| Structured data, breadcrumbs, social previews | **Automatic** |
| Sitemaps, feeds | **Automatic** |
| Forwarding after a changed address | **Automatic** |
| Picture sizes, shapes, late loading | **Automatic.** The focal point can be corrected |
| Related stories, links to topics and sections | **Automatic** |
| Author page and author data | **Automatic,** from the profile |
| Telling Bing and others about news | **Automatic,** once IndexNow is switched on |
| Dates of publication and real updates | **Automatic** |
| Headings in the wrong order | **Repaired** with one click |
| Description of a photo (alt text) | **By AI,** if AI is on: suggested or automatic (Section 16.12). Otherwise written once for each photo and used again everywhere |
| Topics, links to older stories | **Suggested,** or automatic with AI |
| Better title for search | **By AI,** if AI is on. Not needed |

**Once, in the setup:** name of the publication, logo, contact, pages for editorial rules and corrections, choice about AI robots.

**Only people can do:** true and original reporting, good headlines, own photos, sources, and connecting Google Search Console.

**What "100%" means here:** every technical rule of Section 16 that a machine can check is checked and passed, for every kind of page. It does not mean a guaranteed place in Google or in AI answers.

### 16.12 AI finds and repairs SEO problems

```
article saved, or nightly check → problem found → can a rule repair it? → otherwise AI → otherwise a person
```

| Problem | Repaired by |
|---|---|
| Structured data, canonical, sitemap, redirects, headings in the wrong order, picture sizes | **Rule,** always, without AI |
| Missing or weak search title and description, photo description, topics, key points, links to older stories, search words in a natural way | **AI** |
| Thin text, missing source, wrong fact, missing author, too small photo | **A person.** The reason and the next step are shown |

- **The owner chooses:** "Show me first" (default) or "Repair automatically".
- **"Repair all"** works through the old archive too, in small portions, with the cost shown before.
- Every AI change is in the history, and one click undoes it.
- **AI never changes** a published headline, an address, a date, a quote or a fact for SEO.
- Nothing is written only for search engines. That would break Google's rules.

---

## 17. Analytics

Own, simple and private. No cookies, no profile of a person, no link to reader accounts, no outside service.

**Off until the owner agrees.** The setup asks once, in clear words: what is counted, what is stored, for how long. The box is not ticked in advance. It can be switched off at any time.

| Without counting | What happens |
|---|---|
| "Most read" | Shows "Latest" instead, never invented numbers |
| Ads at a fixed price for a period | Run normally, without delivery numbers |
| Ads sold by views or clicks | Cannot be started. The screen explains why |
| Production numbers of the newsroom | Work, because they do not concern visitors |

A second choice makes counting wait for the **visitor's** consent, through the site's consent plugin. Whether a country needs that is decided by the owner. The readme and a text for the privacy policy describe the counting.

- **Article:** views, reading time, scroll depth, source, device.
- **Newsroom:** views in the last 30 minutes, most read (hour, day, week), by section, author, format, search terms on the site.
- **Production:** published per day and desk, time from assignment to publishing, late stories, number of corrections.
- **Audience:** newsletter, push and social results.
- Home shows the numbers for the role. Weekly report by email. CSV export.
- Google Analytics can be connected by its number, off by default and with consent.

**Counting for growth:** one small message per page view with the views and ads together, collected first and added up by a job. Raw entries are deleted after a short time.

Production numbers are for planning. A setting hides individual numbers from everyone but the person and their editor.

---

## 18. AI

### 18.1 Principles

1. **The owner chooses how much AI does,** for each task: by hand, with help, or automatic (Section 18.2).
2. **The publication is responsible** for everything it publishes, also for text by AI.
3. **Off until set up.** The publication uses its own provider and key.
4. **Shown.** It is recorded which articles used AI, and how much. The label for readers is a setting. For articles published without a person it is on.
5. **Text is data, not a command.** Instructions hidden in an article, tip or imported page have no effect.
6. **Same permissions** as the person who uses it.
7. **Everything also works without AI.**

### 18.2 Three levels

| Level | Who does the work | Start |
|---|---|---|
| **By hand** | A person. AI does nothing | Without AI |
| **With help** | AI prepares, a person accepts, changes or discards | Default when AI is on |
| **Automatic** | AI does it, a person can look and undo | Switched on by the owner, for each task |

| Task | With help | Automatic possible |
|---|---|---|
| Section, topics, address words, search title and description, photo description, short headline for photocard | ✓ | ✓ |
| Repair of SEO problems (Section 16.12) | ✓ | ✓ |
| Recognise sensitive news and show only our own ads there | ✓ | ✓ |
| Texts for social posts, push, newsletter | ✓ | ✓ |
| Write a whole article | ✓ | ✓ as a draft |
| **Publish without a person** | – | ✓ only with the checks of Section 18.4 |
| Accounts, roles, passwords, payments, permanent deletion | **Never** | **Never** |

**"Prepare article"** does the whole first row with one click, or by itself when an article is saved for approval. The writer only checks.

### 18.3 What AI can do

| Where | What AI does |
|---|---|
| **Write an article** | From a topic and an instruction alone, or from links, files, notes and press releases. See below |
| **Writing help** | Headline ideas, standfirst, summary, key points, shorten, simplify, "In our style", an own wish, grammar and house style |
| **Translate** | Whole article into a new draft, names and quotes kept |
| **Check** | List of claims that need a source, missing facts, possible legal risk, bias, difference between headline and text |
| **Media** | Photo description, caption draft, finding a fitting photo in the own library, transcript of audio and video |
| **Community** | Suggests decisions for comments |
| **Assistant** | Ask in the Newsroom: "What is late today?", "Prepare a newsletter from today's top five". It can do every normal task the person may do. Changes need confirmation |

**Write with AI, step by step**

1. The person gives topic and instruction, for example "Write 400 words about the new metro line, simple language". Optional: section, format, length, language, sources.
2. AI collects facts from the given sources, and through the provider's own web search if the owner has allowed it. Each fact keeps its source.
3. AI writes by the house style, Google's advice and the rules of Section 16: answer first, clear facts, named sources, natural headings.
4. AI checks its own text against the sources. **What has no source is marked,** and never presented as a fact.
5. The complete draft appears: headline, standfirst, text, section, topics, search data, key points, photo suggestion, sources.
6. The person changes it, asks for changes ("shorter", "add background") or publishes.

- **Quotes are never invented.** Only quotes from a source, with its name.
- **The byline is honest:** the publication's desk, or the person who worked on it. Never an invented reporter.
- Every result shows before and after. The house style guide is written once in Settings and used everywhere.

### 18.4 Publishing without a person

The owner can allow this for each source or app. An article is published only when **all** checks are passed. Otherwise it waits in the Inbox with the reason.

| Check | Stops when |
|---|---|
| **Permission** | The source is not marked for it, or the stop button is pressed |
| **Limit** | More articles in an hour or day than allowed. At first 5 an hour, 30 a day |
| **Complete** | Headline, text, section or source is missing, or the text is too short |
| **Not twice** | The same story was already published |
| **Not copied** | Too many sentences are the same as in the source. Only for texts written by AI, because a licensed text of an agency is the same on purpose |
| **Facts** | The source is not named, or AI finds that a person must read it first (task "Check claims" switched to automatic) |
| **Sensitive** | Death, crime with names, children, health advice, elections, religious conflict. These always wait for a person |
| **Photo** | Stops nothing. A photo comes along only when the source names its licence. Otherwise the article has no photo |

**After publishing** the article is marked "Not yet reviewed". Until a person taps **"Reviewed"**, it has the AI label, only our own ads, and is not in search engines. The owner can change the last point for each source.

**Why these limits exist.** Read on 30 December 2026:
- **Google Search** names as spam: collecting feeds or other content to make many pages, also when it is automatically reworded or translated, if it adds little value. The whole site can lose its place.
- **Google** says it is critical that people check the facts of AI texts before publishing.
- **AdSense** allows no ads on automatically made content that nobody reviews.
- **Copyright:** facts are free, the text and photos of another newspaper are not. Rewording does not always solve this.

So the best result for search and income is: AI does the work, **a person taps once.** That takes seconds for each article. Fully automatic is possible, with the risk named openly.


### 18.5 Providers and control

- **Main way: our own provider connections:** Anthropic, OpenAI, Google, Azure and OpenAI-compatible services. The key is entered in the Newsroom and stored encrypted.
- **Also possible: the AI connection of WordPress 7.0,** if the site already has one. It is not the main way, because WordPress stores its keys unencrypted, any plugin can read them, and each provider needs a further plugin installed in wp-admin.
- **Easy to connect:** choose the provider, paste the key, press "Test". Pressylo chooses fitting models. Everything else is optional.
- Quick, strong or own model for each task, monthly limit per publication and person, usage and cost overview. At the limit AI pauses, and the newsroom works on by hand.
- What is never sent: confidential tips, embargoed articles unless allowed, personal data of subscribers and advertisers.
- If the provider is down, everything else works normally.

---

## 19. API, webhooks and automatic publishing

### 19.1 REST API

- **Public, read-only:** articles, sections, topics, authors, front page, live blog, search. Only published content. Cached.
- **With key:** create and change articles, media, assignments, campaigns and reports.
- `wp/v2` keeps working.
- **Keys:** named, limited permissions and sections, end date, allowed addresses, last use, revoke at once. Stored only as a hash. **They work only on Pressylo's own routes** and never for "interactive only" actions.
- Documentation page inside the Newsroom, made from the same schemas.
- Repeated requests with the same key do not create an article twice.

### 19.2 Webhooks

Events such as `article_published`, `article_updated`, `breaking_news_published`, `campaign_ended`, `subscriber_confirmed`. Signed, repeated on failure, with log and resend. Connects Zapier, Make, n8n, apps and print systems.

- **Every event of the list can be chosen,** several for one address.
- **"Send test"** shows at once whether the other side answers.
- A public article is sent with headline, address, section, author, picture and times. **A draft or an embargoed article never sends its content,** only number and stage.
- A slow or broken receiver never slows down publishing.

### 19.3 Articles from other apps and sources

**Any other program can send articles:** an own news collector, Zapier, Make, n8n, an agency or a second website. One address, one key, one message for each article.

```
your app → POST …/content-import/submit-item → checks → draft, or published
        ← number, state, address, reason if it waits
```

| The app sends | Pressylo does |
|---|---|
| **A finished article** | Fills in what is missing, such as topics and search data, and publishes or saves it |
| **Material:** facts, links, notes, with an instruction | AI writes the article (Section 18.3), then the same way |

| Topic | Rule |
|---|---|
| **Needed** | Own number of the app, and headline with text, or material |
| **Possible** | Standfirst, section, topics, photo address with credit and licence, sources, author, language, format, time of publication, "written by AI" |
| **Result for each app** | Draft (default) · approval with one tap · published at once, with the checks of Section 18.4 |
| **Sent twice** | The same number changes the first article or is ignored. Never a second article |
| **Safety** | Own key for each app, only for sending. Limits, stop button, everything in the log |
| **Easy** | The Newsroom shows address, key, a ready example and a "Send test" button |
| **Answer later** | A webhook tells the app when the article is published or refused |

**Pressylo can also fetch by itself:** RSS and Atom, agency API, JSON, CSV and other sites for archives. The same rules apply:

| Part | Content |
|---|---|
| **Rules** | Section, author, label, image, keywords to include or refuse, duplicates found |
| **AI step** | Optional: summary, translation, topics, new article |
| **Rights** | For each source: licence, credit, full text or short text with link, canonical address. The publication must confirm that it may use the content |


### 19.4 Simple automations

**One sentence, three choices:** *When* this happens → *only if* → *do* this. Everybody who can fill in a form can use it.

| When (one) | Only if (up to three, not required) | Do (up to five) |
|---|---|---|
| **Any event of Pressylo:** article published, changed, approved, retracted · breaking news · live entry · correction · comment · campaign · invoice · subscriber · import · deadline missed · publishing failed | Section, topic, format, author, language, breaking yes or no, written by AI yes or no, stage | Call a webhook · tell people in the Newsroom · email the team · social post · push · photocard · newsletter · create an assignment · AI help as a draft |
| **A time:** every day, on weekdays, every week | – | The same |

**Ready recipes** open as a filled form, which is changed if wanted and saved: publish → social post · breaking → push · every morning → newsletter · sports article published → tell the sports desk · article withdrawn → email the team · publish → webhook. The usual messages of the newsroom need no automation (Section 21.2).

**So it works reliably**
- It runs in the background. Publishing never waits for it.
- **Never twice:** the same article is posted once per channel, even when a job is repeated.
- **No endless loop:** what an automation does never starts another automation.
- **No flood:** old articles from an import start nothing public. Too many public messages in an hour pause the automation and tell everybody who manages automations.
- An automation has only the rights of the person who made it. It **cannot publish, delete, or change accounts and settings.** Automatic publishing has its own way with checks (Section 18.4).
- "Try it" shows what would happen, without sending. Each run is in a list: done, skipped with the reason, or failed with "Again".

**Not planned:** branches, waiting steps, own code or a drawing board. Who needs that sends a webhook to Zapier, Make or n8n, which do it better.

---

## 20. MCP

People can connect AI apps such as Claude or ChatGPT to their newsroom.

| Can do | With confirmation | Never |
|---|---|---|
| Search articles and archive, read drafts allowed to the person, calendar, assignments, analytics, ad reports | Create draft, edit draft, assign, schedule, publish, front page change, create campaign | Accounts, roles, passwords, security, permanent deletion, keys, plugins, settings of the site |

- Built on the official WordPress MCP adapter, already tested with the official MCP clients. Only one class of ours touches it, because it is below version 1.0.
- Each person connects their own account, with sign-in and consent screen, and sees and ends connections.
- **A change waits for a person.** The AI app prepares it, and the person confirms it in the Newsroom, where the exact change is shown. The app cannot confirm for itself. Only the own drafts can be saved at once, if the person allows it for this connection. That is off at first.
- Publishing through MCP is a separate permission and off for each new connection.
- Limits and full audit log.

---

## 21. Email and notifications

### 21.1 Email

**Works at once, better when connected.** Three ways to send:

| Way | For | Setup |
|---|---|---|
| **WordPress default** (at first) | Start, small sites | Nothing. If another email plugin is installed, it goes through that one |
| **SMTP** | Any email service or own server | Server, port, encryption, name, password. Ready values for well-known services |
| **Provider by API** | Newsletters, many messages | **Amazon SES, Brevo, Mailgun, Postmark, Resend, SendGrid** with a key, **Google Workspace and Microsoft 365** by signing in |

These eight connections are already proven. Every other service works through SMTP, and developers can add one.

- **Connecting takes four steps:** choose → enter the key → "Send test email" → check of the domain. It becomes active only after a successful test, so email is never broken by a wrong key.
- **Up to three roles:** main, reserve if the main one fails, and one of its own for newsletters if wanted. So a big newsletter never delays a sign-in code.
- **Honest advice:** the WordPress default often lands in spam, and hosts limit the number. Before the first newsletter, the Newsroom recommends SMTP or a provider.
- Keys are stored encrypted and never shown again.
- One mailer for everything: queue, limit per minute, retry, second provider as reserve.
- Log with state, reason and resend. Bounces and complaints are handled.
- Check of the domain (SPF, DKIM, DMARC) with clear instructions.
- One template with the brand of Section 22.3. Every text can be edited, with preview in light and dark, on phone and computer.

### 21.2 Notifications

**One system for everything.** Something happens → the system decides who must know → each person gets **one** message, on the channels that person chose. Editors, authors, advertisers and readers all use the same system.

| Channel | Where it appears | For |
|---|---|---|
| **In the app** | Bell with number and list. A short note at the edge if the Newsroom is open. Readers: a bell at `/account` | Always on |
| **Push** | On the phone or computer, also when the browser window is closed. This is the "browser notification", there is no second kind | Who allowed it on the device |
| **Email** | At once, or one summary a day | Who wants it, and always for security |

**Inbox and bell are different.** The Inbox is work that waits for me and stays until it is done. The bell is news and can be read away.

**Who is told what: newsroom**

| When this happens | Who | At first by |
|---|---|---|
| Article sent for approval | Everyone who may approve this stage **in this section**, not the whole newsroom | App, push |
| Approval waits longer than the stage allows | The same people and the head of the desk | App, push, email |
| Returned, approved | Writer | App, push |
| Published, scheduled time changed, withdrawn | Writer, if somebody else did it | App |
| Change to a published article waits, accepted, refused | Approver, then the writer | App |
| Assignment given, changed, cancelled | Reporter, photographer | App, push, email |
| Assignment accepted, declined, pitch sent | Who assigned it, head of the desk | App |
| Pitch accepted, declined | Who sent it | App |
| Deadline near | Reporter | App, push |
| Deadline missed | Reporter, head of the desk | App, push |
| Mention or answer in an editorial comment | The person | App, push |
| Breaking news published | Editors, audience team | App, push |
| **Publishing failed** | Who published, editors, administrators | App, push, email |
| Reader comments wait, news tip arrived | Moderators, people for tips. **A tip shows no content, only "A new tip"** | App, once an hour at most |
| Imported or AI article waits | Editors of the section | App |

**Who is told what: advertising and system**

| When this happens | Who | At first by |
|---|---|---|
| Creative or classified waits | Ad team | App |
| Creative accepted or refused, campaign started, ended | Advertiser, seller | App, email |
| Campaign ends soon or delivers too little, invoice overdue | Seller, advertising manager | App, email |
| Invoice issued | Advertiser | Email |
| New device, password or second step changed, role changed | The person | App, email. **Cannot be switched off** |
| Account locked after wrong sign-ins, many exports | Administrators | App, email |
| Email, social, AI, import or job problem, storage nearly full | Administrators | App, email |

**Who is told what: readers**

| When this happens | Who | At first by |
|---|---|---|
| **Breaking news** | Devices that chose "Breaking news" | Push |
| **New article** in a followed section, topic or by a followed author | Devices that switched on the bell beside "Follow" | Push |
| The same | Signed-in readers who follow it | Bell at `/account`, "New for you" |
| Answer to my comment, my comment was approved | The reader with an account | Bell, email if wanted |
| Account and security | The reader | Email |
| Daily or weekly overview | Subscribers | Newsletter (Section 15) |

- **Push works without an account.** The reader presses "Get notifications", chooses breaking news, sections or topics, and only then the browser asks. The browser is never asked when a page opens.
- **Every published article is sent automatically to those who follow its section, topics or author.** The editor sees the number of devices before publishing, can change the text or switch push off for this article. Old, imported and changed articles are not sent.
- **A reader gets an article once,** even if section, topic and author all fit.
- At most five a day for each device (can be changed) and none at night. Breaking news is outside both limits, and the publisher sees a warning after the third in one day.
- **iPhone and iPad:** push works from version 16.4, and only after the reader has put the website on the Home Screen. The page explains it in two pictures there.

**Rules that keep it calm**
- **Never about my own action.** Who publishes an article gets no message that it was published.
- **Only who may see it.** The right is checked when the message is made, and again when it is sent and opened.
- **Done by one is done for all.** If one editor approves, the message disappears for the others and planned emails are cancelled.
- **No double message.** Push goes first. The email of the same event follows only if it is still unread after 15 minutes. Security goes everywhere at once.
- **Similar ones become one line:** "8 comments wait", not eight messages.
- **Quiet hours** and days off for each person. Then only failed publishing, breaking news and security come through.
- **The locked screen shows nothing confidential:** no text of drafts, embargoed articles, tips or ad prices.
- Each message opens exactly the right screen, and the important ones have their button there, for example "Approve".
- Each person chooses by type and channel in "My account". The Newsroom sets what is on at first for each role.
- Own rules, such as "tell the sports desk when a cricket article is published", are made as an automation (Section 19.4) and use the same system. A person never gets the same event twice.

**Not planned:** SMS, WhatsApp, sounds, chat, and an own app in the app stores. A webhook can connect Slack, Teams or SMS services.

---

## 22. Settings and platform tools

| Settings | Content |
|---|---|
| **Brand** | Logo, icon, colors, watermark, sharing picture (Section 22.3) |
| **Publication** | Name, contact, language, time zone, date format, currency. Imprint: publisher, editor, address, registration number. Social profiles. A second calendar in the header if wanted: Bangla or Hijri. |
| **Newsroom** | Address, wp-admin access |
| **Editorial** | Workflow, stages, checklists, formats, labels, house style |
| **Site** | Front page, breaking bar, comments, corrections page |
| **Advertising** | Slots, rate card, tax, invoice numbers, networks, `ads.txt` |
| **Audience** | Reader accounts, newsletters, push, social accounts |
| **Search and analytics** | Defaults, publication data, sitemap, robots, IndexNow, feeds, own counting |
| **Photocards** | Brand, templates, sizes, automatic making |
| **Email** | Sender, provider, templates, domain check, log |
| **Notifications** | What is on at first for each role, texts, quiet hours, limit for readers |
| **AI and automation** | Providers, limits, labels, import, API, webhooks, MCP |
| **People and security** | Roles, second step, sessions, limits, audit log |
| **Speed** | Cache state, Cloudflare, "Clear all" button, last cleared pages |
| **Data** | Modules, import, export, trash, how long data is kept, uninstall choice |

Name, logo, icon, language and time zone are WordPress's own settings. The Newsroom only edits them, so they exist once.

### 22.1 Setup wizard

**Goal: a new user without technical knowledge has a working newspaper in about ten minutes.** Every step has one question, a good answer already chosen, one sentence of explanation and "Skip". Nothing has to be understood in advance.

| Step | Question | What Pressylo then does |
|---|---|---|
| **1. Publication** | Name, language, country, logo, and if wanted a logo for dark and an icon | Time zone, date form, currency, colors from the logo as a suggestion. Shows the brand in light and dark |
| **2. Kind** | Daily newspaper, local news, magazine, own mix | Suggests sections, front page layout and formats |
| **3. Sections** | Tick, rename, add | Creates the sections. The theme shows the largest ones in its menu by itself |
| **4. Team** | Only me, small team, large newsroom | Chooses the workflow. Only me: no approval steps |
| **5. Look** | Pressylo Daily or the present theme, layout, color | Live picture of the front page |
| **6. AI** | Provider and key, or "Later" | Tests the key. Asks how much AI may do (Section 18.2) |
| **7. Search and visitors** | Addresses, AI robots, visitor counting, telling search engines about news | Sets everything of Section 16. These points are never ticked in advance |
| **8. Speed** | Checks the server, cache plugin and Cloudflare | Recommends the fitting cache plugin (Section 24.8). Shows what is good and what one click can improve (Section 24.7) |
| **9. Ready** | Summary | Creates pages: About, Contact, Team, Editorial rules, Corrections, Privacy draft. Fills the front page. Opens the first article |

- **Only name and one section are needed.** "Use recommended settings" jumps from step 2 to 7.
- Can be left and continued. Every step can be repeated later without losing anything.
- **An existing site** is recognised. Its articles, sections, addresses, pages and menus stay as they are, and each change is shown before.
- Sample articles on request, marked as samples, removed with one click.
- Nothing is sent outside before the person agrees in that step.
- If a step fails, the others go on, and the list below names it.

**Afterwards on Home: "Your next steps",** which tick themselves: first article · test email · second step for sign-in · invite people · connect Google Search Console · complete the privacy page · first ad or AdSense · newsletter · backup. Each opens the right screen. The list disappears when it is done or closed.

### 22.2 Platform tools

- **Import from an existing WordPress site:** posts already there simply become articles. Nothing is moved or changed. Co-author data of common plugins can be taken over.
- **Audit log:** Section 22.4.
- **Trash** with restore. **Search** over everything allowed.
- **Health:** jobs, missed schedules, email, storage, cache, permalinks, conflicts, and the versions of PHP, database and WordPress. A version that gets no more security repairs is shown in red, with what to ask the host.
- **Privacy:** WordPress export and erasure of personal data, and how long data is kept (Section 22.5).
- **Multisite:** each site is a separate newsroom.

### 22.3 Brand

**One screen, "Brand". Set once, used everywhere.** Only the name is required. Everything else has a good default or is made from what is there.

| Part | Used for | If empty |
|---|---|---|
| **Logo** | Website, sign-in page, Newsroom, emails, invoices | The name in the headline font |
| **Logo for dark** | The same places in dark mode, photocards on dark | The normal logo on a small light area, so it is always readable |
| **Short logo** (square) | Phone header, folded sidebar, profile picture on photocards | The site icon |
| **Site icon** | Browser tab, phone home screen, push messages | First letter of the name on the brand color |
| **Site icon for dark** | Browser tab in dark mode, in browsers that support it | The normal icon |
| **Brand color** | Buttons, links, labels, emails, photocards | `#B80000` |
| **Watermark** | Photocards and own photos | Switched off |
| **Sharing picture** | Links to pages without a photo | Made from logo and color |

- **The dark tone of the brand color is worked out by itself,** so it always has enough contrast. A color that cannot be read is refused with the nearest good one.
- **Live preview** of website, Newsroom, email, photocard and browser tab, light and dark beside each other, before saving.
- **The publication's brand, not ours:** readers see no Pressylo logo anywhere. In the Newsroom the name Pressylo stands only in help texts and where the plugin itself is meant.

**Watermark**
- Off at first. Choices: logo or text, corner, three sizes, strength.
- For photocards, and if wanted for **own photos** in articles. **Never on photos of agencies or others,** because their licences usually forbid changes.
- The original stays untouched. Only the sizes for display get the mark, so it can be removed or changed later.
- The picture for search engines stays without it, like the photocard rule in Section 15.1.

### 22.4 Audit log

**The memory of the newspaper.** Many people work at the same time. The log answers later, without doubt: who changed what, when, from where, and what was there before.

**What is written down**

| Group | Examples | Kept at first |
|---|---|---|
| **Editorial** | Created, saved by hand, sent, returned with reason, approved, published, changed after publishing, withdrawn, corrected, deleted. Front page, breaking news, live entries, comments decided | 3 years |
| **Administration** | People, roles, rights, settings, modules, keys, automations, exports, plugins switched on or off | 3 years |
| **Money** | Orders, prices, campaigns, invoices, payments | 10 years |
| **Security** | Sign-in, sign-out, new device, locked account, password and second step | 1 year |

- **Not written:** automatic saving while typing, only looking at something, clicks of readers. Otherwise nobody finds anything. **Exception:** opening a news tip and exporting data are written down.
- **Every door counts:** Newsroom, wp-admin, API, AI apps, import, automation, AI. The entry always names the person and the way, for example "Automation *Share news*, made by Mira Sen".
- **Changed text is not copied into the log.** The entry points to the saved version of the article, so the log stays small and "Compare" shows every word.
- Passwords, keys, tips and personal data of readers are never in it.

**Where it is used**

| Place | Who |
|---|---|
| **"History"** on every article, campaign, invoice, person | Everybody who may open it. Security details are not shown there |
| **Audit log** in Administration: filter by person, article, action, group, way and date | Owner, Newsroom Administrator: all. Editor-in-Chief: Editorial. Advertising Manager: Money |
| **Export** as a table (CSV) | Owner, with second step. The export itself is written down |

A table shows who, what, which record and when. A click opens the details, for example what was changed and through which door. An action on 200 articles is one line that can be opened.

**How long it is kept**
- The owner chooses for each group: from 90 days to 10 years, or for ever. Tax and press law differ by country, so the setting says: ask your adviser.
- **Making the time shorter needs the second step, shows how many entries will go, starts after 7 days and is told to all owners.** So nobody can quickly wipe traces.
- Old entries are removed at night in small batches. One line remains: how many, of which time.
- The internet address is removed after 90 days, the entry stays.
- **What belongs to the article itself stays as long as the article,** whatever is set here: its stages with name and reason, its versions, and corrections.

**Trust**
- Nobody can change or delete a single entry in the Newsroom, not even the owner.
- An action and its entry are saved together. If the entry cannot be written, the action does not happen.
- If a person leaves, the name stays in the log. If the law requires erasing, the name is replaced by "Former member 12", and the entry stays.
- **Honest limit:** who has the password of the server or database can change everything there. No plugin can prevent this. For more protection, export regularly to another place.

### 22.5 How long data is kept

One screen under Settings, Data. Everything ends by itself, so the database does not grow without end.

| Data | Kept at first |
|---|---|
| Audit log | See Section 22.4 |
| Notifications | 90 days |
| Email log | 90 days |
| Webhook deliveries | 30 days |
| Automation runs | 90 days |
| Sent push messages | 13 months, only numbers, no list of who got it |
| Push devices | Until the reader ends it, the browser says it is gone, or it was not used for 365 days |
| News tips | 180 days |
| Deleted articles in the trash | 30 days, a rule of WordPress, not on this screen |
| Statistics by day, also of ads | 13 months, then by month |
| Unconfirmed readers and subscribers | 7 days, always |
| Pictures of photocards | 90 days |
| Ended classifieds | 365 days |
| Use of AI | 800 days |
| Words of the website search | 180 days |
| Imported items | 90 days |
| Articles, versions, corrections, invoices | For ever |

---

## 23. Theme

> **The theme is the whole newspaper as the reader sees it:** full, modern and ready at once, not a minimal theme. How it is built is in [theme-architecture.md](theme-architecture.md).

### 23.1 Pages

| Page | Content |
|---|---|
| **Front page** | Four layouts: **modern (default)**, classic broadsheet, magazine, local news. 23 zones, eight ways to show a block. Blocks can be moved, hidden and renamed |
| **Section, topic, author, date** | Lead story, list, subsections, follow links to feeds |
| **Latest** | All newest articles, or only videos, audio or galleries |
| **Article** | Layouts: standard, wide image, video, gallery, opinion, live blog, sponsored |
| **Special coverage, live blog, e-paper, corrections, classifieds, news tips, newsletters** | Shown when the module is on. Polls appear inside articles and side areas |
| **Search** | Filters by section and date |
| **Reader account** | Sign in, register, saved, following, messages, profile. Supplied by the plugin, styled by the theme |
| **Pages** | About, team, contact, advertise, privacy, terms, editorial policy, newsletter |
| **404, print view** | Useful, with popular stories |

### 23.2 Parts

Header with date · main and section menu · large menu with all sections · topics of the day · live line · mobile menu · breaking news bar · article card in several sizes · byline · share links · reading progress · related and most read · newsletter box · ad slots · comments · footer with imprint.

**Share buttons** count as plugin functions in the theme rules, so the plugin supplies them and the theme styles them.

### 23.3 Design

- A design of its own, serious and calm: strong headlines, good reading width, clear hierarchy. No copy of an existing news site.
- Color, fonts and spacing in `theme.json`. Default accent `#B80000`. Light and dark.
- Font size, language and right-to-left. Bangla typography tested with real text.
- Local fonts only.

**Ready, then changeable**
- Both installed: a complete newspaper without any setting. The setup wizard adds name, logo, sections, pages and, if wanted, a sample newspaper of about 40 articles.
- Four ready styles and eight choices: style, color, two fonts, size of article titles, header, light or dark, fixed header. More is not needed, because the design is finished. Every combination is tested.
- **All ad places are ready** on every page type. An ad place stays invisible until it has an ad.
- For more: patterns, widgets, own CSS, child theme.

### 23.4 Type of theme

**Recommended: PHP templates with `theme.json` and full support of the block editor.** It gives the best control over complex news layouts and speed, and fits the contract of Section 5.2. A pure block theme lets owners move everything by drag and drop, but complex front pages become harder to keep fast and consistent. See D5.

### 23.5 Rules for speed

Complete HTML from the server. Works without JavaScript for reading. Critical images first, others later. No jQuery, no slider library, no icon font.

### 23.6 Child themes, only for developers

**The theme is 100% ready without a child theme.** No function, page, layout or setting ever needs one, and the Newsroom never asks a user for one. A child theme is only for a developer who wants an own design.

| Person | Installs |
|---|---|
| **Every normal user** | Plugin and Pressylo Daily. Finished |
| **Developer with own changes** | A small child theme in addition. It contains only what is different |
| **Developer with a completely own design** | An own theme instead of ours. The plugin stays |

- In all cases the data comes from the plugin. Changing the design never touches an article.
- An own layout of a child theme appears in the Newsroom beside our four.
- Updates of our theme do not overwrite a child theme.
- How it is done is in the [developer guide](developer-guide.md), with one small example. The example lies in the public project, not in the theme that users install.
- **Not planned:** a page builder, a shop for layouts, or several child themes of our own.

---

## 24. Security, performance, scale, stability

### 24.1 Security

| Area | Rule |
|---|---|
| **Input** | Checked against a schema. Unknown fields refused |
| **Output** | Escaped where it is printed. Article HTML filtered by WordPress rights |
| **Requests** | Nonce and capability for every change. `admin-ajax.php` is used once, only to read the saved marks of a signed-in reader |
| **Routes** | Every REST route has a permission check. Public ones are on one short list, with rate limit |
| **SQL** | Only in repositories, always prepared, column names from fixed lists |
| **Uploads** | Allowed types only, real content checked, random names for private files. SVG not allowed. No archive or PHP file is ever written |
| **Outside requests** | None on activation, none without being switched on. One client: HTTPS, no private addresses, limits on time and size |
| **Secrets** | Encrypted, never sent back to the browser, never in logs |
| **App page** | Content Security Policy, no display in foreign frames, never cached. The full list of headers is in the plugin architecture, Section 26.1 |
| **Encryption key** | Can be replaced without losing data. There is a written procedure for a stolen key |
| **Reports from outside** | Anyone can report a security problem privately. Answer within 3 days, a critical one repaired within 7 days as a goal |
| **Drafts and embargo** | Never in search, feeds, sitemap, REST, related lists or cache. Tested for every way out |
| **Tips** | Few people, encrypted content and files, no address stored |
| **Forbidden** | `eval`, shell commands, `unserialize` of foreign data, dynamic includes, hidden code |

Each phase ends with a review using the security checklist. Sign-in, reader registration, uploads, ads, AI, API and MCP get their own review. No open critical, high or medium finding at release. Nobody writes "100% secure".

### 24.2 Performance budgets

First targets, confirmed by measuring in Phase 0 and then checked before each release.

| Newsroom | Limit |
|---|---|
| First JavaScript, compressed, without React | 120 KB |
| Each further screen (editor separate) | 60 KB |
| Sign-in page | 40 KB |
| Moving between screens | 300 ms |
| List request, 95% of cases | 300 ms |
| Database queries per request | 15, test fails above 25 |
| Save a draft, 95% of cases | 400 ms |
| Publish, until the answer, 95% of cases | 1 s. Social, email and photocards follow in jobs |
| Slowest single database query, with 1 million articles | 50 ms, and never a search through a whole large table. Full-text search: 1 s, with the result in the cache. Counting 100,000 devices for push messages: 150 ms |
| Memory of a request, WordPress included | 128 MB |
| One job | 30 s and 128 MB, then it continues in the next one |

| Public site, phone on 4G | Limit |
|---|---|
| Largest content visible (LCP) | 2.0 s, never above 2.5 s |
| Reaction (INP) | 200 ms |
| Layout shift (CLS) | 0.05, never above 0.1 |
| Theme CSS, JavaScript, compressed | 30 KB, 15 KB |
| Plugin JavaScript on an article, with ads and counting | 12 KB |
| Queries, front page with object cache | 25 |
| Page made by the server without page cache | 300 ms |
| Memory added by the plugin | 8 MB |
| New article on the front page after publishing | 60 s at most |

Third-party ad networks add their own weight, which we cannot limit. We load them late and reserve their space.

**Measured with Google Lighthouse** before every release, automatically on GitHub:

| Lighthouse score | Phone | Computer |
|---|---|---|
| Performance | 90 at least | 95 at least |
| Accessibility | 100 | 100 |
| Best practices | 95 at least | 95 at least |
| SEO | 100 | 100 |

- Pages: front page, section, article, live blog, search and author, with our own ads. Speed is measured in light only, because colors change neither size nor scripts; accessibility is measured in light and dark. The search page is left out of the SEO score, because it is hidden from search engines on purpose. The sign-in page is measured for speed and accessibility.
- Each page is measured five times and the middle value counts, because single results vary. A lower score stops the release.
- With Google ads the score is measured separately. It will be lower, and we cannot promise it.
- **Lighthouse is a laboratory.** Real visitors decide for Google: the limits above must hold for 75% of visits. After launch this is seen in Search Console, and in the trial newsroom before release.

**How:** cursor lists instead of page numbers in the app, no query per row, object cache with exact clearing by event, ready-made results for front page and most read, slow work in jobs, modules that are off cost nothing, page cache plugins are told exactly which pages changed.

### 24.3 Scale

**Test size:** 1 million articles, 500 staff, 200 sections and topics in daily use, 100,000 newsletter subscribers, 200,000 reader accounts, 100,000 push devices, 10 million audit entries, 1,000 active campaigns.

**Readers at the same time:** the target is **10,000 people on the site at once** during breaking news, with page cache.

| What they cause | About | Who answers |
|---|---|---|
| Pages, one a minute for each reader | 170 a second, 500 at the peak | Page cache |
| Live blog, one file every 20 seconds | 500 a second | Web server, without PHP |
| Counting messages | 170 a second | PHP. Sampled when the server is too small (P5) |

A simulation with 1, 2 and 3 processor cores reached it (Phase 0). In the load test only the server with three cores must pass; two cores hold it only on a quick machine. Real hosting is measured before the release, and the documentation says honestly what it reaches. A small shared host will not reach it.

| Possible bottleneck | Answer |
|---|---|
| Lists over a million posts | `article_details` with exact indexes, no search in post meta |
| Traffic peak at breaking news | Pages stay cacheable. Ads and counting do not break the cache |
| Many readers in a live blog | One small static file for all, without PHP |
| Counting every view and ad | Buffer, then sums per day. Can be sampled on very large sites |
| Clearing cache | Only the pages that changed |
| **Thousands arrive when a cached list expires** | One request renews it, all others get the last version for a moment |
| **Site on several servers** | No server keeps anything only for itself. Rules in the plugin architecture, Section 24.2 |
| Large newsletter | Small batches, continue after a stop |
| Breaking news to 100,000 devices | Small batches, several at once, newest first in the queue. Readers' bells need no row for each reader. Target: all sent within 10 minutes, measured before release |
| Audit log over years | Only additions, never changes, so nobody waits for anybody. Exact indexes, text only as a link to the version, old entries end |
| Search in a large archive | WordPress search first, with a point to connect an outside engine |

### 24.4 Stability

| Danger | Protection |
|---|---|
| Browser closes while writing | Autosave on server and device |
| Two people edit | Lock, version check, comparison |
| Scheduled story does not appear | Check every minute, alert, "publish now" |
| Same story published or sent twice | One key per task |
| A module has an error | It is switched off with a message. Site and other modules keep working |
| Provider down (AI, email, social) | Time limit, retry, clear state. Publishing always works |
| **Provider keeps failing** | It is paused and tried again later by itself, so it slows nothing down. The Newsroom shows it |
| Update fails | Small repeatable steps, new columns first, old removed a release later |
| **Update brings a mistake** | The version before runs with the new tables too, so going back one version is possible. Tested for each release |
| **No backup** | Reminder before a large update. Pressylo makes no backups itself, but says clearly when it finds no sign of one |
| Plugin switched off | Articles, authors' accounts and site remain |
| Weak hosting | Works without object cache and real cron, only slower. Health explains |

### 24.5 Tests

Unit, integration, **every action × every role × own and foreign section**, browser journeys on phone and desktop, accessibility, security, load with the numbers of Section 24.3, large data, going back one version. PHP 8.3 to newest, WordPress 7.0 to newest, MySQL and MariaDB, multisite. Plugin with 10 other themes, theme without plugin, common SEO and cache plugins. Structured data, robots rules and index rules are tested on every kind of page. Every rule of Section 14.7 that a machine can check is tested on every template. One test publishes an article with only headline, text, section and photo, and all technical SEO checks must pass.

**Main journeys:** pitch to publishing · breaking news in 60 seconds · correction · embargo · front page change · live blog · ad from order to invoice · photocard from publishing to social post · newsletter · AI-supported article · article written by AI from a topic · article from another app, published and waiting · first setup by a new user · MCP with confirmation · person leaves · sign-in with second step · reader registers, saves, follows and deletes the account.

### 24.6 Work on GitHub

**The project is public and free, so GitHub does the heavy work.** The owner's computer is only needed to look and decide.

**Facts, read in GitHub's documents on 30 December 2026:** standard machines are free and unlimited for public projects. Each has 4 processors and 16 GB of memory. Up to 20 jobs run at the same time on the free plan. Larger machines cost money and are not used.

| When | What runs on GitHub | Target |
|---|---|---|
| **A part is finished** | **Normal check,** once: code standards, types, names, unit tests, tests of this part with WordPress. Then ready zips, screenshots and a preview for the owner (V9) | Under 10 minutes |
| **Before a release** | **Full test,** once: everything of Section 24.5. All PHP, WordPress and database versions, three browsers, 10 themes, cache and other plugins, languages, Lighthouse, 1 million articles, load, security, libraries, Plugin Check, Theme Check | A few hours |
| **Release** | Only after a full test without failure: build, zip, test on a clean site, GitHub release, and after the owner's click WordPress.org | One click |

**Rules**
- **Decided by the owner:** no tests every night and none on every small change. This saves time while building.
- **The price:** a mistake can be found later, and then costs more to repair. So the normal check for each finished part stays, and the owner can start the full test at any time with one click, for example at the end of a phase.
- A part with a failed normal check is not merged into `main`.
- After a repair the failed tests run again, and before publishing the full test must have passed once completely.
- **Everything in a public project can be read by everyone.** No password, key, customer data or private file, ever. GitHub's search for secrets is on, and a check of our own looks for them before each commit.
- Keys for AI, email and WordPress.org tests lie in GitHub's protected storage and are never given to code of strangers.
- **Docker Desktop on the owner's computer only for what GitHub cannot do:**

| Test | Where |
|---|---|
| All tests of the two rows above, also LiteSpeed (OpenLiteSpeed), databases and 1 million articles | **GitHub** |
| Exact speed on a machine that stays the same, runs longer than six hours, a mistake that appears only locally | Docker on the owner's computer, after telling the owner why |
| Real phones, screen reader | By hand |
| Final numbers with 10,000 readers | Normal web host |

- **Authors:** every commit carries only the name of the owner or of a person the owner accepts. No AI tool, robot or co-author line, in commits, pull requests and release notes.
- Machines on GitHub vary in speed. So load tests there find a change for the worse. The final numbers are measured on a normal web host.
- GitHub allows this only for work on this project and may limit extreme use. Heavy tests run only before a release, so we stay far below that.

**Private notes** lie in the folder `private/`, which Git ignores. Nothing in the public files depends on them.

### 24.7 Cache and CDN

**Every public page is made once, then served like a finished file.** The Newsroom is never cached.

```
Reader → Cloudflare (nearest city) → page cache of host or plugin → prepared lists → database
```

| What | Cached? | How long |
|---|---|---|
| **Article** | Yes | A day, cleared at once when it changes. Caches that Pressylo cannot clear get 60 seconds |
| **Front page, sections, topics, authors** | Yes | 5 minutes, cleared at once after publishing |
| **Pictures, CSS, JavaScript, fonts** | Yes | A year, new name for each version |
| **Live entries, breaking news, most read** | Shortly | Seconds to 5 minutes |
| **Newsroom, sign-in, reader area, preview, forms, signed-in people** | **Never** | – |

**What happens when an article is published**
1. The article is saved, and the lists are prepared.
2. Pressylo names exactly the pages that changed: article, front page, its sections, topics, authors, feeds, sitemap.
3. Cache plugin and Cloudflare clear only these pages. All others stay fast.
4. The new article is on the front page in 60 seconds at most.
5. Corrections and retractions go the same way and first. If clearing fails, Pressylo tries again and tells the editor.

**Cloudflare in three steps,** also with the free plan:
1. The site already runs through Cloudflare. The host or the owner does this once. The setup explains it.
2. The owner makes a key with limited rights at Cloudflare. A link and a picture show how. Then paste it.
3. Press "Connect". Pressylo sets two rules, after showing them: public pages are kept, private ones never. A test page proves that it works.

- By itself Cloudflare keeps pictures and files, but **no pages**. The rules change this, and that is the large gain in speed.
- "Disconnect" removes only our rules.
- **No cache plugin is needed with Cloudflare,** but both work together. Without either, the site works and is only slower at peaks. Health says what is missing.
- Other CDNs connect through a small extra plugin at the same point.

### 24.8 Cache plugins

**Pressylo needs no cache plugin.** It has prepared lists, exact clearing, correct cache headers and Cloudflare of its own. It does not store whole pages on the server itself, because cache plugins do that very well. **With one of them the site becomes clearly faster,** and Pressylo works with it without any setup.

Read in the WordPress.org directory and in the source code of the plugins on 30 December 2026:

| Priority | Plugin | Active sites | Support |
|---|---|---|---|
| **1** | **LiteSpeed Cache** | 7 million | **Native and complete,** see below |
| 2 | WP Super Cache | 1 million | Exact clearing of changed pages |
| 2 | WP Fastest Cache | 1 million | Same |
| 2 | WP-Optimize | 1 million | Same |
| 2 | W3 Total Cache | 800,000 | Same |
| – | All others | – | One open hook. Several hosts' own caches can use it too |

**What "native" means for LiteSpeed Cache**

| Benefit | How |
|---|---|
| **Works at once** | Pressylo recognises it. Nothing to set |
| **Exact clearing** | Each page carries one mark. After publishing, one call names the marks of the article, its sections, topics and author, and clears exactly these pages |
| **Right storage time** | Articles long, front page and lists short, live entries never too old |
| **Private stays private** | Newsroom, reader area, preview and sign-in are never stored |
| **Ads, counting and live blog keep working** | Our scripts are left out of its delaying and joining |
| **No double work** | Picture conversion, late loading and Cloudflare are done by only one of the two. The Newsroom shows which |

- **Its page cache needs a LiteSpeed server** (LiteSpeed or OpenLiteSpeed), or its own network QUIC.cloud. On Apache or NGINX without it, only its other speed functions work. The setup recognises the server and says so honestly.
- **Recommendation in the setup:** LiteSpeed server → LiteSpeed Cache. Another server → one of the four others, or Cloudflare. **Never two page cache plugins at once.** Health warns.
- Pressylo installs none of them. A link opens WordPress's own installation page.
- If the plugin is switched off or removed later, the site goes on without a change.

### 24.9 Built to last

**Goal: ten years and more without a rebuild.** Nobody can promise 50 years for software: WordPress, PHP and browsers change. But content can last that long, and every part can be made replaceable. That is planned here.

**1. The content outlives everything.** Articles, photos, sections and accounts are normal WordPress data. They remain readable without Pressylo, and can be exported with WordPress's own tools.

**2. Few outside packages.** Only these are delivered with the plugin. The theme has **none**. Checked on 30 December 2026 in the official registries and in the open database of security problems (OSV):

| Package | Last version | Licence | Open problems | If it is ever given up |
|---|---|---|---|---|
| Action Scheduler (jobs) | September 2026 | GPL-3.0+ | None | One class of ours stands before it. Exchange there |
| WordPress MCP Adapter | December 2026 | GPL-2.0+ | None | One class. MCP is an extra, all else works without it |
| TanStack Query, TanStack Router | December 2026 | MIT | None | Only in our packages `data` and `app` |
| React Aria Components | December 2026 | Apache-2.0 | None | Only inside `@pressylo/ui` |
| React Hook Form | December 2026 | MIT | None | Only inside our form part |
| Lucide (icons) | December 2026 | ISC | None | Pictures, can simply stay |

React and the block editor come from WordPress itself and are updated with it. Tailwind, TypeScript and the test tools work only while building, and never reach a user's site. Fonts are files, not code.

**3. Rules for packages**
- Exact versions with checksum. Nothing updates by itself.
- A new version is taken only after it has been public for seven days, except for a security repair. Poisoned versions are usually found in this time.
- Install scripts of packages are switched off.
- Before each release all are checked again. A known critical or high problem stops the release. GitHub reports new ones at any time, and a repair is released without waiting for the next plan (Section 24.1).
- A new package needs a written reason. A package without an update for 12 months is checked and, if needed, replaced.
- Nothing is loaded from foreign servers while running, except what the owner wants: Google's ads, Google Analytics after consent, and outside content such as a video after a click.

**4. Everything that changes quickly stands behind one adapter:** AI providers, social networks, email, ad networks, CDN, cache plugins, MCP. A new one is added or an old one removed without touching the rest.

**5. Data that does not age**
- Dates are stored so that the year 2038 is no limit. Numbers of records are large enough for billions.
- Old statistics are joined into months, logs end after a set time. So the database does not grow without end.
- Encrypted values carry the name of their method, so a better one can replace it later.
- Addresses of articles stay valid for ever, through their number.

**6. Care, once a year:** newest WordPress, PHP and browsers, minimum versions, packages, rules of Google and WordPress.org. Old functions are announced two releases before they go.

**7. Not over-engineered.** Checked in the same review: Zod was removed, because the server already checks every input and the types come from the same source. Modules that are off at first load nothing. No own framework, no microservices, no own search server.

**What this needs from the owner:** somebody must maintain the plugin. Software without care becomes unsafe, however well it is built. The public source allows others to continue it at any time.

---

## 25. Compliance

### 25.1 Mandatory files

Read before each phase, followed while coding, checked again before the phase closes.

| File | For |
|---|---|
| [wordpress-development-rules.md](wordpress-compliance/wordpress-development-rules.md) | Coding standards |
| [wordpress-security-engineering-skill.md](wordpress-compliance/wordpress-security-engineering-skill.md) | Security |
| [wp_extra_compliance.md](wordpress-compliance/wp_extra_compliance.md) | WordPress.org checklist |
| [wp-org-global-reviews-by-team.md](wordpress-compliance/wp-org-global-reviews-by-team.md) | What reviewers really rejected |
| [wordpress-theme-review-rules.md](wordpress-compliance/wordpress-theme-review-rules.md) | Official rules for themes |

**If two rules differ,** the stricter applies, then the newer. Example: one file shows a magic-link sample, the newer review rule forbids it. It is forbidden.

**Plugin or theme:** the security file is for both. The theme file is made from WordPress.org's official pages, read on 30 December 2026. The others are for plugins, but their coding standards are used in the theme too. The official pages are read again before each submission.

**Where the files say "Project_Blueprint.md",** this document is meant.

**Proof after each phase:** a report in the form of the security file, Section 16. Every rule gets one mark:

| Mark | Meaning |
|---|---|
| **PASS** | Looked at and tested, with the place in the code and the test |
| **FAIL** | A mistake. Must be repaired before the phase closes |
| **PARTIAL** | Something is missing. Named |
| **N/A** | Does not apply, with the reason |
| **NOT VERIFIED** | Could not be tested, with what is missing. Never counted as PASS |

The reports lie in `docs/compliance-reports/`. A report is about finished code. This plan alone passes nothing.

### 25.2 Plugin rules and where they are met

| Rule | Answer in this plan |
|---|---|
| Name and trademark | Section 4.1, decided by the owner |
| Prefix of at least 4 letters everywhere | `pressylo_` |
| Nonce, capability, sanitize, escape, prepare | Section 24.1 |
| `permission_callback` on every route | Section 24.1 |
| No own login flow outside core, no magic links | Section 9.1 |
| Accounts only by a permitted person | Section 9.2. Exception for readers through WordPress's own registration: Section 9.3 |
| No remote administration, keys only for own routes | Sections 6.2, 19.1, 20 |
| No contact with outside servers without consent | All connections are off until set up |
| No tracking without consent | Visitor counting is off until the owner agrees, Section 17 |
| No direct call of PHP files | Every PHP file of plugin and theme starts with the `ABSPATH` check. Checked automatically |
| Cookies, redirects, logs | Plugin architecture, Section 26.3 |
| Only normal file types | Fonts are an addition with a reason, plugin architecture, Section 29.3 |
| Build steps and working links in the readme | Plugin architecture, Section 29.3 |
| Every outside service in the readme with terms and privacy links | AI, email, social, push, IndexNow, Google ads and analytics, import sources |
| No credit link without consent | Off by default |
| No inline `<script>` or `<style>` in PHP | Enqueued. Google's scripts too |
| No CSS framework in wp-admin | Tailwind only in the Newsroom |
| Assets only on own screens | Newsroom app never loads on the public site |
| Files only in the database, media library or `uploads/pressylo/` | Section 24.1 |
| No archive or executable file written | No zip creatives, no zip export on disk |
| Rewrite rules never replace existing pages | `/newsroom`, `/account`, preview, `ads.txt`, `llms.txt`, IndexNow key, news sitemap are checked |
| Readable source public | Public repository, linked in the readme |
| Clean activation and uninstall | Section 7.3 |
| Free of trial and locks | Section 1 |

**One known exception: reader registration.** The rule says that only a signed-in person with permission creates users. Readers create their own account. We use WordPress's own registration, it is off by default, needs WordPress's setting "Anyone can register", and gives only the lowest role. A reviewer may still refuse it. Then the module leaves version 1.0, and nothing else depends on it.

**Expected questions of the reviewers,** each with a short answer prepared before submission:

| Question | Short answer |
|---|---|
| Own sign-in page | Newsroom staff never need wp-admin. The password is checked by `wp_authenticate()`, all core filters and hooks run, no cookie without a checked password or passkey |
| Creating accounts | Only a signed-in person with permission, with `wp_insert_user()`, never a role above their own |
| Reader registration | See the exception above |
| **API keys** | Work only on `pressylo/v1`, refused on all core routes and XML-RPC. Bound to a person, only a hash is stored, can be ended |
| **AI apps (MCP)** | No remote administration: accounts, roles, passwords, settings, plugins and code are not available. Publishing waits for a person in the Newsroom |
| **AI** | Off until a key is entered. Suggestions by default. The owner can allow automatic work for single tasks |
| **Articles from other apps** | Normal posts, through an own route with an own key that can do nothing else. Drafts by default |
| Fonts in the plugin | Needed to draw photocards with Bangla and Arabic letters. Open Font License, source in the readme |
| Google's ad script | Loaded only after an account number is entered and consent is given (V4) |
| Own tables, large size | One table for each kind of data, for sites with a million articles. Unused modules load nothing |

### 25.3 Theme rules (WordPress.org, read 30 December 2026)

Source: [Required theme review rules](https://make.wordpress.org/themes/handbook/review/required/). All rules with their numbers are in [wordpress-theme-review-rules.md](wordpress-compliance/wordpress-theme-review-rules.md). The most important:

- GPL-compatible, including fonts and images, with a list of all resources and sources.
- **Not allowed:** post types, blocks, roles, shortcodes, analytics, SEO options, contact forms, share buttons, bundled plugins.
- May only **recommend** plugins from WordPress.org. No automatic installation.
- No outside resources. Readable source for minified files in the theme.
- One option in the database. No redirect after activation. Notices can be closed.
- Skip link, keyboard use, visible focus. Links inside the text are underlined.
- No tracking. Nothing hidden and no `.xml`, `.sql`, `.sh` or zip in the theme folder.
- Hooks of WordPress that are not presentation stay.
- One credit link at most, to the theme or author address.
- Screenshot at most 1200×900 px, 4:3. No recognizable faces of children in images.
- Text domain equals slug. Prefix of at least 4 letters.
- No "WordPress", "Theme" or "Twenty" in the name. Design must be our own.

**Order of publishing:** the plugin first. The theme can recommend it only when it is in the directory.

### 25.4 Coding standards

WordPress Coding Standards for PHP, JavaScript, CSS and HTML. One written exception: PSR-4 file names in `src/`. PHPDoc everywhere, all text translatable, PHPStan level 8, no debug or unused code. Plugin Check and Theme Check without errors.

---

## 26. Phases

Each phase is complete and shown to the owner before it closes: screens, permissions, tests, security, speed, accessibility, English and Bangla.

| # | Phase | Result |
|---|---|---|
| 0 | **Foundation** | GitHub tests and previews first, then proofs, project setup, clickable design of the Newsroom and of the theme |
| 1 | **Core engine** | Modules, actions, data, audit log and its times, jobs, settings |
| 2 | **Accounts and access** | Sign-in, second step, roles, custom roles, scopes |
| 3 | **Newsroom app** | Frame, design system, light and dark, brand, search, notifications with push for staff, email by WordPress and SMTP, wp-admin pages |
| 4 | **Articles and media** | Editor, fields, formats, authors, sections, media, versions |
| 5 | **Workflow** | Stages, assignments, pitches, calendar, Inbox, embargo, corrections |
| 6 | **Theme contract and base theme** | Public functions, front page, section, article, author, search, ready styles, sample newspaper |
| 7 | **Front page and publishing** | Zones, breaking news, live blogs, special coverage, all theme layouts, cache clearing, Cloudflare |
| 8 | **Advertising** | Slots, campaigns, delivery, counting, orders, invoices, reports, Google networks |
| 9 | **Search, AI search, analytics** | Everything of Section 16, own analytics. The base (addresses, titles, canonical, clean HTML, article data) is already built in Phases 4 and 6 |
| 10 | **Audience** | Automations, photocards and social first, then reader accounts, comments, newsletters, the eight email providers, push for readers, tips, polls |
| 11 | **API, webhooks, import** | Keys, documentation, webhooks also as step of automations, articles from other apps, sources |
| 12 | **AI and MCP** | Three levels, writing whole articles, SEO repair, checks for automatic publishing, assistant, limits, MCP server |
| 13 | **Extra modules** | E-paper, classifieds, setup wizard, migration helpers |
| 14 | **Release** | Full audit, large data, real newsroom trial, readme, submission of plugin, then theme |

**First real use:** after Phase 7 a trial newsroom can write, approve and publish with it. So mistakes in the base are found with real people, before the remaining modules are built on it.

The theme starts in Phase 6 and grows with the plugin, so the contract is tested with real use and not invented.

**Proofs in Phase 0**

| # | Question | Passes when |
|---|---|---|
| P1 | Does the WordPress block editor work inside our app, on phones too? | A real article is written and saved without loss, outside wp-admin |
| P2 | Are lists fast with 1 million articles? | Budgets of 24.2 met |
| P3 | Do the AI connections work with real services? | Text, structured answers, limits, usage and errors with two real providers |
| P4 | Does ad choice in the browser work with page cache? | Correct rotation and counting with LiteSpeed Cache on a LiteSpeed server and two other cache plugins |
| P5 | Do pages, live blog and counting hold with 10,000 readers at once? | Load test with the numbers of 24.3 on three sizes of hosting, and the limit of each is known |
| P6 | Are the public site budgets realistic? | Measured with a prototype front page and an ad |
| P7 | Do core and Pressylo permissions always agree? | No article can be published through core without the right |
| P8 | Can the server draw good photocards in Bangla? | Five templates approved by the owner, letters correct, under 2 seconds and 128 MB on normal hosting |

**Results:** P1, P2 and P8 are passed, P5 holds in a simulation. The numbers, and when the other proofs follow, are in [phases.md](phases.md).

---

## 27. Decisions for the owner

All decided on 30 December 2026.

| # | Question | Decision |
|---|---|---|
| **D1** | Name of the plugin | **Pressylo**, final |
| **D2** | Name of the control panel | **Newsroom**, at `/newsroom` |
| **D3** | Name of the theme | **Pressylo Daily** |
| **D4** | May own earlier code be adapted? | **Yes**, with every name changed to Pressylo |
| **D5** | Type of theme | PHP templates with `theme.json` |
| **D6** | Minimum PHP version | **8.3.** PHP 8.2 gets no security repairs after 31 December 2026, 8.3 until the end of 2027. About 49% of WordPress sites could install it on 30 December 2026. Looked at again before release |
| **D7** | Reader accounts, paywall, donations | **Reader accounts in 1.0** (Section 9.3). The others after 1.0 |
| **D8** | Author and WordPress.org account | Degird |
| **D9** | Search and AI search | In depth, in the plugin and the theme (Section 16) |
| **D10** | Tests and builds | On GitHub with the public project (Section 24.6) |
| **D11** | Photocards | Automatic, in 1.0 (Section 15.1) |
| **D12** | Addresses | Section, WordPress number, short words (Section 16.10) |
| **D13** | SEO work | Automatic first, by plugin and theme (Section 16.11), AI repairs the rest (Section 16.12) |
| **D14** | How much AI may do | Everything routine, in three levels chosen by the owner. Publishing without a person is possible, with checks (Section 18.4) |
| **D15** | Articles from other apps | One address with an own key for each app (Section 19.3). The collector itself is not part of Pressylo |
| **D16** | Cache | Control of existing caches, and Cloudflare connected in three steps (Section 24.7). LiteSpeed Cache first, then four more plugins (Section 24.8) |
| **D17** | Own designs | Theme complete without a child theme. Child themes supported for developers only, with a guide (Section 23.6) |

**Also needed later:** a website with documentation, support and privacy pages, a public source repository, test accounts for Google ads, email, AI and social networks, one or two real newsrooms for a trial, and a native reader for Bangla.

---

## 28. Facts to verify

Not yet checked against the original source. Each is settled in the phase named, before anything depends on it.

| # | Point | Phase |
|---|---|---|
| V2 | Exact AI and MCP functions in the newest WordPress. The published notes of WordPress 6.9 and 7.0 were read and used | 12 |
| V4 | WordPress.org's position on fields for foreign JavaScript, and on loading Google's ad script. The page "Common issues" has no rule on the first, and allows remote scripts only when a plugin provides a service, decided case by case. Ask WordPress.org before Phase 8 | 8 |
| V5 | Google's consent rules for Europe were read (Section 14.7). Open: the exact technical settings for ads without personal data and for pages made for children | 8 |
| V10 | Web search of the AI providers: Anthropic documents one with sources. Conditions, prices and the same at the others | 12 |
| V11 | Cloudflare: smallest rights of the key, shortest storage time in the free plan, addresses with tracking parts | 7 |
| V6 | Current access rules and prices of the X, Facebook and LinkedIn interfaces | 10 |
| V8 | Names of further AI robots (for example of Meta, Apple, ByteDance, Common Crawl) in their own documents | 9 |
| V9 | Preview in the browser with WordPress Playground: does our database code run there? Otherwise screenshots and a test site | 0 |

**Settled:** V1 (name, Section 4.1), V3 (visible impression, Section 14.6) and V7 (fields of the news sitemap, plugin architecture Section 16).

---

## Next steps

1. The owner reads [plugin-architecture.md](plugin-architecture.md) and [theme-architecture.md](theme-architecture.md). For other developers there is [developer-guide.md](developer-guide.md).
2. All phases are built, see [phases.md](phases.md). What a second reading of the plan found is in [gap-list.md](gap-list.md).
3. Points that wait for the owner are in [open-points.md](open-points.md).
