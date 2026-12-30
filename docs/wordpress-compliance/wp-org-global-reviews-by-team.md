# WordPress.org Plugin Compliance — Global Rules from Plugins Team Reviews

These rules come from real review emails sent by the WordPress.org Plugins Team. They apply to **every** plugin, not one product.
Follow them while writing code, not only before submitting. Each rule says what was flagged and what passes review.

- Official guidelines: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
- Plugin Check tool: https://wordpress.org/plugins/plugin-check/
- **The team shows only a few examples of each issue.** Fix every occurrence in the codebase, not just the lines they quote.
- Items marked ✨ in review emails come from their AI. The team says these are usually accurate, so treat them as real.

---

## 1. Directory guidelines

**G1. No public-facing links or credits without opt-in (Guideline 10).**
Do not add "Powered by", credit or backlink output to the public site unless the user turns it on. It must be off by default. If shown, keep it plain text.

**G2. No contacting external servers without consent (Guideline 7).**
Never call home, track users or reach an external server automatically, and especially not on activation. Any outbound call needs explicit, informed opt-in from the user.

**G3. The readme must describe the plugin clearly and correctly.**
Explain what the plugin does, how to configure it and how to use it. Reviewers read the description and report typos and unclear wording. The plugin must work for someone installing it from scratch.

---

## 2. Security

**S1. Check a nonce and a capability before any state change.**
This applies to every handler that reads `$_GET`, `$_POST` or `$_REQUEST` and changes data or does something privileged: AJAX, admin-post, forms and settings.
- Create the nonce with `wp_nonce_field()`, `wp_nonce_url()` or `wp_create_nonce()`. Pass it to JS with `wp_localize_script()`.
- Verify it with `check_admin_referer()`, `check_ajax_referer()` or `wp_verify_nonce()`.
- Check permission with `current_user_can()`.
- Unslash and sanitize every input before you use it.
- When in doubt, check anyway.

```php
function myplugin_save() {
    if ( ! isset( $_POST['myplugin_nonce'] ) || ! wp_verify_nonce(
        sanitize_text_field( wp_unslash( $_POST['myplugin_nonce'] ) ), 'myplugin_save_action' ) ) {
        wp_send_json_error( 'Invalid nonce.' );
    }
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( 'Insufficient permissions.' );
    }
    // ... sanitized, validated work ...
}
add_action( 'wp_ajax_myplugin_save', 'myplugin_save' );
```

**S2. Do not create users or log people in with your own flow.**
Code that calls `wp_set_current_user()` or `wp_set_auth_cookie()` is flagged. So is code that creates users.
- **Never** start a session without verifying a credential. That rules out magic or email login links, and invitation or one-time links that sign someone into an existing account without its password or 2FA.
- If you need authenticated API access, ask the user to create a core **Application Password**. Don't build your own login.
- If the plugin truly needs its own sign-in:
  - Verify through core: `wp_authenticate()` or `wp_signon()`.
  - Run core's `authenticate` filter before any auth cookie is set, so security plugins (limit-login, 2FA, bans) can refuse it.
  - Fire `wp_login` and `wp_login_failed`.
  - Run password resets through core's reset hooks.
  - Explain to the reviewers why it is technically needed.
- Public forms must never switch or impersonate the current user.
- Create users only with `wp_insert_user()`, only by a logged-in user who has permission, and with the lowest roles possible.

**S3. No remote administration of the site.**
"Remote administration" means an external service, app or server can do admin work on the site. That includes installing, activating, updating or removing plugins or themes, managing or logging in users, changing passwords, changing critical settings, or changing code.
- If the plugin offers this, the review **stops** until you show an **independent security audit of your infrastructure**. AI-generated analysis does not count.
- Scope any API key or Application Password your plugin issues to **your own REST namespace only**. Refuse it on core routes (`wp/v2/*`, the REST index, `batch/v1`) and on XML-RPC. A full Application Password handed to Zapier and the like is treated as remote administration.
- Keep remote and API features to non-admin work: content, data, metrics, cache and non-sensitive settings. Account, user, role, password and settings changes stay in the logged-in dashboard only.
- Every remote entry point must authenticate the caller and check the capability the action needs. Tell the user plainly what an external service can do.
- If reviewers misread your code, reply and explain clearly how a remote party cannot perform admin actions.

---

## 3. Files and filesystem

**F1. Find paths and URLs with WordPress functions.**
- For plugin files use `plugin_dir_path()`, `plugin_dir_url()` and `plugins_url()`. For uploads use `wp_upload_dir()`.
- Don't hardcode paths. Don't build paths or URLs from `ABSPATH` or `WP_CONTENT_DIR`, for example with `str_replace( ABSPATH, '', $path )`. That breaks subdirectory installs, custom content folders and other setups.
- Reference: https://developer.wordpress.org/plugins/plugin-basics/determining-plugin-and-content-directories/

**F2. Only write data to allowed locations.**
- Never write to core folders (`wp-admin`, `wp-includes`), other plugins' or themes' folders, your **own plugin folder**, `wp-content`, or anywhere outside the WordPress install. The site root is allowed only in rare cases.
- Choose storage in this order:
  1. The database, through the Settings API. Use it for privileged data.
  2. The Media uploader: `media_handle_upload()` or `wp_handle_upload()`.
  3. `wp_upload_dir()` + `/<plugin-slug>/`, resolved at runtime. Block direct access to private data.
- Writing straight to `wp-content` is acceptable only for plugins that truly need it, such as caching drop-ins or backup and migration storage.
- Never offer a constant or setting that sends storage outside the WordPress install.
- Never ask users to edit plugin files to make the plugin work.

**F3. Never write executable code to disk, even for a moment.**
- Don't write PHP or other executable files. Use an empty `index.html` for directory protection, not a PHP `index.php` stub.
- Don't store archives (zip, rar, 7z, gz, tar) or files that contain code. That includes temporary files, upload chunks and copies.

**F4. Check uploads before writing any byte.**
- Use an allow-list of file types. Refuse double extensions such as `x.php.pdf`.
- Compare the file's real format (magic bytes) with its stated type.
- For chunked uploads, check every chunk **before** writing it. Don't assemble first and validate at the end.
- Inspect ZIP-based documents (docx, xlsx, pptx, odt…). Refuse code, macros, nested archives, `.htaccess`, path traversal and encrypted entries.
- `copy()` and similar operations may only touch files that have already been checked and are of allowed types.

**F5. Give stored files random, unguessable names.**
Generate file, folder, upload and chunk names with a secure random source (128+ bits). Never derive them from IDs, ULIDs, timestamps or hashes of predictable keys. Reviewers flag names that can be guessed from a public record ID.

**F6. Use the WordPress HTTP API for remote content.**
- Use `wp_remote_get()` and `wp_remote_post()`, never `file_get_contents()`, `fopen()` or raw cURL on URLs. Reference: https://developer.wordpress.org/plugins/http-api/
- Third-party vendor libraries may use those functions. Your own code may not.
- Reviewers also flagged `fopen()` on a **local** file in plugin code. Use WordPress APIs (for example `WP_Filesystem`) where you can, or be ready to explain why not.

---

## 4. Code, build and packaging

**C1. Make all compiled code human-readable (Guideline 4).**
- Every minified or compiled JS and CSS file, yours and bundled libraries', needs its readable source. Either ship it in the plugin or link a public, maintained repository.
- **Put the link in the readme.** Links only inside code do not count.
- The repository must exist and be public. A 404 or private repository is flagged.
- Generated files such as translation bundles count too. Ship them pretty-printed, or ship the input and the generator.
- Add build instructions (tools, commands) to the readme.

**C2. Ship only normal plugin files.**
- Normal files are: `php`, `js`, `css`, `txt`, `md`, images (`png`, `svg`, `jpg`) and data (`json`, `xml`).
- Other extensions, such as `.cjs` build configs, are flagged. Exclude them with `.distignore` + `wp dist-archive`, or use a standard extension when they are shipped as source.

**C3. Keep bundled libraries current.**
Update every third-party library to its latest **stable** release, not a beta. Reviewers compare versions.

**C4. Every URL must work.**
Reviewers open every link in the readme and plugin header. Dead, 404, private or "under maintenance" URLs are flagged, including third-party project links.

---

## 5. External services

**E1. Document every external service in the readme.**
This is required even if you run the service yourself. Add a `== External services ==` section that covers, for each service:
- what the service is and what it is used for;
- what data is sent, and when or under what conditions;
- links to its **terms of service** and **privacy policy**. Reviewers check that these links exist and have the right content.

Also covered: domains and providers named in your UI text or examples (such as SMTP or cloud hosts), and any domain mentioned in the readme. Each needs its terms and privacy links.

```
== External services ==
This plugin connects to <Service> to <purpose>.
It sends <data> when <condition>.
This service is provided by "<Provider>": terms of use <url>, privacy policy <url>.
```

---

## 6. Activation and compatibility

On a clean WordPress install with `WP_DEBUG` set to `true`:

**A1.** The plugin activates with no fatal errors, warnings or notices. Newer PHP versions are stricter.

**A2.** Database tables use `$wpdb->prefix` and `$wpdb->get_charset_collate()`, with the exact formatting `dbDelta()` expects.

**A3.** Activation prints nothing. Any output triggers "unexpected output".

**A4.** Check anything you depend on before you use it: other plugins, PHP extensions, minimum PHP and WordPress versions. Show a clear message instead of failing.

**A5.** Load scripts and styles only on the plugin's own screens. Scope CSS so it cannot restyle WordPress's own admin. Admin-theme plugins are the only exception.

**A6.** Activation makes no outbound requests without consent (see G2).

**A7.** Custom rewrite rules and routes must never override existing pages, posts or routes. Check for conflicts before you register them, and on activation.

---

## 7. Submission and review process

- **Before uploading:** run Plugin Check and PHPCS + WPCS. Fix every case across the codebase. Test on a clean install with `WP_DEBUG` on.
- **Upload** the fixed zip on the "Add your plugin" page. The team always reviews the latest upload.
- **Reply in the same email thread.** Keep it short and direct. Don't list every change and don't send long AI-written text. Include only context or clarifications the reviewer needs.
- **Make real progress each round.** Updates that fix only part of the issues can get the plugin rejected for good.
- **If a finding looks wrong,** fix everything else, then ask about it briefly, with an example.
- **The slug (permalink)** can't change after approval. To change it, ask for the new slug explicitly in your reply. Renaming the plugin doesn't change the slug.
- **Don't ask for status updates** unless you've waited a month or more. Replying puts you back in the queue.
- **Deadline:** a submission with no fixes is rejected after three months.

---

## Pre-submission checklist

- [ ] G1–G3: credits off by default · no outbound calls without consent · clear, typo-free readme
- [ ] S1: nonce + capability on every state-changing handler; input unslashed and sanitized
- [ ] S2: no custom login or user creation outside core auth; no magic or invite auto-login
- [ ] S3: no remote admin; issued keys limited to the plugin's REST namespace
- [ ] F1–F6: WP path functions · writes only to the database, media or `uploads/<slug>` · no code or archives written · uploads checked before writing · random storage names · HTTP API for remote content
- [ ] C1–C4: readable source + public repo link in the readme + build steps · only normal file types · libraries current · all URLs work
- [ ] E1: `== External services ==` complete, with terms and privacy links
- [ ] A1–A7: clean activation with `WP_DEBUG` · dbDelta · no output · dependency checks · assets scoped · no route takeover
- [ ] Plugin Check + PHPCS/WPCS clean; tested on a clean install

---

## Maintaining this file

Add every new review email to this file. Rules here must stay **global**: no plugin names, slugs, file paths or product details.

1. Read the full email, including every ✨ note.
2. Turn each issue into a general rule. If a rule already covers it, add any new detail to that rule. If not, add a new rule to the right section with the next ID (G, S, F, C, E, A). Use a new section only when none fits.
3. Write the rule as: **ID. Imperative title.** + what is flagged + what passes. Keep it short.
4. Update the checklist and add a row to the source log.

### Source log

| Date added | Source | Rules added or updated |
|---|---|---|
| 2026-12-15 | 8 review rounds for one plugin (Oct–Dec 2026) | G1–G3, S1–S3, F1–F6, C1–C4, E1, A1–A7, §7 |
