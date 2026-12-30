# WordPress.org Theme Compliance: Global Rules

These rules apply to **every** theme, not one product. Follow them while writing code, not only before submitting.

- Source: [Required theme review rules](https://make.wordpress.org/themes/handbook/review/required/), read in full on 30 December 2026.
- Accessibility label: [Accessibility-ready requirements](https://make.wordpress.org/themes/handbook/review/accessibility/required/), last updated by WordPress.org on 12 May 2026.
- Security: `wordpress-security-engineering-skill.md` covers themes too.
- **Three or more different problems** can close the submission. It can be sent again after repair.
- The official page wins when it differs from this file. Read it again before each submission.

---

## 1. Licence and design

**TL1.** Everything in the zip is compatible with the GPL: code, fonts, images, data. "GPLv2 or later" is recommended.

**TL2.** One file lists all resources with author, licence and source, normally the readme under `== Resources ==`.

**TL3.** Code and design are your own or legally yours. Copying another design is not accepted.

**TL4.** A copyright line on the site names the site owner, not the theme author.

## 2. Privacy

**TP1.** Any tracking or collection of data is off by default and starts only by choice. Analytics itself is plugin work (TF3).

**TP2.** If data is collected, the readme explains it.

**TP3.** No outside resources without consent: no CDN, no remote scripts, images or data. The only exception is Google Fonts.

## 3. Accessibility

**TA1.** A skip link is the first element that gets focus, is visible on focus and moves focus to the main content.

**TA2.** Everything that works with the mouse works with the keyboard, on every screen size, menus included.

**TA3.** Focus is visible in menus, form fields, buttons and text links.

**TA4.** The tag `accessibility-ready` may be used only when all of these are met too: landmarks with names · names, roles and states of controls · labelled form fields · meaningful headings · **underlined links in text** · clear link text · enough contrast · alternative text · accessible audio, video and motion · zoom, reflow and text spacing · no unexpected changes · no new window without a warning · accessible content on hover and focus · accessibility statement · no inaccessible plugins recommended · screen reader text.

## 4. Code

**TC1.** No PHP or JavaScript errors, warnings or notices. No deprecated functions.

**TC2.** Untrusted data is checked before saving and escaped before output.

**TC3.** One unique prefix of at least four letters for functions, classes, constants, options, globals, post meta, script and style handles, image sizes and pattern categories. Exceptions: handles of third-party files, menu locations, sidebar IDs.

**TC4.** Libraries that WordPress contains, such as jQuery, are used from WordPress, never bundled.

**TC5.** Minified files come together with their readable original **in the theme folder**.

## 5. Functions

**TF1. Not allowed:** post types, blocks, roles, user contact methods, mime types, shortcodes, and anything that is not design or presentation.

**TF2. Do not:** hide the admin bar, redirect on activation, change the activation, open popups on activation, put WordPress functions behind payment, or remove hooks that are not presentation (for example `wp_generator`, `feed_links`, `rel_canonical`, `rest_output_link_wp_head`, `wp_resource_hints`).

**TF3. Plugin work, not theme work:** analytics, SEO options, contact forms, meta boxes that are not about design, caching, like, follow and share buttons, changing sessions. When unsure, ask themes@wordpress.org first.

**TF4.** Notices use `admin_notices`, look like WordPress, and can be closed for ever or appear once.

## 6. Plugins

**TG1.** Only plugins hosted on WordPress.org may be recommended.

**TG2.** Only the user installs them. No plugin or zip in the theme, no automatic download.

## 7. Name and language

**TN1.** The name contains neither "WordPress", "Theme" nor "Twenty", breaks no trademark, and is not too similar to another theme or brand.

**TN2.** "WordPress" is written correctly. Its logo is not used in the logo, banner or screenshot.

**TN3.** All text can be translated. Text domain, folder name and slug are the same.

## 8. Files

**TD1. Header of `style.css`:** Theme Name, Author, Description, Version, Requires at least, Tested up to, Requires PHP, License, License URI, Text Domain. Theme URI and Author URI are optional and must fit their purpose.

**TD2. `readme.txt`** is valid: one contributor, short description up to 150 characters, changelog, resources.

**TD3. Screenshot:** 1200×900 px at most, 4:3, no advertising look.

**TD4.** No image shows children with recognisable features, hate or violence.

**TD5. Not in the zip:** hidden files and folders, zip files, `.sql`, `.sh`, `.dat`, `.wie`, `favicon.ico`, `php.ini`, `web.config`, `error_log`, `thumbs.db`, `desktop.ini`, and `.xml` except `wpml-config.xml`, `loco.xml`, `phpcs.xml`.

**TD6.** One kind of line ending in all files.

**TD7.** The theme is complete when it is submitted.

## 9. Classic themes

**TK1.** Valid DOCTYPE, `language_attributes()`, `wp_head()`, `body_class()`, `wp_body_open()`, `wp_footer()`, `post_class()`, `wp_link_pages()`.

**TK2.** `add_theme_support()` for `title-tag` and `automatic-feed-links`.

**TK3.** Own parts through `get_template_part()` or `locate_template()`. Standard files through `get_header()`, `get_footer()`, `get_sidebar()`, `get_search_form()`.

**TK4.** The front page setting of WordPress is respected.

**TK5.** Theme options are checked with `edit_theme_options`, not with a role or `manage_options`.

## 10. Block themes

**TB1.** `style.css`, `readme.txt`, `theme.json` and `templates/index.html` exist. All blocks are complete.

## 11. Settings and first start

**TS1.** Own admin pages lie under Appearance and use WordPress's design. Their styles and scripts load only there.

**TS2.** **One** option in the database, with the theme slug as prefix. Settings API or Options API, every value checked.

**TS3.** Options of WordPress and new posts or pages change only after the user agrees.

**TS4.** Not allowed at first start: demo import, outside calls, tracking or affiliate links.

## 12. Links, sales, submission

**TX1.** One credit link at most, to the Theme URI or Author URI, plus one to WordPress.org if wanted.

**TX2.** No advertising on the public site, no pushy advertising anywhere. Affiliates are named.

**TX3.** No spam in readme, tags or descriptions.

**TX4.** One new theme at a time for each author. Several accounts are declared to the team.

---

## Checklist before submission

- [ ] TL1–TL4 licence, resources, own design
- [ ] TP1–TP3 no tracking, nothing from outside
- [ ] TA1–TA3, and TA4 if the tag is used
- [ ] TC1–TC5 clean, safe, prefixed, readable
- [ ] TF1–TF4 presentation only
- [ ] TG1–TG2 plugins only recommended
- [ ] TN1–TN3 name and translation
- [ ] TD1–TD7 files
- [ ] TK1–TK5 or TB1
- [ ] TS1–TS4 one option, consent
- [ ] TX1–TX4 links and submission
- [ ] Theme Check, PHPCS with WordPress standards, `WP_DEBUG` on, WordPress's theme test data
- [ ] Official page read again

---

## Keeping this file current

Rules stay global: no names, paths or details of a product. New points from review emails are added to the right rule or as a new one.

| Date | Source | Change |
|---|---|---|
| 2026-12-30 | Official required rules and accessibility-ready list | First version |
