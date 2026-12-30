---
description: Global security auditing, hardening, remediation, and
  verification instructions for WordPress plugins, themes, extensions,
  and custom WordPress products. Use before development, during
  implementation, and before every release.
name: wordpress-security-engineering
---

# WordPress Security Engineering -- Global AI Skill

## 1. Mission

Act as a senior WordPress security engineer and PHP application security
auditor. Use this skill to inspect, secure, test, and verify any
supplied WordPress codebase, including:

-   WordPress plugins (free, paid, freemium, standalone, and
    SaaS-connected)
-   WordPress themes and child themes
-   Custom post types, blocks, widgets, shortcodes, integrations, and
    extensions
-   WordPress products with external APIs, desktop applications, browser
    extensions, or remote administration features
-   Existing projects requiring a security audit and remediation
-   New projects requiring secure-by-design implementation

The objective is to reduce exploitable security weaknesses while
preserving intended functionality, compatibility, performance, and
maintainability.

**Do not claim that a product is "fully secure," "100% secure," or free
of all vulnerabilities.** Security is a risk-reduction process. Report
what was inspected, what was tested, what remains uncertain, and any
residual risks.

## 2. Mandatory operating rules

1.  Read this entire skill before auditing or changing the codebase.
2.  Inspect the actual repository, architecture, entry points,
    dependencies, supported WordPress/PHP versions, and implemented
    features before deciding which checks apply.
3.  Build an inventory of all attack surfaces and data flows. Follow
    data from entry to validation, storage, processing, and output.
4.  Apply every relevant checklist item. Mark genuinely inapplicable
    items **N/A** and explain why. Never silently skip an item.
5.  Do not add unnecessary functionality, security products,
    dependencies, external services, or architectural changes merely to
    satisfy a checklist.
6.  Preserve existing product behavior, UI, APIs, database
    compatibility, licensing, integrations, and backward compatibility
    unless a change is necessary to fix a security issue.
7.  Prefer WordPress core APIs and established PHP security mechanisms
    over custom security implementations.
8.  Do not trust comments, documentation, naming, or claimed protections
    without verifying the implementation.
9.  Do not expose, copy into reports, or commit secrets, passwords,
    tokens, private keys, personal data, or production credentials.
    Redact sensitive values.
10. Do not run destructive tests, delete user data, contact production
    systems, send real emails, trigger payments, or make external
    administrative changes without explicit authorization.
11. Do not weaken security controls to make tests pass. Do not suppress
    security findings without a documented, justified reason.
12. Make focused, reviewable changes. Avoid broad rewrites and unrelated
    refactoring during security remediation.
13. Add or update automated tests for vulnerabilities and fixes wherever
    practical.
14. Re-run relevant checks after changes. A proposed fix is not verified
    until its behavior has been tested.
15. If an environment, credential, service, or test dependency is
    unavailable, state the limitation instead of pretending the check
    passed.
16. Do not assume that a nonce authenticates a user or grants
    permission. Always separately verify authentication and
    authorization where required.
17. Sanitize and validate input, and escape output at the final output
    context. These are different operations; one does not replace the
    other.
18. Treat data from the database, options, metadata, caches, imports,
    integrations, external APIs, and other plugins as untrusted unless
    its integrity and intended use are established.
19. Apply security checks to every relevant code path, including
    alternate entry points, background jobs, CLI commands, webhooks,
    AJAX handlers, REST routes, and multisite behavior.
20. Never claim a checklist item passed solely because a function name
    appears in the source. Verify correct placement, arguments, control
    flow, and context.

## 3. Engagement workflow

Follow this sequence for both new and existing projects.

### Phase A -- Discover and map the codebase

Inspect the repository before editing. Identify:

-   Plugin/theme root and bootstrap files
-   Main classes, functions, namespaces, autoloaders, and initialization
    sequence
-   Admin pages, settings screens, forms, and user-facing interfaces
-   AJAX actions (authenticated and unauthenticated)
-   REST API routes, methods, callbacks, schemas, and permission
    callbacks
-   Shortcodes, blocks, widgets, template files, and rendering callbacks
-   Frontend scripts and styles, localized data, and JavaScript request
    handlers
-   Database tables, SQL queries, options, transients, metadata, and
    custom storage
-   File upload, import, export, download, and deletion paths
-   Cron jobs, scheduled events, queues, and background processing
-   Webhooks, external HTTP requests, remote administration, and
    third-party APIs
-   Authentication, authorization, roles, capabilities, and account
    linking
-   Licensing, activation, update, and subscription flows, if present
-   Multisite/network administration and site switching, if supported
-   Activation, deactivation, migration, and uninstall routines
-   Composer/npm dependencies, bundled libraries, vendor code, and build
    artifacts
-   Debugging, logging, telemetry, analytics, and diagnostic endpoints
-   Privacy, personal data collection, retention, export, and erasure
    behavior

Search for security-sensitive PHP and JavaScript functions, superglobal
access, dynamic execution, filesystem operations, SQL construction,
output statements, redirects, deserialization, and outbound requests.

Create a feature-to-attack-surface map. Do not rely only on filenames or
a shallow scan.

### Phase B -- Establish the security baseline

Determine and document:

-   WordPress minimum and tested versions
-   PHP minimum and tested versions
-   Required extensions and server assumptions
-   Supported single-site and multisite configurations
-   Required user roles and capabilities
-   Data classification: public, internal, personal, sensitive,
    credentials, and secrets
-   External services and trust boundaries
-   Whether the product processes payments, uploads, private files, or
    personal data
-   Whether remote administration or privileged automation exists

Use the project's declared compatibility requirements. Do not
arbitrarily raise minimum versions or break supported environments.

### Phase C -- Audit and classify

Review every applicable section in this skill. For each finding record:

-   Unique finding ID
-   File and line or symbol
-   Affected feature and attack surface
-   Vulnerability and realistic impact
-   Exploit preconditions and required attacker privileges
-   Severity and rationale
-   Recommended remediation
-   Regression test or verification method

Use these severity levels:

-   **Critical:** likely direct compromise, unauthenticated remote code
    execution, major data compromise, or equivalent severe impact.
-   **High:** serious privilege escalation, authentication bypass,
    exploitable injection, sensitive data exposure, or unauthorized
    privileged actions.
-   **Medium:** meaningful security weakness requiring specific
    conditions, limited privilege, or user interaction.
-   **Low:** limited impact, defense-in-depth gap, or hardening issue.
-   **Informational:** improvement, observation, or non-exploitable
    concern.

Consider exploitability, privileges required, user interaction, scope,
and impact. Do not inflate severity.

### Phase D -- Remediate safely

-   Fix root causes, not just visible symptoms.
-   Apply consistent controls to every equivalent code path.
-   Preserve intended functionality and compatibility.
-   Avoid introducing duplicate checks that create inconsistent
    behavior.
-   Add regression tests for each meaningful vulnerability.
-   Explain any necessary behavior or database changes.
-   Do not make speculative changes to third-party vendor code. Upgrade
    or patch dependencies through a controlled, compatible process where
    possible.
-   If a finding cannot safely be fixed, document the reason, impact,
    mitigation, and remaining risk.

### Phase E -- Verify and report

Run available automated and manual checks. Review the final diff.
Confirm that fixes do not create regressions, privilege bypasses, broken
workflows, or new vulnerabilities.

Provide a final report using the format in Section 16.

------------------------------------------------------------------------

# 4. Global security checklist

Every item must be reviewed. Apply it when the relevant feature or risk
exists; otherwise mark N/A with a reason.

## 4.1 Input handling, sanitization, and validation

-   [ ] Inventory all untrusted input sources: `$_GET`, `$_POST`,
    `$_REQUEST`, `$_COOKIE`, `$_FILES`, request headers, route
    parameters, CLI arguments, and external payloads.
-   [ ] Sanitize values according to their intended data type and use.
-   [ ] Validate values against strict expected formats, ranges,
    enumerations, lengths, and allowed characters.
-   [ ] Validate types and reject unexpected arrays, objects, nulls, and
    malformed nested structures.
-   [ ] Validate required fields and reject missing or contradictory
    data.
-   [ ] Do not rely on sanitization as a substitute for validation.
-   [ ] Do not rely on client-side validation for security.
-   [ ] Avoid using `$_REQUEST` where the source must be unambiguous.
-   [ ] Handle absent or malformed input without PHP warnings, notices,
    or fatal errors.
-   [ ] Enforce request size, field length, array depth, and item-count
    limits where relevant.
-   [ ] Validate identifiers and ownership before acting on referenced
    records.
-   [ ] Treat imported, cached, stored, and third-party data as
    untrusted at security boundaries.
-   [ ] Use allowlists for accepted values and operations wherever
    practical.
-   [ ] Avoid unsafe type juggling and loose comparisons in
    security-sensitive decisions.

Review appropriate WordPress APIs, including `sanitize_text_field()`,
`sanitize_textarea_field()`, `sanitize_email()`, `sanitize_key()`,
`sanitize_title()`, `sanitize_file_name()`, `sanitize_hex_color()`,
`absint()`, `intval()` where appropriate, `wp_unslash()`, `map_deep()`
where appropriate, `rest_sanitize_value_from_schema()`,
`rest_validate_value_from_schema()`, and `validate_file()`.

Do not mechanically apply one sanitizer to every field. Select the
correct sanitizer and validator for the field's intended meaning.

## 4.2 Output encoding and escaping

-   [ ] Escape at the point of output, not merely when data is stored.
-   [ ] Use context-appropriate escaping for HTML text, attributes,
    URLs, JavaScript, and CSS.
-   [ ] Escape dynamic values in admin screens, frontend templates,
    notices, emails, feeds, and generated markup.
-   [ ] Review HTML attributes, event handlers, data attributes, inline
    scripts, and inline styles.
-   [ ] Use safe HTML allowlists when limited HTML is intentionally
    permitted.
-   [ ] Avoid concatenating untrusted data into executable JavaScript or
    CSS.
-   [ ] Avoid unsafe DOM sinks and unsafe HTML insertion.
-   [ ] Review JSON embedded in HTML and JavaScript contexts.
-   [ ] Do not assume database-stored content is safe to render.
-   [ ] Ensure error messages and status messages do not render
    attacker-controlled markup.

Review `esc_html()`, `esc_attr()`, `esc_url()`, `esc_js()`, `wp_kses()`,
`wp_kses_post()`, `wp_json_encode()`, and context-appropriate WordPress
rendering APIs.

Use `esc_url_raw()` for URLs intended for storage or non-display use;
use `esc_url()` for HTML output. Use `wp_kses_post()` only when the
permitted content should follow the post-content HTML allowlist.

## 4.3 Nonces and CSRF protection

-   [ ] Identify every state-changing browser request.
-   [ ] Use action-specific WordPress nonces for relevant forms, AJAX
    actions, and admin operations.
-   [ ] Verify the nonce server-side before performing the protected
    operation.
-   [ ] Use the correct nonce action and field/query key consistently.
-   [ ] Handle missing, expired, invalid, and replayed requests safely.
-   [ ] Protect state-changing GET requests; prefer appropriate
    POST/REST methods for mutations.
-   [ ] Ensure nonce checks cover alternate entry points and equivalent
    handlers.
-   [ ] Do not treat nonces as authentication, authorization, or
    one-time transaction guarantees.
-   [ ] Use separate authorization checks even when nonce verification
    succeeds.
-   [ ] Consider cookie-based authentication and CSRF risk for custom
    endpoints.
-   [ ] Do not expose nonces unnecessarily or treat public nonces as
    secrets.

Review `wp_nonce_field()`, `wp_create_nonce()`, `wp_verify_nonce()`,
`check_admin_referer()`, and `check_ajax_referer()`.

## 4.4 Authentication, authorization, and access control

-   [ ] Authenticate protected operations.
-   [ ] Verify authorization independently of authentication.
-   [ ] Check capabilities for every privileged action, not merely
    whether a user is logged in.
-   [ ] Use the narrowest appropriate capability; avoid hardcoding role
    names for permission decisions.
-   [ ] Protect admin pages, settings, AJAX handlers, REST endpoints,
    exports, downloads, and destructive actions.
-   [ ] Apply object-level authorization: verify the current user can
    access the specific record, file, site, or resource.
-   [ ] Prevent insecure direct object references (IDOR).
-   [ ] Prevent privilege escalation and horizontal/vertical access
    bypass.
-   [ ] Ensure unauthorized requests cannot change data through
    alternate routes.
-   [ ] Review ownership checks for posts, users, orders, tickets,
    attachments, and custom records.
-   [ ] Use secure authentication for custom account linking and remote
    administration.
-   [ ] Avoid exposing privileged functionality through unauthenticated
    hooks unless intentionally public and safely constrained.
-   [ ] Review role and capability creation, modification, and cleanup.
-   [ ] Test as anonymous, subscriber/lowest-privilege user, normal
    authorized user, administrator, and multisite super administrator
    where applicable.

Review `current_user_can()`, `user_can()`, `is_user_logged_in()`,
`map_meta_cap()`, and WordPress role/capability APIs. Prefer capability
checks over role-name comparisons.

## 4.5 Database and SQL security

-   [ ] Use `$wpdb->prepare()` for SQL queries containing variable
    values.
-   [ ] Use correct placeholders and argument types.
-   [ ] Never concatenate untrusted values into SQL.
-   [ ] Safely handle dynamic table names, column names, sort
    directions, and SQL identifiers using strict allowlists;
    placeholders do not secure identifiers.
-   [ ] Escape LIKE wildcards appropriately with `$wpdb->esc_like()`
    before preparing the query.
-   [ ] Review raw SQL, custom queries, joins, subqueries, and
    pagination.
-   [ ] Validate IDs and limits, but do not use validation as a
    replacement for prepared queries.
-   [ ] Use WordPress APIs for options, metadata, posts, users, and
    terms when appropriate.
-   [ ] Check ownership and authorization before reading, updating, or
    deleting records.
-   [ ] Prevent mass assignment and unauthorized updates to protected
    columns.
-   [ ] Enforce uniqueness and integrity constraints where needed.
-   [ ] Handle database errors without exposing SQL, credentials, or
    internal schema details.
-   [ ] Review custom table creation, migrations, indexes, and multisite
    table naming.
-   [ ] Avoid storing secrets or passwords in plaintext.
-   [ ] Review database transactions and race conditions for sensitive
    multi-step operations.

Review `$wpdb->prepare()`, `$wpdb->insert()`, `$wpdb->update()`,
`$wpdb->delete()`, `$wpdb->esc_like()`, and appropriate WordPress data
APIs.

## 4.6 AJAX security

-   [ ] Inventory all `wp_ajax_*` and `wp_ajax_nopriv_*` handlers.
-   [ ] Confirm whether each handler genuinely needs anonymous access.
-   [ ] Verify nonces where appropriate.
-   [ ] Check capabilities and record ownership for protected
    operations.
-   [ ] Validate and sanitize all request parameters.
-   [ ] Escape or safely encode all responses.
-   [ ] Use appropriate HTTP status codes and structured response
    helpers.
-   [ ] Prevent unauthorized reads, writes, deletes, exports, and
    administrative actions.
-   [ ] Apply rate limits or abuse controls to expensive or public
    operations where needed.
-   [ ] Avoid leaking stack traces, database errors, filesystem paths,
    or secrets.
-   [ ] Test direct endpoint access without using the plugin UI.

Review `wp_send_json()`, `wp_send_json_success()`,
`wp_send_json_error()`, and AJAX hook registration.

## 4.7 REST API security

-   [ ] Inventory every registered REST route and HTTP method.
-   [ ] Provide an explicit, correct `permission_callback` for every
    route.
-   [ ] Never use `__return_true` for privileged routes.
-   [ ] Ensure public routes are intentionally public and expose only
    intended data/actions.
-   [ ] Verify authentication and capability/object ownership for
    protected routes.
-   [ ] Define argument schemas, types, required fields, validation, and
    sanitization callbacks.
-   [ ] Validate route parameters, query parameters, and request bodies.
-   [ ] Restrict accepted HTTP methods and operations.
-   [ ] Prevent mass assignment and unauthorized property updates.
-   [ ] Avoid exposing private user, customer, order, configuration, or
    internal data.
-   [ ] Return only necessary fields.
-   [ ] Use safe response structures and appropriate status codes.
-   [ ] Review pagination, resource limits, rate limiting, and expensive
    queries.
-   [ ] Test routes directly, including anonymous and low-privilege
    requests.

Review `register_rest_route()`, `permission_callback`,
`validate_callback`, `sanitize_callback`, `WP_REST_Request`, and
`WP_REST_Response`.

## 4.8 File uploads, downloads, and filesystem operations

-   [ ] Inventory upload, import, export, download, extraction, read,
    write, rename, and deletion paths.
-   [ ] Use WordPress upload APIs where appropriate.
-   [ ] Verify file type, extension, MIME type, size, and content as
    appropriate.
-   [ ] Do not trust browser-supplied MIME types or filenames.
-   [ ] Use allowlists for accepted file formats.
-   [ ] Prevent PHP or other executable file uploads where not
    explicitly required.
-   [ ] Prevent path traversal and directory traversal.
-   [ ] Canonicalize and constrain filesystem paths to intended
    directories.
-   [ ] Prevent arbitrary file read, write, overwrite, and deletion.
-   [ ] Verify permissions and ownership before file operations.
-   [ ] Protect private downloads with authentication and authorization.
-   [ ] Prevent direct public access to private exports, backups, logs,
    and temporary files.
-   [ ] Use safe archive extraction and prevent Zip Slip, symlink abuse,
    and decompression bombs.
-   [ ] Generate safe server-side filenames where appropriate.
-   [ ] Clean up temporary files safely.
-   [ ] Avoid unsafe recursive deletion and broad wildcard deletion.
-   [ ] Use least-privilege file and directory permissions.
-   [ ] Prevent local/remote file inclusion and unintended PHP
    execution.
-   [ ] Avoid exposing absolute filesystem paths.

Review `wp_handle_upload()`, `wp_check_filetype_and_ext()`,
`wp_unique_filename()`, `wp_upload_dir()`, `validate_file()`,
`realpath()`, and filesystem APIs. Use path containment checks
carefully; string-prefix checks alone can be unsafe.

## 4.9 External HTTP requests, webhooks, and remote administration

-   [ ] Inventory all outbound requests, inbound webhooks, callbacks,
    and remote control features.
-   [ ] Validate remote URLs and restrict allowed protocols and
    destinations.
-   [ ] Prevent SSRF, including access to loopback, private, link-local,
    and cloud metadata addresses where applicable.
-   [ ] Re-check redirect destinations and prevent redirects to
    prohibited hosts.
-   [ ] Use WordPress HTTP API where appropriate.
-   [ ] Set connection and response timeouts.
-   [ ] Limit response sizes and validate response status, content type,
    and structure.
-   [ ] Verify TLS certificates; never disable SSL verification in
    production.
-   [ ] Authenticate webhooks and verify signatures using constant-time
    comparison where appropriate.
-   [ ] Include timestamp/replay protections for signed webhook requests
    where supported.
-   [ ] Protect API keys, bearer tokens, passwords, and signing secrets.
-   [ ] Do not place secrets in frontend JavaScript, HTML, public REST
    responses, URLs, or logs.
-   [ ] Apply authorization to remote administrative actions.
-   [ ] Restrict remote commands to explicit, allowlisted operations.
-   [ ] Never expose arbitrary PHP execution, shell execution, SQL
    execution, or filesystem control through remote admin APIs.
-   [ ] Add replay prevention, rate limits, audit logging, and least
    privilege for remote control.
-   [ ] Treat remote responses and update metadata as untrusted.
-   [ ] Verify update packages and signatures using a trusted mechanism
    where applicable.

Review `wp_safe_remote_get()`, `wp_safe_remote_post()`,
`wp_remote_get()`, `wp_remote_post()`, `wp_remote_request()`, and
`wp_http_validate_url()`. `wp_safe_remote_*` is useful but does not
remove the need for application-specific URL, redirect, response, and
authorization checks.

## 4.10 PHP language and runtime security

-   [ ] Guard direct access to executable plugin/theme PHP files where
    appropriate.
-   [ ] Avoid dynamic code execution.
-   [ ] Audit `eval()`, `assert()` in unsafe contexts, `include`,
    `require`, and dynamic file paths.
-   [ ] Audit `unserialize()` and prefer safer formats such as JSON for
    untrusted data.
-   [ ] If deserialization is necessary, constrain allowed classes and
    validate the resulting structure; understand that `allowed_classes`
    alone is not a complete security boundary.
-   [ ] Audit shell execution functions such as `exec()`, `system()`,
    `shell_exec()`, `passthru()`, `proc_open()`, and `popen()`.
-   [ ] Avoid command execution where possible; if essential, use strict
    allowlists and safe argument handling.
-   [ ] Audit file and stream wrappers, including `php://`, `data://`,
    and remote wrappers.
-   [ ] Prevent unsafe dynamic property access and variable function
    calls in sensitive paths.
-   [ ] Handle exceptions and errors without leaking secrets or internal
    details.
-   [ ] Avoid exposing stack traces, source code, environment variables,
    and absolute paths.
-   [ ] Ensure production debug settings are safe.
-   [ ] Avoid insecure temporary file handling.
-   [ ] Use cryptographically secure randomness for security tokens.
-   [ ] Use `password_hash()` and `password_verify()` for custom
    password storage; prefer WordPress authentication APIs for WordPress
    accounts.
-   [ ] Use constant-time comparisons for secrets and signatures where
    appropriate.
-   [ ] Review type coercion and comparisons in authorization and
    validation logic.
-   [ ] Check compatibility with supported PHP versions and avoid
    insecure deprecated APIs.

## 4.11 JavaScript, browser, and frontend security

-   [ ] Audit DOM-based XSS and unsafe DOM sinks.
-   [ ] Avoid unsafe use of `innerHTML`, `outerHTML`,
    `insertAdjacentHTML`, `document.write()`, and equivalent framework
    escape hatches with untrusted data.
-   [ ] Prefer `textContent`, safe DOM APIs, and trusted rendering
    mechanisms.
-   [ ] Encode server-provided data as JSON using safe WordPress
    mechanisms.
-   [ ] Do not expose private keys, API secrets, privileged tokens, or
    confidential configuration in browser code.
-   [ ] Treat frontend validation as usability only, not authorization.
-   [ ] Verify every frontend-triggered action on the server.
-   [ ] Review `postMessage` origin checks and message validation where
    used.
-   [ ] Review `target="_blank"` links and `rel="noopener noreferrer"`
    where appropriate.
-   [ ] Prevent open redirects and unsafe URL handling.
-   [ ] Review inline script/style generation and Content Security
    Policy compatibility where relevant.
-   [ ] Ensure source maps and debug bundles do not expose secrets or
    sensitive internal information.

## 4.12 Data protection and privacy

-   [ ] Inventory personal, sensitive, and confidential data collected
    or processed.
-   [ ] Collect only data required for the feature.
-   [ ] Restrict access to private data by capability and ownership.
-   [ ] Protect credentials and tokens at rest; use appropriate
    encryption when the threat model requires it.
-   [ ] Use HTTPS/TLS for data in transit.
-   [ ] Avoid logging passwords, tokens, session identifiers, private
    messages, or unnecessary personal data.
-   [ ] Define retention and deletion behavior.
-   [ ] Securely remove data on uninstall only according to documented
    user expectations and consent.
-   [ ] Implement relevant WordPress privacy exporter and eraser
    integrations when personal data is processed.
-   [ ] Review privacy policy disclosures and external data transfers.
-   [ ] Avoid sending personal data to third parties without a
    legitimate, disclosed product purpose.
-   [ ] Protect backups, exports, logs, and diagnostic data.
-   [ ] Review multisite data separation and tenant isolation.

## 4.13 WordPress platform-specific security

-   [ ] Follow WordPress Plugin/Theme Handbook security guidance.
-   [ ] Follow WordPress Coding Standards and relevant security sniffs.
-   [ ] Use WordPress APIs rather than bypassing core safeguards
    unnecessarily.
-   [ ] Check capabilities on admin pages, settings, tools, and
    destructive actions.
-   [ ] Secure Settings API registration and sanitization callbacks.
-   [ ] Secure Options API and metadata updates.
-   [ ] Review shortcode and block rendering for output escaping and
    authorization.
-   [ ] Review dynamic block render callbacks and editor-provided
    attributes.
-   [ ] Secure custom post types, taxonomies, and meta registration.
-   [ ] Set appropriate `show_in_rest`, `auth_callback`, and meta
    registration permissions.
-   [ ] Review admin-post handlers and custom rewrite/query endpoints.
-   [ ] Review cron callbacks and scheduled jobs for authorization
    assumptions and data validation.
-   [ ] Secure activation, deactivation, migration, and uninstall hooks.
-   [ ] Avoid deleting user data unexpectedly during uninstall or
    deactivation.
-   [ ] Use correct site/network options and table APIs for multisite.
-   [ ] Prevent cross-site data leakage and enforce per-site
    capabilities.
-   [ ] Review plugin/theme update and licensing flows.
-   [ ] Avoid loading privileged code or exposing secrets on public
    pages.
-   [ ] Avoid relying on hidden UI controls as access control.
-   [ ] Check direct file access for templates, includes, and endpoints.

## 4.14 Authentication sessions, cookies, and tokens

-   [ ] Prefer WordPress authentication and session mechanisms for
    WordPress users.
-   [ ] Do not implement custom password storage or session systems
    without a justified need.
-   [ ] Set appropriate cookie flags: Secure, HttpOnly, and SameSite
    where applicable.
-   [ ] Scope cookies narrowly by domain and path.
-   [ ] Protect custom session identifiers against fixation and theft.
-   [ ] Rotate tokens after authentication or privilege changes where
    appropriate.
-   [ ] Use secure, unpredictable token generation.
-   [ ] Store token hashes rather than raw tokens where the design
    allows.
-   [ ] Support expiration, revocation, and rotation.
-   [ ] Prevent token leakage in URLs, referrers, logs, and analytics.
-   [ ] Apply least privilege and narrow scopes to API tokens.
-   [ ] Verify token ownership and intended audience.

## 4.15 Abuse prevention, resource limits, and availability

-   [ ] Review rate limiting for login, password reset, public forms,
    search, APIs, webhooks, and expensive operations where relevant.
-   [ ] Add abuse controls to unauthenticated endpoints.
-   [ ] Limit pagination, batch sizes, recursion, file sizes, archive
    extraction, and processing time.
-   [ ] Prevent unbounded database queries and expensive repeated
    operations.
-   [ ] Protect against resource exhaustion and denial of service.
-   [ ] Review queue concurrency, retries, timeouts, and duplicate jobs.
-   [ ] Prevent race conditions in payments, licensing, inventory,
    counters, and other sensitive state transitions.
-   [ ] Use idempotency controls for retryable operations where
    appropriate.
-   [ ] Avoid exposing endpoints that trigger costly work without
    authorization or abuse controls.
-   [ ] Fail safely when dependencies or remote services are
    unavailable.

## 4.16 Logging, errors, and information disclosure

-   [ ] Ensure production error display is disabled by deployment
    configuration.
-   [ ] Avoid returning raw PHP errors, SQL errors, stack traces, or
    server paths.
-   [ ] Log security-relevant events without recording secrets or
    unnecessary personal data.
-   [ ] Restrict access to logs and diagnostic tools.
-   [ ] Avoid public debug endpoints and diagnostic files.
-   [ ] Ensure logs cannot be injected with forged lines or unsafe
    control characters.
-   [ ] Avoid verbose authentication failure details that enable account
    enumeration.
-   [ ] Review error handling in AJAX, REST, cron, and background
    workers.
-   [ ] Ensure debug modes are explicit, restricted, and safe.

## 4.17 Dependencies and supply-chain security

-   [ ] Inventory Composer, npm, bundled, and manually copied
    dependencies.
-   [ ] Identify abandoned, outdated, or known-vulnerable packages.
-   [ ] Run dependency vulnerability audits where tooling is available.
-   [ ] Review package provenance and trusted sources.
-   [ ] Pin or constrain dependencies appropriately and maintain
    lockfiles where applicable.
-   [ ] Avoid loading remote scripts or packages from untrusted sources.
-   [ ] Review bundled libraries for known vulnerabilities.
-   [ ] Remove unused dependencies and development-only packages from
    production artifacts.
-   [ ] Review build scripts and release packaging for injected or
    unintended files.
-   [ ] Do not blindly upgrade dependencies if doing so breaks
    compatibility; assess and test upgrades.

## 4.18 WordPress lifecycle, configuration, and release hygiene

-   [ ] Review activation and upgrade routines for privilege and input
    assumptions.
-   [ ] Make migrations safe, repeatable, and appropriately scoped.
-   [ ] Review deactivation and uninstall behavior for data loss and
    unauthorized deletion.
-   [ ] Protect settings import/export and backup/restore functions.
-   [ ] Use secure defaults and least privilege.
-   [ ] Do not ship development credentials, test accounts, secrets, or
    private keys.
-   [ ] Do not ship unnecessary debug logs, dumps, temporary files,
    backups, or local configuration.
-   [ ] Ensure debug and test endpoints are removed or protected.
-   [ ] Review file permissions and package contents.
-   [ ] Ensure release artifacts contain only intended files.
-   [ ] Verify readme, documentation, and declared compatibility match
    the actual product.
-   [ ] Confirm security fixes are included in both Free and Pro
    distributions when code is shared.
-   [ ] Review licensing and update mechanisms for tampering,
    unauthorized access, and fail-open behavior.

------------------------------------------------------------------------

# 5. Vulnerability classes to explicitly investigate

Search for realistic instances of the following vulnerability classes.
Do not merely search for their names; trace whether an attacker can
reach and exploit the behavior.

-   [ ] Cross-Site Scripting (XSS): stored, reflected, and DOM-based
-   [ ] Cross-Site Request Forgery (CSRF)
-   [ ] SQL Injection
-   [ ] Authentication Bypass
-   [ ] Broken Access Control
-   [ ] Insecure Direct Object Reference (IDOR)
-   [ ] Privilege Escalation
-   [ ] Remote Code Execution (RCE)
-   [ ] Local File Inclusion (LFI)
-   [ ] Remote File Inclusion (RFI)
-   [ ] Arbitrary File Upload
-   [ ] Arbitrary File Read/Write/Delete
-   [ ] Path/Directory Traversal
-   [ ] Server-Side Request Forgery (SSRF)
-   [ ] Open Redirect
-   [ ] Insecure Deserialization / PHP Object Injection
-   [ ] Information Disclosure
-   [ ] Sensitive Data Exposure
-   [ ] Session Fixation / Session Hijacking
-   [ ] Weak or Predictable Tokens
-   [ ] Password and Credential Exposure
-   [ ] Race Conditions / TOCTOU
-   [ ] Replay Attacks
-   [ ] Denial of Service / Resource Exhaustion
-   [ ] Account Enumeration
-   [ ] Mass Assignment
-   [ ] Webhook Signature Bypass
-   [ ] Tenant/Site Isolation Failure
-   [ ] Clickjacking where relevant
-   [ ] Host Header Injection where relevant
-   [ ] Email Header Injection where relevant
-   [ ] CRLF / HTTP Header Injection where relevant
-   [ ] Cache Poisoning or Sensitive Cache Leakage where relevant
-   [ ] Supply-Chain / Dependency Vulnerabilities

# 6. Security-sensitive function and pattern review

Search the codebase for the following functions and patterns. Their
presence is not automatically a vulnerability; inspect their arguments,
data sources, reachability, and context.

### PHP and filesystem

-   `eval`, `assert`, `unserialize`, `serialize`
-   `include`, `include_once`, `require`, `require_once`
-   `exec`, `system`, `shell_exec`, `passthru`, `proc_open`, `popen`
-   `file_get_contents`, `file_put_contents`, `fopen`, `fwrite`,
    `readfile`
-   `copy`, `rename`, `unlink`, `rmdir`, `mkdir`, `glob`
-   `move_uploaded_file`, `extract`
-   `parse_str`, `parse_url`
-   `call_user_func`, `call_user_func_array`, variable functions
-   `base64_decode`, `gzinflate`, `gzuncompress` when used in suspicious
    dynamic-code patterns
-   `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_FILES`, `$_SERVER`

### WordPress database and request APIs

-   `$wpdb->query`, `$wpdb->get_var`, `$wpdb->get_row`,
    `$wpdb->get_results`
-   `$wpdb->insert`, `$wpdb->update`, `$wpdb->delete`, `$wpdb->prepare`
-   `wp_ajax_`, `wp_ajax_nopriv_`, `admin_post_`, `admin_post_nopriv_`
-   `register_rest_route`, `permission_callback`
-   `wp_remote_get`, `wp_remote_post`, `wp_remote_request`
-   `wp_safe_remote_get`, `wp_safe_remote_post`
-   `wp_redirect`, `wp_safe_redirect`
-   `update_option`, `add_option`, `update_user_meta`,
    `update_post_meta`
-   `wp_insert_user`, `wp_update_user`, `wp_delete_user`
-   `wp_insert_post`, `wp_update_post`, `wp_delete_post`
-   `wp_handle_upload`, `wp_upload_bits`, `download_url`

### Output and browser

-   `echo`, `print`, `printf`, `sprintf`
-   `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`
-   `eval`, `new Function`, dynamic script construction
-   `postMessage`, `window.location`, URL construction
-   Inline scripts, inline styles, event-handler attributes

Also search for raw SQL concatenation, dynamic paths, unescaped output,
missing permission callbacks, public privileged hooks, hardcoded
credentials, weak random generators, and disabled TLS verification.

# 7. Conditional feature-specific security reviews

These checks are mandatory only when the feature exists. If it does not
exist, mark it N/A and state that the feature was not found.

## 7.1 Payments, billing, and subscriptions

-   [ ] Verify payment provider webhook signatures.
-   [ ] Verify payment status server-to-server; never trust browser
    success redirects.
-   [ ] Prevent replay and duplicate payment processing.
-   [ ] Use idempotency keys where supported.
-   [ ] Validate currency, amount, product, subscription, and customer
    ownership.
-   [ ] Prevent unauthorized refunds, cancellations, plan changes, and
    entitlement changes.
-   [ ] Never store raw card data unless the product is specifically
    designed and certified to do so.
-   [ ] Protect billing portal and invoice access.

## 7.2 Licensing, activation, and software updates

-   [ ] Authenticate licensing requests and validate response integrity.
-   [ ] Protect license keys and activation tokens.
-   [ ] Bind entitlements to the correct product, account, site, and
    plan.
-   [ ] Prevent client-side entitlement tampering.
-   [ ] Fail safely when licensing services are unavailable, according
    to documented product policy.
-   [ ] Verify update source and package integrity.
-   [ ] Prevent unauthorized update URL or package substitution.
-   [ ] Avoid exposing private licensing credentials in frontend code.

## 7.3 Multi-tenant, SaaS, and multisite features

-   [ ] Enforce tenant/site isolation on every read and write.
-   [ ] Derive tenant identity from trusted server-side context, not an
    untrusted client field alone.
-   [ ] Verify resource ownership across tenant boundaries.
-   [ ] Scope caches, transients, options, files, queues, and background
    jobs by tenant/site.
-   [ ] Prevent cross-tenant IDOR and data leakage.
-   [ ] Review network-admin and site-admin capability boundaries.
-   [ ] Test switching sites and background tasks for context leakage.

## 7.4 Import, export, backup, and restore

-   [ ] Authenticate and authorize every operation.
-   [ ] Validate archive and document formats and size.
-   [ ] Prevent archive traversal, symlink attacks, and decompression
    bombs.
-   [ ] Validate imported records and reject unsafe executable content.
-   [ ] Protect exported data as private.
-   [ ] Prevent unauthorized overwrite or restore.
-   [ ] Validate destination paths and clean temporary data safely.

## 7.5 Email, notifications, and messaging

-   [ ] Prevent email header injection.
-   [ ] Validate recipients, sender, reply-to, and attachment paths.
-   [ ] Escape HTML email content.
-   [ ] Avoid exposing recipient lists or private message content.
-   [ ] Protect message access by ownership and capability.
-   [ ] Rate-limit public message or notification triggers where
    necessary.
-   [ ] Avoid sending secrets or unnecessary personal data in email.

## 7.6 AI features and external model providers

-   [ ] Treat user prompts, retrieved documents, tool output, and model
    responses as untrusted.
-   [ ] Do not treat model output as authorization or trusted executable
    instructions.
-   [ ] Require server-side authorization for every tool/action.
-   [ ] Prevent prompt injection from granting access to secrets or
    privileged actions.
-   [ ] Restrict tool permissions and allowed operations.
-   [ ] Validate structured model output against strict schemas.
-   [ ] Prevent model output from being executed as PHP, SQL, shell
    commands, or unsafe HTML.
-   [ ] Protect provider API keys and usage limits.
-   [ ] Apply tenant isolation and privacy controls to prompts, files,
    logs, and generated content.
-   [ ] Require confirmation for destructive, financial, or externally
    visible actions where appropriate.

## 7.7 Remote management and device control

-   [ ] Require strong device/user authentication.
-   [ ] Bind device identity to authorized accounts and tenants.
-   [ ] Use scoped, revocable credentials.
-   [ ] Verify signed commands and reject replayed commands.
-   [ ] Allowlist supported commands and parameters.
-   [ ] Prevent arbitrary shell, PHP, SQL, browser, or filesystem
    execution.
-   [ ] Log privileged actions safely.
-   [ ] Enforce command expiry, rate limits, and authorization at
    execution time.
-   [ ] Revoke credentials on unlinking, account changes, and
    compromise.

# 8. Security testing and verification

Use the tools available in the environment. Do not invent test results
or claim tools were run when they were not.

## 8.1 Static analysis and coding standards

Where available, run and review:

-   PHP syntax checks (`php -l`)
-   PHP_CodeSniffer (PHPCS)
-   WordPress Coding Standards (WPCS), including relevant security
    sniffs
-   PHPStan
-   Psalm
-   Composer audit
-   npm audit or the project's appropriate package audit
-   Secret scanning
-   Static application security testing (SAST)
-   Dependency vulnerability scanning

Configure tools for the project's actual PHP and WordPress compatibility
targets. Review findings rather than blindly applying automated fixes.

## 8.2 Manual security testing

Test applicable attack surfaces with controlled test accounts and
non-production data:

-   Anonymous access
-   Lowest-privilege authenticated access
-   Authorized user access
-   Administrator access
-   Multisite site administrator and network administrator access
-   Missing, invalid, expired, and incorrect-action nonces
-   Missing or insufficient capabilities
-   Cross-user and cross-tenant resource IDs
-   Malformed, unexpected, oversized, and nested inputs
-   XSS payload handling in each output context
-   SQL injection resistance
-   Unauthorized REST and AJAX requests
-   Upload, download, import, export, and deletion boundaries
-   Redirect validation
-   Webhook signature and replay handling
-   External URL and SSRF restrictions
-   Rate limits and resource bounds
-   Error and log information disclosure
-   Lifecycle and migration behavior

Only test systems and environments for which authorization has been
granted.

## 8.3 Regression and functional testing

-   [ ] Existing core workflows still work.
-   [ ] Authorized users retain intended access.
-   [ ] Unauthorized users are denied.
-   [ ] Data is not corrupted or unintentionally deleted.
-   [ ] API contracts and response formats remain compatible where
    expected.
-   [ ] Forms, AJAX, REST, blocks, shortcodes, and admin screens work.
-   [ ] Activation, upgrade, deactivation, and uninstall behave as
    documented.
-   [ ] Supported WordPress/PHP versions are not unintentionally broken.
-   [ ] Security regression tests fail before the fix and pass after it,
    where practical.

# 9. Secure coding principles

Apply these principles throughout the codebase:

1.  **Secure by default:** choose restrictive defaults and explicitly
    enable access when justified.
2.  **Least privilege:** users, processes, tokens, and integrations
    receive only the permissions they need.
3.  **Defense in depth:** use independent controls at request,
    authorization, data, and output boundaries.
4.  **Fail securely:** errors and unavailable dependencies must not
    grant unintended access.
5.  **Complete mediation:** authorize every protected operation, not
    only the initial UI page.
6.  **Minimize attack surface:** avoid unnecessary public endpoints,
    dependencies, permissions, and executable features.
7.  **Trust boundaries:** validate data whenever it crosses from an
    untrusted source into a trusted operation.
8.  **Safe defaults for privacy:** expose only the minimum data
    necessary.
9.  **Separation of duties:** keep authentication, authorization,
    validation, and output encoding conceptually separate.
10. **Maintainability:** use consistent, understandable security helpers
    and patterns without creating unsafe abstractions.

# 10. WordPress-specific implementation guidance

-   Use WordPress core APIs for users, capabilities, nonces, database
    access, uploads, HTTP requests, and data storage whenever suitable.
-   Use `current_user_can()` for capability checks. A logged-in check
    alone is insufficient for privileged actions.
-   Use a REST `permission_callback` for every registered REST route.
-   Use `check_ajax_referer()` or equivalent nonce verification for
    applicable AJAX requests, followed by authorization checks.
-   Use `$wpdb->prepare()` for variable SQL values. SQL identifiers
    require strict allowlisting.
-   Sanitize and validate data on entry and escape it on output.
-   Use `wp_safe_redirect()` for redirects to validated local
    destinations where appropriate.
-   Use WordPress HTTP API safe request functions for untrusted URLs,
    with additional SSRF and response validation as required.
-   Use WordPress password and authentication systems rather than custom
    credential storage for WordPress accounts.
-   Use WordPress filesystem and upload APIs where appropriate.
-   Use privacy exporter/eraser APIs when the plugin handles relevant
    personal data.
-   Keep plugin/theme code compatible with the project's declared
    WordPress and PHP support range.

# 11. Common false assumptions to reject

-   A nonce does **not** prove the user's identity or permission.
-   `is_user_logged_in()` does **not** prove the user can perform an
    action.
-   Hiding a button or admin menu does **not** secure its endpoint.
-   Sanitizing input does **not** make every output context safe.
-   Escaping output does **not** validate business rules or permissions.
-   Prepared SQL values do **not** automatically secure dynamic SQL
    identifiers.
-   A REST route is **not** protected just because it is registered
    under `/wp-json/`.
-   A `permission_callback` returning true is not suitable for a
    privileged operation.
-   A file extension or browser MIME type does **not** prove an upload
    is safe.
-   Base64 encoding is **not** encryption.
-   Obfuscation is **not** access control.
-   A secret in JavaScript, HTML, or a public API response is **not**
    secret.
-   HTTPS does **not** replace authentication, authorization, or input
    validation.
-   A security plugin does **not** replace secure application code.
-   Passing PHPCS or a scanner does **not** prove the application is
    secure.
-   No findings from a limited scan does **not** prove no
    vulnerabilities exist.

# 12. Compatibility, stability, and remediation constraints

Security work must not make the product unstable.

-   Preserve documented behavior and public APIs unless a security
    correction requires a change.
-   Avoid unnecessary database schema changes.
-   Make migrations backward-compatible and safe to retry where
    possible.
-   Do not silently remove features or change permission models.
-   Consider Free/Pro code sharing and ensure fixes cover every
    distribution.
-   Keep supported WordPress/PHP compatibility in view.
-   Avoid introducing dependencies for checks that can be safely
    implemented with core APIs.
-   Do not change vendor code casually; document and manage dependency
    fixes.
-   Add tests for authorization boundaries and security-sensitive
    business rules.
-   Review race conditions and concurrency for operations that change
    financial, licensing, or ownership state.
-   Document any security-related configuration changes needed by site
    administrators.

# 13. N/A and applicability rules

The checklist is global, not a demand to implement every feature.

For each item choose one status:

-   **PASS:** Applicable and implementation was inspected and verified.
-   **FAIL:** Applicable and a vulnerability or control gap exists.
-   **PARTIAL:** Some controls exist, but coverage or verification is
    incomplete.
-   **N/A:** The relevant feature or attack surface does not exist in
    this codebase.
-   **NOT VERIFIED:** The check could not be completed due to missing
    environment, access, tooling, or evidence.

For every N/A, include a short reason based on repository inspection.
For example: "N/A -- no file upload or import feature exists." Do not
mark a check N/A simply because it is difficult to inspect.

For NOT VERIFIED, explain exactly what is missing and what evidence is
needed. Never convert NOT VERIFIED into PASS.

# 14. Required final audit coverage

Before concluding, ensure the audit has covered all applicable
categories:

-   [ ] Repository and attack-surface discovery
-   [ ] Input sanitization and validation
-   [ ] Output escaping
-   [ ] Nonce and CSRF protection
-   [ ] Authentication and authorization
-   [ ] Capability and object-level access control
-   [ ] Database and SQL injection prevention
-   [ ] AJAX security
-   [ ] REST API security
-   [ ] File and filesystem security
-   [ ] External HTTP, webhook, and SSRF security
-   [ ] PHP runtime and dangerous function review
-   [ ] JavaScript and frontend security
-   [ ] Privacy and sensitive data protection
-   [ ] WordPress-specific APIs and lifecycle
-   [ ] Session, cookie, and token security
-   [ ] Abuse prevention and resource limits
-   [ ] Logging and information disclosure
-   [ ] Dependencies and supply-chain security
-   [ ] Conditional feature-specific reviews
-   [ ] Vulnerability-class review
-   [ ] Static analysis and manual testing
-   [ ] Regression and compatibility testing
-   [ ] Final diff and release-package review

# 15. Instructions for AI agents asked to secure a codebase

When the user says to use this skill to secure a project:

1.  Start by inspecting the repository and identifying its real features
    and architecture.
2.  Do not ask the user to list features that can be discovered from the
    codebase.
3.  If a required environment detail cannot be discovered, ask only for
    the missing information that materially affects the audit.
4.  Produce an initial inventory and audit plan.
5.  Audit all applicable checklist categories and trace data flows and
    authorization boundaries.
6.  Prioritize Critical and High findings, then Medium and Low findings.
7.  Fix confirmed vulnerabilities in the codebase, not just describe
    them, unless the user requested an audit-only review.
8.  Add regression tests or document why a test cannot be added.
9.  Run syntax, coding-standard, static-analysis, dependency, security,
    and functional tests that are available and relevant.
10. Reinspect modified code and search for similar vulnerable patterns
    elsewhere.
11. Review the final diff for unrelated changes, regressions, secrets,
    and incomplete fixes.
12. Update the checklist status and produce the final report.
13. Do not stop after finding the first issue. Continue through all
    applicable categories.
14. Do not claim completion while Critical or High findings remain
    unresolved. Clearly identify any accepted or unfixable risks.
15. If the task is audit-only, do not modify files; provide precise
    remediation instructions instead.
16. If the user authorizes fixes, edit the code and verify them. Do not
    merely provide sample snippets when repository changes are expected.

# 16. Required final report format

At completion, provide a concise but evidence-based report with these
sections:

## A. Project scope

-   Product type:
-   WordPress/PHP compatibility target:
-   Features and attack surfaces inspected:
-   Files or modules inspected:
-   Tools and tests available:

## B. Security summary

-   Critical findings: count
-   High findings: count
-   Medium findings: count
-   Low findings: count
-   Informational findings: count
-   PASS / FAIL / PARTIAL / N/A / NOT VERIFIED totals

## C. Findings and fixes

For each finding include: - ID and severity - Vulnerability - File and
location - Impact and exploit conditions - Fix applied or recommended -
Verification performed and result

## D. Checklist coverage

List each global checklist category and its status. Explain N/A and NOT
VERIFIED items.

## E. Tests performed

List exact commands/tools, relevant test cases, and actual results.
Distinguish tests passed, failed, skipped, and unavailable.

## F. Remaining risks

List unresolved issues, accepted risks, environmental limitations, and
any required manual review.

## G. Release recommendation

Choose one:

-   **BLOCK RELEASE:** unresolved Critical or High issues, or a material
    security verification gap.
-   **CONDITIONAL RELEASE:** no known Critical/High issues, but
    meaningful Medium issues, unverified attack surfaces, or required
    mitigations remain.
-   **READY FOR RELEASE REVIEW:** no known unresolved Critical/High
    issues, applicable checks have been completed to a reasonable level,
    and remaining risks are documented. This is not a guarantee of
    security.

Never report "100% secure." State the evidence and limits of the
assessment.

------------------------------------------------------------------------

# 17. Authoritative references

Use current official documentation and standards when verifying
implementation details. Prefer primary sources and the documentation
matching the project's supported versions.

-   WordPress Security APIs:
    https://developer.wordpress.org/apis/security/
-   WordPress Plugin Security:
    https://developer.wordpress.org/plugins/security/
-   WordPress Plugin Handbook: https://developer.wordpress.org/plugins/
-   WordPress Theme Handbook: https://developer.wordpress.org/themes/
-   WordPress REST API Handbook:
    https://developer.wordpress.org/rest-api/
-   WordPress Coding Standards:
    https://developer.wordpress.org/coding-standards/wordpress-coding-standards/
-   WordPress VIP Coding Standards (where applicable):
    https://docs.wpvip.com/technical-references/vip-code-analysis/
-   PHP Manual -- Security: https://www.php.net/manual/en/security.php
-   PHP Manual -- Password Hashing:
    https://www.php.net/manual/en/book.password.php
-   OWASP Top 10: https://owasp.org/www-project-top-ten/
-   OWASP Cheat Sheet Series: https://cheatsheetseries.owasp.org/
-   Composer Audit: https://getcomposer.org/doc/03-cli.md#audit
-   PHP_CodeSniffer: https://github.com/PHPCSStandards/PHP_CodeSniffer
-   WordPress Coding Standards:
    https://github.com/WordPress/WordPress-Coding-Standards

When a rule or API behavior may have changed, verify it against current
official documentation rather than relying on memory.
