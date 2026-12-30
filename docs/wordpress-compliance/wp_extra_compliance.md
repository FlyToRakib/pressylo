# WordPress.org Plugin Compliance Checklist

> **Source:** Extracted from real WordPress.org Plugin Review Team feedback during actual plugin submissions. Every item below was flagged by the review team (automated tools, AI, and/or human volunteers). This is a pre-submission checklist to catch issues **before** submitting — not after.
>
> **Usage:** Run through this checklist for every plugin before submitting to WordPress.org. Each item marked with ❌ **will cause rejection** if not addressed.

---

## 1. Plugin Name & Slug

### 1.1 Distinctiveness (Rejection Risk: 🔴 High)

- [ ] Plugin name is **not too generic** (e.g., "Easy Auth", "Simple Login", "WP Security" are too generic)
- [ ] Plugin name is **distinguishable from all other existing plugins** — search Google, DuckDuckGo, Bing, and the WordPress.org plugin directory
- [ ] Adding a generic word (Advanced, Simple, Easy, Pro, Plus) to an existing name **does not make it distinct** — the review team will reject it
- [ ] Plugin name uses a **coined term, personal brand, or unique identifier** at the beginning

### 1.2 Trademarks (Rejection Risk: 🔴 High)

- [ ] Plugin name does **not start with** any trademark or project name you don't own (e.g., "WooCommerce", "Elementor", "WordPress")
- [ ] If a third-party name is used, it appears **at the end** with a structure like "for [Trademark]" or "with [Trademark]"
- [ ] Plugin name does **not use blend words or portmanteaus** of trademarks (e.g., "WooPress", "ElementKit", "PricesPress")
- [ ] Plugin slug follows the same rules as the display name

### 1.3 Trademark Scope — Check All Locations

- [ ] WordPress.org **username and display name** do not infringe trademarks
- [ ] Plugin **contributor usernames and display names** do not infringe trademarks
- [ ] Plugin **URLs** (Plugin URI, Author URI) do not infringe trademarks
- [ ] Plugin **icons, banners, and screenshots** do not use trademarked logos without permission

### 1.4 Name/Slug Change Process

- [ ] If you need to change the slug during review, you must **explicitly request it via email** — just changing code is not enough
- [ ] Slugs **cannot be changed after approval** — choose carefully before submission
- [ ] Update the display name in **both** readme.txt **and** plugin file headers
- [ ] Update the slug in all internationalization functions (text domain)

### 1.5 Naming Examples

```
❌ "WooCommerce Prices Updater"       → implies affiliation
❌ "Prices Updater WooCommerce"       → no clear unaffiliation structure
❌ "Prices for WooCommerce"           → too generic
❌ "Prices for WooCommerce by Dev"    → distinguishing term at end, should be at start
❌ "AB Prices for WooCommerce"        → 2-letter prefix not enough
❌ "PricesPress for WooCommerce"      → portmanteau of WordPress trademark
❌ "Easy Prices Updater for WC"       → generic word doesn't help

✅ "Priconix Sync for WooCommerce"    → original, unique, distinguishable
✅ "BrandName Prices for WooCommerce" → unique brand at start, trademark at end
```

---

## 2. Prefixing (Rejection Risk: 🔴 High)

### 2.1 Prefix Requirements

- [ ] All prefixes are **at least 4 characters long** — 2-3 character prefixes will be rejected
- [ ] Prefix is **unique and distinct** to the plugin — do not use common words like "easy", "simple", "wp"
- [ ] Prefix does **not** use `__` (double underscore), `wp_`, or `_` (single underscore) — these are reserved for WordPress core
- [ ] `if (!function_exists('NAME'))` is **not used** as a substitute for proper prefixing — this is an anti-pattern

> **Best practice:** Use your **plugin slug** as the prefix — it's already unique and reserved for you on WordPress.org. For example, if your slug is `authdock`, use `authdock_` for everything. This is the safest choice because:
> - It's guaranteed unique (WordPress.org won't approve duplicate slugs)
> - It's immediately recognizable in debug logs
> - It avoids the mistake of inventing a short abbreviation that gets rejected
>
> ```
> Plugin slug: authdock
> ✅ authdock_save_settings()        → uses full slug
> ✅ set_transient('authdock_2fa_')  → uses full slug
> ✅ define('AUTHDOCK_VERSION')      → uses full slug (uppercase)
> ❌ ad_save_settings()              → too short (2 chars)
> ❌ adock_save_settings()           → abbreviated, not the actual slug
> ```

### 2.2 What Must Be Prefixed

Every name in every category below must use your plugin's prefix:

| Category | Elements |
|----------|----------|
| **Declarations** | Functions, classes (if not under a namespace) |
| **Globals** | Global variables, namespaces, `define()` constants |
| **Data storage** | `update_option()`, `set_transient()`, `update_post_meta()`, `update_user_meta()` |
| **WordPress declarations** | `add_shortcode()`, `register_post_type()`, `add_menu_page()`, `wp_register_script()`, `wp_localize_script()`, `add_action('wp_ajax_...')`, `register_rest_route()` namespace |

### 2.3 Common Mistakes

```
❌ set_transient('ad_lockout_' . $ip, ...)     → "ad" is only 2 chars
❌ set_transient('2fa_' . $token, ...)          → no prefix at all
❌ define('VERSION', '1.0.0')                    → no prefix

✅ set_transient('myplugin_lockout_' . $ip, ...)
✅ set_transient('myplugin_2fa_' . $token, ...)
✅ define('MYPLUGIN_VERSION', '1.0.0')
```

---

## 3. Asset Enqueuing (Rejection Risk: 🔴 High)

### 3.1 No Inline `<script>` or `<style>` Tags

- [ ] **No** `<script>` tags in PHP template files — use `wp_enqueue_script()` or `wp_add_inline_script()`
- [ ] **No** `<style>` tags in PHP template files — use `wp_enqueue_style()` or `wp_add_inline_style()`
- [ ] **No** `echo '<script>...'` or `echo '<style>...'` in PHP code

> **Why this matters:** WordPress uses a dependency system to prevent duplicate loading, handle script ordering, and enable caching. Inline tags bypass all of this and cause compatibility issues with other plugins.

### 3.2 Proper Enqueue Functions

| Type | Function |
|------|----------|
| Static JS | `wp_register_script()`, `wp_enqueue_script()` |
| Inline JS | `wp_add_inline_script()` |
| Static CSS | `wp_register_style()`, `wp_enqueue_style()` |
| Inline CSS | `wp_add_inline_style()` |

### 3.3 Proper Hooks

| Context | Hook |
|---------|------|
| Public/frontend pages | `wp_enqueue_scripts` |
| Admin pages | `admin_enqueue_scripts` |
| Login page | `login_enqueue_scripts` |

### 3.4 Example: Converting Inline Script to Enqueued

```php
// ❌ BAD — inline script tag in template
echo '<script>var myData = ' . wp_json_encode( $data ) . ';</script>';

// ✅ GOOD — enqueued with localized data
wp_enqueue_script( 'myplugin-main', MYPLUGIN_URL . 'js/main.js', array(), MYPLUGIN_VERSION, true );
wp_localize_script( 'myplugin-main', 'myPluginData', $data );
```

```php
// ❌ BAD — inline style in template
echo '<style>.my-class { color: red; }</style>';

// ✅ GOOD — inline style attached to enqueued handle
wp_add_inline_style( 'myplugin-style', '.my-class { color: red; }' );
```

> **Best practice:** Only load assets on pages where they are needed. Use the `$hook_suffix` parameter in `admin_enqueue_scripts` to conditionally load on your plugin's pages only.

### 3.5 WordPress 6.3+ Attributes

- [ ] Use WordPress 6.3+ built-in support for `defer`, `async` attributes — don't add them manually

```php
// ✅ WordPress 6.3+ — use strategy parameter
wp_enqueue_script( 'myplugin-js', MYPLUGIN_URL . 'js/main.js', array(), '1.0.0', array(
    'in_footer' => true,
    'strategy'  => 'defer',
) );
```

---

## 4. Nonces & User Permissions (Rejection Risk: 🔴 High)

### 4.1 Nonce Requirements

- [ ] Every form handler that processes `$_GET`, `$_POST`, or `$_REQUEST` data **must verify a nonce**
- [ ] Every AJAX handler **must verify a nonce** using `check_ajax_referer()` or `wp_verify_nonce()`
- [ ] Nonces are created with `wp_nonce_field()`, `wp_nonce_url()`, or `wp_create_nonce()`
- [ ] Nonces are passed to JavaScript via `wp_localize_script()`, not hardcoded

> **Why this matters:** Without nonce verification, anyone can forge a request to your AJAX or form handler and modify data — this is a CSRF (Cross-Site Request Forgery) attack. The review team specifically scans for this.

### 4.2 Permission Requirements

- [ ] Every action restricted to certain roles checks `current_user_can()` **after** nonce verification
- [ ] Admin-only operations check appropriate capabilities (`manage_options`, custom caps, etc.)

> **Best practice:** Always check the nonce **first**, then permissions. If the nonce fails, there's no point checking permissions — the request is already invalid.

### 4.3 Example: Form Handler (PHP)

```php
// In the form template
wp_nonce_field( 'myplugin_save_action', 'myplugin_nonce' );

// In the handler
if ( ! isset( $_POST['myplugin_nonce'] ) ||
     ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['myplugin_nonce'] ) ), 'myplugin_save_action' ) ) {
    wp_send_json_error( 'Invalid nonce.' );
}

if ( ! current_user_can( 'manage_options' ) ) {
    wp_send_json_error( 'Insufficient permissions.' );
}
```

### 4.4 Example: AJAX Handler (JS + PHP)

```php
// PHP — pass nonce to JS
wp_localize_script( 'myplugin-admin', 'myPluginAdmin', array(
    'ajaxUrl' => admin_url( 'admin-ajax.php' ),
    'nonce'   => wp_create_nonce( 'myplugin_ajax_nonce' ),
) );
```

```js
// JS — send nonce with request
jQuery.post( myPluginAdmin.ajaxUrl, {
    action: 'myplugin_save_data',
    _wpnonce: myPluginAdmin.nonce,
    data: myData
} );
```

```php
// PHP — verify in AJAX handler
function myplugin_save_data() {
    check_ajax_referer( 'myplugin_ajax_nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'Insufficient permissions.' );
    }
    // ... process data
}
add_action( 'wp_ajax_myplugin_save_data', 'myplugin_save_data' );
```

> **Tip:** For REST API endpoints, WordPress handles nonces automatically when you use `wp.apiFetch` in JavaScript — it sends the `X-WP-Nonce` header. You just need to set a proper `permission_callback`.

---

## 5. REST API Endpoints (Rejection Risk: 🔴 High)

### 5.1 permission_callback Is Mandatory

- [ ] Every `register_rest_route()` call **must** have a `permission_callback`
- [ ] Admin/sensitive endpoints use `current_user_can()` checks
- [ ] Public endpoints use `'__return_true'` to **explicitly indicate** they are intentionally public
- [ ] Add a comment like `// Public endpoint.` next to `__return_true` to show it's deliberate

> **Why this matters:** Without `permission_callback`, WordPress will log a `_doing_it_wrong` notice and the review team flags it. Even if your endpoint is public, you must explicitly declare `'__return_true'`.

### 5.2 Example: Admin Endpoint

```php
// ✅ Admin-only — requires capability check
register_rest_route( 'myplugin/v1', '/settings', array(
    'methods'             => WP_REST_Server::CREATABLE,
    'callback'            => array( $this, 'update_settings' ),
    'permission_callback' => function () {
        return current_user_can( 'manage_options' );
    },
) );
```

### 5.3 Example: Public Endpoint

```php
// ✅ Public — explicitly declared with __return_true
register_rest_route( 'myplugin/v1', '/magic-link', array(
    'methods'             => WP_REST_Server::CREATABLE,
    'callback'            => array( $this, 'send_magic_link' ),
    'permission_callback' => '__return_true', // Public endpoint.
    'args'                => array(
        'email' => array( 'required' => true, 'validate_callback' => 'is_email' ),
    ),
) );
```

> **Best practice:** Even when using `__return_true`, always add your own auth checks inside the callback (rate limiting, token validation, etc.) to prevent abuse.

### 5.4 When Permission IS Required

- Getting non-public data
- Creating, updating, or deleting content
- Modifying settings or options
- Any admin-level operation

### 5.5 When `__return_true` Is Acceptable

- Publicly available data (e.g., public posts)
- Endpoints for unauthenticated users by design (e.g., login, registration)
- Public stats or status endpoints

---

## 6. External Services Disclosure (Rejection Risk: 🔴 High)

### 6.1 Mandatory Disclosure

- [ ] **Every** external HTTP request (API calls, CDN resources, analytics) is disclosed in readme.txt
- [ ] This includes **your own** services — if you host the API, you still must disclose it
- [ ] This includes **QR code APIs**, **font CDNs**, **image services**, **payment gateways**, etc.

### 6.2 Required Information Per Service

For each service, the readme.txt `== External services ==` section must include:

1. **What** the service is and what it is used for
2. **What data** is sent and **when**
3. **Link** to the service's Terms of Service
4. **Link** to the service's Privacy Policy

### 6.3 Format

```
== External services ==

This plugin connects to [service name] to [purpose].

* Service URL: https://example.com
* Data sent: [what data, e.g., "authorization code"]
* Data received: [what data, e.g., "user name, email, avatar"]
* When: [condition, e.g., "Only when a user clicks the login button"]
* [Terms of Service](https://example.com/terms)
* [Privacy Policy](https://example.com/privacy)
```

### 6.4 Commonly Missed External Services

- [ ] QR code generation APIs (e.g., `api.qrserver.com`)
- [ ] Google Fonts / CDN-loaded fonts
- [ ] Analytics / tracking scripts
- [ ] OAuth providers (Google, Facebook, GitHub, X/Twitter, Apple)
- [ ] Payment processors (Stripe, PayPal)
- [ ] Email delivery services (SendGrid, Mailgun)
- [ ] reCAPTCHA / hCaptcha
- [ ] Map services (Google Maps, OpenStreetMap)

### 6.5 Link Verification

- [ ] All Terms of Service links **actually work** (no 404s)
- [ ] All Privacy Policy links **actually work** (no 404s)
- [ ] Links contain **proper, relevant content** — the review team checks them

---

## 7. readme.txt (Rejection Risk: 🟡 Medium)

### 7.1 Required Header Fields

```
=== Plugin Name ===
Contributors: your-wordpress-org-username
Donate link: https://your-site.com
Tags: tag1, tag2, tag3, tag4, tag5
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
```

### 7.2 Contributor Username

- [ ] Contributors list uses **exact WordPress.org usernames** (case-sensitive)
- [ ] The plugin **owner's username** should be in the contributors list
- [ ] Username in contributors must match the account that submitted the plugin

### 7.3 Required Sections

- [ ] `== Description ==` — comprehensive feature description
- [ ] `== Installation ==` — both manual and WordPress admin methods
- [ ] `== Frequently Asked Questions ==`
- [ ] `== Screenshots ==` — with numbered descriptions
- [ ] `== Changelog ==` — at least the initial release entry
- [ ] `== Upgrade Notice ==`
- [ ] `== External services ==` — if any external calls are made

### 7.4 Short Description

- [ ] Must be **150 characters or fewer**
- [ ] Appears on the plugin directory listing page

### 7.5 Tags

- [ ] Maximum **5 tags** allowed
- [ ] Tags should be relevant and descriptive

### 7.6 URL Validation

- [ ] All URLs in readme.txt are **valid and accessible** (no 404s)
- [ ] Plugin URI and Author URI are real, working pages
- [ ] No placeholder or example URLs left in

---

## 8. Plugin File Headers (Rejection Risk: 🟡 Medium)

### 8.1 Required Headers

```php
/**
 * @wordpress-plugin
 * Plugin Name:       Your Plugin Name
 * Plugin URI:        https://your-plugin-page.com/
 * Description:       Brief description of the plugin.
 * Version:           1.0.0
 * Author:            Your Name
 * Author URI:        https://your-site.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       your-plugin-slug
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Tested up to:      6.7
 * Requires PHP:      7.4
 */
```

### 8.2 Consistency

- [ ] `Version` in plugin header matches `Stable tag` in readme.txt
- [ ] `Requires at least` matches in both files
- [ ] `Requires PHP` matches in both files
- [ ] `Tested up to` matches in both files
- [ ] `Text Domain` matches the plugin slug

---

## 9. Security Essentials (Rejection Risk: 🔴 High)

### 9.1 Direct Access Prevention

- [ ] Every PHP file starts with `if ( ! defined( 'ABSPATH' ) ) exit;`
- [ ] Exception: the main plugin file and `uninstall.php` (which checks `WP_UNINSTALL_PLUGIN`)

```php
// ✅ Every PHP file (except main plugin file)
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ✅ uninstall.php uses this instead
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
```

### 9.2 Input Sanitization

- [ ] All `$_POST`, `$_GET`, `$_REQUEST` data is sanitized with appropriate functions
- [ ] All superglobal access uses `wp_unslash()` before sanitization

> **Best practice:** Always sanitize **before** using the data, and always `wp_unslash()` **before** sanitizing.

| Data Type | Function | Example |
|-----------|----------|---------|
| Plain text | `sanitize_text_field()` | `sanitize_text_field( wp_unslash( $_POST['name'] ) )` |
| Email | `sanitize_email()` | `sanitize_email( wp_unslash( $_POST['email'] ) )` |
| Integer | `absint()` | `absint( $_POST['id'] )` |
| URL (for storing) | `esc_url_raw()` | `esc_url_raw( wp_unslash( $_POST['url'] ) )` |
| Key/slug | `sanitize_key()` | `sanitize_key( $_GET['action'] )` |
| Filename | `sanitize_file_name()` | `sanitize_file_name( $_FILES['upload']['name'] )` |
| HTML (rich text) | `wp_kses_post()` | `wp_kses_post( wp_unslash( $_POST['content'] ) )` |
| Textarea | `sanitize_textarea_field()` | `sanitize_textarea_field( wp_unslash( $_POST['notes'] ) )` |

### 9.3 Output Escaping

- [ ] All dynamic output is escaped **at render time** — not earlier
- [ ] No raw `echo $variable` — always escape

> **Best practice:** Escape **late** (at the point of output), not early. Sanitize input when you receive it, escape output when you display it.

| Context | Function | Example |
|---------|----------|---------|
| HTML content | `esc_html()` | `echo esc_html( $title );` |
| HTML attribute | `esc_attr()` | `<input value="<?php echo esc_attr( $val ); ?>">` |
| URL in HTML | `esc_url()` | `<a href="<?php echo esc_url( $link ); ?>">` |
| JavaScript string | `esc_js()` | `onclick="alert('<?php echo esc_js( $msg ); ?>')"` |
| Translated text | `esc_html__()` | `echo esc_html__( 'Hello', 'myplugin' );` |

```php
// ❌ BAD — raw output
echo $user_name;
echo '<a href="' . $url . '">' . $title . '</a>';

// ✅ GOOD — escaped at render
echo esc_html( $user_name );
echo '<a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>';
```

### 9.4 SQL

- [ ] All SQL queries with user data use `$wpdb->prepare()`
- [ ] LIKE queries use `$wpdb->esc_like()` before `%` wildcards
- [ ] No string concatenation in SQL queries

```php
// ❌ BAD — SQL injection risk
$wpdb->query( "DELETE FROM $table WHERE id = " . $_POST['id'] );

// ✅ GOOD — prepared statement
$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id = %d", absint( $_POST['id'] ) ) );

// ✅ GOOD — LIKE with esc_like
$like = '%' . $wpdb->esc_like( $search ) . '%';
$wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE name LIKE %s", $like ) );
```

---

## 10. Plugin Lifecycle (Rejection Risk: 🟡 Medium)

### 10.1 Activation

- [ ] `register_activation_hook()` is implemented
- [ ] Creates database tables if needed (use `dbDelta()`)
- [ ] Sets default options
- [ ] Registers capabilities
- [ ] Schedules cron events

> **Best practice:** Store a version number in options on activation (`update_option('myplugin_version', '1.0.0')`). This lets you run upgrade routines on future updates.

### 10.2 Deactivation

- [ ] `register_deactivation_hook()` is implemented
- [ ] Clears cron events
- [ ] Does **not** delete user data (save that for uninstall)

> **Best practice:** Deactivation should be reversible. The user should be able to reactivate and have everything still work with their existing settings.

### 10.3 Uninstall

- [ ] `uninstall.php` file exists (preferred over `register_uninstall_hook()`)
- [ ] Checks `WP_UNINSTALL_PLUGIN` constant
- [ ] Removes all plugin options
- [ ] Removes all user meta (including dynamic meta keys)
- [ ] Drops custom database tables
- [ ] Removes custom capabilities from all roles
- [ ] Clears all transients
- [ ] Clears cron events
- [ ] Flushes object cache

> **Why `uninstall.php` over `register_uninstall_hook()`:** The file-based approach doesn't load the entire plugin just to run cleanup. WordPress only loads `uninstall.php` when the plugin is deleted.

---

## 11. Internationalization (Rejection Risk: 🟡 Medium)

- [ ] All user-facing strings use `__()`, `_e()`, `esc_html__()`, or `esc_attr__()`
- [ ] Text domain matches the plugin slug **exactly**
- [ ] `.pot` file exists in `/languages/` directory
- [ ] `Domain Path` header is set to `/languages`
- [ ] No hardcoded English strings in user-facing output

> **Tip:** The text domain must be a **literal string**, not a variable or constant. WordPress.org's translation system scans statically.

```php
// ❌ BAD — variable text domain (translation system can't scan this)
__( 'Hello', $text_domain )
__( 'Hello', MYPLUGIN_TEXTDOMAIN )

// ✅ GOOD — literal string text domain
__( 'Hello', 'myplugin' )
esc_html__( 'Settings saved.', 'myplugin' )
```

---

## 12. WordPress.org Guidelines (Rejection Risk: 🔴 High)

- [ ] No tracking or data collection without explicit user consent
- [ ] No obfuscated or encoded code (no `base64_decode`, `eval`, encoded strings)
- [ ] No phoning home without disclosure
- [ ] All bundled libraries are GPL-compatible
- [ ] Plugin functions independently — no forced upsells or feature gates for basic functionality
- [ ] No admin CSS frameworks (Bootstrap, Tailwind) — use native WordPress admin styles
- [ ] No JavaScript alerts for marketing
- [ ] Plugin does not hijack the admin dashboard
- [ ] No affiliate links without disclosure

> **Common rejection reasons from the guidelines:**
> - Using `file_get_contents()` to load remote URLs — use `wp_remote_get()` instead
> - Including minified JS/CSS without the unminified source
> - Using WordPress trademarks in a way that implies official endorsement
> - Plugins that do nothing until you pay (core functionality must be free)
> - Calling external APIs on every page load without caching

---

## 13. Pre-Submission Testing

### 13.1 Required Tools

- [ ] Run [Plugin Check](https://wordpress.org/plugins/plugin-check/) (official WordPress.org tool)
- [ ] Run PHPCS with WPCS (WordPress Coding Standards) ruleset
- [ ] Test on a **clean WordPress installation** with `WP_DEBUG` set to `true`

### 13.2 Manual Checks

- [ ] Plugin activates without errors
- [ ] Plugin deactivates without errors
- [ ] Plugin can be deleted cleanly (check uninstall)
- [ ] No PHP notices, warnings, or errors with `WP_DEBUG` enabled
- [ ] No JavaScript console errors
- [ ] Test with the latest WordPress version
- [ ] Test with the minimum supported PHP version

---

## 14. Submission Process Tips

### 14.1 Communication

- [ ] Be **brief and direct** in email replies — avoid copy-pasting long AI responses
- [ ] Do **not** list all changes made — the team reviews the entire plugin again
- [ ] Share **clarifications or context** only when needed
- [ ] Fix **all** issues before replying — each reply re-enters the review queue

### 14.2 Timeline

- Fewer review cycles = quicker approval
- Multiple back-and-forth reviews can extend the process to **weeks or months**
- Not making adequate progress = delayed → eventually **rejected**
- Rejected under these circumstances = **will not be reviewed again**
- Plugin submission is rejected after **3 months** if issues are not addressed

### 14.3 After Approval

- [ ] Set up SVN credentials at WordPress.org profile → Account & Security
- [ ] Upload code via SVN (not the web uploader)
- [ ] Plugin banners, screenshots, and icons go in the `/assets/` directory in SVN
- [ ] Keep `plugins@wordpress.org` in your address book
- [ ] Follow [make.wordpress.org/plugins](https://make.wordpress.org/plugins) for updates
- [ ] Continue using Plugin Check and PHPCS + WPCS for ongoing maintenance

---

## Quick Self-Audit Commands

Run these searches on your plugin directory before submitting:

```bash
# Find inline <script> and <style> tags (should have 0 results)
grep -rn "<script" --include="*.php" .
grep -rn "<style" --include="*.php" .
grep -rn "echo.*<script" --include="*.php" .
grep -rn "echo.*<style" --include="*.php" .

# Find short prefixes in transients (look for 2-3 char prefixes)
grep -rn "set_transient(" --include="*.php" .

# Find raw $_POST/$_GET without sanitization
grep -rn "\$_POST\[" --include="*.php" .
grep -rn "\$_GET\[" --include="*.php" .
grep -rn "\$_REQUEST\[" --include="*.php" .

# Find unescaped output
grep -rn "echo \$" --include="*.php" .

# Check ABSPATH guards
grep -rL "defined.*ABSPATH" --include="*.php" .

# Find missing permission_callback
grep -rn "register_rest_route" --include="*.php" .

# Find external URLs that need disclosure
grep -rn "https://" --include="*.php" . | grep -v "wordpress.org\|w3.org\|gnu.org\|your-own-domain"
```

---

## References

- [Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/)
- [Plugin Developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/)
- [How Your readme.txt Works](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/)
- [Plugin Header Requirements](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/)
- [WordPress PHP Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/)
- [Plugin Security](https://developer.wordpress.org/apis/security/)
- [How to Use Subversion (SVN)](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/)
- [Plugin Assets (Banners, Icons, Screenshots)](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
- [Plugin Check Tool](https://wordpress.org/plugins/plugin-check/)
