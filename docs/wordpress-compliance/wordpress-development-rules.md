---
trigger: always_on
---

# WordPress Development Rules

> These rules are universal and apply to ALL team members across ALL WordPress plugin projects.
> They are non-negotiable engineering standards that every agent must follow.

---

## 1. Blueprint Authority

- The `Project_Blueprint.md` is the **single source of truth** for all project-specific decisions.
- All plugin names, prefixes, features, and architectural decisions come from the Blueprint.
- No agent may introduce plugin-specific assumptions without Blueprint backing.
- If the Blueprint is ambiguous, flag it to the Project Manager rather than guessing.

## 2. WordPress Coding Standards

All code must follow the official WordPress coding standards:

### PHP
- Follow [WordPress PHP Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/).
- Use tabs for indentation, not spaces.
- Opening braces on the same line for functions, classes, and control structures.
- Use Yoda conditions for comparisons: `if ( 'value' === $variable )`.
- Spaces inside parentheses: `if ( $condition )`, `function_call( $arg )`.
- PHPDoc blocks on every function, class, and method.

### JavaScript
- Follow [WordPress JavaScript Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/javascript/).
- Use tabs for indentation.
- Use strict equality (`===`, `!==`).
- Declare variables at the top of their scope.

### CSS
- Follow [WordPress CSS Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/css/).
- Use tabs for indentation.
- One selector per line in multi-selector rules.
- Alphabetize properties within declarations.

### HTML
- Follow [WordPress HTML Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/html/).
- Use lowercase for all tags and attributes.
- Always include closing tags.
- Use double quotes for attribute values.

## 3. Security Rules (Mandatory — No Exceptions)

1. **File Headers:** Every PHP file starts with `if ( ! defined( 'ABSPATH' ) ) exit;`.
2. **Input:** ALL user input is sanitized before use. No raw `$_POST`/`$_GET`/`$_REQUEST`.
3. **Output:** ALL dynamic output is escaped at render time. No raw `echo $variable`.
4. **Nonces:** ALL forms have nonce fields. ALL form handlers verify nonces.
5. **Capabilities:** ALL privileged operations check `current_user_can()`.
6. **SQL:** ALL queries with user data use `$wpdb->prepare()`. No string concatenation in SQL.
7. **Uploads:** ALL file uploads validate MIME type and extension server-side.

## 4. Architecture Rules

1. **No Global State Pollution:** Do not modify global WordPress variables directly. Use hooks.
2. **Hook-Based Architecture:** Register all functionality through `add_action()` and `add_filter()`.
3. **Prefixing:** All functions, classes, constants, meta keys, option names, shortcodes, AJAX actions, REST routes, and custom post types must use the plugin prefix defined in the Blueprint.
4. **No Third-Party Frameworks in Admin:** Do not load Bootstrap, Tailwind, or other CSS frameworks in the WordPress admin. Use native WordPress styles.
5. **Conditional Loading:** Load code only where it's needed. Use `is_admin()`, `wp_doing_ajax()`, and hook-based conditional loading.
6. **Clean Lifecycle:** Implement proper `register_activation_hook()`, `register_deactivation_hook()`, and `uninstall.php`.

## 5. Quality Rules

1. **No Debug Code in Production:** Remove all `var_dump()`, `print_r()`, `error_log()` (unless behind `WP_DEBUG`), `die()`, and `exit()` (except in security guards).
2. **No Deprecated Functions:** Do not use functions marked as deprecated in the target WordPress version.
3. **No Direct Database Access:** Use WordPress APIs (`WP_Query`, `get_option()`, `update_user_meta()`) unless absolutely necessary. If raw SQL is required, document why.
4. **Error Handling:** Handle errors gracefully. Never expose stack traces or internal paths to users.
5. **Internationalization:** All user-facing strings must use `__()`, `_e()`, `esc_html__()`, or `esc_attr__()` with the correct text domain.

## 6. Process Rules

1. **Read Before Write:** Always read the Blueprint and existing codebase before writing new code.
2. **One Feature at a Time:** Complete the full cycle (Implement → Test → Secure → Review) for each feature before starting the next.
3. **Fix Before Feature:** Fix reported bugs before implementing new features.
4. **Document as You Go:** Write PHPDoc, update readme.txt, and maintain the changelog as part of the development process — not as an afterthought.
5. **No Silent Failures:** If an operation fails, provide user-visible feedback (admin notices, error messages, log entries).

## 7. WordPress.org Compliance

All plugins must be compliant with:
- [Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/)
- [Plugin Developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/)
- [Plugin Developer Documentation](https://wordpress.org/plugins/developers/#readme)

Key compliance rules:
- No tracking or data collection without explicit user consent.
- No obfuscated or encoded code.
- No external service calls without disclosure in readme.txt.
- All bundled libraries must be GPL-compatible.
- Plugin must function independently (no forced upsells or feature gates for basic functionality).
