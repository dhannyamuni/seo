# BlogSpud Advanced SEO Pro — Security Architecture & Auditing

Security has higher priority than SEO functionality. This document outlines the security controls, validation models, and auditing guidelines implemented in BlogSpud Advanced SEO Pro.

---

## 1. Threat Mitigation Matrix

| Threat Class | Mitigation Mechanism | Code Implementation |
| :--- | :--- | :--- |
| **CSRF Attacks** | Cryptographic WordPress nonces verified before every POST / AJAX / REST action | `wp_verify_nonce( $_POST['blogspud_nonce'], 'blogspud_seo_admin_action' )` |
| **Privilege Escalation** | Strict capability checks on all routes and admin screens | `current_user_can( 'manage_options' )` |
| **SQL Injection** | All dynamic SQL is wrapped in `$wpdb->prepare()` with explicit placeholders (`%d`, `%s`, `%f`) | `Database::query_prepared()` |
| **Stored XSS** | Deep sanitization on write and context-aware escaping on output | `sanitize_text_field()`, `esc_html()`, `esc_url()`, `esc_attr()` |
| **Reflected XSS** | Clean request parameter extraction with no raw echo | Sanitized via `Security::sanitize_string()` |
| **Open Redirects** | Redirect targets validated with `wp_validate_redirect()` and protocol checks | Blocks non-http(s) schemas and unapproved external hosts if restricted |
| **Path Traversal** | Sitemap filenames and template includes are hardcoded or whitelisted | No dynamic user input passed to `include` or `file_get_contents` |
| **Remote Code Exec** | Zero use of `eval()`, `assert()`, `system()`, `exec()`, or `shell_exec()` | Strict clean-room PHP |
| **SSRF (Server-Side)** | Link checker and Search Console requests use `wp_safe_remote_get()` with strict IP filters | Rejects loopback addresses and private subnets (`127.0.0.1`, `10.0.0.0/8`) |
| **REST API Abuse** | Every REST route enforces a `permission_callback` returning boolean permission checks | `current_user_can( 'edit_posts' )` & authentication validation |

---

## 2. Safe Database Handling

Custom tables (`wp_blogspud_redirects`, `wp_blogspud_404`, `wp_blogspud_rankings`, etc.) are created using `dbDelta()` with explicit column types, collation, and index constraints.
No raw user input is ever concatenated into query strings.

Example:
```php
$wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM {$table} WHERE source_url = %s AND status = %d LIMIT 1",
        $source_url,
        1
    )
);
```

---

## 3. Data Privacy & Zero Telemetry

* **No Secret Storage in Frontend**: No API keys or OAuth secrets are placed in inline scripts or HTML attributes.
* **Zero Telemetry**: No tracking beacons, analytics pings, or telemetry callbacks to third-party endpoints.
* **Selective Data Retention**: 404 monitor and rank tracking logs can be pruned automatically based on administrator configuration (e.g. 30, 60, 90 days).
* **Fail Closed**: Any security validation failure immediately halts execution with an HTTP 403 or WP_Error.
